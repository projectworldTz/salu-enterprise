<?php
/**
 * Template for the Wholesale & Business Procurement page.
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		get_template_part( 'template-parts/service-page', null, salu_service_args( 'wholesale' ) );
	endwhile;
	?>
</main>

<?php
get_footer();
