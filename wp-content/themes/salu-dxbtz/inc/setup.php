<?php
/**
 * Automatic setup step. Runs once per SALU_SETUP_VERSION, so that a deploy with ./deploy.sh
 * also brings the database-driven parts of the site up to date:
 *
 *  - The "SALU Primary" menu: labels and order, matched to pages by slug.
 *  - Photo placements: photos from assets/photos are imported into the Media Library and
 *    put into placements that are still empty. Placements that already hold photos (for
 *    example ones the client chose in Page Images) are never changed.
 *
 * To run the step again on a site, raise SALU_SETUP_VERSION below.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SALU_SETUP_VERSION' ) ) {
	define( 'SALU_SETUP_VERSION', 2 );
}

/**
 * Menu items of the SALU Primary menu, in order: page slug and label.
 *
 * @return array<int,array{0:string,1:string}>
 */
function salu_setup_menu_items() {
	return array(
		array( 'home', 'Home' ),
		array( 'about', 'About' ),
		array( 'industrial-automotive-spare-parts', 'Industrial & Automotive' ),
		array( 'electronics-technology', 'Electronics' ),
		array( 'wholesale-business-procurement', 'Wholesale' ),
		array( 'contact', 'Contact' ),
	);
}

/**
 * Photos for each placement, in order: placement key => list of [ file name (without
 * .webp) , title ]. The files are in assets/photos.
 *
 * @return array<string,array<int,array{0:string,1:string}>>
 */
function salu_setup_photo_map() {
	return array(
		'home_hero'            => array( array( 'home1', 'Home hero' ) ),
		'home_cat_industrial'  => array( array( 'h9', 'Home card Industrial and Automotive' ) ),
		'home_cat_electronics' => array( array( 'h10', 'Home card Electronics and Technology' ) ),
		'about_banner'         => array( array( 'h4', 'About banner' ) ),
		'about_main'           => array( array( 'h20', 'About main photo' ) ),
		'about_gallery'        => array( array( 'h5', 'About gallery 1' ), array( 'h6', 'About gallery 2' ) ),
		'industrial_banner'    => array( array( 'home2', 'Industrial and Automotive banner' ) ),
		'industrial'           => array( array( 'h7', 'Industrial and Automotive product' ) ),
		'electronics_banner'   => array( array( '12', 'Electronics and Technology banner' ) ),
		'electronics'          => array( array( 'h13', 'Electronics and Technology product' ) ),
		'wholesale_banner'     => array( array( 'h14', 'Wholesale and Procurement banner' ) ),
		'wholesale'            => array(
			array( 'h16', 'Wholesale & Procurement product 1' ),
			array( 'home3', 'Wholesale & Procurement product 2' ),
			array( 'h17', 'Wholesale & Procurement product 3' ),
		),
		'contact_side'         => array( array( 'h18', 'Contact page photo' ) ),
	);
}

/**
 * Runs the setup step when the stored version is older than SALU_SETUP_VERSION.
 */
function salu_maybe_run_setup() {
	if ( (int) get_option( 'salu_setup_version', 0 ) >= SALU_SETUP_VERSION ) {
		return;
	}
	if ( get_transient( 'salu_setup_running' ) ) {
		return;
	}
	set_transient( 'salu_setup_running', 1, 120 );

	salu_setup_menu();
	salu_setup_photos();

	update_option( 'salu_setup_version', SALU_SETUP_VERSION, false );
	delete_transient( 'salu_setup_running' );
}
add_action( 'init', 'salu_maybe_run_setup', 30 );

/**
 * Sets the labels and order of the SALU Primary menu, and assigns it to the primary location
 * when that location is empty.
 */
function salu_setup_menu() {
	require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

	$menu = wp_get_nav_menu_object( 'SALU Primary' );
	$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( 'SALU Primary' );
	if ( ! $menu_id || is_wp_error( $menu_id ) ) {
		return;
	}

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( empty( $locations['primary'] ) ) {
		$locations['primary'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	$existing = wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) );
	$existing = $existing ? $existing : array();

	foreach ( salu_setup_menu_items() as $position => $entry ) {
		list( $slug, $label ) = $entry;
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $page ) {
			continue;
		}

		$item_id = 0;
		foreach ( $existing as $item ) {
			if ( 'post_type' === $item->type && 'page' === $item->object && (int) $item->object_id === (int) $page->ID && 0 === (int) $item->menu_item_parent ) {
				$item_id = (int) $item->db_id;
				break;
			}
		}

		wp_update_nav_menu_item(
			$menu_id,
			$item_id,
			array(
				'menu-item-title'     => $label,
				'menu-item-object-id' => $page->ID,
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $position + 1,
			)
		);
	}
}

/**
 * Fills the photo placements that are still empty with the bundled photos.
 */
function salu_setup_photos() {
	foreach ( salu_setup_photo_map() as $key => $photos ) {
		if ( ! empty( salu_photo_items( $key ) ) ) {
			continue;
		}

		$rows = array();
		foreach ( $photos as $photo ) {
			list( $base, $title ) = $photo;
			$id = salu_setup_import_photo( $base, $title );
			if ( $id ) {
				$rows[] = array( 'id' => $id );
			}
		}

		if ( $rows ) {
			update_option( 'salu_photos_' . $key, $rows, false );
		}
	}
}

/**
 * Imports one bundled photo into the Media Library. A photo already imported is reused
 * (found by its _salu_seed meta), so running the setup again never creates duplicates.
 *
 * @param string $base  File name without extension, in assets/photos.
 * @param string $title Title and alt text.
 * @return int Attachment ID, or 0 on failure.
 */
function salu_setup_import_photo( $base, $title ) {
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_salu_seed',
			'meta_value'     => $base,
		)
	);
	if ( $found ) {
		// Keep titles and alt text of photos this step imported up to date.
		$existing_id = (int) $found[0];
		if ( get_the_title( $existing_id ) !== $title ) {
			wp_update_post( array( 'ID' => $existing_id, 'post_title' => $title ) );
		}
		update_post_meta( $existing_id, '_wp_attachment_image_alt', $title );
		return $existing_id;
	}

	$source = get_template_directory() . '/assets/photos/' . $base . '.webp';
	if ( ! is_readable( $source ) ) {
		return 0;
	}

	$upload = wp_upload_bits( $base . '.webp', null, file_get_contents( $source ) );
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$filetype = wp_check_filetype( $upload['file'] );
	$id       = wp_insert_attachment(
		array(
			'post_mime_type' => $filetype['type'],
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	update_post_meta( $id, '_salu_seed', $base );

	return (int) $id;
}
