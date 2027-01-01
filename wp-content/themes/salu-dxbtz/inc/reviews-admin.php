<?php
/**
 * Product Reviews screen in the SALU console: ratings per product, and approve, reject,
 * delete and verify each review. Editors and administrators can moderate (edit_pages),
 * like Customer Reviews.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notice messages used by the Product Reviews screen.
 */
add_filter(
	'salu_console_notices',
	static function ( $map ) {
		return array_merge(
			$map,
			array(
				'review_saved'    => array( 'ok', __( 'The review was updated. Approved reviews appear on the product page.', 'salu-dxbtz' ) ),
				'review_deleted'  => array( 'ok', __( 'The review was deleted.', 'salu-dxbtz' ) ),
				'review_verified' => array( 'ok', __( 'The review is marked as a verified purchase.', 'salu-dxbtz' ) ),
				'review_unverified' => array( 'ok', __( 'The verified purchase mark was removed.', 'salu-dxbtz' ) ),
				'review_missing'  => array( 'error', __( 'That review no longer exists.', 'salu-dxbtz' ) ),
				'review_invalid'  => array( 'error', __( 'That status is not allowed. Nothing was changed.', 'salu-dxbtz' ) ),
			)
		);
	}
);

/**
 * Registers the Product Reviews screen in the console menu.
 */
function salu_console_reviews_menu() {
	add_submenu_page(
		SALU_CONSOLE_SLUG,
		__( 'Product Reviews', 'salu-dxbtz' ),
		__( 'Product Reviews', 'salu-dxbtz' ),
		'edit_pages',
		'salu-reviews',
		'salu_console_screen_reviews'
	);
}
add_action( 'admin_menu', 'salu_console_reviews_menu', 7 );

/**
 * Loads the star styles on the Product Reviews screen.
 */
function salu_console_reviews_assets() {
	// Read-only: only decides whether to load a stylesheet.
	if ( isset( $_GET['page'] ) && 'salu-reviews' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_enqueue_style( 'salu-reviews', get_theme_file_uri( 'assets/css/reviews.css' ), array(), SALU_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'salu_console_reviews_assets' );

/**
 * Reviews matching the filters, newest first, one page at a time.
 *
 * @param string $status     A status key, or 'all'.
 * @param int    $product_id Product ID, or 0 for all products.
 * @param string $search     Text to look for in name, email, comment and order number.
 * @param int    $page       Page number, from 1.
 * @param int    $per_page   Reviews per page.
 * @return array{rows:array<int,array>,total:int,pages:int}
 */
function salu_review_admin_query( $status, $product_id, $search, $page, $per_page ) {
	global $wpdb;
	$table = salu_reviews_table();

	$where = array( '1=1' );
	$args  = array();
	if ( isset( salu_review_statuses()[ $status ] ) ) {
		$where[] = 'status = %s';
		$args[]  = $status;
	}
	if ( $product_id ) {
		$where[] = 'product_id = %d';
		$args[]  = (int) $product_id;
	}
	if ( '' !== $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = '(name LIKE %s OR email LIKE %s OR review_text LIKE %s OR order_ref LIKE %s)';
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
 * One review by ID, or null.
 *
 * @param int $id Review ID.
 * @return array|null
 */
function salu_review_get( $id ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . salu_reviews_table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is built from the site prefix.
	return $row ? $row : null;
}

/**
 * Number of verified purchase reviews (approved) for a product.
 *
 * @param int $product_id Product ID.
 * @return int
 */
function salu_review_verified_count( $product_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . salu_reviews_table() . ' WHERE product_id = %d AND status = %s AND verified = 1', (int) $product_id, 'approved' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is built from the site prefix.
}

/**
 * Product Reviews screen: average rating per product, then filtered reviews with actions.
 */
function salu_console_screen_reviews() {
	salu_console_require( 'edit_pages' );

	// Read-only filters.
	$status     = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'all' !== $status && ! isset( salu_review_statuses()[ $status ] ) ) {
		$status = 'pending';
	}
	$product_id = isset( $_GET['product'] ) ? absint( wp_unslash( $_GET['product'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged      = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$products = get_posts(
		array(
			'post_type'      => SALU_PRODUCT_POST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	$result = salu_review_admin_query( $status, $product_id, $search, $paged, 12 );
	$tabs   = array(
		'all'      => __( 'All', 'salu-dxbtz' ),
		'pending'  => __( 'Pending', 'salu-dxbtz' ),
		'approved' => __( 'Approved', 'salu-dxbtz' ),
		'rejected' => __( 'Rejected', 'salu-dxbtz' ),
	);
	$statuses = salu_review_statuses();
	$counts   = array( 'all' => 0 );
	global $wpdb;
	foreach ( (array) $wpdb->get_results( 'SELECT status, COUNT(*) AS total FROM ' . salu_reviews_table() . ' GROUP BY status', ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is built from the site prefix.
		$counts[ $row['status'] ] = (int) $row['total'];
		$counts['all']           += (int) $row['total'];
	}
	?>
	<div class="sc-page sc-feedback sc-reviews">
		<?php salu_console_head( __( 'Product Reviews', 'salu-dxbtz' ), __( 'Star ratings and comments from customers. Only approved reviews appear on product pages. Mark a review as a verified purchase only after you have checked the order number.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--flush">
<div class="sc-table-scroll">
			<table class="sc-table sc-review-summary">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Product', 'salu-dxbtz' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Average rating', 'salu-dxbtz' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Ratings', 'salu-dxbtz' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Verified', 'salu-dxbtz' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Pending', 'salu-dxbtz' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $products ) ) : ?>
						<tr><td colspan="5" class="sc-empty"><?php esc_html_e( 'No products yet.', 'salu-dxbtz' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $products as $product_post ) : ?>
						<?php $stats = salu_review_stats( $product_post->ID ); ?>
						<tr>
							<td><a href="<?php echo esc_url( salu_console_url( 'salu-reviews', array( 'product' => $product_post->ID ) ) ); ?>"><?php echo esc_html( get_the_title( $product_post ) ); ?></a></td>
							<td>
								<?php if ( $stats['count'] ) : ?>
									<?php salu_render_stars( $stats['average'], 'stars--small' ); ?>
									<strong><?php echo esc_html( number_format_i18n( $stats['average'], 1 ) ); ?></strong> / 5
								<?php else : ?>
									<span class="sc-muted"><?php esc_html_e( 'No ratings yet', 'salu-dxbtz' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $stats['count'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( salu_review_verified_count( $product_post->ID ) ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( salu_review_pending_count( $product_post->ID ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
</div>
		</section>

		<section class="sc-card sc-card--flush">
			<form class="sc-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="salu-reviews" />
				<div class="sc-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'salu-dxbtz' ); ?>">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<button type="submit" name="status" value="<?php echo esc_attr( $key ); ?>" class="sc-tab<?php echo $status === $key ? ' is-active' : ''; ?>"<?php echo $status === $key ? ' aria-pressed="true"' : ''; ?>>
							<?php echo esc_html( $label ); ?>
							<span class="sc-tab__count"><?php echo esc_html( number_format_i18n( $counts[ $key ] ?? 0 ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<label class="sc-field sc-field--inline">
					<span class="screen-reader-text"><?php esc_html_e( 'Product', 'salu-dxbtz' ); ?></span>
					<select name="product">
						<option value="0"><?php esc_html_e( 'All products', 'salu-dxbtz' ); ?></option>
						<?php foreach ( $products as $product_post ) : ?>
							<option value="<?php echo esc_attr( (string) $product_post->ID ); ?>"<?php selected( $product_id, $product_post->ID ); ?>><?php echo esc_html( get_the_title( $product_post ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="sc-search">
					<?php echo salu_console_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search reviews', 'salu-dxbtz' ); ?></span>
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, email, comment or order number', 'salu-dxbtz' ); ?>" />
				</label>
			</form>
		</section>

		<?php if ( empty( $result['rows'] ) ) : ?>
			<section class="sc-card">
				<p class="sc-empty sc-empty--pad"><?php esc_html_e( 'No reviews match these filters.', 'salu-dxbtz' ); ?></p>
			</section>
		<?php else : ?>
			<div class="sc-feedback-list">
				<?php foreach ( $result['rows'] as $row ) : ?>
					<?php
					$id      = (int) $row['id'];
					$state   = $row['status'];
					$label   = $statuses[ $state ] ?? $state;
					$when    = get_date_from_gmt( (string) $row['created_at'], get_option( 'date_format' ) . ' H:i' );
					$pid     = (int) $row['product_id'];
					$is_ver  = (int) $row['verified'] === 1;
					$product = get_post( $pid );
					$pname   = $product ? get_the_title( $product ) : __( '(deleted product)', 'salu-dxbtz' );
					?>
					<article class="sc-card sc-view">
						<header class="sc-view__head">
							<div>
								<h2 class="sc-view__subject"><?php echo esc_html( $pname ); ?></h2>
								<p class="sc-muted sc-view__from">
									<?php salu_render_stars( (float) $row['rating'], 'stars--small' ); ?>
									<strong><?php echo esc_html( $row['name'] ); ?></strong>
									<a href="<?php echo esc_url( 'mailto:' . $row['email'] ); ?>"><?php echo esc_html( $row['email'] ); ?></a>
									<span aria-hidden="true">&middot;</span>
									<time datetime="<?php echo esc_attr( mysql2date( 'c', $row['created_at'], false ) ); ?>"><?php echo esc_html( $when ); ?></time>
								</p>
							</div>
							<div class="sc-view__pills">
								<span class="sc-pill sc-pill--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $label ); ?></span>
								<?php if ( $is_ver ) : ?>
									<span class="sc-pill sc-pill--approved"><?php esc_html_e( 'Verified purchase', 'salu-dxbtz' ); ?></span>
								<?php endif; ?>
							</div>
						</header>
						<?php if ( '' !== (string) $row['review_text'] ) : ?>
							<p class="sc-view__message"><?php echo nl2br( esc_html( $row['review_text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br. ?></p>
						<?php else : ?>
							<p class="sc-muted"><?php esc_html_e( 'No comment was written.', 'salu-dxbtz' ); ?></p>
						<?php endif; ?>
						<p class="sc-muted"><?php echo esc_html( sprintf( /* translators: %s: order number given by the customer. */ __( 'Order number given: %s', 'salu-dxbtz' ), '' !== (string) $row['order_ref'] ? $row['order_ref'] : __( 'none', 'salu-dxbtz' ) ) ); ?></p>

						<footer class="sc-view__actions">
							<?php if ( 'approved' !== $state ) : ?>
								<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="salu_console_review_status" />
									<input type="hidden" name="review_id" value="<?php echo esc_attr( (string) $id ); ?>" />
									<input type="hidden" name="status" value="approved" />
									<input type="hidden" name="return_status" value="<?php echo esc_attr( $status ); ?>" />
									<input type="hidden" name="return_product" value="<?php echo esc_attr( (string) $product_id ); ?>" />
									<?php wp_nonce_field( 'salu_console_review_' . $id ); ?>
									<button type="submit" class="sc-btn sc-btn--primary sc-btn--sm"><?php esc_html_e( 'Approve', 'salu-dxbtz' ); ?></button>
								</form>
							<?php endif; ?>
							<?php if ( 'rejected' !== $state ) : ?>
								<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="salu_console_review_status" />
									<input type="hidden" name="review_id" value="<?php echo esc_attr( (string) $id ); ?>" />
									<input type="hidden" name="status" value="rejected" />
									<input type="hidden" name="return_status" value="<?php echo esc_attr( $status ); ?>" />
									<input type="hidden" name="return_product" value="<?php echo esc_attr( (string) $product_id ); ?>" />
									<?php wp_nonce_field( 'salu_console_review_' . $id ); ?>
									<button type="submit" class="sc-btn sc-btn--ghost sc-btn--sm"><?php esc_html_e( 'Reject', 'salu-dxbtz' ); ?></button>
								</form>
							<?php endif; ?>
							<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="salu_console_review_verify" />
								<input type="hidden" name="review_id" value="<?php echo esc_attr( (string) $id ); ?>" />
								<input type="hidden" name="verified" value="<?php echo $is_ver ? '0' : '1'; ?>" />
								<input type="hidden" name="return_status" value="<?php echo esc_attr( $status ); ?>" />
								<input type="hidden" name="return_product" value="<?php echo esc_attr( (string) $product_id ); ?>" />
								<?php wp_nonce_field( 'salu_console_review_verify_' . $id ); ?>
								<button type="submit" class="sc-btn sc-btn--ghost sc-btn--sm"><?php echo $is_ver ? esc_html__( 'Remove verified mark', 'salu-dxbtz' ) : esc_html__( 'Mark verified purchase', 'salu-dxbtz' ); ?></button>
							</form>
							<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete this review permanently?', 'salu-dxbtz' ); ?>">
								<input type="hidden" name="action" value="salu_console_review_delete" />
								<input type="hidden" name="review_id" value="<?php echo esc_attr( (string) $id ); ?>" />
								<input type="hidden" name="return_status" value="<?php echo esc_attr( $status ); ?>" />
								<input type="hidden" name="return_product" value="<?php echo esc_attr( (string) $product_id ); ?>" />
								<?php wp_nonce_field( 'salu_console_review_delete_' . $id ); ?>
								<button type="submit" class="sc-btn sc-btn--danger sc-btn--sm"><?php echo salu_console_icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?><span><?php esc_html_e( 'Delete', 'salu-dxbtz' ); ?></span></button>
							</form>
						</footer>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $result['pages'] > 1 ) : ?>
				<nav class="sc-pager" aria-label="<?php esc_attr_e( 'Pages of reviews', 'salu-dxbtz' ); ?>">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%', salu_console_url( 'salu-reviews', array( 'status' => $status, 'product' => $product_id, 's' => $search ) ) ),
								'format'    => '',
								'current'   => max( 1, $paged ),
								'total'     => (int) $result['pages'],
								'prev_text' => __( 'Previous', 'salu-dxbtz' ),
								'next_text' => __( 'Next', 'salu-dxbtz' ),
							)
						)
					);
					?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Returns to the Product Reviews list, keeping the filters the admin was using.
 *
 * @param string $notice Notice code.
 */
function salu_console_reviews_back( $notice ) {
	$status = isset( $_POST['return_status'] ) ? sanitize_key( wp_unslash( $_POST['return_status'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read after the nonce check in each handler.
	if ( 'all' !== $status && ! isset( salu_review_statuses()[ $status ] ) ) {
		$status = 'pending';
	}
	$product = isset( $_POST['return_product'] ) ? absint( wp_unslash( $_POST['return_product'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read after the nonce check in each handler.
	salu_console_back( 'salu-reviews', $notice, array( 'status' => $status, 'product' => $product ) );
}

/**
 * Approves or rejects a review.
 */
function salu_console_handle_review_status() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['review_id'] ) ? absint( wp_unslash( $_POST['review_id'] ) ) : 0;
	check_admin_referer( 'salu_console_review_' . $id );

	if ( ! salu_review_get( $id ) ) {
		salu_console_reviews_back( 'review_missing' );
	}

	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( ! isset( salu_review_statuses()[ $status ] ) ) {
		salu_console_reviews_back( 'review_invalid' );
	}

	global $wpdb;
	$wpdb->update(
		salu_reviews_table(),
		array(
			'status'      => $status,
			'reviewed_at' => current_time( 'mysql', true ),
		),
		array( 'id' => $id ),
		array( '%s', '%s' ),
		array( '%d' )
	);
	salu_console_reviews_back( 'review_saved' );
}
add_action( 'admin_post_salu_console_review_status', 'salu_console_handle_review_status' );

/**
 * Marks a review as a verified purchase, or removes the mark. Only staff set this.
 */
function salu_console_handle_review_verify() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['review_id'] ) ? absint( wp_unslash( $_POST['review_id'] ) ) : 0;
	check_admin_referer( 'salu_console_review_verify_' . $id );

	if ( ! salu_review_get( $id ) ) {
		salu_console_reviews_back( 'review_missing' );
	}

	$verified = isset( $_POST['verified'] ) && '1' === (string) wp_unslash( $_POST['verified'] ) ? 1 : 0;
	global $wpdb;
	$wpdb->update( salu_reviews_table(), array( 'verified' => $verified ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
	salu_console_reviews_back( $verified ? 'review_verified' : 'review_unverified' );
}
add_action( 'admin_post_salu_console_review_verify', 'salu_console_handle_review_verify' );

/**
 * Deletes a review after confirmation.
 */
function salu_console_handle_review_delete() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['review_id'] ) ? absint( wp_unslash( $_POST['review_id'] ) ) : 0;
	check_admin_referer( 'salu_console_review_delete_' . $id );

	if ( ! salu_review_get( $id ) ) {
		salu_console_reviews_back( 'review_missing' );
	}

	global $wpdb;
	$wpdb->delete( salu_reviews_table(), array( 'id' => $id ), array( '%d' ) );
	salu_console_reviews_back( 'review_deleted' );
}
add_action( 'admin_post_salu_console_review_delete', 'salu_console_handle_review_delete' );
