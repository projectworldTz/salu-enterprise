<?php
/**
 * Console screens for languages: website text translations and the console language picker.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The content fields with their English text, whatever language the console uses.
 * Interface translations are switched off for the call, so the English text is returned.
 *
 * @return array<string,array> Same shape as salu_content_fields().
 */
function salu_english_content_fields() {
	unload_textdomain( 'salu-dxbtz' );
	$fields = salu_content_fields();
	salu_load_translations();
	return $fields;
}

/**
 * Translated text for one field and language, or '' when none is saved yet.
 *
 * @param string $key  Field key.
 * @param string $lang Language code.
 * @return string
 */
function salu_translation_saved( $key, $lang ) {
	return (string) get_theme_mod( 'salu_' . $key . '__' . $lang, '' );
}

/**
 * Website Translations screen: the Kiswahili and French versions of the website text.
 * The English text is shown beside each box for reference.
 */
function salu_console_screen_translations() {
	salu_console_require( 'edit_theme_options' );

	$fields   = salu_english_content_fields();
	$sections = salu_content_sections();
	$langs    = salu_lang_catalog();
	unset( $langs[ SALU_DEFAULT_LANG ] );

	// Completion per language.
	$totals = array();
	foreach ( $langs as $code => $lang ) {
		$totals[ $code ] = array( 'done' => 0, 'all' => count( $fields ) );
		foreach ( $fields as $key => $field ) {
			if ( '' !== trim( salu_translation_saved( $key, $code ) ) ) {
				$totals[ $code ]['done']++;
			}
		}
	}
	?>
	<div class="sc-page">
		<?php salu_console_head( __( 'Website Translations', 'salu-dxbtz' ), __( 'Write the Kiswahili and French versions of the website text. Where a box is empty, visitors see the English text. Prices, brand names and model numbers are not translated.', 'salu-dxbtz' ) ); ?>

		<section class="sc-card">
			<header class="sc-card__head"><h2><?php esc_html_e( 'Progress', 'salu-dxbtz' ); ?></h2></header>
			<ul class="sc-list">
				<?php foreach ( $langs as $code => $lang ) : ?>
					<li>
						<strong><?php echo esc_html( $lang['label'] ); ?></strong>
						<span class="sc-muted">
							<?php
							printf(
								/* translators: 1: number of translated fields, 2: total fields. */
								esc_html__( '%1$d of %2$d fields translated', 'salu-dxbtz' ),
								(int) $totals[ $code ]['done'],
								(int) $totals[ $code ]['all']
							);
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<form class="sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="salu_console_save_translations" />
			<?php wp_nonce_field( 'salu_console_translations' ); ?>

			<?php foreach ( $sections as $section_key => $section_title ) : ?>
				<details class="sc-card sc-trans-section" <?php echo 'home_hero' === $section_key ? 'open' : ''; ?>>
					<summary class="sc-card__head"><h2><?php echo esc_html( $section_title ); ?></h2></summary>
					<?php
					foreach ( $fields as $key => $field ) {
						if ( $field[0] !== $section_key ) {
							continue;
						}
						$english = (string) get_theme_mod( 'salu_' . $key, $field[3] );
						$rows    = 'textarea' === $field[2] ? 4 : 2;
						?>
						<fieldset class="sc-trans">
							<legend><?php echo esc_html( $field[1] ); ?></legend>
							<label class="sc-field">
								<span><?php esc_html_e( 'English (for reference)', 'salu-dxbtz' ); ?></span>
								<textarea rows="<?php echo (int) $rows; ?>" readonly><?php echo esc_textarea( $english ); ?></textarea>
							</label>
							<?php foreach ( $langs as $code => $lang ) : ?>
								<label class="sc-field">
									<span><?php echo esc_html( $lang['flag'] . ' ' . $lang['label'] ); ?></span>
									<textarea rows="<?php echo (int) $rows; ?>" lang="<?php echo esc_attr( $code ); ?>" name="salu_i18n[<?php echo esc_attr( $code ); ?>][<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( salu_translation_saved( $key, $code ) ); ?></textarea>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<?php
					}
					?>
				</details>
			<?php endforeach; ?>

			<button type="submit" class="sc-btn sc-btn--primary"><?php esc_html_e( 'Save translations', 'salu-dxbtz' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Saves the translated website text. An empty box removes that translation.
 */
function salu_console_handle_translations() {
	salu_console_require( 'edit_theme_options' );
	check_admin_referer( 'salu_console_translations' );

	$fields = salu_english_content_fields();
	$input  = isset( $_POST['salu_i18n'] ) && is_array( $_POST['salu_i18n'] ) ? wp_unslash( $_POST['salu_i18n'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.

	foreach ( salu_lang_catalog() as $code => $lang ) {
		if ( SALU_DEFAULT_LANG === $code ) {
			continue;
		}
		$values = isset( $input[ $code ] ) && is_array( $input[ $code ] ) ? $input[ $code ] : array();
		foreach ( $fields as $key => $field ) {
			$raw   = isset( $values[ $key ] ) ? (string) $values[ $key ] : '';
			$clean = 'textarea' === $field[2] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
			$mod   = 'salu_' . $key . '__' . $code;
			if ( '' === trim( $clean ) ) {
				remove_theme_mod( $mod );
			} else {
				set_theme_mod( $mod, $clean );
			}
		}
	}

	salu_console_back( 'salu-translations', 'translations_saved' );
}
add_action( 'admin_post_salu_console_save_translations', 'salu_console_handle_translations' );

/**
 * Adds the Website Translations screen to the console menu.
 */
function salu_console_translations_menu() {
	add_submenu_page(
		SALU_CONSOLE_SLUG,
		__( 'Website Translations', 'salu-dxbtz' ),
		__( 'Website Translations', 'salu-dxbtz' ),
		'edit_theme_options',
		'salu-translations',
		'salu_console_screen_translations'
	);
}
add_action( 'admin_menu', 'salu_console_translations_menu', 6 );

/**
 * Notice after saving translations.
 *
 * @param array $map Notice key => array( type, text ).
 * @return array
 */
function salu_console_translation_notices( $map ) {
	$map['translations_saved'] = array( 'ok', __( 'Translations saved. Visitors see them in the matching language.', 'salu-dxbtz' ) );
	return $map;
}
add_filter( 'salu_console_notices', 'salu_console_translation_notices' );

/**
 * Language picker for the console (each administrator chooses their own).
 * Shown in the console sidebar.
 */
function salu_console_admin_lang_picker() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$current = salu_admin_lang();
	?>
	<form class="sc-lang-picker" method="post" action="">
		<label class="sc-lang-picker__label">
			<span><?php esc_html_e( 'Language', 'salu-dxbtz' ); ?></span>
			<select name="salu_admin_lang" onchange="this.form.submit()">
				<?php foreach ( salu_lang_catalog() as $code => $lang ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $current, $code ); ?>><?php echo esc_html( $lang['flag'] . ' ' . $lang['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<input type="hidden" name="salu_admin_lang_nonce" value="<?php echo esc_attr( wp_create_nonce( 'salu_admin_lang' ) ); ?>" />
		<noscript><button type="submit" class="sc-btn sc-btn--ghost"><?php esc_html_e( 'Save changes', 'salu-dxbtz' ); ?></button></noscript>
	</form>
	<?php
}
