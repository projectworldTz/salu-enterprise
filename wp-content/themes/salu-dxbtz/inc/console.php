<?php
/**
 * SALU DXBTZ management console.
 *
 * Replaces the default WordPress admin look with a custom sidebar and screens:
 * Dashboard, Manage Pages, Page Images, Products, Quotation Requests, Customer Reviews, Media Library,
 * Website, Contact, WhatsApp and SEO settings, Users & Permissions.
 *
 * Every screen checks a WordPress capability, every form uses a nonce, and all data
 * is read from the database. Set SALU_SHOW_ADVANCED to true in wp-config.php to show
 * the standard WordPress admin again.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_CONSOLE_SLUG = 'salu-console';

/* ------------------------------------------------------------------------------------
 * Shared helpers
 * ---------------------------------------------------------------------------------- */

/**
 * Whether the custom console replaces the WordPress admin chrome.
 *
 * @return bool
 */
function salu_console_active() {
	return ! salu_show_advanced();
}

/**
 * Builds an admin URL for a console screen.
 *
 * @param string $page Screen slug.
 * @param array  $args Extra query arguments.
 * @return string
 */
function salu_console_url( $page, array $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Request status values and their labels.
 *
 * @return array<string,string>
 */
function salu_console_statuses() {
	return array(
		'pending'    => __( 'Pending', 'salu-dxbtz' ),
		'processing' => __( 'Processing', 'salu-dxbtz' ),
		'completed'  => __( 'Completed', 'salu-dxbtz' ),
	);
}

/**
 * Returns the status of a quotation request. Requests received before statuses existed
 * are treated as pending.
 *
 * @param int $post_id Request ID.
 * @return string
 */
function salu_request_status( $post_id ) {
	$status = (string) get_post_meta( $post_id, '_salu_status', true );
	return isset( salu_console_statuses()[ $status ] ) ? $status : 'pending';
}

/**
 * Returns a coloured status badge.
 *
 * @param string $status Status key.
 * @return string HTML.
 */
function salu_console_status_pill( $status ) {
	$labels = salu_console_statuses();
	$label  = $labels[ $status ] ?? $labels['pending'];
	return '<span class="sc-pill sc-pill--' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
}

/**
 * Returns the display name of a request (company if given, otherwise the person).
 *
 * @param int $post_id Request ID.
 * @return string
 */
function salu_console_request_name( $post_id ) {
	$company = (string) get_post_meta( $post_id, '_salu_company', true );
	if ( '' !== $company ) {
		return $company;
	}
	return (string) get_post_meta( $post_id, '_salu_name', true );
}

/**
 * Outputs a line-icon as inline SVG (decorative).
 *
 * @param string $name Icon name.
 * @return string
 */
function salu_console_icon( $name ) {
	$paths = array(
		'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
		'pages'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
		'images'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
		'inbox'     => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.7 4H7.3a2 2 0 0 0-1.8 1.1z"/>',
		'media'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/>',
		'sliders'   => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
		'phone'     => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
		'chat'      => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.5 8.5 0 0 1-3.8-.9L3 20l1.1-4.6A8.4 8.4 0 1 1 21 11.5z"/>',
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
		'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
		'external'  => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/>',
		'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'plus'      => '<path d="M12 5v14M5 12h14"/>',
		'trash'     => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
		'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
		'box'       => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
		'star'      => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="sc-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

/**
 * Sidebar navigation. Items the current user cannot use are left out.
 *
 * @return array<int,array>
 */
function salu_console_nav() {
	return array(
		array( 'label' => __( 'Dashboard', 'salu-dxbtz' ), 'page' => 'salu-console', 'cap' => 'edit_pages', 'group' => __( 'Overview', 'salu-dxbtz' ), 'icon' => 'dashboard' ),
		array( 'label' => __( 'Manage Pages', 'salu-dxbtz' ), 'page' => 'salu-pages', 'cap' => 'edit_pages', 'group' => __( 'Content', 'salu-dxbtz' ), 'icon' => 'pages' ),
		array( 'label' => __( 'Page Images', 'salu-dxbtz' ), 'page' => 'salu-page-images', 'cap' => 'edit_theme_options', 'group' => __( 'Content', 'salu-dxbtz' ), 'icon' => 'images' ),
		array( 'label' => __( 'Products', 'salu-dxbtz' ), 'page' => 'salu-products', 'cap' => 'edit_theme_options', 'group' => __( 'Content', 'salu-dxbtz' ), 'icon' => 'box' ),
		array( 'label' => __( 'Media Library', 'salu-dxbtz' ), 'url' => admin_url( 'upload.php' ), 'cap' => 'upload_files', 'group' => __( 'Content', 'salu-dxbtz' ), 'icon' => 'media' ),
		array( 'label' => __( 'Quotation Requests', 'salu-dxbtz' ), 'page' => 'salu-requests', 'cap' => 'edit_pages', 'group' => __( 'Enquiries', 'salu-dxbtz' ), 'icon' => 'inbox' ),
		array( 'label' => __( 'Customer Reviews', 'salu-dxbtz' ), 'page' => 'salu-feedback', 'cap' => 'edit_pages', 'group' => __( 'Enquiries', 'salu-dxbtz' ), 'icon' => 'star' ),
		array( 'label' => __( 'Product Reviews', 'salu-dxbtz' ), 'page' => 'salu-reviews', 'cap' => 'edit_pages', 'group' => __( 'Enquiries', 'salu-dxbtz' ), 'icon' => 'star' ),
		array( 'label' => __( 'Website Settings', 'salu-dxbtz' ), 'page' => 'salu-website', 'cap' => 'manage_options', 'group' => __( 'Settings', 'salu-dxbtz' ), 'icon' => 'sliders' ),
			array( 'label' => __( 'Website Translations', 'salu-dxbtz' ), 'page' => 'salu-translations', 'cap' => 'edit_theme_options', 'group' => __( 'Settings', 'salu-dxbtz' ), 'icon' => 'sliders' ),
		array( 'label' => __( 'Contact Information', 'salu-dxbtz' ), 'page' => 'salu-contact', 'cap' => 'manage_options', 'group' => __( 'Settings', 'salu-dxbtz' ), 'icon' => 'phone' ),
		array( 'label' => __( 'WhatsApp Settings', 'salu-dxbtz' ), 'page' => 'salu-whatsapp', 'cap' => 'manage_options', 'group' => __( 'Settings', 'salu-dxbtz' ), 'icon' => 'chat' ),
		array( 'label' => __( 'SEO Settings', 'salu-dxbtz' ), 'page' => 'salu-seo', 'cap' => 'manage_options', 'group' => __( 'Settings', 'salu-dxbtz' ), 'icon' => 'search' ),
		array( 'label' => __( 'Users & Permissions', 'salu-dxbtz' ), 'page' => 'salu-users', 'cap' => 'list_users', 'group' => __( 'Settings', 'salu-dxbtz' ), 'icon' => 'users' ),
		array( 'label' => __( 'View Website', 'salu-dxbtz' ), 'url' => home_url( '/' ), 'cap' => 'read', 'group' => '', 'icon' => 'external', 'external' => true ),
		array( 'label' => __( 'Logout', 'salu-dxbtz' ), 'url' => wp_logout_url( admin_url() ), 'cap' => 'read', 'group' => '', 'icon' => 'logout', 'logout' => true ),
	);
}

/**
 * Current admin screen slug (from ?page=), or the file name for core screens.
 *
 * @return string
 */
function salu_console_current_screen() {
	// Read-only: decides which sidebar item to highlight.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' !== $page ) {
		return $page;
	}
	return isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';
}

/**
 * Shows a page heading with an optional description, and any feedback notice.
 *
 * @param string $title Heading.
 * @param string $desc Short description.
 */
function salu_console_head( $title, $desc = '' ) {
	?>
	<header class="sc-head">
		<div>
			<p class="sc-kicker"><?php esc_html_e( 'SALU DXBTZ management', 'salu-dxbtz' ); ?></p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( '' !== $desc ) : ?>
				<p class="sc-desc"><?php echo esc_html( $desc ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php
	salu_console_notice();
}

/**
 * Feedback messages after saving, updating or deleting. Set with ?salu_notice=...
 */
function salu_console_notice() {
	// Read-only: only selects a fixed message, nothing is changed from this value.
	$key = isset( $_GET['salu_notice'] ) ? sanitize_key( wp_unslash( $_GET['salu_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	/**
	 * Filters the notice messages of the console (product and customer review screens add theirs).
	 *
	 * @param array<string,array{0:string,1:string}> $map Notice key => array( type, text ).
	 */
	$map = apply_filters(
		'salu_console_notices',
		array(
			'saved'           => array( 'ok', __( 'Changes saved.', 'salu-dxbtz' ) ),
			'status_saved'    => array( 'ok', __( 'Status updated.', 'salu-dxbtz' ) ),
			'request_deleted' => array( 'ok', __( 'The quotation request was deleted.', 'salu-dxbtz' ) ),
			'invalid_email'   => array( 'error', __( 'One of the email addresses is not valid. Nothing was saved.', 'salu-dxbtz' ) ),
			'invalid_status'  => array( 'error', __( 'That status is not allowed. Nothing was saved.', 'salu-dxbtz' ) ),
			'invalid_currency' => array( 'error', __( 'The currency code must be 3 letters, for example USD or TZS. Nothing was saved.', 'salu-dxbtz' ) ),
			'not_found'       => array( 'error', __( 'That quotation request no longer exists.', 'salu-dxbtz' ) ),
		)
	);
	if ( ! isset( $map[ $key ] ) ) {
		return;
	}
	list( $type, $text ) = $map[ $key ];
	?>
	<div class="sc-notice sc-notice--<?php echo esc_attr( $type ); ?>" role="status">
		<span class="sc-notice__dot" aria-hidden="true"></span>
		<p><?php echo esc_html( $text ); ?></p>
	</div>
	<?php
}

/**
 * Stops the page when the current user is not allowed to see it.
 *
 * @param string $cap Capability.
 */
function salu_console_require( $cap ) {
	if ( ! current_user_can( $cap ) ) {
		wp_die( esc_html__( 'You do not have permission to open this page.', 'salu-dxbtz' ), esc_html__( 'Not allowed', 'salu-dxbtz' ), array( 'response' => 403 ) );
	}
}

/* ------------------------------------------------------------------------------------
 * Sidebar and shell
 * ---------------------------------------------------------------------------------- */

/**
 * Registers the console menu. The menu is hidden by CSS; the console draws its own sidebar.
 */
function salu_console_menu() {
	add_menu_page(
		__( 'SALU Console', 'salu-dxbtz' ),
		__( 'SALU Console', 'salu-dxbtz' ),
		'edit_pages',
		SALU_CONSOLE_SLUG,
		'salu_console_screen_dashboard',
		'dashicons-admin-site-alt3',
		2
	);

	$screens = array(
		array( __( 'Manage Pages', 'salu-dxbtz' ), 'edit_pages', 'salu-pages', 'salu_console_screen_pages' ),
		array( __( 'Quotation Requests', 'salu-dxbtz' ), 'edit_pages', 'salu-requests', 'salu_console_screen_requests' ),
		array( __( 'Website Settings', 'salu-dxbtz' ), 'manage_options', 'salu-website', 'salu_console_screen_website' ),
		array( __( 'Contact Information', 'salu-dxbtz' ), 'manage_options', 'salu-contact', 'salu_console_screen_contact' ),
		array( __( 'WhatsApp Settings', 'salu-dxbtz' ), 'manage_options', 'salu-whatsapp', 'salu_console_screen_whatsapp' ),
		array( __( 'SEO Settings', 'salu-dxbtz' ), 'manage_options', 'salu-seo', 'salu_console_screen_seo' ),
		array( __( 'Users & Permissions', 'salu-dxbtz' ), 'list_users', 'salu-users', 'salu_console_screen_users' ),
	);
	foreach ( $screens as $screen ) {
		add_submenu_page( SALU_CONSOLE_SLUG, $screen[0], $screen[0], $screen[1], $screen[2], $screen[3] );
	}
}
add_action( 'admin_menu', 'salu_console_menu', 5 );

/**
 * Hands the Page Images screen to the console (same screen, same features).
 */
function salu_console_images_menu() {
	add_submenu_page(
		SALU_CONSOLE_SLUG,
		__( 'Page Images', 'salu-dxbtz' ),
		__( 'Page Images', 'salu-dxbtz' ),
		'edit_theme_options',
		'salu-page-images',
		'salu_console_screen_images'
	);
}
add_action( 'admin_menu', 'salu_console_images_menu', 6 );

/**
 * Draws the sidebar on every admin screen (when the console is active).
 */
function salu_console_sidebar() {
	if ( ! salu_console_active() || ! is_user_logged_in() ) {
		return;
	}

	$current = salu_console_current_screen();
	$user    = wp_get_current_user();
	$role    = ! empty( $user->roles ) ? translate_user_role( $user->roles[0] ) : '';
	$initial = mb_strtoupper( mb_substr( $user->display_name ?: $user->user_login, 0, 1 ) );
	?>
	<aside class="sc-sidebar" aria-label="<?php esc_attr_e( 'SALU management menu', 'salu-dxbtz' ); ?>">
		<a class="sc-brand" href="<?php echo esc_url( salu_console_url( 'salu-console' ) ); ?>">
			<span class="sc-logo" aria-hidden="true">SD</span>
			<span class="sc-brand-text">
				<strong>SALU <span>DXBTZ</span></strong>
				<small><?php esc_html_e( 'Management', 'salu-dxbtz' ); ?></small>
			</span>
		</a>

		<button type="button" class="sc-menu-toggle" aria-expanded="false" aria-controls="sc-nav-main">
			<span class="sc-menu-toggle__icon" aria-hidden="true"><span></span><span></span><span></span></span>
			<span class="sc-menu-toggle__label"><?php esc_html_e( 'Menu', 'salu-dxbtz' ); ?></span>
		</button>

		<nav class="sc-nav" id="sc-nav-main" aria-label="<?php esc_attr_e( 'Management sections', 'salu-dxbtz' ); ?>">
			<ul>
					<?php
					$pending       = current_user_can( 'edit_pages' ) ? (int) salu_console_request_stats()['pending'] : 0;
					$pending_views = current_user_can( 'edit_pages' ) ? (int) salu_feedback_counts()['pending'] : 0;
					$last_group    = null;
					foreach ( salu_console_nav() as $item ) :
						if ( ! current_user_can( $item['cap'] ) ) {
							continue;
						}
						$group = isset( $item['group'] ) ? $item['group'] : '';
						if ( $group !== $last_group ) {
							if ( '' === $group ) {
								echo '<li class="sc-sep" aria-hidden="true"></li>';
							} else {
								echo '<li class="sc-group">' . esc_html( $group ) . '</li>';
							}
							$last_group = $group;
						}
						$href    = isset( $item['page'] ) ? salu_console_url( $item['page'] ) : $item['url'];
						$active  = isset( $item['page'] ) && $item['page'] === $current;
						$classes = 'sc-link' . ( $active ? ' is-current' : '' ) . ( ! empty( $item['logout'] ) ? ' sc-link--logout' : '' );
						$target  = ! empty( $item['external'] ) ? ' target="_blank" rel="noopener"' : '';
						?>
						<li>
							<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $href ); ?>"<?php echo $target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string. ?>>
								<?php echo salu_console_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?>
								<span><?php echo esc_html( $item['label'] ); ?></span>
								<?php if ( isset( $item['page'] ) && 'salu-requests' === $item['page'] && $pending > 0 ) : ?>
									<span class="sc-badge sc-badge--alert" aria-label="<?php echo esc_attr( sprintf( _n( '%d new request', '%d new requests', $pending, 'salu-dxbtz' ), $pending ) ); ?>"><?php echo esc_html( (string) $pending ); ?></span>
								<?php elseif ( isset( $item['page'] ) && 'salu-feedback' === $item['page'] && $pending_views > 0 ) : ?>
									<span class="sc-badge sc-badge--alert" aria-label="<?php echo esc_attr( sprintf( _n( '%d review waiting for approval', '%d reviews waiting for approval', $pending_views, 'salu-dxbtz' ), $pending_views ) ); ?>"><?php echo esc_html( (string) $pending_views ); ?></span>
								<?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
		</nav>

		<?php salu_console_admin_lang_picker(); ?>

		<div class="sc-user">
			<span class="sc-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
			<span>
				<strong><?php echo esc_html( $user->display_name ); ?></strong>
				<small><?php echo esc_html( $role ); ?></small>
			</span>
		</div>
	</aside>
	<?php
}
add_action( 'in_admin_header', 'salu_console_sidebar' );

/**
 * Adds a body class so the console styles apply only when it is active.
 *
 * @param string $classes Existing classes.
 * @return string
 */
function salu_console_body_class( $classes ) {
	if ( salu_console_active() ) {
		$classes .= ' salu-console-on';
	}
	return $classes;
}
add_filter( 'admin_body_class', 'salu_console_body_class' );

/**
 * Bell in the top bar: shows the number of quotation requests waiting for action
 * (pending). Clicking it opens the pending list.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar.
 */
function salu_console_bell( $wp_admin_bar ) {
	if ( ! salu_console_active() || ! current_user_can( 'edit_pages' ) ) {
		return;
	}

	$count = (int) salu_console_request_stats()['pending'];
	$title = '<span class="salu-bell">' . salu_console_icon( 'bell' ) . '</span>';
	if ( $count > 0 ) {
		$title .= '<span class="salu-bell-count">' . esc_html( $count > 99 ? '99+' : (string) $count ) . '</span>';
	}

	$wp_admin_bar->add_node(
		array(
			'id'    => 'salu-bell',
			'title' => $title, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG and escaped count.
			'href'  => salu_console_url( 'salu-requests', array( 'status' => 'pending' ) ),
			'meta'  => array(
				'class' => 'salu-bell-node',
				'title' => sprintf(
					/* translators: %d: number of pending quotation requests. */
					_n( '%d quotation request waiting', '%d quotation requests waiting', $count, 'salu-dxbtz' ),
					$count
				),
			),
		)
	);
}
add_action( 'admin_bar_menu', 'salu_console_bell', 90 );

/**
 * Loads the console stylesheet and script on all admin screens.
 */
function salu_console_assets() {
	if ( ! salu_console_active() ) {
		return;
	}
	wp_enqueue_style( 'salu-console', get_theme_file_uri( 'assets/css/console.css' ), array( 'salu-admin' ), SALU_VERSION );
	wp_enqueue_script( 'salu-console', get_theme_file_uri( 'assets/js/console.js' ), array(), SALU_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'salu_console_assets' );

/**
 * Opens the console after login, instead of the default WordPress dashboard.
 *
 * @param string  $redirect_to Default destination.
 * @param string  $requested   Requested destination.
 * @param WP_User $user        Logged-in user.
 * @return string
 */
function salu_console_login_redirect( $redirect_to, $requested, $user ) {
	if ( ! salu_console_active() || ! ( $user instanceof WP_User ) ) {
		return $redirect_to;
	}
	if ( ! user_can( $user, 'edit_pages' ) ) {
		return $redirect_to;
	}
	if ( '' === $requested || admin_url() === $requested || admin_url( 'index.php' ) === $requested ) {
		return salu_console_url( SALU_CONSOLE_SLUG );
	}
	return $redirect_to;
}
add_filter( 'login_redirect', 'salu_console_login_redirect', 10, 3 );

/**
 * Sends the default WordPress dashboard address to the console.
 */
function salu_console_redirect_dashboard() {
	if ( salu_console_active() && current_user_can( 'edit_pages' ) ) {
		wp_safe_redirect( salu_console_url( SALU_CONSOLE_SLUG ) );
		exit;
	}
}
add_action( 'load-index.php', 'salu_console_redirect_dashboard' );

/* ------------------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------------------- */

/**
 * Counts quotation requests by status, and collects the last 14 days of activity.
 *
 * @return array{total:int,pending:int,processing:int,completed:int,failed:int,days:array<string,int>}
 */
function salu_console_request_stats() {
	$ids = get_posts(
		array(
			'post_type'      => SALU_REQUEST_POST_TYPE,
			'post_status'    => 'private',
			'numberposts'    => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$stats = array(
		'total'      => count( $ids ),
		'pending'    => 0,
		'processing' => 0,
		'completed'  => 0,
		'failed'     => 0,
		'days'       => array(),
	);

	$today = current_time( 'timestamp' );
	for ( $i = 13; $i >= 0; $i-- ) {
		$stats['days'][ wp_date( 'Y-m-d', $today - $i * DAY_IN_SECONDS ) ] = 0;
	}

	foreach ( $ids as $id ) {
		$status = salu_request_status( $id );
		++$stats[ $status ];

		$mail = (string) get_post_meta( $id, '_salu_mail_admin', true );
		if ( 0 === strpos( $mail, 'failed' ) ) {
			++$stats['failed'];
		}

		$day = wp_date( 'Y-m-d', get_post_time( 'U', true, $id ) );
		if ( isset( $stats['days'][ $day ] ) ) {
			++$stats['days'][ $day ];
		}
	}

	return $stats;
}

/**
 * Total number of photo entries across every page section.
 *
 * @return int
 */
function salu_console_photo_total() {
	$total = 0;
	foreach ( array_keys( salu_photo_placements() ) as $key ) {
		$total += count( salu_photo_items( $key ) );
	}
	return $total;
}

/**
 * Quotation requests matching the filters, as a query.
 *
 * @param string $status Status key or 'all'.
 * @param string $search Search text.
 * @param int    $paged  Page number.
 * @return WP_Query
 */
function salu_console_request_query( $status, $search, $paged ) {
	$args = array(
		'post_type'      => SALU_REQUEST_POST_TYPE,
		'post_status'    => 'private',
		'posts_per_page' => 20,
		'paged'          => max( 1, $paged ),
		'orderby'        => 'date',
		'order'          => 'DESC',
	);

	if ( '' !== $search ) {
		$args['s'] = $search;
	}

	if ( isset( salu_console_statuses()[ $status ] ) ) {
		if ( 'pending' === $status ) {
			// Requests with no status saved yet count as pending.
			$args['meta_query'] = array(
				'relation' => 'OR',
				array(
					'key'   => '_salu_status',
					'value' => 'pending',
				),
				array(
					'key'     => '_salu_status',
					'compare' => 'NOT EXISTS',
				),
			);
		} else {
			$args['meta_query'] = array(
				array(
					'key'   => '_salu_status',
					'value' => $status,
				),
			);
		}
	}

	return new WP_Query( $args );
}

/* ------------------------------------------------------------------------------------
 * Screens
 * ---------------------------------------------------------------------------------- */

/**
 * Dashboard: welcome, live counts, recent enquiries, activity and quick actions.
 */
function salu_console_screen_dashboard() {
	salu_console_require( 'edit_pages' );

	$stats  = salu_console_request_stats();
	$pages  = (int) wp_count_posts( 'page' )->publish;
	$photos = salu_console_photo_total();
	$user   = wp_get_current_user();

	$hour  = (int) current_time( 'G' );
	$greet = $hour < 12 ? __( 'Good morning', 'salu-dxbtz' ) : ( $hour < 18 ? __( 'Good afternoon', 'salu-dxbtz' ) : __( 'Good evening', 'salu-dxbtz' ) );

	$recent = get_posts(
		array(
			'post_type'      => SALU_REQUEST_POST_TYPE,
			'post_status'    => 'private',
			'numberposts'    => 5,
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$updated = get_posts(
		array(
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'numberposts'   => 5,
			'orderby'       => 'modified',
			'order'         => 'DESC',
			'no_found_rows' => true,
		)
	);

	$max_day = max( 1, max( $stats['days'] ) );
	$pending_url = salu_console_url( 'salu-requests', array( 'status' => 'pending' ) );
	?>
	<div class="sc-page sc-dashboard">
		<?php
		salu_console_head(
			sprintf( '%s, %s', $greet, $user->display_name ),
			__( 'Here is how your website and quotation requests are doing today.', 'salu-dxbtz' )
		);
		?>

		<?php if ( $stats['failed'] > 0 ) : ?>
			<div class="sc-alert">
				<?php echo salu_console_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?>
				<p>
					<?php
					echo esc_html( sprintf(
						/* translators: %d: number of quotation alerts that could not be emailed. */
						_n( '%d quotation alert could not be emailed to the team. Check the email settings before relying on email alerts.', '%d quotation alerts could not be emailed to the team. Check the email settings before relying on email alerts.', $stats['failed'], 'salu-dxbtz' ),
						$stats['failed']
					) );
					?>
				</p>
			</div>
		<?php endif; ?>

		<section class="sc-stats">
			<a class="sc-card sc-stat" href="<?php echo esc_url( salu_console_url( 'salu-pages' ) ); ?>">
				<span class="sc-stat__icon"><?php echo salu_console_icon( 'pages' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
				<span class="sc-stat__label"><?php esc_html_e( 'Website pages', 'salu-dxbtz' ); ?></span>
				<strong class="sc-stat__value"><?php echo esc_html( number_format_i18n( $pages ) ); ?></strong>
			</a>
			<a class="sc-card sc-stat" href="<?php echo esc_url( salu_console_url( 'salu-page-images' ) ); ?>">
				<span class="sc-stat__icon"><?php echo salu_console_icon( 'images' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
				<span class="sc-stat__label"><?php esc_html_e( 'Product & photo entries', 'salu-dxbtz' ); ?></span>
				<strong class="sc-stat__value"><?php echo esc_html( number_format_i18n( $photos ) ); ?></strong>
			</a>
			<a class="sc-card sc-stat" href="<?php echo esc_url( salu_console_url( 'salu-requests' ) ); ?>">
				<span class="sc-stat__icon"><?php echo salu_console_icon( 'inbox' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
				<span class="sc-stat__label"><?php esc_html_e( 'Quotation requests', 'salu-dxbtz' ); ?></span>
				<strong class="sc-stat__value"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></strong>
			</a>
			<a class="sc-card sc-stat sc-stat--accent" href="<?php echo esc_url( $pending_url ); ?>">
				<span class="sc-stat__icon"><?php echo salu_console_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
				<span class="sc-stat__label"><?php esc_html_e( 'Pending requests', 'salu-dxbtz' ); ?></span>
				<strong class="sc-stat__value"><?php echo esc_html( number_format_i18n( $stats['pending'] ) ); ?></strong>
			</a>
		</section>

		<div class="sc-split">
			<section class="sc-card">
				<header class="sc-card__head">
					<h2><?php esc_html_e( 'Recent enquiries', 'salu-dxbtz' ); ?></h2>
					<a class="sc-link-more" href="<?php echo esc_url( salu_console_url( 'salu-requests' ) ); ?>"><?php esc_html_e( 'View all', 'salu-dxbtz' ); ?></a>
				</header>
				<?php if ( empty( $recent ) ) : ?>
					<p class="sc-empty"><?php esc_html_e( 'No quotation requests yet. New requests from the website appear here.', 'salu-dxbtz' ); ?></p>
				<?php else : ?>
					<ul class="sc-recent">
						<?php foreach ( $recent as $post ) : ?>
							<li>
								<a href="<?php echo esc_url( salu_console_url( 'salu-requests', array( 'request' => $post->ID ) ) ); ?>">
									<span class="sc-recent__name"><?php echo esc_html( salu_console_request_name( $post->ID ) ?: __( 'No name', 'salu-dxbtz' ) ); ?></span>
									<span class="sc-recent__meta"><?php echo esc_html( get_the_date( 'j M Y, H:i', $post ) ); ?></span>
									<?php echo salu_console_status_pill( salu_request_status( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>

			<section class="sc-card">
				<header class="sc-card__head">
					<h2><?php esc_html_e( 'Requests, last 14 days', 'salu-dxbtz' ); ?></h2>
					<span class="sc-muted"><?php echo esc_html( sprintf( /* translators: %d: total requests in the last 14 days. */ __( '%d in total', 'salu-dxbtz' ), array_sum( $stats['days'] ) ) ); ?></span>
				</header>
				<div class="sc-chart" role="img" aria-label="<?php esc_attr_e( 'Quotation requests received per day over the last 14 days', 'salu-dxbtz' ); ?>">
					<?php foreach ( $stats['days'] as $day => $count ) : ?>
						<div class="sc-chart__col" title="<?php echo esc_attr( sprintf( '%1$s: %2$d', wp_date( 'j M', strtotime( $day ) ), $count ) ); ?>">
							<span class="sc-chart__bar" style="height: <?php echo esc_attr( (string) max( 4, round( $count / $max_day * 100 ) ) ); ?>%;"></span>
							<span class="sc-chart__label"><?php echo esc_html( wp_date( 'j', strtotime( $day ) ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="sc-mini-stats">
					<span><?php esc_html_e( 'Processing', 'salu-dxbtz' ); ?> <strong><?php echo esc_html( number_format_i18n( $stats['processing'] ) ); ?></strong></span>
					<span><?php esc_html_e( 'Completed', 'salu-dxbtz' ); ?> <strong><?php echo esc_html( number_format_i18n( $stats['completed'] ) ); ?></strong></span>
				</div>

				<?php if ( ! empty( $updated ) ) : ?>
					<h3 class="sc-subhead"><?php esc_html_e( 'Recently updated pages', 'salu-dxbtz' ); ?></h3>
					<ul class="sc-updated">
						<?php foreach ( $updated as $page ) : ?>
							<li>
								<span><?php echo esc_html( get_the_title( $page ) ); ?></span>
								<span class="sc-muted"><?php echo esc_html( get_the_modified_date( 'j M Y', $page ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		</div>

		<section>
			<h2 class="sc-section-title"><?php esc_html_e( 'Quick actions', 'salu-dxbtz' ); ?></h2>
			<div class="sc-actions">
				<a class="sc-action" href="<?php echo esc_url( $pending_url ); ?>"><?php echo salu_console_icon( 'inbox' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Review pending requests', 'salu-dxbtz' ); ?></span></a>
				<a class="sc-action" href="<?php echo esc_url( salu_console_url( 'salu-page-images' ) ); ?>"><?php echo salu_console_icon( 'images' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Add or change photos', 'salu-dxbtz' ); ?></span></a>
				<a class="sc-action" href="<?php echo esc_url( salu_console_url( 'salu-pages' ) ); ?>"><?php echo salu_console_icon( 'pages' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Edit website pages', 'salu-dxbtz' ); ?></span></a>
				<a class="sc-action" href="<?php echo esc_url( salu_console_url( 'salu-contact' ) ); ?>"><?php echo salu_console_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Update contact details', 'salu-dxbtz' ); ?></span></a>
			</div>
		</section>
	</div>
	<?php
}

/**
 * Manage Pages: every website page with edit and view links.
 */
function salu_console_screen_pages() {
	salu_console_require( 'edit_pages' );

	$pages = new WP_Query(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	$front = (int) get_option( 'page_on_front' );
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'Manage Pages', 'salu-dxbtz' ), __( 'Edit the text, photos and layout of each page. Changes appear on the website after you click Update in the editor.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--flush">
			<header class="sc-card__head sc-card__head--pad">
				<h2><?php echo esc_html( sprintf( /* translators: %d: number of pages. */ _n( '%d page', '%d pages', $pages->found_posts ?: count( $pages->posts ), 'salu-dxbtz' ), count( $pages->posts ) ) ); ?></h2>
				<a class="sc-btn sc-btn--primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php echo salu_console_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Add page', 'salu-dxbtz' ); ?></span></a>
			</header>

			<div class="sc-table-wrap">
				<table class="sc-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Page', 'salu-dxbtz' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Address', 'salu-dxbtz' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'salu-dxbtz' ); ?></th>
							<th scope="col" class="sc-col-actions"><?php esc_html_e( 'Actions', 'salu-dxbtz' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $pages->posts as $page ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( get_the_title( $page ) ); ?></strong>
									<?php if ( $front === (int) $page->ID ) : ?>
										<span class="sc-tag"><?php esc_html_e( 'Home page', 'salu-dxbtz' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="sc-mono"><?php echo esc_html( '/' . $page->post_name . '/' ); ?></td>
								<td><span class="sc-status sc-status--<?php echo esc_attr( $page->post_status ); ?>"><?php echo esc_html( get_post_status_object( $page->post_status )->label ); ?></span></td>
								<td class="sc-col-actions">
									<a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>"><?php esc_html_e( 'Edit', 'salu-dxbtz' ); ?></a>
									<a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( salu_console_url( 'salu-page-seo', array( 'page_id' => $page->ID ) ) ); ?>"><?php esc_html_e( 'SEO', 'salu-dxbtz' ); ?></a>
									<a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'salu-dxbtz' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	</div>
	<?php
}

/**
 * Quotation requests: list with search, status filter and pagination; or one request.
 */
function salu_console_screen_requests() {
	salu_console_require( 'edit_pages' );

	// Read-only query parameters used for filtering and display.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$request_id = isset( $_GET['request'] ) ? absint( $_GET['request'] ) : 0;
	$status     = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
	$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$paged      = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
	// phpcs:enable

	if ( $request_id ) {
		salu_console_request_detail( $request_id );
		return;
	}

	$query   = salu_console_request_query( $status, $search, $paged );
	$filters = array_merge( array( 'all' => __( 'All', 'salu-dxbtz' ) ), salu_console_statuses() );
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'Quotation Requests', 'salu-dxbtz' ), __( 'Every request sent from the website. Open a request to see its details and photo, change its status, or delete it.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--flush">
			<form class="sc-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="salu-requests" />
				<div class="sc-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'salu-dxbtz' ); ?>">
					<?php foreach ( $filters as $key => $label ) : ?>
						<button type="submit" name="status" value="<?php echo esc_attr( $key ); ?>" class="sc-tab<?php echo $status === $key ? ' is-active' : ''; ?>"<?php echo $status === $key ? ' aria-pressed="true"' : ''; ?>><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
				<label class="sc-search">
					<?php echo salu_console_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search requests', 'salu-dxbtz' ); ?></span>
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, company, email or part number', 'salu-dxbtz' ); ?>" />
				</label>
			</form>

			<?php if ( ! $query->have_posts() ) : ?>
				<p class="sc-empty sc-empty--pad"><?php esc_html_e( 'No quotation requests match these filters.', 'salu-dxbtz' ); ?></p>
			<?php else : ?>
				<div class="sc-table-wrap">
					<table class="sc-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Received', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Company / name', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Category', 'salu-dxbtz' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Status', 'salu-dxbtz' ); ?></th>
								<th scope="col" class="sc-col-actions"><?php esc_html_e( 'Open', 'salu-dxbtz' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							$categories = salu_request_categories();
							while ( $query->have_posts() ) :
								$query->the_post();
								$id       = get_the_ID();
								$category = (string) get_post_meta( $id, '_salu_category', true );
								?>
								<tr>
									<td><?php echo esc_html( get_the_date( 'j M Y, H:i' ) ); ?></td>
									<td>
										<strong><?php echo esc_html( salu_console_request_name( $id ) ?: __( 'No name', 'salu-dxbtz' ) ); ?></strong>
										<span class="sc-muted sc-block"><?php echo esc_html( (string) get_post_meta( $id, '_salu_email', true ) ); ?></span>
									</td>
									<td><?php echo esc_html( $categories[ $category ] ?? '—' ); ?></td>
									<td><?php echo salu_console_status_pill( salu_request_status( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
									<td class="sc-col-actions"><a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( salu_console_url( 'salu-requests', array( 'request' => $id ) ) ); ?>"><?php esc_html_e( 'View', 'salu-dxbtz' ); ?></a></td>
								</tr>
							<?php endwhile; ?>
						</tbody>
					</table>
				</div>
				<?php wp_reset_postdata(); ?>

				<?php if ( $query->max_num_pages > 1 ) : ?>
					<nav class="sc-pager" aria-label="<?php esc_attr_e( 'Pages of requests', 'salu-dxbtz' ); ?>">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%', salu_console_url( 'salu-requests', array( 'status' => $status, 's' => $search ) ) ),
									'format'    => '',
									'current'   => max( 1, $paged ),
									'total'     => (int) $query->max_num_pages,
									'prev_text' => __( 'Previous', 'salu-dxbtz' ),
									'next_text' => __( 'Next', 'salu-dxbtz' ),
								)
							)
						);
						?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</div>
	<?php
}

/**
 * One quotation request: customer details, photo, status and delete.
 *
 * @param int $post_id Request ID.
 */
function salu_console_request_detail( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || SALU_REQUEST_POST_TYPE !== $post->post_type ) {
		wp_safe_redirect( salu_console_url( 'salu-requests', array( 'salu_notice' => 'not_found' ) ) );
		exit;
	}

	$status     = salu_request_status( $post_id );
	$categories = salu_request_categories();
	$category   = (string) get_post_meta( $post_id, '_salu_category', true );
	$email      = (string) get_post_meta( $post_id, '_salu_email', true );
	$whatsapp   = preg_replace( '/\D+/', '', (string) get_post_meta( $post_id, '_salu_whatsapp', true ) );
	$image_id   = (int) get_post_meta( $post_id, '_salu_image_id', true );

	$fields = array(
		__( 'Name', 'salu-dxbtz' )      => (string) get_post_meta( $post_id, '_salu_name', true ),
		__( 'Company', 'salu-dxbtz' )   => (string) get_post_meta( $post_id, '_salu_company', true ),
		__( 'Email', 'salu-dxbtz' )     => $email,
		__( 'Phone', 'salu-dxbtz' )     => (string) get_post_meta( $post_id, '_salu_phone', true ),
		__( 'WhatsApp', 'salu-dxbtz' )  => (string) get_post_meta( $post_id, '_salu_whatsapp', true ),
		__( 'Category', 'salu-dxbtz' )  => $categories[ $category ] ?? '',
		__( 'Quantity', 'salu-dxbtz' )  => (string) get_post_meta( $post_id, '_salu_quantity', true ),
		__( 'Received', 'salu-dxbtz' )  => get_the_date( 'j M Y, H:i', $post ),
	);
	?>
	<div class="sc-page">
		<nav class="sc-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'salu-dxbtz' ); ?>">
			<a href="<?php echo esc_url( salu_console_url( 'salu-requests' ) ); ?>"><?php esc_html_e( 'Quotation Requests', 'salu-dxbtz' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html( salu_console_request_name( $post_id ) ?: __( 'Request', 'salu-dxbtz' ) ); ?></span>
		</nav>

		<?php salu_console_head( salu_console_request_name( $post_id ) ?: __( 'Quotation request', 'salu-dxbtz' ) ); ?>

		<div class="sc-split sc-split--detail">
			<div class="sc-stack">
				<section class="sc-card">
					<header class="sc-card__head">
						<h2><?php esc_html_e( 'Customer details', 'salu-dxbtz' ); ?></h2>
						<?php echo salu_console_status_pill( $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</header>
					<dl class="sc-dl">
						<?php foreach ( $fields as $label => $value ) : ?>
							<div>
								<dt><?php echo esc_html( $label ); ?></dt>
								<dd><?php echo esc_html( '' !== $value ? $value : '—' ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
					<div class="sc-inline-actions">
						<?php if ( '' !== $email ) : ?>
							<a class="sc-btn sc-btn--ghost" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php esc_html_e( 'Reply by email', 'salu-dxbtz' ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== $whatsapp ) : ?>
							<a class="sc-btn sc-btn--ghost" href="<?php echo esc_url( 'https://wa.me/' . $whatsapp ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open WhatsApp', 'salu-dxbtz' ); ?></a>
						<?php endif; ?>
					</div>
				</section>

				<section class="sc-card">
					<header class="sc-card__head"><h2><?php esc_html_e( 'Product details or part numbers', 'salu-dxbtz' ); ?></h2></header>
					<p class="sc-prose"><?php echo nl2br( esc_html( (string) get_post_meta( $post_id, '_salu_description', true ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br. ?></p>
				</section>

				<section class="sc-card">
					<header class="sc-card__head"><h2><?php esc_html_e( 'Email status', 'salu-dxbtz' ); ?></h2></header>
					<p class="sc-mail-row"><span><?php esc_html_e( 'To the team', 'salu-dxbtz' ); ?></span> <?php echo salu_mail_badge( (string) get_post_meta( $post_id, '_salu_mail_admin', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></p>
					<p class="sc-mail-row"><span><?php esc_html_e( 'To the customer', 'salu-dxbtz' ); ?></span> <?php echo salu_mail_badge( (string) get_post_meta( $post_id, '_salu_mail_requester', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></p>
				</section>
			</div>

			<div class="sc-stack">
				<section class="sc-card">
					<header class="sc-card__head"><h2><?php esc_html_e( 'Status', 'salu-dxbtz' ); ?></h2></header>
					<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="salu_console_request_status" />
						<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $post_id ); ?>" />
						<?php wp_nonce_field( 'salu_console_request_' . $post_id ); ?>
						<label class="sc-field">
							<span><?php esc_html_e( 'Current status', 'salu-dxbtz' ); ?></span>
							<select name="status">
								<?php foreach ( salu_console_statuses() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<button type="submit" class="sc-btn sc-btn--primary sc-btn--block"><?php esc_html_e( 'Save status', 'salu-dxbtz' ); ?></button>
					</form>
				</section>

				<section class="sc-card">
					<header class="sc-card__head"><h2><?php esc_html_e( 'Product image', 'salu-dxbtz' ); ?></h2></header>
					<?php if ( $image_id && wp_get_attachment_url( $image_id ) ) : ?>
						<a class="sc-thumb" href="<?php echo esc_url( wp_get_attachment_url( $image_id ) ); ?>" target="_blank" rel="noopener">
							<?php echo wp_get_attachment_image( $image_id, 'medium', false, array( 'alt' => esc_attr( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ?: __( 'Product photo sent by the customer', 'salu-dxbtz' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core helper. ?>
						</a>
					<?php else : ?>
						<p class="sc-empty"><?php esc_html_e( 'No photo was attached to this request.', 'salu-dxbtz' ); ?></p>
					<?php endif; ?>
				</section>

				<section class="sc-card sc-card--danger">
					<header class="sc-card__head"><h2><?php esc_html_e( 'Delete request', 'salu-dxbtz' ); ?></h2></header>
					<p class="sc-muted"><?php esc_html_e( 'Removes this request from the list. The photo stays in the Media Library.', 'salu-dxbtz' ); ?></p>
					<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete this quotation request? This cannot be undone.', 'salu-dxbtz' ); ?>">
						<input type="hidden" name="action" value="salu_console_request_delete" />
						<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $post_id ); ?>" />
						<?php wp_nonce_field( 'salu_console_delete_' . $post_id ); ?>
						<button type="submit" class="sc-btn sc-btn--danger sc-btn--block"><?php echo salu_console_icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Delete request', 'salu-dxbtz' ); ?></span></button>
					</form>
				</section>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Page Images: the photo manager for the pages, inside the console.
 */
function salu_console_screen_images() {
	salu_console_require( 'edit_theme_options' );
	?>
	<div class="sc-page sc-embed">
		<?php salu_console_head( __( 'Page Images', 'salu-dxbtz' ) ); ?>
		<?php salu_render_page_images(); ?>
	</div>
	<?php
}

/**
 * Website settings: site name and tagline, and the editable website text.
 */
function salu_console_screen_website() {
	salu_console_require( 'manage_options' );
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'Website Settings', 'salu-dxbtz' ), __( 'The name and short description of the website, and the wording of its pages.', 'salu-dxbtz' ) ); ?>

		<div class="sc-split">
			<section class="sc-card">
				<header class="sc-card__head"><h2><?php esc_html_e( 'Site name and tagline', 'salu-dxbtz' ); ?></h2></header>
				<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="salu_console_save_website" />
					<?php wp_nonce_field( 'salu_console_website' ); ?>
					<label class="sc-field">
						<span><?php esc_html_e( 'Website name', 'salu-dxbtz' ); ?></span>
						<input type="text" name="blogname" maxlength="120" value="<?php echo esc_attr( get_option( 'blogname' ) ); ?>" />
					</label>
					<label class="sc-field">
						<span><?php esc_html_e( 'Short tagline', 'salu-dxbtz' ); ?></span>
						<input type="text" name="blogdescription" maxlength="160" value="<?php echo esc_attr( get_option( 'blogdescription' ) ); ?>" />
					</label>
					<label class="sc-field">
						<span><?php esc_html_e( 'Currency shown with product prices', 'salu-dxbtz' ); ?></span>
						<input type="text" name="salu_currency" maxlength="3" pattern="[A-Za-z]{3}" value="<?php echo esc_attr( (string) get_theme_mod( 'salu_currency', 'TZS' ) ); ?>" />
						<small><?php esc_html_e( 'Three letters, for example TZS or USD.', 'salu-dxbtz' ); ?></small>
					</label>
					<button type="submit" class="sc-btn sc-btn--primary"><?php esc_html_e( 'Save changes', 'salu-dxbtz' ); ?></button>
				</form>
			</section>

			<section class="sc-card">
				<header class="sc-card__head"><h2><?php esc_html_e( 'Website text', 'salu-dxbtz' ); ?></h2></header>
				<p class="sc-muted"><?php esc_html_e( 'Headings, introductions, service descriptions and button wording on the home page and service pages. Changes preview live before you publish.', 'salu-dxbtz' ); ?></p>
				<a class="sc-btn sc-btn--ghost" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=salu_content' ) ); ?>"><?php esc_html_e( 'Edit website text', 'salu-dxbtz' ); ?></a>
			</section>
		</div>
	</div>
	<?php
}

/**
 * Contact information shown on the website and in the footer.
 */
function salu_console_screen_contact() {
	salu_console_require( 'manage_options' );
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'Contact Information', 'salu-dxbtz' ), __( 'Shown in the footer and on the Contact page. Leave a field empty to hide it on the website.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--narrow">
			<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="salu_console_save_contact" />
				<?php wp_nonce_field( 'salu_console_contact' ); ?>
				<label class="sc-field">
					<span><?php esc_html_e( 'Public phone number', 'salu-dxbtz' ); ?></span>
					<input type="text" name="salu_phone" maxlength="40" value="<?php echo esc_attr( salu_option( 'salu_phone', '' ) ); ?>" />
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Public email address', 'salu-dxbtz' ); ?></span>
					<input type="email" name="salu_email" maxlength="150" value="<?php echo esc_attr( salu_option( 'salu_email', '' ) ); ?>" />
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Business address', 'salu-dxbtz' ); ?></span>
					<textarea name="salu_address" rows="3" maxlength="300"><?php echo esc_textarea( salu_option( 'salu_address', '' ) ); ?></textarea>
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Email that receives quotation requests', 'salu-dxbtz' ); ?></span>
					<input type="email" name="salu_notification_email" maxlength="150" value="<?php echo esc_attr( salu_notification_recipient() ); ?>" />
					<small><?php esc_html_e( 'Each new request is emailed here. This address is not shown on the website.', 'salu-dxbtz' ); ?></small>
				</label>
				<button type="submit" class="sc-btn sc-btn--primary"><?php esc_html_e( 'Save changes', 'salu-dxbtz' ); ?></button>
			</form>
		</section>
	</div>
	<?php
}

/**
 * WhatsApp enquiry settings.
 */
function salu_console_screen_whatsapp() {
	salu_console_require( 'manage_options' );
	$number = (string) salu_option( 'salu_whatsapp_number', '' );
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'WhatsApp Settings', 'salu-dxbtz' ), __( 'The WhatsApp button on every page and on the Contact page opens a chat with this number.', 'salu-dxbtz' ) ); ?>

		<div class="sc-split">
			<section class="sc-card">
				<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="salu_console_save_whatsapp" />
					<?php wp_nonce_field( 'salu_console_whatsapp' ); ?>
					<label class="sc-field">
						<span><?php esc_html_e( 'WhatsApp number', 'salu-dxbtz' ); ?></span>
						<input type="text" name="salu_whatsapp_number" inputmode="numeric" maxlength="20" value="<?php echo esc_attr( $number ); ?>" placeholder="255620224372" />
						<small><?php esc_html_e( 'Country code and digits only, no + or spaces. Leave empty to hide the WhatsApp buttons.', 'salu-dxbtz' ); ?></small>
					</label>
					<button type="submit" class="sc-btn sc-btn--primary"><?php esc_html_e( 'Save changes', 'salu-dxbtz' ); ?></button>
				</form>
			</section>

			<section class="sc-card">
				<header class="sc-card__head"><h2><?php esc_html_e( 'Check the link', 'salu-dxbtz' ); ?></h2></header>
				<?php if ( '' !== $number ) : ?>
					<p class="sc-muted"><?php esc_html_e( 'This is what visitors open when they tap WhatsApp:', 'salu-dxbtz' ); ?></p>
					<p class="sc-mono sc-wrap"><?php echo esc_html( 'https://wa.me/' . $number ); ?></p>
					<a class="sc-btn sc-btn--ghost" href="<?php echo esc_url( 'https://wa.me/' . $number ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open in WhatsApp', 'salu-dxbtz' ); ?></a>
				<?php else : ?>
					<p class="sc-empty"><?php esc_html_e( 'No number saved. The WhatsApp buttons are hidden on the website.', 'salu-dxbtz' ); ?></p>
				<?php endif; ?>
			</section>
		</div>
	</div>
	<?php
}

/**
 * Search engine settings: default description and whether search engines may index the site.
 */
function salu_console_screen_seo() {
	salu_console_require( 'manage_options' );
	$description = (string) get_theme_mod( 'salu_seo_description', '' );
	$indexable   = '1' === (string) get_option( 'blog_public', '1' );
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'SEO Settings', 'salu-dxbtz' ), __( 'Helps search engines describe the website. Each page keeps its own title and description where one is set.', 'salu-dxbtz' ) ); ?>

		<div class="sc-split">
			<section class="sc-card">
				<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="salu_console_save_seo" />
					<?php wp_nonce_field( 'salu_console_seo' ); ?>
					<label class="sc-field">
						<span><?php esc_html_e( 'Default description (shown in Google results)', 'salu-dxbtz' ); ?></span>
						<textarea name="salu_seo_description" rows="4" maxlength="160" id="sc-seo-desc"><?php echo esc_textarea( $description ); ?></textarea>
						<small><span id="sc-seo-count"><?php echo esc_html( (string) mb_strlen( $description ) ); ?></span> / 160 <?php esc_html_e( 'characters (about 155 is best)', 'salu-dxbtz' ); ?></small>
					</label>
					<label class="sc-toggle">
						<input type="checkbox" name="blog_public" value="1" <?php checked( $indexable ); ?> />
						<span>
							<strong><?php esc_html_e( 'Allow search engines to list the website', 'salu-dxbtz' ); ?></strong>
							<small><?php esc_html_e( 'Turn off only while the site is being built. Keep it on for the live website.', 'salu-dxbtz' ); ?></small>
						</span>
					</label>
					<button type="submit" class="sc-btn sc-btn--primary"><?php esc_html_e( 'Save changes', 'salu-dxbtz' ); ?></button>
				</form>
			</section>

			<section class="sc-card">
				<header class="sc-card__head"><h2><?php esc_html_e( 'Search engine status', 'salu-dxbtz' ); ?></h2></header>
				<ul class="sc-checklist">
					<li class="<?php echo $indexable ? 'is-ok' : 'is-warn'; ?>"><?php echo $indexable ? esc_html__( 'Search engines are allowed to list the site.', 'salu-dxbtz' ) : esc_html__( 'Search engines are blocked from listing the site.', 'salu-dxbtz' ); ?></li>
					<li class="<?php echo '' !== $description ? 'is-ok' : 'is-warn'; ?>"><?php echo '' !== $description ? esc_html__( 'Default description is set.', 'salu-dxbtz' ) : esc_html__( 'No default description yet.', 'salu-dxbtz' ); ?></li>
					<li class="is-ok"><?php esc_html_e( 'Sitemap is generated automatically by WordPress.', 'salu-dxbtz' ); ?></li>
				</ul>
				<a class="sc-btn sc-btn--ghost" href="<?php echo esc_url( home_url( '/wp-sitemap.xml' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View sitemap', 'salu-dxbtz' ); ?></a>
			</section>
		</div>
	</div>
	<?php
}

/**
 * Users and what each role can do.
 */
function salu_console_screen_users() {
	salu_console_require( 'list_users' );

	$users = get_users(
		array(
			'number'  => 200,
			'orderby' => 'display_name',
		)
	);
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'Users & Permissions', 'salu-dxbtz' ), __( 'Who can sign in to manage the website, and what each person is allowed to do.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--flush">
			<header class="sc-card__head sc-card__head--pad">
				<h2><?php echo esc_html( sprintf( /* translators: %d: number of users. */ _n( '%d user', '%d users', count( $users ), 'salu-dxbtz' ), count( $users ) ) ); ?></h2>
				<?php if ( current_user_can( 'create_users' ) ) : ?>
					<a class="sc-btn sc-btn--primary" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php echo salu_console_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Add user', 'salu-dxbtz' ); ?></span></a>
				<?php endif; ?>
			</header>
			<div class="sc-table-wrap">
				<table class="sc-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Name', 'salu-dxbtz' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Email', 'salu-dxbtz' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Role', 'salu-dxbtz' ); ?></th>
							<th scope="col" class="sc-col-actions"><?php esc_html_e( 'Actions', 'salu-dxbtz' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $users as $user ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $user->display_name ); ?></strong><span class="sc-muted sc-block"><?php echo esc_html( $user->user_login ); ?></span></td>
								<td><?php echo esc_html( $user->user_email ); ?></td>
								<td><span class="sc-tag"><?php echo esc_html( $user->roles ? translate_user_role( $user->roles[0] ) : '—' ); ?></span></td>
								<td class="sc-col-actions">
									<?php if ( current_user_can( 'edit_user', $user->ID ) ) : ?>
										<a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?php echo esc_url( add_query_arg( 'user_id', $user->ID, admin_url( 'user-edit.php' ) ) ); ?>"><?php esc_html_e( 'Edit', 'salu-dxbtz' ); ?></a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>

		<section class="sc-roles">
			<article class="sc-card">
				<h2><?php esc_html_e( 'Administrator', 'salu-dxbtz' ); ?></h2>
				<p class="sc-muted"><?php esc_html_e( 'Everything: settings, contact details, users and all content.', 'salu-dxbtz' ); ?></p>
			</article>
			<article class="sc-card">
				<h2><?php esc_html_e( 'Editor', 'salu-dxbtz' ); ?></h2>
				<p class="sc-muted"><?php esc_html_e( 'Pages, photos and quotation requests. Cannot change settings or users.', 'salu-dxbtz' ); ?></p>
			</article>
		</section>
	</div>
	<?php
}

/* ------------------------------------------------------------------------------------
 * Form handlers (admin-post.php). Each one checks the nonce and the capability.
 * ---------------------------------------------------------------------------------- */

/**
 * Sends the user back to a console screen with a feedback code.
 *
 * @param string $page   Screen slug.
 * @param string $notice Notice code.
 * @param array  $args   Extra arguments.
 */
function salu_console_back( $page, $notice, array $args = array() ) {
	wp_safe_redirect( salu_console_url( $page, array_merge( $args, array( 'salu_notice' => $notice ) ) ) );
	exit;
}

/**
 * Changes the status of a quotation request.
 */
function salu_console_handle_request_status() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
	check_admin_referer( 'salu_console_request_' . $id );

	$post = get_post( $id );
	if ( ! $post || SALU_REQUEST_POST_TYPE !== $post->post_type ) {
		salu_console_back( 'salu-requests', 'not_found' );
	}

	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( ! isset( salu_console_statuses()[ $status ] ) ) {
		salu_console_back( 'salu-requests', 'invalid_status', array( 'request' => $id ) );
	}

	update_post_meta( $id, '_salu_status', $status );
	salu_console_back( 'salu-requests', 'status_saved', array( 'request' => $id ) );
}
add_action( 'admin_post_salu_console_request_status', 'salu_console_handle_request_status' );

/**
 * Deletes a quotation request after the confirmation dialog.
 */
function salu_console_handle_request_delete() {
	salu_console_require( 'edit_pages' );
	$id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
	check_admin_referer( 'salu_console_delete_' . $id );

	$post = get_post( $id );
	if ( ! $post || SALU_REQUEST_POST_TYPE !== $post->post_type ) {
		salu_console_back( 'salu-requests', 'not_found' );
	}

	wp_delete_post( $id, true );
	salu_console_back( 'salu-requests', 'request_deleted' );
}
add_action( 'admin_post_salu_console_request_delete', 'salu_console_handle_request_delete' );

/**
 * Saves the site name and tagline.
 */
function salu_console_handle_website() {
	salu_console_require( 'manage_options' );
	check_admin_referer( 'salu_console_website' );

	$currency = isset( $_POST['salu_currency'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['salu_currency'] ) ) ) : '';
	if ( ! preg_match( '/^[A-Z]{3}$/', $currency ) ) {
		salu_console_back( 'salu-website', 'invalid_currency' );
	}

	update_option( 'blogname', isset( $_POST['blogname'] ) ? sanitize_text_field( wp_unslash( $_POST['blogname'] ) ) : '' );
	update_option( 'blogdescription', isset( $_POST['blogdescription'] ) ? sanitize_text_field( wp_unslash( $_POST['blogdescription'] ) ) : '' );
	set_theme_mod( 'salu_currency', $currency );
	salu_console_back( 'salu-website', 'saved' );
}
add_action( 'admin_post_salu_console_save_website', 'salu_console_handle_website' );

/**
 * Saves the contact details. Email fields must be valid or nothing is saved.
 */
function salu_console_handle_contact() {
	salu_console_require( 'manage_options' );
	check_admin_referer( 'salu_console_contact' );

	$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
	$text = static function ( $key ) use ( $post ) {
		return isset( $post[ $key ] ) && is_string( $post[ $key ] ) ? sanitize_text_field( $post[ $key ] ) : '';
	};

	$email        = isset( $post['salu_email'] ) ? sanitize_email( $post['salu_email'] ) : '';
	$notification = isset( $post['salu_notification_email'] ) ? sanitize_email( $post['salu_notification_email'] ) : '';
	$raw_email    = isset( $post['salu_email'] ) ? (string) $post['salu_email'] : '';
	$raw_notify   = isset( $post['salu_notification_email'] ) ? (string) $post['salu_notification_email'] : '';

	if ( ( '' !== $raw_email && ! is_email( $email ) ) || ( '' !== $raw_notify && ! is_email( $notification ) ) ) {
		salu_console_back( 'salu-contact', 'invalid_email' );
	}

	set_theme_mod( 'salu_phone', $text( 'salu_phone' ) );
	set_theme_mod( 'salu_email', $email );
	set_theme_mod( 'salu_address', isset( $post['salu_address'] ) && is_string( $post['salu_address'] ) ? sanitize_textarea_field( $post['salu_address'] ) : '' );
	set_theme_mod( 'salu_notification_email', $notification );
	salu_console_back( 'salu-contact', 'saved' );
}
add_action( 'admin_post_salu_console_save_contact', 'salu_console_handle_contact' );

/**
 * Saves the WhatsApp number (digits only).
 */
function salu_console_handle_whatsapp() {
	salu_console_require( 'manage_options' );
	check_admin_referer( 'salu_console_whatsapp' );

	$number = isset( $_POST['salu_whatsapp_number'] ) ? salu_sanitize_digits( wp_unslash( $_POST['salu_whatsapp_number'] ) ) : '';
	set_theme_mod( 'salu_whatsapp_number', $number );
	salu_console_back( 'salu-whatsapp', 'saved' );
}
add_action( 'admin_post_salu_console_save_whatsapp', 'salu_console_handle_whatsapp' );

/**
 * Saves the search engine description and the indexing switch.
 */
function salu_console_handle_seo() {
	salu_console_require( 'manage_options' );
	check_admin_referer( 'salu_console_seo' );

	$description = isset( $_POST['salu_seo_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['salu_seo_description'] ) ) : '';
	set_theme_mod( 'salu_seo_description', mb_substr( $description, 0, 160 ) );
	update_option( 'blog_public', isset( $_POST['blog_public'] ) ? '1' : '0' );
	salu_console_back( 'salu-seo', 'saved' );
}
add_action( 'admin_post_salu_console_save_seo', 'salu_console_handle_seo' );
