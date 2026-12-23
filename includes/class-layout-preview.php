<?php
/** Administrator-only preview of the unpublished product layout. */
defined( 'ABSPATH' ) || exit;

final class WSC_Layout_Preview {
	const LAYOUT_ID = 32950;

	public function __construct() {
		add_action( 'template_redirect', array( $this, 'prepare' ), 0 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_editor_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_published_styles' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_editor_styles' ), 21 );
		add_action( 'template_redirect', array( $this, 'prepare_style_context' ), 1 );
		add_action( 'template_redirect', array( $this, 'prepare_reference' ), 2 );
		add_filter( 'body_class', array( $this, 'style_context_classes' ) );
	}

	/** Keep the same template styling in Elementor's canvas and its product preview. */
	public function is_editor_preview_allowed() {
        return isset( $_GET['elementor-preview'] ) && is_string( $_GET['elementor-preview'] )
            && in_array( $_GET['elementor-preview'], array( '32969', '33001' ), true )
            && $this->can_preview_guided_layout( (int) $_GET['elementor-preview'] );
    }

	/** WordPress Preview Changes uses a different URL from the Elementor canvas. */
	public function is_saved_preview_allowed() {
        $id = (int) get_queried_object_id();
        return function_exists( 'is_preview' ) && is_preview()
            && in_array( $id, array( 32969, 33001 ), true ) && $this->can_preview_guided_layout( $id );
    }

	public function prepare_style_context() {
		if ( $this->is_editor_preview_allowed() || $this->is_saved_preview_allowed() || $this->is_published_product_layout() ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'guided_tabs' ), 100 );
			add_filter( 'elementor/widget/render_content', array( $this, 'phone_bidi' ) );
		}
	}

	public function is_published_product_layout() {
        $id = $this->style_layout_id();
        return in_array( $id, array( 32969, 33001 ), true ) && function_exists( 'is_product' ) && is_product()
            && 'woodmart' === get_template() && 'woodmart_layout' === get_post_type( $id )
            && 'publish' === get_post_status( $id );
    }

	public function enqueue_editor_styles() {
		if ( $this->is_editor_preview_allowed() || $this->is_saved_preview_allowed() ) {
            $this->prepare_reference();
			$this->enqueue_guided_styles();
		}
	}

	/** A later deliberate publication must not drop the template's scoped fixes. */
	public function enqueue_published_styles() {
		if ( $this->is_published_product_layout() ) {
			$this->enqueue_guided_styles();
		}
	}

	private function enqueue_guided_styles() {
        $id = $this->style_layout_id();
        $file = 33001 === $id ? 'product-reference-draft.css' : 'product-guided-draft.css';
        wp_enqueue_style( 'wsc-product-draft', plugins_url( 'assets/' . $file, dirname( __DIR__ ) . '/world-shading-custom.php' ), array(), 33001 === $id ? '1.4.6' : '1.3.18' );
    }

    private function can_preview_guided_layout( $id ) {
        return is_user_logged_in() && current_user_can( 'manage_options' ) && current_user_can( 'manage_woocommerce' )
            && current_user_can( 'edit_post', $id ) && 'woodmart' === get_template()
            && 'woodmart_layout' === get_post_type( $id ) && in_array( get_post_status( $id ), array( 'draft', 'publish' ), true );
    }

    public function style_layout_id() {
        if ( isset( $_GET['wsc_layout_preview'] ) ) {
            return is_string( $_GET['wsc_layout_preview'] ) && in_array( $_GET['wsc_layout_preview'], array( '32969', '33001' ), true ) ? (int) $_GET['wsc_layout_preview'] : 0;
        }
        if ( isset( $_GET['elementor-preview'] ) && is_string( $_GET['elementor-preview'] ) && in_array( $_GET['elementor-preview'], array( '32969', '33001' ), true ) ) {
            return (int) $_GET['elementor-preview'];
        }
        $id = (int) get_queried_object_id();
        if ( function_exists( 'is_preview' ) && is_preview() && in_array( $id, array( 32969, 33001 ), true ) ) {
            return $id;
        }
        if ( function_exists( 'is_product' ) && is_product() ) {
            foreach ( array( 33001, 32969 ) as $candidate ) {
                if ( 'publish' === get_post_status( $candidate ) ) { return $candidate; }
            }
        }
        return 0;
    }

    public function prepare_reference() {
        static $booted = false;
        if ( ! $booted && 33001 === $this->style_layout_id() && ( $this->is_allowed() || $this->is_editor_preview_allowed() || $this->is_saved_preview_allowed() || $this->is_published_product_layout() ) ) {
            $booted = true;
            require_once __DIR__ . '/class-reference-product-layout.php';
            new WSC_Reference_Product_Layout();
        }
    }

	public function style_context_classes( $classes ) {
		if ( $this->is_editor_preview_allowed() || $this->is_saved_preview_allowed() || $this->is_published_product_layout() ) {
			$classes[] = 'wsc-guided-preview';
		}
		return array_values( array_unique( $classes ) );
	}

	public function is_allowed() {
		return isset( $_GET['wsc_layout_preview'] )
			&& is_string( $_GET['wsc_layout_preview'] )
			&& $this->layout_id() > 0
			&& ! is_admin() && ! wp_doing_ajax()
			&& is_user_logged_in() && current_user_can( 'manage_options' ) && current_user_can( 'manage_woocommerce' )
			&& current_user_can( 'edit_post', $this->layout_id() )
			&& 'woodmart' === get_template()
			&& function_exists( 'is_product' ) && is_product()
			&& in_array( (int) get_queried_object_id(), array( 29990, 29982, 30044 ), true )
			&& 'woodmart_layout' === get_post_type( $this->layout_id() )
			&& 'draft' === get_post_status( $this->layout_id() );
	}

	public function layout_id() {
		$value = isset( $_GET['wsc_layout_preview'] ) ? $_GET['wsc_layout_preview'] : '';
		return is_string( $value ) && in_array( $value, array( '32950', '32969', '33001' ), true ) ? (int) $value : 0;
	}

	public function prepare() {
		if ( ! $this->is_allowed() || ! class_exists( '\XTS\Modules\Layouts\Single_Product' ) ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
		$stylesheet = 33001 === $this->layout_id() ? 'product-reference-draft.css' : ( 32969 === $this->layout_id() ? 'product-guided-draft.css' : 'product-draft.css' );
		wp_enqueue_style( 'wsc-product-draft', plugins_url( 'assets/' . $stylesheet, dirname( __DIR__ ) . '/world-shading-custom.php' ), array(), 33001 === $this->layout_id() ? '1.4.6' : '1.3.18' );
		if ( in_array( $this->layout_id(), array( 32969, 33001 ), true ) ) {
			add_filter( 'body_class', array( $this, 'body_classes' ) );
			add_filter( 'woocommerce_product_tabs', array( $this, 'guided_tabs' ), 100 );
		}
		add_filter( 'elementor/widget/render_content', array( $this, 'phone_bidi' ) );
		remove_filter( 'template_include', array( \XTS\Modules\Layouts\Single_Product::get_instance(), 'override_template' ), 20 );
		add_filter( 'template_include', array( $this, 'template' ), 99 );
		add_action( 'admin_bar_menu', array( $this, 'preview_label' ), 100 );
	}

	public function template( $original ) {
		return $this->is_allowed() ? __DIR__ . '/layout-preview-template.php' : $original;
	}

	public function phone_bidi( $content ) {
		if ( false !== strpos( $content, 'href="tel:+97317644117"' ) && false === strpos( $content, '<bdi' ) ) {
			return str_replace( '+973 1764 4117', '<bdi dir="ltr">+973 1764 4117</bdi>', $content );
		}
		return $content;
	}

	public function body_classes( $classes ) {
		$classes[] = 'wsc-guided-preview';
		return $classes;
	}

	public function guided_tabs( $tabs ) {
		if ( isset( $tabs['additional_information'] ) ) {
			$tabs['additional_information']['title'] = 'Specifications';
		}
		unset( $tabs['brand_tab'] );
		return $tabs;
	}

	public function preview_label( $bar ) {
		$bar->add_node( array( 'id' => 'wsc-draft-preview', 'title' => 'DRAFT product layout preview — not live', 'href' => get_edit_post_link( $this->layout_id() ) ) );
	}
}
