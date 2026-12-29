<?php
namespace WorldShading\Enquiries;
defined( 'ABSPATH' ) || exit;

function list_url() {
	return admin_url( 'admin.php?page=wsc-enquiries' );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Product enquiries', 'Enquiries', 'manage_woocommerce', 'wsc-enquiries', __NAMESPACE__ . '\admin_page' );
} );

function admin_mutation( $action ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Access denied.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( $action );
}
add_action( 'admin_post_wsc_enquiry_settings', function () {
	admin_mutation( 'wsc_enquiry_settings' );
	$value = field( 'recipients' );
	if ( '' === $value ) {
		delete_option( 'wsc_enquiry_recipients' );
	} else {
		$addresses = array_unique( array_map( 'trim', explode( ',', $value ) ) );
		foreach ( $addresses as $address ) {
			if ( ! is_email( $address ) ) {
				wp_die( 'Enter valid email addresses separated by commas.', '', array( 'back_link' => true ) );
			}
		}
		update_option( 'wsc_enquiry_recipients', implode( ', ', $addresses ), false );
	}
	wp_safe_redirect( add_query_arg( 'saved', 1, list_url() ) );
	exit;
} );
add_action( 'admin_post_wsc_enquiry_retry', function () {
	global $wpdb;
	$id = absint( field( 'id' ) );
	admin_mutation( 'wsc_enquiry_retry_' . $id );
	$receipt = 'customer' === field( 'channel' );
	$state = $receipt ? 'receipt_state' : 'mail_state';
	if ( $wpdb->update( enquiries_table(), array( $state => 'pending', ( $receipt ? 'receipt_attempts' : 'attempts' ) => 0, ( $receipt ? 'receipt_next' : 'next_attempt' ) => 0 ), array( 'id' => $id, $state => 'failed' ) ) ) {
		queue_email( $id );
	}
	wp_safe_redirect( list_url() );
	exit;
} );

function admin_page() {
	global $wpdb;
	$table = enquiries_table();
	$before = isset( $_GET['before'] ) ? absint( $_GET['before'] ) : 0;
	$rows = $before ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE id<%d ORDER BY id DESC LIMIT 51", $before ) )
		: $wpdb->get_results( "SELECT * FROM $table ORDER BY id DESC LIMIT 51" );
	?>
	<div class="wrap"><h1>Product enquiries</h1>
	<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>Sales recipients saved.</p></div><?php endif; ?>
	<details><summary>Sales email settings</summary>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wsc_enquiry_settings"><?php wp_nonce_field( 'wsc_enquiry_settings' ); ?>
		<p><label>Sales recipients <input class="regular-text" type="email" multiple name="recipients" value="<?php echo esc_attr( get_option( 'wsc_enquiry_recipients', '' ) ); ?>"></label></p>
		<p>Separate email addresses with commas. Leave blank to save enquiries without emailing sales. Customers still receive a confirmation.</p>
		<?php submit_button( 'Save recipients' ); ?>
	</form></details>
	<?php if ( recipients() ) : ?><p>Sales notifications go to <strong><?php echo esc_html( recipients() ); ?></strong>.</p>
	<?php else : ?><p>Sales notifications are off. Enquiries are saved below.</p><?php endif; ?>
	<table class="widefat striped"><thead><tr><th>Reference</th><th>Received</th><th>Product and specs</th><th>Quantity</th><th>Customer email</th><th>Sales notification</th><th>Customer confirmation</th></tr></thead><tbody>
	<?php if ( ! $rows ) : ?><tr><td colspan="7">No enquiries.</td></tr><?php endif; ?>
	<?php foreach ( array_slice( $rows ?: array(), 0, 50 ) as $row ) : ?>
	<tr><td><?php echo esc_html( enquiry_reference( $row->id ) ); ?></td><td><?php echo esc_html( get_date_from_gmt( $row->created ) ); ?></td>
	<td><strong><?php echo esc_html( $row->product_name ); ?></strong> (#<?php echo (int) $row->product_id; ?>)
	<?php if ( $row->sku ) : ?><br>SKU <?php echo esc_html( $row->sku ); ?><?php endif; ?>
	<?php foreach ( json_decode( $row->specs, true ) ?: array() as $spec ) : ?><br><?php echo esc_html( $spec['name'] . ': ' . $spec['value'] ); ?><?php endforeach; ?>
		<?php if ( '' !== (string) ( $row->customer_note ?? '' ) ) : ?><p><strong><?php esc_html_e( 'Customer note', DOMAIN ); ?></strong><br><?php echo nl2br( esc_html( $row->customer_note ) ); ?></p><?php endif; ?></td>
	<td><?php echo (int) $row->quantity; ?></td><td><a href="<?php echo esc_url( 'mailto:' . $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
	<?php foreach ( array( 'sales' => $row->mail_state, 'customer' => $row->receipt_state ) as $channel => $delivery ) : ?>
	<td><?php echo esc_html( 'sent' === $delivery ? 'Accepted by mailer' : ucfirst( $delivery ) ); ?>
	<?php if ( 'failed' === $delivery ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="channel" value="<?php echo esc_attr( $channel ); ?>"><input type="hidden" name="action" value="wsc_enquiry_retry"><input type="hidden" name="id" value="<?php echo (int) $row->id; ?>">
		<?php wp_nonce_field( 'wsc_enquiry_retry_' . $row->id ); ?><button class="button">Retry email</button>
	</form><?php endif; ?></td><?php endforeach; ?></tr>
	<?php endforeach; ?></tbody></table>
	<p><?php if ( $before ) : ?><a class="button" href="<?php echo esc_url( list_url() ); ?>">Newest enquiries</a><?php endif; ?>
	<?php if ( count( $rows ?: array() ) > 50 ) : ?><a class="button" href="<?php echo esc_url( add_query_arg( 'before', $rows[49]->id, list_url() ) ); ?>">Older enquiries</a><?php endif; ?></p>
	</div><?php
}

