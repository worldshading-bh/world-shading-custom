<?php
/**
 * Plugin Name: World Shading Custom
 * Description: Small, modular store features for World Shading. Includes per-product variation image swatches for WoodMart.
 * Version: 1.18.33
 * Update URI: https://github.com/worldshading-bh/world-shading-custom
 * Author: World Shading
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: GPL-3.0-or-later
 * Text Domain: world-shading-custom
 */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/includes/github-updates.php';
// Register before other plugins can load orders during startup.
require_once __DIR__ . '/includes/features/order-precision.php';

add_action( 'plugins_loaded', function () {
	if ( class_exists( 'WooCommerce' ) ) {
		require_once __DIR__ . '/includes/features/cart-shipping.php';
		require_once __DIR__ . '/includes/enquiries/enquiries.php';
		if ( ! function_exists( 'WorldShading\GoogleVerification\confirm_on_login' ) ) {
            require_once __DIR__ . '/includes/features/google-email-verification.php';
        }
        // Let the standalone registration plugin own its hooks during the handover.
        if ( ! function_exists( 'WorldShading\CustomerEmailAccess\enroll' ) ) {
            require_once __DIR__ . '/includes/features/customer-email-access/ws-customer-email-access.php';
        }
        // During upgrades the standalone module owns its hooks until deactivated.
		if ( ! function_exists( 'WorldShading\\FabricCuts\\cut_limit' ) ) {
			require_once __DIR__ . '/includes/features/quantity-per-add.php';
		}
		require_once __DIR__ . '/includes/attribute-swatch-defaults.php';
		require_once __DIR__ . '/includes/class-variation-image-swatches.php';
		new WSC_Variation_Image_Swatches();
		if ( is_admin() ) {
			require_once __DIR__ . '/includes/features/order-payment-column.php';
			require_once __DIR__ . '/includes/class-text-swatch-bulk.php';
			add_action( 'current_screen', array( 'WSC_Text_Swatch_Bulk', 'register_screen' ) );
			require_once __DIR__ . '/includes/class-catalogue-maintenance.php';
			new WSC_Catalogue_Maintenance();
		}
		$load_layout_styles = static function () {
			require_once __DIR__ . '/includes/class-layout-preview.php';
			new WSC_Layout_Preview();
		};
		$guided_editor = isset( $_GET['elementor-preview'] ) && is_string( $_GET['elementor-preview'] ) && in_array( $_GET['elementor-preview'], array( '32969', '33001' ), true );
		if ( isset( $_GET['wsc_layout_preview'] ) || $guided_editor ) {
			$load_layout_styles();
		} else {
			// No layout stylesheet is loaded on the ordinary store while this layout is a draft.
			add_action( 'wp', static function () use ( $load_layout_styles ) {
				$published_product = function_exists( 'is_product' ) && is_product() && ( 'publish' === get_post_status( 32969 ) || 'publish' === get_post_status( 33001 ) );
				$saved_layout_preview = is_preview() && in_array( (int) get_queried_object_id(), array( 32969, 33001 ), true ) && is_user_logged_in() && current_user_can( 'edit_post', (int) get_queried_object_id() );
				if ( $published_product || $saved_layout_preview ) {
					$load_layout_styles();
				}
			}, 5 );
		}
	}
} );


// Features are deliberately loaded in their original registration order.
foreach ( array(
    'performance-images.php',
    'catalogue-card-category.php',
    'category-image-fallback.php',
    'shop-draft-preview.php',
    'product-cards.php',
    'shop-compact.php',
    'shop-category-priority.php',
    'shop-sidebar-suggestions.php',
    'header-category-chooser.php',
    'product-draft-specifications.php',
    'product-draft-reviews.php',
    'checkout-draft-preview.php',
    'pickup-address.php',
    'mpgs-direct-redirect.php',
) as $module ) {
    require_once __DIR__ . '/includes/features/' . $module;
}


// Read-only ERPNext mapping helper. Keep this block together for rollback.
class WSC_ERP_Product_Mapping {
    public static function register() {
        add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 81 );
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'add_meta_boxes_product', array( __CLASS__, 'metabox' ) );
    }

    private static function allowed( $id ) {
        return $id && current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_post', $id );
    }

    private static function url( $id, $page = 1 ) {
        return add_query_arg( array( 'page' => 'wsc-erp-mapping', 'product_id' => $id, 'mapping_page' => $page ), admin_url( 'admin.php' ) );
    }

    private static function erp_url( $id, $variation_id = null ) {
        // Public ERP origin only; authentication stays in the user's ERP session.
        $origin = defined( 'WSC_ERP_MAPPING_ORIGIN' ) ? WSC_ERP_MAPPING_ORIGIN : 'https://erp.worldshading.com';
        $parts = wp_parse_url( $origin );
        if ( ! is_array( $parts ) || ( $parts['scheme'] ?? '' ) !== 'https' || empty( $parts['host'] ) ||
            isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ||
            ! in_array( $parts['path'] ?? '', array( '', '/' ), true ) ) {
            return self::url( $id );
        }
        return rtrim( $origin, '/' ) . '/desk#ws-woocommerce-link/' . absint( $id ) .
            '/' . ( null === $variation_id ? 'all' : absint( $variation_id ) ) . '/' . rawurlencode( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
    }

    public static function toolbar( $bar ) {
        if ( ! function_exists( 'wc_get_product' ) || ! is_admin_bar_showing() ) { return; }
        if ( is_admin() ) {
            $screen = get_current_screen();
            $id = $screen && 'post' === $screen->base && 'product' === $screen->post_type ? get_the_ID() : 0;
        } else {
            $id = function_exists( 'is_product' ) && is_product() ? get_queried_object_id() : 0;
        }
        if ( ! self::allowed( $id ) ) { return; }
        $bar->add_node( array( 'id' => 'wsc-erp-mapping', 'title' => 'ERPNext Mapping', 'href' => self::erp_url( $id ),
            'meta' => array( 'target' => '_blank', 'rel' => 'noopener', 'title' => 'Link this product to an ERPNext Item' ) ) );
    }

    public static function menu() {
        add_submenu_page( null, 'ERPNext Mapping', 'ERPNext Mapping', 'manage_woocommerce', 'wsc-erp-mapping', array( __CLASS__, 'page' ) );
    }

    public static function metabox( $post ) {
        if ( ! self::allowed( $post->ID ) ) { return; }
        add_meta_box( 'wsc-erp-mapping', 'ERPNext Mapping', array( __CLASS__, 'box' ), 'product', 'side', 'default' );
    }

    public static function box( $post ) {
        if ( ! self::allowed( $post->ID ) ) { return; }
        echo '<p><a class="button wsc-erp-popup" target="_blank" rel="noopener" href="' . esc_url( self::erp_url( $post->ID ) ) . '">Link ERPNext Item</a></p>';
    }

    private static function cell( $value, $label ) {
        echo '<td><input class="wsc-erp-value" readonly size="14" aria-label="' . esc_attr( $label ) . '" value="' . esc_attr( $value ) . '"> ';
        echo '<button type="button" class="button wsc-erp-copy" aria-label="' . esc_attr( 'Copy ' . $label ) . '">Copy</button></td>';
    }

    private static function number( $key ) {
        return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? absint( wp_unslash( $_GET[ $key ] ) ) : 0;
    }

    public static function page() {
        $id = self::number( 'product_id' );
        if ( ! self::allowed( $id ) ) { wp_die( 'You cannot view mappings for this product.', '', array( 'response' => 403 ) ); }
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : false;
        if ( ! $product || ! $product->is_type( array( 'simple', 'variable' ) ) ) {
            wp_die( 'Choose an existing simple or variable product.', '', array( 'response' => 404 ) );
        }
        $children = $product->is_type( 'variable' ) ? $product->get_children() : array( $id );
        $pages = max( 1, (int) ceil( count( $children ) / 25 ) );
        $page = min( $pages, max( 1, self::number( 'mapping_page' ) ) );
        $ids = array_slice( $children, ( $page - 1 ) * 25, 25 );
        echo '<div class="wrap"><h1>ERPNext Mapping</h1><h2>' . esc_html( $product->get_name( 'edit' ) ) . '</h2>';
        echo '<p><a class="button button-primary wsc-erp-popup" target="_blank" rel="noopener" href="' . esc_url( self::erp_url( $id ) ) . '">Link with ERPNext</a></p>';
        echo '<p>Select an existing ERPNext Item and selling UOM in ERPNext. Your ERPNext login is required.</p>';
        echo '<p><a href="' . esc_url( add_query_arg( array( 'post' => $id, 'action' => 'edit' ), admin_url( 'post.php' ) ) ) . '">Edit product</a></p>';
        echo '<div style="overflow-x:auto"><table class="widefat striped" id="wsc-erp-mapping-table"><thead><tr>';
        foreach ( array( 'Product / Variation', 'Parent Product ID', 'Variation ID', 'SKU', 'ERPNext Item' ) as $title ) {
            echo '<th scope="col">' . esc_html( $title ) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ( $ids as $child_id ) {
            $row = $product->is_type( 'variable' ) ? wc_get_product( $child_id ) : $product;
            if ( ! $row || ( $product->is_type( 'variable' ) && (int) $row->get_parent_id() !== $id ) ) { continue; }
            echo '<tr><td>' . esc_html( wp_strip_all_tags( $row->get_name( 'edit' ) ) ) . '</td>';
            self::cell( $id, 'Parent Product ID' );
            self::cell( $product->is_type( 'variable' ) ? $row->get_id() : 0, 'Variation ID' );
            self::cell( $row->get_sku(), 'SKU' );
            echo '<td><a class="button wsc-erp-popup" target="_blank" rel="noopener" href="' . esc_url( self::erp_url( $id, $product->is_type( 'variable' ) ? $row->get_id() : 0 ) ) . '">Link Item</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
        if ( ! $children ) { echo '<p>No variations have been saved yet.</p>'; }
        if ( $pages > 1 ) {
            echo '<p>Page ' . esc_html( $page ) . ' of ' . esc_html( $pages ) . ' ';
            if ( $page > 1 ) { echo '<a class="button" href="' . esc_url( self::url( $id, $page - 1 ) ) . '">Previous</a> '; }
            if ( $page < $pages ) { echo '<a class="button" href="' . esc_url( self::url( $id, $page + 1 ) ) . '">Next</a>'; }
            echo '</p>';
        }
        echo '<p>For a simple product, Variation ID is 0. A blank SKU must be filled on the product or variation before linking.</p>';
        echo '<p id="wsc-erp-copy-status" role="status" aria-live="polite"></p></div>';
        ?>
        <script>
        (function () {
            var table = document.getElementById('wsc-erp-mapping-table');
            var status = document.getElementById('wsc-erp-copy-status');
            table.addEventListener('click', function (event) {
                var button = event.target.closest('.wsc-erp-copy');
                if (!button || !table.contains(button)) return;
                var input = button.parentElement.querySelector('input');
                function selectFallback() {
                    input.focus(); input.select();
                    status.textContent = 'Value selected. Press Ctrl+C or Command+C to copy.';
                }
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(input.value).then(function () {
                        status.textContent = input.getAttribute('aria-label') + ' copied: ' + input.value;
                    }, selectFallback);
                } else { selectFallback(); }
            });
        }());
        </script>
        <?php
    }
}
WSC_ERP_Product_Mapping::register();

