<?php
/** Render native WoodMart widgets in the real WooCommerce product query. */
defined( 'ABSPATH' ) || exit;
$wsc_preview = new WSC_Layout_Preview();
if ( ! $wsc_preview->is_allowed() ) {
	return;
}
\XTS\Modules\Layouts\Main::get_instance()->set_is_custom_layout( true );
$wsc_native_layout = \XTS\Modules\Layouts\Single_Product::get_instance();
$wsc_native_layout->before_template_content();
woodmart_enqueue_inline_style( 'woo-single-prod-builder' );
while ( have_posts() ) {
	the_post();
	?>
	<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'single-product-page entry-content' ); ?>>
		<?php echo woodmart_get_post_content( $wsc_preview->layout_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native renderer. ?>
	</div>
	<?php
}
$wsc_native_layout->after_template_content();
