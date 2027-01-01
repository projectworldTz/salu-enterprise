<?php
/**
 * Customer Reviews screen in the SALU console: read, approve, reject and delete views.
 * Editors and administrators can moderate views (edit_pages), like quotation requests.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notice messages used by the Customer Reviews screen.
 */
add_filter(
	'salu_console_notices',
	static function ( $map ) {
		return array_merge(
			$map,
			array(
				'view_saved'   => array( 'ok', __( 'The review was updated. Approved reviews appear on the website.', 'salu-dxbtz' ) ),
				'view_deleted' => array( 'ok', __( 'The review was deleted.', 'salu-dxbtz' ) ),
				'view_missing' => array( 'error', __( 'That review no longer exists.', 'salu-dxbtz' ) ),
				'view_invalid' => array( 'error', __( 'That status is not allowed. Nothing was changed.', 'salu-dxbtz' ) ),
			)
		);
	}
);

/**
 * Registers the Customer Reviews screen in the console menu.
 */
function salu_console_feedback_menu() {
	add_submenu_page(
		SALU_CONSOLE_SLUG,
		__( 'Customer Reviews', 'salu-dxbtz' ),
		__( 'Customer Reviews', 'salu-dxbtz' ),
		'edit_pages',
		'salu-feedback',
		'salu_console_screen_feedback'
	);
}
add_action( 'admin_menu', 'salu_console_feedback_menu', 6 );

/**
 * Customer Reviews: filter tabs, search, and a card for each view with its actions.
 */
function salu_console_screen_feedback() {
	salu_console_require( 'edit_pages' );

	// Read-only filters.
	$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'all' !== $status && ! isset( salu_feedback_statuses()[ $status ] ) ) {
		$status = 'pending';
	}
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged  = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$counts  = salu_feedback_counts();
	$result  = salu_feedback_query( $status, $search, $paged, 12 );
	$tabs    = array(
		'all'      => __( 'All', 'salu-dxbtz' ),
		'pending'  => __( 'Pending', 'salu-dxbtz' ),
		'approved' => __( 'Approved', 'salu-dxbtz' ),
		'rejected' => __( 'Rejected', 'salu-dxbtz' ),
	);
	$statuses = salu_feedback_statuses();
	?>
	<div class="sc-page sc-feedback">
		<?php salu_console_head( __( 'Customer Reviews', 'salu-dxbtz' ), __( 'Reviews sent by customers. Only approved reviews appear on the website. Email addresses are never shown publicly.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--flush">
			<form class="sc-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="salu-feedback" />
				<div class="sc-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'salu-dxbtz' ); ?>">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<button type="submit" name="status" value="<?php echo esc_attr( $key ); ?>" class="sc-tab<?php echo $status === $key ? ' is-active' : ''; ?>"<?php echo $status === $key ? ' aria-pressed="true"' : ''; ?>>
							<?php echo esc_html( $label ); ?>
							<span class="sc-tab__count"><?php echo esc_html( number_format_i18n( $counts[ $key ] ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<label class="sc-search">
					<?php echo salu_console_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search reviews', 'salu-dxbtz' ); ?></span>
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, email, subject or text', 'salu-dxbtz' ); ?>" />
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
					$id     = (int) $row['id'];
					$state  = $row['status'];
					$label  = $statuses[ $state ] ?? $state;
					$when   = get_date_from_gmt( (string) $row['created_at'], get_option( 'date_format' ) . ' H:i' );
					$return = $status;
					?>
					<article class="sc-card sc-view">
						<header class="sc-view__head">
							<div>
								<h2 class="sc-view__subject"><?php echo esc_html( $row['subject'] ); ?></h2>
								<p class="sc-muted sc-view__from">
									<strong><?php echo esc_html( $row['name'] ); ?></strong>
									<a href="<?php echo esc_url( 'mailto:' . $row['email'] ); ?>"><?php echo esc_html( $row['email'] ); ?></a>
									<span aria-hidden="true">&middot;</span>
									<time datetime="<?php echo esc_attr( mysql2date( 'c', $row['created_at'], false ) ); ?>"><?php echo esc_html( $when ); ?></time>
								</p>
							</div>
							<span class="sc-pill sc-pill--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $label ); ?></span>
						</header>
						<p class="sc-view__message"><?php echo nl2br( esc_html( $row['message'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br. ?></p>

						<footer class="sc-view__actions">
							<?php if ( 'approved' !== $state ) : ?>
								<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="salu_console_feedback_status" />
									<input type="hidden" name="view_id" value="<?php echo esc_attr( (string) $id ); ?>" />
									<input type="hidden" name="status" value="approved" />
									<input type="hidden" name="return" value="<?php echo esc_attr( $return ); ?>" />
									<?php wp_nonce_field( 'salu_console_feedback_' . $id ); ?>
									<button type="submit" class="sc-btn sc-btn--primary sc-btn--sm"><?php esc_html_e( 'Approve', 'salu-dxbtz' ); ?></button>
								</form>
							<?php endif; ?>
							<?php if ( 'rejected' !== $state ) : ?>
								<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="salu_console_feedback_status" />
									<input type="hidden" name="view_id" value="<?php echo esc_attr( (string) $id ); ?>" />
									<input type="hidden" name="status" value="rejected" />
									<input type="hidden" name="return" value="<?php echo esc_attr( $return ); ?>" />
									<?php wp_nonce_field( 'salu_console_feedback_' . $id ); ?>
									<button type="submit" class="sc-btn sc-btn--ghost sc-btn--sm"><?php esc_html_e( 'Reject', 'salu-dxbtz' ); ?></button>
								</form>
							<?php endif; ?>
							<form class="sc-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete this review permanently?', 'salu-dxbtz' ); ?>">
								<input type="hidden" name="action" value="salu_console_feedback_delete" />
								<input type="hidden" name="view_id" value="<?php echo esc_attr( (string) $id ); ?>" />
								<input type="hidden" name="return" value="<?php echo esc_attr( $return ); ?>" />
								<?php wp_nonce_field( 'salu_console_feedback_delete_' . $id ); ?>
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
								'base'      => add_query_arg( 'paged', '%#%', salu_console_url( 'salu-feedback', array( 'status' => $status, 's' => $search ) ) ),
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
 * Returns to the Customer Reviews list, keeping the filter the admin was using.
 *
 * @param string $notice Notice code.
 */
function salu_console_feedback_back( $notice ) {
	$return = isset( $_POST['return'] ) ? sanitize_key( wp_unslash( $_POST['return'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read after the nonce check in each handler.
	if ( 'all' !== $return && ! isset( salu_feedback_statuses()[ $return ] ) ) {
		$return = 'pending';
	}
	salu_console_back( 'salu-feedback', $notice, array( 'status' => $return ) );
}

/**
 * Approves or rejects a view.
 */
function salu_console_handle_feedback_status() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['view_id'] ) ? absint( wp_unslash( $_POST['view_id'] ) ) : 0;
	check_admin_referer( 'salu_console_feedback_' . $id );

	if ( ! salu_feedback_get( $id ) ) {
		salu_console_feedback_back( 'view_missing' );
	}

	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( ! isset( salu_feedback_statuses()[ $status ] ) ) {
		salu_console_feedback_back( 'view_invalid' );
	}

	global $wpdb;
	$wpdb->update(
		salu_feedback_table(),
		array(
			'status'      => $status,
			'reviewed_at' => current_time( 'mysql', true ),
		),
		array( 'id' => $id ),
		array( '%s', '%s' ),
		array( '%d' )
	);
	salu_console_feedback_back( 'view_saved' );
}
add_action( 'admin_post_salu_console_feedback_status', 'salu_console_handle_feedback_status' );

/**
 * Deletes a view after confirmation.
 */
function salu_console_handle_feedback_delete() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['view_id'] ) ? absint( wp_unslash( $_POST['view_id'] ) ) : 0;
	check_admin_referer( 'salu_console_feedback_delete_' . $id );

	if ( ! salu_feedback_get( $id ) ) {
		salu_console_feedback_back( 'view_missing' );
	}

	global $wpdb;
	$wpdb->delete( salu_feedback_table(), array( 'id' => $id ), array( '%d' ) );
	salu_console_feedback_back( 'view_deleted' );
}
add_action( 'admin_post_salu_console_feedback_delete', 'salu_console_handle_feedback_delete' );
