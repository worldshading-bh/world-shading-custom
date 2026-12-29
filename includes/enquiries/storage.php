<?php
namespace WorldShading\Enquiries;
defined( 'ABSPATH' ) || exit;

function enquiries_table() {
	global $wpdb;
	return $wpdb->prefix . 'wsc_enquiries';
}

// Freeze the start of the new series once so previously issued references stay valid.
function enquiry_reference( $id ) {
	$first = get_option( 'wsc_enquiry_series_first_id', false );
	if ( false === $first || (int) $id < (int) $first ) {
		return '#' . (int) $id;
	}
	return sprintf( 'EN%04d', 100 + ( (int) $id - (int) $first ) );
}

function limits_table() {
	global $wpdb;
	return $wpdb->prefix . 'wsc_enquiry_limits';
}

function install() {
	global $wpdb;
	if ( '4' !== get_option( 'wsc_enquiry_schema' ) ) {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table = enquiries_table();
		dbDelta( "CREATE TABLE $table (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			request_key char(64) NOT NULL,
			created datetime NOT NULL,
			product_id bigint unsigned NOT NULL,
			variation_id bigint unsigned NOT NULL DEFAULT 0,
			product_name text NOT NULL,
			sku text NOT NULL,
			specs longtext NOT NULL,
			customer_note text NULL,
			quantity bigint unsigned NOT NULL,
			email varchar(254) NOT NULL,
			customer_id bigint unsigned NOT NULL DEFAULT 0,
			KEY customer_history (customer_id,id),
			KEY email_history (email(100),customer_id,id),
			mail_state varchar(12) NOT NULL DEFAULT 'pending',
			attempts int unsigned NOT NULL DEFAULT 0,
			next_attempt bigint unsigned NOT NULL DEFAULT 0,
			receipt_state varchar(12) NOT NULL DEFAULT 'skipped',
			receipt_attempts int unsigned NOT NULL DEFAULT 0,
			receipt_next bigint unsigned NOT NULL DEFAULT 0,
			KEY receipt_delivery (receipt_state,receipt_next),
			PRIMARY KEY  (id),
			UNIQUE KEY request_key (request_key),
			KEY delivery (mail_state,next_attempt)
		) $charset;" );
		$limits = limits_table();
		dbDelta( "CREATE TABLE $limits (
			bucket char(64) NOT NULL,
			expires bigint unsigned NOT NULL,
			hits int unsigned NOT NULL,
			PRIMARY KEY  (bucket),
			KEY expires (expires)
		) $charset;" );
		foreach ( array( $table, $limits ) as $expected ) {
			if ( $expected !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $expected ) ) ) ) {
				return;
			}
		}
		if ( ! $wpdb->get_var( "SHOW COLUMNS FROM $table LIKE 'receipt_next'" ) || ! $wpdb->get_var( "SHOW COLUMNS FROM $table LIKE 'customer_id'" ) || ! $wpdb->get_var( "SHOW COLUMNS FROM $table LIKE 'customer_note'" ) ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( 'wsc_enquiry_schema', '4' );
	}
	if ( false === get_option( 'wsc_enquiry_series_first_id', false ) ) {
		$table = enquiries_table();
		$next_id = $wpdb->get_var( "SELECT COALESCE(MAX(id),0)+1 FROM $table" );
		if ( null !== $next_id ) {
			add_option( 'wsc_enquiry_series_first_id', (int) $next_id, '', true );
		}
	}
	if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( 'wsc_enquiry_worker', array(), 'wsc-enquiries' ) ) {
		as_schedule_recurring_action( time() + 60, 60, 'wsc_enquiry_worker', array(), 'wsc-enquiries', true );
	}
}
add_action( 'init', __NAMESPACE__ . '\install', 25 );

function recipients() {
	return trim( (string) get_option( 'wsc_enquiry_recipients', '' ) );
}

function deliver( $id, $customer = false ) {
	global $wpdb;
	$table = enquiries_table();
	$state = $customer ? 'receipt_state' : 'mail_state';
	$attempt = $customer ? 'receipt_attempts' : 'attempts';
	$next = $customer ? 'receipt_next' : 'next_attempt';
	$now = time();
	$claimed = $wpdb->query( $wpdb->prepare(
		"UPDATE $table SET $state='sending', $attempt=$attempt+1, $next=%d WHERE id=%d AND $next<=%d AND $state IN ('pending','sending')",
		$now + 600, $id, $now ) );
	if ( 1 !== $claimed ) {
		return;
	}
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id=%d", $id ) );
	if ( ! $row ) {
		return;
	}
	$addresses = recipients();
	if ( ! $customer && '' === $addresses ) {
		$wpdb->update( $table, array( $state => 'skipped' ), array( 'id' => $id, $attempt => $row->$attempt, $state => 'sending' ) );
		return;
	}
	$sent = false;
	try {
		$sent = send_notification( $row, $customer, $addresses );
	} catch ( \Throwable $error ) {
		wc_get_logger()->error( sprintf( 'Notification failed for enquiry #%d (%s).', $id, $customer ? 'customer' : 'sales' ), array( 'source' => 'wsc-enquiries' ) );
	}
	$status = $sent ? 'sent' : ( $row->$attempt >= 5 ? 'failed' : 'pending' );
	$wpdb->update( $table, array( $state => $status, $next => time() + min( 3600, 60 * 2 ** min( 6, $row->$attempt ) ) ),
		array( 'id' => $id, $attempt => $row->$attempt, $state => 'sending' ) );
}

function send_notification( $row, $customer, $addresses ) {
	$fields = array( array( 'name' => __( 'Product', DOMAIN ), 'value' => $row->product_name ) );
	$fields = array_merge( $fields, json_decode( $row->specs, true ) ?: array() );
	$fields[] = array( 'name' => __( 'Quantity', DOMAIN ), 'value' => $row->quantity );
	if ( $row->sku ) {
		$fields[] = array( 'name' => 'SKU', 'value' => $row->sku );
	}
	$reference = enquiry_reference( $row->id );
	$heading = $customer ? sprintf( __( "Weâ€™ve received your enquiry %s", DOMAIN ), $reference )
		: sprintf( __( 'New product enquiry %s', DOMAIN ), $reference );
	$body = $customer
		? '<p>' . esc_html__( 'Thank you for contacting World Shading. Our sales team will check availability and pricing for your selection and reply by email.', DOMAIN ) . '</p>'
		: '<p>' . esc_html__( 'Reply to the customer with pricing and availability for the selection below.', DOMAIN ) . '</p>'
			. '<p><strong>' . esc_html__( 'Customer', DOMAIN ) . '</strong><br><a href="' . esc_url( 'mailto:' . $row->email ) . '">' . esc_html( $row->email ) . '</a></p>';
	if ( ! $customer ) {
		$body .= '<h2>' . esc_html__( 'Requested item', DOMAIN ) . '</h2>';
		$fields[] = array( 'name' => __( 'Product ID', DOMAIN ), 'value' => $row->product_id );
	}
	$body .= '<table cellspacing="0" cellpadding="8" width="100%">';
	foreach ( $fields as $field ) {
		$body .= '<tr><th scope="row" align="left" style="vertical-align:top;background-color:#f3f5f7;color:#25354a;padding:10px 12px;border-bottom:1px solid #ddd">' . esc_html( $field['name'] ) . '</th><td style="vertical-align:top;padding:10px 12px;border-bottom:1px solid #ddd">' . esc_html( $field['value'] ) . '</td></tr>';
	}
	$body .= '</table>';
	if ( '' !== (string) ( $row->customer_note ?? '' ) ) {
		$body .= '<p><strong>' . esc_html__( 'Customer note', DOMAIN ) . '</strong><br>' . nl2br( esc_html( $row->customer_note ) ) . '</p>';
	}
	$headers = "Content-Type: text/html; charset=UTF-8\r\n";
	if ( $customer ) {
		$reply = trim( explode( ',', $addresses )[0] );
		if ( is_email( $reply ) ) {
			$headers .= 'Reply-To: ' . $reply . "\r\n";
			$body .= '<p>' . esc_html__( 'You can reply to this email to add details to your enquiry.', DOMAIN ) . '</p>';
		}
	} else {
		$headers .= 'Reply-To: ' . $row->email . "\r\n";
		$body .= '<p style="margin-top:24px"><a style="display:inline-block;background-color:#16334f;color:#fff;padding:10px 16px;text-decoration:none" href="' . esc_url( admin_url( 'admin.php?page=wsc-enquiries' ) ) . '">' . esc_html__( 'View enquiries in WooCommerce', DOMAIN ) . '</a></p>';
	}
	$mailer = WC()->mailer();
	return $mailer->send( $customer ? $row->email : $addresses, ( $customer ? $heading . ' | World Shading' : sprintf( __( 'Enquiry %1$s — %2$s (Qty %3$d)', DOMAIN ), $reference, $row->product_name, $row->quantity ) ), $mailer->wrap_message( $heading, $body ), $headers );
}

function deliver_both( $id ) {
	deliver( $id );
	deliver( $id, true );
}
add_action( 'wsc_enquiry_notify', __NAMESPACE__ . '\deliver_both' );
add_action( 'wsc_enquiry_worker', function () {
	global $wpdb;
	$table = enquiries_table();
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $table WHERE (mail_state IN ('pending','sending') AND next_attempt<=%d)
		OR (receipt_state IN ('pending','sending') AND receipt_next<=%d) ORDER BY id LIMIT 20", time(), time() ) );
	foreach ( $ids as $id ) {
		deliver_both( $id );
	}
	$limits = limits_table();
	$wpdb->query( $wpdb->prepare( "DELETE FROM $limits WHERE expires<%d LIMIT 1000", time() ) );
} );

function queue_email( $id ) {
	if ( function_exists( 'as_enqueue_async_action' ) ) {
		as_enqueue_async_action( 'wsc_enquiry_notify', array( (int) $id ), 'wsc-enquiries', true );
	}
}

