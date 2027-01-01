<?php
/**
 * Product ratings and reviews: customers rate a product from 1 to 5 stars, optionally write
 * a comment, and can give an order number. Every submission is stored as pending. Only
 * approved reviews are shown, and averages and counts are calculated from approved rows.
 *
 * A review is marked "Verified purchase" only by an administrator (inc/reviews-admin.php),
 * after checking the order number. Nothing is verified automatically.
 *
 * One review per product per email address is allowed (enforced by a unique key).
 * Email addresses and IP addresses are never shown publicly.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_REVIEW_RATE_LIMIT  = 5;   // Submissions per IP address ...
const SALU_REVIEW_RATE_WINDOW = 600; // ... per this many seconds.
const SALU_REVIEW_LIST_LIMIT  = 20;  // Reviews shown on a product page.

/**
 * Full name of the reviews table (with the site's table prefix).
 *
 * @return string
 */
function salu_reviews_table() {
	global $wpdb;
	return $wpdb->prefix . 'salu_product_reviews';
}

/**
 * Creates or updates the reviews table. Called by the database migration (step 2).
 */
function salu_reviews_create_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = salu_reviews_table();
	$charset = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			rating tinyint(1) unsigned NOT NULL,
			name varchar(120) NOT NULL,
			email varchar(150) NOT NULL,
			email_hash char(32) NOT NULL,
			review_text text NULL,
			order_ref varchar(60) NOT NULL DEFAULT '',
			verified tinyint(1) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			reviewed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY product_email (product_id, email_hash),
			KEY product_status (product_id, status),
			KEY status_created (status, created_at)
		) {$charset};"
	);
}

/**
 * Status values and their labels.
 *
 * @return array<string,string>
 */
function salu_review_statuses() {
	return array(
		'pending'  => __( 'Pending', 'salu-dxbtz' ),
		'approved' => __( 'Approved', 'salu-dxbtz' ),
		'rejected' => __( 'Rejected', 'salu-dxbtz' ),
	);
}

/* ------------------------------------------------------------------------------------
 * Ratings: calculated from approved reviews
 * ---------------------------------------------------------------------------------- */

/**
 * Average rating, number of ratings and the count for each star level, from approved reviews.
 *
 * @param int $product_id Product ID.
 * @return array{count:int,average:float,distribution:array<int,int>}
 *   distribution keys are 5 to 1; average is 0.0 when there are no ratings.
 */
function salu_review_stats( $product_id ) {
	global $wpdb;
	$table = salu_reviews_table();
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is built from the site prefix.
		$wpdb->prepare(
			"SELECT rating, COUNT(*) AS total FROM {$table} WHERE product_id = %d AND status = %s GROUP BY rating", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix.
			(int) $product_id,
			'approved'
		),
		ARRAY_A
	);

	$distribution = array_fill_keys( array( 1, 2, 3, 4, 5 ), 0 );
	$count        = 0;
	$sum          = 0;
	foreach ( (array) $rows as $row ) {
		$star = (int) $row['rating'];
		if ( $star < 1 || $star > 5 ) {
			continue;
		}
		$distribution[ $star ] = (int) $row['total'];
		$count                += (int) $row['total'];
		$sum                  += $star * (int) $row['total'];
	}
	krsort( $distribution );

	return array(
		'count'        => $count,
		'average'      => $count ? round( $sum / $count, 1 ) : 0.0,
		'distribution' => $distribution,
	);
}

/**
 * Approved reviews for a product, newest first.
 *
 * @param int $product_id Product ID.
 * @param int $limit      Maximum number of reviews.
 * @return array<int,array>
 */
function salu_review_list( $product_id, $limit = SALU_REVIEW_LIST_LIMIT ) {
	global $wpdb;
	$table = salu_reviews_table();
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, rating, name, review_text, verified, created_at FROM {$table} WHERE product_id = %d AND status = %s ORDER BY created_at DESC, id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix.
			(int) $product_id,
			'approved',
			(int) $limit
		),
		ARRAY_A
	);
	return (array) $rows;
}

/**
 * Number of reviews waiting for approval for a product (or for all products when 0).
 *
 * @param int $product_id Product ID, or 0.
 * @return int
 */
function salu_review_pending_count( $product_id = 0 ) {
	global $wpdb;
	$table = salu_reviews_table();
	if ( $product_id ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND status = %s", (int) $product_id, 'pending' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix.
	}
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", 'pending' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix.
}

/**
 * Outputs a row of five stars showing an average (to one decimal place).
 *
 * @param float  $average Average from 0 to 5.
 * @param string $class   Extra class for the wrapper.
 */
function salu_render_stars( $average, $class = '' ) {
	$average = max( 0, min( 5, (float) $average ) );
	$percent = round( $average / 5 * 100, 1 );
	$label   = sprintf(
		/* translators: %s: average rating, for example 4.8. */
		__( '%s out of 5 stars', 'salu-dxbtz' ),
		number_format_i18n( $average, 1 )
	);
	?>
	<span class="stars <?php echo esc_attr( $class ); ?>" role="img" aria-label="<?php echo esc_attr( $label ); ?>">
		<span class="stars__base" aria-hidden="true">★★★★★</span>
		<span class="stars__fill" aria-hidden="true" style="width: <?php echo esc_attr( (string) $percent ); ?>%">★★★★★</span>
	</span>
	<?php
}

/**
 * Outputs the rating summary under a product name in a listing: stars, average and count.
 * Shows nothing when the product has no approved reviews.
 *
 * @param array $product Product from salu_product_get().
 */
function salu_render_product_rating( array $product ) {
	$stats = salu_review_stats( $product['id'] );
	if ( 0 === $stats['count'] ) {
		return;
	}
	?>
	<p class="product-rating">
		<?php salu_render_stars( $stats['average'] ); ?>
		<span class="product-rating__text">
			<strong><?php echo esc_html( number_format_i18n( $stats['average'], 1 ) ); ?></strong>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of customer ratings. */
					_n( '(%s customer rating)', '(%s customer ratings)', $stats['count'], 'salu-dxbtz' ),
					number_format_i18n( $stats['count'] )
				)
			);
			?>
		</span>
	</p>
	<?php
}

/* ------------------------------------------------------------------------------------
 * Public submission
 * ---------------------------------------------------------------------------------- */

/**
 * Notice text for a status code from a product page.
 *
 * @param string $status Status code.
 * @return array{type:string,message:string}|null
 */
function salu_review_notice( $status ) {
	$notices = array(
		'sent'      => array( 'success', __( 'Thank you for your rating. It will appear on this page once our team has approved it.', 'salu-dxbtz' ) ),
		'duplicate' => array( 'error', __( 'You have already rated this product with this email address. Thank you for your feedback.', 'salu-dxbtz' ) ),
		'rating'    => array( 'error', __( 'Please choose a rating from 1 to 5 stars.', 'salu-dxbtz' ) ),
		'name'      => array( 'error', __( 'Please enter your name (at least 2 characters).', 'salu-dxbtz' ) ),
		'email'     => array( 'error', __( 'Please enter a valid email address.', 'salu-dxbtz' ) ),
		'comment'   => array( 'error', __( 'If you write a comment, please use at least 10 characters (and no more than 1000).', 'salu-dxbtz' ) ),
		'order'     => array( 'error', __( 'The order number is too long. Please use up to 60 characters.', 'salu-dxbtz' ) ),
		'nonce'     => array( 'error', __( 'Your session expired. Please send your rating again.', 'salu-dxbtz' ) ),
		'limit'     => array( 'error', __( 'Too many messages were sent from your connection. Please wait a few minutes and try again.', 'salu-dxbtz' ) ),
		'product'   => array( 'error', __( 'This product cannot be rated right now.', 'salu-dxbtz' ) ),
		'error'     => array( 'error', __( 'Something went wrong. Please try again, or contact us on WhatsApp.', 'salu-dxbtz' ) ),
	);
	if ( ! isset( $notices[ $status ] ) ) {
		return null;
	}
	return array(
		'type'    => $notices[ $status ][0],
		'message' => $notices[ $status ][1],
	);
}

/**
 * Sends the visitor back to the product's reviews section with a status code. Values are
 * kept briefly (in a transient) so the form can be refilled after an error.
 *
 * @param array  $product Product from salu_product_get(), or null when unknown.
 * @param string $status  Status code.
 * @param array  $values  Sanitised values to restore.
 */
function salu_review_redirect( $product, $status, array $values = array() ) {
	$args = array( 'review_status' => $status );
	if ( ! empty( $values ) ) {
		$token = wp_generate_uuid4();
		set_transient( 'salu_rv_old_' . $token, $values, 10 * MINUTE_IN_SECONDS );
		$args['review_token'] = $token;
	}
	$base = $product ? $product['url'] : home_url( '/' );
	wp_safe_redirect( add_query_arg( $args, $base ) . '#product-reviews' );
	exit;
}

/**
 * Returns the values to refill the review form with, once.
 *
 * @return array<string,string|int>
 */
function salu_review_old_values() {
	// Read-only: the token only selects a value saved a few moments ago.
	$token = isset( $_GET['review_token'] ) ? sanitize_key( wp_unslash( $_GET['review_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $token ) {
		return array();
	}
	$key    = 'salu_rv_old_' . $token;
	$values = get_transient( $key );
	if ( ! is_array( $values ) ) {
		return array();
	}
	delete_transient( $key );
	return $values;
}

/**
 * Handles the rating form (admin-post.php?action=salu_product_review). Validates on the
 * server, stores the review as pending and tells the team by email.
 */
function salu_handle_review_submission() {
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? salu_product_get( $product_id ) : null;
	if ( $product && ( 'publish' !== get_post_status( $product_id ) || null === $product['price'] ) ) {
		$product = null; // Hidden or unpriced products are not on the website.
	}

	// 1. The form must come from this site.
	$nonce = isset( $_POST['salu_review_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['salu_review_nonce'] ) ) : '';
	if ( ! $product_id || ! wp_verify_nonce( $nonce, 'salu_product_review_' . $product_id ) ) {
		salu_review_redirect( $product, 'nonce' );
	}
	if ( ! $product ) {
		salu_review_redirect( null, 'product' );
	}

	// 2. Honeypot: people never fill this hidden field. Pretend success for bots.
	if ( ! empty( $_POST['review_website'] ) ) {
		salu_review_redirect( $product, 'sent' );
	}

	// 3. Rate limit per IP address (hashed, never stored in the database).
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$rate_key = 'salu_rv_rl_' . md5( $ip );
	$hits     = (int) get_transient( $rate_key );
	if ( $hits >= SALU_REVIEW_RATE_LIMIT ) {
		salu_review_redirect( $product, 'limit' );
	}
	set_transient( $rate_key, $hits + 1, SALU_REVIEW_RATE_WINDOW );

	// 4. Sanitise the fields.
	$raw  = wp_unslash( $_POST );
	$text = static function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
	};
	$data = array(
		'rating'  => isset( $raw['review_rating'] ) && is_string( $raw['review_rating'] ) ? absint( $raw['review_rating'] ) : 0,
		'name'    => $text( 'review_name' ),
		'email'   => isset( $raw['review_email'] ) && is_string( $raw['review_email'] ) ? sanitize_email( $raw['review_email'] ) : '',
		'comment' => isset( $raw['review_comment'] ) && is_string( $raw['review_comment'] ) ? trim( sanitize_textarea_field( $raw['review_comment'] ) ) : '',
		'order'   => $text( 'review_order' ),
	);

	// 5. Validate. Keep the values so the form can be refilled.
	if ( $data['rating'] < 1 || $data['rating'] > 5 ) {
		salu_review_redirect( $product, 'rating', $data );
	}
	if ( mb_strlen( $data['name'] ) < 2 || mb_strlen( $data['name'] ) > 120 ) {
		salu_review_redirect( $product, 'name', $data );
	}
	if ( ! is_email( $data['email'] ) || mb_strlen( $data['email'] ) > 150 ) {
		salu_review_redirect( $product, 'email', $data );
	}
	$length = mb_strlen( $data['comment'] );
	if ( $length > 0 && ( $length < 10 || $length > 1000 ) ) {
		salu_review_redirect( $product, 'comment', $data );
	}
	if ( mb_strlen( $data['order'] ) > 60 ) {
		salu_review_redirect( $product, 'order', $data );
	}

	// 6. One review per product per email address.
	global $wpdb;
	$email_hash = md5( strtolower( $data['email'] ) );
	$table      = salu_reviews_table();
	$exists     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND email_hash = %s", $product_id, $email_hash ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix.
	if ( $exists ) {
		salu_review_redirect( $product, 'duplicate' );
	}

	// 7. Store the review as pending. It is never verified automatically.
	$saved = $wpdb->insert(
		$table,
		array(
			'product_id'  => $product_id,
			'rating'      => $data['rating'],
			'name'        => $data['name'],
			'email'       => $data['email'],
			'email_hash'  => $email_hash,
			'review_text' => $data['comment'],
			'order_ref'   => $data['order'],
			'verified'    => 0,
			'status'      => 'pending',
			'created_at'  => current_time( 'mysql', true ),
		),
		array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
	);
	if ( false === $saved ) {
		salu_review_redirect( $product, 'error', $data );
	}

	// 8. Tell the team that a rating is waiting for approval.
	$to = salu_option( 'salu_notification_email', '' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	salu_send_mail(
		$to,
		'[SALU DXBTZ] New product rating waiting for approval',
		implode(
			"\n",
			array(
				'A customer has rated a product.',
				'',
				'Product: ' . $product['name'],
				'Rating: ' . $data['rating'] . ' of 5 stars',
				'Name: ' . $data['name'],
				'Order number given: ' . ( '' !== $data['order'] ? $data['order'] : 'none' ),
				'',
				$data['comment'],
				'',
				'Approve or reject it, and mark verified purchases, in the SALU console: ' . admin_url( 'admin.php?page=salu-reviews&status=pending' ),
			)
		)
	);

	salu_review_redirect( $product, 'sent' );
}
add_action( 'admin_post_nopriv_salu_product_review', 'salu_handle_review_submission' );
add_action( 'admin_post_salu_product_review', 'salu_handle_review_submission' );
