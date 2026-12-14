<?php
/**
 * Photo placements: the pictures, titles, descriptions, alt text and buttons used across
 * the website. Edited under SALU > Page Images. Each placement is stored as one option
 * that holds references to Media Library items. Removing a photo from a placement never
 * deletes the item from the Media Library.
 *
 * Duplicate rule: a photo may be used in one place only. Duplicates are detected by
 * attachment ID and by the file's content hash (md5), never by file name.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All photo placements. "max" is the number of photos the placement can hold.
 *
 * @return array<string,array>
 */
function salu_photo_placements() {
	return array(
		'home_hero'            => array(
			'page'  => __( 'Home', 'salu-dxbtz' ),
			'label' => __( 'Hero banner photo', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'home_intro'           => array(
			'page'  => __( 'Home', 'salu-dxbtz' ),
			'label' => __( 'Company introduction photo', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'home_cat_industrial'  => array(
			'page'  => __( 'Home', 'salu-dxbtz' ),
			'label' => __( 'Category card: Industrial & Automotive', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'home_cat_electronics' => array(
			'page'  => __( 'Home', 'salu-dxbtz' ),
			'label' => __( 'Category card: Electronics & Technology', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'home_cat_wholesale'   => array(
			'page'  => __( 'Home', 'salu-dxbtz' ),
			'label' => __( 'Category card: Wholesale & Procurement', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'home_partners'        => array(
			'page'  => __( 'Home', 'salu-dxbtz' ),
			'label' => __( 'Partner and brand logos (the section is hidden while empty)', 'salu-dxbtz' ),
			'max'   => 12,
		),
		'about_main'           => array(
			'page'  => __( 'About', 'salu-dxbtz' ),
			'label' => __( 'Main photo beside the company text', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'about_gallery'        => array(
			'page'  => __( 'About', 'salu-dxbtz' ),
			'label' => __( 'Photo cards', 'salu-dxbtz' ),
			'max'   => 6,
		),
		'about_banner' => array(
			'page'  => __( 'About', 'salu-dxbtz' ),
			'label' => __( 'Banner photo (wide, top of page)', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'industrial_banner' => array(
			'page'  => __( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ),
			'label' => __( 'Banner photo (wide, top of page)', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'electronics_banner' => array(
			'page'  => __( 'Electronics & Technology', 'salu-dxbtz' ),
			'label' => __( 'Banner photo (wide, top of page)', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'wholesale_banner' => array(
			'page'  => __( 'Wholesale & Business Procurement', 'salu-dxbtz' ),
			'label' => __( 'Banner photo (wide, top of page)', 'salu-dxbtz' ),
			'max'   => 1,
		),
		'industrial'           => array(
			'page'  => __( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ),
			'label' => __( 'Product photos (the first one is featured)', 'salu-dxbtz' ),
			'max'   => 30,
		),
		'electronics'          => array(
			'page'  => __( 'Electronics & Technology', 'salu-dxbtz' ),
			'label' => __( 'Product photos (the first one is featured)', 'salu-dxbtz' ),
			'max'   => 30,
		),
		'wholesale'            => array(
			'page'  => __( 'Wholesale & Business Procurement', 'salu-dxbtz' ),
			'label' => __( 'Product photos (the first one is featured)', 'salu-dxbtz' ),
			'max'   => 30,
		),
		'contact_side'         => array(
			'page'  => __( 'Contact', 'salu-dxbtz' ),
			'label' => __( 'Contact page photo (optional, keep it small)', 'salu-dxbtz' ),
			'max'   => 1,
		),
	);
}

/**
 * Content hash of a Media Library file, or '' when the file is missing.
 *
 * @param int $id Attachment ID.
 * @return string
 */
function salu_photo_hash( $id ) {
	$file = get_attached_file( $id );
	if ( ! $file || ! is_readable( $file ) ) {
		return '';
	}
	$hash = md5_file( $file );
	return false === $hash ? '' : $hash;
}

/**
 * Returns the photos for a placement, ready to display. Photos whose Media Library
 * item was deleted are skipped.
 *
 * @param string $key Placement key.
 * @return array<int,array>
 */
function salu_photo_items( $key ) {
	$raw = get_option( 'salu_photos_' . $key, null );

	// Gallery photos saved by the first version of this screen (plain IDs).
	if ( null === $raw && in_array( $key, array( 'industrial', 'electronics', 'wholesale' ), true ) ) {
		$raw = array();
		foreach ( (array) get_option( 'salu_gallery_' . $key, array() ) as $old_id ) {
			$raw[] = array( 'id' => (int) $old_id );
		}
	}

	$items = array();
	foreach ( (array) $raw as $row ) {
		$id  = isset( $row['id'] ) ? (int) $row['id'] : 0;
		$src = $id ? wp_get_attachment_image_src( $id, 'large' ) : false;
		if ( ! $src ) {
			continue;
		}

		$custom_alt = isset( $row['alt'] ) ? (string) $row['alt'] : '';
		$media_alt  = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$alt        = '' !== trim( $custom_alt ) ? $custom_alt : $media_alt;
		if ( '' === trim( $alt ) ) {
			$alt = get_the_title( $id );
		}

		$items[] = array(
			'id'         => $id,
			'url'        => $src[0],
			'width'      => (int) $src[1],
			'height'     => (int) $src[2],
			'alt'        => $alt,
			'alt_custom' => $custom_alt,
			'title'      => (string) ( $row['title'] ?? '' ),
			'text'       => (string) ( $row['text'] ?? '' ),
			'button'     => (string) ( $row['button'] ?? '' ),
			'link'       => (string) ( $row['link'] ?? '' ),
			'details'    => (string) ( $row['details'] ?? '' ),
		);
	}
	return $items;
}

/**
 * Outputs an <img> tag for a photo (with fixed dimensions and the editable alt text).
 *
 * @param array  $item  Photo from salu_photo_items().
 * @param string $sizes Sizes attribute.
 * @param bool   $lazy  Whether to lazy-load (use false for the first, above-the-fold photo).
 */
function salu_photo_img( array $item, $sizes = '(max-width: 768px) 100vw, 50vw', $lazy = true ) {
	printf(
		'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" sizes="%5$s" decoding="async"%6$s />',
		esc_url( $item['url'] ),
		esc_attr( $item['alt'] ),
		(int) $item['width'],
		(int) $item['height'],
		esc_attr( $sizes ),
		$lazy ? ' loading="lazy"' : ''
	);
}

/**
 * Outputs a button for a photo when it has a label. Links to the quotation page
 * when no link is set.
 *
 * @param array $item Photo from salu_photo_items().
 */
function salu_photo_button( array $item ) {
	if ( '' === $item['button'] ) {
		return;
	}
	$href = '' !== $item['link'] ? $item['link'] : salu_page_url( 'contact' );
	printf(
		'<a class="btn btn-primary" href="%1$s">%2$s</a>',
		esc_url( $href ),
		esc_html( $item['button'] )
	);
}

/**
 * Wide banner photo (home hero, contact page).
 *
 * @param string $key Placement key.
 */
function salu_render_photo_banner( $key ) {
	$items = salu_photo_items( $key );
	if ( empty( $items ) ) {
		return;
	}
	$item = $items[0];
	?>
	<section class="section photo-banner-section">
		<div class="container">
			<figure class="photo photo--wide">
				<?php salu_photo_img( $item, '100vw', false ); ?>
			</figure>
			<?php if ( '' !== $item['title'] || '' !== $item['text'] ) : ?>
				<div class="photo-caption">
					<?php if ( '' !== $item['title'] ) : ?>
						<h2><?php echo esc_html( $item['title'] ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $item['text'] ) : ?>
						<p><?php echo esc_html( $item['text'] ); ?></p>
					<?php endif; ?>
					<?php salu_photo_button( $item ); ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Image and text side by side.
 *
 * @param array $item    Photo from salu_photo_items().
 * @param bool  $reverse Put the text on the left instead of the right.
 */
function salu_render_photo_split( array $item, $reverse = false ) {
	?>
	<div class="split<?php echo $reverse ? ' split--reverse' : ''; ?>">
		<figure class="photo split-media">
			<?php salu_photo_img( $item ); ?>
		</figure>
		<div class="split-text">
			<?php if ( '' !== $item['title'] ) : ?>
				<h2><?php echo esc_html( $item['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $item['text'] ) : ?>
				<p class="lead"><?php echo esc_html( $item['text'] ); ?></p>
			<?php endif; ?>
			<?php salu_photo_button( $item ); ?>
		</div>
	</div>
	<?php
}

/**
 * Card with the photo on top, a title, a short description and a button.
 *
 * @param array $item Photo from salu_photo_items().
 */
function salu_render_photo_card( array $item ) {
	?>
	<article class="photo-card">
		<figure class="photo">
			<?php salu_photo_img( $item ); ?>
		</figure>
		<div class="photo-card-body">
			<?php if ( '' !== $item['title'] ) : ?>
				<h3><?php echo esc_html( $item['title'] ); ?></h3>
			<?php endif; ?>
			<?php if ( '' !== $item['text'] ) : ?>
				<p><?php echo esc_html( $item['text'] ); ?></p>
			<?php endif; ?>
			<?php salu_photo_button( $item ); ?>
		</div>
	</article>
	<?php
}

/**
 * Photo strip at the top of a category card. Empty when there is no photo.
 *
 * @param string $key Placement key.
 */
function salu_render_card_photo( $key ) {
	$items = salu_photo_items( $key );
	if ( empty( $items ) ) {
		return;
	}
	?>
	<figure class="photo card-photo">
		<?php salu_photo_img( $items[0], '(max-width: 900px) 100vw, 33vw' ); ?>
	</figure>
	<?php
}

/**
 * Loads the media picker and the screen script, only on this screen.
 * The screen is registered as a console page in inc/console.php.
 *
 * @param string $hook Current admin page hook.
 */
function salu_page_images_assets( $hook ) {
	// Read-only check of the screen slug; no data is taken from it.
	$screen = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'salu-page-images' !== $screen ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'salu-page-images', get_theme_file_uri( 'assets/js/page-images.js' ), array(), SALU_VERSION, true );
	wp_enqueue_style( 'salu-page-images', get_theme_file_uri( 'assets/css/page-images.css' ), array(), SALU_VERSION );
}
add_action( 'admin_enqueue_scripts', 'salu_page_images_assets' );

/**
 * Outputs one photo row in the admin: thumbnail, fields and tools.
 *
 * @param array $item Photo from salu_photo_items().
 * @param bool  $featurable Whether this section has a featured photo (the first one).
 */
function salu_admin_photo_row( array $item, $featurable ) {
	$thumb = wp_get_attachment_image_url( $item['id'], 'medium_large' );
	?>
	<li class="salu-pi-item" data-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
		<img src="<?php echo esc_url( (string) $thumb ); ?>" alt="" width="150" height="100" />
		<div class="salu-pi-fields">
			<input type="hidden" data-field="id" value="<?php echo esc_attr( (string) $item['id'] ); ?>" />
			<label><?php esc_html_e( 'Title', 'salu-dxbtz' ); ?>
				<input type="text" data-field="title" maxlength="120" value="<?php echo esc_attr( $item['title'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Brake pads for light commercial vehicles', 'salu-dxbtz' ); ?>" />
			</label>
			<label><?php esc_html_e( 'Description', 'salu-dxbtz' ); ?>
				<textarea data-field="text" rows="3" maxlength="400" placeholder="<?php esc_attr_e( 'One or two sentences: what it is, who it is for, and why it matters to the buyer.', 'salu-dxbtz' ); ?>"><?php echo esc_textarea( $item['text'] ); ?></textarea>
			</label>
			<?php if ( $featurable ) : ?>
				<label><?php esc_html_e( 'Detailed description (shown when a visitor clicks Details)', 'salu-dxbtz' ); ?>
					<textarea data-field="details" rows="6" maxlength="3000" placeholder="<?php esc_attr_e( 'Materials, specifications, compatibility, minimum order, lead time. Separate paragraphs with a blank line.', 'salu-dxbtz' ); ?>"><?php echo esc_textarea( $item['details'] ); ?></textarea>
				</label>
			<?php endif; ?>
			<label><?php esc_html_e( 'Alt text (describes the photo for screen readers and search engines)', 'salu-dxbtz' ); ?>
				<input type="text" data-field="alt" maxlength="150" value="<?php echo esc_attr( $item['alt_custom'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Set of brake pads on a workbench', 'salu-dxbtz' ); ?>" />
			</label>
			<label><?php esc_html_e( 'Button text (optional)', 'salu-dxbtz' ); ?>
				<input type="text" data-field="button" maxlength="40" value="<?php echo esc_attr( $item['button'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Request a quote', 'salu-dxbtz' ); ?>" />
			</label>
			<label><?php esc_html_e( 'Button link (optional, leave empty for the quotation page)', 'salu-dxbtz' ); ?>
				<input type="text" data-field="link" maxlength="255" value="<?php echo esc_attr( $item['link'] ); ?>" />
			</label>
		</div>
		<div class="salu-pi-tools">
			<?php if ( $featurable ) : ?>
				<button type="button" class="button-link salu-pi-feature"><?php esc_html_e( 'Make featured', 'salu-dxbtz' ); ?></button>
			<?php endif; ?>
			<button type="button" class="button-link salu-pi-replace"><?php esc_html_e( 'Replace photo', 'salu-dxbtz' ); ?></button>
			<button type="button" class="button-link salu-pi-move" data-dir="-1"><?php esc_html_e( 'Move up', 'salu-dxbtz' ); ?></button>
			<button type="button" class="button-link salu-pi-move" data-dir="1"><?php esc_html_e( 'Move down', 'salu-dxbtz' ); ?></button>
			<button type="button" class="button-link salu-pi-remove"><?php esc_html_e( 'Remove from section', 'salu-dxbtz' ); ?></button>
		</div>
	</li>
	<?php
}

/**
 * Renders the Page Images screen: one card per placement.
 */
function salu_render_page_images() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage these photos.', 'salu-dxbtz' ) );
	}

	// Display only, no action is taken from these values.
	$saved   = isset( $_GET['salu_saved'] ) ? sanitize_key( wp_unslash( $_GET['salu_saved'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$skipped = isset( $_GET['salu_skipped'] ) ? absint( $_GET['salu_skipped'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap salu-pi">
		<h1><?php esc_html_e( 'Page Images', 'salu-dxbtz' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Add a photo, then fill in its title, description and alt text. Write each description in one or two sentences that name the product or service and explain why it matters to the buyer. "Make featured" moves a photo to the front, "Replace photo" swaps the picture and keeps its text. Removing a photo from a section does not delete it from the Media Library. Click Save for each section.', 'salu-dxbtz' ); ?>
		</p>

		<?php if ( 'ok' === $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved. The website has been updated.', 'salu-dxbtz' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $skipped > 0 ) : ?>
			<div class="notice notice-warning is-dismissible"><p>
				<?php echo esc_html( sprintf( /* translators: %d: number of photos */ _n( '%d photo was skipped because it is already used in another section or is the same picture as one already used.', '%d photos were skipped because they are already used in another section or are the same picture as one already used.', $skipped, 'salu-dxbtz' ), $skipped ) ); ?>
			</p></div>
		<?php endif; ?>

		<div class="salu-pi-grid">
			<?php foreach ( salu_photo_placements() as $key => $placement ) : ?>
				<?php $items = salu_photo_items( $key ); ?>
				<form class="salu-pi-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-max="<?php echo esc_attr( (string) $placement['max'] ); ?>" data-featurable="<?php echo in_array( $key, array( 'industrial', 'electronics', 'wholesale' ), true ) ? '1' : '0'; ?>">
					<input type="hidden" name="action" value="salu_save_photos" />
					<input type="hidden" name="placement" value="<?php echo esc_attr( $key ); ?>" />
					<?php wp_nonce_field( 'salu_save_photos' ); ?>

					<header class="salu-pi-card-head">
						<div>
							<p class="salu-pi-page"><?php echo esc_html( $placement['page'] ); ?></p>
							<h2><?php echo esc_html( $placement['label'] ); ?></h2>
						</div>
						<span class="salu-pi-count"><?php echo esc_html( sprintf( '%1$d / %2$d', count( $items ), (int) $placement['max'] ) ); ?></span>
					</header>

					<p class="salu-pi-empty" <?php echo empty( $items ) ? '' : 'hidden'; ?>>
						<?php esc_html_e( 'No photo yet. This part of the website shows only text until you add one.', 'salu-dxbtz' ); ?>
					</p>

					<ol class="salu-pi-list">
						<?php foreach ( $items as $item ) : ?>
							<?php salu_admin_photo_row( $item, in_array( $key, array( 'industrial', 'electronics', 'wholesale' ), true ) ); ?>
						<?php endforeach; ?>
					</ol>

					<div class="salu-pi-actions">
						<button type="button" class="button salu-pi-upload"><?php esc_html_e( 'Add photo', 'salu-dxbtz' ); ?></button>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'salu-dxbtz' ); ?></button>
					</div>
				</form>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Saves one placement from the Page Images screen.
 *
 * Only the reference to each Media Library item is stored here. Nothing is deleted from
 * the Media Library.
 */
function salu_save_photos() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage these photos.', 'salu-dxbtz' ) );
	}
	check_admin_referer( 'salu_save_photos' );

	$placements = salu_photo_placements();
	$key        = isset( $_POST['placement'] ) ? sanitize_key( wp_unslash( $_POST['placement'] ) ) : '';
	if ( ! isset( $placements[ $key ] ) ) {
		wp_die( esc_html__( 'Unknown section.', 'salu-dxbtz' ) );
	}

	// Photos already used in other sections: by attachment ID and by file content.
	$used_ids    = array();
	$used_hashes = array();
	foreach ( array_keys( $placements ) as $other ) {
		if ( $other === $key ) {
			continue;
		}
		foreach ( salu_photo_items( $other ) as $item ) {
			$used_ids[ $item['id'] ] = true;
			$hash                    = salu_photo_hash( $item['id'] );
			if ( '' !== $hash ) {
				$used_hashes[ $hash ] = true;
			}
		}
	}

	$rows    = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array();
	$clean   = array();
	$skipped = 0;

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['id'] ) ? absint( $row['id'] ) : 0;
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			continue;
		}

		// Same photo twice in this section: keep the first.
		$already_here = false;
		foreach ( $clean as $kept ) {
			if ( $kept['id'] === $id ) {
				$already_here = true;
				break;
			}
		}
		if ( $already_here ) {
			continue;
		}

		// Used in another section, or the same picture uploaded again.
		$hash = salu_photo_hash( $id );
		if ( isset( $used_ids[ $id ] ) || ( '' !== $hash && isset( $used_hashes[ $hash ] ) ) ) {
			++$skipped;
			continue;
		}
		if ( '' !== $hash ) {
			$used_hashes[ $hash ] = true;
		}
		$used_ids[ $id ] = true;

		$clean[] = array(
			'id'     => $id,
			'title'  => isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '',
			'text'   => isset( $row['text'] ) ? sanitize_textarea_field( $row['text'] ) : '',
			'alt'    => isset( $row['alt'] ) ? sanitize_text_field( $row['alt'] ) : '',
			'details' => isset( $row['details'] ) ? sanitize_textarea_field( $row['details'] ) : '',
			'button' => isset( $row['button'] ) ? sanitize_text_field( $row['button'] ) : '',
			'link'   => isset( $row['link'] ) ? esc_url_raw( $row['link'] ) : '',
		);

		if ( count( $clean ) >= $placements[ $key ]['max'] ) {
			break;
		}
	}

	update_option( 'salu_photos_' . $key, $clean, false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'         => 'salu-page-images',
				'salu_saved'   => 'ok',
				'salu_skipped' => $skipped,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_salu_save_photos', 'salu_save_photos' );

/**
 * Splits a long description into paragraphs (a blank line starts a new paragraph).
 *
 * @param string $text Plain text from the admin.
 * @return string HTML.
 */
function salu_photo_paragraphs( $text ) {
	$html  = '';
	$parts = preg_split( '/\n\s*\n/', trim( (string) $text ) );
	foreach ( (array) $parts as $part ) {
		$part = trim( $part );
		if ( '' !== $part ) {
			$html .= '<p>' . nl2br( esc_html( $part ) ) . '</p>';
		}
	}
	return $html;
}

/**
 * Details and Request a Quote buttons for a product.
 *
 * @param array $item Photo from salu_photo_items().
 */
function salu_render_product_actions( array $item ) {
	$href = '' !== $item['link'] ? $item['link'] : salu_page_url( 'contact' );
	?>
	<div class="product-actions">
		<button type="button" class="btn btn-ghost product-details-toggle" aria-expanded="false" aria-controls="product-details-<?php echo esc_attr( (string) $item['id'] ); ?>"><?php esc_html_e( 'Details', 'salu-dxbtz' ); ?></button>
		<a class="btn btn-primary" href="<?php echo esc_url( $href ); ?>"><?php esc_html_e( 'Request a Quote', 'salu-dxbtz' ); ?></a>
	</div>
	<?php
}

/**
 * Expanded details panel for one product. Each product has its own panel, keyed by its ID.
 * Falls back to the short description when no detailed description is entered.
 *
 * @param array $item Photo from salu_photo_items().
 */
function salu_render_product_panel( array $item ) {
	$details = '' !== trim( $item['details'] ) ? $item['details'] : $item['text'];
	?>
	<div class="product-details" id="product-details-<?php echo esc_attr( (string) $item['id'] ); ?>" aria-hidden="true">
		<div class="product-details-inner">
			<div class="product-details-body">
				<?php if ( '' !== $item['title'] ) : ?>
					<h3 class="product-details-title"><?php echo esc_html( $item['title'] ); ?></h3>
				<?php endif; ?>
				<div class="product-details-text"><?php echo salu_photo_paragraphs( $details ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside salu_photo_paragraphs(). ?></div>
				<button type="button" class="btn btn-primary product-details-ok"><?php esc_html_e( 'OK', 'salu-dxbtz' ); ?></button>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Product card for the service pages: photo, title, description, buttons and panel.
 *
 * @param array $item Photo from salu_photo_items().
 */
function salu_render_product_card( array $item ) {
	?>
	<article class="photo-card product-card">
		<figure class="photo">
			<?php salu_photo_img( $item ); ?>
		</figure>
		<div class="photo-card-body">
			<?php if ( '' !== $item['title'] ) : ?>
				<h3><?php echo esc_html( $item['title'] ); ?></h3>
			<?php endif; ?>
			<?php if ( '' !== $item['text'] ) : ?>
				<p><?php echo esc_html( $item['text'] ); ?></p>
			<?php endif; ?>
			<?php salu_render_product_actions( $item ); ?>
		</div>
		<?php salu_render_product_panel( $item ); ?>
	</article>
	<?php
}

/**
 * Featured product: photo with text and buttons, and its details panel below.
 *
 * @param array $item Photo from salu_photo_items().
 */
function salu_render_product_split( array $item ) {
	?>
	<div class="product-feature">
		<div class="split">
			<figure class="photo split-media">
				<?php salu_photo_img( $item ); ?>
			</figure>
			<div class="split-text">
				<?php if ( '' !== $item['title'] ) : ?>
					<h2><?php echo esc_html( $item['title'] ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $item['text'] ) : ?>
					<p class="lead"><?php echo esc_html( $item['text'] ); ?></p>
				<?php endif; ?>
				<?php salu_render_product_actions( $item ); ?>
			</div>
		</div>
		<?php salu_render_product_panel( $item ); ?>
	</div>
	<?php
}

/**
 * Keeps product details (and the open/close behaviour) working on the public site.
 */
function salu_product_details_assets() {
	wp_enqueue_script( 'salu-product-details', get_theme_file_uri( 'assets/js/product-details.js' ), array(), SALU_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'salu_product_details_assets' );
