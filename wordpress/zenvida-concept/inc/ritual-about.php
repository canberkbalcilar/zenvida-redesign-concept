<?php
/**
 * "About this massage": the full ritual descriptions and questions from the current zenvida.es.
 *
 * The texts live in inc/data/ritual-about.json (English, plus "es": English as the page prints it => Spanish).
 * Each ritual page gets an "About this massage" section as its first section, and the ritual's
 * questions go to the top of the page's first list of questions. Both are ordinary blocks:
 * the team can edit or remove them like any other text.
 *
 * @package zenvida-concept
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zv_ritual_about_data() {
	static $d = null;
	if ( null === $d ) {
		$f = __DIR__ . '/data/ritual-about.json';
		$d = file_exists( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array(); // phpcs:ignore
		$d = is_array( $d ) ? $d : array();
	}
	return $d;
}

/** The first list of questions in a block tree, by reference (null when there is none). */
function &zv_ritual_about_faq( array &$blocks ) {
	$none = null;
	foreach ( $blocks as &$b ) {
		if ( 'zv/faq' === ( $b['blockName'] ?? '' ) ) {
			return $b;
		}
		if ( ! empty( $b['innerBlocks'] ) ) {
			$found = &zv_ritual_about_faq( $b['innerBlocks'] );
			if ( null !== $found ) {
				return $found;
			}
		}
	}
	return $none;
}

/** A ritual page's blocks with its description and questions added, or null when there is nothing to add. */
function zv_ritual_about_blocks( array $blocks, $slug ) {
	$d = zv_ritual_about_data();
	$p = $d['pages'][ $slug ] ?? null;
	if ( ! $p ) {
		return null;
	}
	$changed = false;
	$is_sec  = fn( $b ) => 'zv/section' === ( $b['blockName'] ?? '' );

	// 1. The "About this massage" section, once (it carries the anchor "about").
	if ( ! array_filter( $blocks, fn( $b ) => $is_sec( $b ) && 'about' === ( $b['attrs']['anchor'] ?? '' ) ) ) {
		$starter = null; // the starter section "About this ritual": a title and one sentence, nothing inside
		$first   = null;
		foreach ( $blocks as $i => $b ) {
			if ( ! $is_sec( $b ) ) {
				continue;
			}
			$first = $first ?? $i;
			if ( null === $starter && 'About this ritual' === ( $b['attrs']['eyebrow'] ?? '' ) && ! array_filter( (array) $b['innerBlocks'], fn( $x ) => ! empty( $x['blockName'] ) ) ) {
				$starter = $i;
			}
		}
		$next  = null !== $starter ? 'paper' : ( null !== $first ? ( $blocks[ $first ]['attrs']['background'] ?? 'paper' ) : 'paper' );
		$about = zv_sec(
			array_filter( array( 'background' => 'cream' === $next ? '' : 'cream', 'anchor' => 'about', 'title' => $p['title'] ?? ( $d['title'] ?? 'About this massage' ) ) ),
			array( zv_b( 'zv/prose', array(), array_map( 'zv_p', array_map( 'esc_html', (array) $p['about'] ) ) ) )
		);
		if ( null !== $starter ) {
			$blocks[ $starter ] = $about;
		} else {
			array_unshift( $blocks, $about );
		}
		$changed = true;
	}

	// 2. The ritual's questions, in front of the page's first list of questions (those already there are skipped).
	$faq = &zv_ritual_about_faq( $blocks );
	if ( null !== $faq ) {
		$key  = fn( $q ) => strtolower( zv_tr_norm( $q ) );
		$have = array();
		foreach ( (array) $faq['innerBlocks'] as $it ) {
			$have[ $key( $it['attrs']['question'] ?? '' ) ] = true;
		}
		$add = array();
		foreach ( (array) $p['faq'] as $q ) {
			if ( ! isset( $have[ $key( $q[0] ) ] ) ) {
				$add[] = zv_b( 'zv/faq-item', array( 'question' => $q[0], 'answer' => $q[1] ) );
			}
		}
		if ( $add ) {
			$faq['innerBlocks']  = array_merge( $add, (array) $faq['innerBlocks'] );
			$faq['innerContent'] = array_merge( array_fill( 0, count( $add ), null ), (array) $faq['innerContent'] );
			$changed             = true;
		}
	}
	unset( $faq );
	return $changed ? $blocks : null;
}

/** Add the description to one ritual page. The page's "last edited" date stays as it is. */
function zv_ritual_about_apply( $post_id ) {
	$post = get_post( $post_id );
	$new  = $post ? zv_ritual_about_blocks( parse_blocks( $post->post_content ), $post->post_name ) : null;
	if ( null === $new ) {
		return false;
	}
	$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => serialize_blocks( $new ) ), array( 'ID' => $post->ID ) );
	clean_post_cache( $post->ID );
	return true;
}

/** Spanish for the descriptions, written where a text has no Spanish yet. */
function zv_ritual_about_es() {
	$es = (array) ( zv_ritual_about_data()['es'] ?? array() );
	if ( ! $es || ! function_exists( 'zv_es_ready' ) || ! zv_es_ready() ) {
		return;
	}
	$have  = zv_tr_dictionary();
	$todo  = array_filter( $es, fn( $en ) => '' === (string) ( $have[ zv_tr_norm( $en ) ] ?? '' ), ARRAY_FILTER_USE_KEY );
	$write = array();
	foreach ( zv_tx_insert( array_map( 'strval', array_keys( $todo ) ) ) as $en => $id ) {
		$write[ $id ] = $todo[ $en ];
	}
	zv_tx_write( $write );
}

// Once per version of the texts: every ritual page that has a description in the data.
add_action( 'init', function () {
	$d = zv_ritual_about_data();
	if ( ! $d || wp_installing() || ! get_option( 'zv_seeded' ) || (string) get_option( 'zv_ritual_about_v' ) === (string) ( $d['version'] ?? '' ) ) {
		return;
	}
	update_option( 'zv_ritual_about_v', (string) ( $d['version'] ?? '' ), false );
	foreach ( array_keys( (array) $d['pages'] ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'ritual' );
		if ( $post ) {
			zv_ritual_about_apply( $post->ID );
		}
	}
	zv_ritual_about_es();
}, 39 );
