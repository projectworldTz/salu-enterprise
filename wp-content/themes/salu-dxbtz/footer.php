<?php
/**
 * Site footer, including the floating WhatsApp button.
 *
 * @package SALU_DXBTZ
 */

$salu_phone   = salu_option( 'salu_phone', '' );
$salu_email   = salu_option( 'salu_email', '' );
$salu_address = salu_option( 'salu_address', '' );
$salu_wa      = salu_whatsapp_url( __( 'Hello SALU DXBTZ, I would like to request a quotation.', 'salu-dxbtz' ) );
?>

<footer class="site-footer">
	<div class="container footer-grid">
		<div class="footer-col">
			<p class="brand-name">SALU <span>DXBTZ</span></p>
			<p class="muted"><?php echo esc_html( salu_default_description() ); ?></p>
		</div>

		<div class="footer-col">
			<h2 class="footer-title"><?php esc_html_e( 'Services', 'salu-dxbtz' ); ?></h2>
			<ul class="footer-links">
				<li><a href="<?php echo esc_url( salu_page_url( 'industrial-automotive-spare-parts' ) ); ?>"><?php esc_html_e( 'Industrial & Automotive Spare Parts', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'electronics-technology' ) ); ?>"><?php esc_html_e( 'Electronics & Technology', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'wholesale-business-procurement' ) ); ?>"><?php esc_html_e( 'Wholesale & Business Procurement', 'salu-dxbtz' ); ?></a></li>
			</ul>
		</div>

		<div class="footer-col">
			<h2 class="footer-title"><?php esc_html_e( 'Contact', 'salu-dxbtz' ); ?></h2>
			<ul class="footer-links">
				<?php if ( '' !== $salu_phone ) : ?>
					<li><a href="<?php echo esc_attr( 'tel:' . preg_replace( '/[^\d+]/', '', $salu_phone ) ); ?>"><?php echo esc_html( $salu_phone ); ?></a></li>
				<?php endif; ?>
				<?php if ( '' !== $salu_email ) : ?>
					<li><a href="<?php echo esc_attr( 'mailto:' . $salu_email ); ?>"><?php echo esc_html( $salu_email ); ?></a></li>
				<?php endif; ?>
				<?php if ( '' !== $salu_address ) : ?>
					<li class="muted"><?php echo nl2br( esc_html( $salu_address ) ); ?></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a></li>
			</ul>
		</div>
	</div>

	<div class="container footer-bottom">
		<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> SALU DXBTZ. <?php esc_html_e( 'All rights reserved.', 'salu-dxbtz' ); ?></p>
	</div>
</footer>

<?php if ( '' !== $salu_wa ) : ?>
	<a class="whatsapp-float" href="<?php echo esc_url( $salu_wa ); ?>" target="_blank" rel="noopener noreferrer">
		<span aria-hidden="true">WhatsApp</span>
		<span class="screen-reader-text"><?php esc_html_e( 'Chat with SALU DXBTZ on WhatsApp (opens in a new tab)', 'salu-dxbtz' ); ?></span>
	</a>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
