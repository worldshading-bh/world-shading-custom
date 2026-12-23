<?php
/** World Shading: managed customisation module. */
defined( 'ABSPATH' ) || exit;

/** Search and browse categories inside the refined header chooser only. */
add_action( 'wp_footer', static function () {
    if ( is_admin() ) { return; }
    $script = file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/header-category-chooser.js' );
    wp_print_inline_script_tag( $script, array( 'id' => 'wsc-category-chooser' ) );
}, 30 );


