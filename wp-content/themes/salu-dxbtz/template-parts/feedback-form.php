<?php
/**
 * Customer Reviews form. Posts to admin-post.php?action=salu_feedback (inc/feedback.php).
 * After a validation error the entered values are restored, and a notice explains what to fix.
 *
 * @package SALU_DXBTZ
 */

// Read-only: selects a fixed notice message.
$salu_views_status = isset( $_GET['views_status'] ) ? sanitize_key( wp_unslash( $_GET['views_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$salu_views_notice = salu_feedback_notice( $salu_views_status );
$salu_views_old    = salu_feedback_old_values();

/**
 * Returns a restored value, escaped for an attribute.
 *
 * @param string $key Field key.
 * @return string
 */
$salu_views_val = static function ( $key ) use ( $salu_views_old ) {
	return isset( $salu_views_old[ $key ] ) ? esc_attr( (string) $salu_views_old[ $key ] ) : '';
};
?>

<div class="views-form-wrap" id="views-form">
	<?php if ( $salu_views_notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $salu_views_notice['type'] ); ?>" role="status">
			<?php echo esc_html( $salu_views_notice['message'] ); ?>
		</div>
	<?php endif; ?>

	<form class="quote-form views-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
		<h2 class="views-form-title"><?php esc_html_e( 'Share your review', 'salu-dxbtz' ); ?></h2>
		<p class="views-form-intro"><?php esc_html_e( 'Tell us about your experience, suggestions or feedback. No account is needed. Your name and subject appear with your review once it is approved. Your email address is never shown.', 'salu-dxbtz' ); ?></p>

		<input type="hidden" name="action" value="salu_feedback" />
		<?php wp_nonce_field( 'salu_feedback_submit', 'salu_views_nonce' ); ?>

		<div class="hp" aria-hidden="true">
			<label>
				<?php esc_html_e( 'Leave this field empty', 'salu-dxbtz' ); ?>
				<input type="text" name="views_website" tabindex="-1" autocomplete="off" />
			</label>
		</div>

		<div class="field">
			<label for="views-name"><?php esc_html_e( 'Your name', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
			<input id="views-name" name="views_name" type="text" required minlength="2" maxlength="120" autocomplete="name" value="<?php echo $salu_views_val( 'name' ); ?>" />
		</div>

		<div class="field">
			<label for="views-email"><?php esc_html_e( 'Email', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
			<input id="views-email" name="views_email" type="email" required maxlength="150" autocomplete="email" value="<?php echo $salu_views_val( 'email' ); ?>" />
			<small class="hint"><?php esc_html_e( 'Kept private. We use it only to reply to you.', 'salu-dxbtz' ); ?></small>
		</div>

		<div class="field">
			<label for="views-subject"><?php esc_html_e( 'Subject', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
			<input id="views-subject" name="views_subject" type="text" required minlength="3" maxlength="150" placeholder="<?php esc_attr_e( 'e.g. Fast delivery of brake pads', 'salu-dxbtz' ); ?>" value="<?php echo $salu_views_val( 'subject' ); ?>" />
		</div>

		<div class="field">
			<label for="views-message"><?php esc_html_e( 'Your review', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
			<textarea id="views-message" name="views_message" rows="6" required minlength="10" maxlength="2000" placeholder="<?php esc_attr_e( 'Share your experience, suggestion or feedback.', 'salu-dxbtz' ); ?>"><?php echo isset( $salu_views_old['message'] ) ? esc_textarea( (string) $salu_views_old['message'] ) : ''; ?></textarea>
			<small class="hint"><span data-views-count>0</span> / 2000</small>
		</div>

		<button class="btn btn-primary btn-block" type="submit"><?php esc_html_e( 'Send my review', 'salu-dxbtz' ); ?></button>
	</form>
</div>
