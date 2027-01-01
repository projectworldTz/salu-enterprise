<?php
/**
 * Template for the About SALU DXBTZ page (slug: about).
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();

		salu_render_page_banner(
			'about_banner',
			array(
				'eyebrow' => salu_text( 'about_eyebrow' ),
				'title'   => salu_page_label(),
				'lead'    => salu_text( 'about_lead' ),
				'crumbs'  => array(
					array( 'label' => __( 'Home', 'salu-dxbtz' ), 'url' => home_url( '/' ) ),
					array( 'label' => salu_page_label() ),
				),
			)
		);

		$salu_about_main = salu_photo_items( 'about_main' );
		?>

		<section class="section">
			<div class="container">
				<?php if ( ! empty( $salu_about_main ) ) : ?>
					<div class="split">
						<figure class="photo split-media">
							<?php salu_photo_img( $salu_about_main[0] ); ?>
						</figure>
						<div class="split-text prose">
							<?php the_content(); ?>
						</div>
					</div>
				<?php else : ?>
					<div class="narrow prose">
						<?php the_content(); ?>
					</div>
				<?php endif; ?>
			</div>
		</section>

		<?php
		$salu_about_cards = salu_photo_items( 'about_gallery' );
		if ( ! empty( $salu_about_cards ) ) :
			?>
			<section class="section">
				<div class="container">
					<div class="photo-grid">
						<?php foreach ( $salu_about_cards as $salu_card ) : ?>
							<?php salu_render_photo_card( $salu_card ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="section section-alt">
			<div class="container">
				<header class="section-head">
					<h2><?php echo esc_html( salu_text( 'about_values_title' ) ); ?></h2>
				</header>
				<div class="values-grid">
					<?php
					$salu_value_icons = array( 'shield', 'globe', 'bolt', 'check' );
					for ( $i = 1; $i <= 4; $i++ ) :
						?>
						<article class="card value-card">
							<span class="card-icon"><?php echo salu_icon( $salu_value_icons[ $i - 1 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
							<h3 class="card-title"><?php echo esc_html( salu_text( 'about_value' . $i . '_title' ) ); ?></h3>
							<p><?php echo esc_html( salu_text( 'about_value' . $i . '_text' ) ); ?></p>
						</article>
					<?php endfor; ?>
				</div>
			</div>
		</section>

		<section class="cta-band">
			<div class="container cta-inner">
				<div>
					<h2><?php echo esc_html( salu_text( 'about_cta_title' ) ); ?></h2>
					<p><?php echo esc_html( salu_text( 'about_cta_text' ) ); ?></p>
				</div>
				<a class="btn btn-primary" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
			</div>
		</section>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
