<?php
/** World Shading: managed customisation module. */
defined( 'ABSPATH' ) || exit;

/** Reference features are public only after deliberate publication of layout 33001. */
function wsc_reference_product_enabled( $product_id = 0 ) {
    if ( 'woodmart' !== get_template() ) { return false; }
    if ( $product_id ) {
        if ( 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) { return false; }
    } elseif ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return false;
    }
    if ( 'publish' === get_post_status( 33001 ) ) { return true; }
    return 'draft' === get_post_status( 33001 ) && isset( $_GET['wsc_layout_preview'] )
        && is_string( $_GET['wsc_layout_preview'] ) && '33001' === $_GET['wsc_layout_preview']
        && current_user_can( 'edit_post', 33001 );
}

/** Keep public pagination canonical, while preserving authorized draft preview links. */
function wsc_reference_review_pagination_args( $args, $product_id = 0 ) {
    $query = array( 'cpage' => '%#%' );
    $preview = 'draft' === get_post_status( 33001 );
    if ( $preview ) { $query['wsc_layout_preview'] = '33001'; }
    $args['base'] = add_query_arg( $query, get_permalink( $product_id ?: get_queried_object_id() ) );
    $args['format'] = '';
    $args['add_args'] = $preview ? array( 'wsc_layout_preview' => '33001' ) : array();
    $args['add_fragment'] = '#comments';
    return $args;
}

/* Automatic specification identity and native review pages. */
add_action( 'wp', static function () {
    if ( ! wsc_reference_product_enabled() ) { return; }
    add_filter( 'pre_option_page_comments', '__return_true' );
    add_filter( 'pre_option_comments_per_page', static function () { return 6; } );
    add_filter( 'pre_option_default_comments_page', static function () { return 'oldest'; } );
    if ( 'draft' === get_post_status( 33001 ) ) {
        add_filter( 'get_comments_pagenum_link', static function ( $url ) {
            return add_query_arg( 'wsc_layout_preview', '33001', $url );
        } );
    }
    add_action( 'woocommerce_product_additional_information', static function () {
        echo '<div class="wsc-specifications-layout">';
    }, 5 );
    add_action( 'woocommerce_product_additional_information', static function ( $product ) {
        if ( ! $product instanceof WC_Product ) { echo '</div>'; return; }
        echo '<aside class="wsc-specification-identity" aria-label="Product and brand"><h3>' . esc_html( $product->get_name() ) . '</h3>';
        $brands = get_the_terms( $product->get_id(), 'product_brand' );
        if ( $brands && ! is_wp_error( $brands ) ) {
            foreach ( $brands as $brand ) {
                $url = get_term_link( $brand );
                $image_id = (int) get_term_meta( $brand->term_id, 'thumbnail_id', true );
                if ( is_wp_error( $url ) ) { continue; }
                echo '<a class="wsc-specification-brand" href="' . esc_url( $url ) . '">';
                if ( $image_id ) {
                    echo wp_get_attachment_image( $image_id, 'medium', false, array( 'alt' => $brand->name ) );
                } else { echo esc_html( $brand->name ); }
                echo '</a>';
            }
        }
        echo '</aside></div>';
    }, 20 );
}, 20 );
