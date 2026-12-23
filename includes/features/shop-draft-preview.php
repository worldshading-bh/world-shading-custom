<?php
/** World Shading: managed customisation module. */
defined( 'ABSPATH' ) || exit;

/** Admin-only shop draft preview; no public layout or condition is changed. */
add_action( 'wp', static function () {
    if ( is_admin() || ! isset( $_GET['wsc_shop_preview'] ) || ! is_string( $_GET['wsc_shop_preview'] ) || '33040' !== $_GET['wsc_shop_preview']
        || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', 33040 )
        || 'draft' !== get_post_status( 33040 ) || 'woodmart' !== get_template()
        || ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() )
        || ! class_exists( '\XTS\Modules\Layouts\Global_Data' ) ) { return; }
    if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
    \XTS\Modules\Layouts\Global_Data::get_instance()->set_data( 'layout_id', 33040 );
    add_filter( 'woodmart_layout_id', static function ( $id ) {
        return in_array( (int) $id, array( 1294, 1295, 840, 33040 ), true ) ? 33040 : $id;
    }, 99 );
    add_filter( 'term_link', static function ( $url, $term, $taxonomy ) {
        return ( 'product_cat' === $taxonomy || 'product_brand' === $taxonomy || 0 === strpos( $taxonomy, 'pa_' ) ) ? add_query_arg( 'wsc_shop_preview', 33040, $url ) : $url;
    }, 99, 3 );
    add_filter( 'elementor/widget/render_content', static function ( $html, $widget ) {
        if ( ! in_array( $widget->get_name(), array( 'wd_sidebar', 'wd_shop_archive_active_filters' ), true ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) { return $html; }
        $tags = new WP_HTML_Tag_Processor( $html );
        while ( $tags->next_tag( 'A' ) ) {
            $href = $tags->get_attribute( 'href' );
            if ( is_string( $href ) && 0 === strpos( $href, home_url( '/' ) ) ) {
                $tags->set_attribute( 'href', add_query_arg( 'wsc_shop_preview', 33040, $href ) );
            }
        }
        return $tags->get_updated_html();
    }, 99, 2 );
    add_action( 'admin_bar_menu', static function ( $bar ) {
        $bar->add_node( array( 'id' => 'wsc-shop-draft', 'title' => 'DRAFT shop preview — not live', 'href' => admin_url( 'post.php?post=33040&action=elementor' ) ) );
    }, 100 );
}, 5 );


