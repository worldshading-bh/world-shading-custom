<?php
namespace WorldShading\Custom\ShopCategoryPriority;

defined( 'ABSPATH' ) || exit;

const META_KEY = '_wsc_shop_priority';
// Convert existing fabric and net positions into editable values once.
function migrate_priorities() {
    if ( get_option( 'wsc_shop_priority_migrated' ) ) {
        return;
    }
    $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
    if ( is_wp_error( $terms ) ) {
        return;
    }
    $initial = array( 'pvc-fabrics' => 10, 'acrylic-fabric' => 10, 'hdpe-shade-net' => 20, 'garden-shade-net' => 20 );
    foreach ( $terms as $term ) {
        if ( isset( $initial[ $term->slug ] ) ) {
            add_term_meta( $term->term_id, META_KEY, $initial[ $term->slug ], true );
        }
    }
    update_option( 'wsc_shop_priority_migrated', 1, false );
    do_action( 'litespeed_purge_all' );
}
add_action( 'admin_init', __NAMESPACE__ . '\migrate_priorities' );

function priority_map() {
    $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
    if ( is_wp_error( $terms ) || ! $terms ) {
        return array();
    }
    update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
    $by_id = array_column( $terms, null, 'term_id' );
    $map = array();
    foreach ( $terms as $term ) {
        $source = $term;
        $priority = null;
        $seen = array();
        while ( $source && ! isset( $seen[ $source->term_id ] ) ) {
            $value = get_term_meta( $source->term_id, META_KEY, true );
            if ( '' !== $value ) {
                $priority = (int) $value;
                break;
            }
            $seen[ $source->term_id ] = true;
            $source = $by_id[ $source->parent ] ?? null;
        }
        $map[ $term->term_id ] = array(
            'priority' => $priority,
            'inherited' => null !== $priority && $source->term_id !== $term->term_id,
            'tt_id' => (int) $term->term_taxonomy_id,
            'parent' => (int) $term->parent,
        );
    }
    return $map;
}

function order_shop_products( $orderby, $query ) {
    if ( ! $query->is_main_query() || ! $query->is_post_type_archive( 'product' ) ||
        $query->is_tax() || $query->is_search() || $query->is_feed() ||
        'product_query' !== $query->get( 'wc_query' ) || 'menu_order title' !== $query->get( 'orderby' ) ) {
        return $orderby;
    }
    $map = priority_map();
    $ranked = array_filter( $map, static function ( $entry ) {
        return null !== $entry['priority'];
    } );
    if ( ! $ranked ) {
        return $orderby;
    }
    // get_terms returns name order. The stable sort preserves that order for equal ranks.
    uasort( $ranked, static function ( $a, $b ) {
        return $a['priority'] <=> $b['priority'];
    } );
    $descendants = array();
    foreach ( $ranked as $entry ) {
        $parent = $entry['parent'];
        $seen = array();
        while ( isset( $map[ $parent ] ) && ! isset( $seen[ $parent ] ) ) {
            $descendants[ $parent ][] = $entry['tt_id'];
            $seen[ $parent ] = true;
            $parent = $map[ $parent ]['parent'];
        }
    }
    global $wpdb;
    $assigned = "SELECT 1 FROM {$wpdb->term_relationships} AS rel WHERE rel.object_id = {$wpdb->posts}.ID AND rel.term_taxonomy_id";
    $cases = array();
    foreach ( $ranked as $id => $entry ) {
        $match = "EXISTS ($assigned = {$entry['tt_id']})";
        if ( isset( $descendants[ $id ] ) ) {
            $children = implode( ',', $descendants[ $id ] );
            $match .= " AND NOT EXISTS ($assigned IN ($children))";
        }
        $cases[] = 'WHEN ' . $match . ' THEN ' . count( $cases );
    }
    return 'CASE ' . implode( ' ', $cases ) . ' ELSE ' . count( $cases ) .
        " END ASC, {$wpdb->posts}.post_title ASC, {$wpdb->posts}.ID ASC";

}
add_filter( 'posts_orderby', __NAMESPACE__ . '\order_shop_products', 20, 2 );

function field( $term_id = 0 ) {
    $value = $term_id ? get_term_meta( $term_id, META_KEY, true ) : '';
    wp_nonce_field( 'wsc_shop_priority', 'wsc_shop_priority_nonce', false );
    printf( '<input type="number" id="wsc_shop_priority" name="wsc_shop_priority" min="0" max="9999" step="1" value="%s" placeholder="Automatic" aria-describedby="wsc-priority-help">', esc_attr( $value ) );
    echo '<p class="description" id="wsc-priority-help">Lower numbers appear first on the main Shop page. Leave blank to use the nearest parent priority. Products without a ranked category come last. Equal priorities sort by category name, then product name.</p>';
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
    $entry = $map[ $term_id ] ?? null;
    if ( ! isset( $entry['priority'] ) ) {
        return 'Unranked';
    }
    return esc_html( $entry['priority'] . ( $entry['inherited'] ? ' (inherited)' : '' ) );
}, 10, 3 );
