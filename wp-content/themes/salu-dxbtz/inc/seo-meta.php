<?php
/**
 * Per-page and per-product SEO fields: storage, validation, the page editor meta box,
 * and the recommendations shown under the fields.
 *
 * Empty fields fall back to the defaults below (pages) or to the product's own name,
 * description and photos. Nothing here invents business facts.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SALU_SEO_TITLE_WARN       = 60;
const SALU_SEO_DESCRIPTION_MIN  = 70;
const SALU_SEO_DESCRIPTION_WARN = 160;

/**
 * Meta keys used for SEO fields on pages and products.
 *
 * @return array<string,string> Field name => post meta key.
 */
function salu_seo_meta_keys() {
	return array(
		'title'          => '_salu_seo_title',
		'description'    => '_salu_seo_description',
		'keyword'        => '_salu_seo_keyword',
		'canonical'      => '_salu_seo_canonical',
		'og_title'       => '_salu_seo_og_title',
		'og_description' => '_salu_seo_og_description',
		'og_image'       => '_salu_seo_og_image',
		'noindex'        => '_salu_seo_noindex',
	);
}

/**
 * Default titles and descriptions for the public pages, by page slug. Used until an
 * administrator writes their own. Each description is different from the others.
 *
 * @return array<string,array{title:string,description:string}>
 */
function salu_seo_page_defaults() {
	return array(
		'about'                             => array(
			'title'       => __( 'About SALU DXBTZ | Sourcing Partner for Business Buyers', 'salu-dxbtz' ),
			'description' => __( 'Learn who SALU DXBTZ is, how we source spare parts, electronics and wholesale supplies, and how we work with business customers.', 'salu-dxbtz' ),
		),
		'contact'                           => array(
			'title'       => __( 'Contact SALU DXBTZ | Request a Quotation', 'salu-dxbtz' ),
			'description' => __( 'Contact SALU DXBTZ to request a quotation for spare parts, electronics or wholesale supplies. Send part numbers or photos for a faster reply.', 'salu-dxbtz' ),
		),
		'customer-views'                    => array(
			'title'       => __( 'Customer Reviews | SALU DXBTZ', 'salu-dxbtz' ),
			'description' => __( 'Read what business customers say about SALU DXBTZ, and share your own review of our products and service.', 'salu-dxbtz' ),
		),
		'industrial-automotive-spare-parts' => array(
			'title'       => __( 'Industrial and Automotive Spare Parts | SALU DXBTZ', 'salu-dxbtz' ),
			'description' => __( 'Industrial and automotive spare parts sourced to your specification or sample: machinery, drivetrain, brake, filter and electrical parts.', 'salu-dxbtz' ),
		),
		'electronics-technology'            => array(
			'title'       => __( 'Electronics and Technology Products | SALU DXBTZ', 'salu-dxbtz' ),
			'description' => __( 'Electronic components, connectors, power modules and test equipment for engineering and production teams. Browse prices and request a quote.', 'salu-dxbtz' ),
		),
		'wholesale-business-procurement'    => array(
			'title'       => __( 'Wholesale and Business Procurement | SALU DXBTZ', 'salu-dxbtz' ),
			'description' => __( 'Bulk supply and recurring replenishment across several product categories under one business account. Request a wholesale quotation.', 'salu-dxbtz' ),
		),
	);
}

/**
 * Returns the default title and description for a page, or empty strings.
 *
 * @param WP_Post|null $post Post.
 * @return array{title:string,description:string}
 */
function salu_seo_page_default( $post ) {
	$empty = array(
		'title'       => '',
		'description' => '',
	);
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return $empty;
	}
	$defaults = salu_seo_page_defaults();
	return $defaults[ $post->post_name ] ?? $empty;
}

/**
 * Reads the SEO fields of a page or product. Every key is present; missing values are ''.
 *
 * @param int $post_id Post ID.
 * @return array<string,string|int|bool>
 */
function salu_seo_get( $post_id ) {
	$values = array();
	foreach ( salu_seo_meta_keys() as $field => $key ) {
		$value = get_post_meta( (int) $post_id, $key, true );
		if ( 'og_image' === $field ) {
			$values[ $field ] = (int) $value;
		} elseif ( 'noindex' === $field ) {
			$values[ $field ] = (bool) $value;
		} else {
			$values[ $field ] = (string) $value;
		}
	}
	return $values;
}

/**
 * Cleans the SEO fields typed in an admin form. Returns the cleaned values, keyed like
 * salu_seo_meta_keys(). Length is limited, the canonical must point at this site, and
 * the social image must be an image in the Media Library.
 *
 * @param array $raw Raw values (already unslashed), using the same keys.
 * @return array<string,string|int|bool>
 */
function salu_seo_sanitize( array $raw ) {
	$text = static function ( $key, $max ) use ( $raw ) {
		$value = isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
		return mb_substr( trim( $value ), 0, $max );
	};

	$canonical = '';
	if ( ! empty( $raw['canonical'] ) && is_string( $raw['canonical'] ) ) {
		$url  = esc_url_raw( trim( $raw['canonical'] ) );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( '' !== $url && $host && strtolower( $host ) === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) ) {
			$canonical = $url;
		}
	}

	$image = isset( $raw['og_image'] ) ? absint( $raw['og_image'] ) : 0;
	if ( $image && ! wp_attachment_is_image( $image ) ) {
		$image = 0;
	}

	return array(
		'title'          => $text( 'title', 200 ),
		'description'    => $text( 'description', 300 ),
		'keyword'        => $text( 'keyword', 80 ),
		'canonical'      => $canonical,
		'og_title'       => $text( 'og_title', 200 ),
		'og_description' => $text( 'og_description', 300 ),
		'og_image'       => $image,
		'noindex'        => ! empty( $raw['noindex'] ),
	);
}

/**
 * Saves the SEO fields for a post. Empty values remove the stored value.
 *
 * @param int   $post_id Post ID.
 * @param array $raw     Raw values from the form.
 */
function salu_seo_save( $post_id, array $raw ) {
	$clean = salu_seo_sanitize( $raw );
	foreach ( salu_seo_meta_keys() as $field => $key ) {
		$value = $clean[ $field ];
		if ( '' === $value || 0 === $value || false === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}

/**
 * Checks the SEO fields and returns plain-language recommendations. An empty list means
 * nothing to fix.
 *
 * @param array       $seo   Values from salu_seo_get() (or the form, sanitised).
 * @param string      $title Title that will be used (the SEO title, or the default).
 * @param string      $desc  Description that will be used.
 * @param bool        $image Whether a social sharing image will be available.
 * @return string[]
 */
function salu_seo_recommendations( array $seo, $title, $desc, $image ) {
	$tips = array();

	if ( '' === trim( (string) $title ) ) {
		$tips[] = __( 'Add an SEO title. Search results show it as the main blue link.', 'salu-dxbtz' );
	} elseif ( mb_strlen( $title ) > SALU_SEO_TITLE_WARN ) {
		/* translators: %d: recommended maximum length. */
		$tips[] = sprintf( __( 'The SEO title is longer than %d characters and may be cut off in search results.', 'salu-dxbtz' ), SALU_SEO_TITLE_WARN );
	}

	if ( '' === trim( (string) $desc ) ) {
		$tips[] = __( 'Add a meta description. Search results show it under the title.', 'salu-dxbtz' );
	} elseif ( mb_strlen( $desc ) < SALU_SEO_DESCRIPTION_MIN ) {
		$tips[] = __( 'The meta description is short. Aim for about 120 to 160 characters.', 'salu-dxbtz' );
	} elseif ( mb_strlen( $desc ) > SALU_SEO_DESCRIPTION_WARN ) {
		/* translators: %d: recommended maximum length. */
		$tips[] = sprintf( __( 'The meta description is longer than %d characters and may be cut off.', 'salu-dxbtz' ), SALU_SEO_DESCRIPTION_WARN );
	}

	$keyword = trim( (string) ( $seo['keyword'] ?? '' ) );
	if ( '' !== $keyword && false === mb_stripos( $title . ' ' . $desc, $keyword ) ) {
		$tips[] = __( 'The focus keyword does not appear in the SEO title or meta description. Use it naturally in one of them.', 'salu-dxbtz' );
	}

	if ( ! $image ) {
		$tips[] = __( 'No social sharing image. Choose one so shared links show a picture.', 'salu-dxbtz' );
	}

	return $tips;
}
/**
 * Default social image for a post: the first product photo, when the post is a product.
 *
 * @param WP_Post|null $post Post.
 * @return int Attachment ID, or 0.
 */
function salu_seo_default_share_image( $post ) {
	if ( ! $post instanceof WP_Post || SALU_PRODUCT_POST_TYPE !== $post->post_type ) {
		return 0;
	}
	$images = salu_product_images( $post->ID );
	return $images ? (int) $images[0]['id'] : 0;
}

/**
 * Loads the page-editor script (counters, recommendations and the media picker).
 *
 * @param string $hook Admin page hook.
 */
function salu_seo_admin_assets( $hook ) {
	// Read-only check: only decides which console screens need the counters and picker.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $page, array( 'salu-products', 'salu-page-seo' ), true ) ) {
		return;
	}
	if ( 'salu-page-seo' === $page ) {
		wp_enqueue_media();
	}
	wp_enqueue_script( 'salu-seo-admin', get_theme_file_uri( 'assets/js/seo-admin.js' ), array(), SALU_VERSION, true );
	wp_localize_script( 'salu-seo-admin', 'saluI18n', salu_js_strings() );
}
add_action( 'admin_enqueue_scripts', 'salu_seo_admin_assets' );

/* ------------------------------------------------------------------------------------
 * Console: SEO for one page (opened from Manage Pages)
 * ---------------------------------------------------------------------------------- */

/**
 * Registers the hidden Page SEO screen under the console (reached from Manage Pages).
 */
function salu_console_page_seo_menu() {
	add_submenu_page(
		SALU_CONSOLE_SLUG,
		__( 'Page SEO', 'salu-dxbtz' ),
		__( 'Page SEO', 'salu-dxbtz' ),
		'edit_pages',
		'salu-page-seo',
		'salu_console_screen_page_seo'
	);
}
add_action( 'admin_menu', 'salu_console_page_seo_menu', 7 );

/**
 * Page SEO screen: title, description, keyword, canonical, social sharing and hiding,
 * with live counters and recommendations.
 */
function salu_console_screen_page_seo() {
	salu_console_require( 'edit_pages' );
	$page_id = isset( $_GET['page_id'] ) ? absint( wp_unslash( $_GET['page_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
	$page    = $page_id ? get_post( $page_id ) : null;
	if ( ! $page || 'page' !== $page->post_type ) {
		wp_safe_redirect( salu_console_url( 'salu-pages' ) );
		exit;
	}

	$seo      = salu_seo_get( $page_id );
	$defaults = salu_seo_page_default( $page );
	$title    = '' !== $seo['title'] ? $seo['title'] : $defaults['title'];
	$desc     = '' !== $seo['description'] ? $seo['description'] : $defaults['description'];
	$image    = (int) $seo['og_image'];
	$img_url  = $image ? wp_get_attachment_image_url( $image, 'medium' ) : '';
	$tips     = salu_seo_recommendations( $seo, $title, $desc, (bool) $image || (bool) salu_seo_default_share_image( $page ) );
	$heading  = sprintf(
		/* translators: %s: page title. */
		__( 'SEO: %s', 'salu-dxbtz' ),
		get_the_title( $page )
	);
	?>
	<div class="sc-page">
		<nav class="sc-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'salu-dxbtz' ); ?>">
			<a href="<?php echo esc_url( salu_console_url( 'salu-pages' ) ); ?>"><?php esc_html_e( 'Manage Pages', 'salu-dxbtz' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html( get_the_title( $page ) ); ?></span>
		</nav>

		<?php salu_console_head( $heading, __( 'Leave a field empty to use the default shown in grey. These fields control how the page appears in Google and when it is shared.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card sc-card--narrow">
			<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="salu_console_page_seo_save" />
				<input type="hidden" name="page_id" value="<?php echo esc_attr( (string) $page_id ); ?>" />
				<?php wp_nonce_field( 'salu_console_page_seo_' . $page_id ); ?>

				<label class="sc-field">
					<span><?php esc_html_e( 'SEO title', 'salu-dxbtz' ); ?></span>
					<input type="text" name="salu_seo[title]" maxlength="200" value="<?php echo esc_attr( $seo['title'] ); ?>" placeholder="<?php echo esc_attr( $defaults['title'] ); ?>" data-seo-count="<?php echo esc_attr( (string) SALU_SEO_TITLE_WARN ); ?>" />
					<small><span data-seo-counter><?php echo esc_html( (string) mb_strlen( $seo['title'] ) ); ?></span> / <?php echo esc_html( (string) SALU_SEO_TITLE_WARN ); ?> <?php esc_html_e( 'characters recommended', 'salu-dxbtz' ); ?></small>
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Meta description', 'salu-dxbtz' ); ?></span>
					<textarea name="salu_seo[description]" rows="3" maxlength="300" placeholder="<?php echo esc_attr( $defaults['description'] ); ?>" data-seo-count="<?php echo esc_attr( (string) SALU_SEO_DESCRIPTION_WARN ); ?>"><?php echo esc_textarea( $seo['description'] ); ?></textarea>
					<small><span data-seo-counter><?php echo esc_html( (string) mb_strlen( $seo['description'] ) ); ?></span> / <?php echo esc_html( (string) SALU_SEO_DESCRIPTION_WARN ); ?> <?php esc_html_e( 'characters recommended', 'salu-dxbtz' ); ?></small>
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Focus keyword', 'salu-dxbtz' ); ?></span>
					<input type="text" name="salu_seo[keyword]" maxlength="80" value="<?php echo esc_attr( $seo['keyword'] ); ?>" />
					<small><?php esc_html_e( 'The main phrase this page should rank for. Used only for the recommendations below.', 'salu-dxbtz' ); ?></small>
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Canonical address (optional)', 'salu-dxbtz' ); ?></span>
					<input type="url" name="salu_seo[canonical]" maxlength="300" value="<?php echo esc_attr( $seo['canonical'] ); ?>" />
					<small><?php esc_html_e( 'Only for duplicate pages. Must be an address on this website. Leave empty to use this page’s address.', 'salu-dxbtz' ); ?></small>
				</label>

				<h3><?php esc_html_e( 'Social sharing', 'salu-dxbtz' ); ?></h3>
				<label class="sc-field">
					<span><?php esc_html_e( 'Share title (optional)', 'salu-dxbtz' ); ?></span>
					<input type="text" name="salu_seo[og_title]" maxlength="200" value="<?php echo esc_attr( $seo['og_title'] ); ?>" />
				</label>
				<label class="sc-field">
					<span><?php esc_html_e( 'Share description (optional)', 'salu-dxbtz' ); ?></span>
					<textarea name="salu_seo[og_description]" rows="2" maxlength="300"><?php echo esc_textarea( $seo['og_description'] ); ?></textarea>
				</label>
				<div class="salu-seo-image">
					<input type="hidden" name="salu_seo[og_image]" value="<?php echo esc_attr( (string) $image ); ?>" data-seo-image-input />
					<p>
						<button type="button" class="sc-btn sc-btn--ghost sc-btn--sm" data-seo-pick="og-image"><?php esc_html_e( 'Choose sharing image', 'salu-dxbtz' ); ?></button>
						<button type="button" class="sc-btn sc-btn--ghost sc-btn--sm" data-seo-clear="og-image"><?php esc_html_e( 'Remove', 'salu-dxbtz' ); ?></button>
					</p>
					<small><?php esc_html_e( 'Best at 1200 x 630 pixels. Leave empty to use the first product photo or the site logo.', 'salu-dxbtz' ); ?></small>
					<div data-seo-image-preview>
						<?php if ( $img_url ) : ?>
							<img src="<?php echo esc_url( $img_url ); ?>" alt="" style="max-width:240px;height:auto" />
						<?php endif; ?>
					</div>
				</div>

				<label class="sc-toggle">
					<input type="checkbox" name="salu_seo[noindex]" value="1" <?php checked( $seo['noindex'] ); ?> />
					<span>
						<strong><?php esc_html_e( 'Hide this page from search engines', 'salu-dxbtz' ); ?></strong>
						<small><?php esc_html_e( 'Adds a noindex instruction and leaves the page out of the sitemap.', 'salu-dxbtz' ); ?></small>
					</span>
				</label>

				<?php if ( $tips ) : ?>
					<ul class="sc-muted sc-list" data-seo-tips>
						<?php foreach ( $tips as $tip ) : ?>
							<li><?php echo esc_html( $tip ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<button type="submit" class="sc-btn sc-btn--primary"><?php esc_html_e( 'Save SEO', 'salu-dxbtz' ); ?></button>
			</form>
		</section>
	</div>
	<?php
}

/**
 * Saves the Page SEO screen (admin-post.php).
 */
function salu_console_handle_page_seo_save() {
	salu_console_require( 'edit_pages' );
	$page_id = isset( $_POST['page_id'] ) ? absint( wp_unslash( $_POST['page_id'] ) ) : 0;
	check_admin_referer( 'salu_console_page_seo_' . $page_id );

	$page = $page_id ? get_post( $page_id ) : null;
	if ( ! $page || 'page' !== $page->post_type || ! current_user_can( 'edit_page', $page_id ) ) {
		wp_safe_redirect( salu_console_url( 'salu-pages' ) );
		exit;
	}

	$raw = isset( $_POST['salu_seo'] ) && is_array( $_POST['salu_seo'] ) ? wp_unslash( $_POST['salu_seo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised in salu_seo_sanitize().
	salu_seo_save( $page_id, $raw );
	salu_console_back( 'salu-page-seo', 'saved', array( 'page_id' => $page_id ) );
}
add_action( 'admin_post_salu_console_page_seo_save', 'salu_console_handle_page_seo_save' );
