<?php
/** World Shading: managed customisation module. */
defined( 'ABSPATH' ) || exit;



add_action( 'wp', static function () {
    if ( ! wsc_reference_product_enabled() ) { return; }
    set_query_var( 'comments_per_page', 6 );
    add_filter( 'woodmart_comment_pagination_args', 'wsc_reference_review_pagination_args' );
    add_action( 'wp_footer', static function () {
        $config = 'var wscReviewPages = ' . wp_json_encode( array( 'endpoint' => admin_url( 'admin-ajax.php' ), 'productId' => get_queried_object_id(), 'preview' => 'draft' === get_post_status( 33001 ) ) ) . ';';
        $script = file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/product-review-pagination.js' );
        wp_print_inline_script_tag( $config . $script, array( 'id' => 'wsc-draft-review-pages' ) );
    }, 35 );
}, 21 );


add_action( 'wp', static function () {
    if ( ! wsc_reference_product_enabled() ) { return; }
    add_filter( 'woodmart_product_reviews_args', static function ( $args ) { $args['offset'] = 0; $args['paged'] = 0; $args['number'] = 0; return $args; } );
}, 22 );


/* Apply the same review settings to WoodMart's read-only section requests for all visitors. */
$wsc_prepare_reference_reviews = static function () {
    $product_id = isset( $_GET['product_id'] ) && is_scalar( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
    if ( ! $product_id || ! wsc_reference_product_enabled( $product_id ) ) { return; }
    // paginate_links() merges the current request query into its generated URLs.
    // Give it the product URL rather than admin-ajax.php's action/product_id query.
    add_filter( 'get_pagenum_link', static function ( $url ) use ( $product_id ) {
        return get_permalink( $product_id );
    }, 100 );
    $GLOBALS['product'] = wc_get_product( $product_id );
    $page = isset( $_GET['cpage'] ) && is_scalar( $_GET['cpage'] ) ? max( 1, absint( $_GET['cpage'] ) ) : 1;
    set_query_var( 'cpage', $page );
    add_filter( 'woocommerce_product_review_list_args', static function ( $args ) use ( $page ) { $args['page'] = $page; $args['per_page'] = 6; return $args; } );
    set_query_var( 'comments_per_page', 6 );
    add_filter( 'pre_option_page_comments', '__return_true' );
    add_filter( 'pre_option_comments_per_page', static function () { return 6; } );
    add_filter( 'pre_option_default_comments_page', static function () { return 'oldest'; } );
    add_filter( 'woodmart_product_reviews_args', static function ( $args ) { $args['offset'] = 0; $args['paged'] = 0; $args['number'] = 0; return $args; } );
    add_filter( 'woodmart_comment_pagination_args', static function ( $args ) use ( $product_id ) {
        return wsc_reference_review_pagination_args( $args, $product_id );
    } );
};
add_action( 'wp_ajax_woodmart_filter_review', $wsc_prepare_reference_reviews, 1 );
add_action( 'wp_ajax_nopriv_woodmart_filter_review', $wsc_prepare_reference_reviews, 1 );
unset( $wsc_prepare_reference_reviews );


/* Old draft pagination links must not force the initial view down to reviews. */
add_action( 'wp_head', static function () {
    if ( ! isset( $_GET['wsc_layout_preview'] ) || ! is_string( $_GET['wsc_layout_preview'] ) || '33001' !== $_GET['wsc_layout_preview'] || 'draft' !== get_post_status( 33001 ) || ! current_user_can( 'edit_post', 33001 ) || ! function_exists( 'is_product' ) || ! is_product() ) { return; }
    wp_print_inline_script_tag( "(function(){var u=new URL(location.href);if(!u.searchParams.has('cpage')||!/^#(?:comments|reviews|tab-reviews)$/.test(u.hash))return;u.searchParams.delete('cpage');u.hash='';history.replaceState(history.state,'',u.href);if('scrollRestoration' in history)history.scrollRestoration='manual';window.scrollTo(0,0);window.addEventListener('pageshow',function(){window.scrollTo(0,0);},{once:true});})();", array( 'id' => 'wsc-draft-review-anchor-reset' ) );
}, 1 );
