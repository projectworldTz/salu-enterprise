<?php
/**
 * Page image manager: upload, reorder and remove the gallery images shown on the
 * Electronics, Industrial and Wholesale pages. Images are picked from the WordPress
 * Media Library (uploads happen in the same picker) and saved as attachment IDs.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_PAGE_IMAGES_MAX = 30;

/**
 * Service pages that have an image gallery, keyed by the slug used in content.php.
 *
 * @return array<string,string> Slug => label.
 */
function salu_gallery_pages() {
	return array(
		'electronics' => __( 'Electronics & Technology', 'salu-dxbtz' ),
		'industrial'  => __( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ),
		'wholesale'   => __( 'Wholesale & Business Procurement', 'salu-dxbtz' ),
	);
}

/**
 * Attachment IDs saved for a page, in display order.
 *
 * @param string $slug Page slug.
 * @return int[]
 */
function salu_gallery_saved_ids( $slug ) {
	$ids = get_option( 'salu_gallery_' . $slug, array() );
	if ( ! is_array( $ids ) ) {
		return array();
	}
	return array_values( array_map( 'intval', $ids ) );
}

/**
 * Adds the "Page Images" entry to the SALU sidebar menu.
 */
function salu_page_images_menu() {
	add_menu_page(
		__( 'Page Images', 'salu-dxbtz' ),
		__( 'Page Images', 'salu-dxbtz' ),
		'edit_theme_options',
		'salu-page-images',
		'salu_render_page_images',
		'dashicons-format-gallery',
		5
	);
}
add_action( 'admin_menu', 'salu_page_images_menu' );

/**
 * Loads the media picker and the screen script, only on this screen.
 *
 * @param string $hook Current admin page hook.
 */
function salu_page_images_assets( $hook ) {
	if ( 'toplevel_page_salu-page-images' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'salu-page-images', get_theme_file_uri( 'assets/js/page-images.js' ), array(), SALU_VERSION, true );
	wp_enqueue_style( 'salu-page-images', get_theme_file_uri( 'assets/css/page-images.css' ), array(), SALU_VERSION );
}
add_action( 'admin_enqueue_scripts', 'salu_page_images_assets' );

/**
 * Renders the Page Images screen: one card per service page.
 */
function salu_render_page_images() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage these images.', 'salu-dxbtz' ) );
	}

	$saved = isset( $_GET['salu_saved'] ) ? sanitize_key( wp_unslash( $_GET['salu_saved'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	?>
	<div class="wrap salu-pi">
		<h1><?php esc_html_e( 'Page Images', 'salu-dxbtz' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Choose the pictures for each service page. Images appear on the page in the order shown below. Use the arrows to reorder and Remove to take an image off the page. Click Save changes to publish.', 'salu-dxbtz' ); ?>
		</p>

		<?php if ( 'ok' === $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Images saved. The page has been updated.', 'salu-dxbtz' ); ?></p></div>
		<?php endif; ?>

		<div class="salu-pi-grid">
			<?php foreach ( salu_gallery_pages() as $slug => $label ) : ?>
				<?php $ids = salu_gallery_saved_ids( $slug ); ?>
				<form class="salu-pi-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-slug="<?php echo esc_attr( $slug ); ?>">
					<input type="hidden" name="action" value="salu_save_page_images" />
					<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>" />
					<input type="hidden" name="ids" class="salu-pi-ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
					<?php wp_nonce_field( 'salu_save_page_images' ); ?>

					<header class="salu-pi-card-head">
						<h2><?php echo esc_html( $label ); ?></h2>
						<span class="salu-pi-count"><?php echo esc_html( sprintf( /* translators: %d: number of images */ _n( '%d image', '%d images', count( $ids ), 'salu-dxbtz' ), count( $ids ) ) ); ?></span>
					</header>

					<p class="salu-pi-empty" <?php echo empty( $ids ) ? '' : 'hidden'; ?>>
						<?php esc_html_e( 'No images yet. The page shows the built-in illustrations until you add some.', 'salu-dxbtz' ); ?>
					</p>

					<ol class="salu-pi-list">
						<?php foreach ( $ids as $id ) : ?>
							<?php
							$thumb = wp_get_attachment_image_url( $id, 'thumbnail' );
							if ( ! $thumb ) {
								continue;
							}
							?>
							<li class="salu-pi-item" data-id="<?php echo esc_attr( $id ); ?>">
								<img src="<?php echo esc_url( $thumb ); ?>" alt="" width="150" height="100" />
								<div class="salu-pi-tools">
									<button type="button" class="button-link salu-pi-move" data-dir="-1" aria-label="<?php esc_attr_e( 'Move earlier', 'salu-dxbtz' ); ?>">&larr;</button>
									<button type="button" class="button-link salu-pi-move" data-dir="1" aria-label="<?php esc_attr_e( 'Move later', 'salu-dxbtz' ); ?>">&rarr;</button>
									<button type="button" class="button-link salu-pi-remove"><?php esc_html_e( 'Remove', 'salu-dxbtz' ); ?></button>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>

					<div class="salu-pi-actions">
						<button type="button" class="button salu-pi-upload"><?php esc_html_e( 'Upload or choose images', 'salu-dxbtz' ); ?></button>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'salu-dxbtz' ); ?></button>
					</div>
				</form>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Saves the image list for one page from the Page Images screen.
 */
function salu_save_page_images() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage these images.', 'salu-dxbtz' ) );
	}
	check_admin_referer( 'salu_save_page_images' );

	$slug  = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
	$pages = salu_gallery_pages();
	if ( ! isset( $pages[ $slug ] ) ) {
		wp_die( esc_html__( 'Unknown page.', 'salu-dxbtz' ) );
	}

	$raw = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
	$ids = array();
	foreach ( explode( ',', $raw ) as $part ) {
		$id = absint( $part );
		if ( $id && ! in_array( $id, $ids, true ) && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
		if ( count( $ids ) >= SALU_PAGE_IMAGES_MAX ) {
			break;
		}
	}

	update_option( 'salu_gallery_' . $slug, $ids, false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => 'salu-page-images',
				'salu_saved' => 'ok',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_salu_save_page_images', 'salu_save_page_images' );
