<?php
/** Admin-only native bulk actions for any registered WooCommerce attribute. */
defined( 'ABSPATH' ) || exit;

final class WSC_Text_Swatch_Bulk {
	private $attribute;
	private $backup;

	/** Register only on the active global-attribute term list, including future attributes. */
	public static function register_screen( $screen ) {
		if ( ! $screen || 'edit-tags' !== $screen->base ) { return; }
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( ( 'edit-pa_' . $attribute->attribute_name ) === $screen->id ) {
				new self( $attribute->attribute_name );
				return;
			}
		}
	}

	public function __construct( $attribute ) {
		$this->attribute = $attribute;
		$this->backup = 'wsc_' . $attribute . '_text_swatch_backup';
		add_filter( 'bulk_actions-edit-pa_' . $this->attribute, array( $this, 'actions' ) );
		add_filter( 'handle_bulk_actions-edit-pa_' . $this->attribute, array( $this, 'handle' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	public function actions( $actions ) {
		$actions['wsc_enable_' . $this->attribute . '_text'] = __( 'Enable text swatches', 'world-shading-custom' );
		if ( get_option( $this->backup, array() ) ) {
			$actions['wsc_restore_' . $this->attribute . '_text'] = __( 'Restore previous text swatch settings', 'world-shading-custom' );
		}
		return $actions;
	}

	public function handle( $redirect, $action, $term_ids ) {
		if ( ! in_array( $action, array( 'wsc_enable_' . $this->attribute . '_text', 'wsc_restore_' . $this->attribute . '_text' ), true ) ) {
			return $redirect;
		}
		$taxonomy = get_taxonomy( 'pa_' . $this->attribute );
		if ( ! $taxonomy || ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( $taxonomy->cap->edit_terms ) ) {
			return $redirect;
		}
		check_admin_referer( 'bulk-tags' );
		$ids = array();
		foreach ( array_unique( array_map( 'absint', (array) $term_ids ) ) as $id ) {
			$term = get_term( $id, 'pa_' . $this->attribute );
			if ( $term && ! is_wp_error( $term ) && ( 'pa_' . $this->attribute ) === $term->taxonomy ) {
				$ids[] = $id;
			}
		}
		$backup = get_option( $this->backup, array() );
		$backup = is_array( $backup ) ? $backup : array();
		$changed = 0;
		$failed = 0;
		if ( ( 'wsc_enable_' . $this->attribute . '_text' ) === $action ) {
			foreach ( $ids as $id ) {
				if ( ! array_key_exists( $id, $backup ) ) {
					$backup[ $id ] = get_term_meta( $id, 'not_dropdown', false );
				}
			}
			// Persist the original values before touching any term. Never autoload.
			update_option( $this->backup, $backup, false );
			if ( get_option( $this->backup, array() ) !== $backup ) {
				return add_query_arg( array( 'wsc_' . $this->attribute . '_action' => 'backup_error' ), $redirect );
			}
			foreach ( $ids as $id ) {
				if ( 'on' === get_term_meta( $id, 'not_dropdown', true ) ) {
					continue;
				}
				$result = update_term_meta( $id, 'not_dropdown', 'on' );
				if ( is_wp_error( $result ) || 'on' !== get_term_meta( $id, 'not_dropdown', true ) ) {
					++$failed;
				} else {
					++$changed;
				}
			}
		} else {
			foreach ( $ids as $id ) {
				if ( ! array_key_exists( $id, $backup ) || ! is_array( $backup[ $id ] ) ) {
					continue;
				}
				delete_term_meta( $id, 'not_dropdown' );
				foreach ( $backup[ $id ] as $value ) {
					add_term_meta( $id, 'not_dropdown', $value );
				}
				if ( get_term_meta( $id, 'not_dropdown', false ) === $backup[ $id ] ) {
					unset( $backup[ $id ] );
					++$changed;
				} else {
					++$failed;
				}
			}
			if ( $backup ) {
				update_option( $this->backup, $backup, false );
			} else {
				delete_option( $this->backup );
			}
		}
		return add_query_arg( array( 'wsc_' . $this->attribute . '_action' => $action, 'wsc_' . $this->attribute . '_changed' => $changed, 'wsc_' . $this->attribute . '_total' => count( $ids ), 'wsc_' . $this->attribute . '_failed' => $failed ), $redirect );
	}

	public function notice() {
		$screen = get_current_screen();
		if ( ! $screen || ( 'edit-pa_' . $this->attribute ) !== $screen->id || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$action = isset( $_GET['wsc_' . $this->attribute . '_action'] ) && is_string( $_GET['wsc_' . $this->attribute . '_action'] ) ? sanitize_key( $_GET['wsc_' . $this->attribute . '_action'] ) : '';
		if ( ! in_array( $action, array( 'wsc_enable_' . $this->attribute . '_text', 'wsc_restore_' . $this->attribute . '_text', 'backup_error' ), true ) ) {
			return;
		}
		if ( 'backup_error' === $action ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The previous settings could not be backed up. No selected terms were changed.', 'world-shading-custom' ) . '</p></div>';
			return;
		}
		$changed = absint( $_GET['wsc_' . $this->attribute . '_changed'] ?? 0 );
		$total = absint( $_GET['wsc_' . $this->attribute . '_total'] ?? 0 );
		$failed = absint( $_GET['wsc_' . $this->attribute . '_failed'] ?? 0 );
		$verb = ( 'wsc_enable_' . $this->attribute . '_text' ) === $action ? __( 'Enabled text swatches', 'world-shading-custom' ) : __( 'Restored previous settings', 'world-shading-custom' );
		echo '<div class="notice ' . ( $failed ? 'notice-warning' : 'notice-success' ) . '"><p>';
		echo esc_html( $verb . ': ' . $changed . ' changed / ' . $total . ' selected; ' . $failed . ' failed.' );
		echo ' ' . esc_html__( 'Refresh affected product page caches if needed.', 'world-shading-custom' ) . '</p></div>';
	}
}
