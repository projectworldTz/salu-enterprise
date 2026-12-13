<?php
/**
 * Dashboard screens for quotation requests: details panel and list columns.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns a status badge for a stored mail status string.
 *
 * @param string $status "sent", "failed: reason", or empty.
 * @return string HTML badge.
 */
function salu_mail_badge( $status ) {
	if ( '' === $status ) {
		return '<span class="salu-pill salu-pill--none">' . esc_html__( 'Not recorded', 'salu-dxbtz' ) . '</span>';
	}
	if ( 'sent' === $status ) {
		return '<span class="salu-pill salu-pill--ok">' . esc_html__( 'Sent', 'salu-dxbtz' ) . '</span>';
	}
	return '<span class="salu-pill salu-pill--fail" title="' . esc_attr( $status ) . '">' . esc_html__( 'Failed', 'salu-dxbtz' ) . '</span>';
}

/**
 * Adds the request details meta box.
 */
function salu_request_add_metabox() {
	add_meta_box(
		'salu_request_details',
		__( 'Request details', 'salu-dxbtz' ),
		'salu_request_render_metabox',
		SALU_REQUEST_POST_TYPE,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'salu_request_add_metabox' );

/**
 * Renders the request details meta box.
 *
 * @param WP_Post $post Request post.
 */
function salu_request_render_metabox( $post ) {
	$categories = salu_request_categories();
	$category   = (string) get_post_meta( $post->ID, '_salu_category', true );
	$email      = (string) get_post_meta( $post->ID, '_salu_email', true );
	$whatsapp   = preg_replace( '/\D+/', '', (string) get_post_meta( $post->ID, '_salu_whatsapp', true ) );

	$fields = array(
		__( 'Name', 'salu-dxbtz' )     => (string) get_post_meta( $post->ID, '_salu_name', true ),
		__( 'Company', 'salu-dxbtz' )  => (string) get_post_meta( $post->ID, '_salu_company', true ),
		__( 'Phone', 'salu-dxbtz' )    => (string) get_post_meta( $post->ID, '_salu_phone', true ),
		__( 'WhatsApp', 'salu-dxbtz' ) => (string) get_post_meta( $post->ID, '_salu_whatsapp', true ),
		__( 'Category', 'salu-dxbtz' ) => $categories[ $category ] ?? '',
		__( 'Quantity', 'salu-dxbtz' ) => (string) get_post_meta( $post->ID, '_salu_quantity', true ),
	);

	echo '<div class="salu-details">';

	echo '<div class="salu-details__actions">';
	if ( '' !== $email ) {
		echo '<a class="button button-primary" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html__( 'Reply by email', 'salu-dxbtz' ) . '</a>';
	}
	if ( '' !== $whatsapp ) {
		echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( 'https://wa.me/' . $whatsapp ) . '">' . esc_html__( 'Open WhatsApp', 'salu-dxbtz' ) . '</a>';
	}
	echo '</div>';

	echo '<dl class="salu-details__grid">';
	foreach ( $fields as $label => $value ) {
		echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( '' !== $value ? $value : '—' ) . '</dd></div>';
	}
	echo '</dl>';

	$details = (string) get_post_meta( $post->ID, '_salu_description', true );
	echo '<div class="salu-details__block"><h4>' . esc_html__( 'Product details', 'salu-dxbtz' ) . '</h4>';
	echo '<p class="salu-details__text">' . nl2br( esc_html( $details ) ) . '</p></div>';

	echo '<div class="salu-details__block"><h4>' . esc_html__( 'Email status', 'salu-dxbtz' ) . '</h4>';
	echo '<p><span class="salu-label">' . esc_html__( 'To team', 'salu-dxbtz' ) . '</span> ' . salu_mail_badge( (string) get_post_meta( $post->ID, '_salu_mail_admin', true ) ) . '</p>';
	echo '<p><span class="salu-label">' . esc_html__( 'To requester', 'salu-dxbtz' ) . '</span> ' . salu_mail_badge( (string) get_post_meta( $post->ID, '_salu_mail_requester', true ) ) . '</p></div>';

	$image_id = (int) get_post_meta( $post->ID, '_salu_image_id', true );
	if ( $image_id ) {
		echo '<div class="salu-details__block"><h4>' . esc_html__( 'Product image', 'salu-dxbtz' ) . '</h4>';
		echo '<a class="salu-details__image" href="' . esc_url( wp_get_attachment_url( $image_id ) ) . '" target="_blank" rel="noopener">';
		echo wp_get_attachment_image( $image_id, 'medium' );
		echo '</a></div>';
	}

	echo '</div>';
}

/**
 * Replaces the list-table columns for requests.
 *
 * @param array $columns Default columns.
 * @return array
 */
function salu_request_columns( $columns ) {
	return array(
		'cb'            => $columns['cb'] ?? '',
		'title'         => __( 'Request', 'salu-dxbtz' ),
		'salu_contact'  => __( 'Contact', 'salu-dxbtz' ),
		'salu_category' => __( 'Category', 'salu-dxbtz' ),
		'salu_image'    => __( 'Image', 'salu-dxbtz' ),
		'salu_mail'     => __( 'Email', 'salu-dxbtz' ),
		'date'          => $columns['date'] ?? __( 'Date', 'salu-dxbtz' ),
	);
}
add_filter( 'manage_' . SALU_REQUEST_POST_TYPE . '_posts_columns', 'salu_request_columns' );

/**
 * Outputs the content for each custom list column.
 *
 * @param string $column  Column key.
 * @param int    $post_id Request post ID.
 */
function salu_request_column_content( $column, $post_id ) {
	$categories = salu_request_categories();

	switch ( $column ) {
		case 'salu_contact':
			$email = (string) get_post_meta( $post_id, '_salu_email', true );
			$name  = (string) get_post_meta( $post_id, '_salu_name', true );
			echo '<strong class="salu-name">' . esc_html( $name ) . '</strong>';
			echo '<br /><a class="salu-subtle" href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
			break;

		case 'salu_category':
			$category = (string) get_post_meta( $post_id, '_salu_category', true );
			echo '<span class="salu-tag">' . esc_html( $categories[ $category ] ?? '' ) . '</span>';
			break;

		case 'salu_image':
			$image_id = (int) get_post_meta( $post_id, '_salu_image_id', true );
			echo $image_id ? wp_get_attachment_image( $image_id, array( 56, 56 ), false, array( 'class' => 'salu-thumb' ) ) : '<span class="salu-subtle">—</span>';
			break;

		case 'salu_mail':
			$admin     = (string) get_post_meta( $post_id, '_salu_mail_admin', true );
			$requester = (string) get_post_meta( $post_id, '_salu_mail_requester', true );
			echo '<div class="salu-mail-col"><span class="salu-label">' . esc_html__( 'Team', 'salu-dxbtz' ) . '</span> ' . salu_mail_badge( $admin ) . '</div>';
			echo '<div class="salu-mail-col"><span class="salu-label">' . esc_html__( 'Requester', 'salu-dxbtz' ) . '</span> ' . salu_mail_badge( $requester ) . '</div>';
			break;
	}
}
add_action( 'manage_' . SALU_REQUEST_POST_TYPE . '_posts_custom_column', 'salu_request_column_content', 10, 2 );
