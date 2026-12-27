<?php
/**
 * Full page text for the main rituals (Thai, Couples, Swedish, Deep Tissue, Reflexology,
 * Deluxe Reflexology, Foot Massage): what happens, who it suits, a comparison, what to know
 * before booking and ritual questions. The texts live in inc/data/ritual-pages.json.
 *
 * Once per data version the page text is put in place on rituals nobody has edited.
 * Edited rituals keep their text; an admin notice offers "Use the new text" (the old
 * text stays in the revisions).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zv_ritual_pages_data() {
	static $d = null;
	if ( null === $d ) {
		$f = __DIR__ . '/data/ritual-pages.json';
		$d = file_exists( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); // phpcs:ignore
	}
	return $d;
}

/** The "Visit us" section used at the end of every ritual page. */
function zv_visit_section_block() {
	return zv_sec( array( 'background' => 'cream', 'anchor' => 'visit', 'eyebrow' => 'Visit us', 'title' => 'A sanctuary in the heart of Madrid', 'text' => "A private, calm studio five minutes' walk from Puerta del Sol." ),
		array( zv_b( 'zv/visit', array( 'eyebrow' => '', 'title' => '', 'layout' => 'wide' ) ) ) );
}

/** Block list for one ritual page, or null when the data has no page for it. */
function zv_ritual_page_blocks( $slug ) {
	$p = zv_ritual_pages_data()['pages'][ $slug ] ?? null;
	if ( ! $p ) {
		return null;
	}
	$head = fn( $s ) => array_filter( array(
		'background' => $s['background'] ?? '',
		'eyebrow'    => $s['eyebrow'] ?? '',
		'title'      => $s['title'] ?? '',
		'text'       => $s['text'] ?? '',
	), fn( $v ) => '' !== $v );
	$col = fn( $c, $side ) => array(
		$side . 'Title' => $c['title'], $side . 'Text' => $c['text'], $side . 'Items' => implode( "\n", $c['items'] ),
	);
	$blocks = array();
	foreach ( $p['sections'] as $s ) {
		switch ( $s['type'] ) {
			case 'steps':
				$blocks[] = zv_sec( $head( $s ), array( zv_b( 'zv/steps', array(), array_map( fn( $x ) => zv_b( 'zv/step', array( 'title' => $x[0], 'text' => $x[1] ) ), $s['steps'] ) ) ) );
				break;
			case 'fit':
			case 'before':
				$blocks[] = zv_sec( $head( $s ), array( zv_b( 'zv/prose', array_filter( array(
					'items' => implode( "\n", $s['items'] ?? array() ),
					'note'  => $s['note'] ?? '',
				) ), array_map( 'zv_p', array_map( 'esc_html', $s['paras'] ) ) ) ) );
				break;
			case 'compare':
				$blocks[] = zv_sec( $head( $s ), array( zv_b( 'zv/compare', $col( $s['left'], 'left' ) + $col( $s['right'], 'right' ) ) ) );
				break;
			case 'map':
				$blocks[] = zv_sec( array(), array( zv_b( 'zv/foot-map' ) ) );
				break;
			case 'benefits':
				$blocks[] = zv_sec( $head( $s ), array( zv_b( 'zv/benefits', array(), array_map( fn( $x ) => zv_b( 'zv/benefit', array( 'icon' => $x[0], 'title' => $x[1], 'text' => $x[2] ) ), $s['items'] ) ) ) );
				break;
			case 'story':
				$blocks[] = zv_sec( array( 'padTop' => false ), array( zv_b( 'zv/story', array( 'eyebrow' => $s['eyebrow'], 'title' => $s['title'], 'quote' => $s['quote'] ), array_map( 'zv_p', array_map( 'esc_html', $s['paras'] ) ) ) ) );
				break;
			case 'faq':
				$items = array_map( fn( $x ) => array( $x[0], $x[1] ), $s['items'] );
				if ( $items ) {
					$items[0][2] = true;
				}
				$blocks[] = zv_sec( $head( $s ), array( zv_faq( $items ) ) );
				break;
			case 'callout':
				$url = '';
				if ( ! empty( $s['ritual'] ) ) {
					$r   = get_page_by_path( $s['ritual'], OBJECT, 'ritual' );
					$url = $r ? get_permalink( $r ) : '';
				} elseif ( ! empty( $s['page'] ) ) {
					$r   = get_page_by_path( $s['page'] );
					$url = $r ? get_permalink( $r ) : '';
				}
				$blocks[] = zv_sec( array( 'padTop' => false ), array( zv_b( 'zv/callout', array( 'icon' => '', 'text' => esc_html( $s['text'] ), 'price' => $s['price'], 'linkLabel' => $s['label'], 'linkUrl' => $url ?: zv_rituals_url() ) ) ) );
				break;
		}
	}
	$blocks[] = zv_visit_section_block();
	return $blocks;
}

/** Fill the ritual's intro and highlights where they are empty (or still the starter text). */
function zv_ritual_page_meta( $id, $p ) {
	if ( '' === trim( (string) get_post_meta( $id, 'zv_lead', true ) ) ) {
		update_post_meta( $id, 'zv_lead', $p['lead'] );
	}
	$hl = trim( (string) get_post_meta( $id, 'zv_highlights', true ) );
	if ( '' === $hl || ( isset( $p['highlights_old'] ) && $hl === $p['highlights_old'] ) ) {
		update_post_meta( $id, 'zv_highlights', implode( "\n", $p['highlights'] ) );
	}
}

function zv_ritual_page_apply( $post ) {
	$blocks = zv_ritual_page_blocks( $post->post_name );
	if ( ! $blocks ) {
		return;
	}
	kses_remove_filters();
	wp_update_post( array( 'ID' => $post->ID, 'post_content' => wp_slash( serialize_blocks( $blocks ) ) ) );
	kses_init_filters();
	if ( function_exists( 'zv_ritual_about_apply' ) ) {
		zv_ritual_about_apply( $post->ID ); // the description from the current site goes back on top
	}
}

add_action( 'init', function () {
	$d = zv_ritual_pages_data();
	if ( ! $d || wp_installing() || ! get_option( 'zv_seeded' ) || (string) get_option( 'zv_ritual_pages_v' ) === (string) ( $d['version'] ?? '' ) ) {
		return;
	}
	update_option( 'zv_ritual_pages_v', (string) $d['version'], false );
	$pending = array();
	foreach ( (array) $d['pages'] as $slug => $p ) {
		$post = get_page_by_path( $slug, OBJECT, 'ritual' );
		if ( ! $post ) {
			continue;
		}
		zv_ritual_page_meta( $post->ID, $p );
		if ( $post->post_modified_gmt === $post->post_date_gmt ) {
			zv_ritual_page_apply( $post );
			// Keep "never edited" true, so a later text update can replace it again.
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_modified' => $post->post_date, 'post_modified_gmt' => $post->post_date_gmt ), array( 'ID' => $post->ID ) );
			clean_post_cache( $post->ID );
		} else {
			$pending[] = $post->ID;
		}
	}
	// Card texts and area texts: only the untouched starter wording is replaced.
	foreach ( (array) ( $d['cards'] ?? array() ) as $slug => $c ) {
		$post = get_page_by_path( $slug, OBJECT, 'ritual' );
		if ( $post && trim( (string) get_post_meta( $post->ID, 'zv_desc', true ) ) === $c[0] ) {
			update_post_meta( $post->ID, 'zv_desc', $c[1] );
			if ( $post->post_excerpt === $c[0] ) {
				$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_excerpt' => $c[1] ), array( 'ID' => $post->ID ) );
				clean_post_cache( $post->ID );
			}
		}
	}
	foreach ( (array) ( $d['areas'] ?? array() ) as $slug => $c ) {
		$t = get_term_by( 'slug', $slug, 'area' );
		if ( $t && trim( (string) get_term_meta( $t->term_id, 'zv_long', true ) ) === $c[0] ) {
			update_term_meta( $t->term_id, 'zv_long', $c[1] );
		}
	}
	update_option( 'zv_ritual_pages_pending', $pending, false );
}, 33 );

add_action( 'admin_notices', function () {
	$ids = array_filter( (array) get_option( 'zv_ritual_pages_pending', array() ) );
	if ( ! $ids || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$names = implode( ', ', array_map( fn( $id ) => esc_html( get_the_title( $id ) ), $ids ) );
	$url   = wp_nonce_url( admin_url( 'admin-post.php?action=zv_ritual_pages' ), 'zv_ritual_pages' );
	$skip  = wp_nonce_url( admin_url( 'admin-post.php?action=zv_ritual_pages&skip=1' ), 'zv_ritual_pages' );
	echo '<div class="notice notice-info"><p><b>New page text for your rituals:</b> ' . $names . '. It adds what happens during the ritual, who it suits, what to know before booking and ritual questions, in English and Spanish. You edited these rituals before, so nothing was replaced. Your current text stays in the revisions.</p><p><a class="button button-primary" href="' . esc_url( $url ) . '">Use the new text</a> <a class="button" href="' . esc_url( $skip ) . '">Keep my text</a></p></div>'; // phpcs:ignore
} );

add_action( 'admin_post_zv_ritual_pages', function () {
	check_admin_referer( 'zv_ritual_pages' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed.' );
	}
	if ( empty( $_GET['skip'] ) ) {
		foreach ( (array) get_option( 'zv_ritual_pages_pending', array() ) as $id ) {
			$post = get_post( (int) $id );
			if ( $post && 'ritual' === $post->post_type ) {
				zv_ritual_page_apply( $post );
			}
		}
	}
	delete_option( 'zv_ritual_pages_pending' );
	wp_safe_redirect( admin_url( 'edit.php?post_type=ritual' ) );
	exit;
} );

// The ritual page heading is the ritual's name again ("Deep Tissue Massage"); "in Madrid" stays in the
// Google title. Headings 1.21.0 filled in are cleared; a heading someone typed is kept.
add_action( 'init', function () {
	if ( wp_installing() || get_option( 'zv_ritual_h1_cleared' ) ) {
		return;
	}
	update_option( 'zv_ritual_h1_cleared', 1, false );
	foreach ( (array) ( zv_ritual_pages_data()['pages'] ?? array() ) as $slug => $p ) {
		$post = get_page_by_path( $slug, OBJECT, 'ritual' );
		if ( $post && isset( $p['h1_old'] ) && trim( (string) get_post_meta( $post->ID, 'zv_h1', true ) ) === $p['h1_old'] ) {
			delete_post_meta( $post->ID, 'zv_h1' );
		}
	}
}, 34 );
