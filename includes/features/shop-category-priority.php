<?php
namespace WorldShading\Custom\ShopCategoryPriority;

defined( 'ABSPATH' ) || exit;

const META_KEY = '_wsc_shop_priority';
const DEFAULT_PRIORITY = 30;

function priority_map() {
    $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
    if ( is_wp_error( $terms ) || ! $terms ) {
        return array();
    }
    update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
    $defaults = array(
        'pvc-fabrics' => 10, 'acrylic-fabric' => 10,
        'hdpe-shade-net' => 20, 'garden-shade-net' => 20,
        'accessories-ss-gi' => 40, 'iron-accessories' => 40, 'sunshade-accessories' => 40,
        'building-materials-tools' => 40, 'machinery' => 40, 'sewing-machine' => 40,
    );
    $by_id = array_column( $terms, null, 'term_id' );
    $map = array();
    foreach ( $terms as $term ) {
        $ancestor = $term;
        $seen = array();
        $priority = null;
        while ( $ancestor && ! isset( $seen[ $ancestor->term_id ] ) ) {
            $value = get_term_meta( $ancestor->term_id, META_KEY, true );
            if ( '' !== $value ) {
                $priority = (int) $value;
                break;
            }
            if ( isset( $defaults[ $ancestor->slug ] ) ) {
                $priority = $defaults[ $ancestor->slug ];
                break;
            }
            $seen[ $ancestor->term_id ] = true;
            $ancestor = $by_id[ $ancestor->parent ] ?? null;
        }
        $map[ $term->term_id ] = array( 'priority' => $priority, 'tt_id' => (int) $term->term_taxonomy_id );
    }
    return $map;
}

function order_shop_products( $orderby, $query ) {
    if ( ! $query->is_main_query() || ! $query->is_post_type_archive( 'product' ) ||
        $query->is_tax() || $query->is_search() || $query->is_feed() ||
        'product_query' !== $query->get( 'wc_query' ) || 'menu_order title' !== $query->get( 'orderby' ) ) {
        return $orderby;
    }
    $ids = array();
    foreach ( priority_map() as $entry ) {
        // An ordinary category does not cancel a specifically ranked category.
        if ( null !== $entry['priority'] ) {
            $ids[ $entry['priority'] ][] = $entry['tt_id'];
        }
    }
    ksort( $ids, SORT_NUMERIC );
    global $wpdb;
    $cases = array();
    foreach ( $ids as $rank => $term_ids ) {
        $list = implode( ',', $term_ids );
        $cases[] = "WHEN EXISTS (SELECT 1 FROM {$wpdb->term_relationships} AS rel WHERE rel.object_id = {$wpdb->posts}.ID AND rel.term_taxonomy_id IN ($list)) THEN $rank";
    }
    return $cases ? 'CASE ' . implode( ' ', $cases ) . ' ELSE ' . DEFAULT_PRIORITY . ' END ASC, ' . $orderby . ", {$wpdb->posts}.ID ASC" : $orderby;
}
add_filter( 'posts_orderby', __NAMESPACE__ . '\order_shop_products', 20, 2 );

function field( $term_id = 0 ) {
    $value = $term_id ? get_term_meta( $term_id, META_KEY, true ) : '';
    $effective = $term_id ? ( priority_map()[ $term_id ]['priority'] ?? DEFAULT_PRIORITY ) : '';
    wp_nonce_field( 'wsc_shop_priority', 'wsc_shop_priority_nonce', false );
    printf( '<input type="number" id="wsc_shop_priority" name="wsc_shop_priority" min="0" max="9999" step="1" value="%s" placeholder="%s" aria-describedby="wsc-priority-help">', esc_attr( $value ), esc_attr( $effective ) );
    echo '<p class="description" id="wsc-priority-help">Lower numbers appear first on the main Shop page. Leave blank to use the category default or inherit the parent priority. Other categories default to 30.</p>';
}

add_action( 'product_cat_edit_form_fields', function ( $term ) {
    echo '<tr class="form-field"><th scope="row"><label for="wsc_shop_priority">Shop priority</label></th><td>';
    field( $term->term_id );
    echo '</td></tr>';
} );
add_action( 'product_cat_add_form_fields', function () {
    echo '<div class="form-field"><label for="wsc_shop_priority">Shop priority</label>';
    field();
    echo '</div>';
} );

function save_field( $term_id ) {
    if ( ! isset( $_POST['wsc_shop_priority'], $_POST['wsc_shop_priority_nonce'] ) ||
        ! is_string( $_POST['wsc_shop_priority_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wsc_shop_priority_nonce'] ) ), 'wsc_shop_priority' ) ||
        ! current_user_can( 'edit_term', $term_id ) || ! is_string( $_POST['wsc_shop_priority'] ) ) {
        return;
    }
    $value = trim( wp_unslash( $_POST['wsc_shop_priority'] ) );
    if ( '' === $value ) {
        $changed = delete_term_meta( $term_id, META_KEY );
    } elseif ( preg_match( '/^[0-9]{1,4}$/D', $value ) ) {
        $changed = update_term_meta( $term_id, META_KEY, (int) $value );
    } else {
        return;
    }
    if ( $changed && ! is_wp_error( $changed ) ) {
        clean_term_cache( $term_id, 'product_cat' );
        do_action( 'litespeed_purge_all' );
    }
}
add_action( 'created_product_cat', __NAMESPACE__ . '\save_field' );
add_action( 'edited_product_cat', __NAMESPACE__ . '\save_field' );

add_filter( 'manage_edit-product_cat_columns', function ( $columns ) {
    $columns['wsc_shop_priority'] = 'Shop priority';
    return $columns;
} );
add_filter( 'manage_product_cat_custom_column', function ( $output, $column, $term_id ) {
    if ( 'wsc_shop_priority' !== $column ) {
        return $output;
    }
    static $map = null;
    if ( null === $map ) {
        $map = priority_map();
    }
    return esc_html( $map[ $term_id ]['priority'] ?? DEFAULT_PRIORITY );
}, 10, 3 );
