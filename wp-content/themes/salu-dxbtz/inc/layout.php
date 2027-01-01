<?php
/**
 * Shared page layout pieces: the photo banner with breadcrumb and buttons.
 *
 * The banner photo comes from SALU > Page Images & Products. When no photo is saved,
 * the banner uses the plain navy background, so the page still looks finished.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs a breadcrumb trail.
 *
 * @param array $crumbs Items: array( 'label' => string, 'url' => string ). The last item is the current page (no url).
 */
function salu_render_breadcrumb( array $crumbs ) {
	if ( empty( $crumbs ) ) {
		return;
	}
	?>
	<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'salu-dxbtz' ); ?>">
		<ol>
			<?php foreach ( $crumbs as $crumb ) : ?>
				<li>
					<?php if ( ! empty( $crumb['url'] ) ) : ?>
						<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['label'] ); ?></a>
					<?php else : ?>
						<span aria-current="page"><?php echo esc_html( $crumb['label'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

/**
 * Outputs the page banner.
 *
 * @param string $photo_key Photo placement key (for example 'about_banner'). May be empty.
 * @param array  $args      Keys: eyebrow, title, lead, crumbs, actions (array of array( 'label', 'url', 'style' )).
 *                          The title is also used as the heading level 1.
 */
function salu_render_page_banner( $photo_key, array $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'eyebrow' => '',
			'title'   => '',
			'lead'    => '',
			'crumbs'  => array(),
			'actions' => array(),
			'class'   => '',
			'photo'   => null, // Optional: a photo item already loaded (overrides $photo_key).
		)
	);

	if ( ! empty( $args['photo'] ) ) {
		$item = $args['photo'];
	} else {
		$items = '' !== $photo_key ? salu_photo_items( $photo_key ) : array();
		$item  = ! empty( $items ) ? $items[0] : null;
	}
	?>
	<section class="page-banner<?php echo '' !== $args['class'] ? ' ' . esc_attr( $args['class'] ) : ''; ?><?php echo $item ? ' has-photo' : ''; ?>">
		<?php if ( $item ) : ?>
			<div class="page-banner__media" data-parallax="0.2">
				<?php salu_photo_img( $item, '100vw', false ); ?>
			</div>
		<?php endif; ?>
		<div class="page-banner__shade" aria-hidden="true"></div>

		<div class="container page-banner__content">
			<?php salu_render_breadcrumb( $args['crumbs'] ); ?>
			<?php if ( '' !== $args['eyebrow'] ) : ?>
				<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( $args['title'] ); ?></h1>
			<?php if ( '' !== $args['lead'] ) : ?>
				<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $args['actions'] ) ) : ?>
				<div class="page-banner__actions">
					<?php foreach ( $args['actions'] as $action ) : ?>
						<a class="btn <?php echo esc_attr( $action['style'] ?? 'btn-primary' ); ?>" href="<?php echo esc_url( $action['url'] ); ?>"><?php echo esc_html( $action['label'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
