<?php
/**
 * SALU DXBTZ theme bootstrap.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SALU_VERSION', '1.4.1' );

require_once get_template_directory() . '/inc/i18n.php';
require_once get_template_directory() . '/inc/i18n-admin.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/content.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/seo-meta.php';
require_once get_template_directory() . '/inc/seo-schema.php';
require_once get_template_directory() . '/inc/seo-sitemap.php';
require_once get_template_directory() . '/inc/mail.php';
require_once get_template_directory() . '/inc/quote-request.php';
require_once get_template_directory() . '/inc/admin.php';
require_once get_template_directory() . '/inc/admin-ui.php';
require_once get_template_directory() . '/inc/page-images.php';
require_once get_template_directory() . '/inc/console.php';
require_once get_template_directory() . '/inc/layout.php';
require_once get_template_directory() . '/inc/setup.php';
require_once get_template_directory() . '/inc/sections.php';
require_once get_template_directory() . '/inc/migrations.php';
require_once get_template_directory() . '/inc/products.php';
require_once get_template_directory() . '/inc/products-i18n.php';
require_once get_template_directory() . '/inc/products-admin.php';
require_once get_template_directory() . '/inc/feedback.php';
require_once get_template_directory() . '/inc/feedback-admin.php';
require_once get_template_directory() . '/inc/reviews.php';
require_once get_template_directory() . '/inc/reviews-admin.php';

/**
 * Sends baseline security headers on front-end responses.
 */
function salu_security_headers() {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'X-Frame-Options: SAMEORIGIN' );
}
add_action( 'send_headers', 'salu_security_headers' );

/**
 * Removes head/script bloat that this site does not use (emoji and embed scripts).
 */
function salu_performance_cleanup() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
}
add_action( 'init', 'salu_performance_cleanup' );

/**
 * Stops loading the oEmbed iframe script on the front end.
 */
function salu_dequeue_embed_script() {
	wp_deregister_script( 'wp-embed' );
}
add_action( 'wp_footer', 'salu_dequeue_embed_script', 1 );

/**
 * Registers theme supports, menus and image sizes.
 */
function salu_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'responsive-embeds' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'salu-dxbtz' ),
		)
	);

	add_image_size( 'salu-card', 800, 520, true );
}
add_action( 'after_setup_theme', 'salu_theme_setup' );

/**
 * Enqueues the single stylesheet and the deferred script.
 */
function salu_enqueue_assets() {
	wp_enqueue_style( 'salu-main', get_theme_file_uri( 'assets/css/theme.css' ), array(), SALU_VERSION );
	wp_enqueue_style( 'salu-motion', get_theme_file_uri( 'assets/css/motion.css' ), array( 'salu-main' ), SALU_VERSION );
	wp_enqueue_style( 'salu-sections', get_theme_file_uri( 'assets/css/sections.css' ), array( 'salu-main' ), SALU_VERSION );
	wp_enqueue_style( 'salu-i18n', get_theme_file_uri( 'assets/css/i18n.css' ), array( 'salu-main' ), SALU_VERSION );
	wp_enqueue_script(
		'salu-motion',
		get_theme_file_uri( 'assets/js/motion.js' ),
		array(),
		SALU_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_enqueue_script(
		'salu-main',
		get_theme_file_uri( 'assets/js/main.js' ),
		array(),
		SALU_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'salu_enqueue_assets' );

/**
 * Styles for products and customer reviews, and the validation script for the
 * Customer Reviews form (only on the page that has it).
 */
function salu_enqueue_feature_assets() {
	wp_localize_script( 'salu-main', 'saluI18n', salu_js_strings() );
	wp_enqueue_style( 'salu-products', get_theme_file_uri( 'assets/css/products.css' ), array( 'salu-main' ), SALU_VERSION );
	wp_enqueue_style( 'salu-feedback', get_theme_file_uri( 'assets/css/feedback.css' ), array( 'salu-main' ), SALU_VERSION );
	wp_enqueue_style( 'salu-reviews', get_theme_file_uri( 'assets/css/reviews.css' ), array( 'salu-products' ), SALU_VERSION );
	if ( is_page_template( 'page-customer-views.php' ) ) {
		wp_enqueue_script( 'salu-feedback', get_theme_file_uri( 'assets/js/feedback.js' ), array(), SALU_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script( 'salu-feedback', 'saluI18n', salu_js_strings() );
	}
}
add_action( 'wp_enqueue_scripts', 'salu_enqueue_feature_assets' );

/**
 * Returns a theme setting, or the default when it is not set.
 *
 * @param string $key     Theme mod key.
 * @param mixed  $default Default value.
 * @return mixed
 */
function salu_option( $key, $default = '' ) {
	return get_theme_mod( $key, $default );
}

/**
 * Returns the URL of a page by slug, falling back to the expected path.
 *
 * @param string $slug Page slug.
 * @return string
 */
function salu_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post ) {
		return get_permalink( $page );
	}
	return home_url( '/' . $slug . '/' );
}

/**
 * Returns an inline SVG icon (decorative, hidden from screen readers).
 *
 * @param string $name Icon name from the set below.
 * @return string SVG markup, or an empty string for unknown names.
 */
function salu_icon( $name ) {
	$paths = array(
		'gear'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		'bolt'    => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
		'cart'    => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
		'chip'    => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
		'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		'truck'   => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
		'doc'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
		'check'   => '<path d="m5 12 5 5L20 7"/>',
		'chat'    => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
		'globe'   => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20"/>',
		'layers'  => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
		'car'     => '<path d="M5 17h14M3 11l2-6h14l2 6v6H3z"/><circle cx="7.5" cy="17" r="1.5"/><circle cx="16.5" cy="17" r="1.5"/>',
		'plug'    => '<path d="M12 22v-5M9 8V2M15 8V2M18 8H6v4a6 6 0 0 0 12 0z"/>',
		'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Builds a WhatsApp click-to-chat link, or an empty string when no number is set.
 *
 * @param string $message Optional prefilled message.
 * @return string
 */
function salu_whatsapp_url( $message = '' ) {
	$number = preg_replace( '/\D+/', '', (string) salu_option( 'salu_whatsapp_number', '' ) );
	if ( '' === $number ) {
		return '';
	}

	$url = 'https://wa.me/' . $number;
	if ( '' !== $message ) {
		$url = add_query_arg( 'text', rawurlencode( $message ), $url );
	}
	return $url;
}
