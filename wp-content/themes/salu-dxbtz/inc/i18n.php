<?php
/**
 * Languages: English (default), Kiswahili (sw) and French (fr).
 *
 * Every public address starts with its language: /en/about/, /sw/about/, /fr/about/.
 * The language is read from the address, so each page has its own URL that search
 * engines can index (hreflang is output in seo.php). A visitor who opens an address
 * without a prefix is sent to the language they chose before (cookie), else English.
 *
 * Interface strings come from languages/salu-dxbtz-<locale>.mo (built from the
 * dictionaries in languages/dictionaries/). Business content (product text and
 * website text) is stored per language by the admin; see inc/i18n-content.php.
 *
 * Logged-in administrators choose their own console language (user setting).
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Language chosen when nothing else applies. */
const SALU_DEFAULT_LANG = 'en';

/** Cookie that remembers the visitor's language between visits. */
const SALU_LANG_COOKIE = 'salu_lang';

/**
 * Supported languages.
 *
 * @return array<string,array{locale:string,label:string,flag:string}>
 */
function salu_lang_catalog() {
	return array(
		'en' => array(
			'locale' => 'en_US',
			'label'  => 'English',
			'flag'   => "\u{1F1EC}\u{1F1E7}",
		),
		'sw' => array(
			'locale' => 'sw_TZ',
			'label'  => 'Kiswahili',
			'flag'   => "\u{1F1F9}\u{1F1FF}",
		),
		'fr' => array(
			'locale' => 'fr_FR',
			'label'  => 'Français',
			'flag'   => "\u{1F1EB}\u{1F1F7}",
		),
	);
}

/**
 * Whether a code is a supported language.
 *
 * @param string $code Language code.
 * @return bool
 */
function salu_lang_valid( $code ) {
	return is_string( $code ) && isset( salu_lang_catalog()[ $code ] );
}

/**
 * Path of the site relative to the domain, without a trailing slash ('' at the root).
 *
 * @return string
 */
function salu_home_path() {
	$path = (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH );
	return rtrim( $path, '/' );
}

/**
 * The request path relative to the site, starting with '/', without the query string.
 *
 * @return string
 */
function salu_request_rel_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- parsed, never output.
	$path = (string) wp_parse_url( (string) $uri, PHP_URL_PATH );
	$home = salu_home_path();
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	return '' === $path ? '/' : $path;
}

/**
 * Reads the language from the address (for example /sw/products/ gives 'sw').
 *
 * @return string Language code, or '' when the address has no language prefix.
 */
function salu_lang_from_address() {
	if ( preg_match( '#^/(en|sw|fr)(?:/|$)#', salu_request_rel_path(), $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * The language of the current request. Administrators see the console in their own
 * chosen language.
 *
 * @return string en, sw or fr.
 */
function salu_current_lang() {
	if ( is_admin() && ! salu_is_public_admin_request() ) {
		return salu_admin_lang();
	}
	$lang = isset( $GLOBALS['salu_lang'] ) ? (string) $GLOBALS['salu_lang'] : '';
	return salu_lang_valid( $lang ) ? $lang : SALU_DEFAULT_LANG;
}

/**
 * The console language chosen by the current administrator.
 *
 * @return string
 */
function salu_admin_lang() {
	$lang = (string) get_user_meta( get_current_user_id(), 'salu_admin_lang', true );
	return salu_lang_valid( $lang ) ? $lang : SALU_DEFAULT_LANG;
}

/**
 * Sets the request language from the address and remembers it in a cookie.
 */
function salu_lang_bootstrap() {
	$lang = salu_lang_from_address();
	// Visitors who submit a form (admin-post.php, admin-ajax.php) keep the language they read in.
	if ( '' === $lang && salu_is_public_admin_request() ) {
		$lang = salu_preferred_lang();
	}
	$GLOBALS['salu_lang'] = $lang;
}

/**
 * Form submissions and AJAX calls from visitors go through WordPress admin files. They are
 * not console actions, so they use the visitor's language, not the administrator's.
 *
 * @return bool
 */
function salu_is_public_admin_request() {
	if ( ! is_admin() ) {
		return false;
	}
	$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared, never output.
	if ( 'admin-post.php' !== $script && 'admin-ajax.php' !== $script ) {
		return false;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, picks the language.
	return 0 !== strpos( $action, 'salu_console' );
}
add_action( 'init', 'salu_lang_bootstrap', 0 );

/**
 * Sends the right locale to WordPress for this request.
 *
 * @param string $locale Locale WordPress would use.
 * @return string
 */
function salu_lang_determine_locale( $locale ) {
	$lang = salu_current_lang();
	$catalog = salu_lang_catalog();
	return isset( $catalog[ $lang ] ) ? $catalog[ $lang ]['locale'] : $locale;
}
add_filter( 'locale', 'salu_lang_determine_locale', 20 );

/**
 * Loads the interface translation for the current locale. Runs on every request,
 * so a change of language takes effect at once.
 */
function salu_load_translations() {
	$locale = get_locale();
	unload_textdomain( 'salu-dxbtz' );
	$file = get_template_directory() . '/languages/salu-dxbtz-' . $locale . '.mo';
	if ( 'en_US' !== $locale && file_exists( $file ) ) {
		load_textdomain( 'salu-dxbtz', $file, $locale );
	}
}

/**
 * Applies the language of this request. WordPress fixes the locale before the language
 * prefix is read, so it is switched here, then the theme's translations are loaded.
 */
function salu_apply_locale() {
	salu_load_translations();
}
add_action( 'init', 'salu_apply_locale', 1 );
add_action( 'admin_init', 'salu_apply_locale', 1 );

/**
 * Whether an address belongs to the website's pages (and so takes a language prefix).
 * WordPress's own endpoints, feeds and the sitemap and robots files do not.
 *
 * @param string $rel Path relative to the site.
 * @return bool
 */
function salu_lang_is_page_path( $rel ) {
	$rel = ltrim( $rel, '/' );
	return ! preg_match( '#^(wp-|sitemap|robots\.txt|feed|xmlrpc\.php|favicon)#i', $rel );
}

/**
 * Inserts the language prefix into every internal page address built by WordPress
 * (permalinks, home page links, menu links), on the website side only.
 *
 * @param string $url  Address WordPress built.
 * @param string $path Path that was requested.
 * @return string
 */
function salu_lang_home_url( $url, $path = '', $scheme = null, $blog_id = null ) {
	// A call with no path is WordPress reading the install location (for example when it
	// builds its rewrite rules), so it is left as it is.
	$console_call = is_admin() && ! salu_is_public_admin_request();
	if ( '' === (string) $path || $console_call || ( wp_doing_ajax() && ! salu_is_public_admin_request() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $url;
	}
	$base = untrailingslashit( (string) get_option( 'home' ) );
	if ( '' === $base || 0 !== strpos( (string) $url, $base ) ) {
		return $url;
	}
	$rest = substr( (string) $url, strlen( $base ) );
	$rel  = ltrim( $rest, '/' );
	if ( ! salu_lang_is_page_path( $rel ) || preg_match( '~^(en|sw|fr)(?:[/?#]|$)~', $rel ) ) {
		return $url;
	}
	$lang = salu_current_lang();
	if ( '' === $rest || '/' === $rest ) {
		return $base . '/' . $lang . '/';
	}
	if ( '?' === $rest[0] || '#' === $rest[0] ) {
		return $base . '/' . $lang . '/' . $rest;
	}
	return $base . '/' . $lang . $rest;
}
add_filter( 'home_url', 'salu_lang_home_url', 20, 4 );

/**
 * Adds the language prefix to every public rewrite rule. The original rules stay, so an
 * address without a prefix still resolves and is then redirected (see below).
 *
 * @param array $rules WordPress rewrite rules.
 * @return array
 */
function salu_lang_rewrite_rules( $rules ) {
	$prefixed = array(
		'^(en|sw|fr)/?$' => 'index.php?salu_lang=$matches[1]',
	);
	foreach ( $rules as $pattern => $target ) {
		// WordPress stores most keys without the leading ^, so both forms are handled.
		$body = 0 === strpos( $pattern, '^' ) ? substr( $pattern, 1 ) : $pattern;
		if ( '' === $body || '$' === $body || ! salu_lang_is_page_path( $body ) ) {
			continue;
		}
		$new_pattern = '^(en|sw|fr)/' . $body;
		// Every $matches[n] moves one place, because the language is now group 1.
		$new_target = preg_replace_callback(
			'/\$matches\[(\d+)\]/',
			static function ( $m ) {
				return '$matches[' . ( (int) $m[1] + 1 ) . ']';
			},
			(string) $target
		);
		if ( 0 !== strpos( $new_target, 'index.php?' ) ) {
			continue;
		}
		$query = substr( $new_target, strlen( 'index.php?' ) );
		$new_target = 'index.php?salu_lang=$matches[1]' . ( '' !== $query ? '&' . $query : '' );
		$prefixed[ $new_pattern ] = $new_target;
	}
	return $prefixed + $rules;
}
add_filter( 'rewrite_rules_array', 'salu_lang_rewrite_rules' );

/**
 * Registers the language query variable.
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function salu_lang_query_vars( $vars ) {
	$vars[] = 'salu_lang';
	return $vars;
}
add_filter( 'query_vars', 'salu_lang_query_vars' );

/**
 * Language the visitor chose before (cookie), or English.
 *
 * @return string
 */
function salu_preferred_lang() {
	$cookie = isset( $_COOKIE[ SALU_LANG_COOKIE ] ) ? sanitize_key( wp_unslash( $_COOKIE[ SALU_LANG_COOKIE ] ) ) : '';
	return salu_lang_valid( $cookie ) ? $cookie : SALU_DEFAULT_LANG;
}

/**
 * Website pages: sends addresses without a language prefix to the visitor's language,
 * and remembers the language in a cookie. Only public GET requests are redirected.
 */
function salu_lang_redirect_and_remember() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
		return;
	}
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	$rel = salu_request_rel_path();
	if ( ! salu_lang_is_page_path( $rel ) ) {
		return;
	}

	$from_address = salu_lang_from_address();
	if ( '' !== $from_address ) {
		if ( ! headers_sent() ) {
			setcookie( SALU_LANG_COOKIE, $from_address, time() + YEAR_IN_SECONDS, '/', '', is_ssl(), false );
		}
		return;
	}

	$target_lang = salu_preferred_lang();
	$query       = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- used in a safe redirect.
	$target      = salu_lang_switch_url( $target_lang, $rel );
	if ( '' !== $query ) {
		$target = add_query_arg( array(), $target ) . ( false === strpos( $target, '?' ) ? '?' : '&' ) . $query;
	}
	wp_safe_redirect( $target, 302 );
	exit;
}
add_action( 'template_redirect', 'salu_lang_redirect_and_remember', 0 );

/**
 * Address of the same page in another language. The page path stays the same, so the
 * visitor lands on the equivalent page, not the home page.
 *
 * @param string      $lang Target language.
 * @param string|null $rel  Path relative to the site (default: the current page).
 * @return string Full address.
 */
function salu_lang_switch_url( $lang, $rel = null ) {
	if ( null === $rel ) {
		$rel = salu_request_rel_path();
	}
	$rel = preg_replace( '#^/(en|sw|fr)(?=/|$)#', '', $rel );
	if ( '' === $rel ) {
		$rel = '/';
	}
	$base = untrailingslashit( (string) get_option( 'home' ) );
	if ( '/' === $rel ) {
		return $base . '/' . $lang . '/';
	}
	return $base . '/' . $lang . $rel;
}

/**
 * The language switcher: a list of links, each opening the same page in another language.
 * The current language is marked for screen readers.
 *
 * @param string $context Where it is shown (used for the CSS class).
 */
function salu_render_language_switcher() {
	$current = salu_current_lang();
	$catalog = salu_lang_catalog();
	?>
	<div class="lang-menu" data-lang-menu>
		<button type="button" class="lang-menu__toggle" aria-expanded="false" aria-controls="salu-lang-panel">
			<svg class="lang-menu__globe" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
				<circle cx="12" cy="12" r="9.25"/>
				<path d="M2.75 12h18.5"/>
				<path d="M12 2.75c2.6 2.6 3.9 5.85 3.9 9.25s-1.3 6.65-3.9 9.25c-2.6-2.6-3.9-5.85-3.9-9.25s1.3-6.65 3.9-9.25z"/>
			</svg>
			<span class="lang-menu__code"><?php echo esc_html( strtoupper( $current ) ); ?></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Choose language', 'salu-dxbtz' ); ?></span>
		</button>
		<ul class="lang-menu__panel" id="salu-lang-panel" aria-label="<?php esc_attr_e( 'Language', 'salu-dxbtz' ); ?>">
			<?php foreach ( $catalog as $code => $lang ) : ?>
				<?php $is_current = ( $code === $current ); ?>
				<li>
					<a href="<?php echo esc_url( salu_lang_switch_url( $code ) ); ?>" hreflang="<?php echo esc_attr( $code ); ?>" lang="<?php echo esc_attr( $code ); ?>" class="lang-menu__option<?php echo $is_current ? ' is-current' : ''; ?>"<?php echo $is_current ? ' aria-current="true"' : ''; ?>>
						<span class="lang-menu__flag" aria-hidden="true"><?php echo esc_html( $lang['flag'] ); ?></span>
						<span class="lang-menu__name"><?php echo esc_html( $lang['label'] ); ?></span>
						<span class="lang-menu__tick" aria-hidden="true">&#10003;</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * Language choice in the console sidebar (per administrator).
 */
function salu_console_save_admin_lang() {
	if ( ! is_user_logged_in() || ! isset( $_POST['salu_admin_lang'] ) ) {
		return;
	}
	if ( ! isset( $_POST['salu_admin_lang_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['salu_admin_lang_nonce'] ) ), 'salu_admin_lang' ) ) {
		return;
	}
	$lang = sanitize_key( wp_unslash( $_POST['salu_admin_lang'] ) );
	if ( salu_lang_valid( $lang ) ) {
		update_user_meta( get_current_user_id(), 'salu_admin_lang', $lang );
	}
	wp_safe_redirect( remove_query_arg( array( 'salu_notice' ), wp_get_referer() ?: admin_url( 'admin.php?page=salu-console' ) ) );
	exit;
}
add_action( 'admin_init', 'salu_console_save_admin_lang' );

/**
 * Menu and breadcrumb labels for pages whose English title is not the same words as the
 * label shown (for example "Electronics" for the page "Electronics & Technology").
 *
 * @return array<string,string> Page slug => label in the current language.
 */
function salu_nav_slug_labels() {
	return array(
		'electronics-technology'            => __( 'Electronics', 'salu-dxbtz' ),
		'wholesale-business-procurement'    => __( 'Wholesale', 'salu-dxbtz' ),
		'industrial-automotive-spare-parts' => __( 'Industrial & Automotive', 'salu-dxbtz' ),
		'customer-views'                    => __( 'Customer Reviews', 'salu-dxbtz' ),
	);
}

/**
 * Label of a page in the current language: its translated title when one exists, else the
 * title it has (the English title when nothing is translated).
 *
 * @param WP_Post|int|null $post Page (default: the current one).
 * @return string
 */
function salu_page_label( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$title = get_the_title( $post );
	if ( 'en' === salu_current_lang() || 'page' !== $post->post_type ) {
		return $title;
	}
	$by_slug = salu_nav_slug_labels();
	if ( isset( $by_slug[ $post->post_name ] ) ) {
		return $by_slug[ $post->post_name ];
	}
	return __( $title, 'salu-dxbtz' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- only known labels exist in the file.
}

/**
 * Navigation labels in Kiswahili and French. Menu items that use a page title
 * (About, Contact, Customer Reviews, ...) take the translated text of that title. The
 * English menu is left exactly as the admin set it.
 *
 * @param object[] $items Menu items.
 * @return object[]
 */
function salu_lang_nav_labels( $items ) {
	if ( is_admin() || 'en' === salu_current_lang() ) {
		return $items;
	}
	$by_slug = salu_nav_slug_labels();
	foreach ( $items as $item ) {
		$slug = '';
		if ( 'page' === $item->object && ! empty( $item->object_id ) ) {
			$slug = (string) get_post_field( 'post_name', (int) $item->object_id );
		}
		if ( '' !== $slug && isset( $by_slug[ $slug ] ) ) {
			$item->title = $by_slug[ $slug ];
			continue;
		}
		// Otherwise translate the label itself when it is a known interface word.
		$item->title = __( $item->title, 'salu-dxbtz' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- only known labels exist in the file.
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'salu_lang_nav_labels' );

/**
 * Messages used by the theme's scripts (validation, photo pickers), in the current language.
 * The scripts fall back to English when this object is missing.
 *
 * @return array<string,string>
 */
function salu_js_strings() {
	return array(
		'required'          => __( 'This field is required.', 'salu-dxbtz' ),
		'nameError'         => __( 'Please enter your name (at least 2 characters).', 'salu-dxbtz' ),
		'emailError'        => __( 'Please enter a valid email address.', 'salu-dxbtz' ),
		'subjectError'      => __( 'Please enter a subject (at least 3 characters).', 'salu-dxbtz' ),
		'messageError'      => __( 'Please write your review in at least 10 characters.', 'salu-dxbtz' ),
		'tooLong'           => __( 'Please use no more than %d characters.', 'salu-dxbtz' ),
		'fileTooLarge'      => __( 'File is larger than the allowed size.', 'salu-dxbtz' ),
		'photoLimitOne'     => __( 'This section holds up to %d photo.', 'salu-dxbtz' ),
		'photoLimitMany'    => __( 'This section holds up to %d photos.', 'salu-dxbtz' ),
		'photoDuplicate'    => __( 'That photo is already in this section.', 'salu-dxbtz' ),
		'replacePhoto'      => __( 'Replace this photo', 'salu-dxbtz' ),
		'choosePhotos'      => __( 'Choose photos', 'salu-dxbtz' ),
		'useThisPhoto'      => __( 'Use this photo', 'salu-dxbtz' ),
		'useThesePhotos'    => __( 'Use these photos', 'salu-dxbtz' ),
		'chooseSharingImage' => __( 'Choose sharing image', 'salu-dxbtz' ),
		'useThisImage'      => __( 'Use this image', 'salu-dxbtz' ),
	);
}

/**
 * The address of one page in every language, whatever language the given address is in.
 *
 * @param string $url Any address of the page.
 * @return array<string,string> Language code => address.
 */
function salu_lang_alternates( $url ) {
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	$home = salu_home_path();
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	$path = preg_replace( '#^/(en|sw|fr)(?=/|$)#', '', $path );
	$path = '' === $path ? '/' : $path;

	$out = array();
	foreach ( array_keys( salu_lang_catalog() ) as $code ) {
		$out[ $code ] = salu_lang_switch_url( $code, $path );
	}
	return $out;
}

/**
 * The home page of a language (/en/, /sw/, /fr/) is the site's home page. The language is
 * already known from the address, so a query holding only that language is treated as the
 * plain home page; otherwise WordPress would show the blog list instead.
 *
 * @param array $query_vars Query variables WordPress parsed from the address.
 * @return array
 */
function salu_lang_home_request( $query_vars ) {
	if ( isset( $query_vars['salu_lang'] ) && array_keys( $query_vars ) === array( 'salu_lang' ) ) {
		unset( $query_vars['salu_lang'] );
	}
	return $query_vars;
}
add_filter( 'request', 'salu_lang_home_request' );
