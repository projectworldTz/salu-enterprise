<?php
/**
 * Product sourcing / quotation request form.
 *
 * Posts to admin-post.php?action=salu_quote (see inc/quote-request.php).
 * After a validation error, the entered values are restored.
 *
 * @package SALU_DXBTZ
 */

$salu_status = isset( $_GET['salu_status'] ) ? sanitize_key( wp_unslash( $_GET['salu_status'] ) ) : '';
$salu_notice = salu_quote_notice( $salu_status );
$salu_old    = salu_quote_old_values();
if ( empty( $salu_old ) ) {
	// Arrived from a product page (?product=slug): pre-fill the product and its category.
	$salu_old = salu_product_quote_prefill();
}
$salu_max_mb = (int) ( SALU_MAX_UPLOAD_BYTES / 1048576 );

/**
 * Returns a restored field value, escaped for an attribute.
 *
 * @param string $key Field key.
 * @return string
 */
$salu_val = static function ( $key ) use ( $salu_old ) {
	return isset( $salu_old[ $key ] ) ? esc_attr( (string) $salu_old[ $key ] ) : '';
};
$salu_selected_category = isset( $salu_old['category'] ) ? (string) $salu_old['category'] : '';
?>

<div id="quote-form" class="quote-form-wrap">
	<?php if ( $salu_notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $salu_notice['type'] ); ?>" role="status">
			<?php echo esc_html( $salu_notice['message'] ); ?>
		</div>
	<?php endif; ?>

	<form class="quote-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="salu_quote" />
		<?php wp_nonce_field( 'salu_quote_request', 'salu_quote_nonce' ); ?>

		<div class="hp" aria-hidden="true">
			<label>
				<?php esc_html_e( 'Leave this field empty', 'salu-dxbtz' ); ?>
				<input type="text" name="salu_website" tabindex="-1" autocomplete="off" />
			</label>
		</div>

		<div class="form-row">
			<div class="field">
				<label for="salu-name"><?php esc_html_e( 'Full name', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
				<input id="salu-name" name="name" type="text" required autocomplete="name" maxlength="120" value="<?php echo $salu_val( 'name' ); ?>" />
			</div>
			<div class="field">
				<label for="salu-company"><?php esc_html_e( 'Company', 'salu-dxbtz' ); ?></label>
				<input id="salu-company" name="company" type="text" autocomplete="organization" maxlength="150" value="<?php echo $salu_val( 'company' ); ?>" />
			</div>
		</div>

		<div class="form-row">
			<div class="field">
				<label for="salu-email"><?php esc_html_e( 'Email', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
				<input id="salu-email" name="email" type="email" required autocomplete="email" maxlength="150" value="<?php echo $salu_val( 'email' ); ?>" />
			</div>
			<div class="field">
				<label for="salu-phone"><?php esc_html_e( 'Phone', 'salu-dxbtz' ); ?></label>
				<input id="salu-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" value="<?php echo $salu_val( 'phone' ); ?>" />
			</div>
		</div>

		<div class="form-row">
			<div class="field">
				<label for="salu-whatsapp"><?php esc_html_e( 'WhatsApp number', 'salu-dxbtz' ); ?></label>
				<input id="salu-whatsapp" name="whatsapp" type="tel" maxlength="40" placeholder="<?php esc_attr_e( 'Include country code', 'salu-dxbtz' ); ?>" value="<?php echo $salu_val( 'whatsapp' ); ?>" />
			</div>
			<div class="field">
				<label for="salu-category"><?php esc_html_e( 'Product category', 'salu-dxbtz' ); ?></label>
				<select id="salu-category" name="category">
					<?php foreach ( salu_request_categories() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $salu_selected_category, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="field">
			<label for="salu-quantity"><?php esc_html_e( 'Quantity / volume', 'salu-dxbtz' ); ?></label>
			<input id="salu-quantity" name="quantity" type="text" maxlength="120" placeholder="<?php esc_attr_e( 'e.g. 200 pcs, 2 pallets per month', 'salu-dxbtz' ); ?>" value="<?php echo $salu_val( 'quantity' ); ?>" />
		</div>

		<div class="field">
			<label for="salu-description"><?php esc_html_e( 'Product details or part numbers', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
			<textarea id="salu-description" name="description" rows="6" required maxlength="4000" placeholder="<?php esc_attr_e( 'Part numbers, brand, specifications, or a description of what you need', 'salu-dxbtz' ); ?>"><?php echo isset( $salu_old['description'] ) ? esc_textarea( (string) $salu_old['description'] ) : ''; ?></textarea>
		</div>

		<div class="field">
			<label for="salu-image"><?php esc_html_e( 'Product image (optional)', 'salu-dxbtz' ); ?></label>
			<input id="salu-image" name="product_image" type="file" accept="image/jpeg,image/png,image/webp" data-max-bytes="<?php echo esc_attr( SALU_MAX_UPLOAD_BYTES ); ?>" />
			<small class="hint"><?php
				/* translators: %d: maximum upload size in megabytes. */
				echo esc_html( sprintf( __( 'JPG, PNG or WebP, up to %d MB. Please re-attach the image if you resubmit.', 'salu-dxbtz' ), $salu_max_mb ) );
			?></small>
		</div>

		<label class="consent">
			<input type="checkbox" name="consent" value="1" required />
			<span><?php esc_html_e( 'I agree that SALU DXBTZ may contact me about this request.', 'salu-dxbtz' ); ?> <span class="req">*</span></span>
		</label>

		<button class="btn btn-primary btn-block" type="submit"><?php esc_html_e( 'Send request', 'salu-dxbtz' ); ?></button>
	</form>
</div>
