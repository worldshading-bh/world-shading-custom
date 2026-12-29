<?php
namespace WorldShading\Enquiries;
defined( 'ABSPATH' ) || exit;

function fail( $message, $status = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $status );
}

function field( $key ) {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
}

// Count atomically on the shared database, including on sites with several web workers.
function allow_attempt( $key, $seconds, $maximum ) {
	global $wpdb;
	$window = intdiv( time(), $seconds );
	$bucket = wp_hash( $key . '|' . $window );
	$table = limits_table();
	$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (bucket,expires,hits) VALUES (%s,%d,0)", $bucket, ( $window + 1 ) * $seconds ) );
	return false !== $inserted && 1 === $wpdb->query( $wpdb->prepare( "UPDATE $table SET hits=hits+1 WHERE bucket=%s AND hits<%d", $bucket, $maximum ) );
}

function selection( $product, $input ) {
	$specs = array();
	$match = array();
	if ( ! $product->is_type( 'variable' ) ) {
		return array( $product, $specs );
	}
	foreach ( $product->get_variation_attributes() as $name => $options ) {
		$attr = wc_variation_attribute_name( $name );
		$value = $input[ $attr ] ?? null;
		if ( ! is_string( $value ) || ! in_array( $value, $options, true ) ) {
			return new \WP_Error( 'choice', __( 'Choose all product options.', DOMAIN ) );
		}
		$match[ $attr ] = $value;
		$specs[] = array( 'name' => wc_attribute_label( $name, $product ), 'value' => option_label( $name, $value ) );
	}
	$id = \WC_Data_Store::load( 'product' )->find_matching_product_variation( $product, $match );
	$variation = $id ? wc_get_product( $id ) : false;
	if ( ! $variation || 'publish' !== $variation->get_status() || $product->get_id() !== $variation->get_parent_id() ) {
		return new \WP_Error( 'combination', __( 'This combination is unavailable. Choose another option.', DOMAIN ) );
	}
	return array( $variation, $specs );
}

function signature( $text ) {
	return hash_hmac( 'sha256', $text, wp_salt( 'auth' ) );
}

function submit() {
	global $wpdb;
	nocache_headers();
	$step = field( 'step' );
	if ( 'init' === $step ) {
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'wsc_enquiry' ), 'account' => is_user_logged_in() ) );
	}
	check_ajax_referer( 'wsc_enquiry', 'nonce' );
	$product = wc_get_product( absint( field( 'product' ) ) );
	if ( ! $product || 'publish' !== $product->get_status() || $product->is_type( 'variation' ) || post_password_required( $product->get_id() ) ) {
		fail( __( 'This product is unavailable for enquiry.', DOMAIN ) );
	}
	$quantity = filter_var( field( 'quantity' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 2147483647 ) ) );
	$note = sanitize_textarea_field( field( 'customer_note' ) );
	if ( preg_match( '/.{2001}/us', $note ) ) {
		fail( __( 'Please keep your note to 2,000 characters or fewer.', DOMAIN ) );
	}
	$request = field( 'request' );
	if ( ! $quantity || ! wp_is_uuid( $request, 4 ) ) {
		fail( __( 'Enter a valid whole quantity and try again.', DOMAIN ) );
	}
	$options = isset( $_POST['options'] ) && is_array( $_POST['options'] ) ? wp_unslash( $_POST['options'] ) : array();
	$selected = selection( $product, $options );
	if ( is_wp_error( $selected ) ) {
		fail( $selected->get_error_message() );
	}
	list( $item, $specs ) = $selected;
	if ( ! enabled( $item ) && ! enabled( $product ) ) {
		fail( __( 'This selection is available to buy. Choose an enquiry-only option.', DOMAIN ) );
	}
	$user = get_current_user_id();
	$email = $user ? wp_get_current_user()->user_email : field( 'email' );
	if ( ! is_email( $email ) || strlen( $email ) > 254 ) {
		fail( __( 'Enter a valid email address.', DOMAIN ) );
	}
	$key = signature( wp_json_encode( array( $request, $user, strtolower( $email ), $product->get_id(), $item->get_id(), $specs, $quantity ) ) );
	if ( 'code' === $step && ! $user ) {
		$ip = $_SERVER['REMOTE_ADDR'] ?? '';
		if ( ! allow_attempt( 'ip:' . $ip, 900, 15 ) || ! allow_attempt( 'email:' . strtolower( $email ), 900, 3 ) ) {
			fail( __( 'Too many code requests. Try again in 15 minutes.', DOMAIN ), 429 );
		}
		$code = (string) random_int( 100000, 999999 );
		$expires = time() + 600;
		$challenge = wp_generate_uuid4();
		$proof = signature( $key . '|' . $expires . '|' . $challenge . '|' . $code );
		if ( ! wp_mail( $email, __( 'Your World Shading enquiry code', DOMAIN ), sprintf( __( 'Your code is %s. It expires in 10 minutes.', DOMAIN ), $code ) ) ) {
			fail( __( 'We could not send the code. Please try again.', DOMAIN ), 503 );
		}
		wp_send_json_success( array( 'ticket' => "$expires.$challenge.$proof" ) );
	}
	if ( 'submit' !== $step ) {
		fail( __( 'Refresh the page and try again.', DOMAIN ) );
	}
	if ( ! $user ) {
		$ticket = explode( '.', field( 'ticket' ) );
		if ( 3 !== count( $ticket ) || ! ctype_digit( $ticket[0] ) || (int) $ticket[0] < time() || ! wp_is_uuid( $ticket[1], 4 ) ) {
			fail( __( 'Request a new verification code.', DOMAIN ) );
		}
		if ( ! allow_attempt( 'verify:' . $ticket[1], 3600, 5 ) || ! hash_equals( signature( $key . '|' . $ticket[0] . '|' . $ticket[1] . '|' . field( 'code' ) ), $ticket[2] ) ) {
			fail( __( 'Verification failed. Check your code or request a new one.', DOMAIN ) );
		}
	}
	$table = enquiries_table();
	$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE request_key=%s", $key ) );
	if ( $existing ) {
		wp_send_json_success( array( 'reference' => enquiry_reference( $existing ) ) );
	}
	if ( $user && ! allow_attempt( 'account:' . $user, 900, 30 ) ) {
		fail( __( 'Too many enquiries. Please try again later.', DOMAIN ), 429 );
	}
	// The unique key also handles simultaneous submissions of the same verified request.
	$result = $wpdb->query( $wpdb->prepare( "INSERT INTO $table
		(request_key,created,product_id,variation_id,product_name,sku,specs,customer_note,quantity,email,customer_id,mail_state,receipt_state)
		VALUES (%s,%s,%d,%d,%s,%s,%s,%s,%d,%s,%d,%s,'pending') ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",
		$key, current_time( 'mysql', true ), $product->get_id(), $item->is_type( 'variation' ) ? $item->get_id() : 0,
		$product->get_name(), $item->get_sku(), wp_json_encode( $specs ), $note, $quantity, $email, $user, recipients() ? 'pending' : 'skipped' ) );
	if ( false === $result || ! $wpdb->insert_id ) {
		fail( __( 'Your enquiry could not be saved. Please try again.', DOMAIN ), 503 );
	}
	$id = (int) $wpdb->insert_id;
	// Rows are durable before sending. The recurring worker recovers interrupted attempts.
	queue_email( $id );
	wp_send_json_success( array( 'reference' => enquiry_reference( $id ) ) );
}
add_action( 'wc_ajax_wsc_enquiry', __NAMESPACE__ . '\submit' );
add_action( 'wp_ajax_wsc_enquiry', __NAMESPACE__ . '\submit' );
add_action( 'wp_ajax_nopriv_wsc_enquiry', __NAMESPACE__ . '\submit' );

