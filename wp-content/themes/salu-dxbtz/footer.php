<?php
/**
 * Site footer, including the floating WhatsApp button.
 *
 * Contact details come from Appearance > Customize > Contact (the company's own details).
 * Social links come from SALU Website Content > Footer. Empty items are not shown.
 *
 * @package SALU_DXBTZ
 */

$salu_phone   = salu_option( 'salu_phone', '' );
$salu_email   = salu_option( 'salu_email', '' );
$salu_address = salu_option( 'salu_address', '' );
$salu_wa      = salu_whatsapp_url( __( 'Hello SALU DXBTZ, I would like to request a quotation.', 'salu-dxbtz' ) );
$salu_social  = salu_social_links();

$salu_legal = array();
foreach ( array(
	'privacy-policy'          => __( 'Privacy Policy', 'salu-dxbtz' ),
	'terms-and-conditions'    => __( 'Terms and Conditions', 'salu-dxbtz' ),
) as $salu_slug => $salu_label ) {
	$salu_page = get_page_by_path( $salu_slug, OBJECT, 'page' );
	if ( $salu_page && 'publish' === $salu_page->post_status ) {
		$salu_legal[] = array(
			'label' => $salu_label,
			'url'   => get_permalink( $salu_page ),
		);
	}
}
?>

<footer class="site-footer">
	<div class="container footer-grid">
		<div class="footer-col footer-brand">
			<p class="brand-name">SALU <span>DXBTZ</span></p>
			<p class="muted"><?php echo esc_html( salu_default_description() ); ?></p>
			<?php if ( ! empty( $salu_social ) ) : ?>
				<ul class="footer-social" aria-label="<?php esc_attr_e( 'Social media', 'salu-dxbtz' ); ?>">
					<?php foreach ( $salu_social as $salu_net ) : ?>
						<li><a href="<?php echo esc_url( $salu_net['url'] ); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html( $salu_net['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<nav class="footer-col" aria-labelledby="footer-quick">
			<h2 class="footer-title" id="footer-quick"><?php esc_html_e( 'Quick links', 'salu-dxbtz' ); ?></h2>
			<ul class="footer-links">
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'about' ) ); ?>"><?php esc_html_e( 'About Us', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'industrial-automotive-spare-parts' ) ); ?>"><?php esc_html_e( 'Industrial & Automotive', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'electronics-technology' ) ); ?>"><?php esc_html_e( 'Electronics & Technology', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'wholesale-business-procurement' ) ); ?>"><?php esc_html_e( 'Wholesale & Procurement', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact Us', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_feedback_page_url() ); ?>"><?php esc_html_e( 'Customer Reviews', 'salu-dxbtz' ); ?></a></li>
			</ul>
		</nav>

		<nav class="footer-col" aria-labelledby="footer-services">
			<h2 class="footer-title" id="footer-services"><?php esc_html_e( 'Our services', 'salu-dxbtz' ); ?></h2>
			<ul class="footer-links">
				<li><a href="<?php echo esc_url( salu_page_url( 'industrial-automotive-spare-parts' ) ); ?>"><?php esc_html_e( 'Industrial Spare Parts', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'industrial-automotive-spare-parts' ) ); ?>"><?php esc_html_e( 'Automotive Spare Parts', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'electronics-technology' ) ); ?>"><?php esc_html_e( 'Electronics & Technology', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'wholesale-business-procurement' ) ); ?>"><?php esc_html_e( 'Wholesale Procurement', 'salu-dxbtz' ); ?></a></li>
				<li><a href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Product Sourcing', 'salu-dxbtz' ); ?></a></li>
			</ul>
		</nav>

		<div class="footer-col">
			<h2 class="footer-title"><?php esc_html_e( 'Contact', 'salu-dxbtz' ); ?></h2>
			<ul class="footer-links footer-contact">
				<?php if ( '' !== $salu_address ) : ?>
					<li class="muted"><?php echo nl2br( esc_html( $salu_address ) ); ?></li>
				<?php endif; ?>
				<?php if ( '' !== $salu_phone ) : ?>
					<li><a href="<?php echo esc_attr( 'tel:' . preg_replace( '/[^\d+]/', '', $salu_phone ) ); ?>"><?php echo esc_html( $salu_phone ); ?></a></li>
				<?php endif; ?>
				<?php if ( '' !== $salu_email ) : ?>
					<li><a href="<?php echo esc_attr( 'mailto:' . $salu_email ); ?>"><?php echo esc_html( $salu_email ); ?></a></li>
				<?php endif; ?>
				<?php if ( '' !== $salu_wa ) : ?>
					<li><a href="<?php echo esc_url( $salu_wa ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp', 'salu-dxbtz' ); ?></a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>

	<div class="container footer-bottom">
		<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> SALU DXBTZ. <?php esc_html_e( 'All rights reserved.', 'salu-dxbtz' ); ?></p>
		<?php if ( ! empty( $salu_legal ) ) : ?>
			<ul class="footer-legal">
				<?php foreach ( $salu_legal as $salu_item ) : ?>
					<li><a href="<?php echo esc_url( $salu_item['url'] ); ?>"><?php echo esc_html( $salu_item['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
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
