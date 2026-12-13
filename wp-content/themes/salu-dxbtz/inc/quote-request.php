<?php
/**
 * Product sourcing / quotation request handling.
 *
 * Submissions are stored as private posts of type salu_request (visible only in
 * the WordPress dashboard), with the product image added to the media library,
 * then sent by email to the configured address with a confirmation to the requester.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_REQUEST_POST_TYPE = 'salu_request';
const SALU_MAX_UPLOAD_BYTES  = 5242880; // 5 MB.
const SALU_RATE_LIMIT        = 5;       // Submissions per IP ...
const SALU_RATE_WINDOW       = 600;     // ... per this many seconds.

/**
 * Returns the product categories offered in the request form.
 *
 * @return array<string,string> Value => label.
 */
function salu_request_categories() {
	return array(
		'industrial'  => __( 'Industrial spare parts', 'salu-dxbtz' ),
		'automotive'  => __( 'Automotive spare parts', 'salu-dxbtz' ),
		'electronics' => __( 'Electronics & technology', 'salu-dxbtz' ),
		'wholesale'   => __( 'Wholesale / bulk supply', 'salu-dxbtz' ),
		'other'       => __( 'Other / not sure', 'salu-dxbtz' ),
	);
}

/**
 * Registers the private quotation request post type.
 */
function salu_register_request_post_type() {
	register_post_type(
		SALU_REQUEST_POST_TYPE,
		array(
			'labels'              => array(
				'name'          => __( 'Quotation Requests', 'salu-dxbtz' ),
				'singular_name' => __( 'Quotation Request', 'salu-dxbtz' ),
				'menu_name'     => __( 'Quote Requests', 'salu-dxbtz' ),
				'edit_item'     => __( 'View Quotation Request', 'salu-dxbtz' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => array( 'title', 'editor' ),
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'salu_register_request_post_type' );

/**
 * Returns the best-effort client IP address (REMOTE_ADDR only, to avoid spoofed headers).
 *
 * @return string
 */
function salu_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
}

/**
 * Redirects back to the form with a status code.
 *
 * When values are supplied (validation errors), they are stored briefly in a
 * transient and the form is refilled from them, so the visitor does not retype.
 *
 * @param string $status Status code shown as a notice.
 * @param array  $values Sanitized field values to restore, if any.
 */
function salu_quote_redirect( $status, array $values = array() ) {
	$target = wp_get_referer();
	if ( ! $target ) {
		$target = salu_page_url( 'contact' );
	}
	$target = remove_query_arg( array( 'salu_status', 'salu_token' ), $target );

	$args = array( 'salu_status' => $status );
	if ( ! empty( $values ) ) {
		$token = wp_generate_uuid4();
		set_transient( 'salu_old_' . $token, $values, 10 * MINUTE_IN_SECONDS );
		$args['salu_token'] = $token;
	}

	wp_safe_redirect( add_query_arg( $args, $target ) . '#quote-form' );
	exit;
}

/**
 * Returns the previously submitted values for refilling the form, once.
 *
 * @return array<string,string>
 */
function salu_quote_old_values() {
	$token = isset( $_GET['salu_token'] ) ? sanitize_key( wp_unslash( $_GET['salu_token'] ) ) : '';
	if ( '' === $token ) {
		return array();
	}

	$key    = 'salu_old_' . $token;
	$values = get_transient( $key );
	if ( ! is_array( $values ) ) {
		return array();
	}
	delete_transient( $key );
	return $values;
}

/**
 * Handles the quotation form POST (admin-post.php).
 */
function salu_handle_quote_request() {
	// 1. Verify the form came from this site.
	$nonce = isset( $_POST['salu_quote_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['salu_quote_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'salu_quote_request' ) ) {
		salu_quote_redirect( 'nonce' );
	}

	// 2. Honeypot: real visitors never fill this hidden field. Pretend success for bots.
	if ( ! empty( $_POST['salu_website'] ) ) {
		salu_quote_redirect( 'sent' );
	}

	// 3. Simple rate limit per IP address.
	$rate_key = 'salu_quote_rl_' . md5( salu_client_ip() );
	$hits     = (int) get_transient( $rate_key );
	if ( $hits >= SALU_RATE_LIMIT ) {
		salu_quote_redirect( 'limit' );
	}
	set_transient( $rate_key, $hits + 1, SALU_RATE_WINDOW );

	// 4. Read and sanitize the fields.
	$raw  = wp_unslash( $_POST );
	$text = static function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
	};
	$long = static function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_textarea_field( $raw[ $key ] ) : '';
	};

	$categories = salu_request_categories();
	$category   = $text( 'category' );
	if ( ! isset( $categories[ $category ] ) ) {
		$category = 'other';
	}

	$data = array(
		'name'        => $text( 'name' ),
		'company'     => $text( 'company' ),
		'email'       => isset( $raw['email'] ) && is_string( $raw['email'] ) ? sanitize_email( $raw['email'] ) : '',
		'phone'       => $text( 'phone' ),
		'whatsapp'    => $text( 'whatsapp' ),
		'category'    => $category,
		'quantity'    => $text( 'quantity' ),
		'description' => $long( 'description' ),
	);

	// 5. Validate required fields. Keep the entered values so the form can be refilled.
	if ( '' === $data['name'] || '' === $data['description'] ) {
		salu_quote_redirect( 'required', $data );
	}
	if ( ! is_email( $data['email'] ) ) {
		salu_quote_redirect( 'email', $data );
	}
	if ( empty( $raw['consent'] ) ) {
		salu_quote_redirect( 'consent', $data );
	}

	// 6. Optional product image.
	$image_id = 0;
	if ( isset( $_FILES['product_image'] ) && UPLOAD_ERR_NO_FILE !== $_FILES['product_image']['error'] ) {
		$file = $_FILES['product_image']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated below.

		if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > SALU_MAX_UPLOAD_BYTES ) {
			salu_quote_redirect( 'file', $data );
		}

		$allowed = array( 'image/jpeg', 'image/png', 'image/webp' );
		$check   = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		if ( empty( $check['type'] ) || ! in_array( $check['type'], $allowed, true ) ) {
			salu_quote_redirect( 'file', $data );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$image_id = media_handle_upload( 'product_image', 0 );
		if ( is_wp_error( $image_id ) ) {
			salu_quote_redirect( 'upload', $data );
		}
	}

	// 7. Store the request.
	$post_id = wp_insert_post(
		array(
			'post_type'    => SALU_REQUEST_POST_TYPE,
			'post_status'  => 'private',
			'post_title'   => sprintf(
				/* translators: 1: company or contact name, 2: date and time. */
				__( 'Request from %1$s (%2$s)', 'salu-dxbtz' ),
				'' !== $data['company'] ? $data['company'] : $data['name'],
				current_time( 'Y-m-d H:i' )
			),
			'post_content' => salu_request_plain_text( $data ),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		salu_quote_redirect( 'error', $data );
	}

	foreach ( $data as $key => $value ) {
		update_post_meta( $post_id, '_salu_' . $key, $value );
	}

	$image_url = '';
	if ( $image_id ) {
		wp_update_post(
			array(
				'ID'          => $image_id,
				'post_parent' => $post_id,
			)
		);
		update_post_meta( $post_id, '_salu_image_id', $image_id );
		$image_url = wp_get_attachment_url( $image_id );
	}

	// 8. Notify the team and confirm to the requester; record the outcome on the request.
	$mail = salu_send_request_emails( $post_id, $data, $image_url );
	update_post_meta( $post_id, '_salu_mail_admin', $mail['admin'] );
	update_post_meta( $post_id, '_salu_mail_requester', $mail['requester'] );

	salu_quote_redirect( 'sent' );
}
add_action( 'admin_post_nopriv_salu_quote', 'salu_handle_quote_request' );
add_action( 'admin_post_salu_quote', 'salu_handle_quote_request' );

/**
 * Builds the plain-text body stored with the request.
 *
 * @param array $data Sanitized request data.
 * @return string
 */
function salu_request_plain_text( array $data ) {
	$categories = salu_request_categories();

	return implode(
		"\n",
		array(
			__( 'Name', 'salu-dxbtz' ) . ': ' . $data['name'],
			__( 'Company', 'salu-dxbtz' ) . ': ' . $data['company'],
			__( 'Email', 'salu-dxbtz' ) . ': ' . $data['email'],
			__( 'Phone', 'salu-dxbtz' ) . ': ' . $data['phone'],
			__( 'WhatsApp', 'salu-dxbtz' ) . ': ' . $data['whatsapp'],
			__( 'Category', 'salu-dxbtz' ) . ': ' . $categories[ $data['category'] ],
			__( 'Quantity', 'salu-dxbtz' ) . ': ' . $data['quantity'],
			'',
			__( 'Product details', 'salu-dxbtz' ) . ":\n" . $data['description'],
		)
	);
}

/**
 * Sends the team alert and the requester confirmation.
 *
 * @param int    $post_id   Request post ID.
 * @param array  $data      Sanitized request data.
 * @param string $image_url Product image URL, or an empty string.
 * @return array{admin:string,requester:string} Send result for each email.
 */
function salu_send_request_emails( $post_id, array $data, $image_url ) {
	$to = salu_option( 'salu_notification_email', '' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}

	$categories = salu_request_categories();
	$edit_link  = admin_url( 'post.php?post=' . $post_id . '&action=edit' );

	$body = implode(
		"\n",
		array(
			'New quotation request #' . $post_id,
			'',
			'Name: ' . $data['name'],
			'Company: ' . $data['company'],
			'Email: ' . $data['email'],
			'Phone: ' . $data['phone'],
			'WhatsApp: ' . $data['whatsapp'],
			'Category: ' . $categories[ $data['category'] ],
			'Quantity: ' . $data['quantity'],
			'',
			'Product details:',
			$data['description'],
			'',
			'Product image: ' . ( '' !== $image_url ? $image_url : 'not provided' ),
			'Review in WordPress: ' . $edit_link,
		)
	);

	$admin_status = salu_send_mail(
		$to,
		sprintf( '[SALU DXBTZ] New quotation request #%d', $post_id ),
		$body,
		array( 'Reply-To: ' . $data['email'] )
	);

	$confirmation = implode(
		"\n",
		array(
			'Dear ' . $data['name'] . ',',
			'',
			'Thank you for your quotation request. Our team has received it and will reply to this email address.',
			'',
			'Reference: #' . $post_id,
			'',
			'SALU DXBTZ',
		)
	);

	$requester_status = salu_send_mail(
		$data['email'],
		sprintf( '[SALU DXBTZ] We received your request #%d', $post_id ),
		$confirmation
	);

	return array(
		'admin'     => $admin_status,
		'requester' => $requester_status,
	);
}

/**
 * Returns the notice text for a status code, or null.
 *
 * @param string $status Status code from the query string.
 * @return array{type:string,message:string}|null
 */
function salu_quote_notice( $status ) {
	$notices = array(
		'sent'     => array( 'success', __( 'Thank you. Your request has been received. Our team will contact you by email.', 'salu-dxbtz' ) ),
		'required' => array( 'error', __( 'Please complete all required fields.', 'salu-dxbtz' ) ),
		'email'    => array( 'error', __( 'Please enter a valid email address.', 'salu-dxbtz' ) ),
		'consent'  => array( 'error', __( 'Please confirm that we may contact you about this request.', 'salu-dxbtz' ) ),
		'file'     => array( 'error', __( 'The product image must be a JPG, PNG or WebP file no larger than 5 MB.', 'salu-dxbtz' ) ),
		'upload'   => array( 'error', __( 'The image could not be uploaded. Please try again.', 'salu-dxbtz' ) ),
		'nonce'    => array( 'error', __( 'Your session expired. Please submit the form again.', 'salu-dxbtz' ) ),
		'limit'    => array( 'error', __( 'Too many requests. Please wait a few minutes and try again.', 'salu-dxbtz' ) ),
		'error'    => array( 'error', __( 'Something went wrong. Please try again, or contact us on WhatsApp.', 'salu-dxbtz' ) ),
	);

	if ( ! isset( $notices[ $status ] ) ) {
		return null;
	}
	return array(
		'type'    => $notices[ $status ][0],
		'message' => $notices[ $status ][1],
	);
}
