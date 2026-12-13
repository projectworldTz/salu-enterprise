<?php
/**
 * 404 template.
 *
 * @package SALU_DXBTZ
 */

get_header();
?>

<main id="content" class="site-main">
	<section class="page-hero">
		<div class="container">
			<h1><?php esc_html_e( 'Page not found', 'salu-dxbtz' ); ?></h1>
		</div>
	</section>
	<section class="section">
		<div class="container narrow prose">
			<p><?php esc_html_e( 'The page you are looking for does not exist or has moved.', 'salu-dxbtz' ); ?></p>
			<p>
				<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'salu-dxbtz' ); ?></a>
				<a class="btn btn-ghost" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
			</p>
		</div>
	</section>
</main>

<?php
get_footer();
