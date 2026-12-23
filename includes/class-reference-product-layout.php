<?php
/** Dynamic, read-only content for the separate reference product template. */
defined( 'ABSPATH' ) || exit;

final class WSC_Reference_Product_Layout {
    private $content = array();

    public function __construct() {
        add_filter( 'elementor/widget/render_content', array( $this, 'title_badges' ), 30, 2 );
        add_filter( 'woocommerce_product_tabs', array( $this, 'tabs' ), 120 );
        add_filter( 'woocommerce_product_get_image_id', array( $this, 'gallery_cover' ), 20, 2 );
        add_filter( 'woocommerce_product_get_gallery_image_ids', array( $this, 'gallery_order' ), 20, 2 );
    }

    private function context_product() {
        global $product;
        if ( $product && is_callable( array( $product, 'get_description' ) ) ) { return $product; }
        // WoodMart's Elementor canvas uses the document's native preview-product setting.
        if ( isset( $_GET['elementor-preview'] ) && '33001' === $_GET['elementor-preview'] ) {
            $settings = get_post_meta( 33001, '_elementor_page_settings', true );
            return ! empty( $settings['wd_preview_post'] ) ? wc_get_product( (int) $settings['wd_preview_post'] ) : false;
        }
        return false;
    }

    private function pilot( $product ) {
        return $product && in_array( (int) $product->get_id(), array( 29990, 29982, 30044 ), true );
    }

    public function gallery_cover( $image, $product ) {
        if ( $this->pilot( $product ) ) {
            $gallery = $product->get_gallery_image_ids( 'edit' );
            if ( $gallery ) { return (int) reset( $gallery ); }
        }
        return $image;
    }

    public function gallery_order( $gallery, $product ) {
        if ( ! $this->pilot( $product ) || ! $gallery ) { return $gallery; }
        array_shift( $gallery );
        $featured = (int) $product->get_image_id( 'edit' );
        if ( $featured ) { array_unshift( $gallery, $featured ); }
        return array_values( array_unique( array_map( 'intval', $gallery ) ) );
    }

    public function title_badges( $content, $widget ) {
        if ( '440231d' !== $widget->get_id() ) { return $content; }
        $product = $this->context_product();
        if ( ! $product ) { return $content; }
        $brands = get_the_terms( $product->get_id(), 'product_brand' );
        $categories = get_the_terms( $product->get_id(), 'product_cat' );
        $badges = '';
        if ( $brands && ! is_wp_error( $brands ) ) {
            $brand = reset( $brands );
            $badges .= '<span class="wsc-reference-brand-tag">' . esc_html( $brand->name ) . '</span>';
        }
        if ( $categories && ! is_wp_error( $categories ) ) {
            $category = reset( $categories );
            $ancestors = get_ancestors( $category->term_id, 'product_cat', 'taxonomy' );
            if ( $ancestors ) {
                $top = get_term( end( $ancestors ), 'product_cat' );
                if ( $top && ! is_wp_error( $top ) ) { $category = $top; }
            }
            $badges .= '<span class="wsc-reference-category-tag" title="' . esc_attr( $category->name ) . '">' . esc_html( $category->name ) . '</span>';
        }
        return ( $badges ? '<div class="wsc-reference-badges">' . $badges . '</div>' : '' ) . $content;
    }

    private function description_html( $product ) {
        $id = $product->get_id();
        if ( ! isset( $this->content[ $id ] ) ) {
            $this->content[ $id ] = apply_filters( 'the_content', $product->get_description() );
        }
        return $this->content[ $id ];
    }

    public function tabs( $tabs ) {
        $product = $this->context_product();
        if ( ! $product ) { return $tabs; }
        if ( isset( $tabs['description'] ) ) { $tabs['description']['callback'] = array( $this, 'description' ); }
        return $tabs;
    }

    public function description() {
        $product = $this->context_product();
        if ( ! $product ) { return; }
        echo '<div class="wsc-reference-description"><div class="wsc-reference-description-copy"><h2>Product description</h2>';
        echo $this->description_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Existing WooCommerce description, formatted through the_content as in the native tab.
        echo '</div>';
        $image_id = (int) $product->get_image_id( 'edit' );
        if ( $image_id ) {
            echo '<figure class="wsc-reference-description-image">';
            echo wp_get_attachment_image( $image_id, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) );
            echo '</figure>';
        }
        echo '</div>';
    }

}
