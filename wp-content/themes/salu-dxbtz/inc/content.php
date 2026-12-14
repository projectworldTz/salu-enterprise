<?php
/**
 * Editable website text.
 *
 * Headings, short descriptions and service lists are stored as theme settings and
 * edited under Appearance > Customize > SALU Website Content (or SALU Content in the
 * sidebar). Page titles and body copy are edited in Pages as usual.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the editable sections, in the order they appear in the Customizer.
 *
 * @return array<string,string> Section key => title.
 */
function salu_content_sections() {
	return array(
		'home_hero'     => __( 'Home: hero', 'salu-dxbtz' ),
		'home_services' => __( 'Home: service cards', 'salu-dxbtz' ),
		'home_process'  => __( 'Home: how we work', 'salu-dxbtz' ),
		'home_cta'      => __( 'Home: call to action', 'salu-dxbtz' ),
		'about'         => __( 'About page', 'salu-dxbtz' ),
		'industrial'    => __( 'Industrial & Automotive page', 'salu-dxbtz' ),
		'electronics'   => __( 'Electronics & Technology page', 'salu-dxbtz' ),
		'wholesale'     => __( 'Wholesale & Business page', 'salu-dxbtz' ),
		'contact'       => __( 'Contact page', 'salu-dxbtz' ),
		'shared'        => __( 'Shared: service page call to action', 'salu-dxbtz' ),
	);
}

/**
 * Returns every editable field: key => array( section, label, type, default ).
 * Type is 'text' or 'textarea'. For service lists, use one item per line.
 *
 * @return array<string,array{0:string,1:string,2:string,3:string}>
 */
function salu_content_fields() {
	$fields = array(
		// Home: hero.
		'home_hero_eyebrow'  => array( 'home_hero', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Sourcing · Procurement · Supply', 'salu-dxbtz' ) ),
		'home_hero_title'    => array( 'home_hero', __( 'Heading', 'salu-dxbtz' ), 'textarea', __( 'Sourcing for industrial, automotive and electronics parts', 'salu-dxbtz' ) ),
		'home_hero_lead'     => array( 'home_hero', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'Send us your part list or a product photo. We source, quote and coordinate supply for business buyers, in one place.', 'salu-dxbtz' ) ),

		// Home: service cards.
		'home_services_eyebrow' => array( 'home_services', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'What we source', 'salu-dxbtz' ) ),
		'home_services_title'   => array( 'home_services', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'Three areas, one point of contact', 'salu-dxbtz' ) ),
		'home_services_intro'   => array( 'home_services', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'Whether you buy a single bearing or a full year of supplies, you deal with one team.', 'salu-dxbtz' ) ),
		'home_card1_title'      => array( 'home_services', __( 'Card 1 title', 'salu-dxbtz' ), 'text', __( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ) ),
		'home_card1_text'       => array( 'home_services', __( 'Card 1 text', 'salu-dxbtz' ), 'textarea', __( 'Machinery, drivetrain, brake, filter and electrical parts, sourced to your specification or sample.', 'salu-dxbtz' ) ),
		'home_card2_title'      => array( 'home_services', __( 'Card 2 title', 'salu-dxbtz' ), 'text', __( 'Electronics & Technology', 'salu-dxbtz' ) ),
		'home_card2_text'       => array( 'home_services', __( 'Card 2 text', 'salu-dxbtz' ), 'textarea', __( 'Components, connectors, power modules and test equipment for engineering and production teams.', 'salu-dxbtz' ) ),
		'home_card3_title'      => array( 'home_services', __( 'Card 3 title', 'salu-dxbtz' ), 'text', __( 'Wholesale & Business Procurement', 'salu-dxbtz' ) ),
		'home_card3_text'       => array( 'home_services', __( 'Card 3 text', 'salu-dxbtz' ), 'textarea', __( 'Bulk supply and recurring replenishment across several categories, under one account.', 'salu-dxbtz' ) ),

		// Home: process.
		'home_process_eyebrow' => array( 'home_process', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Process', 'salu-dxbtz' ) ),
		'home_process_title'   => array( 'home_process', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'How we work with you', 'salu-dxbtz' ) ),
		'home_process_intro'   => array( 'home_process', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'A simple, documented process from first request to delivery.', 'salu-dxbtz' ) ),
		'home_step1_title'     => array( 'home_process', __( 'Step 1 title', 'salu-dxbtz' ), 'text', __( 'Send your request', 'salu-dxbtz' ) ),
		'home_step1_text'      => array( 'home_process', __( 'Step 1 text', 'salu-dxbtz' ), 'textarea', __( 'Describe the products, quantities and attach a photo or part number.', 'salu-dxbtz' ) ),
		'home_step2_title'     => array( 'home_process', __( 'Step 2 title', 'salu-dxbtz' ), 'text', __( 'We source', 'salu-dxbtz' ) ),
		'home_step2_text'      => array( 'home_process', __( 'Step 2 text', 'salu-dxbtz' ), 'textarea', __( 'We identify suitable products and suppliers for your requirement.', 'salu-dxbtz' ) ),
		'home_step3_title'     => array( 'home_process', __( 'Step 3 title', 'salu-dxbtz' ), 'text', __( 'You receive a quotation', 'salu-dxbtz' ) ),
		'home_step3_text'      => array( 'home_process', __( 'Step 3 text', 'salu-dxbtz' ), 'textarea', __( 'Pricing and availability are sent to you by email or WhatsApp.', 'salu-dxbtz' ) ),
		'home_step4_title'     => array( 'home_process', __( 'Step 4 title', 'salu-dxbtz' ), 'text', __( 'Order and delivery', 'salu-dxbtz' ) ),
		'home_step4_text'      => array( 'home_process', __( 'Step 4 text', 'salu-dxbtz' ), 'textarea', __( 'Once you approve, we confirm the order and coordinate delivery.', 'salu-dxbtz' ) ),

		// Home: call to action.
		'home_cta_title' => array( 'home_cta', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'Need a part quoted today?', 'salu-dxbtz' ) ),
		'home_cta_text'  => array( 'home_cta', __( 'Text', 'salu-dxbtz' ), 'textarea', __( 'Tell us what you need. It takes a few minutes.', 'salu-dxbtz' ) ),

		// About page.
		'about_eyebrow'      => array( 'about', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Company profile', 'salu-dxbtz' ) ),
		'about_lead'         => array( 'about', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'SALU DXBTZ is a sourcing and procurement partner for industrial, automotive, electronics and wholesale buyers.', 'salu-dxbtz' ) ),
		'about_pillars_title' => array( 'about', __( 'Section heading', 'salu-dxbtz' ), 'text', __( 'What we do', 'salu-dxbtz' ) ),
		'about_pillar1_title' => array( 'about', __( 'Service 1 title', 'salu-dxbtz' ), 'text', __( 'Sourcing', 'salu-dxbtz' ) ),
		'about_pillar1_text'  => array( 'about', __( 'Service 1 text', 'salu-dxbtz' ), 'textarea', __( 'We find suitable products and suppliers from your part list, sample or photo.', 'salu-dxbtz' ) ),
		'about_pillar2_title' => array( 'about', __( 'Service 2 title', 'salu-dxbtz' ), 'text', __( 'Quotation', 'salu-dxbtz' ) ),
		'about_pillar2_text'  => array( 'about', __( 'Service 2 text', 'salu-dxbtz' ), 'textarea', __( 'Clear pricing, availability and lead times, sent to you in writing.', 'salu-dxbtz' ) ),
		'about_pillar3_title' => array( 'about', __( 'Service 3 title', 'salu-dxbtz' ), 'text', __( 'Coordination', 'salu-dxbtz' ) ),
		'about_pillar3_text'  => array( 'about', __( 'Service 3 text', 'salu-dxbtz' ), 'textarea', __( 'One point of contact from order confirmation through to delivery.', 'salu-dxbtz' ) ),
		'about_cta_title'     => array( 'about', __( 'Call to action heading', 'salu-dxbtz' ), 'text', __( 'Work with us', 'salu-dxbtz' ) ),
		'about_cta_text'      => array( 'about', __( 'Call to action text', 'salu-dxbtz' ), 'textarea', __( 'Tell us what you need and we will get back to you.', 'salu-dxbtz' ) ),

		// Industrial & Automotive page.
		'industrial_eyebrow'     => array( 'industrial', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Industrial & Automotive', 'salu-dxbtz' ) ),
		'industrial_lead'        => array( 'industrial', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'Spare parts for machinery, production lines and vehicles, sourced to your specification.', 'salu-dxbtz' ) ),
		'industrial_group1_heading' => array( 'industrial', __( 'List 1 heading', 'salu-dxbtz' ), 'text', __( 'Industrial spare parts', 'salu-dxbtz' ) ),
		'industrial_group1_items'   => array( 'industrial', __( 'List 1 items (one per line)', 'salu-dxbtz' ), 'textarea', "Bearings and transmission components\nHydraulic and pneumatic components\nMaintenance, repair and operations (MRO) supplies\nParts sourced from a drawing or sample" ),
		'industrial_group2_heading' => array( 'industrial', __( 'List 2 heading', 'salu-dxbtz' ), 'text', __( 'Automotive spare parts', 'salu-dxbtz' ) ),
		'industrial_group2_items'   => array( 'industrial', __( 'List 2 items (one per line)', 'salu-dxbtz' ), 'textarea', "Engine and drivetrain components\nBrake and suspension parts\nFilters, belts and fluids\nElectrical, lighting and body accessories" ),

		// Electronics & Technology page.
		'electronics_eyebrow'     => array( 'electronics', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Electronics & Technology', 'salu-dxbtz' ) ),
		'electronics_lead'        => array( 'electronics', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'Components, modules and technology products for engineering, production and IT teams.', 'salu-dxbtz' ) ),
		'electronics_group1_heading' => array( 'electronics', __( 'List 1 heading', 'salu-dxbtz' ), 'text', __( 'Components', 'salu-dxbtz' ) ),
		'electronics_group1_items'   => array( 'electronics', __( 'List 1 items (one per line)', 'salu-dxbtz' ), 'textarea', "Electronic components and semiconductors\nConnectors, cables and wiring\nPower supplies and modules" ),
		'electronics_group2_heading' => array( 'electronics', __( 'List 2 heading', 'salu-dxbtz' ), 'text', __( 'Equipment & technology', 'salu-dxbtz' ) ),
		'electronics_group2_items'   => array( 'electronics', __( 'List 2 items (one per line)', 'salu-dxbtz' ), 'textarea', "Test and measurement equipment\nIT and office technology\nConsumer electronics for business use" ),

		// Wholesale & Business page.
		'wholesale_eyebrow'     => array( 'wholesale', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Wholesale & Business', 'salu-dxbtz' ) ),
		'wholesale_lead'        => array( 'wholesale', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'Bulk supply and recurring procurement for businesses that buy across several categories.', 'salu-dxbtz' ) ),
		'wholesale_group1_heading' => array( 'wholesale', __( 'List 1 heading', 'salu-dxbtz' ), 'text', __( 'Procurement services', 'salu-dxbtz' ) ),
		'wholesale_group1_items'   => array( 'wholesale', __( 'List 1 items (one per line)', 'salu-dxbtz' ), 'textarea', "Bulk and volume supply\nMulti-category procurement from one contact\nScheduled replenishment" ),
		'wholesale_group2_heading' => array( 'wholesale', __( 'List 2 heading', 'salu-dxbtz' ), 'text', __( 'For business buyers', 'salu-dxbtz' ) ),
		'wholesale_group2_items'   => array( 'wholesale', __( 'List 2 items (one per line)', 'salu-dxbtz' ), 'textarea', "Supplier sourcing and verification\nFramework and supply agreements\nCorporate account set-up" ),

		// Contact page.
		'contact_lead' => array( 'contact', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'Tell us what you need. Include part numbers or a photo where you can, and we will reply with a quotation.', 'salu-dxbtz' ) ),

		// Shared service-page call to action.
		'service_cta_title' => array( 'shared', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'Send us your requirement', 'salu-dxbtz' ) ),
		'service_cta_text'  => array( 'shared', __( 'Text', 'salu-dxbtz' ), 'textarea', __( 'Share your part list, quantities and a product photo. We will come back with a quotation.', 'salu-dxbtz' ) ),
	);

	return $fields;
}

/**
 * Returns an editable text value, or its default when nothing has been saved.
 *
 * @param string $key Field key from salu_content_fields().
 * @return string
 */
function salu_text( $key ) {
	$fields  = salu_content_fields();
	$default = isset( $fields[ $key ] ) ? $fields[ $key ][3] : '';
	return (string) get_theme_mod( 'salu_' . $key, $default );
}

/**
 * Returns an editable list (one item per line) as an array of non-empty strings.
 *
 * @param string $key Field key.
 * @return string[]
 */
function salu_lines( $key ) {
	$lines = preg_split( '/\r\n|\r|\n/', salu_text( $key ) );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/**
 * Builds the arguments for the service page section from editable settings.
 *
 * @param string $slug One of: industrial, electronics, wholesale.
 * @return array
 */
function salu_gallery_images( $slug ) {
	// Images chosen on SALU > Page Images take priority.
	$uploaded = array();
	foreach ( salu_gallery_saved_ids( $slug ) as $id ) {
		$src = wp_get_attachment_image_src( $id, 'large' );
		if ( ! $src ) {
			continue;
		}
		$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		if ( '' === $alt ) {
			$alt = get_the_title( $id );
		}
		$uploaded[] = array(
			'url'    => $src[0],
			'alt'    => $alt,
			'width'  => (int) $src[1],
			'height' => (int) $src[2],
		);
	}
	if ( ! empty( $uploaded ) ) {
		return $uploaded;
	}

	// Otherwise the built-in illustrated tiles from assets/img/gallery/.
	$dir   = get_template_directory() . '/assets/img/gallery/';
	$files = glob( $dir . $slug . '-*.svg' );
	if ( empty( $files ) ) {
		return array();
	}
	sort( $files );

	$images = array();
	foreach ( $files as $file ) {
		$images[] = array(
			'url'    => get_template_directory_uri() . '/assets/img/gallery/' . basename( $file ),
			'alt'    => ucfirst( str_replace( '-', ' ', preg_replace( '/-\d+\.svg$/', '', basename( $file ) ) ) ),
			'width'  => 800,
			'height' => 520,
		);
	}
	return $images;
}

function salu_service_args( $slug ) {
	return array(
		'eyebrow' => salu_text( $slug . '_eyebrow' ),
		'lead'    => salu_text( $slug . '_lead' ),
		'gallery' => salu_gallery_images( $slug ),
		'groups'  => array(
			array(
				'heading' => salu_text( $slug . '_group1_heading' ),
				'items'   => salu_lines( $slug . '_group1_items' ),
			),
			array(
				'heading' => salu_text( $slug . '_group2_heading' ),
				'items'   => salu_lines( $slug . '_group2_items' ),
			),
		),
	);
}

/**
 * Registers the "SALU Website Content" panel and its fields in the Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function salu_content_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'salu_content',
		array(
			'title'       => __( 'SALU Website Content', 'salu-dxbtz' ),
			'description' => __( 'Edit the wording on the home page, About, service and contact pages. Page titles and body text are edited under Pages.', 'salu-dxbtz' ),
			'priority'    => 25,
		)
	);

	foreach ( salu_content_sections() as $section_key => $section_title ) {
		$wp_customize->add_section(
			'salu_section_' . $section_key,
			array(
				'title' => $section_title,
				'panel' => 'salu_content',
			)
		);
	}

	foreach ( salu_content_fields() as $key => $field ) {
		list( $section, $label, $type, $default ) = $field;

		$wp_customize->add_setting(
			'salu_' . $key,
			array(
				'type'              => 'theme_mod',
				'default'           => $default,
				'sanitize_callback' => 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			'salu_' . $key,
			array(
				'label'   => $label,
				'section' => 'salu_section_' . $section,
				'type'    => $type,
			)
		);
	}
}
add_action( 'customize_register', 'salu_content_customize_register' );
