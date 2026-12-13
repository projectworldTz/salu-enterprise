<?php
/**
 * Fallback template for blog listings and anything without a more specific template.
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main">
	<section class="page-hero">
		<div class="container">
			<h1><?php echo esc_html( is_home() ? get_bloginfo( 'name' ) : wp_get_document_title() ); ?></h1>
		</div>
	</section>
	<section class="section">
		<div class="container narrow">
			<?php if ( have_posts() ) : ?>
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'post-item' ); ?>>
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="prose"><?php the_excerpt(); ?></div>
					</article>
					<?php
				endwhile;
				the_posts_pagination();
			else :
				?>
				<p><?php esc_html_e( 'Nothing found.', 'salu-dxbtz' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
