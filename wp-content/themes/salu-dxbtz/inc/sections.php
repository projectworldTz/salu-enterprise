<?php
/**
 * Homepage sections and footer links that only appear once their content has been entered.
 * Nothing is invented: an empty figure, testimonial, FAQ answer or social link is not shown.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Company figures that have been entered (value not empty).
 *
 * @return array<int,array{value:string,label:string}>
 */
function salu_home_stats() {
	$stats = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		$value = trim( salu_text( 'stat' . $i . '_value' ) );
		if ( '' !== $value ) {
			$stats[] = array(
				'value' => $value,
				'label' => salu_text( 'stat' . $i . '_label' ),
			);
		}
	}
	return $stats;
}

/**
 * "Why choose" items with a title.
 *
 * @return array<int,array{title:string,text:string}>
 */
function salu_home_why_items() {
	$items = array();
	for ( $i = 1; $i <= 6; $i++ ) {
		$title = trim( salu_text( 'why' . $i . '_title' ) );
		if ( '' !== $title ) {
			$items[] = array(
				'title' => $title,
				'text'  => salu_text( 'why' . $i . '_text' ),
			);
		}
	}
	return $items;
}

/**
 * FAQ items that have both a question and an answer.
 *
 * @return array<int,array{q:string,a:string}>
 */
function salu_home_faq_items() {
	$items = array();
	for ( $i = 1; $i <= 6; $i++ ) {
		$q = trim( salu_text( 'faq' . $i . '_q' ) );
		$a = trim( salu_text( 'faq' . $i . '_a' ) );
		if ( '' !== $q && '' !== $a ) {
			$items[] = array(
				'q' => $q,
				'a' => $a,
			);
		}
	}
	return $items;
}

/**
 * Testimonials that have a quote.
 *
 * @return array<int,array{quote:string,name:string,company:string}>
 */
function salu_home_testimonials() {
	$items = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$quote = trim( salu_text( 't' . $i . '_quote' ) );
		if ( '' !== $quote ) {
			$items[] = array(
				'quote'   => $quote,
				'name'    => salu_text( 't' . $i . '_name' ),
				'company' => salu_text( 't' . $i . '_company' ),
			);
		}
	}
	return $items;
}

/**
 * Social media links that have an address. Only http and https addresses are used.
 *
 * @return array<int,array{label:string,url:string}>
 */
function salu_social_links() {
	$links = array();
	$nets  = array(
		'facebook'  => 'Facebook',
		'linkedin'  => 'LinkedIn',
		'instagram' => 'Instagram',
		'x'         => 'X',
	);
	foreach ( $nets as $key => $label ) {
		$url = esc_url_raw( trim( salu_text( 'social_' . $key ) ) );
		if ( '' !== $url && in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
			$links[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	return $links;
}
