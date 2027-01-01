<?php
/**
 * Products: the items the company sources, shown in each service category and on their
 * own details page (/product/<slug>/). Managed under Products in the SALU console
 * (inc/products-admin.php).
 *
 * A product is a post of type salu_product. Its category is a term of
 * salu_product_category. Price, sale price, availability, specifications, features and
 * the photo list are post meta. A draft product is hidden from the website.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_PRODUCT_POST_TYPE  = 'salu_product';
const SALU_PRODUCT_TAXONOMY   = 'salu_product_category';
const SALU_PRODUCT_MAX_PHOTOS = 12;

/**
 * Product categories: slug => name. The slugs match the three service pages.
 *
 * @return array<string,string>
 */
function salu_product_categories() {
	return array(
		'industrial'  => __( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ),
		'electronics' => __( 'Electronics & Technology', 'salu-dxbtz' ),
		'wholesale'   => __( 'Wholesale & Business Procurement', 'salu-dxbtz' ),
	);
}

/**
 * Service page that each category belongs to (page slug).
 *
 * @return array<string,string>
 */
function salu_product_category_pages() {
	return array(
		'industrial'  => 'industrial-automotive-spare-parts',
		'electronics' => 'electronics-technology',
		'wholesale'   => 'wholesale-business-procurement',
	);
}

/**
 * Availability choices: key => label.
 *
 * @return array<string,string>
 */
function salu_product_availability_options() {
	return array(
		'in_stock'    => __( 'In stock', 'salu-dxbtz' ),
		'limited'     => __( 'Limited stock', 'salu-dxbtz' ),
		'on_order'    => __( 'Available on order', 'salu-dxbtz' ),
		'unavailable' => __( 'Currently unavailable', 'salu-dxbtz' ),
	);
}

/**
 * Registers the product post type and its category taxonomy. Both are managed in the
 * console, so WordPress's own menus stay hidden; the public pages are still available.
 */
function salu_register_product_post_type() {
	register_post_type(
		SALU_PRODUCT_POST_TYPE,
		array(
			'labels'             => array(
				'name'          => __( 'Products', 'salu-dxbtz' ),
				'singular_name' => __( 'Product', 'salu-dxbtz' ),
			),
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => false,
			'show_in_menu'       => false,
			'show_in_rest'       => false,
			'has_archive'        => false,
			'rewrite'            => array(
				'slug'       => 'product',
				'with_front' => false,
			),
			'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			'map_meta_cap'       => true,
		)
	);

	register_taxonomy(
		SALU_PRODUCT_TAXONOMY,
		SALU_PRODUCT_POST_TYPE,
		array(
			'labels'            => array(
				'name'          => __( 'Product categories', 'salu-dxbtz' ),
				'singular_name' => __( 'Product category', 'salu-dxbtz' ),
			),
			'public'            => false,
			'show_ui'           => false,
			'show_in_rest'      => false,
			'show_admin_column' => false,
			'hierarchical'      => false,
			'rewrite'           => false,
		)
	);
}
add_action( 'init', 'salu_register_product_post_type', 5 );

/* ------------------------------------------------------------------------------------
 * Values: reading and normalising what the admin enters
 * ---------------------------------------------------------------------------------- */

/**
 * Normalises a price typed in the admin to a two-decimal string ("12500.00").
 * Spaces and thousands commas are removed first.
 *
 * @param string $value Typed value.
 * @return string Normalised price, '' when empty, or false when it is not a valid amount.
 */
function salu_product_parse_amount( $value ) {
	$value = str_replace( array( ' ', ',' ), '', trim( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( ! preg_match( '/^\d{1,9}(\.\d{1,2})?$/', $value ) ) {
		return false;
	}
	return number_format( (float) $value, 2, '.', '' );
}

/**
 * Reads a stored price, or null when none is set.
 *
 * @param int    $post_id Product ID.
 * @param string $key     Meta key.
 * @return float|null
 */
function salu_product_meta_amount( $post_id, $key ) {
	$raw = get_post_meta( $post_id, $key, true );
	return ( '' === (string) $raw ) ? null : (float) $raw;
}

/**
 * Splits typed lines into trimmed, non-empty strings (at most $max).
 *
 * @param string $text Text with one item per line.
 * @param int    $max  Maximum number of items.
 * @return string[]
 */
function salu_product_lines( $text, $max = 30 ) {
	$items = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$items[] = mb_substr( $line, 0, 200 );
		}
		if ( count( $items ) >= $max ) {
			break;
		}
	}
	return $items;
}

/**
 * Turns "Label: value" lines into specification rows.
 *
 * @param string $text One specification per line.
 * @return array<int,array{label:string,value:string}>
 */
function salu_product_parse_specs( $text ) {
	$specs = array();
	foreach ( salu_product_lines( $text, 40 ) as $line ) {
		$parts = explode( ':', $line, 2 );
		$label = trim( $parts[0] );
		if ( '' === $label ) {
			continue;
		}
		$specs[] = array(
			'label' => mb_substr( $label, 0, 80 ),
			'value' => isset( $parts[1] ) ? mb_substr( trim( $parts[1] ), 0, 200 ) : '',
		);
	}
	return $specs;
}

/**
 * Formats an amount with the site currency, for example "TZS 850,000" or "TZS 12.50".
 *
 * @param float $amount Amount.
 * @return string
 */
function salu_format_price( $amount ) {
	$currency = (string) get_theme_mod( 'salu_currency', 'TZS' );
	$decimals = ( floor( (float) $amount ) === (float) $amount ) ? 0 : 2;
	return trim( $currency . ' ' . number_format_i18n( (float) $amount, $decimals ) );
}

/* ------------------------------------------------------------------------------------
 * Reading products
 * ---------------------------------------------------------------------------------- */

/**
 * Photos of a product, in display order (the first is the main photo).
 *
 * @param int $post_id Product ID.
 * @return array<int,array{id:int,url:string,width:int,height:int,card_url:string,card_width:int,card_height:int,alt:string}>
 */
function salu_product_images( $post_id ) {
	$ids = array_map( 'intval', (array) get_post_meta( $post_id, '_salu_gallery', true ) );
	if ( empty( $ids ) ) {
		$thumb = (int) get_post_thumbnail_id( $post_id );
		if ( $thumb ) {
			$ids = array( $thumb );
		}
	}

	$images = array();
	foreach ( $ids as $id ) {
		if ( ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$full = wp_get_attachment_image_src( $id, 'large' );
		if ( ! $full ) {
			continue;
		}
		$card = wp_get_attachment_image_src( $id, 'salu-card' );
		$alt  = trim( (string) get_post_meta( $post_id, '_salu_image_alt', true ) );
		if ( '' === $alt ) {
			$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		}
		if ( '' === $alt ) {
			$alt = (string) get_the_title( $id );
		}
		$images[] = array(
			'id'          => $id,
			'url'         => $full[0],
			'width'       => (int) $full[1],
			'height'      => (int) $full[2],
			'card_url'    => $card ? $card[0] : $full[0],
			'card_width'  => $card ? (int) $card[1] : (int) $full[1],
			'card_height' => $card ? (int) $card[2] : (int) $full[2],
			'alt'         => $alt,
		);
	}
	return $images;
}

/**
 * Everything the website needs to show one product.
 *
 * @param int $post_id Product ID.
 * @return array|null Null when the ID is not a product.
 */
function salu_product_get( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || SALU_PRODUCT_POST_TYPE !== $post->post_type ) {
		return null;
	}

	$terms    = get_the_terms( $post, SALU_PRODUCT_TAXONOMY );
	$category = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : '';
	$cat_name = salu_product_categories()[ $category ] ?? '';
	$cat_page = salu_product_category_pages()[ $category ] ?? '';

	$price   = salu_product_meta_amount( $post->ID, '_salu_price' );
	$sale    = salu_product_meta_amount( $post->ID, '_salu_sale_price' );
	$on_sale = null !== $price && null !== $sale && $sale < $price;

	$availability = (string) get_post_meta( $post->ID, '_salu_availability', true );
	$options      = salu_product_availability_options();
	if ( ! isset( $options[ $availability ] ) ) {
		$availability = 'on_order';
	}

	$features = get_post_meta( $post->ID, '_salu_features', true );
	$specs    = get_post_meta( $post->ID, '_salu_specs', true );

	$product = array(
		'id'                 => (int) $post->ID,
		'name'               => get_the_title( $post ),
		'slug'               => $post->post_name,
		'url'                => get_permalink( $post ),
		'short'              => (string) $post->post_excerpt,
		'description'        => (string) $post->post_content,
		'category'           => $category,
		'category_name'      => $cat_name,
		'category_url'       => '' !== $cat_page ? salu_page_url( $cat_page ) : '',
		'price'              => $price,
		'sale_price'         => $on_sale ? $sale : null,
		'percent_off'        => $on_sale && $price > 0 ? (int) round( ( $price - $sale ) / $price * 100 ) : 0,
		'availability'       => $availability,
		'availability_label' => $options[ $availability ],
		'specs'              => is_array( $specs ) ? $specs : array(),
		'features'           => is_array( $features ) ? $features : array(),
		'images'             => salu_product_images( $post->ID ),
		'visible'            => 'publish' === $post->post_status,
		'order'              => (int) $post->menu_order,
	);

	return salu_product_localize( $product, $post->ID );
}

/**
 * Published products in a category (or all), in display order.
 *
 * @param string $category Category slug, or '' for all.
 * @return array<int,array> Products from salu_product_get().
 */
function salu_product_list( $category = '' ) {
	$args = array(
		'post_type'      => SALU_PRODUCT_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'  => true,
	);
	if ( '' !== $category ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => SALU_PRODUCT_TAXONOMY,
				'field'    => 'slug',
				'terms'    => $category,
			),
		);
	}

	$products = array();
	foreach ( get_posts( $args ) as $id ) {
		$product = salu_product_get( $id );
		// Public products always show a price. A product saved without one stays in the
		// console (flagged "Missing price") but is not shown on the website.
		if ( $product && null !== $product['price'] ) {
			$products[] = $product;
		}
	}
	return $products;
}

/**
 * A product without a price is not published on the website: its details page is 404.
 */
function salu_product_hide_unpriced() {
	if ( ! is_singular( SALU_PRODUCT_POST_TYPE ) ) {
		return;
	}
	$product = salu_product_get( get_queried_object_id() );
	if ( $product && null === $product['price'] ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_404_template();
		exit;
	}
}
add_action( 'template_redirect', 'salu_product_hide_unpriced' );

/**
 * Link to the quotation form, pre-filled with this product.
 *
 * @param array $product Product from salu_product_get().
 * @return string
 */
function salu_product_quote_url( array $product ) {
	return add_query_arg( 'product', $product['slug'], salu_page_url( 'contact' ) ) . '#quote-form';
}

/**
 * Pre-fills the quotation form when a visitor arrives from a product page (?product=slug).
 *
 * @return array<string,string> Values for the form, or an empty array.
 */
function salu_product_quote_prefill() {
	// Read-only: only used to look up a published product by its slug.
	$slug = isset( $_GET['product'] ) ? sanitize_title( wp_unslash( $_GET['product'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $slug ) {
		return array();
	}
	$post = get_page_by_path( $slug, OBJECT, SALU_PRODUCT_POST_TYPE );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return array();
	}
	$product = salu_product_get( $post->ID );
	return array(
		'description' => sprintf(
			/* translators: 1: product name, 2: product page address. */
			__( 'I would like a quotation for: %1$s (%2$s)', 'salu-dxbtz' ),
			$product['name'],
			$product['url']
		),
		'category'    => $product['category'],
	);
}

/* ------------------------------------------------------------------------------------
 * Setup helpers (used by the migration)
 * ---------------------------------------------------------------------------------- */

/**
 * Creates the three category terms if they are missing.
 */
function salu_product_seed_categories() {
	foreach ( salu_product_categories() as $slug => $name ) {
		if ( ! term_exists( $slug, SALU_PRODUCT_TAXONOMY ) ) {
			wp_insert_term( $name, SALU_PRODUCT_TAXONOMY, array( 'slug' => $slug ) );
		}
	}
}

/**
 * Turns the product photos of the former Page Images screen into products, once each.
 * The original photo entries are kept in the database as a backup.
 */
function salu_product_import_legacy_photos() {
	foreach ( array_keys( salu_product_categories() ) as $category ) {
		foreach ( salu_photo_items( $category ) as $item ) {
			$existing = get_posts(
				array(
					'post_type'      => SALU_PRODUCT_POST_TYPE,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array(
						array(
							'key'   => '_salu_legacy_photo',
							'value' => $category . ':' . $item['id'],
						),
					),
				)
			);
			if ( $existing ) {
				continue;
			}

			$text    = trim( (string) $item['text'] );
			$details = trim( (string) $item['details'] );
			// Titles are stored as plain text; the media title may hold HTML entities (&amp;).
			$title = '' !== trim( $item['title'] ) ? $item['title'] : wp_specialchars_decode( get_the_title( $item['id'] ), ENT_QUOTES );

			$product_id = wp_insert_post(
				array(
					'post_type'    => SALU_PRODUCT_POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_content' => '' !== $details ? $details : $text,
					'post_excerpt' => '' !== $details ? $text : '',
				),
				true
			);
			if ( is_wp_error( $product_id ) || ! $product_id ) {
				continue;
			}

			wp_set_object_terms( $product_id, $category, SALU_PRODUCT_TAXONOMY, false );
			update_post_meta( $product_id, '_salu_availability', 'on_order' );
			update_post_meta( $product_id, '_salu_gallery', array( (int) $item['id'] ) );
			set_post_thumbnail( $product_id, (int) $item['id'] );
			update_post_meta( $product_id, '_salu_legacy_photo', $category . ':' . $item['id'] );
		}
	}
}

/* ------------------------------------------------------------------------------------
 * Public display
 * ---------------------------------------------------------------------------------- */

/**
 * Outputs the price line: sale price with the old price crossed out, or a plain price.
 * Every public product has a price (see salu_product_list()), so nothing is printed without one.
 *
 * @param array $product Product from salu_product_get().
 */
function salu_render_product_price( array $product ) {
	if ( null === $product['price'] ) {
		return;
	}
	?>
	<p class="product-price">
		<?php if ( null !== $product['sale_price'] ) : ?>
			<span class="price-sale"><?php echo esc_html( salu_format_price( $product['sale_price'] ) ); ?></span>
			<s class="price-old"><?php echo esc_html( salu_format_price( $product['price'] ) ); ?></s>
			<?php if ( $product['percent_off'] > 0 ) : ?>
				<span class="price-off"><?php
				/* translators: %d: discount percentage. */
				echo esc_html( sprintf( __( '%d%% off', 'salu-dxbtz' ), $product['percent_off'] ) );
				?></span>
			<?php endif; ?>
		<?php else : ?>
			<span class="price-regular"><?php echo esc_html( salu_format_price( $product['price'] ) ); ?></span>
		<?php endif; ?>
	</p>
	<?php
}

/**
 * Outputs the availability badge.
 *
 * @param array $product Product from salu_product_get().
 */
function salu_render_product_availability( array $product ) {
	?>
	<span class="product-avail product-avail--<?php echo esc_attr( $product['availability'] ); ?>"><span class="product-avail__dot" aria-hidden="true"></span><?php echo esc_html( $product['availability_label'] ); ?></span>
	<?php
}

/**
 * Outputs the main photo of a product, or a neutral placeholder when it has none.
 *
 * @param array  $product Product from salu_product_get().
 * @param string $size    'card' (cropped, for listings) or 'large' (details page).
 */
function salu_render_product_image( array $product, $size = 'card' ) {
	if ( empty( $product['images'] ) ) {
		echo '<span class="product-placeholder" aria-hidden="true">' . salu_icon( 'layers' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG.
		return;
	}
	$image = $product['images'][0];
	if ( 'card' === $size ) {
		printf(
			'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" sizes="(max-width: 640px) 100vw, (max-width: 1000px) 50vw, 33vw" loading="lazy" decoding="async" />',
			esc_url( $image['card_url'] ),
			esc_attr( $image['alt'] ),
			(int) $image['card_width'],
			(int) $image['card_height']
		);
		return;
	}
	printf(
		'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" sizes="(max-width: 960px) 100vw, 55vw" decoding="async" fetchpriority="high" />',
		esc_url( $image['url'] ),
		esc_attr( $image['alt'] ),
		(int) $image['width'],
		(int) $image['height']
	);
}

/**
 * Buttons under a product's price: View Details, plus Inquire on WhatsApp when a WhatsApp
 * number is set, otherwise Request a Quote (so every product still has a way to ask).
 *
 * @param array $product Product from salu_product_get().
 */
function salu_render_product_actions( array $product ) {
	$wa_url = salu_whatsapp_url(
		sprintf(
			/* translators: 1: product name, 2: product page address. */
			__( 'Hello SALU DXBTZ, I would like to inquire about %1$s (%2$s).', 'salu-dxbtz' ),
			$product['name'],
			$product['url']
		)
	);
	?>
	<div class="product-actions">
		<a class="btn btn-ghost" href="<?php echo esc_url( $product['url'] ); ?>"><?php esc_html_e( 'View Details', 'salu-dxbtz' ); ?><span class="screen-reader-text"> <?php echo esc_html( $product['name'] ); ?></span></a>
		<?php if ( '' !== $wa_url ) : ?>
			<a class="btn btn-whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Inquire on WhatsApp', 'salu-dxbtz' ); ?><span class="screen-reader-text"> <?php echo esc_html( $product['name'] ); ?></span></a>
		<?php else : ?>
			<a class="btn btn-primary" href="<?php echo esc_url( salu_product_quote_url( $product ) ); ?>"><?php esc_html_e( 'Request a Quote', 'salu-dxbtz' ); ?></a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * One product in a listing: photo, name, short description, price, availability, and buttons.
 *
 * @param array $product Product from salu_product_get().
 */
function salu_render_product_card( array $product ) {
	?>
	<article class="photo-card product-card" data-tilt data-product-id="<?php echo esc_attr( (string) $product['id'] ); ?>">
		<a class="product-media" href="<?php echo esc_url( $product['url'] ); ?>" tabindex="-1" aria-hidden="true">
			<?php salu_render_product_image( $product, 'card' ); ?>
		</a>
		<div class="photo-card-body product-card-body">
			<?php salu_render_product_availability( $product ); ?>
			<h3 class="product-name"><a href="<?php echo esc_url( $product['url'] ); ?>"><?php echo esc_html( $product['name'] ); ?></a></h3>
			<?php salu_render_product_rating( $product ); ?>
			<?php if ( '' !== $product['short'] ) : ?>
				<p class="product-short"><?php echo esc_html( $product['short'] ); ?></p>
			<?php endif; ?>
			<?php salu_render_product_price( $product ); ?>
			<?php salu_render_product_actions( $product ); ?>
		</div>
	</article>
	<?php
}

/**
 * The featured (first) product of a service page: large photo with text and buttons.
 *
 * @param array $product Product from salu_product_get().
 */
function salu_render_product_feature( array $product ) {
	?>
	<div class="product-feature">
		<div class="split">
			<figure class="photo split-media">
				<?php salu_render_product_image( $product, 'card' ); ?>
			</figure>
			<div class="split-text">
				<?php salu_render_product_availability( $product ); ?>
				<h2><a href="<?php echo esc_url( $product['url'] ); ?>"><?php echo esc_html( $product['name'] ); ?></a></h2>
				<?php salu_render_product_rating( $product ); ?>
				<?php if ( '' !== $product['short'] ) : ?>
					<p class="lead"><?php echo esc_html( $product['short'] ); ?></p>
				<?php endif; ?>
				<?php salu_render_product_price( $product ); ?>
				<?php salu_render_product_actions( $product ); ?>
			</div>
		</div>
	</div>
	<?php
}
