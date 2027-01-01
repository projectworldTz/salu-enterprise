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
		'home_stats'        => __( 'Home: statistics (shown only when figures are entered)', 'salu-dxbtz' ),
		'home_why'          => __( 'Home: why choose SALU DXBTZ', 'salu-dxbtz' ),
		'home_faq'          => __( 'Home: frequently asked questions (an answer left empty is hidden)', 'salu-dxbtz' ),
		'home_testimonials' => __( 'Home: customer testimonials (shown only when entered)', 'salu-dxbtz' ),
		'footer'            => __( 'Footer: social media links (a link left empty is hidden)', 'salu-dxbtz' ),
		'home_cta'      => __( 'Home: call to action', 'salu-dxbtz' ),
		'about'         => __( 'About page', 'salu-dxbtz' ),
		'industrial'    => __( 'Industrial & Automotive page', 'salu-dxbtz' ),
		'electronics'   => __( 'Electronics & Technology page', 'salu-dxbtz' ),
		'wholesale'     => __( 'Wholesale & Business page', 'salu-dxbtz' ),
		'contact'       => __( 'Contact page', 'salu-dxbtz' ),
		'customer_views' => __( 'Customer Reviews page and home page section', 'salu-dxbtz' ),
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
		'views_eyebrow'  => array( 'customer_views', __( 'Page label (small text above the heading)', 'salu-dxbtz' ), 'text', __( 'Customer Reviews', 'salu-dxbtz' ) ),
		'views_lead'     => array( 'customer_views', __( 'Page introduction', 'salu-dxbtz' ), 'textarea', __( 'Tell us what you think of our products, service and delivery. Your review helps other buyers, and it helps us improve.', 'salu-dxbtz' ) ),
		'views_home_title' => array( 'customer_views', __( 'Home page: heading above approved reviews', 'salu-dxbtz' ), 'text', __( 'What our customers say', 'salu-dxbtz' ) ),

		// About page.
		'about_eyebrow'      => array( 'about', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Company profile', 'salu-dxbtz' ) ),
		'about_lead'         => array( 'about', __( 'Introduction', 'salu-dxbtz' ), 'textarea', __( 'SALU DXBTZ is a sourcing and procurement partner for industrial, automotive, electronics and wholesale buyers.', 'salu-dxbtz' ) ),
		'about_values_title' => array( 'about', __( 'Core values heading', 'salu-dxbtz' ), 'text', __( 'Core values', 'salu-dxbtz' ) ),
		'about_value1_title' => array( 'about', __( 'Value 1 title', 'salu-dxbtz' ), 'text', __( 'Integrity', 'salu-dxbtz' ) ),
		'about_value1_text' => array( 'about', __( 'Value 1 text', 'salu-dxbtz' ), 'textarea', __( 'We do what is right, every time.', 'salu-dxbtz' ) ),
		'about_value2_title' => array( 'about', __( 'Value 2 title', 'salu-dxbtz' ), 'text', __( 'Partnership', 'salu-dxbtz' ) ),
		'about_value2_text' => array( 'about', __( 'Value 2 text', 'salu-dxbtz' ), 'textarea', __( 'We grow together with our customers and suppliers.', 'salu-dxbtz' ) ),
		'about_value3_title' => array( 'about', __( 'Value 3 title', 'salu-dxbtz' ), 'text', __( 'Innovation', 'salu-dxbtz' ) ),
		'about_value3_text' => array( 'about', __( 'Value 3 text', 'salu-dxbtz' ), 'textarea', __( 'We look for better sources and faster ways to deliver.', 'salu-dxbtz' ) ),
		'about_value4_title' => array( 'about', __( 'Value 4 title', 'salu-dxbtz' ), 'text', __( 'Excellence', 'salu-dxbtz' ) ),
		'about_value4_text' => array( 'about', __( 'Value 4 text', 'salu-dxbtz' ), 'textarea', __( 'We check every quotation and deliver to the agreed standard.', 'salu-dxbtz' ) ),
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

		// Home: statistics, why choose us, FAQ, testimonials, footer social links.
		'stat1_value' => array( 'home_stats', __( 'Figure 1 (leave empty to hide)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'stat1_label' => array( 'home_stats', __( 'Label 1', 'salu-dxbtz' ), 'text', __( 'Products supplied', 'salu-dxbtz' ) ),
		'stat2_value' => array( 'home_stats', __( 'Figure 2 (leave empty to hide)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'stat2_label' => array( 'home_stats', __( 'Label 2', 'salu-dxbtz' ), 'text', __( 'Business partners', 'salu-dxbtz' ) ),
		'stat3_value' => array( 'home_stats', __( 'Figure 3 (leave empty to hide)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'stat3_label' => array( 'home_stats', __( 'Label 3', 'salu-dxbtz' ), 'text', __( 'Years of experience', 'salu-dxbtz' ) ),
		'stat4_value' => array( 'home_stats', __( 'Figure 4 (leave empty to hide)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'stat4_label' => array( 'home_stats', __( 'Label 4', 'salu-dxbtz' ), 'text', __( 'Procurement projects', 'salu-dxbtz' ) ),
		'why_eyebrow' => array( 'home_why', __( 'Eyebrow label', 'salu-dxbtz' ), 'text', __( 'Why SALU DXBTZ', 'salu-dxbtz' ) ),
		'why_title' => array( 'home_why', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'Sourcing you can rely on', 'salu-dxbtz' ) ),
		'why1_title' => array( 'home_why', __( 'Item 1 title', 'salu-dxbtz' ), 'text', __( 'Industrial & automotive sourcing', 'salu-dxbtz' ) ),
		'why1_text' => array( 'home_why', __( 'Item 1 text', 'salu-dxbtz' ), 'textarea', __( 'Spare parts for machinery, production lines and vehicles, sourced against your part numbers.', 'salu-dxbtz' ) ),
		'why2_title' => array( 'home_why', __( 'Item 2 title', 'salu-dxbtz' ), 'text', __( 'Electronics & technology procurement', 'salu-dxbtz' ) ),
		'why2_text' => array( 'home_why', __( 'Item 2 text', 'salu-dxbtz' ), 'textarea', __( 'Components, modules and test equipment for technical buyers and maintenance teams.', 'salu-dxbtz' ) ),
		'why3_title' => array( 'home_why', __( 'Item 3 title', 'salu-dxbtz' ), 'text', __( 'Wholesale & business procurement', 'salu-dxbtz' ) ),
		'why3_text' => array( 'home_why', __( 'Item 3 text', 'salu-dxbtz' ), 'textarea', __( 'Bulk and recurring supply for businesses that need dependable replenishment.', 'salu-dxbtz' ) ),
		'why4_title' => array( 'home_why', __( 'Item 4 title', 'salu-dxbtz' ), 'text', __( 'Customer-focused service', 'salu-dxbtz' ) ),
		'why4_text' => array( 'home_why', __( 'Item 4 text', 'salu-dxbtz' ), 'textarea', __( 'One point of contact from your first request to the final quotation.', 'salu-dxbtz' ) ),
		'why5_title' => array( 'home_why', __( 'Item 5 title', 'salu-dxbtz' ), 'text', __( 'Professional business support', 'salu-dxbtz' ) ),
		'why5_text' => array( 'home_why', __( 'Item 5 text', 'salu-dxbtz' ), 'textarea', __( 'Clear quotations, documented steps and careful handling of every requirement.', 'salu-dxbtz' ) ),
		'why6_title' => array( 'home_why', __( 'Item 6 title', 'salu-dxbtz' ), 'text', __( 'Flexible sourcing requirements', 'salu-dxbtz' ) ),
		'why6_text' => array( 'home_why', __( 'Item 6 text', 'salu-dxbtz' ), 'textarea', __( 'Send a part number, a photo or a full list. We work with the detail you have.', 'salu-dxbtz' ) ),
		'faq_title' => array( 'home_faq', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'Frequently asked questions', 'salu-dxbtz' ) ),
		'faq1_q' => array( 'home_faq', __( 'Question 1', 'salu-dxbtz' ), 'text', __( 'How can I request a quotation?', 'salu-dxbtz' ) ),
		'faq1_a' => array( 'home_faq', __( 'Answer 1 (leave empty to hide this item)', 'salu-dxbtz' ), 'textarea', __( 'Use the Request a Quotation form on this website, or message us on WhatsApp. Include the product name or part number, the quantity and a photo if you have one.', 'salu-dxbtz' ) ),
		'faq2_q' => array( 'home_faq', __( 'Question 2', 'salu-dxbtz' ), 'text', __( 'Can I request products that are not listed on the website?', 'salu-dxbtz' ) ),
		'faq2_a' => array( 'home_faq', __( 'Answer 2 (leave empty to hide this item)', 'salu-dxbtz' ), 'textarea', __( 'Yes. The website shows our main categories, and we source products beyond that list. Describe what you need in the request form.', 'salu-dxbtz' ) ),
		'faq3_q' => array( 'home_faq', __( 'Question 3', 'salu-dxbtz' ), 'text', __( 'Can I upload product images with my request?', 'salu-dxbtz' ) ),
		'faq3_a' => array( 'home_faq', __( 'Answer 3 (leave empty to hide this item)', 'salu-dxbtz' ), 'textarea', __( 'Yes. You can attach a JPG, PNG or WebP image of up to 5 MB with your request.', 'salu-dxbtz' ) ),
		'faq4_q' => array( 'home_faq', __( 'Question 4', 'salu-dxbtz' ), 'text', __( 'How long does it take to receive a quotation?', 'salu-dxbtz' ) ),
		'faq4_a' => array( 'home_faq', __( 'Answer 4 (leave empty to hide this item)', 'salu-dxbtz' ), 'textarea', __( '', 'salu-dxbtz' ) ),
		'faq5_q' => array( 'home_faq', __( 'Question 5', 'salu-dxbtz' ), 'text', __( 'Does SALU DXBTZ handle bulk procurement?', 'salu-dxbtz' ) ),
		'faq5_a' => array( 'home_faq', __( 'Answer 5 (leave empty to hide this item)', 'salu-dxbtz' ), 'textarea', __( 'Yes. Bulk and recurring supply is part of our wholesale and business procurement service. Quantities and terms are agreed for each request.', 'salu-dxbtz' ) ),
		'faq6_q' => array( 'home_faq', __( 'Question 6', 'salu-dxbtz' ), 'text', __( 'How can I contact the company?', 'salu-dxbtz' ) ),
		'faq6_a' => array( 'home_faq', __( 'Answer 6 (leave empty to hide this item)', 'salu-dxbtz' ), 'textarea', __( 'Call, email or WhatsApp us using the contact details on this website, or send a request through the quotation form.', 'salu-dxbtz' ) ),
		'testimonials_title' => array( 'home_testimonials', __( 'Heading', 'salu-dxbtz' ), 'text', __( 'What customers say', 'salu-dxbtz' ) ),
		't1_quote' => array( 'home_testimonials', __( 'Testimonial 1 quote (leave empty to hide)', 'salu-dxbtz' ), 'textarea', __( '', 'salu-dxbtz' ) ),
		't1_name' => array( 'home_testimonials', __( 'Testimonial 1 name (only with permission)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		't1_company' => array( 'home_testimonials', __( 'Testimonial 1 company (optional)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		't2_quote' => array( 'home_testimonials', __( 'Testimonial 2 quote (leave empty to hide)', 'salu-dxbtz' ), 'textarea', __( '', 'salu-dxbtz' ) ),
		't2_name' => array( 'home_testimonials', __( 'Testimonial 2 name (only with permission)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		't2_company' => array( 'home_testimonials', __( 'Testimonial 2 company (optional)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		't3_quote' => array( 'home_testimonials', __( 'Testimonial 3 quote (leave empty to hide)', 'salu-dxbtz' ), 'textarea', __( '', 'salu-dxbtz' ) ),
		't3_name' => array( 'home_testimonials', __( 'Testimonial 3 name (only with permission)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		't3_company' => array( 'home_testimonials', __( 'Testimonial 3 company (optional)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'social_facebook' => array( 'footer', __( 'Facebook link (full address)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'social_linkedin' => array( 'footer', __( 'Linkedin link (full address)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'social_instagram' => array( 'footer', __( 'Instagram link (full address)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),
		'social_x' => array( 'footer', __( 'X link (full address)', 'salu-dxbtz' ), 'text', __( '', 'salu-dxbtz' ) ),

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
	$lang    = function_exists( 'salu_current_lang' ) ? salu_current_lang() : 'en';

	if ( 'en' !== $lang ) {
		// 1. Text the admin saved for this language.
		$translated = trim( (string) get_theme_mod( 'salu_' . $key . '__' . $lang, '' ) );
		if ( '' !== $translated ) {
			return $translated;
		}
		// 2. English text the admin edited (no translation saved yet).
		$edited_en = get_theme_mod( 'salu_' . $key, null );
		if ( null !== $edited_en ) {
			return (string) $edited_en;
		}
		// 3. Translated default from the interface translation file.
		return (string) $default;
	}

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
 * Builds the arguments for a service page from editable settings and its photos.
 *
 * @param string $slug One of: industrial, electronics, wholesale.
 * @return array
 */
function salu_service_args( $slug ) {
	return array(
		'eyebrow' => salu_text( $slug . '_eyebrow' ),
		'lead'    => salu_text( $slug . '_lead' ),
		'photos'  => salu_product_list( $slug ),
		'banner'  => salu_photo_items( $slug . '_banner' ),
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
