<?php
/**
 * Home page (used when a static front page is set in Settings > Reading).
 *
 * Text comes from Appearance > Customize > SALU Website Content.
 * Photos and their descriptions come from SALU > Page Images.
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main">

	<section class="hero">
		<div class="container hero-grid">
			<div class="hero-copy">
				<p class="eyebrow"><?php echo esc_html( salu_text( 'home_hero_eyebrow' ) ); ?></p>
				<h1><?php echo esc_html( salu_text( 'home_hero_title' ) ); ?></h1>
				<p class="lead"><?php echo esc_html( salu_text( 'home_hero_lead' ) ); ?></p>
				<div class="hero-actions">
					<a class="btn btn-primary" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
					<a class="btn btn-ghost" href="<?php echo esc_url( salu_page_url( 'about' ) ); ?>"><?php esc_html_e( 'About SALU DXBTZ', 'salu-dxbtz' ); ?></a>
				</div>
			</div>
			<nav class="hero-panel" aria-label="<?php esc_attr_e( 'Our services', 'salu-dxbtz' ); ?>">
				<a class="hero-card" href="<?php echo esc_url( salu_page_url( 'industrial-automotive-spare-parts' ) ); ?>">
					<span class="hero-card-icon"><?php echo salu_icon( 'gear' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG from salu_icon(). ?></span>
					<span class="hero-card-title"><?php esc_html_e( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ); ?></span>
					<span class="hero-card-arrow"><?php echo salu_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
				<a class="hero-card" href="<?php echo esc_url( salu_page_url( 'electronics-technology' ) ); ?>">
					<span class="hero-card-icon"><?php echo salu_icon( 'chip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="hero-card-title"><?php esc_html_e( 'Electronics & Technology', 'salu-dxbtz' ); ?></span>
					<span class="hero-card-arrow"><?php echo salu_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
				<a class="hero-card" href="<?php echo esc_url( salu_page_url( 'wholesale-business-procurement' ) ); ?>">
					<span class="hero-card-icon"><?php echo salu_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="hero-card-title"><?php esc_html_e( 'Wholesale & Business Procurement', 'salu-dxbtz' ); ?></span>
					<span class="hero-card-arrow"><?php echo salu_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
			</nav>
		</div>
	</section>

	<?php salu_render_photo_banner( 'home_hero' ); ?>

	<section class="section">
		<div class="container">
			<header class="section-head">
				<p class="eyebrow"><?php echo esc_html( salu_text( 'home_services_eyebrow' ) ); ?></p>
				<h2><?php echo esc_html( salu_text( 'home_services_title' ) ); ?></h2>
				<p><?php echo esc_html( salu_text( 'home_services_intro' ) ); ?></p>
			</header>
			<div class="cards-grid">
				<a class="card card-link" href="<?php echo esc_url( salu_page_url( 'industrial-automotive-spare-parts' ) ); ?>">
					<?php salu_render_card_photo( 'home_cat_industrial' ); ?>
					<span class="card-icon"><?php echo salu_icon( 'gear' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="card-title"><?php echo esc_html( salu_text( 'home_card1_title' ) ); ?></h3>
					<p><?php echo esc_html( salu_text( 'home_card1_text' ) ); ?></p>
				</a>
				<a class="card card-link" href="<?php echo esc_url( salu_page_url( 'electronics-technology' ) ); ?>">
					<?php salu_render_card_photo( 'home_cat_electronics' ); ?>
					<span class="card-icon"><?php echo salu_icon( 'chip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="card-title"><?php echo esc_html( salu_text( 'home_card2_title' ) ); ?></h3>
					<p><?php echo esc_html( salu_text( 'home_card2_text' ) ); ?></p>
				</a>
				<a class="card card-link" href="<?php echo esc_url( salu_page_url( 'wholesale-business-procurement' ) ); ?>">
					<?php salu_render_card_photo( 'home_cat_wholesale' ); ?>
					<span class="card-icon"><?php echo salu_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="card-title"><?php echo esc_html( salu_text( 'home_card3_title' ) ); ?></h3>
					<p><?php echo esc_html( salu_text( 'home_card3_text' ) ); ?></p>
				</a>
			</div>
		</div>
	</section>

	<?php
	$salu_intro = salu_photo_items( 'home_intro' );
	if ( ! empty( $salu_intro ) ) :
		?>
		<section class="section">
			<div class="container">
				<?php salu_render_photo_split( $salu_intro[0], true ); ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="section section-alt">
		<div class="container">
			<header class="section-head">
				<p class="eyebrow"><?php echo esc_html( salu_text( 'home_process_eyebrow' ) ); ?></p>
				<h2><?php echo esc_html( salu_text( 'home_process_title' ) ); ?></h2>
				<p><?php echo esc_html( salu_text( 'home_process_intro' ) ); ?></p>
			</header>
			<ol class="steps">
				<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
					<li>
						<span class="step-num"><?php echo esc_html( (string) $i ); ?></span>
						<h3><?php echo esc_html( salu_text( 'home_step' . $i . '_title' ) ); ?></h3>
						<p><?php echo esc_html( salu_text( 'home_step' . $i . '_text' ) ); ?></p>
					</li>
				<?php endfor; ?>
			</ol>
		</div>
	</section>

	<section class="cta-band">
		<div class="container cta-inner">
			<div>
				<h2><?php echo esc_html( salu_text( 'home_cta_title' ) ); ?></h2>
				<p><?php echo esc_html( salu_text( 'home_cta_text' ) ); ?></p>
			</div>
			<a class="btn btn-primary" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
		</div>
	</section>

</main>

<?php
get_footer();
