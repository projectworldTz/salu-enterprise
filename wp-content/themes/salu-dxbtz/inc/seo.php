<?php
/**
 * Search and sharing in the page head: title, meta description, canonical URL, robots
 * rules, Open Graph and Twitter cards, and the Google verification tag.
 *
 * Structured data: seo-schema.php. Sitemap, robots.txt and redirects: seo-sitemap.php.
 * Per-page fields: seo-meta.php.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Official business name, used in titles, structured data and share previews. */
const SALU_BRAND_NAME = 'SALU DXBTZ';

/**
 * Returns the default site description used when a page has no summary.
 *
 * @return string
 */
function salu_default_description() {
	$custom = trim( (string) get_theme_mod( 'salu_seo_description', '' ) );
	if ( '' !== $custom ) {
		return $custom;
	}
	return __( 'SALU DXBTZ sources industrial and automotive spare parts, electronics and technology products, and wholesale supplies for business buyers. Request a quotation online.', 'salu-dxbtz' );
}

/**
 * Default title of the home page.
 *
 * @return string
 */
function salu_default_home_title() {
	return __( 'SALU DXBTZ | Industrial, Automotive and Electronics Parts Sourcing', 'salu-dxbtz' );
}

/**
 * The page or product being viewed, or null.
 *
 * @return WP_Post|null
 */
function salu_seo_current_post() {
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			return $post;
		}
	}
	return null;
}

/**
 * Plain-text summary of a post, trimmed to a sensible length.
 *
 * @param WP_Post $post Post.
 * @param int     $max  Maximum characters.
 * @return string
 */
function salu_seo_post_summary( WP_Post $post, $max = 160 ) {
	$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	if ( mb_strlen( $text ) > $max ) {
		$text = rtrim( mb_substr( $text, 0, $max - 1 ) ) . '…';
	}
	return $text;
}

/**
 * Description built from the facts a product page shows (name, category, price and
 * availability), used when a product has no summary of its own.
 *
 * @param WP_Post $post Product.
 * @return string
 */
function salu_seo_product_fallback_description( WP_Post $post ) {
	$product = salu_product_get( $post->ID );
	if ( ! $product ) {
		return salu_default_description();
	}
	$parts = array( $product['name'] );
	if ( '' !== $product['category_name'] ) {
		$parts[0] .= ' (' . $product['category_name'] . ')';
	}
	if ( null !== $product['price'] ) {
		/* translators: %s: formatted price, for example TZS 850,000. */
		$parts[] = sprintf( __( 'Price %s.', 'salu-dxbtz' ), salu_format_price( $product['sale_price'] ?? $product['price'] ) );
	}
	$parts[] = $product['availability_label'] . '.';
	$parts[] = __( 'Request a quotation or order online from SALU DXBTZ.', 'salu-dxbtz' );
	return implode( ' ', $parts );
}

/**
 * Meta description for the current request.
 *
 * @param WP_Post|null $post Current post.
 * @return string
 */
function salu_seo_description_for( $post ) {
	if ( $post ) {
		$seo = salu_seo_get( $post->ID );
		if ( '' !== $seo['description'] ) {
			return $seo['description'];
		}
		$default = salu_seo_page_default( $post );
		if ( '' !== $default['description'] ) {
			return $default['description'];
		}
		if ( SALU_PRODUCT_POST_TYPE === $post->post_type ) {
			$summary = salu_seo_post_summary( $post );
			if ( '' !== $summary ) {
				return $summary;
			}
			return salu_seo_product_fallback_description( $post );
		} elseif ( '' !== trim( wp_strip_all_tags( $post->post_content ) ) ) {
			return salu_seo_post_summary( $post );
		}
	}
	return salu_default_description();
}

/**
 * Replaces the document title with the SEO title when one is set.
 *
 * @param string $title Title WordPress would use.
 * @return string
 */
function salu_seo_document_title( $title ) {
	$post = salu_seo_current_post();
	if ( $post ) {
		$seo = salu_seo_get( $post->ID );
		if ( '' !== $seo['title'] ) {
			return $seo['title'];
		}
		$default = salu_seo_page_default( $post );
		if ( '' !== $default['title'] ) {
			return $default['title'];
		}
		return $title;
	}
	if ( is_front_page() ) {
		return salu_default_home_title();
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'salu_seo_document_title', 20 );

/**
 * Canonical address of the current request, or '' when there should be none.
 *
 * @param WP_Post|null $post Current post.
 * @return string
 */
/**
 * A product with no translation in this language has no page of its own here: its canonical
 * points to the English page, and it is kept out of search results (see salu_seo_robots_directives).
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function salu_seo_untranslated_product( $post ) {
	return $post instanceof WP_Post
		&& SALU_PRODUCT_POST_TYPE === $post->post_type
		&& 'en' !== salu_current_lang()
		&& ! salu_product_has_translation( $post->ID, salu_current_lang() );
}

function salu_seo_canonical_url( $post ) {
	if ( is_search() || is_404() ) {
		return '';
	}
	if ( is_front_page() && ! $post ) {
		return home_url( '/' );
	}
	if ( $post ) {
		$seo = salu_seo_get( $post->ID );
		$url = '' !== $seo['canonical'] ? $seo['canonical'] : get_permalink( $post );
		if ( salu_seo_untranslated_product( $post ) ) {
			return salu_lang_alternates( $url )['en'];
		}
		return $url;
	}
	return '';
}

/**
 * Social sharing image: the page's own image, else the first product photo, else the logo.
 *
 * @param WP_Post|null $post Current post.
 * @return array{url:string,width:int,height:int,alt:string}|null
 */
function salu_seo_share_image( $post ) {
	$id = 0;
	if ( $post ) {
		$id = (int) salu_seo_get( $post->ID )['og_image'];
		if ( ! $id ) {
			$id = salu_seo_default_share_image( $post );
		}
	}
	if ( $id && wp_attachment_is_image( $id ) ) {
		$src = wp_get_attachment_image_src( $id, 'large' );
		if ( $src ) {
			$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			if ( $post && SALU_PRODUCT_POST_TYPE === $post->post_type ) {
				$product_alt = trim( (string) get_post_meta( $post->ID, '_salu_image_alt', true ) );
				$alt         = '' !== $product_alt ? $product_alt : $alt;
			}
			return array(
				'url'    => $src[0],
				'width'  => (int) $src[1],
				'height' => (int) $src[2],
				'alt'    => '' !== $alt ? $alt : get_the_title( $id ),
			);
		}
	}

	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo ) {
		$src = wp_get_attachment_image_src( $logo, 'full' );
		if ( $src ) {
			return array(
				'url'    => $src[0],
				'width'  => (int) $src[1],
				'height' => (int) $src[2],
				'alt'    => SALU_BRAND_NAME,
			);
		}
	}
	return null;
}

/**
 * Language versions of the page for search engines (hreflang), including x-default = English.
 * A product without a translation in a language is left out of that language.
 *
 * @param string   $url  Canonical address of the page.
 * @param WP_Post|null $post Current post.
 */
function salu_seo_hreflang_links( $url, $post ) {
	$alternates = salu_lang_alternates( $url );
	foreach ( salu_lang_catalog() as $code => $lang ) {
		if ( $post && SALU_PRODUCT_POST_TYPE === $post->post_type && 'en' !== $code && ! salu_product_has_translation( $post->ID, $code ) ) {
			continue;
		}
		echo '<link rel="alternate" hreflang="' . esc_attr( $code ) . '" href="' . esc_url( $alternates[ $code ] ) . '" />' . "\n";
	}
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $alternates['en'] ) . '" />' . "\n";
}

/**
 * Open Graph: the other language versions of the page.
 *
 * @param WP_Post|null $post Current post.
 */
function salu_seo_locale_alternates( $post ) {
	foreach ( salu_lang_catalog() as $code => $lang ) {
		if ( $code === salu_current_lang() ) {
			continue;
		}
		if ( $post && SALU_PRODUCT_POST_TYPE === $post->post_type && 'en' !== $code && ! salu_product_has_translation( $post->ID, $code ) ) {
			continue;
		}
		echo '<meta property="og:locale:alternate" content="' . esc_attr( $lang['locale'] ) . '" />' . "\n";
	}
}

/**
 * Outputs the search and sharing tags in the head.
 */
function salu_seo_head() {
	if ( is_admin() ) {
		return;
	}

	$post        = salu_seo_current_post();
	$seo         = $post ? salu_seo_get( $post->ID ) : array();
	$description = trim( wp_strip_all_tags( salu_seo_description_for( $post ) ) );
	$url         = salu_seo_canonical_url( $post );
	$is_product  = $post && SALU_PRODUCT_POST_TYPE === $post->post_type;

	$og_title = $post && ! empty( $seo['og_title'] ) ? $seo['og_title'] : wp_get_document_title();
	$og_desc  = $post && ! empty( $seo['og_description'] ) ? $seo['og_description'] : $description;
	$image    = salu_seo_share_image( $post );

	echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
	if ( '' !== $url ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
		salu_seo_hreflang_links( $url, $post );
	}

	echo '<meta property="og:site_name" content="' . esc_attr( SALU_BRAND_NAME ) . '" />' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( str_replace( '-', '_', get_locale() ) ) . '" />' . "\n";
	salu_seo_locale_alternates( $post );
	echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $og_desc ) . '" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $is_product ? 'product' : 'website' ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( '' !== $url ? $url : home_url( '/' ) ) . '" />' . "\n";

	if ( $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image['url'] ) . '" />' . "\n";
		echo '<meta property="og:image:width" content="' . esc_attr( (string) $image['width'] ) . '" />' . "\n";
		echo '<meta property="og:image:height" content="' . esc_attr( (string) $image['height'] ) . '" />' . "\n";
		echo '<meta property="og:image:alt" content="' . esc_attr( $image['alt'] ) . '" />' . "\n";
	}

	echo '<meta name="twitter:card" content="' . esc_attr( $image ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $og_desc ) . '" />' . "\n";
	if ( $image ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image['url'] ) . '" />' . "\n";
		echo '<meta name="twitter:image:alt" content="' . esc_attr( $image['alt'] ) . '" />' . "\n";
	}

	$verification = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) get_theme_mod( 'salu_google_verification', '' ) );
	if ( '' !== $verification ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $verification ) . '" />' . "\n";
	}

	salu_seo_output_schema();
}
remove_action( 'wp_head', 'rel_canonical' );
add_action( 'wp_head', 'salu_seo_head', 1 );

/**
 * Robots rules for the current request. Search results, 404 pages and preview pages are
 * kept out of the index; pages an administrator hid are noindexed.
 *
 * @param array $robots Directives WordPress would output.
 * @return array
 */
function salu_seo_robots_directives( $robots ) {
	$post = salu_seo_current_post();
	if ( salu_seo_untranslated_product( $post ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	if ( is_search() || is_404() || is_preview() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	if ( $post && ! empty( salu_seo_get( $post->ID )['noindex'] ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'salu_seo_robots_directives' );
