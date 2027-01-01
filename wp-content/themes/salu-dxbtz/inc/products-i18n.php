<?php
/**
 * Product text in Kiswahili and French.
 *
 * Each language is stored in its own post meta key (_salu_tr_sw, _salu_tr_fr) holding the
 * name, short description, full description, specifications and features. Prices, brand,
 * model numbers, photos, availability codes and web addresses are shared by all languages.
 * A field left empty falls back to the English text, so no product ever shows a blank
 * where English text exists.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text fields that can be translated for a product.
 *
 * @return array<string,string> Field key => label.
 */
function salu_product_translatable_fields() {
	return array(
		'name'        => __( 'Product name', 'salu-dxbtz' ),
		'short'       => __( 'Short description (shown in listings)', 'salu-dxbtz' ),
		'description' => __( 'Full description', 'salu-dxbtz' ),
		'specs'       => __( 'Specifications', 'salu-dxbtz' ),
		'features'    => __( 'Key features', 'salu-dxbtz' ),
	);
}

/**
 * Translations of one product for one language.
 *
 * @param int    $product_id Product ID.
 * @param string $lang       Language code.
 * @return array<string,string> Field key => saved text ('' when not translated).
 */
function salu_product_tr_get( $product_id, $lang ) {
	$saved = get_post_meta( (int) $product_id, '_salu_tr_' . $lang, true );
	$saved = is_array( $saved ) ? $saved : array();
	$out   = array();
	foreach ( array_keys( salu_product_translatable_fields() ) as $key ) {
		$out[ $key ] = isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
	}
	return $out;
}

/**
 * Replaces the English text of a product with the text for the current language,
 * wherever a translation exists. Called from salu_product_get().
 *
 * @param array $product Product data in English (from salu_product_get()).
 * @param int   $post_id Product ID.
 * @return array
 */
function salu_product_localize( array $product, $post_id ) {
	$lang = salu_current_lang();
	if ( 'en' === $lang ) {
		return $product;
	}
	$tr = salu_product_tr_get( $post_id, $lang );

	if ( '' !== trim( $tr['name'] ) ) {
		$product['name'] = $tr['name'];
	}
	if ( '' !== trim( $tr['short'] ) ) {
		$product['short'] = $tr['short'];
	}
	if ( '' !== trim( $tr['description'] ) ) {
		$product['description'] = $tr['description'];
	}
	if ( '' !== trim( $tr['specs'] ) ) {
		$product['specs'] = salu_product_parse_specs( $tr['specs'] );
	}
	if ( '' !== trim( $tr['features'] ) ) {
		$product['features'] = salu_product_lines( $tr['features'] );
	}
	return $product;
}

/**
 * How complete the translations of one product are.
 *
 * @param int    $product_id Product ID.
 * @param string $lang       Language code.
 * @return int[] array( translated, total ).
 */
function salu_product_tr_progress( $product_id, $lang ) {
	$tr    = salu_product_tr_get( $product_id, $lang );
	$done  = 0;
	foreach ( $tr as $value ) {
		if ( '' !== trim( $value ) ) {
			$done++;
		}
	}
	return array( $done, count( $tr ) );
}

/**
 * Translation fields for the product form: one collapsible block per language.
 * The English text is shown as a placeholder, so translators can see what to translate.
 *
 * @param int $product_id Product ID (0 for a new product).
 */
function salu_product_translation_fields( $product_id ) {
	$langs  = salu_lang_catalog();
	unset( $langs[ SALU_DEFAULT_LANG ] );
	$fields = salu_product_translatable_fields();
	$english = $product_id ? salu_product_get_english( $product_id ) : array();
	?>
	<p class="sc-muted"><?php esc_html_e( 'Add the Kiswahili and French text here. Empty fields show the English text on the website. Prices, brand, model numbers and photos are the same in every language.', 'salu-dxbtz' ); ?></p>
	<?php foreach ( $langs as $code => $lang ) : ?>
		<?php
		$tr = $product_id ? salu_product_tr_get( $product_id, $code ) : array_fill_keys( array_keys( $fields ), '' );
		list( $done, $total ) = $product_id ? salu_product_tr_progress( $product_id, $code ) : array( 0, count( $fields ) );
		?>
		<details class="sc-trans-lang" <?php echo $done > 0 ? '' : 'open'; ?>>
			<summary>
				<strong><?php echo esc_html( $lang['flag'] . ' ' . $lang['label'] ); ?></strong>
				<span class="sc-muted">
					<?php
					printf(
						/* translators: 1: number of translated fields, 2: total fields. */
						esc_html__( '%1$d of %2$d fields translated', 'salu-dxbtz' ),
						(int) $done,
						(int) $total
					);
					?>
				</span>
			</summary>
			<?php foreach ( $fields as $key => $label ) : ?>
				<?php
				$hint = isset( $english[ $key ] ) ? (string) $english[ $key ] : '';
				$is_long = in_array( $key, array( 'description', 'specs', 'features' ), true );
				?>
				<label class="sc-field">
					<span><?php echo esc_html( $label ); ?></span>
					<?php if ( $is_long ) : ?>
						<textarea rows="<?php echo 'description' === $key ? 5 : 3; ?>" maxlength="5000" lang="<?php echo esc_attr( $code ); ?>" name="tr[<?php echo esc_attr( $code ); ?>][<?php echo esc_attr( $key ); ?>]" placeholder="<?php echo esc_attr( $hint ); ?>"><?php echo esc_textarea( $tr[ $key ] ); ?></textarea>
					<?php else : ?>
						<input type="text" maxlength="300" lang="<?php echo esc_attr( $code ); ?>" name="tr[<?php echo esc_attr( $code ); ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $tr[ $key ] ); ?>" placeholder="<?php echo esc_attr( $hint ); ?>" />
					<?php endif; ?>
				</label>
			<?php endforeach; ?>
		</details>
	<?php endforeach; ?>
	<?php
}

/**
 * English text of a product, used as the placeholder hint in the translation form.
 *
 * @param int $product_id Product ID.
 * @return array<string,string>
 */
function salu_product_get_english( $product_id ) {
	$post = get_post( (int) $product_id );
	if ( ! $post ) {
		return array();
	}
	$specs_lines = array();
	foreach ( (array) get_post_meta( $post->ID, '_salu_specs', true ) as $spec ) {
		if ( is_array( $spec ) && isset( $spec['label'], $spec['value'] ) ) {
			$specs_lines[] = $spec['label'] . ': ' . $spec['value'];
		}
	}
	return array(
		'name'        => (string) $post->post_title,
		'short'       => (string) $post->post_excerpt,
		'description' => (string) $post->post_content,
		'specs'       => implode( "\n", $specs_lines ),
		'features'    => implode( "\n", (array) get_post_meta( $post->ID, '_salu_features', true ) ),
	);
}

/**
 * Saves the translations sent with the product form. Empty fields are removed, so the
 * English text shows again.
 *
 * @param int   $product_id Product ID.
 * @param array $raw        Unslashed $_POST.
 */
function salu_product_save_translations( $product_id, array $raw ) {
	$product_id = (int) $product_id;
	if ( ! $product_id || ! isset( $raw['tr'] ) || ! is_array( $raw['tr'] ) ) {
		return;
	}
	$limits = array(
		'name'        => 'sanitize_text_field',
		'short'       => 'sanitize_text_field',
		'description' => 'sanitize_textarea_field',
		'specs'       => 'sanitize_textarea_field',
		'features'    => 'sanitize_textarea_field',
	);
	foreach ( salu_lang_catalog() as $code => $lang ) {
		if ( SALU_DEFAULT_LANG === $code ) {
			continue;
		}
		$input = isset( $raw['tr'][ $code ] ) && is_array( $raw['tr'][ $code ] ) ? $raw['tr'][ $code ] : array();
		$clean = array();
		foreach ( $limits as $key => $sanitize ) {
			$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? call_user_func( $sanitize, $input[ $key ] ) : '';
			if ( '' !== trim( $value ) ) {
				$clean[ $key ] = $value;
			}
		}
		if ( $clean ) {
			update_post_meta( $product_id, '_salu_tr_' . $code, $clean );
		} else {
			delete_post_meta( $product_id, '_salu_tr_' . $code );
		}
	}
}

/**
 * Whether a product has its name translated into a language (the test for showing the
 * product in that language's listings, sitemap and search results).
 *
 * @param int    $product_id Product ID.
 * @param string $lang       Language code.
 * @return bool
 */
function salu_product_has_translation( $product_id, $lang ) {
	if ( SALU_DEFAULT_LANG === $lang ) {
		return true;
	}
	$tr = salu_product_tr_get( $product_id, $lang );
	return '' !== trim( $tr['name'] );
}
