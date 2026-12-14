<?php
/**
 * Home page (used when a static front page is set in Settings > Reading).
 *
 * Text comes from Appearance > Customize > SALU Website Content.
 * Photos and their descriptions come from SALU > Page Images & Products.
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main">

	<?php
	salu_render_page_banner(
		'home_hero',
		array(
			'class'   => 'page-banner--home',
			'eyebrow' => salu_text( 'home_hero_eyebrow' ),
			'title'   => salu_text( 'home_hero_title' ),
			'lead'    => salu_text( 'home_hero_lead' ),
			'actions' => array(
				array(
					'label' => __( 'Explore Our Services', 'salu-dxbtz' ),
					'url'   => '#services',
					'style' => 'btn-primary',
				),
				array(
					'label' => __( 'Request a Quote', 'salu-dxbtz' ),
					'url'   => salu_page_url( 'contact' ),
					'style' => 'btn-ghost',
				),
			),
		)
	);
	?>

	<section class="section" id="services">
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
					<span class="card-more"><?php esc_html_e( 'Learn More', 'salu-dxbtz' ); ?> <?php echo salu_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
				<a class="card card-link" href="<?php echo esc_url( salu_page_url( 'electronics-technology' ) ); ?>">
					<?php salu_render_card_photo( 'home_cat_electronics' ); ?>
					<span class="card-icon"><?php echo salu_icon( 'chip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="card-title"><?php echo esc_html( salu_text( 'home_card2_title' ) ); ?></h3>
					<p><?php echo esc_html( salu_text( 'home_card2_text' ) ); ?></p>
					<span class="card-more"><?php esc_html_e( 'Learn More', 'salu-dxbtz' ); ?> <?php echo salu_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
				<a class="card card-link" href="<?php echo esc_url( salu_page_url( 'wholesale-business-procurement' ) ); ?>">
					<?php salu_render_card_photo( 'home_cat_wholesale' ); ?>
					<span class="card-icon"><?php echo salu_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3 class="card-title"><?php echo esc_html( salu_text( 'home_card3_title' ) ); ?></h3>
					<p><?php echo esc_html( salu_text( 'home_card3_text' ) ); ?></p>
					<span class="card-more"><?php esc_html_e( 'Learn More', 'salu-dxbtz' ); ?> <?php echo salu_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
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
