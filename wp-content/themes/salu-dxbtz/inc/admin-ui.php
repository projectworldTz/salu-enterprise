<?php
/**
 * Premium admin experience: styling, login screen, dashboard overview and menu tidy-up.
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
 * Removes default dashboard widgets that do not help this site.
 */
function salu_clean_dashboard() {
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_secondary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_incoming_links', 'dashboard', 'normal' );
	remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );
	remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' );
	remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
}
add_action( 'wp_dashboard_setup', 'salu_clean_dashboard' );

/**
 * Adds the SALU overview widget at the top of the dashboard.
 */
function salu_register_dashboard_widget() {
	add_meta_box(
		'salu_overview',
		__( 'SALU DXBTZ overview', 'salu-dxbtz' ),
		'salu_render_dashboard_widget',
		'dashboard',
		'normal',
		'high'
	);
}
add_action( 'wp_dashboard_setup', 'salu_register_dashboard_widget' );

/**
 * Renders the overview: request counts, email problems and quick links.
 */
function salu_render_dashboard_widget() {
	$total = (int) wp_count_posts( SALU_REQUEST_POST_TYPE )->private;

	$recent = new WP_Query(
		array(
			'post_type'      => SALU_REQUEST_POST_TYPE,
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
			'date_query'     => array(
				array( 'after' => '7 days ago' ),
			),
		)
	);
	$last_week = (int) $recent->found_posts;

	$failed = new WP_Query(
		array(
			'post_type'      => SALU_REQUEST_POST_TYPE,
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
			'meta_query'     => array(
				array(
					'key'     => '_salu_mail_admin',
					'value'   => 'failed',
					'compare' => 'LIKE',
				),
			),
		)
	);
	$email_failed = (int) $failed->found_posts;

	$requests_url = admin_url( 'edit.php?post_type=' . SALU_REQUEST_POST_TYPE );
	$settings_url = admin_url( 'customize.php?autofocus[section]=salu_contact_section' );
	?>
	<div class="salu-overview">
		<div class="salu-stats">
			<a class="salu-stat" href="<?php echo esc_url( $requests_url ); ?>">
				<span class="salu-stat__label"><?php esc_html_e( 'Quotation requests', 'salu-dxbtz' ); ?></span>
				<span class="salu-stat__value"><?php echo esc_html( number_format_i18n( $total ) ); ?></span>
			</a>
			<a class="salu-stat" href="<?php echo esc_url( $requests_url ); ?>">
				<span class="salu-stat__label"><?php esc_html_e( 'Last 7 days', 'salu-dxbtz' ); ?></span>
				<span class="salu-stat__value"><?php echo esc_html( number_format_i18n( $last_week ) ); ?></span>
			</a>
			<a class="salu-stat <?php echo $email_failed > 0 ? 'salu-stat--warn' : ''; ?>" href="<?php echo esc_url( $requests_url ); ?>">
				<span class="salu-stat__label"><?php esc_html_e( 'Team emails not delivered', 'salu-dxbtz' ); ?></span>
				<span class="salu-stat__value"><?php echo esc_html( number_format_i18n( $email_failed ) ); ?></span>
			</a>
		</div>

		<?php if ( $email_failed > 0 ) : ?>
			<p class="salu-callout">
				<?php esc_html_e( 'Some quotation alerts could not be emailed. Check the SMTP settings in wp-config.php.', 'salu-dxbtz' ); ?>
			</p>
		<?php endif; ?>

		<div class="salu-quick">
			<a class="button button-primary" href="<?php echo esc_url( $requests_url ); ?>"><?php esc_html_e( 'View requests', 'salu-dxbtz' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Manage pages', 'salu-dxbtz' ); ?></a>
			<a class="button" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Contact & WhatsApp', 'salu-dxbtz' ); ?></a>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View website', 'salu-dxbtz' ); ?></a>
		</div>
	</div>
	<?php
}

/**
 * Adds sidebar shortcuts: editable website text and contact/WhatsApp settings.
 */
function salu_admin_menu() {
	add_menu_page(
		__( 'SALU Content', 'salu-dxbtz' ),
		__( 'SALU Content', 'salu-dxbtz' ),
		'edit_theme_options',
		'customize.php?autofocus[panel]=salu_content',
		'',
		'dashicons-edit-page',
		3
	);
	add_menu_page(
		__( 'SALU Settings', 'salu-dxbtz' ),
		__( 'SALU Settings', 'salu-dxbtz' ),
		'manage_options',
		'customize.php?autofocus[section]=salu_contact_section',
		'',
		'dashicons-admin-generic',
		4
	);
}
add_action( 'admin_menu', 'salu_admin_menu' );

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
