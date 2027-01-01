<?php
/**
 * Site header.
 *
 * @package SALU_DXBTZ
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'salu-dxbtz' ); ?></a>

<header class="site-header" id="site-header">
	<div class="container header-inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			if ( has_custom_logo() ) {
				the_custom_logo();
			} else {
				?>
				<span class="brand-mark" aria-hidden="true">SD</span>
				<span class="brand-name">SALU <span>DXBTZ</span></span>
				<?php
			}
			?>
		</a>

		<?php salu_render_language_switcher(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">
			<span class="screen-reader-text"><?php esc_html_e( 'Toggle menu', 'salu-dxbtz' ); ?></span>
			<span class="nav-toggle-bars" aria-hidden="true"></span>
		</button>

		<nav class="primary-nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'salu-dxbtz' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'nav-list',
					'fallback_cb'    => 'wp_page_menu',
					'depth'          => 1,
				)
			);
			?>
			<a class="btn btn-primary nav-cta" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>">
				<?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?>
			</a>
		</nav>
	</div>
</header>
