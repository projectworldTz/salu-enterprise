<?php
/**
 * Product details page (/product/<slug>/): photos, name, price and discount, availability,
 * description, specifications, features, and the ways to ask for a quotation.
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main product-page">
	<?php
	while ( have_posts() ) :
		the_post();
		$salu_product = salu_product_get( get_the_ID() );
		if ( ! $salu_product ) {
			continue;
		}

		$salu_crumbs = array(
			array(
				'label' => __( 'Home', 'salu-dxbtz' ),
				'url'   => home_url( '/' ),
			),
		);
		if ( '' !== $salu_product['category_name'] ) {
			$salu_crumbs[] = array(
				'label' => $salu_product['category_name'],
				'url'   => $salu_product['category_url'],
			);
		}
		$salu_crumbs[] = array( 'label' => $salu_product['name'] );

		$salu_quote_url = salu_product_quote_url( $salu_product );
		$salu_wa_url    = salu_whatsapp_url(
			sprintf(
				/* translators: 1: product name, 2: product page address. */
				__( 'Hello SALU DXBTZ, I would like to know more about %1$s (%2$s).', 'salu-dxbtz' ),
				$salu_product['name'],
				$salu_product['url']
			)
		);
		$salu_gallery   = array_slice( $salu_product['images'], 1 );
		?>

		<section class="product-hero">
			<div class="container">
				<?php salu_render_breadcrumb( $salu_crumbs ); ?>

				<div class="product-hero__grid">
					<figure class="product-hero__media">
						<?php salu_render_product_image( $salu_product, 'large' ); ?>
					</figure>

					<div class="product-hero__info">
						<?php if ( '' !== $salu_product['category_name'] ) : ?>
							<p class="eyebrow"><?php echo esc_html( $salu_product['category_name'] ); ?></p>
						<?php endif; ?>
						<h1><?php echo esc_html( $salu_product['name'] ); ?></h1>
						<?php salu_render_product_rating( $salu_product ); ?>
						<?php if ( '' !== $salu_product['short'] ) : ?>
							<p class="lead"><?php echo esc_html( $salu_product['short'] ); ?></p>
						<?php endif; ?>

						<div class="product-hero__buy">
							<?php salu_render_product_price( $salu_product ); ?>
							<p class="product-hero__avail">
								<span class="product-hero__label"><?php esc_html_e( 'Availability', 'salu-dxbtz' ); ?></span>
								<?php salu_render_product_availability( $salu_product ); ?>
							</p>
						</div>

						<div class="product-cta">
							<a class="btn btn-primary" href="<?php echo esc_url( $salu_quote_url ); ?>"><?php esc_html_e( 'Request a Quote', 'salu-dxbtz' ); ?></a>
							<?php if ( '' !== $salu_wa_url ) : ?>
								<a class="btn btn-whatsapp" href="<?php echo esc_url( $salu_wa_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp Inquiry', 'salu-dxbtz' ); ?></a>
							<?php endif; ?>
							<a class="btn btn-ghost" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact Us', 'salu-dxbtz' ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</section>

		<?php if ( ! empty( $salu_gallery ) ) : ?>
			<section class="section section-tight">
				<div class="container">
					<h2 class="product-subhead"><?php esc_html_e( 'More photos', 'salu-dxbtz' ); ?></h2>
					<ul class="product-gallery">
						<?php foreach ( $salu_gallery as $salu_image ) : ?>
							<li>
								<a href="<?php echo esc_url( $salu_image['url'] ); ?>" target="_blank" rel="noopener">
									<img src="<?php echo esc_url( $salu_image['card_url'] ); ?>" alt="<?php echo esc_attr( $salu_image['alt'] ); ?>" width="<?php echo esc_attr( (string) $salu_image['card_width'] ); ?>" height="<?php echo esc_attr( (string) $salu_image['card_height'] ); ?>" loading="lazy" decoding="async" />
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<section class="section section-alt">
			<div class="container product-info-grid">
				<div class="product-description">
					<h2><?php esc_html_e( 'Product details', 'salu-dxbtz' ); ?></h2>
					<?php if ( '' !== trim( $salu_product['description'] ) ) : ?>
						<div class="prose product-prose"><?php echo salu_photo_paragraphs( $salu_product['description'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside salu_photo_paragraphs(). ?></div>
					<?php else : ?>
						<p class="muted"><?php esc_html_e( 'A detailed description is not available yet. Ask us for the full details and a quotation.', 'salu-dxbtz' ); ?></p>
					<?php endif; ?>
				</div>

				<aside class="product-facts">
					<section class="card product-fact-card">
						<h2 class="card-title"><?php esc_html_e( 'Specifications', 'salu-dxbtz' ); ?></h2>
						<?php if ( ! empty( $salu_product['specs'] ) ) : ?>
							<table class="spec-table">
								<tbody>
									<?php foreach ( $salu_product['specs'] as $salu_spec ) : ?>
										<tr>
											<th scope="row"><?php echo esc_html( $salu_spec['label'] ); ?></th>
											<td><?php echo esc_html( $salu_spec['value'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php else : ?>
							<p class="muted"><?php esc_html_e( 'Specifications are provided on request.', 'salu-dxbtz' ); ?></p>
						<?php endif; ?>
					</section>

					<?php if ( ! empty( $salu_product['features'] ) ) : ?>
						<section class="card product-fact-card">
							<h2 class="card-title"><?php esc_html_e( 'Key features', 'salu-dxbtz' ); ?></h2>
							<ul class="check-list">
								<?php foreach ( $salu_product['features'] as $salu_feature ) : ?>
									<li><?php echo esc_html( $salu_feature ); ?></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>
				</aside>
			</div>
		</section>

		<?php get_template_part( 'template-parts/product-reviews', null, array( 'product' => $salu_product ) ); ?>

		<section class="cta-band">
			<div class="container cta-inner">
				<div>
					<h2><?php esc_html_e( 'Ready to order or need a quotation?', 'salu-dxbtz' ); ?></h2>
					<p><?php esc_html_e( 'Send us the quantity and your delivery location. We will reply with a written quotation.', 'salu-dxbtz' ); ?></p>
				</div>
				<a class="btn btn-primary" href="<?php echo esc_url( $salu_quote_url ); ?>"><?php esc_html_e( 'Request a Quote', 'salu-dxbtz' ); ?></a>
			</div>
		</section>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
