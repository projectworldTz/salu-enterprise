<?php
/**
 * Admin styling, login screen and menu tidy-up. The management screens themselves
 * are in inc/console.php.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the admin stylesheet on dashboard screens and the login screen.
 */
function salu_admin_assets() {
	wp_enqueue_style( 'salu-admin', get_theme_file_uri( 'assets/css/admin.css' ), array(), SALU_VERSION );
}
add_action( 'admin_enqueue_scripts', 'salu_admin_assets' );
add_action( 'login_enqueue_scripts', 'salu_admin_assets' );

/**
 * Brand text on the login screen instead of the WordPress logo.
 *
 * @return string
 */
function salu_login_header_text() {
	return get_bloginfo( 'name' );
}
add_filter( 'login_headertext', 'salu_login_header_text' );

/**
 * Login logo links to the public site.
 *
 * @return string
 */
function salu_login_header_url() {
	return home_url( '/' );
}
add_filter( 'login_headerurl', 'salu_login_header_url' );

/**
 * Footer text in the admin.
 *
 * @return string
 */
function salu_admin_footer_text() {
	return 'SALU DXBTZ &middot; ' . esc_html__( 'Content and quotation management', 'salu-dxbtz' );
}
add_filter( 'admin_footer_text', 'salu_admin_footer_text' );

/**
 * Hides menu items this site does not use: blog posts, comments, the in-browser
 * code editors and the block-theme pages. Content stays in the database.
 */
function salu_hide_unused_menus() {
	if ( salu_show_advanced() ) {
		return;
	}

	// Blog and comments are not used.
	remove_menu_page( 'edit.php' );
	remove_menu_page( 'edit-comments.php' );

	// Plugins are managed by the developer, not the client.
	remove_menu_page( 'plugins.php' );

	// Developer-only tools: code editors, block-theme pages, theme installer.
	remove_submenu_page( 'themes.php', 'theme-editor.php' );
	remove_submenu_page( 'themes.php', 'theme-install.php' );
	remove_submenu_page( 'themes.php', 'site-editor.php?p=/pattern' );
	remove_submenu_page( 'themes.php', 'font-library.php' );
	remove_submenu_page( 'tools.php', 'export.php' );
	remove_submenu_page( 'tools.php', 'import.php' );
	remove_submenu_page( 'tools.php', 'export-personal-data.php' );
	remove_submenu_page( 'tools.php', 'erase-personal-data.php' );

	// Settings the client does not need.
	remove_submenu_page( 'options-general.php', 'options-writing.php' );
	remove_submenu_page( 'options-general.php', 'options-discussion.php' );
}
add_action( 'admin_menu', 'salu_hide_unused_menus', 999 );

/**
 * Whether the full WordPress admin should be shown (developer mode).
 *
 * Set SALU_SHOW_ADVANCED to true in wp-config.php to show every menu again.
 *
 * @return bool
 */
function salu_show_advanced() {
	return defined( 'SALU_SHOW_ADVANCED' ) && SALU_SHOW_ADVANCED;
}

/**
 * Removes "+ New" and comment shortcuts from the top bar.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar.
 */
function salu_clean_admin_bar( $wp_admin_bar ) {
	if ( salu_show_advanced() ) {
		return;
	}
	$wp_admin_bar->remove_node( 'new-content' );
	$wp_admin_bar->remove_node( 'comments' );
}
add_action( 'admin_bar_menu', 'salu_clean_admin_bar', 999 );

/**
 * Block patterns are downloaded from wordpress.org; the site uses its own layout.
 */
add_filter( 'should_load_remote_block_patterns', '__return_false' );
