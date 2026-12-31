<?php
namespace WorldShading\Enquiries;

use Automattic\WooCommerce\Internal\CustomerEmailVerification\EmailVerificationService;

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_get_query_vars', function ( $vars ) {
	$vars['enquiries'] = 'enquiries';
	return $vars;
} );

// The account query works immediately, even if pretty permalink rules are stale.
add_filter( 'woocommerce_get_endpoint_url', function ( $url, $endpoint, $value, $permalink ) {
	return 'enquiries' === $endpoint ? add_query_arg( 'enquiries', '1', $permalink ) : $url;
}, 10, 4 );

add_filter( 'woocommerce_endpoint_enquiries_title', function () {
	return __( 'Enquiries', DOMAIN );
} );

// WoodMart uses this WooCommerce menu for both the sidebar and the dashboard tiles.
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	$menu = array();
	foreach ( $items as $key => $label ) {
		if ( 'downloads' !== $key ) {
			$menu[ $key ] = $label;
		}
		if ( 'downloads' === $key || ( 'orders' === $key && ! isset( $items['downloads'] ) ) ) {
			$menu['enquiries'] = __( 'Enquiries', DOMAIN );
		}
	}
	return $menu + array( 'enquiries' => __( 'Enquiries', DOMAIN ) );
}, 30 );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_account_page() ) {
		wp_enqueue_style( 'wsc-account-enquiries', plugins_url( 'account.css', __FILE__ ), array(), '1.18.34' );
		wp_add_inline_style(
			'wsc-account-enquiries',
			'.wd-my-acc-enquiries { --wsc-enquiry-icon: url("data:image/svg+xml,' . rawurlencode( enquiry_icon() ) . '"); }'
		);
	}
} );

add_action( 'woocommerce_account_enquiries_endpoint', function () {
	global $wpdb;
	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		return;
	}
	$table = enquiries_table();
	// Older records and guest submissions carry an email address but no account ID.
	// Only include these when WooCommerce has verified the current mailbox.
	$where = $wpdb->prepare( 'customer_id=%d', $user->ID );
	if ( class_exists( EmailVerificationService::class ) && wc_get_container()->get( EmailVerificationService::class )->is_verified( $user->ID ) ) {
		$where .= $wpdb->prepare( ' OR (customer_id=0 AND email=%s AND BINARY LOWER(email)=BINARY LOWER(%s))', $user->user_email, $user->user_email );
	}
	$before = isset( $_GET['wsc_before'] ) ? absint( $_GET['wsc_before'] ) : 0;
	$cursor = $before ? $wpdb->prepare( ' AND id<%d', $before ) : '';
	$rows = $wpdb->get_results( "SELECT id,created,product_name,specs,customer_note,quantity FROM $table WHERE ($where)$cursor ORDER BY id DESC LIMIT 21" );
	if ( null === $rows || $wpdb->last_error ) {
		wc_print_notice( __( 'Enquiries could not be loaded. Please try again.', DOMAIN ), 'error' );
		return;
	}
	$url = wc_get_account_endpoint_url( 'enquiries' );
	if ( $rows ) {
		$columns = array( __( 'Reference', DOMAIN ), __( 'Date', DOMAIN ), __( 'Product and specs', DOMAIN ), __( 'Quantity', DOMAIN ) );
		?>
		<table class="woocommerce-table woocommerce-orders-table shop_table shop_table_responsive">
			<thead><tr><?php foreach ( $columns as $column ) : ?><th scope="col"><?php echo esc_html( $column ); ?></th><?php endforeach; ?></tr></thead>
			<tbody><?php foreach ( array_slice( $rows, 0, 20 ) as $row ) : ?>
				<tr>
					<td data-title="<?php echo esc_attr( $columns[0] ); ?>"><strong><?php echo esc_html( enquiry_reference( $row->id ) ); ?></strong></td>
					<td data-title="<?php echo esc_attr( $columns[1] ); ?>"><?php echo esc_html( get_date_from_gmt( $row->created, wc_date_format() ) ); ?></td>
					<td data-title="<?php echo esc_attr( $columns[2] ); ?>"><?php echo esc_html( $row->product_name ); ?>
						<?php foreach ( json_decode( $row->specs, true ) ?: array() as $spec ) : ?><br><?php echo esc_html( $spec['name'] . ': ' . $spec['value'] ); ?><?php endforeach; ?>
		<?php if ( '' !== (string) ( $row->customer_note ?? '' ) ) : ?><p><strong><?php esc_html_e( 'Customer note', DOMAIN ); ?></strong><br><?php echo nl2br( esc_html( $row->customer_note ) ); ?></p><?php endif; ?>
					</td>
					<td data-title="<?php echo esc_attr( $columns[3] ); ?>"><?php echo (int) $row->quantity; ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table>
		<?php
	} else {
		wc_print_notice( __( 'No enquiries to show.', DOMAIN ), 'notice' );
	}
	if ( $before ) {
		printf( '<a class="button" href="%s">%s</a> ', esc_url( $url ), esc_html__( 'Newest enquiries', DOMAIN ) );
	}
	if ( count( $rows ) > 20 ) {
		printf( '<a class="button" href="%s">%s</a>', esc_url( add_query_arg( 'wsc_before', $rows[19]->id, $url ) ), esc_html__( 'Older enquiries', DOMAIN ) );
	}
} );
