<?php
/**
 * Products screens in the SALU console: list, add, edit and delete.
 *
 * Only users with edit_theme_options (administrators) can manage products, as before for
 * the product photos. Every form uses a nonce, and every value is sanitised and validated
 * on the server before it is saved.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notice messages used by the product screens (added to the console's notice list).
 */
add_filter(
	'salu_console_notices',
	static function ( $map ) {
		return array_merge(
			$map,
			array(
				'product_saved'        => array( 'ok', __( 'The product has been saved.', 'salu-dxbtz' ) ),
				'product_deleted'      => array( 'ok', __( 'The product was deleted. Its photos remain in the Media Library.', 'salu-dxbtz' ) ),
				'product_missing'      => array( 'error', __( 'That product no longer exists.', 'salu-dxbtz' ) ),
				'product_name'         => array( 'error', __( 'Please enter a product name of at least 2 characters. Nothing was saved.', 'salu-dxbtz' ) ),
				'product_category'     => array( 'error', __( 'Please choose a category. Nothing was saved.', 'salu-dxbtz' ) ),
				'product_price'        => array( 'error', __( 'Enter the selling price as a number, for example 12500 or 12500.50. The price is required and is shown to customers. Nothing was saved.', 'salu-dxbtz' ) ),
				'product_sale_price'   => array( 'error', __( 'The sale price must be a number, lower than the regular price, and needs a regular price. Nothing was saved.', 'salu-dxbtz' ) ),
				'product_availability' => array( 'error', __( 'Please choose a valid availability. Nothing was saved.', 'salu-dxbtz' ) ),
				'product_photo_limit'  => array( 'error', sprintf( /* translators: %d: maximum number of photos. */ __( 'A product can have up to %d photos. Remove some photos and try again. Nothing was saved.', 'salu-dxbtz' ), SALU_PRODUCT_MAX_PHOTOS ) ),
				'product_file'         => array( 'error', __( 'Each photo must be a JPG, PNG or WebP file no larger than 5 MB. The product was saved without the rejected photos.', 'salu-dxbtz' ) ),
				'product_upload'       => array( 'error', __( 'Some photos could not be uploaded. Please try again. The product was saved.', 'salu-dxbtz' ) ),
				'product_error'        => array( 'error', __( 'The product could not be saved. Please try again.', 'salu-dxbtz' ) ),
				'product_gtin'         => array( 'error', __( 'The barcode (GTIN) must contain only digits: 8, 12, 13 or 14 of them. Leave it empty if you do not have one. Nothing was saved.', 'salu-dxbtz' ) ),
			)
		);
	}
);

/**
 * Registers the Products screen in the console menu.
 */
function salu_console_products_menu() {
	add_submenu_page(
		SALU_CONSOLE_SLUG,
		__( 'Products', 'salu-dxbtz' ),
		__( 'Products', 'salu-dxbtz' ),
		'edit_theme_options',
		'salu-products',
		'salu_console_screen_products'
	);
}
add_action( 'admin_menu', 'salu_console_products_menu', 6 );

/* ------------------------------------------------------------------------------------
 * Screens
 * ---------------------------------------------------------------------------------- */

/**
 * Products screen: the list, or the add/edit form when ?action=new or ?product=ID is set.
 */
function salu_console_screen_products() {
	salu_console_require( 'edit_theme_options' );

	// Read-only: selects which screen to show.
	$product_id = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$is_new     = isset( $_GET['action'] ) && 'new' === sanitize_key( wp_unslash( $_GET['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( $product_id || $is_new ) {
		salu_console_product_form( $product_id );
		return;
	}
	salu_console_product_list();
}

/**
 * The product list, with search, a category filter and the main product actions.
 */
function salu_console_product_list() {
	// Read-only filters for the list.
	$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$category = isset( $_GET['cat'] ) ? sanitize_key( wp_unslash( $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$args = array(
		'post_type'      => SALU_PRODUCT_POST_TYPE,
		'post_status'    => array( 'publish', 'draft' ),
		'posts_per_page' => 20,
		'paged'          => $paged,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
	);
	if ( '' !== $search ) {
		$args['s'] = $search;
	}
	if ( isset( salu_product_categories()[ $category ] ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => SALU_PRODUCT_TAXONOMY,
				'field'    => 'slug',
				'terms'    => $category,
			),
		);
	}
	$query = new WP_Query( $args );
	?>
	<div class="sc-page">
		<?php
		salu_console_head(
			__( 'Products', 'salu-dxbtz' ),
			__( 'The products shown in each service category, with their photos, prices, availability and details. Hidden products stay saved but are not shown on the website.', 'salu-dxbtz' )
		);
		?>

		<section class="sc-card sc-card--flush">
			<form class="sc-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="salu-products" />
				<label class="sc-search">
					<?php echo salu_console_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search products', 'salu-dxbtz' ); ?></span>
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Product name or description', 'salu-dxbtz' ); ?>" />
				</label>
				<label class="sc-field sc-field--inline">
					<span class="screen-reader-text"><?php esc_html_e( 'Category', 'salu-dxbtz' ); ?></span>
					<select name="cat">
						<option value=""><?php esc_html_e( 'All categories', 'salu-dxbtz' ); ?></option>
						<?php foreach ( salu_product_categories() as $slug => $name ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $category, $slug ); ?>><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button type="submit" class="sc-btn sc-btn--ghost"><?php esc_html_e( 'Filter', 'salu-dxbtz' ); ?></button>
				<a class="sc-btn sc-btn--primary" href="<?php echo esc_url( salu_console_url( 'salu-products', array( 'action' => 'new' ) ) ); ?>"><?php echo salu_console_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?><span><?php esc_html_e( 'Add product', 'salu-dxbtz' ); ?></span></a>
			</form>

			<?php if ( ! $query->have_posts() ) : ?>
				<p class="sc-empty sc-empty--pad"><?php esc_html_e( 'No products match these filters. Add a product to show it on the website.', 'salu-dxbtz' ); ?></p>
			<?php else : ?>
				<div class="sc-table-wrap">
<div class="sc-table-scroll">
					<table class="sc-table sc-table--products">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Photo', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Product', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Price', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Availability', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'On website', 'salu-dxbtz' ); ?></th>
								<th scope="col" class="sc-col-actions"><?php esc_html_e( 'Actions', 'salu-dxbtz' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							while ( $query->have_posts() ) :
								$query->the_post();
								$product = salu_product_get( get_the_ID() );
								if ( ! $product ) {
									continue;
								}
								?>
								<tr>
									<td>
										<span class="sc-thumb-sm">
											<?php if ( ! empty( $product['images'] ) ) : ?>
												<img src="<?php echo esc_url( $product['images'][0]['card_url'] ); ?>" alt="" width="72" height="52" loading="lazy" />
											<?php endif; ?>
										</span>
									</td>
									<td>
										<strong><?php echo esc_html( $product['name'] ); ?></strong>
										<span class="sc-muted sc-block"><?php echo esc_html( $product['category_name'] ?: __( 'No category', 'salu-dxbtz' ) ); ?></span>
									</td>
									<td>
										<?php if ( null === $product['price'] ) : ?>
											<span class="pill pill--rejected"><?php esc_html_e( 'Missing price: hidden from the website', 'salu-dxbtz' ); ?></span>
										<?php elseif ( null !== $product['sale_price'] ) : ?>
											<strong><?php echo esc_html( salu_format_price( $product['sale_price'] ) ); ?></strong>
											<span class="sc-muted sc-block"><s><?php echo esc_html( salu_format_price( $product['price'] ) ); ?></s></span>
										<?php else : ?>
											<?php echo esc_html( salu_format_price( $product['price'] ) ); ?>
										<?php endif; ?>
									</td>
									<td><span class="sc-tag"><?php echo esc_html( $product['availability_label'] ); ?></span></td>
									<td>
										<?php if ( $product['visible'] ) : ?>
											<span class="sc-pill sc-pill--completed"><?php esc_html_e( 'Shown', 'salu-dxbtz' ); ?></span>
										<?php else : ?>
											<span class="sc-pill sc-pill--hidden"><?php esc_html_e( 'Hidden', 'salu-dxbtz' ); ?></span>
										<?php endif; ?>
									</td>
									<td class="sc-col-actions sc-actions-row">
										<a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( salu_console_url( 'salu-products', array( 'product' => $product['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'salu-dxbtz' ); ?></a>
										<?php if ( $product['visible'] ) : ?>
											<a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( $product['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'salu-dxbtz' ); ?></a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endwhile; ?>
						</tbody>
					</table>
</div>
				</div>
				<?php wp_reset_postdata(); ?>

				<?php if ( $query->max_num_pages > 1 ) : ?>
					<nav class="sc-pager" aria-label="<?php esc_attr_e( 'Pages of products', 'salu-dxbtz' ); ?>">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%', salu_console_url( 'salu-products', array( 's' => $search, 'cat' => $category ) ) ),
									'format'    => '',
									'current'   => $paged,
									'total'     => (int) $query->max_num_pages,
									'prev_text' => __( 'Previous', 'salu-dxbtz' ),
									'next_text' => __( 'Next', 'salu-dxbtz' ),
								)
							)
						);
						?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</div>
	<?php
}

/**
 * Values for the product form. After a failed save, the values the admin typed are shown
 * again (kept for a few minutes, for this admin only).
 *
 * @param int $product_id Product ID, or 0 for a new product.
 * @return array<string,mixed>
 */
function salu_console_product_form_values( $product_id ) {
	$old_key = 'salu_product_old_' . get_current_user_id();
	$old     = get_transient( $old_key );
	if ( is_array( $old ) && (int) ( $old['product_id'] ?? 0 ) === (int) $product_id ) {
		delete_transient( $old_key );
		return $old;
	}

	$product = $product_id ? salu_product_get( $product_id ) : null;
	if ( ! $product ) {
		return array(
			'name'         => '',
			'category'     => '',
			'short'        => '',
			'description'  => '',
			'specs'        => '',
			'features'     => '',
			'price'        => '',
			'sale_price'   => '',
			'availability' => 'on_order',
			'visible'      => true,
			'order'        => 0,
		);
	}

	return array(
		'name'         => $product['name'],
		'category'     => $product['category'],
		'short'        => $product['short'],
		'description'  => $product['description'],
		'specs'        => implode(
			"\n",
			array_map(
				static function ( $row ) {
					return '' !== $row['value'] ? $row['label'] . ': ' . $row['value'] : $row['label'];
				},
				$product['specs']
			)
		),
		'features'     => implode( "\n", $product['features'] ),
		'price'        => null === $product['price'] ? '' : number_format( $product['price'], 2, '.', '' ),
		'sale_price'   => null === $product['sale_price'] ? '' : number_format( $product['sale_price'], 2, '.', '' ),
		'availability' => $product['availability'],
		'visible'      => $product['visible'],
		'order'        => $product['order'],
	);
}

/**
 * Add or edit form for one product.
 *
 * @param int $product_id Product ID, or 0 for a new product.
 */
/**
 * Search and sharing values for the product form (empty strings for a new product).
 *
 * @param int $product_id Product ID, or 0.
 * @return array<string,string|bool>
 */
function salu_product_seo_form_values( $product_id ) {
	$product_id = (int) $product_id;
	$seo        = salu_seo_get( $product_id );
	$post       = $product_id ? get_post( $product_id ) : null;
	$meta       = static function ( $key ) use ( $product_id ) {
		return $product_id ? (string) get_post_meta( $product_id, $key, true ) : '';
	};

	return array(
		'slug'            => $post ? $post->post_name : '',
		'seo_title'       => $seo['title'],
		'seo_description' => $seo['description'],
		'seo_keyword'     => $seo['keyword'],
		'seo_noindex'     => $seo['noindex'],
		'image_alt'       => $meta( '_salu_image_alt' ),
		'brand'           => $meta( '_salu_brand' ),
		'mpn'             => $meta( '_salu_mpn' ),
		'sku'             => $meta( '_salu_sku' ),
		'gtin'            => $meta( '_salu_gtin' ),
	);
}

function salu_console_product_form( $product_id ) {
	$product = $product_id ? salu_product_get( $product_id ) : null;
	if ( $product_id && ! $product ) {
		wp_safe_redirect( salu_console_url( 'salu-products', array( 'salu_notice' => 'product_missing' ) ) );
		exit;
	}

	$values     = salu_console_product_form_values( $product_id ) + salu_product_seo_form_values( $product_id );
	$categories = salu_product_categories();
	$options    = salu_product_availability_options();
	$currency   = (string) get_theme_mod( 'salu_currency', 'TZS' );
	$images     = $product ? $product['images'] : array();
	$title      = $product ? $product['name'] : __( 'New product', 'salu-dxbtz' );
	?>
	<div class="sc-page">
		<nav class="sc-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'salu-dxbtz' ); ?>">
			<a href="<?php echo esc_url( salu_console_url( 'salu-products' ) ); ?>"><?php esc_html_e( 'Products', 'salu-dxbtz' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html( $title ); ?></span>
		</nav>

		<?php salu_console_head( $title, __( 'Fill in the details customers will see. Use a blank line between paragraphs of the full description.', 'salu-dxbtz' ) ); ?>

		<form class="sc-form sc-product-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="salu_console_product_save" />
			<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product_id ); ?>" />
			<?php wp_nonce_field( 'salu_console_product_' . $product_id ); ?>

			<div class="sc-split sc-split--detail">
				<div class="sc-stack">
					<section class="sc-card">
						<header class="sc-card__head"><h2><?php esc_html_e( 'Product details', 'salu-dxbtz' ); ?></h2></header>
						<label class="sc-field">
							<span><?php esc_html_e( 'Product name', 'salu-dxbtz' ); ?> <span class="req">*</span></span>
							<input type="text" name="name" required minlength="2" maxlength="150" value="<?php echo esc_attr( $values['name'] ); ?>" />
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Category', 'salu-dxbtz' ); ?> <span class="req">*</span></span>
							<select name="category" required>
								<option value=""><?php esc_html_e( 'Choose a category', 'salu-dxbtz' ); ?></option>
								<?php foreach ( $categories as $slug => $name ) : ?>
									<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $values['category'], $slug ); ?>><?php echo esc_html( $name ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Short description (shown in listings)', 'salu-dxbtz' ); ?></span>
							<textarea name="short" rows="2" maxlength="300"><?php echo esc_textarea( $values['short'] ); ?></textarea>
							<small><?php esc_html_e( 'One or two sentences: what it is and who it is for.', 'salu-dxbtz' ); ?></small>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Full description', 'salu-dxbtz' ); ?></span>
							<textarea name="description" rows="8" maxlength="5000"><?php echo esc_textarea( $values['description'] ); ?></textarea>
							<small><?php esc_html_e( 'Shown on the product details page. Leave a blank line between paragraphs.', 'salu-dxbtz' ); ?></small>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Specifications', 'salu-dxbtz' ); ?></span>
							<textarea name="specs" rows="6" maxlength="4000" placeholder="<?php esc_attr_e( "Material: Ceramic\nWeight: 1.2 kg\nCompatibility: Toyota Hilux 2015-2020", 'salu-dxbtz' ); ?>"><?php echo esc_textarea( $values['specs'] ); ?></textarea>
							<small><?php esc_html_e( 'One per line, as "Name: value".', 'salu-dxbtz' ); ?></small>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Key features', 'salu-dxbtz' ); ?></span>
							<textarea name="features" rows="5" maxlength="4000"><?php echo esc_textarea( $values['features'] ); ?></textarea>
							<small><?php esc_html_e( 'One feature per line.', 'salu-dxbtz' ); ?></small>
						</label>
					</section>

					<section class="sc-card">
						<header class="sc-card__head"><h2><?php esc_html_e( 'Translations', 'salu-dxbtz' ); ?></h2></header>
						<?php salu_product_translation_fields( (int) $product_id ); ?>
					</section>
				</div>

				<div class="sc-stack">
					<section class="sc-card">
						<header class="sc-card__head"><h2><?php esc_html_e( 'Photos', 'salu-dxbtz' ); ?></h2></header>
						<?php if ( ! empty( $images ) ) : ?>
							<p class="sc-muted"><?php esc_html_e( 'Choose the main photo. Tick Remove to take a photo off this product (it stays in the Media Library).', 'salu-dxbtz' ); ?></p>
							<ul class="sc-img-grid">
								<?php foreach ( $images as $index => $image ) : ?>
									<li class="sc-img-item">
										<img src="<?php echo esc_url( $image['card_url'] ); ?>" alt="" width="<?php echo esc_attr( (string) $image['card_width'] ); ?>" height="<?php echo esc_attr( (string) $image['card_height'] ); ?>" loading="lazy" />
										<label class="sc-img-opt">
											<input type="radio" name="main_image" value="<?php echo esc_attr( (string) $image['id'] ); ?>" <?php checked( 0 === $index ); ?> />
											<?php esc_html_e( 'Main photo', 'salu-dxbtz' ); ?>
										</label>
										<label class="sc-img-opt">
											<input type="checkbox" name="remove_images[]" value="<?php echo esc_attr( (string) $image['id'] ); ?>" />
											<?php esc_html_e( 'Remove', 'salu-dxbtz' ); ?>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="sc-empty"><?php esc_html_e( 'No photos yet. Add at least one so the product shows in listings.', 'salu-dxbtz' ); ?></p>
						<?php endif; ?>

						<label class="sc-field">
							<span><?php esc_html_e( 'Add photos', 'salu-dxbtz' ); ?></span>
							<input type="file" name="product_images[]" multiple accept="image/jpeg,image/png,image/webp" />
							<small><?php
							/* translators: %d: maximum number of photos per product. */
							echo esc_html( sprintf( __( 'JPG, PNG or WebP, up to 5 MB each. Up to %d photos per product.', 'salu-dxbtz' ), SALU_PRODUCT_MAX_PHOTOS ) );
							?></small>
						</label>
					</section>

					<section class="sc-card">
						<header class="sc-card__head"><h2><?php esc_html_e( 'Price and availability', 'salu-dxbtz' ); ?></h2></header>
						<div class="sc-form-row">
							<label class="sc-field">
								<span><?php
								/* translators: %s: currency code. */
								echo esc_html( sprintf( __( 'Price (%s)', 'salu-dxbtz' ), $currency ) );
								?></span>
								<input type="text" name="price" inputmode="decimal" maxlength="13" required placeholder="<?php esc_attr_e( 'e.g. 12500.00', 'salu-dxbtz' ); ?>" value="<?php echo esc_attr( $values['price'] ); ?>" />
								<small><?php esc_html_e( 'Required. Shown to customers on the website and in the listing.', 'salu-dxbtz' ); ?></small>
							</label>
							<label class="sc-field">
								<span><?php esc_html_e( 'Discounted price (optional)', 'salu-dxbtz' ); ?></span>
								<input type="text" name="sale_price" inputmode="decimal" maxlength="13" value="<?php echo esc_attr( $values['sale_price'] ); ?>" />
								<small><?php esc_html_e( 'Must be lower than the price.', 'salu-dxbtz' ); ?></small>
							</label>
						</div>
						<label class="sc-field">
							<span><?php esc_html_e( 'Availability', 'salu-dxbtz' ); ?></span>
							<select name="availability">
								<?php foreach ( $options as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $values['availability'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<p class="sc-muted"><?php esc_html_e( 'Currency shown with prices is set in Website Settings.', 'salu-dxbtz' ); ?></p>
					</section>

					<section class="sc-card">
						<header class="sc-card__head"><h2><?php esc_html_e( 'Website', 'salu-dxbtz' ); ?></h2></header>
						<label class="sc-toggle">
							<input type="checkbox" name="visible" value="1" <?php checked( (bool) $values['visible'] ); ?> />
							<span>
								<strong><?php esc_html_e( 'Show this product on the website', 'salu-dxbtz' ); ?></strong>
								<small><?php esc_html_e( 'Untick to hide it while you prepare it.', 'salu-dxbtz' ); ?></small>
							</span>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Display order', 'salu-dxbtz' ); ?></span>
							<input type="number" name="order" min="-999" max="9999" step="1" value="<?php echo esc_attr( (string) $values['order'] ); ?>" />
							<small><?php esc_html_e( 'Smaller numbers appear first. Products with the same number are listed by name.', 'salu-dxbtz' ); ?></small>
						</label>
					</section>

					<section class="sc-card">
						<header class="sc-card__head"><h2><?php esc_html_e( 'Search and sharing', 'salu-dxbtz' ); ?></h2></header>
						<p class="sc-muted"><?php esc_html_e( 'Leave a field empty to use the product name, short description and photos.', 'salu-dxbtz' ); ?></p>
						<label class="sc-field">
							<span><?php esc_html_e( 'Web address (URL slug)', 'salu-dxbtz' ); ?></span>
							<input type="text" name="slug" maxlength="200" value="<?php echo esc_attr( $values['slug'] ); ?>" />
							<small><?php esc_html_e( 'Lower-case words with hyphens, for example dell-latitude-5420. The old address redirects to the new one.', 'salu-dxbtz' ); ?></small>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'SEO title', 'salu-dxbtz' ); ?></span>
							<input type="text" name="seo_title" maxlength="200" value="<?php echo esc_attr( $values['seo_title'] ); ?>" placeholder="<?php echo esc_attr( $values['name'] . ' | SALU DXBTZ' ); ?>" data-seo-count="60" />
							<small><span data-seo-counter><?php echo esc_html( (string) mb_strlen( $values['seo_title'] ) ); ?></span> / 60 <?php esc_html_e( 'characters recommended', 'salu-dxbtz' ); ?></small>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Meta description', 'salu-dxbtz' ); ?></span>
							<textarea name="seo_description" rows="3" maxlength="300" data-seo-count="160"><?php echo esc_textarea( $values['seo_description'] ); ?></textarea>
							<small><span data-seo-counter><?php echo esc_html( (string) mb_strlen( $values['seo_description'] ) ); ?></span> / 160 <?php esc_html_e( 'characters recommended', 'salu-dxbtz' ); ?></small>
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Focus keyword', 'salu-dxbtz' ); ?></span>
							<input type="text" name="seo_keyword" maxlength="80" value="<?php echo esc_attr( $values['seo_keyword'] ); ?>" />
						</label>
						<label class="sc-field">
							<span><?php esc_html_e( 'Photo ALT text', 'salu-dxbtz' ); ?></span>
							<input type="text" name="image_alt" maxlength="200" value="<?php echo esc_attr( $values['image_alt'] ); ?>" />
							<small><?php esc_html_e( 'Describes the photos for screen readers and image search. Used for every photo of this product.', 'salu-dxbtz' ); ?></small>
						</label>
						<div class="sc-form-row">
							<label class="sc-field">
								<span><?php esc_html_e( 'Brand (optional)', 'salu-dxbtz' ); ?></span>
								<input type="text" name="brand" maxlength="100" value="<?php echo esc_attr( $values['brand'] ); ?>" />
							</label>
							<label class="sc-field">
								<span><?php esc_html_e( 'Model number (MPN, optional)', 'salu-dxbtz' ); ?></span>
								<input type="text" name="mpn" maxlength="80" value="<?php echo esc_attr( $values['mpn'] ); ?>" />
							</label>
						</div>
						<div class="sc-form-row">
							<label class="sc-field">
								<span><?php esc_html_e( 'SKU (optional)', 'salu-dxbtz' ); ?></span>
								<input type="text" name="sku" maxlength="80" value="<?php echo esc_attr( $values['sku'] ); ?>" />
							</label>
							<label class="sc-field">
								<span><?php esc_html_e( 'Barcode, GTIN (optional)', 'salu-dxbtz' ); ?></span>
								<input type="text" name="gtin" inputmode="numeric" maxlength="14" value="<?php echo esc_attr( $values['gtin'] ); ?>" />
								<small><?php esc_html_e( 'EAN-8, UPC-A (12), EAN-13 or GTIN-14: digits only.', 'salu-dxbtz' ); ?></small>
							</label>
						</div>
						<label class="sc-toggle">
							<input type="checkbox" name="seo_noindex" value="1" <?php checked( (bool) $values['seo_noindex'] ); ?> />
							<span>
								<strong><?php esc_html_e( 'Hide this product from search engines', 'salu-dxbtz' ); ?></strong>
								<small><?php esc_html_e( 'It stays on the website but is left out of Google and the sitemap.', 'salu-dxbtz' ); ?></small>
							</span>
						</label>
						<?php
						$tips = salu_seo_recommendations(
							array( 'keyword' => $values['seo_keyword'] ),
							'' !== $values['seo_title'] ? $values['seo_title'] : $values['name'] . ' | ' . SALU_BRAND_NAME,
							'' !== $values['seo_description'] ? $values['seo_description'] : $values['short'],
							(bool) $images || (bool) $product_id && salu_seo_default_share_image( get_post( $product_id ) )
						);
						if ( $tips ) :
							?>
							<ul class="sc-muted sc-list" data-seo-tips>
								<?php foreach ( $tips as $tip ) : ?>
									<li><?php echo esc_html( $tip ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</section>

					<button type="submit" class="sc-btn sc-btn--primary sc-btn--block"><?php esc_html_e( 'Save product', 'salu-dxbtz' ); ?></button>
				</div>
			</div>
		</form>

		<?php if ( $product_id ) : ?>
			<section class="sc-card sc-card--danger sc-product-delete">
				<header class="sc-card__head"><h2><?php esc_html_e( 'Delete product', 'salu-dxbtz' ); ?></h2></header>
				<p class="sc-muted"><?php esc_html_e( 'Removes the product and its details from the website. Its photos stay in the Media Library.', 'salu-dxbtz' ); ?></p>
				<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete this product? This cannot be undone.', 'salu-dxbtz' ); ?>">
					<input type="hidden" name="action" value="salu_console_product_delete" />
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product_id ); ?>" />
					<?php wp_nonce_field( 'salu_console_delete_product_' . $product_id ); ?>
					<button type="submit" class="sc-btn sc-btn--danger"><?php echo salu_console_icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?><span><?php esc_html_e( 'Delete product', 'salu-dxbtz' ); ?></span></button>
				</form>
			</section>
		<?php endif; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------------------------
 * Form handlers
 * ---------------------------------------------------------------------------------- */

/**
 * Collects the photos chosen in the "Add photos" field, one array per file.
 *
 * @return array<int,array{name:string,type:string,tmp_name:string,error:int,size:int}>
 */
function salu_product_pending_uploads() {
	$files = array();
	if ( ! isset( $_FILES['product_images'] ) || ! is_array( $_FILES['product_images']['name'] ?? null ) ) {
		return $files;
	}

	$set = $_FILES['product_images']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each file is validated below.
	foreach ( $set['name'] as $index => $name ) {
		$error = (int) $set['error'][ $index ];
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			continue;
		}
		$files[] = array(
			'name'     => sanitize_file_name( (string) $name ),
			'type'     => (string) $set['type'][ $index ],
			'tmp_name' => (string) $set['tmp_name'][ $index ],
			'error'    => $error,
			'size'     => (int) $set['size'][ $index ],
		);
	}
	return $files;
}

/**
 * Whether an uploaded photo is acceptable (size, and real JPG, PNG or WebP content).
 *
 * @param array $file One entry from salu_product_pending_uploads().
 * @return bool
 */
function salu_product_file_ok( array $file ) {
	if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > SALU_MAX_UPLOAD_BYTES ) {
		return false;
	}
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
	return ! empty( $check['type'] ) && in_array( $check['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true );
}

/**
 * Stores the admin's input for a product and goes back to its form with a notice.
 *
 * @param int    $product_id Product ID, or 0 for a new product.
 * @param string $notice     Notice code.
 * @param array  $values     Values to show again (optional).
 */
function salu_console_product_back( $product_id, $notice, array $values = array() ) {
	if ( ! empty( $values ) ) {
		$values['product_id'] = (int) $product_id;
		set_transient( 'salu_product_old_' . get_current_user_id(), $values, 10 * MINUTE_IN_SECONDS );
	}

	$args = array( 'salu_notice' => $notice );
	if ( $product_id ) {
		$args['product'] = $product_id;
	} else {
		$args['action'] = 'new';
	}
	wp_safe_redirect( salu_console_url( 'salu-products', $args ) );
	exit;
}

/**
 * Saves a product (add or edit). Validates every field first; nothing is saved when a
 * required value is wrong.
 */
function salu_console_handle_product_save() {
	salu_console_require( 'edit_theme_options' );
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	check_admin_referer( 'salu_console_product_' . $product_id );

	if ( $product_id && ! salu_product_get( $product_id ) ) {
		salu_console_back( 'salu-products', 'product_missing' );
	}

	$raw  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
	$text = static function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? $raw[ $key ] : '';
	};

	$values = array(
		'name'         => sanitize_text_field( $text( 'name' ) ),
		'category'     => sanitize_key( $text( 'category' ) ),
		'short'        => sanitize_text_field( $text( 'short' ) ),
		'description'  => sanitize_textarea_field( $text( 'description' ) ),
		'specs'        => sanitize_textarea_field( $text( 'specs' ) ),
		'features'     => sanitize_textarea_field( $text( 'features' ) ),
		'price'        => $text( 'price' ),
		'sale_price'   => $text( 'sale_price' ),
		'availability' => sanitize_key( $text( 'availability' ) ),
		'visible'      => ! empty( $raw['visible'] ),
		'order'        => max( -999, min( 9999, (int) $text( 'order' ) ) ),
		'slug'         => sanitize_title( $text( 'slug' ) ),
		'seo_title'       => sanitize_text_field( $text( 'seo_title' ) ),
		'seo_description' => sanitize_text_field( $text( 'seo_description' ) ),
		'seo_keyword'     => sanitize_text_field( $text( 'seo_keyword' ) ),
		'seo_noindex'     => ! empty( $raw['seo_noindex'] ),
		'image_alt'       => sanitize_text_field( $text( 'image_alt' ) ),
		'brand'           => sanitize_text_field( $text( 'brand' ) ),
		'mpn'             => sanitize_text_field( $text( 'mpn' ) ),
		'sku'             => sanitize_text_field( $text( 'sku' ) ),
		'gtin'            => preg_replace( '/\D+/', '', $text( 'gtin' ) ),
	);

	$price = salu_product_parse_amount( $values['price'] );
	$sale  = salu_product_parse_amount( $values['sale_price'] );
	$uploads = salu_product_pending_uploads();
	$options = salu_product_availability_options();

	// Validation: keep what was typed, so the form can show it again.
	if ( mb_strlen( $values['name'] ) < 2 ) {
		salu_console_product_back( $product_id, 'product_name', $values );
	}
	if ( ! isset( salu_product_categories()[ $values['category'] ] ) ) {
		salu_console_product_back( $product_id, 'product_category', $values );
	}
	if ( false === $price || '' === $price ) {
		salu_console_product_back( $product_id, 'product_price', $values );
	}
	if ( false === $sale || ( '' !== $sale && ( '' === $price || (float) $sale >= (float) $price ) ) ) {
		salu_console_product_back( $product_id, 'product_sale_price', $values );
	}
	if ( ! isset( $options[ $values['availability'] ] ) ) {
		salu_console_product_back( $product_id, 'product_availability', $values );
	}
	if ( '' !== $values['gtin'] && ! in_array( strlen( $values['gtin'] ), array( 8, 12, 13, 14 ), true ) ) {
		salu_console_product_back( $product_id, 'product_gtin', $values );
	}

	$old_slug = $product_id ? (string) get_post_field( 'post_name', $product_id ) : '';

	$existing = $product_id ? array_map( 'intval', (array) get_post_meta( $product_id, '_salu_gallery', true ) ) : array();
	$remove   = isset( $raw['remove_images'] ) ? array_map( 'absint', (array) $raw['remove_images'] ) : array();
	$kept     = array_values( array_filter( $existing, static function ( $id ) use ( $remove ) {
		return ! in_array( $id, $remove, true ) && wp_attachment_is_image( $id );
	} ) );
	if ( count( $kept ) + count( $uploads ) > SALU_PRODUCT_MAX_PHOTOS ) {
		salu_console_product_back( $product_id, 'product_photo_limit', $values );
	}

	// Rejected photos do not stop the save; they are reported afterwards.
	$valid_uploads = array();
	$file_problem  = false;
	foreach ( $uploads as $file ) {
		if ( salu_product_file_ok( $file ) ) {
			$valid_uploads[] = $file;
		} else {
			$file_problem = true;
		}
	}

	// Save the product itself.
	$post = array(
		'post_type'    => SALU_PRODUCT_POST_TYPE,
		'post_title'   => $values['name'],
		'post_content' => $values['description'],
		'post_excerpt' => $values['short'],
		'post_status'  => $values['visible'] ? 'publish' : 'draft',
		'menu_order'   => $values['order'],
		// Keep the current address when no new one was typed: a draft with an empty slug
		// would otherwise have no address once it is published again.
		'post_name'    => '' !== $values['slug'] ? $values['slug'] : $old_slug,
	);
	if ( $product_id ) {
		$post['ID'] = $product_id;
		$saved      = wp_update_post( $post, true );
	} else {
		$saved = wp_insert_post( $post, true );
	}
	if ( is_wp_error( $saved ) || ! $saved ) {
		salu_console_product_back( $product_id, 'product_error', $values );
	}
	$product_id = (int) $saved;

	wp_set_object_terms( $product_id, $values['category'], SALU_PRODUCT_TAXONOMY, false );

	$amounts = array(
		'_salu_price'      => $price,
		'_salu_sale_price' => $sale,
	);
	foreach ( $amounts as $key => $amount ) {
		if ( '' === $amount ) {
			delete_post_meta( $product_id, $key );
		} else {
			update_post_meta( $product_id, $key, $amount );
		}
	}
	// Renamed address: remember the old one so it keeps redirecting.
	$new_slug = (string) get_post_field( 'post_name', $product_id );
	if ( '' !== $old_slug && $old_slug !== $new_slug ) {
		$history = array_values( array_unique( array_merge( (array) get_post_meta( $product_id, '_salu_old_slugs', true ), array( $old_slug ) ) ) );
		update_post_meta( $product_id, '_salu_old_slugs', $history );
	}

	salu_seo_save(
		$product_id,
		array(
			'title'       => $values['seo_title'],
			'description' => $values['seo_description'],
			'keyword'     => $values['seo_keyword'],
			'noindex'     => $values['seo_noindex'],
		)
	);
	$product_text = array(
		'_salu_image_alt' => $values['image_alt'],
		'_salu_brand'     => $values['brand'],
		'_salu_mpn'       => $values['mpn'],
		'_salu_sku'       => $values['sku'],
		'_salu_gtin'      => $values['gtin'],
	);
	foreach ( $product_text as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $product_id, $key );
		} else {
			update_post_meta( $product_id, $key, $value );
		}
	}

	update_post_meta( $product_id, '_salu_availability', $values['availability'] );
	update_post_meta( $product_id, '_salu_specs', salu_product_parse_specs( $values['specs'] ) );
	update_post_meta( $product_id, '_salu_features', salu_product_lines( $values['features'] ) );

	// Photos: upload the new ones, then put the main photo first.
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$upload_failed = false;
	foreach ( $valid_uploads as $file ) {
		$_FILES['salu_product_upload'] = $file; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated above.
		$attachment                    = media_handle_upload( 'salu_product_upload', $product_id );
		unset( $_FILES['salu_product_upload'] );
		if ( is_wp_error( $attachment ) ) {
			$upload_failed = true;
			continue;
		}
		$kept[] = (int) $attachment;
	}

	$main = isset( $raw['main_image'] ) ? absint( $raw['main_image'] ) : 0;
	$pos  = $main ? array_search( $main, $kept, true ) : false;
	if ( false !== $pos ) {
		unset( $kept[ $pos ] );
		array_unshift( $kept, $main );
	}
	$kept = array_values( array_unique( $kept ) );

	update_post_meta( $product_id, '_salu_gallery', $kept );
	if ( $kept ) {
		set_post_thumbnail( $product_id, $kept[0] );
	} else {
		delete_post_thumbnail( $product_id );
	}

	salu_product_save_translations( $product_id, $raw );

	if ( $upload_failed ) {
		salu_console_back( 'salu-products', 'product_upload', array( 'product' => $product_id ) );
	}
	if ( $file_problem ) {
		salu_console_back( 'salu-products', 'product_file', array( 'product' => $product_id ) );
	}
	salu_console_back( 'salu-products', 'product_saved', array( 'product' => $product_id ) );
}
add_action( 'admin_post_salu_console_product_save', 'salu_console_handle_product_save' );

/**
 * Deletes a product after confirmation. Its photos stay in the Media Library.
 */
function salu_console_handle_product_delete() {
	salu_console_require( 'edit_theme_options' );
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	check_admin_referer( 'salu_console_delete_product_' . $product_id );

	if ( ! salu_product_get( $product_id ) ) {
		salu_console_back( 'salu-products', 'product_missing' );
	}
	wp_delete_post( $product_id, true );
	salu_console_back( 'salu-products', 'product_deleted' );
}
add_action( 'admin_post_salu_console_product_delete', 'salu_console_handle_product_delete' );
