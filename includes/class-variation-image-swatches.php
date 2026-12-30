<?php
/** Product attribute override, using the existing WoodMart renderer. */
defined( 'ABSPATH' ) || exit;

final class WSC_Variation_Image_Swatches {
	const SETTINGS = '_wsc_image_swatch_attributes';
	const MAP      = '_wsc_image_swatch_map';
	private $pending = array();
	private $queue   = array();
	private $frames  = array();
	private $images  = array();

	public function __construct() {
		add_action( 'woocommerce_after_product_attribute_settings', array( $this, 'attribute_field' ), 10, 2 );
		add_filter( 'woocommerce_admin_meta_boxes_prepare_attribute', array( $this, 'prepare_attribute' ), 10, 3 );
		add_action( 'woocommerce_before_product_object_save', array( $this, 'before_product_save' ) );
		add_action( 'woocommerce_after_product_object_save', array( $this, 'after_product_save' ) );
		add_action( 'before_delete_post', array( $this, 'before_delete' ), 10, 2 );
		add_action( 'trashed_post', array( $this, 'variation_changed' ) );
		add_action( 'untrashed_post', array( $this, 'variation_changed' ) );
		add_action( 'shutdown', array( $this, 'flush_queue' ), 5 );
		add_action( 'woocommerce_before_template_part', array( $this, 'before_template' ), 10, 4 );
		add_action( 'woocommerce_after_template_part', array( $this, 'after_template' ), 10, 4 );
	}

	public function attribute_field( $attribute, $i ) {
		global $thepostid;
		$id = ! empty( $thepostid ) ? absint( $thepostid ) : absint( $_POST['post_id'] ?? 0 );
		if ( ! $attribute->is_taxonomy() || ! $id || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$enabled = (array) get_post_meta( $id, self::SETTINGS, true );
		echo '<tr class="wsc-attribute-image-swatches"><td colspan="2">';
		wp_nonce_field( 'wsc_swatches_' . $id, 'wsc_swatch_nonce[' . absint( $i ) . ']', false );
		echo '<label><input type="checkbox" class="checkbox" name="wsc_variation_images[' . absint( $i ) . ']" value="1" ';
		checked( in_array( $attribute->get_name(), $enabled, true ) );
		echo '> ' . esc_html__( 'Use variation images as swatches for this product', 'world-shading-custom' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'For attributes used for variations. Uses the first assigned variation photo for each value; falls back to the global swatch when no photo exists. Save attributes to apply.', 'world-shading-custom' ) . '</p></td></tr>';
	}

	/** Both Save attributes (AJAX) and Update product use this WooCommerce hook. */
	public function prepare_attribute( $attribute, $data, $i ) {
		$id = absint( $_POST['post_id'] ?? $_POST['post_ID'] ?? 0 );
		$nonce = $data['wsc_swatch_nonce'][ $i ] ?? '';
		if ( $id && is_string( $nonce ) && current_user_can( 'edit_post', $id ) && wp_verify_nonce( $nonce, 'wsc_swatches_' . $id ) ) {
			$this->pending[ $id ][ $attribute->get_name() ] = $attribute->is_taxonomy() && $attribute->get_variation() && ! empty( $data['wsc_variation_images'][ $i ] );
		}
		return $attribute;
	}

	public function before_product_save( $product ) {
		$id = $product->get_id();
		if ( $product->is_type( 'variation' ) || ! isset( $this->pending[ $id ] ) ) {
			return;
		}
		$enabled = (array) $product->get_meta( self::SETTINGS, true, 'edit' );
		$next = array();
		foreach ( $product->get_attributes() as $name => $attribute ) {
			$on = $this->pending[ $id ][ $name ] ?? in_array( $name, $enabled, true );
			if ( $on && $attribute->is_taxonomy() && $attribute->get_variation() ) {
				$next[] = $name;
			}
		}
		$product->update_meta_data( self::SETTINGS, $next );
		unset( $this->pending[ $id ] );
	}

	public function after_product_save( $product ) {
		$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		if ( get_post_meta( $id, self::SETTINGS, true ) || get_post_meta( $id, self::MAP, true ) ) {
			$this->queue[ $id ] = true;
		}
	}

	public function before_delete( $id, $post ) {
		if ( 'product_variation' === $post->post_type ) {
			$this->queue[ (int) $post->post_parent ] = true;
		}
	}

	public function variation_changed( $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_type( 'variation' ) ) {
			$this->after_product_save( $product );
		}
	}

	public function flush_queue() {
		$ids = array_keys( $this->queue );
		$this->queue = array();
		foreach ( $ids as $id ) {
			$this->rebuild( $id );
		}
	}

	/** Build once on catalogue changes, never by traversing variations on page views. */
	public function rebuild( $id ) {
		$enabled = array_filter( (array) get_post_meta( $id, self::SETTINGS, true ) );
		$product = wc_get_product( $id );
		if ( ! $enabled || ! $product || ! $product->is_type( 'variable' ) ) {
			delete_post_meta( $id, self::MAP );
			return;
		}
		$attributes = $product->get_attributes();
		$map = array();
		$resolved = array();
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || 'publish' !== $variation->get_status( 'edit' ) ) {
				continue;
			}
			// The edit context excludes WooCommerce's inherited parent image.
			$image_id = (int) $variation->get_image_id( 'edit' );
			if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
				continue;
			}
			$values = $variation->get_attributes();
			foreach ( $enabled as $name ) {
				if ( ! isset( $attributes[ $name ] ) || ! $attributes[ $name ]->get_variation() || empty( $values[ $name ] ) ) {
					continue;
				}
				$key = $name . ':' . $values[ $name ];
				if ( isset( $resolved[ $key ] ) ) {
					continue;
				}
				$term = get_term_by( 'slug', $values[ $name ], $name );
				if ( $term && ! isset( $map[ (int) $term->term_id ] ) ) {
					$map[ (int) $term->term_id ] = $image_id;
				}
				$resolved[ $key ] = true;
			}
		}
		update_post_meta( $id, self::MAP, $map );
	}

	/** Temporarily change read results only during this product's native form rendering. */
	public function before_template( $name, $path, $located, $args ) {
		global $product;
		if ( 'single-product/add-to-cart/variable.php' !== $name ) {
			return;
		}
		$this->frames[] = $this->images;
		$this->images = array();
		if ( 'woodmart' === get_template() && is_product() && ! wp_doing_ajax() && $product && $product->is_type( 'variable' ) && (int) get_queried_object_id() === $product->get_id() && get_post_meta( $product->get_id(), self::SETTINGS, true ) ) {
			$map = get_post_meta( $product->get_id(), self::MAP, true );
			if ( is_array( $map ) ) {
				foreach ( $map as $term_id => $image_id ) {
					if ( wp_attachment_is_image( (int) $image_id ) ) {
						$this->images[ (int) $term_id ] = (int) $image_id;
					}
				}
			}
		}
		if ( 1 === count( $this->frames ) ) {
			if ( 'woodmart' === get_template() ) {
				add_filter( 'get_term_metadata', 'WorldShading\AttributeSwatches\metadata', 30, 4 );
			}
			add_filter( 'get_term_metadata', array( $this, 'term_metadata' ), 20, 4 );
		}
	}

	public function after_template( $name, $path, $located, $args ) {
		if ( 'single-product/add-to-cart/variable.php' !== $name || ! $this->frames ) {
			return;
		}
		$this->images = array_pop( $this->frames );
		if ( ! $this->frames ) {
			remove_filter( 'get_term_metadata', 'WorldShading\AttributeSwatches\metadata', 30 );
			remove_filter( 'get_term_metadata', array( $this, 'term_metadata' ), 20 );
		}
	}

	public function term_metadata( $value, $term_id, $key, $single ) {
		if ( null !== $value || empty( $this->images[ $term_id ] ) ) {
			return $value;
		}
		if ( 'color' === $key ) {
			return $single ? '' : array( '' );
		}
		if ( 'image' === $key ) {
			// WordPress unwraps the first array element for a single metadata read.
			return array( array( 'id' => $this->images[ $term_id ] ) );
		}
		return $value;
	}
}
