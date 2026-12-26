<?php

defined( 'ABSPATH' ) || exit;

/**
 * One map per site, including categories with no matching photo by omission.
 * Only direct, public catalogue products can supply a fallback.
 */
function wsc_category_product_images( $reset = false ) {
    global $wpdb;
    static $maps = array();
    $site = get_current_blog_id();
    $key = 'wsc_category_product_images_v1';
    if ( $reset ) {
        unset( $maps[ $site ] );
        delete_transient( $key );
        return array();
    }
    if ( isset( $maps[ $site ] ) ) {
        return $maps[ $site ];
    }
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return $maps[ $site ] = $cached;
    }
    if ( ! function_exists( 'wc_get_product_visibility_term_ids' ) ) {
        return array();
    }

    $visibility = wc_get_product_visibility_term_ids();
    $omit = array( (int) ( $visibility['exclude-from-catalog'] ?? 0 ) );
    if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
        $omit[] = (int) ( $visibility['outofstock'] ?? 0 );
    }
    $blocked = implode( ',', $omit );
    $rows = $wpdb->get_results( "SELECT tt.term_id AS cat, MIN(img.ID) AS photo
        FROM {$wpdb->term_relationships} r
        JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=r.term_taxonomy_id AND tt.taxonomy='product_cat'
        JOIN {$wpdb->posts} p ON p.ID=r.object_id
        JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_thumbnail_id'
        JOIN {$wpdb->posts} img ON img.ID=CAST(m.meta_value AS UNSIGNED)
        WHERE p.post_type='product' AND p.post_status='publish' AND p.post_password=''
        AND img.post_type='attachment' AND img.post_mime_type LIKE 'image/%'
        AND img.post_status IN ('inherit','publish') AND NOT EXISTS
        (SELECT 1 FROM {$wpdb->term_relationships} v WHERE v.object_id=p.ID AND v.term_taxonomy_id IN ($blocked))
        GROUP BY tt.term_id" );
    $maps[ $site ] = array();
    if ( ! $wpdb->last_error && is_array( $rows ) ) {
        foreach ( $rows as $row ) {
            $maps[ $site ][ (int) $row->cat ] = (int) $row->photo;
        }
        set_transient( $key, $maps[ $site ], HOUR_IN_SECONDS );
    }
    return $maps[ $site ];
}

function wsc_clear_category_product_images() {
    wsc_category_product_images( true );
}

add_action( 'save_post_product', 'wsc_clear_category_product_images', 10, 0 );
add_action( 'delete_attachment', 'wsc_clear_category_product_images', 10, 0 );
add_action( 'update_option_woocommerce_hide_out_of_stock_items', 'wsc_clear_category_product_images', 10, 0 );
add_action( 'deleted_post', static function ( $id, $post ) {
    if ( 'product' === $post->post_type ) {
        wsc_clear_category_product_images();
    }
}, 10, 2 );
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $wsc_image_hook ) {
    add_action( $wsc_image_hook, static function ( $meta_id, $id, $key ) {
        if ( '_thumbnail_id' === $key && 'product' === get_post_type( $id ) ) {
            wsc_clear_category_product_images();
        }
    }, 10, 3 );
}
foreach ( array( 'added_term_relationship', 'deleted_term_relationships' ) as $wsc_image_hook ) {
    add_action( $wsc_image_hook, static function ( $id, $terms, $taxonomy ) {
        if ( in_array( $taxonomy, array( 'product_cat', 'product_visibility' ), true ) ) {
            wsc_clear_category_product_images();
        }
    }, 10, 3 );
}
unset( $wsc_image_hook );

function wsc_category_image_fallback( $value, $term_id, $meta_key ) {
    if ( null !== $value || 'thumbnail_id' !== $meta_key || ( is_admin() && ! wp_doing_ajax() )
        || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() ) {
        return $value;
    }
    // The full map bypasses this key-specific filter. Never change saved metadata.
    $metadata = get_term_meta( $term_id );
    if ( (int) ( $metadata['thumbnail_id'][0] ?? 0 ) > 0 || ! ( get_term( $term_id, 'product_cat' ) instanceof WP_Term ) ) {
        return $value;
    }
    $photo = wsc_category_product_images()[ $term_id ] ?? 0;
    return $photo ? array( (string) $photo ) : $value;
}

add_filter( 'get_term_metadata', 'wsc_category_image_fallback', 10, 3 );
