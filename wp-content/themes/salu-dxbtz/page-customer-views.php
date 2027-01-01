<?php
/**
 * Template Name: Customer Reviews
 *
 * Customer Reviews page (slug: customer-views): approved views from customers, and the form
 * to send a view. Only approved views are listed.
 *
 * @package SALU_DXBTZ
 */

get_header();

// Read-only: the page of the list being shown.
$salu_views_page = isset( $_GET['views_page'] ) ? max( 1, absint( $_GET['views_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$salu_views      = salu_feedback_public( $salu_views_page, 9 );
?>

<main id="content" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();

		salu_render_page_banner(
			'',
			array(
				'eyebrow' => salu_text( 'views_eyebrow' ),
				'title'   => salu_page_label(),
				'lead'    => salu_text( 'views_lead' ),
				'crumbs'  => array(
					array(
						'label' => __( 'Home', 'salu-dxbtz' ),
						'url'   => home_url( '/' ),
					),
					array( 'label' => salu_page_label() ),
				),
				'actions' => array(
					array(
						'label' => __( 'Share your review', 'salu-dxbtz' ),
						'url'   => '#customer-views-form',
						'style' => 'btn-primary',
					),
				),
			)
		);
		?>

		<section class="section">
			<div class="container views-layout">
				<div class="views-list">
					<header class="section-head section-head--left">
						<h2><?php esc_html_e( 'What customers say', 'salu-dxbtz' ); ?></h2>
						<p><?php esc_html_e( 'Reviews from customers about our products, service and delivery.', 'salu-dxbtz' ); ?></p>
					</header>

					<?php if ( empty( $salu_views['rows'] ) ) : ?>
						<div class="views-empty">
							<p><?php esc_html_e( 'No reviews have been published yet. Be the first to share yours.', 'salu-dxbtz' ); ?></p>
						</div>
					<?php else : ?>
						<div class="views-grid">
							<?php foreach ( $salu_views['rows'] as $salu_view ) : ?>
								<?php salu_render_view_card( $salu_view ); ?>
							<?php endforeach; ?>
						</div>

						<?php if ( $salu_views['pages'] > 1 ) : ?>
							<nav class="views-pager" aria-label="<?php esc_attr_e( 'Pages of reviews', 'salu-dxbtz' ); ?>">
								<?php
								echo wp_kses_post(
									paginate_links(
										array(
											'base'      => add_query_arg( 'views_page', '%#%', get_permalink() ),
											'format'    => '',
											'current'   => $salu_views_page,
											'total'     => (int) $salu_views['pages'],
											'prev_text' => __( 'Previous', 'salu-dxbtz' ),
											'next_text' => __( 'Next', 'salu-dxbtz' ),
										)
									)
								);
								?>
							</nav>
						<?php endif; ?>
					<?php endif; ?>
				</div>

				<aside class="views-form-col" id="customer-views-form">
					<?php get_template_part( 'template-parts/feedback-form' ); ?>
				</aside>
			</div>
		</section>

		<?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
			<section class="section section-alt">
				<div class="container narrow prose">
					<?php the_content(); ?>
				</div>
			</section>
		<?php endif; ?>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
