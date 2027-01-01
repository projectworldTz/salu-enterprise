<?php
/**
 * Template for the Contact / Request a Quotation page (slug: contact).
 *
 * @package SALU_DXBTZ
 */

get_header();

$salu_phone   = salu_option( 'salu_phone', '' );
$salu_email   = salu_option( 'salu_email', '' );
$salu_address = salu_option( 'salu_address', '' );
$salu_wa      = salu_whatsapp_url( __( 'Hello SALU DXBTZ, I would like to request a quotation.', 'salu-dxbtz' ) );
?>

<main id="content" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();

		salu_render_page_banner(
			'contact_side',
			array(
				'eyebrow' => __( 'Request a quotation', 'salu-dxbtz' ),
				'title'   => salu_page_label(),
				'lead'    => salu_text( 'contact_lead' ),
				'crumbs'  => array(
					array( 'label' => __( 'Home', 'salu-dxbtz' ), 'url' => home_url( '/' ) ),
					array( 'label' => salu_page_label() ),
				),
			)
		);
		?>

		<section class="section">
			<div class="container contact-grid">
				<aside class="contact-aside">
					<div class="card">
						<h2 class="card-title"><?php esc_html_e( 'Our contact information', 'salu-dxbtz' ); ?></h2>
						<?php if ( '' !== $salu_phone || '' !== $salu_email || '' !== $salu_address ) : ?>
							<ul class="contact-list">
								<?php if ( '' !== $salu_address ) : ?>
									<li><strong><?php esc_html_e( 'Business address', 'salu-dxbtz' ); ?></strong><span><?php echo nl2br( esc_html( $salu_address ) ); ?></span></li>
								<?php endif; ?>
								<?php if ( '' !== $salu_email ) : ?>
									<li><strong><?php esc_html_e( 'Email', 'salu-dxbtz' ); ?></strong> <a href="<?php echo esc_attr( 'mailto:' . $salu_email ); ?>"><?php echo esc_html( $salu_email ); ?></a></li>
								<?php endif; ?>
								<?php if ( '' !== $salu_phone ) : ?>
									<li><strong><?php esc_html_e( 'Call', 'salu-dxbtz' ); ?></strong> <a href="<?php echo esc_attr( 'tel:' . preg_replace( '/[^\d+]/', '', $salu_phone ) ); ?>"><?php echo esc_html( $salu_phone ); ?></a></li>
								<?php endif; ?>
							</ul>
						<?php endif; ?>

						<?php if ( '' !== $salu_wa ) : ?>
							<a class="btn btn-whatsapp btn-block" href="<?php echo esc_url( $salu_wa ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chat on WhatsApp', 'salu-dxbtz' ); ?></a>
						<?php endif; ?>
					</div>

					<div class="card">
						<span class="card-icon"><?php echo salu_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
						<h2 class="card-title"><?php esc_html_e( 'Why request through SALU DXBTZ', 'salu-dxbtz' ); ?></h2>
						<ul class="check-list">
							<li><?php esc_html_e( 'One request, one point of contact', 'salu-dxbtz' ); ?></li>
							<li><?php esc_html_e( 'Send part numbers, specifications or a photo', 'salu-dxbtz' ); ?></li>
							<li><?php esc_html_e( 'Quotation sent in writing by email or WhatsApp', 'salu-dxbtz' ); ?></li>
							<li><?php esc_html_e( 'Your details are used only to answer your request', 'salu-dxbtz' ); ?></li>
						</ul>
					</div>

					<?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
						<div class="card prose">
							<?php the_content(); ?>
						</div>
					<?php endif; ?>
				</aside>

				<div class="quote-form-wrap">
					<?php get_template_part( 'template-parts/quote-form' ); ?>
				</div>
			</div>
		</section>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
