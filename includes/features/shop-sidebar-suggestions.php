<?php
/** Related-category fallback for an otherwise empty native shop sidebar. */
defined( 'ABSPATH' ) || exit;

function wsc_shop_sidebar_is_empty( $html ) {
    $content = preg_replace( '#<(style|script)\b[^>]*>.*?</\1>#is', '', $html );
    $content = preg_replace( '#<!--.*?-->#s', '', $content );
    return '' === trim( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ) )
        && ! preg_match( '#<(input|select|button|img|svg|iframe|video|a)\b#i', $content );
}

function wsc_shop_sidebar_related_categories( $term ) {
    $args = array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 3,
        'orderby' => 'count', 'order' => 'DESC', 'exclude' => array( (int) $term->term_id ) );
    // A leaf category suggests siblings; a root category first suggests its children.
    $args['parent'] = $term->parent ? (int) $term->parent : (int) $term->term_id;
    $terms = get_terms( $args );
    if ( is_wp_error( $terms ) ) { return array(); }
    if ( ! $terms && ! $term->parent ) {
        $args['parent'] = 0;
        $terms = get_terms( $args );
    }
    return is_wp_error( $terms ) ? array() : $terms;
}

function wsc_shop_category_suggestion_image_id( $term ) {
    $assigned = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
    if ( $assigned ) { return $assigned; }
    $version = class_exists( 'WC_Cache_Helper' ) ? WC_Cache_Helper::get_transient_version( 'product' ) : '1';
    $key = 'wsc_cat_image_' . (int) $term->term_id . '_' . md5( $version );
    $cached = get_transient( $key );
    if ( false !== $cached ) { return (int) $cached; }
    $tax_query = array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => array( (int) $term->term_id ) ) );
    if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
        $visibility = wc_get_product_visibility_term_ids();
        if ( ! empty( $visibility['exclude-from-catalog'] ) ) {
            $tax_query[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array( $visibility['exclude-from-catalog'] ), 'operator' => 'NOT IN' );
        }
    }
    $products = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish',
        'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC',
        'no_found_rows' => true, 'suppress_filters' => false, 'tax_query' => $tax_query,
        'meta_query' => array( array( 'key' => '_thumbnail_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ) ) ) );
    $image_id = $products ? (int) get_post_thumbnail_id( $products[0] ) : 0;
    // Cache both a match and a miss; product changes invalidate the WooCommerce version.
    set_transient( $key, $image_id, HOUR_IN_SECONDS );
    return $image_id;
}

add_filter( 'elementor/widget/render_content', static function ( $html, $widget ) {
    if ( 'wd_sidebar' !== $widget->get_name() || ! wsc_shop_compact_enabled()
        || ! is_product_category() || ! wsc_shop_sidebar_is_empty( $html ) ) { return $html; }
    $term = get_queried_object();
    if ( ! $term instanceof WP_Term || 'product_cat' !== $term->taxonomy ) { return $html; }
    $terms = wsc_shop_sidebar_related_categories( $term );
    if ( ! $terms ) { return $html; }
    $cards = '';
    foreach ( $terms as $related ) {
        $url = get_term_link( $related );
        if ( is_wp_error( $url ) ) { continue; }
        $image_id = wsc_shop_category_suggestion_image_id( $related );
        $image = $image_id ? wp_get_attachment_image( $image_id, 'thumbnail', false,
            array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ) : '';
        // Keep an initial only when neither the category nor its products have an image.
        if ( ! $image ) { $image = '<span aria-hidden="true" class="wsc-related-initial">' . esc_html( function_exists( 'mb_substr' ) ? mb_substr( $related->name, 0, 1 ) : substr( $related->name, 0, 1 ) ) . '</span>'; }
        $cards .= '<a class="wsc-related-category" href="' . esc_url( $url ) . '"><span class="wsc-related-thumb">' . $image . '</span><span class="wsc-related-name">' . esc_html( $related->name ) . '</span><span class="wsc-related-chevron" aria-hidden="true">&#8250;</span></a>';
    }
    if ( ! $cards ) { return $html; }
    $contact = get_page_by_path( 'contact-us' );
    $help = $contact && 'publish' === $contact->post_status ? '<a class="wsc-related-help" href="' . esc_url( get_permalink( $contact ) ) . '">' . esc_html__( 'Need help choosing?', 'world-shading-custom' ) . ' <span aria-hidden="true">&#8594;</span></a>' : '';
    return $html . '<nav class="wsc-sidebar-suggestions" aria-label="' . esc_attr__( 'Related categories', 'world-shading-custom' ) . '"><h3>' . esc_html__( 'Explore related categories', 'world-shading-custom' ) . '</h3><div class="wsc-related-categories">' . $cards . '</div>' . $help . '</nav>';
}, 100, 2 );
