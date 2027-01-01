<?php
/**
 * Schema.org JSON-LD for the current page: Organization (or LocalBusiness when an address
 * is entered), WebSite, WebPage, BreadcrumbList, Service and Product.
 *
 * Every value comes from something the visitor can see or from an admin-entered setting.
 * Nothing is invented: no address, phone, price, rating or review is generated. Ratings
 * are output only from approved customer reviews.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Page slugs of the three service pages (Service structured data). */
const SALU_SEO_SERVICE_SLUGS = array(
	'industrial-automotive-spare-parts',
	'electronics-technology',
	'wholesale-business-procurement',
);

/**
 * Maps a product availability key to a schema.org availability URL.
 *
 * @param string $key Availability key from salu_product_availability_options().
 * @return string
 */
function salu_seo_availability_url( $key ) {
	$map = array(
		'in_stock'    => 'https://schema.org/InStock',
		'limited'     => 'https://schema.org/LimitedAvailability',
		'on_order'    => 'https://schema.org/BackOrder',
		'unavailable' => 'https://schema.org/OutOfStock',
	);
	return $map[ $key ] ?? 'https://schema.org/BackOrder';
}

/**
 * Organization or LocalBusiness node. LocalBusiness is used only when an address is set.
 *
 * @return array
 */
function salu_seo_organization_node() {
	$address = trim( (string) salu_option( 'salu_address', '' ) );
	$phone   = trim( (string) salu_option( 'salu_phone', '' ) );
	$email   = trim( (string) salu_option( 'salu_email', '' ) );

	$node = array(
		'@type' => '' !== $address ? 'LocalBusiness' : 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => SALU_BRAND_NAME,
		'url'   => home_url( '/' ),
	);

	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo ) {
		$src = wp_get_attachment_image_url( $logo, 'full' );
		if ( $src ) {
			$node['logo'] = $src;
		}
	}

	if ( '' !== $address ) {
		// The address is stored as free text; it is sent as one line.
		$node['address'] = array(
			'@type'         => 'PostalAddress',
			'streetAddress' => trim( preg_replace( '/\s*\R\s*/', ', ', $address ) ),
		);
	}
	if ( '' !== $phone ) {
		$node['telephone'] = $phone;
	}
	if ( '' !== $email ) {
		$node['email'] = $email;
	}

	$same_as = array();
	foreach ( salu_social_links() as $link ) {
		$same_as[] = $link['url'];
	}
	if ( $same_as ) {
		$node['sameAs'] = $same_as;
	}

	if ( '' !== $phone || '' !== $email ) {
		$contact = array(
			'@type'       => 'ContactPoint',
			'contactType' => 'sales',
		);
		if ( '' !== $phone ) {
			$contact['telephone'] = $phone;
		}
		if ( '' !== $email ) {
			$contact['email'] = $email;
		}
		$node['contactPoint'] = array( $contact );
	}

	return $node;
}

/**
 * Breadcrumb trail for the current page: Home, then the category or parent pages.
 *
 * @param WP_Post $post Current post.
 * @return array<int,array{name:string,url:string}>
 */
function salu_seo_breadcrumb_items( WP_Post $post ) {
	$items = array(
		array(
			'name' => __( 'Home', 'salu-dxbtz' ),
			'url'  => home_url( '/' ),
		),
	);

	if ( SALU_PRODUCT_POST_TYPE === $post->post_type ) {
		$product = salu_product_get( $post->ID );
		if ( $product && '' !== $product['category_name'] && '' !== $product['category_url'] ) {
			$items[] = array(
				'name' => $product['category_name'],
				'url'  => $product['category_url'],
			);
		}
		$items[] = array(
			'name' => salu_page_label( $post ),
			'url'  => get_permalink( $post ),
		);
		return $items;
	}

	if ( 'page' === $post->post_type && ! is_front_page() ) {
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
			$items[] = array(
				'name' => salu_page_label( $ancestor_id ),
				'url'  => get_permalink( $ancestor_id ),
			);
		}
		$items[] = array(
			'name' => salu_page_label( $post ),
			'url'  => get_permalink( $post ),
		);
	}
	return $items;
}

/**
 * Product node with offers, specifications and approved reviews.
 *
 * @param WP_Post $post Product.
 * @return array|null Null when the product cannot be shown.
 */
function salu_seo_product_node( WP_Post $post ) {
	$product = salu_product_get( $post->ID );
	if ( ! $product || null === $product['price'] ) {
		return null;
	}

	$node = array(
		'@type'       => 'Product',
		'@id'         => $product['url'] . '#product',
		'name'        => $product['name'],
		'url'         => $product['url'],
		'description' => '' !== $product['short'] ? $product['short'] : salu_seo_post_summary( $post, 300 ),
		'seller'      => array( '@id' => home_url( '/#organization' ) ),
	);

	// Brand only when an administrator entered one; the business name is not a brand.
	$brand = trim( (string) get_post_meta( $post->ID, '_salu_brand', true ) );
	if ( '' !== $brand ) {
		$node['brand'] = array(
			'@type' => 'Brand',
			'name'  => $brand,
		);
	}

	if ( '' !== $product['category_name'] ) {
		$node['category'] = $product['category_name'];
	}

	$images = array();
	foreach ( $product['images'] as $image ) {
		$images[] = $image['url'];
	}
	if ( $images ) {
		$node['image'] = $images;
	}

	$sku = trim( (string) get_post_meta( $post->ID, '_salu_sku', true ) );
	if ( '' !== $sku ) {
		$node['sku'] = $sku;
	}
	$mpn = trim( (string) get_post_meta( $post->ID, '_salu_mpn', true ) );
	if ( '' !== $mpn ) {
		$node['mpn'] = $mpn;
	}
	$gtin = preg_replace( '/\D+/', '', (string) get_post_meta( $post->ID, '_salu_gtin', true ) );
	if ( in_array( strlen( $gtin ), array( 8, 12, 13, 14 ), true ) ) {
		$node[ 'gtin' . strlen( $gtin ) ] = $gtin;
	}

	$specs = array();
	foreach ( $product['specs'] as $spec ) {
		$specs[] = array(
			'@type' => 'PropertyValue',
			'name'  => $spec['label'],
			'value' => $spec['value'],
		);
	}
	if ( $specs ) {
		$node['additionalProperty'] = $specs;
	}

	$current  = $product['sale_price'] ?? $product['price'];
	$currency = (string) get_theme_mod( 'salu_currency', 'TZS' );
	if ( ! preg_match( '/^[A-Z]{3}$/', $currency ) ) {
		$currency = 'TZS';
	}
	$offer = array(
		'@type'         => 'Offer',
		'url'           => $product['url'],
		'price'         => number_format( (float) $current, 2, '.', '' ),
		'priceCurrency' => $currency,
		'availability'  => salu_seo_availability_url( $product['availability'] ),
		'seller'        => array( '@id' => home_url( '/#organization' ) ),
	);
	if ( null !== $product['sale_price'] ) {
		$offer['priceSpecification'] = array(
			'@type'     => 'UnitPriceSpecification',
			'priceType' => 'https://schema.org/ListPrice',
			'price'     => number_format( (float) $product['price'], 2, '.', '' ),
			'priceCurrency' => $currency,
		);
	}
	$node['offers'] = $offer;

	$stats = salu_review_stats( $product['id'] );
	if ( $stats['count'] > 0 ) {
		$node['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => (string) $stats['average'],
			'reviewCount' => (int) $stats['count'],
			'bestRating'  => 5,
			'worstRating' => 1,
		);

		$reviews = array();
		foreach ( salu_review_list( $product['id'], 20 ) as $row ) {
			$review = array(
				'@type'        => 'Review',
				'reviewRating' => array(
					'@type'       => 'Rating',
					'ratingValue' => (int) $row['rating'],
					'bestRating'  => 5,
					'worstRating' => 1,
				),
				'author'       => array(
					'@type' => 'Person',
					'name'  => (string) $row['name'],
				),
			);
			if ( '' !== trim( (string) $row['review_text'] ) ) {
				$review['reviewBody'] = (string) $row['review_text'];
			}
			if ( ! empty( $row['created_at'] ) ) {
				$review['datePublished'] = mysql2date( 'c', $row['created_at'] );
			}
			$reviews[] = $review;
		}
		if ( $reviews ) {
			$node['review'] = $reviews;
		}
	}

	return $node;
}

/**
 * Builds the JSON-LD graph for the current request.
 *
 * @return array|null Null when there is nothing to describe.
 */
function salu_seo_schema_graph() {
	$nodes = array(
		salu_seo_organization_node(),
		array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'url'             => home_url( '/' ),
			'name'            => SALU_BRAND_NAME,
			'publisher'       => array( '@id' => home_url( '/#organization' ) ),
			'inLanguage'      => str_replace( '_', '-', get_locale() ),
		),
	);

	$post = salu_seo_current_post();
	if ( ! $post && is_front_page() ) {
		$nodes[] = array(
			'@type'      => 'WebPage',
			'@id'        => home_url( '/#webpage' ),
			'url'        => home_url( '/' ),
			'name'       => salu_default_home_title(),
			'description' => salu_default_description(),
			'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
			'about'      => array( '@id' => home_url( '/#organization' ) ),
		);
		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $nodes,
		);
	}

	if ( ! $post ) {
		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $nodes,
		);
	}

	$url      = salu_seo_canonical_url( $post );
	$page_id  = ( '' !== $url ? $url : get_permalink( $post ) ) . '#webpage';
	$type     = 'WebPage';
	$slug     = 'page' === $post->post_type ? $post->post_name : '';
	if ( 'about' === $slug ) {
		$type = 'AboutPage';
	} elseif ( 'contact' === $slug ) {
		$type = 'ContactPage';
	}

	$name    = salu_page_label( $post );
	$seo     = salu_seo_get( $post->ID );
	$page    = array(
		'@type'       => $type,
		'@id'         => $page_id,
		'url'         => '' !== $url ? $url : get_permalink( $post ),
		'name'        => '' !== $seo['title'] ? $seo['title'] : $name,
		'description' => salu_seo_description_for( $post ),
		'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
	);

	$crumbs = salu_seo_breadcrumb_items( $post );
	if ( count( $crumbs ) > 1 ) {
		$list = array();
		foreach ( $crumbs as $index => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $crumb['name'],
			);
			if ( ! empty( $crumb['url'] ) ) {
				$item['item'] = $crumb['url'];
			}
			$list[] = $item;
		}
		$breadcrumb_id   = get_permalink( $post ) . '#breadcrumb';
		$page['breadcrumb'] = array( '@id' => $breadcrumb_id );
		$nodes[]            = array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $breadcrumb_id,
			'itemListElement' => $list,
		);
	}
	$nodes[] = $page;

	if ( 'page' === $post->post_type && in_array( $slug, SALU_SEO_SERVICE_SLUGS, true ) ) {
		$nodes[] = array(
			'@type'       => 'Service',
			'@id'         => get_permalink( $post ) . '#service',
			'name'        => $name,
			'description' => salu_seo_description_for( $post ),
			'serviceType' => $name,
			'url'         => get_permalink( $post ),
			'provider'    => array( '@id' => home_url( '/#organization' ) ),
		);
	}

	if ( SALU_PRODUCT_POST_TYPE === $post->post_type ) {
		$product = salu_seo_product_node( $post );
		if ( $product ) {
			$nodes[] = $product;
		}
	}

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => $nodes,
	);
}

/**
 * Prints the JSON-LD script for the current page.
 */
function salu_seo_output_schema() {
	$graph = salu_seo_schema_graph();
	if ( ! $graph ) {
		return;
	}
	// JSON_HEX_TAG keeps "</script>" from ever appearing inside the block.
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded above, with HEX tags.
}
