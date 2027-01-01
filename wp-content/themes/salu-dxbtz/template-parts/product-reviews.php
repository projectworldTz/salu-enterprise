<?php
/**
 * Product ratings section: average and distribution, the rating form, and approved reviews.
 * Used by single-salu_product.php with get_template_part( ..., array( 'product' => $product ) ).
 *
 * @package SALU_DXBTZ
 */

$salu_rv_product = isset( $args['product'] ) ? $args['product'] : null;
if ( ! $salu_rv_product ) {
	return;
}

$salu_rv_id      = (int) $salu_rv_product['id'];
$salu_rv_stats   = salu_review_stats( $salu_rv_id );
$salu_rv_reviews = salu_review_list( $salu_rv_id );

// Read-only: selects a fixed notice message.
$salu_rv_status = isset( $_GET['review_status'] ) ? sanitize_key( wp_unslash( $_GET['review_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$salu_rv_notice = salu_review_notice( $salu_rv_status );
$salu_rv_old    = salu_review_old_values();

$salu_rv_val = static function ( $key ) use ( $salu_rv_old ) {
	return isset( $salu_rv_old[ $key ] ) ? esc_attr( (string) $salu_rv_old[ $key ] ) : '';
};
$salu_rv_old_rating = isset( $salu_rv_old['rating'] ) ? (int) $salu_rv_old['rating'] : 0;
$salu_rv_total      = max( 1, (int) $salu_rv_stats['count'] );
?>

<section class="section section-alt product-reviews" id="product-reviews">
	<div class="container">
		<div class="reviews-heading">
			<p class="eyebrow"><?php esc_html_e( 'Customer ratings', 'salu-dxbtz' ); ?></p>
			<h2><?php esc_html_e( 'What buyers think of this product', 'salu-dxbtz' ); ?></h2>
		</div>

		<?php if ( $salu_rv_notice ) : ?>
			<div class="notice notice-<?php echo esc_attr( $salu_rv_notice['type'] ); ?> reviews-notice" role="status">
				<?php echo esc_html( $salu_rv_notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<div class="reviews-layout">
			<div class="reviews-summary card">
				<?php if ( $salu_rv_stats['count'] ) : ?>
					<div class="reviews-score">
						<span class="reviews-score__value" data-count-to="<?php echo esc_attr( (string) $salu_rv_stats['average'] ); ?>" data-count-decimals="1"><?php echo esc_html( number_format_i18n( $salu_rv_stats['average'], 1 ) ); ?></span>
						<span class="reviews-score__max">/ 5</span>
					</div>
					<?php salu_render_stars( $salu_rv_stats['average'], 'stars--large' ); ?>
					<p class="reviews-score__count">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: number of customer ratings. */
								_n( 'Based on %s customer rating', 'Based on %s customer ratings', $salu_rv_stats['count'], 'salu-dxbtz' ),
								number_format_i18n( $salu_rv_stats['count'] )
							)
						);
						?>
					</p>
					<ol class="rating-bars" data-bars aria-label="<?php esc_attr_e( 'Ratings by number of stars', 'salu-dxbtz' ); ?>">
						<?php foreach ( $salu_rv_stats['distribution'] as $salu_star => $salu_n ) : ?>
							<li>
								<span class="rating-bars__label">
									<?php
									/* translators: %d: number of stars. */
									echo esc_html( sprintf( _n( '%d star', '%d stars', $salu_star, 'salu-dxbtz' ), $salu_star ) );
									?>
								</span>
								<span class="rating-bars__track" aria-hidden="true"><span class="rating-bars__fill" style="--w: <?php echo esc_attr( (string) round( $salu_n / $salu_rv_total * 100, 1 ) ); ?>%"></span></span>
								<span class="rating-bars__count"><?php echo esc_html( number_format_i18n( $salu_n ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<p class="reviews-empty-score"><?php esc_html_e( 'No ratings yet.', 'salu-dxbtz' ); ?></p>
					<p class="muted"><?php esc_html_e( 'Be the first to rate this product after you have used it.', 'salu-dxbtz' ); ?></p>
				<?php endif; ?>
			</div>

			<form class="quote-form review-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<h3 class="views-form-title"><?php esc_html_e( 'Rate this product', 'salu-dxbtz' ); ?></h3>
				<p class="views-form-intro"><?php esc_html_e( 'Share your experience after using the product. No account is needed. Your name and comment appear once our team has approved them. Your email address is never shown.', 'salu-dxbtz' ); ?></p>

				<input type="hidden" name="action" value="salu_product_review" />
				<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $salu_rv_id ); ?>" />
				<?php wp_nonce_field( 'salu_product_review_' . $salu_rv_id, 'salu_review_nonce' ); ?>

				<div class="hp" aria-hidden="true">
					<label>
						<?php esc_html_e( 'Leave this field empty', 'salu-dxbtz' ); ?>
						<input type="text" name="review_website" tabindex="-1" autocomplete="off" />
					</label>
				</div>

				<fieldset class="rating-input">
					<legend><?php esc_html_e( 'Your rating', 'salu-dxbtz' ); ?> <span class="req">*</span></legend>
					<?php for ( $salu_star = 5; $salu_star >= 1; $salu_star-- ) : ?>
						<input type="radio" id="review-star-<?php echo esc_attr( (string) $salu_star ); ?>" name="review_rating" value="<?php echo esc_attr( (string) $salu_star ); ?>"<?php checked( $salu_rv_old_rating, $salu_star ); ?> />
						<label for="review-star-<?php echo esc_attr( (string) $salu_star ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %d: number of stars. */ _n( '%d star', '%d stars', $salu_star, 'salu-dxbtz' ), $salu_star ) ); ?>">
							<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %d: number of stars. */ _n( '%d star', '%d stars', $salu_star, 'salu-dxbtz' ), $salu_star ) ); ?></span>
							<span aria-hidden="true">★</span>
						</label>
					<?php endfor; ?>
				</fieldset>

				<div class="field">
					<label for="review-name"><?php esc_html_e( 'Your name', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
					<input id="review-name" name="review_name" type="text" required minlength="2" maxlength="120" autocomplete="name" value="<?php echo $salu_rv_val( 'name' ); ?>" />
				</div>

				<div class="field">
					<label for="review-email"><?php esc_html_e( 'Email', 'salu-dxbtz' ); ?> <span class="req">*</span></label>
					<input id="review-email" name="review_email" type="email" required maxlength="150" autocomplete="email" value="<?php echo $salu_rv_val( 'email' ); ?>" />
					<small class="hint"><?php esc_html_e( 'Kept private. One rating per product for each email address.', 'salu-dxbtz' ); ?></small>
				</div>

				<div class="field">
					<label for="review-comment"><?php esc_html_e( 'Your comment (optional)', 'salu-dxbtz' ); ?></label>
					<textarea id="review-comment" name="review_comment" rows="4" maxlength="1000" placeholder="<?php esc_attr_e( 'How did the product perform?', 'salu-dxbtz' ); ?>"><?php echo isset( $salu_rv_old['comment'] ) ? esc_textarea( (string) $salu_rv_old['comment'] ) : ''; ?></textarea>
				</div>

				<div class="field">
					<label for="review-order"><?php esc_html_e( 'Order or invoice number (optional)', 'salu-dxbtz' ); ?></label>
					<input id="review-order" name="review_order" type="text" maxlength="60" value="<?php echo $salu_rv_val( 'order' ); ?>" />
					<small class="hint"><?php esc_html_e( 'If you bought this product from us, add the number. Our team checks it and marks your review as a verified purchase.', 'salu-dxbtz' ); ?></small>
				</div>

				<button class="btn btn-primary btn-block" type="submit"><?php esc_html_e( 'Submit my rating', 'salu-dxbtz' ); ?></button>
			</form>
		</div>

		<?php if ( ! empty( $salu_rv_reviews ) ) : ?>
			<ul class="review-list">
				<?php foreach ( $salu_rv_reviews as $salu_review ) : ?>
					<li class="review-card">
						<header class="review-card__head">
							<?php salu_render_stars( (float) $salu_review['rating'], 'stars--small' ); ?>
							<?php if ( (int) $salu_review['verified'] === 1 ) : ?>
								<span class="review-card__verified"><?php esc_html_e( 'Verified purchase', 'salu-dxbtz' ); ?></span>
							<?php endif; ?>
						</header>
						<?php if ( '' !== trim( (string) $salu_review['review_text'] ) ) : ?>
							<p class="review-card__text"><?php echo nl2br( esc_html( $salu_review['review_text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br. ?></p>
						<?php endif; ?>
						<footer class="review-card__meta">
							<strong><?php echo esc_html( $salu_review['name'] ); ?></strong>
							<time datetime="<?php echo esc_attr( mysql2date( 'c', $salu_review['created_at'], false ) ); ?>"><?php echo esc_html( get_date_from_gmt( (string) $salu_review['created_at'], get_option( 'date_format' ) ) ); ?></time>
						</footer>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
