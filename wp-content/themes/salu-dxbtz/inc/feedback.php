<?php
/**
 * Customer Reviews: opinions, experiences and suggestions sent by customers.
 *
 * Visitors send a view from the Customer Reviews page without creating an account. Each view
 * is stored in the salu_feedback table as pending. Only approved views are shown on the
 * website. Staff approve, reject or delete views in the SALU console (inc/feedback-admin.php).
 * Email addresses are never shown publicly.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_FEEDBACK_RATE_LIMIT = 5;   // Submissions per IP address ...
const SALU_FEEDBACK_RATE_WINDOW = 600; // ... per this many seconds.

/**
 * Full name of the feedback table (with the site's table prefix).
 *
 * @return string
 */
function salu_feedback_table() {
	global $wpdb;
	return $wpdb->prefix . 'salu_feedback';
}

/**
 * Creates or updates the feedback table. Called by the database migration.
 */
function salu_feedback_create_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = salu_feedback_table();
	$charset = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL,
			email varchar(150) NOT NULL,
			subject varchar(150) NOT NULL,
			message text NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			reviewed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY status_created (status, created_at)
		) {$charset};"
	);
}

/**
 * Status values and their labels.
 *
 * @return array<string,string>
 */
function salu_feedback_statuses() {
	return array(
		'pending'  => __( 'Pending', 'salu-dxbtz' ),
		'approved' => __( 'Approved', 'salu-dxbtz' ),
		'rejected' => __( 'Rejected', 'salu-dxbtz' ),
	);
}

/**
 * Number of views in each status (and in total).
 *
 * @return array<string,int> Keys: pending, approved, rejected, all.
 */
function salu_feedback_counts() {
	global $wpdb;
	$counts = array(
		'pending'  => 0,
		'approved' => 0,
		'rejected' => 0,
		'all'      => 0,
	);
	$rows = $wpdb->get_results( 'SELECT status, COUNT(*) AS total FROM ' . salu_feedback_table() . ' GROUP BY status', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is built from the site prefix.
	foreach ( (array) $rows as $row ) {
		if ( isset( $counts[ $row['status'] ] ) ) {
			$counts[ $row['status'] ] = (int) $row['total'];
		}
		$counts['all'] += (int) $row['total'];
	}
	return $counts;
}

/**
 * Finds views by status and search text, newest first, one page at a time.
 *
 * @param string $status   A status key, or 'all'.
 * @param string $search   Text to look for in name, email, subject and message.
 * @param int    $page     Page number, from 1.
 * @param int    $per_page Views per page.
 * @return array{rows:array<int,array>,total:int,pages:int}
 */
function salu_feedback_query( $status, $search, $page, $per_page ) {
	global $wpdb;
	$table = salu_feedback_table();

	$where = array( '1=1' );
	$args  = array();
	if ( isset( salu_feedback_statuses()[ $status ] ) ) {
		$where[] = 'status = %s';
		$args[]  = $status;
	}
	if ( '' !== $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = '(name LIKE %s OR email LIKE %s OR subject LIKE %s OR message LIKE %s)';
		array_push( $args, $like, $like, $like, $like );
	}
	$where_sql = implode( ' AND ', $where );

	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	$total     = (int) $wpdb->get_var( $args ? $wpdb->prepare( $count_sql, $args ) : $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders are prepared just above.

	$page   = max( 1, (int) $page );
	$offset = ( $page - 1 ) * $per_page;
	$sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d";
	$rows   = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( $per_page, $offset ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders are prepared here.

	return array(
		'rows'  => (array) $rows,
		'total' => $total,
		'pages' => max( 1, (int) ceil( $total / $per_page ) ),
	);
}

/**
 * One view by ID, or null.
 *
 * @param int $id View ID.
 * @return array|null
 */
function salu_feedback_get( $id ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . salu_feedback_table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is built from the site prefix.
	return $row ? $row : null;
}

/**
 * Approved views for the website, newest first.
 *
 * @param int $page     Page number, from 1.
 * @param int $per_page Views per page.
 * @return array{rows:array<int,array>,total:int,pages:int}
 */
function salu_feedback_public( $page = 1, $per_page = 9 ) {
	global $wpdb;
	$table  = salu_feedback_table();
	$total  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", 'approved' ) );
	$offset = ( max( 1, (int) $page ) - 1 ) * $per_page;
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, name, subject, message, created_at FROM {$table} WHERE status = %s ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from the site prefix.
			'approved',
			$per_page,
			$offset
		),
		ARRAY_A
	);

	return array(
		'rows'  => (array) $rows,
		'total' => $total,
		'pages' => max( 1, (int) ceil( $total / $per_page ) ),
	);
}

/**
 * Address of the Customer Reviews page.
 *
 * @return string
 */
function salu_feedback_page_url() {
	return salu_page_url( 'customer-views' );
}

/**
 * Creates the Customer Reviews page (using the page template) if it does not exist.
 */
function salu_customer_views_create_page() {
	if ( get_page_by_path( 'customer-views', OBJECT, 'page' ) ) {
		return;
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => __( 'Customer Reviews', 'salu-dxbtz' ),
			'post_name'   => 'customer-views',
		),
		true
	);
	if ( ! is_wp_error( $id ) && $id ) {
		update_post_meta( $id, '_wp_page_template', 'page-customer-views.php' );
	}
}

/* ------------------------------------------------------------------------------------
 * Public submission
 * ---------------------------------------------------------------------------------- */

/**
 * Sends the visitor back to the Customer Reviews form with a status code. When values are
 * given (after a validation error), they are kept briefly so the form can be refilled.
 *
 * @param string $status Status code.
 * @param array  $values Sanitised values to restore.
 */
function salu_feedback_redirect( $status, array $values = array() ) {
	$args = array( 'views_status' => $status );
	if ( ! empty( $values ) ) {
		$token = wp_generate_uuid4();
		set_transient( 'salu_fb_old_' . $token, $values, 10 * MINUTE_IN_SECONDS );
		$args['views_token'] = $token;
	}
	wp_safe_redirect( add_query_arg( $args, salu_feedback_page_url() ) . '#customer-views-form' );
	exit;
}

/**
 * Returns the values to refill the form with, once.
 *
 * @return array<string,string>
 */
function salu_feedback_old_values() {
	// Read-only: the token only selects a value saved a few moments ago.
	$token = isset( $_GET['views_token'] ) ? sanitize_key( wp_unslash( $_GET['views_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $token ) {
		return array();
	}
	$key    = 'salu_fb_old_' . $token;
	$values = get_transient( $key );
	if ( ! is_array( $values ) ) {
		return array();
	}
	delete_transient( $key );
	return $values;
}

/**
 * Notice text for a status code from the Customer Reviews page.
 *
 * @param string $status Status code.
 * @return array{type:string,message:string}|null
 */
function salu_feedback_notice( $status ) {
	$notices = array(
		'sent'    => array( 'success', __( 'Thank you. Your review has been received. It will appear on this page once our team has approved it.', 'salu-dxbtz' ) ),
		'name'    => array( 'error', __( 'Please enter your name (at least 2 characters).', 'salu-dxbtz' ) ),
		'email'   => array( 'error', __( 'Please enter a valid email address.', 'salu-dxbtz' ) ),
		'subject' => array( 'error', __( 'Please enter a subject (at least 3 characters).', 'salu-dxbtz' ) ),
		'message' => array( 'error', __( 'Please write your review in at least 10 characters (and no more than 2000).', 'salu-dxbtz' ) ),
		'nonce'   => array( 'error', __( 'Your session expired. Please send your review again.', 'salu-dxbtz' ) ),
		'limit'   => array( 'error', __( 'Too many messages were sent from your connection. Please wait a few minutes and try again.', 'salu-dxbtz' ) ),
		'error'   => array( 'error', __( 'Something went wrong. Please try again, or contact us on WhatsApp.', 'salu-dxbtz' ) ),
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
 * Handles the Customer Reviews form (admin-post.php). Validates everything on the server,
 * stores the view as pending and tells the team by email.
 */
function salu_handle_feedback_submission() {
	// 1. The form must come from this site.
	$nonce = isset( $_POST['salu_views_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['salu_views_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'salu_feedback_submit' ) ) {
		salu_feedback_redirect( 'nonce' );
	}

	// 2. Honeypot: people never fill this hidden field. Pretend success for bots.
	if ( ! empty( $_POST['views_website'] ) ) {
		salu_feedback_redirect( 'sent' );
	}

	// 3. Rate limit per IP address (hashed, never stored in the database).
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$rate_key = 'salu_fb_rl_' . md5( $ip );
	$hits     = (int) get_transient( $rate_key );
	if ( $hits >= SALU_FEEDBACK_RATE_LIMIT ) {
		salu_feedback_redirect( 'limit' );
	}
	set_transient( $rate_key, $hits + 1, SALU_FEEDBACK_RATE_WINDOW );

	// 4. Sanitise the fields.
	$raw  = wp_unslash( $_POST );
	$text = static function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
	};
	$data = array(
		'name'    => $text( 'views_name' ),
		'email'   => isset( $raw['views_email'] ) && is_string( $raw['views_email'] ) ? sanitize_email( $raw['views_email'] ) : '',
		'subject' => $text( 'views_subject' ),
		'message' => isset( $raw['views_message'] ) && is_string( $raw['views_message'] ) ? sanitize_textarea_field( $raw['views_message'] ) : '',
	);

	// 5. Validate. Keep the values so the form can be refilled.
	if ( mb_strlen( $data['name'] ) < 2 || mb_strlen( $data['name'] ) > 120 ) {
		salu_feedback_redirect( 'name', $data );
	}
	if ( ! is_email( $data['email'] ) || mb_strlen( $data['email'] ) > 150 ) {
		salu_feedback_redirect( 'email', $data );
	}
	if ( mb_strlen( $data['subject'] ) < 3 || mb_strlen( $data['subject'] ) > 150 ) {
		salu_feedback_redirect( 'subject', $data );
	}
	$length = mb_strlen( trim( $data['message'] ) );
	if ( $length < 10 || $length > 2000 ) {
		salu_feedback_redirect( 'message', $data );
	}

	// 6. Store the view as pending.
	global $wpdb;
	$saved = $wpdb->insert(
		salu_feedback_table(),
		array(
			'name'       => $data['name'],
			'email'      => $data['email'],
			'subject'    => $data['subject'],
			'message'    => trim( $data['message'] ),
			'status'     => 'pending',
			'created_at' => current_time( 'mysql', true ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s' )
	);
	if ( false === $saved ) {
		salu_feedback_redirect( 'error', $data );
	}

	// 7. Tell the team that a view is waiting for approval.
	$to = salu_option( 'salu_notification_email', '' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	salu_send_mail(
		$to,
		'[SALU DXBTZ] New customer review waiting for approval',
		implode(
			"\n",
			array(
				'A customer has sent a review for the Customer Reviews page.',
				'',
				'Name: ' . $data['name'],
				'Subject: ' . $data['subject'],
				'',
				$data['message'],
				'',
				'Approve or reject it in the SALU console: ' . admin_url( 'admin.php?page=salu-feedback&status=pending' ),
			)
		)
	);

	salu_feedback_redirect( 'sent' );
}
add_action( 'admin_post_nopriv_salu_feedback', 'salu_handle_feedback_submission' );
add_action( 'admin_post_salu_feedback', 'salu_handle_feedback_submission' );

/* ------------------------------------------------------------------------------------
 * Public display
 * ---------------------------------------------------------------------------------- */

/**
 * Outputs one approved view as a card: subject, message, and the name and date.
 *
 * @param array $row Row from salu_feedback_public().
 */
function salu_render_view_card( array $row ) {
	$paragraphs = array_filter( array_map( 'trim', preg_split( '/\n\s*\n/', (string) $row['message'] ) ) );
	$date       = get_date_from_gmt( (string) $row['created_at'], get_option( 'date_format' ) );
	?>
	<article class="view-card">
		<span class="view-card__mark" aria-hidden="true">&ldquo;</span>
		<h3 class="view-card__subject"><?php echo esc_html( $row['subject'] ); ?></h3>
		<div class="view-card__text">
			<?php foreach ( $paragraphs as $paragraph ) : ?>
				<p><?php echo nl2br( esc_html( $paragraph ) ); ?></p>
			<?php endforeach; ?>
		</div>
		<footer class="view-card__meta">
			<strong class="view-card__name"><?php echo esc_html( $row['name'] ); ?></strong>
			<time class="view-card__date" datetime="<?php echo esc_attr( mysql2date( 'c', $row['created_at'], false ) ); ?>"><?php echo esc_html( $date ); ?></time>
		</footer>
	</article>
	<?php
}

/**
 * Adds "Customer Reviews" to the main header menu, so visitors can reach the form from every
 * page. Skipped when the menu already links to the Customer Reviews page.
 *
 * @param string   $items Menu items HTML.
 * @param stdClass $args  Menu arguments.
 * @return string
 */
function salu_nav_add_views_link( $items, $args ) {
	if ( ! isset( $args->theme_location ) || 'primary' !== $args->theme_location ) {
		return $items;
	}
	if ( false !== strpos( (string) $items, salu_feedback_page_url() ) ) {
		return $items;
	}
	return $items . '<li class="menu-item menu-item-customer-views"><a href="' . esc_url( salu_feedback_page_url() ) . '">' . esc_html__( 'Customer Reviews', 'salu-dxbtz' ) . '</a></li>';
}
add_filter( 'wp_nav_menu_items', 'salu_nav_add_views_link', 10, 2 );
