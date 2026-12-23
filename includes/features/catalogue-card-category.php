<?php
/** World Shading: managed customisation module. */
defined( 'ABSPATH' ) || exit;

/**
 * Catalogue cards: render one most-specific assigned category.
 * Only changes rendered links on shop/taxonomy archives, never assignments.
 */
add_filter( 'get_the_terms', static function ( $terms, $post_id, $taxonomy ) {
	if ( 'product_cat' !== $taxonomy ) { return $terms; }
	if ( is_admin() || ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() ) ) {
		return $terms;
	}
	if ( is_wp_error( $terms ) || empty( $terms ) || count( $terms ) < 2 ) {
		return $terms;
	}
	// Limit the change to WoodMart's card label; filters and breadcrumbs keep all terms.
	$card_label = false;
	foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 8 ) as $frame ) {
		if ( isset( $frame['function'] ) && 'woodmart_product_categories' === $frame['function'] ) {
			$card_label = true;
			break;
		}
	}
	if ( ! $card_label ) { return $terms; }
	$depths = array();
	foreach ( $terms as $term ) {
		$depths[ $term->term_id ] = count( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) );
	}
	$max_depth = max( $depths );
	$candidates = array_values( array_filter( $terms, static function ( $term ) use ( $depths, $max_depth ) {
		return $depths[ $term->term_id ] === $max_depth;
	} ) );
	$primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_product_cat', true );
	usort( $candidates, static function ( $a, $b ) use ( $primary ) {
		$primary_order = (int) ( $b->term_id === $primary ) <=> (int) ( $a->term_id === $primary );
		if ( $primary_order ) { return $primary_order; }
		// A narrower branch is preferable to a broad material category such as GI.
		$count_order = (int) $a->count <=> (int) $b->count;
		return $count_order ?: strnatcasecmp( $a->name, $b->name ) ?: ( $a->term_id <=> $b->term_id );
	} );
	return array( $candidates[0] );
}, 20, 3 );



