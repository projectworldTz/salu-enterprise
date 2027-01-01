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
	$salu_partners = salu_photo_items( 'home_partners' );
	if ( ! empty( $salu_partners ) ) :
		?>
		<section class="section section-tight partners" aria-labelledby="partners-title">
			<div class="container">
				<p class="partners-title" id="partners-title"><?php esc_html_e( 'Partners and brands', 'salu-dxbtz' ); ?></p>
				<ul class="partner-logos">
					<?php foreach ( $salu_partners as $salu_partner ) : ?>
						<li class="partner-logo">
							<img src="<?php echo esc_url( $salu_partner['url'] ); ?>" alt="<?php echo esc_attr( $salu_partner['alt'] ); ?>" width="<?php echo esc_attr( (string) $salu_partner['width'] ); ?>" height="<?php echo esc_attr( (string) $salu_partner['height'] ); ?>" loading="lazy" decoding="async" />
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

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

	<?php
	$salu_stats = salu_home_stats();
	if ( ! empty( $salu_stats ) ) :
		?>
		<section class="section section-tight stats-band" aria-label="<?php esc_attr_e( 'Company figures', 'salu-dxbtz' ); ?>">
			<div class="container stats">
				<?php foreach ( $salu_stats as $salu_stat ) : ?>
					<div class="stat">
						<p class="stat-value"<?php echo ctype_digit( $salu_stat['value'] ) ? ' data-count-to="' . esc_attr( $salu_stat['value'] ) . '"' : ''; ?>><?php echo esc_html( $salu_stat['value'] ); ?></p>
						<p class="stat-label"><?php echo esc_html( $salu_stat['label'] ); ?></p>
					</div>
				<?php endforeach; ?>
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

	<?php
	$salu_why = salu_home_why_items();
	if ( ! empty( $salu_why ) ) :
		?>
		<section class="section" aria-labelledby="why-title">
			<div class="container">
				<header class="section-head">
					<p class="eyebrow"><?php echo esc_html( salu_text( 'why_eyebrow' ) ); ?></p>
					<h2 id="why-title"><?php echo esc_html( salu_text( 'why_title' ) ); ?></h2>
				</header>
				<div class="why-grid">
					<?php foreach ( $salu_why as $salu_item ) : ?>
						<article class="why-item">
							<span class="why-icon" aria-hidden="true"><?php echo salu_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
							<h3><?php echo esc_html( $salu_item['title'] ); ?></h3>
							<?php if ( '' !== $salu_item['text'] ) : ?>
								<p><?php echo esc_html( $salu_item['text'] ); ?></p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$salu_quotes = salu_home_testimonials();
	if ( ! empty( $salu_quotes ) ) :
		?>
		<section class="section section-alt" aria-labelledby="testimonials-title">
			<div class="container">
				<header class="section-head">
					<h2 id="testimonials-title"><?php echo esc_html( salu_text( 'testimonials_title' ) ); ?></h2>
				</header>
				<div class="testimonial-grid">
					<?php foreach ( $salu_quotes as $salu_quote ) : ?>
						<figure class="testimonial">
							<blockquote><p><?php echo esc_html( $salu_quote['quote'] ); ?></p></blockquote>
							<?php if ( '' !== $salu_quote['name'] || '' !== $salu_quote['company'] ) : ?>
								<figcaption>
									<strong><?php echo esc_html( $salu_quote['name'] ); ?></strong>
									<?php if ( '' !== $salu_quote['company'] ) : ?>
										<span><?php echo esc_html( $salu_quote['company'] ); ?></span>
									<?php endif; ?>
								</figcaption>
							<?php endif; ?>
						</figure>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$salu_views = salu_feedback_public( 1, 3 );
	// Always shown, so visitors can find the form even before any view is approved.
	?>
		<section class="section section-alt" aria-labelledby="views-home-title">
			<div class="container">
				<header class="section-head">
					<p class="eyebrow"><?php esc_html_e( 'Customer Reviews', 'salu-dxbtz' ); ?></p>
					<h2 id="views-home-title"><?php echo esc_html( salu_text( 'views_home_title' ) ); ?></h2>
				</header>
				<?php if ( ! empty( $salu_views['rows'] ) ) : ?>
					<div class="views-grid views-grid--wide">
						<?php foreach ( $salu_views['rows'] as $salu_view ) : ?>
							<?php salu_render_view_card( $salu_view ); ?>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="views-empty"><?php esc_html_e( 'No reviews have been published yet. Be the first to share your experience.', 'salu-dxbtz' ); ?></p>
				<?php endif; ?>
				<p class="views-more">
					<a class="btn btn-primary" href="<?php echo esc_url( salu_feedback_page_url() ); ?>"><?php esc_html_e( 'Share your review', 'salu-dxbtz' ); ?></a>
					<?php if ( ! empty( $salu_views['rows'] ) ) : ?>
						<a class="btn btn-ghost" href="<?php echo esc_url( salu_feedback_page_url() ); ?>"><?php esc_html_e( 'Read more reviews', 'salu-dxbtz' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</section>

	<?php
	$salu_faq = salu_home_faq_items();
	if ( ! empty( $salu_faq ) ) :
		?>
		<section class="section" aria-labelledby="faq-title">
			<div class="container faq">
				<header class="section-head">
					<h2 id="faq-title"><?php echo esc_html( salu_text( 'faq_title' ) ); ?></h2>
				</header>
				<div class="faq-list">
					<?php foreach ( $salu_faq as $salu_entry ) : ?>
						<details class="faq-item">
							<summary>
								<span><?php echo esc_html( $salu_entry['q'] ); ?></span>
								<span class="faq-icon" aria-hidden="true"></span>
							</summary>
							<div class="faq-answer"><p><?php echo esc_html( $salu_entry['a'] ); ?></p></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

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
