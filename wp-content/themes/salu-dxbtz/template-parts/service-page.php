<?php
/**
 * Service landing section. Used by the service page templates.
 *
 * Expects the current post (inside the loop). Optional $args:
 *  - eyebrow (string)
 *  - lead    (string)
 *  - groups  (array of array( 'heading' => string, 'items' => string[] ))
 *  - photos  (array from salu_photo_items(); the first is the featured photo)
 *
 * @package SALU_DXBTZ
 */

$args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'eyebrow' => '',
		'lead'    => '',
		'groups'  => array(),
		'photos'  => array(),
	)
);

$salu_group_icons = array( 'gear', 'bolt', 'cart', 'chip', 'shield', 'truck' );
?>

<section class="page-hero">
	<div class="container">
		<?php if ( '' !== $args['eyebrow'] ) : ?>
			<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<?php endif; ?>
		<h1><?php the_title(); ?></h1>
		<?php if ( '' !== $args['lead'] ) : ?>
			<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php if ( ! empty( $args['groups'] ) ) : ?>
	<section class="section">
		<div class="container">
			<div class="cards-grid cards-grid--<?php echo esc_attr( (string) min( 3, count( $args['groups'] ) ) ); ?>">
				<?php foreach ( $args['groups'] as $index => $group ) : ?>
					<article class="card">
						<?php $salu_icon_name = isset( $group['icon'] ) ? $group['icon'] : $salu_group_icons[ $index % count( $salu_group_icons ) ]; ?>
						<span class="card-icon"><?php echo salu_icon( $salu_icon_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
						<h2 class="card-title"><?php echo esc_html( $group['heading'] ); ?></h2>
						<ul class="check-list">
							<?php foreach ( $group['items'] as $item ) : ?>
								<li><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ul>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
$salu_photos = $args['photos'];
if ( ! empty( $salu_photos ) ) :
	$salu_featured = array_shift( $salu_photos );
	?>
	<section class="section section-alt">
		<div class="container">
			<?php salu_render_product_split( $salu_featured ); ?>
		</div>
	</section>

	<?php if ( ! empty( $salu_photos ) ) : ?>
		<section class="section">
			<div class="container">
				<div class="photo-grid">
					<?php foreach ( $salu_photos as $salu_photo ) : ?>
						<?php salu_render_product_card( $salu_photo ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
	<section class="section section-alt">
		<div class="container narrow prose">
			<?php the_content(); ?>
		</div>
	</section>
<?php endif; ?>

<section class="cta-band">
	<div class="container cta-inner">
		<div>
			<h2><?php echo esc_html( salu_text( 'service_cta_title' ) ); ?></h2>
			<p><?php echo esc_html( salu_text( 'service_cta_text' ) ); ?></p>
		</div>
		<a class="btn btn-primary" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
	</div>
</section>
