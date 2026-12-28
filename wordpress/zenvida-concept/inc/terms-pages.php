<?php
/**
 * Terms & Conditions pages carried over from the old site: Black Friday, the Christmas gift card
 * promotion, the Give Away draw and the Siesta Club membership.
 *
 * Their English and Spanish texts are separate legal documents (the Spanish one is not a line by line
 * translation), so each page holds both: a group "English version" and a group "Spanish version".
 * Visitors see the one for their language. The team edits both in the page editor.
 * Texts: inc/data/wix-terms.json, copied from the old site on 28 December 2026.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The documents: slug => [ title, title_es, en => parts, es => parts ]. */
function zv_terms_docs() {
	$file = __DIR__ . '/data/wix-terms.json';
	return file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
}

/** A group that shows in one language only ('en' or 'es'), named in the editor's list view. */
function zv_lang_group( $lang, $blocks ) {
	$class = 'zv-only-' . $lang;
	return array(
		'blockName'    => 'core/group',
		'attrs'        => array( 'metadata' => array( 'name' => 'es' === $lang ? 'Spanish version' : 'English version' ), 'className' => $class ),
		'innerBlocks'  => $blocks,
		'innerHTML'    => '<div class="wp-block-group ' . $class . '"></div>',
		'innerContent' => array_merge( array( '<div class="wp-block-group ' . $class . '">' ), array_fill( 0, count( $blocks ), null ), array( '</div>' ) ),
	);
}

/** Parts → blocks. Texts are stored as HTML (already escaped). */
function zv_terms_blocks( $parts ) {
	$out = array();
	foreach ( (array) $parts as $x ) {
		if ( 'h' === $x[0] ) {
			$out[] = zv_h( $x[1] );
		} elseif ( 'h3' === $x[0] ) {
			$out[] = zv_h( $x[1], 3 );
		} elseif ( 'ul' === $x[0] ) {
			$out[] = zv_list( (array) $x[1] );
		} else {
			$out[] = zv_p( $x[1] );
		}
	}
	return $out;
}

/** Create the pages that do not exist yet. A page that is already there is left as it is. */
function zv_seed_terms_pages() {
	$ids = array();
	foreach ( zv_terms_docs() as $slug => $doc ) {
		$have = get_page_by_path( $slug );
		if ( $have ) {
			$ids[ $slug ] = (int) $have->ID;
			continue;
		}
		$blocks = array( zv_lang_group( 'en', zv_terms_blocks( $doc['en'] ?? array() ) ), zv_lang_group( 'es', zv_terms_blocks( $doc['es'] ?? array() ) ) );
		kses_remove_filters();
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => (string) $doc['title'], 'post_name' => $slug, 'post_content' => wp_slash( serialize_blocks( $blocks ) ) ) );
		kses_init();
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = (int) $id;
		}
	}
	return $ids;
}

/** Once on a site that is already set up: the pages, then the Spanish page titles (when the Spanish version is on). */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) ) {
		return;
	}
	if ( '1' !== get_option( 'zv_terms_pages_v' ) ) {
		update_option( 'zv_terms_pages_v', '1' );
		zv_seed_terms_pages();
	}
	if ( '1' !== get_option( 'zv_terms_titles_v' ) && function_exists( 'zv_es_ready' ) && zv_es_ready() ) {
		update_option( 'zv_terms_titles_v', '1' );
		$es = array();
		foreach ( zv_terms_docs() as $doc ) {
			foreach ( zv_tx_forms( (string) $doc['title'] ) as $form ) {
				$es[ $form ] = (string) $doc['title_es'];
			}
			foreach ( zv_tx_forms( $doc['title'] . ' | ZenVida' ) as $form ) {
				$es[ $form ] = $doc['title_es'] . ' | ZenVida';
			}
		}
		$have  = zv_tr_dictionary();
		$write = array();
		foreach ( zv_tx_insert( array_keys( $es ) ) as $en => $id ) {
			if ( '' === (string) ( $have[ $en ] ?? '' ) ) { // a title the team already translated stays
				$write[ $id ] = $es[ $en ];
			}
		}
		zv_tx_write( $write );
	}
}, 38 );

/** A group marked for one language prints only there; the Spanish one is not sent through the translator. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/group' !== ( $block['blockName'] ?? '' ) || false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'zv-only-' ) ) {
		return $html;
	}
	$classes = preg_split( '/\s+/', (string) $block['attrs']['className'] );
	$es      = 'es' === zv_lang();
	if ( in_array( 'zv-only-es', $classes, true ) ) {
		return $es ? preg_replace( '/^(\s*<div\b)/', '$1 data-no-translation', $html, 1 ) : '';
	}
	if ( in_array( 'zv-only-en', $classes, true ) ) {
		return $es ? '' : $html;
	}
	return $html;
}, 10, 2 );

/**
 * Old Spanish addresses of terms pages (the old site had its own Spanish page names): sent to the page's
 * Spanish version here. Only looked at when the address is not found.
 */
function zv_old_terms_addresses() {
	return array(
		'es/black-friday-terminos-y-condiciones'           => 'es/black-friday-terms-conditions',
		'es/promocion-de-navidad-terminos-y-condiciones'   => 'es/xmas-gift-cards-flash-sale-terms-conditions',
		'es/terminos-condiciones-de-ganaun-ano-de-masajes' => 'es/year-of-massages-terms-and-conditions',
	);
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$base = trim( (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ), '/' );
	$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore
	if ( $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) + 1 );
	}
	$to = zv_old_terms_addresses()[ strtolower( $path ) ] ?? '';
	if ( $to ) {
		wp_safe_redirect( untrailingslashit( (string) get_option( 'home' ) ) . '/' . $to . '/', 301 );
		exit;
	}
}, 1 );
