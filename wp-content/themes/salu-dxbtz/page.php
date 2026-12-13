<?php
/**
 * Default page template.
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
				<h1><?php the_title(); ?></h1>
			</div>
		</section>
		<section class="section">
			<div class="container narrow prose">
				<?php the_content(); ?>
			</div>
		</section>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
