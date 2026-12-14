<?php
/**
 * Basic SEO: meta description, Open Graph tags and Organization schema.
 *
 * Titles come from add_theme_support( 'title-tag' ); canonical URLs and the XML
 * sitemap come from WordPress core (wp-sitemap.xml).
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
	return __('SALU DXBTZ sources industrial and automotive spare parts, electronics and technology products, and wholesale supplies for business buyers. Request a quotation online.', 'salu-dxbtz' );
}

/**
 * Outputs meta description, Open Graph and Organization JSON-LD in the head.
 */
function salu_seo_head() {
	if ( is_admin() ) {
		return;
	}

	$description = '';
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$description = has_excerpt( $post )
				? get_the_excerpt( $post )
				: wp_trim_words( wp_strip_all_tags( $post->post_content ), 30, '…' );
		}
	}
	if ( '' === trim( $description ) ) {
		$description = salu_default_description();
	}
	$description = trim( wp_strip_all_tags( $description ) );

	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( '/' );

	echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( is_singular() ? 'article' : 'website' ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
	echo '<meta name="twitter:card" content="summary" />' . "\n";

	$schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Organization',
		'name'     => get_bloginfo( 'name' ),
		'url'      => home_url( '/' ),
	);

	$phone = salu_option( 'salu_phone', '' );
	$email = salu_option( 'salu_email', '' );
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
		$schema['contactPoint'] = array( $contact );
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'salu_seo_head', 1 );
