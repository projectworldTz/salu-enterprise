<?php
/**
 * Crawling and indexing: the XML sitemap (/sitemap.xml), robots.txt, HTTPS enforcement,
 * 301 redirects for renamed product addresses, and noindex on the login page.
 *
 * The sitemap lists only published, indexable pages and products that have a price and
 * are shown on the website. Admin, login, search and draft addresses are never listed.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------------------------
 * Sitemap
 * ---------------------------------------------------------------------------------- */

// WordPress's own wp-sitemap.xml would list the same pages without the product images.
add_filter( 'wp_sitemaps_enabled', '__return_false' );

/**
 * Adds the /sitemap.xml address.
 */
function salu_seo_sitemap_rewrite() {
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?salu_sitemap=1', 'top' );
}
add_action( 'init', 'salu_seo_sitemap_rewrite' );

/**
 * Registers the query variable used by the sitemap address.
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function salu_seo_sitemap_query_var( $vars ) {
	$vars[] = 'salu_sitemap';
	return $vars;
}
add_filter( 'query_vars', 'salu_seo_sitemap_query_var' );

/**
 * Formats a post's last change as W3C date (for the sitemap lastmod element).
 *
 * @param WP_Post $post Post.
 * @return string
 */
function salu_seo_lastmod( WP_Post $post ) {
	$time = strtotime( $post->post_modified_gmt . ' UTC' );
	return $time ? gmdate( 'c', $time ) : '';
}

/**
 * True when a post has been marked as hidden from search engines.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function salu_seo_is_noindex( $post_id ) {
	return ! empty( salu_seo_get( $post_id )['noindex'] );
}

/**
 * Collects the URLs for the sitemap.
 *
 * @return array<int,array{loc:string,lastmod:string,images:array<int,array{loc:string,title:string}>}>
 */
function salu_seo_sitemap_entries() {
	$entries = array();

	$entries[] = array(
		'loc'     => home_url( '/' ),
		'lastmod' => '',
		'images'  => array(),
	);

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	foreach ( $pages as $page ) {
		if ( salu_seo_is_noindex( $page->ID ) || (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
			continue;
		}
		$entries[] = array(
			'loc'     => get_permalink( $page ),
			'lastmod' => salu_seo_lastmod( $page ),
			'images'  => array(),
		);
	}

	foreach ( salu_product_list() as $product ) {
		if ( salu_seo_is_noindex( $product['id'] ) ) {
			continue;
		}
		$post    = get_post( $product['id'] );
		$images  = array();
		foreach ( $product['images'] as $image ) {
			$images[] = array(
				'loc'   => $image['url'],
				'title' => $product['name'],
			);
		}
		$entries[] = array(
			'loc'     => $product['url'],
			'lastmod' => $post ? salu_seo_lastmod( $post ) : '',
			'images'  => $images,
			'product' => (int) $product['id'],
		);
	}

	$unique = array();
	foreach ( $entries as $entry ) {
		$unique[ $entry['loc'] ] = $entry;
	}
	return array_values( $unique );
}

/**
 * Prints /sitemap.xml when that address is requested.
 */
function salu_seo_sitemap_output() {
	if ( ! get_query_var( 'salu_sitemap' ) ) {
		return;
	}

	$entries = salu_seo_sitemap_entries();

	nocache_headers();
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
	foreach ( $entries as $entry ) {
		// One <url> per language version of the page, each listing all versions (hreflang).
		$alternates = salu_lang_alternates( $entry['loc'] );
		$versions   = array();
		foreach ( salu_lang_catalog() as $code => $lang ) {
			if ( 'en' !== $code && ! empty( $entry['product'] ) && ! salu_product_has_translation( $entry['product'], $code ) ) {
				continue;
			}
			$versions[ $code ] = $alternates[ $code ];
		}
		foreach ( $versions as $code => $loc ) {
			echo "\t<url>\n";
			echo "\t\t<loc>" . esc_url( $loc ) . "</loc>\n";
			if ( '' !== $entry['lastmod'] ) {
				echo "\t\t<lastmod>" . esc_html( $entry['lastmod'] ) . "</lastmod>\n";
			}
			foreach ( $versions as $alt_code => $alt_loc ) {
				echo "\t\t<xhtml:link rel=\"alternate\" hreflang=\"" . esc_attr( $alt_code ) . "\" href=\"" . esc_url( $alt_loc ) . "\" />\n";
			}
			echo "\t\t<xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"" . esc_url( $alternates['en'] ) . "\" />\n";
			foreach ( $entry['images'] as $image ) {
				echo "\t\t<image:image>\n";
				echo "\t\t\t<image:loc>" . esc_url( $image['loc'] ) . "</image:loc>\n";
				echo "\t\t\t<image:title>" . esc_html( $image['title'] ) . "</image:title>\n";
				echo "\t\t</image:image>\n";
			}
			echo "\t</url>\n";
		}
	}
	echo "</urlset>\n";
	exit;
}
add_action( 'template_redirect', 'salu_seo_sitemap_output', 0 );

/* ------------------------------------------------------------------------------------
 * robots.txt
 * ---------------------------------------------------------------------------------- */

/**
 * Builds robots.txt. When the site is set to discourage search engines (Settings >
 * Reading), every address is blocked.
 *
 * @param string $output Default output.
 * @param bool   $public Whether the site is public.
 * @return string
 */
function salu_seo_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return "User-agent: *\nDisallow: /\n";
	}
	$lines   = array(
		'User-agent: *',
		'Disallow: /wp-admin/',
		'Allow: /wp-admin/admin-ajax.php',
		'',
		'Sitemap: ' . home_url( '/sitemap.xml' ),
		'',
	);
	return implode( "\n", $lines );
}
add_filter( 'robots_txt', 'salu_seo_robots_txt', 10, 2 );

/* ------------------------------------------------------------------------------------
 * HTTPS and redirects
 * ---------------------------------------------------------------------------------- */

/**
 * Sends visitors who open the site over plain HTTP to HTTPS, when the site address is
 * HTTPS. Checks the proxy header too, so a load balancer does not cause a redirect loop.
 */
function salu_seo_force_https() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	if ( 0 !== strpos( home_url( '/' ), 'https://' ) || is_ssl() ) {
		return;
	}
	$forwarded = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ) : '';
	if ( 'https' === $forwarded ) {
		return;
	}
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- used only in a safe redirect.
	if ( '' === $host ) {
		return;
	}
	wp_safe_redirect( 'https://' . $host . $path, 301 );
	exit;
}
add_action( 'template_redirect', 'salu_seo_force_https', 1 );

/**
 * Renamed products: when a product's address changes, the old address is remembered and
 * sends a permanent redirect to the new one.
 */
function salu_seo_redirect_old_product_slug() {
	if ( ! is_404() ) {
		return;
	}
	$slug = (string) get_query_var( SALU_PRODUCT_POST_TYPE );
	if ( '' === $slug ) {
		return;
	}
	$found = get_posts(
		array(
			'post_type'      => SALU_PRODUCT_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small table, exact-match on a serialised list.
				array(
					'key'     => '_salu_old_slugs',
					'value'   => '"' . $slug . '"',
					'compare' => 'LIKE',
				),
			),
		)
	);
	if ( $found && salu_product_get( $found[0]->ID ) && null !== salu_product_get( $found[0]->ID )['price'] ) {
		wp_safe_redirect( get_permalink( $found[0] ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'salu_seo_redirect_old_product_slug', 2 );

/* ------------------------------------------------------------------------------------
 * Login page
 * ---------------------------------------------------------------------------------- */

/**
 * Keeps the login page out of search results.
 */
function salu_seo_login_noindex() {
	echo '<meta name="robots" content="noindex,nofollow" />' . "\n";
}
add_action( 'login_head', 'salu_seo_login_noindex' );
