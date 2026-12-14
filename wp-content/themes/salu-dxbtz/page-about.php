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
		?>
		<section class="page-hero">
			<div class="container">
				<p class="eyebrow"><?php echo esc_html( salu_text( 'about_eyebrow' ) ); ?></p>
				<h1><?php the_title(); ?></h1>
				<p class="lead"><?php echo esc_html( salu_text( 'about_lead' ) ); ?></p>
			</div>
		</section>

		<section class="section">
			<div class="container narrow prose">
				<?php the_content(); ?>
			</div>
		</section>

		<?php
		$salu_about_main = salu_photo_items( 'about_main' );
		if ( ! empty( $salu_about_main ) ) :
			?>
			<section class="section">
				<div class="container">
					<?php salu_render_photo_split( $salu_about_main[0] ); ?>
				</div>
			</section>
		<?php endif; ?>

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
					<h2><?php echo esc_html( salu_text( 'about_pillars_title' ) ); ?></h2>
				</header>
				<div class="cards-grid">
					<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
						<article class="card">
							<h3 class="card-title"><?php echo esc_html( salu_text( 'about_pillar' . $i . '_title' ) ); ?></h3>
							<p><?php echo esc_html( salu_text( 'about_pillar' . $i . '_text' ) ); ?></p>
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
