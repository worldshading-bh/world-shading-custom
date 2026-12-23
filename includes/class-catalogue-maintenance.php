<?php
/** Explicit, administrator-only catalogue setup and read-only cleanup audit. */
defined( 'ABSPATH' ) || exit;

final class WSC_Catalogue_Maintenance {
	const BACKUP = 'wsc_brand_setup_backup_20261019';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public function manifest() {
		return array(
			array( 'Crystal', 'crystal', 32961, array( 29985 ), '' ),
			array( 'Serge Ferrari', 'serge-ferrari', 32962, array( 29976 ), 'Made in France' ),
			array( 'Mehler', 'mehler', 32963, array( 29981, 29980, 29975 ), 'Made in Germany' ),
			array( 'Sauleda', 'sauleda', 32964, array( 29989, 29990 ), 'Made in Spain' ),
			array( 'SunSoon', 'sunsoon', 32965, array( 29982, 29983 ), 'Made in Korea' ),
			array( 'UVNET', 'uvnet', 32966, array(), '' ),
			array( 'Verseidag', 'verseidag', 32967, array( 29978, 29979 ), 'Made in Germany' ),
			array( 'Walden', 'walden', 32968, array( 29986, 29953 ), '' ),
			array( 'Lion', 'lion', 0, array( 29977, 29974 ), 'Made in China' ),
			array( 'Eagle', 'eagle', 0, array( 29992 ), '' ),
			array( 'Swan', 'swan', 0, array( 29991 ), '' ),
			array( 'Tramontina', 'tramontina', 0, array( 31007 ), '' ),
			array( 'Orca Whale', 'orca-whale', 0, array( 29515, 31046 ), '' ),
		);
	}

	public function import_brands() {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Administrator permission required.' );
		}
		check_admin_referer( 'wsc_brand_setup' );
		if ( ! taxonomy_exists( 'product_brand' ) ) {
			wp_die( 'Native product brands taxonomy is unavailable.' );
		}
		$manifest = $this->manifest();
		foreach ( $manifest as $row ) {
			if ( $row[2] && ! wp_attachment_is_image( $row[2] ) ) {
				wp_die( 'A supplied brand logo is missing. No import performed.' );
			}
			foreach ( $row[3] as $product_id ) {
				if ( 'product' !== get_post_type( $product_id ) ) {
					wp_die( 'A verified product is missing. No import performed.' );
				}
			}
		}
		if ( ! get_option( self::BACKUP ) ) {
			$backup = array( 'product_brands' => array(), 'term_images' => array() );
			foreach ( $manifest as $row ) {
				$term = get_term_by( 'slug', $row[1], 'product_brand' );
				if ( $term ) {
					$backup['term_images'][ $term->term_id ] = get_term_meta( $term->term_id, 'thumbnail_id', true );
				}
				foreach ( $row[3] as $product_id ) {
					$ids = wp_get_object_terms( $product_id, 'product_brand', array( 'fields' => 'ids' ) );
					if ( is_wp_error( $ids ) ) {
						wp_die( 'Could not back up product brands. No import performed.' );
					}
					$backup['product_brands'][ $product_id ] = $ids;
				}
			}
			if ( ! update_option( self::BACKUP, $backup, false ) ) {
				wp_die( 'Could not save the original brand backup. No import performed.' );
			}
		}
		$saved_backup = get_option( self::BACKUP );
		if ( ! is_array( $saved_backup ) || ! isset( $saved_backup['product_brands'], $saved_backup['term_images'] ) || ! is_array( $saved_backup['product_brands'] ) || ! is_array( $saved_backup['term_images'] ) ) {
			wp_die( 'The original brand backup is invalid. No import performed.' );
		}
		$result = array();
		foreach ( $manifest as $row ) {
			$term = get_term_by( 'slug', $row[1], 'product_brand' );
			if ( ! $term ) {
				$created = wp_insert_term( $row[0], 'product_brand', array( 'slug' => $row[1], 'description' => $row[4] ) );
				if ( is_wp_error( $created ) ) {
					wp_die( 'Brand import stopped: ' . esc_html( $created->get_error_message() ) );
				}
				$term_id = (int) $created['term_id'];
			} else {
				$term_id = (int) $term->term_id;
			}
			if ( $row[2] ) {
				$logo_result = update_term_meta( $term_id, 'thumbnail_id', $row[2] );
				if ( is_wp_error( $logo_result ) || (int) get_term_meta( $term_id, 'thumbnail_id', true ) !== $row[2] ) {
					wp_die( 'A brand logo could not be saved. Original settings are backed up.' );
				}
			}
			foreach ( $row[3] as $product_id ) {
				$assigned = wp_set_object_terms( $product_id, array( $term_id ), 'product_brand', true );
				if ( is_wp_error( $assigned ) ) {
					wp_die( 'A brand assignment failed. Original assignments are backed up.' );
				}
			}
			$result[] = array( 'brand' => $row[0], 'term_id' => $term_id, 'image_id' => $row[2], 'products' => $row[3] );
		}
		return $result;
	}

	public function menu() {
		add_management_page( 'World Shading catalogue', 'World Shading catalogue', 'manage_options', 'wsc-catalogue', array( $this, 'page' ) );
	}

	private function terms( $taxonomy ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 0 ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$objects = get_objects_in_term( $term->term_id, $taxonomy );
			$out[] = array( 'id' => $term->term_id, 'name' => $term->name, 'slug' => $term->slug, 'parent' => $term->parent, 'count' => $term->count, 'description' => $term->description, 'objects' => is_wp_error( $objects ) ? null : array_map( 'intval', $objects ), 'meta' => get_term_meta( $term->term_id ) );
		}
		return $out;
	}

	public function audit() {
		global $wpdb;
		$report = array( 'brands' => $this->terms( 'product_brand' ), 'categories' => $this->terms( 'product_cat' ), 'attributes' => array(), 'media' => array() );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			$report['attributes'][] = array( 'id' => $attribute->attribute_id, 'name' => $attribute->attribute_label, 'taxonomy' => $taxonomy, 'terms' => $this->terms( $taxonomy ) );
		}
		$attachments = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1 ) );
		foreach ( $attachments as $attachment ) {
			$file = get_post_meta( $attachment->ID, '_wp_attached_file', true );
			if ( ! preg_match( '/(?:^|\/)(?:wd-em-|wd-marketplace|electronics|apple|iphone|macbook|samsung|laptop|headphone)/i', $file . ' ' . $attachment->post_title ) ) {
				continue;
			}
			$report['media'][] = array( 'id' => $attachment->ID, 'title' => $attachment->post_title, 'file' => $file, 'url' => wp_get_attachment_url( $attachment->ID ), 'references' => array(), 'unused_candidate' => false );
		}
		$state_key = 'wsc_demo_audit_' . get_current_user_id();
		$state = get_transient( $state_key );
		$fingerprint = hash( 'sha256', wp_json_encode( array_map( static function( $media ) { return array( $media['id'], $media['file'] ); }, $report['media'] ) ) );
		if ( is_array( $state ) && ( $state['fingerprint'] ?? '' ) !== $fingerprint ) { $state = false; }
		$cursor = is_array( $state ) ? $state['cursor'] : array( 0, 0 );
		if ( is_array( $state ) ) {
			foreach ( $report['media'] as &$media ) {
				$media['references'] = $state['references'][ $media['id'] ] ?? array();
			}
			unset( $media );
		}
		$start = microtime( true );
		$checked = is_array( $state ) ? $state['checked'] : 0;
		$complete = true;
		foreach ( $this->reference_records( $cursor ) as $chunk ) {
			if ( microtime( true ) - $start > 15 ) { $complete = false; break; }
			$cursor = $chunk[2];
			++$checked;
			$decoded = rawurldecode( $chunk[1] );
			preg_match_all( '/(?<![0-9])[0-9]+(?![0-9])/', $decoded, $numbers );
			$ids = array_fill_keys( $numbers[0], true );
			foreach ( $report['media'] as &$media ) {
				if ( strpos( $chunk[0], 'postmeta:' . $media['id'] . ':' ) === 0 ) { continue; }
				if ( isset( $ids[ $media['id'] ] ) || ( $media['file'] && strpos( $decoded, basename( $media['file'] ) ) !== false ) ) {
					$media['references'][] = $chunk[0];
				}
			}
			unset( $media );
		}
		foreach ( $report['media'] as &$media ) {
			$media['references'] = array_values( array_unique( $media['references'] ) );
			$media['unused_candidate'] = $complete && empty( $media['references'] );
		}
		unset( $media );
		if ( $complete ) {
			delete_transient( $state_key );
		} else {
			$references = array();
			foreach ( $report['media'] as $media ) { $references[ $media['id'] ] = $media['references']; }
			set_transient( $state_key, array( 'cursor' => $cursor, 'checked' => $checked, 'references' => $references, 'fingerprint' => $fingerprint ), 900 );
		}
		$report['complete'] = $complete;
		$report['checked_reference_records'] = $checked;
		$report['media_audit_note'] = 'Conservative demo filename candidates only; numeric reference matches may over-protect assets. No records or files were deleted. Zero product count alone is not proof of safe deletion. Options are inspected internally but their values are never included in the report.';
		return $report;
	}

	private function reference_records( $cursor ) {
		global $wpdb;
		// Only one batch is held in memory. Draft references are deliberately retained.
		$queries = array(
			"SELECT ID AS row_key, CONCAT('post:',ID) AS label, CONCAT(post_content,' ',post_excerpt) AS value FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_status <> 'auto-draft' ORDER BY ID",
			"SELECT meta_id AS row_key, CONCAT('postmeta:',post_id,':',meta_key) AS label, meta_value AS value FROM {$wpdb->postmeta} WHERE meta_key NOT IN ('_edit_lock','_edit_last','_elementor_css') ORDER BY meta_id",
			"SELECT meta_id AS row_key, CONCAT('termmeta:',term_id,':',meta_key) AS label, meta_value AS value FROM {$wpdb->termmeta} WHERE 1=1 ORDER BY meta_id",
			"SELECT option_id AS row_key, CONCAT('option:',option_name) AS label, option_value AS value FROM {$wpdb->options} WHERE option_name NOT LIKE '%transient%' AND option_name NOT LIKE 'wsc_%' ORDER BY option_id"
		);
		$keys = array( 'ID', 'meta_id', 'meta_id', 'option_id' );
		foreach ( $queries as $query_index => $query ) {
			if ( $query_index < $cursor[0] ) { continue; }
			$last_key = $query_index === $cursor[0] ? (int) $cursor[1] : 0;
			for ( ;; ) {
				$seek_query = str_replace( ' ORDER BY ', ' AND ' . $keys[ $query_index ] . ' > ' . (int) $last_key . ' ORDER BY ', $query );
				$rows = $wpdb->get_results( $seek_query . ' LIMIT 100' );
				if ( null === $rows || $wpdb->last_error ) { wp_die( 'Audit query failed. No cleanup recommendation was made.' ); }
				foreach ( $rows as $row ) {
					$last_key = (int) $row->row_key;
					yield array( $row->label, $row->value, array( $query_index, $last_key ) );
				}
				if ( count( $rows ) < 100 ) { break; }
			}
		}
	}

	public function page() {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Administrator permission required.' );
		}
		echo '<div class="wrap"><h1>World Shading catalogue</h1><p>Add the supplied brand logos and verified product assignments, or run a read-only demo cleanup audit. An incomplete audit resumes on the next run within 15 minutes. This page does not delete anything.</p>';
		if ( isset( $_POST['wsc_brand_setup'] ) ) {
			$result = $this->import_brands();
			echo '<div class="notice notice-success"><p>Brand setup completed. Original assignments are backed up.</p></div><textarea id="wsc-import-result" readonly rows="8" style="width:100%">' . esc_textarea( wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</textarea>';
		}
		if ( isset( $_POST['wsc_catalogue_audit'] ) ) {
			check_admin_referer( 'wsc_catalogue_audit' );
			echo '<h2>Read-only audit</h2><textarea id="wsc-audit-result" readonly rows="14" style="width:100%">' . esc_textarea( wp_json_encode( $this->audit(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</textarea>';
		}
		echo '<form method="post">';wp_nonce_field( 'wsc_brand_setup' );
		echo '<button class="button button-primary" name="wsc_brand_setup" value="1">Add World Shading brands and verified assignments</button></form><br><form method="post">';wp_nonce_field( 'wsc_catalogue_audit' );
		echo '<button class="button" name="wsc_catalogue_audit" value="1">Run read-only demo cleanup audit</button></form></div>';
	}
}
