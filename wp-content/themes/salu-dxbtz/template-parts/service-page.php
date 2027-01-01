<?php
/**
 * Service page layout: banner, featured product, product grid, lists, call to action.
 *
 * Expects the current post (inside the loop). Optional $args:
 *  - eyebrow (string)
 *  - lead    (string)
 *  - groups  (array of array( 'heading' => string, 'items' => string[] ))
 *  - photos  (products from salu_product_list(); the first one is featured)
 *  - banner  (array from salu_photo_items( '<page>_banner' ); the first is the banner photo)
 *
 * @package SALU_DXBTZ
 */

$args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'eyebrow' => '',
		'lead'    => '',
		'groups'  => array(),
		'photos'  => array(),
		'banner'  => array(),
	)
);

$salu_group_icons = array( 'gear', 'bolt', 'cart', 'chip', 'shield', 'truck' );

// Banner photo: the first item of the page's banner slot.
$salu_banner_photo = ! empty( $args['banner'] ) ? $args['banner'][0] : null;
?>

<?php
salu_render_page_banner(
	'',
	array(
		'eyebrow' => $args['eyebrow'],
		'title'   => salu_page_label(),
		'lead'    => $args['lead'],
		'crumbs'  => array(
			array( 'label' => __( 'Home', 'salu-dxbtz' ), 'url' => home_url( '/' ) ),
			array( 'label' => salu_page_label() ),
		),
		'actions' => array(
			array(
				'label' => __( 'Request a Quote', 'salu-dxbtz' ),
				'url'   => salu_page_url( 'contact' ),
				'style' => 'btn-primary',
			),
		),
		'photo'   => $salu_banner_photo,
	)
);
?>

<?php
$salu_photos = $args['photos'];
if ( ! empty( $salu_photos ) ) :
	$salu_featured = array_shift( $salu_photos );
	?>
	<section class="section">
		<div class="container">
			<?php salu_render_product_feature( $salu_featured ); ?>
		</div>
	</section>

	<?php if ( ! empty( $salu_photos ) ) : ?>
		<section class="section section-alt">
			<div class="container">
				<header class="section-head">
					<h2><?php echo esc_html( salu_page_label() ); ?></h2>
				</header>
				<div class="product-tools" data-product-search>
					<label class="product-search">
						<span class="screen-reader-text"><?php esc_html_e( 'Search products', 'salu-dxbtz' ); ?></span>
						<input type="search" class="product-search-input" placeholder="<?php esc_attr_e( 'Search by name or description', 'salu-dxbtz' ); ?>" autocomplete="off" aria-controls="product-grid" />
					</label>
					<p class="product-count" aria-live="polite"></p>
					<button type="button" class="btn btn-ghost btn-sm product-clear" hidden><?php esc_html_e( 'Clear search', 'salu-dxbtz' ); ?></button>
				</div>
				<div class="photo-grid" id="product-grid">
					<?php foreach ( $salu_photos as $salu_photo ) : ?>
						<?php salu_render_product_card( $salu_photo ); ?>
					<?php endforeach; ?>
				</div>
				<div class="product-empty" hidden>
					<p><?php esc_html_e( 'No products match your search. Try another word, or send us the product you need and we will source it.', 'salu-dxbtz' ); ?></p>
					<a class="btn btn-primary btn-sm" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
				</div>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php if ( ! empty( $args['groups'] ) ) : ?>
	<section class="section">
		<div class="container">
			<div class="cards-grid cards-grid--<?php echo esc_attr( (string) min( 3, count( $args['groups'] ) ) ); ?>">
				<?php foreach ( $args['groups'] as $index => $group ) : ?>
					<article class="card">
						<?php $salu_icon_name = isset( $group['icon'] ) ? $group['icon'] : $salu_group_icons[ $index % count( $salu_group_icons ) ]; ?>
						<span class="card-icon"><?php echo salu_icon( $salu_icon_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG. ?></span>
						<h2 class="card-title"><?php echo esc_html( $group['heading'] ); ?></h2>
						<ul class="check-list">
							<?php foreach ( $group['items'] as $item ) : ?>
								<li><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ul>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
	<section class="section section-alt">
		<div class="container narrow prose">
			<?php the_content(); ?>
		</div>
	</section>
<?php endif; ?>

<section class="cta-band">
	<div class="container cta-inner">
		<div>
			<h2><?php echo esc_html( salu_text( 'service_cta_title' ) ); ?></h2>
			<p><?php echo esc_html( salu_text( 'service_cta_text' ) ); ?></p>
		</div>
		<a class="btn btn-primary" href="<?php echo esc_url( salu_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Request a Quotation', 'salu-dxbtz' ); ?></a>
	</div>
</section>
