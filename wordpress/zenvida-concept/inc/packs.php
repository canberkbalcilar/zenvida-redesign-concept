<?php
/**
 * Packs (wp-admin): the session packs sold on the Offers page, on one simple screen.
 * Add, change, reorder, hide or delete a pack; everything is kept in the option zv_packs.
 *
 * The page shows them through the Packs block: photo cards, a few on each page (1, 2 …).
 * "Save €20" is worked out from the price of one visit in Rituals and only shows when it is true.
 * The button opens the pack's own page in Mindbody, or WhatsApp when there is none. Mindbody has a
 * separate pack for each language, so the Spanish page uses the Spanish link.
 * Under the cards: the massage specials (combinations sold at the studio) as cards, with one switch.
 * Sites made before 1.35.0 had three packs as blocks inside the page: replaced here once.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_PACKS_CAP = 'edit_others_posts'; // Editors and administrators

add_action( 'init', function () {
	zv_register( 'ritual-packs', 'Packs', 'tickets-alt', array(), 'zv_render_ritual_packs', array( 'parent' => array( 'zv/section' ) ) );
}, 20 );

/* ------------------------------------------------------------------------- data */

function zv_packs_empty() {
	return array( 'ritual' => 0, 'name' => '', 'n' => 0, 'min' => 60, 'price' => 0, 'valid' => 45, 'unit' => 'days', 'image' => '', 'label' => '', 'link' => '', 'link_es' => '', 'on' => true );
}

const ZV_PACKS_MINDBODY = 'https://go.mindbodyonline.com/book/app/pricing/bus_11kYajKdouXCib2R9r/';

/** Mindbody's English packs and the same packs in Spanish (widgets 9f341255ff and 9f376655ff). */
function zv_packs_spanish_link( $link ) {
	$es = array(
		'po_11kYajKdouXCi63jcW' => 'po_11kYajKdouXCi63jke', // Deluxe Reflexology × 10
		'po_11kYajKdouXCi63jbV' => 'po_11kYajKdouXCi63jmf', // Deluxe Reflexology × 5
		'po_11kYajKdouXCi63jdX' => 'po_11kYajKdouXCi63jjd', // Deep Tissue × 3
		'po_11kYajKdouXCi63jeY' => 'po_11kYajKdouXCi63jrk', // Swedish × 3
		'po_11kYajKdouXCi63jhb' => 'po_11kYajKdouXCi63jng', // Lymphatic × 3
		'po_11kYajKdouXCi63jic' => 'po_11kYajKdouXCi63joh', // Lymphatic × 5
		'po_11kYajKdouXCi63jfZ' => 'po_11kYajKdouXCi63jpi', // Sports × 3
		'po_11kYajKdouXCi63jga' => 'po_11kYajKdouXCi63jqj', // Sports × 5
	);
	$id = basename( (string) wp_parse_url( (string) $link, PHP_URL_PATH ) );
	return isset( $es[ $id ] ) ? ZV_PACKS_MINDBODY . $es[ $id ] : '';
}

/** Where "Buy this pack" goes, in the language of the page. */
function zv_packs_buy_url( $p ) {
	$url = 'es' === zv_lang() && ! empty( $p['link_es'] ) ? $p['link_es'] : $p['link'];
	// Mindbody opens in English unless the address names the language.
	return 'go.mindbodyonline.com' === wp_parse_url( $url, PHP_URL_HOST ) ? add_query_arg( 'locale', zv_lang(), $url ) : $url;
}

/** The packs ZenVida sells in Mindbody (December 2026). */
function zv_packs_defaults() {
	$feet = 'b84849_bc97f0d7591f40d3a0dce6cb229264c7~mv2.png';
	$back = 'b84849_053fa3c0ce6547089bbdce2b11a786e6~mv2.png';
	$bath = 'b84849_9e0380cb868c40ad91407065069912cc~mv2.jpg';
	$neck = 'b84849_3c6a459dcd71493ea41290b153870b6c~mv2.jpg';
	$oil  = 'b84849_1f1fa72b2a3f4ef89474097bb85fdecc~mv2.jpg';
	$rest = 'b84849_c9b0f029c3b049788e35b0fcc213cf7b~mv2.jpg';
	$rows = array( // ritual, name if that ritual is gone, sessions, minutes, price, valid, unit, photo, label, Mindbody id
		array( 'deluxe-reflexology', 'Deluxe Reflexology', 10, 60, 480, 4, 'months', $bath, 'Biggest pack', 'po_11kYajKdouXCi63jcW' ),
		array( 'deluxe-reflexology', 'Deluxe Reflexology', 5, 60, 270, 2, 'months', $feet, '', 'po_11kYajKdouXCi63jbV' ),
		array( 'deep-tissue-massage', 'Deep Tissue Massage', 3, 60, 243, 45, 'days', $back, '', 'po_11kYajKdouXCi63jdX' ),
		array( 'swedish-massage', 'Swedish Massage', 3, 60, 216, 45, 'days', $rest, '', 'po_11kYajKdouXCi63jeY' ),
		array( 'lymphatic-drainage-massage', 'Lymphatic Drainage', 3, 60, 216, 45, 'days', $oil, '', 'po_11kYajKdouXCi63jhb' ),
		array( 'lymphatic-drainage-massage', 'Lymphatic Drainage', 5, 60, 340, 45, 'days', $neck, '', 'po_11kYajKdouXCi63jic' ),
		array( 'sports-massage', 'Sports Massage', 3, 60, 243, 45, 'days', $back, '', 'po_11kYajKdouXCi63jfZ' ),
		array( 'sports-massage', 'Sports Massage', 5, 60, 383, 45, 'days', $rest, '', 'po_11kYajKdouXCi63jga' ),
	);
	$out  = array( 'per' => 4, 'packs' => array() );
	foreach ( $rows as $r ) {
		$p              = get_page_by_path( $r[0], OBJECT, 'ritual' );
		$out['packs'][] = array(
			'ritual' => $p ? (int) $p->ID : 0,
			'name'   => $r[1],
			'n'      => $r[2],
			'min'    => $r[3],
			'price'  => $r[4],
			'valid'  => $r[5],
			'unit'   => $r[6],
			'image'  => zv_img( $r[7], 800, 600 ),
			'label'  => $r[8],
			'link'   => ZV_PACKS_MINDBODY . $r[9],
			'link_es' => zv_packs_spanish_link( $r[9] ),
			'on'     => true,
		);
	}
	$out['classic'] = zv_packs_classic_defaults();
	return $out;
}

/** The massage specials under the packs: combinations sold at the studio, each with a button to WhatsApp. */
function zv_packs_classic_defaults() {
	$free = '15 FREE minutes | Extra massage time to focus on whichever area needs the most attention.';
	$one  = fn( $name, $min, $price, $was, $text, $items, $after = '' ) => array( 'name' => $name, 'title' => $min . ' min', 'text' => $text, 'items' => implode( "\n", $items ), 'after' => $after, 'price' => $price, 'was' => $was, 'btn' => 'Book on WhatsApp', 'note' => '', 'link' => '', 'main' => false, 'on' => true );
	return array(
		'on'      => true,
		'eyebrow' => 'Massage specials',
		'title'   => 'Popular combinations, just for you',
		'text'    => '',
		'packs'   => array(
			$one( 'Back to Rhythm', 110, 129, 150, 'Nearly 2 hours of hands, skin renewal and warm towels – and something Spanish to take home.', array(
				'Relaxing Swedish Massage · 60 min | A soothing massage with long, flowing strokes that melt away stress and stiffness, boost circulation and leave body and mind calm and renewed.',
				'Ritual Levante · 35 min | Our full-body exfoliation with Mar Menor sea salt, ground olive pit, cold-pressed almond oil and Spanish essential oils. Lift away dull skin and finish with a traditional warm, damp-towel removal, no shower needed. Skin left soft, glowing and lightly scented with orange, lemon and mint.',
				$free,
			) ),
			$one( 'Deep Relief Ritual', 90, 119, 130, 'An hour and a half of deep pressure, work on the feet – and something Spanish to take home.', array(
				'Deep Tissue Massage · 60 min | Slow, sustained work through the deeper layers of muscle to release knots, contractures and accumulated tension. Firm pressure, unhurried pace, relief that lasts.',
				'Foot Reflexology · 15 min | Precise pressure on the reflex points of the feet, where a day’s fatigue settles without you noticing. This is unhurried work that releases the whole body from the ground up.',
				$free,
			) ),
			$one( 'Zen Balance', 70, 99, 120, 'Every session is personalised, blending Deep tissue and Swedish massage techniques to suit your body’s needs, and includes:', array(
				'a classic facial massage to ease tension and refresh your complexion',
				'soothing hot stones to release deeper muscle tension',
			), 'Designed to restore harmony between body and mind, it leaves you relaxed, recharged and reconnected with your sense of calm.' ),
		),
	);
}

/** True while the box under the packs still holds the three packs it started with (Express, Zen Balance, Zen Starter). */
function zv_packs_classic_is_old( $c ) {
	$names = is_array( $c ) ? array_column( (array) ( $c['packs'] ?? array() ), 'name' ) : array();
	return array( 'Express', 'Zen Balance', 'Zen Starter' ) === $names && 'Come back for less' === ( $c['title'] ?? '' ) && ! isset( $c['eyebrow'] );
}

function zv_packs_data() {
	$d = get_option( 'zv_packs' );
	if ( ! is_array( $d ) ) {
		$d = zv_packs_defaults();
	}
	$packs = array_filter( (array) ( $d['packs'] ?? array() ), 'is_array' );
	$classic = is_array( $d['classic'] ?? null ) ? $d['classic'] : zv_packs_classic_defaults();
	$classic += array( 'eyebrow' => 'Packs', 'title' => '', 'text' => '', 'packs' => array() ); // saved before 1.36.11: no small heading of its own
	$classic['packs'] = array_map( fn( $p ) => (array) $p + array( 'text' => '', 'after' => '' ), (array) $classic['packs'] );
	return array(
		'classic' => $classic,
		'per'   => 8 === (int) ( $d['per'] ?? 4 ) ? 8 : 4,
		'packs' => array_values( array_map( fn( $p ) => wp_parse_args( $p, array( 'link_es' => zv_packs_spanish_link( $p['link'] ?? '' ) ) + zv_packs_empty() ), $packs ) ),
	);
}

/** The ritual of a pack: name, photo and the price of one visit of the same length (null = not known). */
function zv_packs_ritual( $p ) {
	$post = $p['ritual'] ? get_post( $p['ritual'] ) : null;
	if ( ! $post || 'ritual' !== $post->post_type || 'trash' === $post->post_status ) {
		return array( 'name' => $p['name'], 'image' => '', 'single' => null );
	}
	$r      = zv_ritual_data( $post );
	$single = null;
	foreach ( $r['opts'] as $o ) {
		if ( (int) $o[0] === (int) $p['min'] && null !== $o[1] ) {
			$single = (float) $o[1];
		}
	}
	return array( 'name' => $r['name'], 'image' => (string) get_post_meta( $post->ID, 'zv_image', true ), 'single' => $single );
}

/** The photo of a pack that has none of its own and no ritual photo. */
function zv_packs_photo() {
	return zv_img( 'b84849_bc97f0d7591f40d3a0dce6cb229264c7~mv2.png', 800, 600 );
}

/** 383 => "383", 76.6 => "76.60". */
function zv_packs_num( $n ) {
	$n = round( (float) $n, 2 );
	return floor( $n ) === $n ? (string) (int) $n : number_format( $n, 2, '.', '' );
}

/** The page that shows the packs. */
function zv_packs_page_id() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%<!-- wp:zv/ritual-packs%' ORDER BY ID LIMIT 1" ); // phpcs:ignore
}

/* --------------------------------------------------------------------- the page */

function zv_render_ritual_packs() {
	$d     = zv_packs_data();
	$packs = array_values( array_filter( $d['packs'], fn( $p ) => $p['on'] && $p['n'] > 0 && $p['price'] > 0 ) );
	$cards = '';
	$i     = 0;
	foreach ( $packs as $p ) {
		$r = zv_packs_ritual( $p );
		if ( '' === trim( $r['name'] ) ) {
			continue;
		}
		$name  = zv_tr( $r['name'] );
		$what  = zv__( '{n} sessions · {m} min each', array( 'n' => (int) $p['n'], 'm' => (int) $p['min'] ) );
		$one   = 1 === (int) $p['valid'];
		$valid = 'months' === $p['unit']
			? zv__( $one ? 'Valid for {n} month' : 'Valid for {n} months', array( 'n' => (int) $p['valid'] ) )
			: zv__( $one ? 'Valid for {n} day' : 'Valid for {n} days', array( 'n' => (int) $p['valid'] ) );
		$less  = null === $r['single'] ? 0 : round( $r['single'] * $p['n'] - $p['price'], 2 );
		$eur   = fn( $n ) => zv__( '€{n}', array( 'n' => zv_packs_num( $n ) ) );
		$url   = zv_packs_buy_url( $p ) ?: 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ) . '?text=' . rawurlencode( zv__( 'Hi ZenVida! I would like this pack: {name}, {what}.', array( 'name' => $name, 'what' => $what ) ) );
		$page  = intdiv( $i, $d['per'] ) + 1;
		$cards .= '<article class="pk-card' . ( '' !== $p['label'] ? ' is-main' : '' ) . '" data-page="' . $page . '"' . ( $page > 1 ? ' hidden' : '' ) . '>'
			. '<div class="pk-img">' . zv_image( $p['image'] ?: ( $r['image'] ?: zv_packs_photo() ), array( 'sizes' => '(max-width: 640px) 120px, (max-width: 1040px) 50vw, 290px' ) )
			. ( '' !== $p['label'] ? '<span class="pk-label">' . zv_e( $p['label'] ) . '</span>' : '' ) . '</div>'
			. '<div class="pk-body">'
			. '<p class="pk-what" data-no-translation>' . zv_e( $what ) . '</p>'
			. '<h3>' . zv_e( $r['name'] ) . '</h3>'
			. '<p class="pk-price" data-no-translation><b>' . zv_e( $eur( $p['price'] ) ) . '</b>' . ( $less > 0 ? '<span>' . zv_e( zv__( 'Save {amount}', array( 'amount' => $eur( $less ) ) ) ) . '</span>' : '' ) . '</p>'
			. '<p class="pk-valid" data-no-translation>' . zv_e( $valid ) . '</p>'
			. '<a class="btn ' . ( '' !== $p['label'] ? 'btn-dark' : 'btn-ghost' ) . '" href="' . esc_url( $url ) . '"' . ( 0 !== strpos( $url, home_url() ) ? ' target="_blank" rel="noopener"' : '' )
			. ' aria-label="' . esc_attr( zv__( 'Buy this pack' ) . ': ' . $name . ', ' . $what ) . '" data-no-translation>' . zv_e( zv__( 'Buy this pack' ) ) . '</a>'
			. '</div></article>';
		zv_sd_add( 'pack', array( 'kicker' => $name, 'title' => $what, 'price' => '€' . zv_packs_num( $p['price'] ), 'items' => $valid ) );
		$i++;
	}
	$classic = zv_packs_classic( $d['classic'] );
	if ( ! $i ) {
		return $classic;
	}
	$pages = (int) ceil( $i / $d['per'] );
	$pager = '';
	if ( $pages > 1 ) {
		$f = get_template_directory() . '/assets/js/packs.js';
		wp_enqueue_script( 'zv-packs', get_template_directory_uri() . '/assets/js/packs.js', array(), ZV_VERSION . '.' . filemtime( $f ), true );
		$arrow = fn( $path ) => '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></svg>';
		$range = zv__( 'Packs {from} to {to} of {n}' );
		$nums  = '';
		for ( $n = 1; $n <= $pages; $n++ ) {
			$nums .= '<button type="button" data-go="' . $n . '" aria-label="' . esc_attr( zv__( 'Page {n}', array( 'n' => $n ) ) ) . '"' . ( 1 === $n ? ' aria-current="page"' : '' ) . '>' . $n . '</button>';
		}
		$pager = '<nav class="pk-pager" aria-label="' . esc_attr( zv__( 'Pages of packs' ) ) . '" data-no-translation hidden>'
			. '<p aria-live="polite" data-range="' . esc_attr( $range ) . '">' . zv_e( strtr( $range, array( '{from}' => 1, '{to}' => min( $i, $d['per'] ), '{n}' => $i ) ) ) . '</p>'
			. '<div><button type="button" data-go="prev" aria-label="' . esc_attr( zv__( 'Previous packs' ) ) . '" disabled>' . $arrow( 'M15 5l-7 7 7 7' ) . '</button>' . $nums
			. '<button type="button" data-go="next" aria-label="' . esc_attr( zv__( 'Next packs' ) ) . '">' . $arrow( 'M9 5l7 7-7 7' ) . '</button></div></nav>'
			. '<noscript><style>.pk-card[hidden]{display:flex!important}</style></noscript>'; // without JavaScript: all packs
	}
	return '<div class="pk" data-packs><div class="pk-grid">' . $cards . '</div>' . $pager . '</div>' . $classic;
}

/** The massage specials under the packs: heading and one card per special. Empty when switched off. */
function zv_packs_classic( $c ) {
	$cards = '';
	foreach ( empty( $c['on'] ) ? array() : (array) $c['packs'] as $p ) {
		if ( empty( $p['on'] ) || $p['price'] <= 0 || '' === $p['name'] ) {
			continue;
		}
		$eur   = fn( $n ) => zv_e( zv__( '€{n}', array( 'n' => zv_packs_num( $n ) ) ) );
		$items = '';
		$plain = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $p['items'] ) ) ) as $line ) { // "Name | description", or one plain line
			$part    = array_map( 'trim', explode( '|', $line, 2 ) );
			$plain[] = implode( ': ', array_filter( $part ) );
			$items  .= '' !== ( $part[1] ?? '' ) ? '<li><b>' . zv_e( $part[0] ) . '</b><span>' . zv_e( $part[1] ) . '</span></li>' : '<li><span>' . zv_e( $part[0] ) . '</span></li>';
		}
		$url   = zv_packs_buy_url( $p ) ?: 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ) . '?text=' . rawurlencode( zv__( 'Hi ZenVida! I would like to book: {name}, {what}.', array( 'name' => zv_tr( $p['name'] ), 'what' => zv_tr( $p['title'] ) ) ) );
		$cards .= '<article class="pack' . ( $p['main'] ? ' featured' : '' ) . '">'
			. ( '' !== $p['title'] ? '<span class="k">' . zv_e( $p['title'] ) . '</span>' : '' )
			. '<h3>' . zv_e( $p['name'] ) . '</h3>'
			. '<div class="pack-price" data-no-translation><b>' . $eur( $p['price'] ) . '</b>' . ( $p['was'] > $p['price'] ? '<span class="was">' . zv_e( zv__( 'Regular price' ) ) . ' <s>' . $eur( $p['was'] ) . '</s></span>' : '' ) . '</div>'
			. ( '' !== $p['text'] ? '<p class="sp-text">' . zv_e( $p['text'] ) . '</p>' : '' )
			. ( $items ? '<ul>' . $items . '</ul>' : '' )
			. ( '' !== $p['after'] ? '<p class="sp-text">' . zv_e( $p['after'] ) . '</p>' : '' )
			. zv_btn( $p['btn'] ?: 'Book on WhatsApp', $url, $p['main'] ? 'sand' : 'dark', 0 !== strpos( $url, home_url() ) ? ' target="_blank" rel="noopener"' : '' )
			. ( $p['note'] ? '<small>' . zv_e( $p['note'] ) . '</small>' : '' )
			. '</article>';
		zv_sd_add( 'pack', array( 'kicker' => $p['name'], 'title' => $p['title'], 'price' => '€' . zv_packs_num( $p['price'] ), 'items' => implode( "\n", array_filter( array_merge( array( $p['text'] ), $plain, array( $p['after'] ) ) ) ) ) );
	}
	return '' === $cards ? '' : '<div class="pk-classic" id="specials"><div class="sec-head"><div>' . ( '' !== $c['eyebrow'] ? '<span class="eyebrow">' . zv_e( $c['eyebrow'] ) . '</span>' : '' ) . '<h2>' . zv_e( $c['title'] ) . '</h2>'
		. ( $c['text'] ? '<p class="lead">' . zv_e( $c['text'] ) . '</p>' : '' ) . '</div></div><div class="packs specials">' . $cards . '</div></div>';
}

/* --------------------------------------------- one-time change of the Offers page */

/** The section on the Offers page (also used by the seed). */
function zv_packs_section() {
	return zv_sec( array(
		'anchor'  => 'packs',
		'eyebrow' => 'Packs',
		'title'   => 'Come back for less',
		'text'    => 'Buy your sessions together, then book each one when it suits you.',
	), array( zv_b( 'zv/ritual-packs' ) ) );
}

/** Questions about packs: the old question => [new question, new answer]. */
function zv_packs_faq() {
	return array(
		'Can I share my pack?'            => array( 'How long is my pack valid?', 'Each pack shows how long it is valid, counted from the day you buy it. Please use all your sessions before it ends.' ),
		'Can I use a pack for any ritual?' => array( 'Can I use a pack for any ritual?', 'Each pack says which rituals it covers. For a longer ritual you pay the difference at the studio.' ),
		'How do I pay?'                   => array( 'How do I pay?', 'Packs: online when you buy them, or at the studio by card or cash.' ),
	);
}

/**
 * Put the new packs into a page's blocks. Only our own old packs and texts are replaced;
 * what the studio wrote stays. Returns the blocks, or null when there is nothing to change.
 */
function zv_packs_swap( $blocks ) {
	$plain = fn( $s ) => trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' ) ) );
	$text  = array( // our old text => the new one
		'A monthly ritual, packs that save, and a loyalty card for every visit.' => 'A monthly ritual, session packs, and a loyalty card for every visit.',
		'5 or 10 sessions' => '3, 5 or 10 sessions',
		'Zen Starter and Zen Balance. Save up to 20% on reflexology and massage.' => 'Deluxe Reflexology or massage: buy your sessions together, book them when it suits you.',
	);
	$answers = array(
		'Yes, packs can be used by family and friends. Just tell us the name of the pack holder when you book.',
		'Any ritual of the same length. For a longer ritual you pay the difference at the studio.',
		'Each pack is for the ritual it names. For a longer ritual you pay the difference at the studio.', // 1.35.0
		'At the studio by card or cash, or we send you a secure payment link.',
	);
	$hit  = false;
	$walk = function ( $list ) use ( &$walk, &$hit, $plain, $text, $answers ) {
		foreach ( $list as $i => $b ) {
			$a = $b['attrs'] ?? array();
			if ( 'zv/section' === $b['blockName'] ) {
				foreach ( $b['innerBlocks'] as $in ) {
					$names = array_map( fn( $p ) => $plain( $p['attrs']['kicker'] ?? '' ), $in['innerBlocks'] );
					if ( 'zv/packs' === $in['blockName'] && $names && ! array_diff( $names, array( 'Express', 'Zen Balance', 'Zen Starter' ) ) ) {
						$new = zv_packs_section();
						if ( 'Come back for less' !== $plain( $a['title'] ?? '' ) ) {
							$new['attrs'] = $a; // their own heading stays
						}
						$list[ $i ] = $new;
						$hit        = true;
						continue 2;
					}
				}
			}
			if ( 'zv/faq-item' === $b['blockName'] ) {
				$q = zv_packs_faq()[ $plain( $a['question'] ?? '' ) ] ?? null;
				if ( $q && in_array( $plain( $a['answer'] ?? '' ), $answers, true ) ) {
					$list[ $i ]['attrs']['question'] = $q[0];
					$list[ $i ]['attrs']['answer']   = $q[1];
					$hit = true;
				}
			} elseif ( in_array( $b['blockName'], array( 'zv/page-head', 'zv/offer' ), true ) ) {
				foreach ( array( 'title', 'text' ) as $k ) {
					if ( isset( $a[ $k ], $text[ $plain( $a[ $k ] ) ] ) ) {
						$list[ $i ]['attrs'][ $k ] = $text[ $plain( $a[ $k ] ) ];
						$hit = true;
					}
				}
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$list[ $i ]['innerBlocks'] = $walk( $b['innerBlocks'] );
			}
		}
		return $list;
	};
	$out = $walk( $blocks );
	return $hit ? $out : null;
}

add_action( 'init', function () {
	if ( '2' === get_option( 'zv_packs_setup' ) || ! get_option( 'zv_seeded' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_packs_setup', '2' );
	$data = get_option( 'zv_packs' );
	if ( ! is_array( $data ) ) {
		update_option( 'zv_packs', zv_packs_defaults() );
	} elseif ( ! isset( $data['classic'] ) ) { // 1.35.0 kept Express as a hidden card; it is a classic pack now
		$data['packs']   = array_values( array_filter( (array) $data['packs'], fn( $p ) => ! ( empty( $p['on'] ) && 5 === (int) $p['n'] && 25 === (int) $p['min'] && 110.0 === (float) $p['price'] ) ) );
		$data['classic'] = zv_packs_classic_defaults();
		update_option( 'zv_packs', $data );
	}
	$offers = get_page_by_path( 'offers' );
	foreach ( array_filter( array( $offers, get_post( (int) get_option( 'page_on_front' ) ) ) ) as $page ) {
		$new = zv_packs_swap( parse_blocks( $page->post_content ) );
		if ( null === $new ) {
			continue;
		}
		$kses = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters();
		wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( serialize_blocks( $new ) ) ) );
		if ( $kses ) {
			kses_init_filters();
		}
	}
	$old = 'Massage packs in Madrid to come back for less: 5 or 10 sessions you can share with family and friends, and a monthly ritual from €55. Three minutes from Sol.';
	if ( $offers && get_post_meta( $offers->ID, 'rank_math_description', true ) === $old ) {
		update_post_meta( $offers->ID, 'rank_math_description', 'Massage packs in Madrid: 3, 5 or 10 sessions of massage or reflexology in one payment, plus massage specials and a loyalty card. Three minutes from Sol.' );
	}
}, 42 );

/* ----------------------------------------------------------------- admin screen */

add_action( 'admin_menu', function () {
	add_menu_page( 'Offers', 'Offers', ZV_PACKS_CAP, 'zv-packs', 'zv_packs_page', 'dashicons-tickets-alt', 27 ); // packs, seasonal specials, giveaway
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( $hook, 'zv-packs' ) ) {
		return;
	}
	$f = '/assets/js/packs-admin.js';
	wp_enqueue_script( 'zv-packs-admin', get_template_directory_uri() . $f, array( 'zv-admin' ), ZV_VERSION . '.' . filemtime( get_template_directory() . $f ), true );
	$rituals = array();
	foreach ( zv_all_rituals() as $r ) {
		$rituals[ $r['id'] ] = array(
			'name'  => $r['name'],
			'image' => zv_image_small( (string) get_post_meta( $r['id'], 'zv_image', true ) ),
			'opts'  => $r['opts'],
		);
	}
	wp_add_inline_script( 'zv-packs-admin', 'window.ZV_PACKS = ' . wp_json_encode( array( 'rituals' => (object) $rituals, 'photo' => zv_image_small( zv_packs_photo() ) ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	wp_add_inline_style( 'zv-admin', zv_brand_font_css() ); // the card preview uses the brand fonts
} );

add_action( 'admin_post_zv_packs', function () {
	check_admin_referer( 'zv_packs' );
	if ( ! current_user_can( ZV_PACKS_CAP ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$in   = wp_unslash( $_POST ); // phpcs:ignore
	$data = array( 'per' => 8 === (int) ( $in['per'] ?? 4 ) ? 8 : 4, 'packs' => array() );
	$held = 0;
	foreach ( (array) ( $in['packs'] ?? array() ) as $row ) {
		$row  = (array) $row;
		$line = fn( $k ) => trim( sanitize_text_field( (string) ( $row[ $k ] ?? '' ) ) );
		$rit  = absint( $row['ritual'] ?? 0 );
		$rit  = $rit && 'ritual' === get_post_type( $rit ) ? $rit : 0;
		$p    = array(
			'ritual' => $rit,
			'name'   => $rit ? html_entity_decode( get_the_title( $rit ), ENT_QUOTES, 'UTF-8' ) : $line( 'name' ),
			'n'      => min( 100, absint( $row['n'] ?? 0 ) ),
			'min'    => min( 600, absint( $row['min'] ?? 0 ) ),
			'price'  => max( 0, round( (float) str_replace( ',', '.', $line( 'price' ) ), 2 ) ),
			'valid'  => min( 999, absint( $row['valid'] ?? 0 ) ),
			'unit'   => 'months' === ( $row['unit'] ?? '' ) ? 'months' : 'days',
			'image'  => esc_url_raw( $line( 'image' ) ),
			'label'  => $line( 'label' ),
			'link'   => esc_url_raw( $line( 'link' ), array( 'http', 'https' ) ),
			'link_es' => esc_url_raw( $line( 'link_es' ), array( 'http', 'https' ) ),
			'on'     => ! empty( $row['on'] ),
		);
		if ( '' === $p['name'] && ! $p['n'] && ! $p['price'] ) {
			continue; // an empty box is not a pack
		}
		if ( $p['on'] && ( '' === $p['name'] || ! $p['n'] || ! $p['min'] || ! $p['price'] || ! $p['valid'] ) ) {
			$p['on'] = false; // kept, but not on the website until it is complete
			$held++;
		}
		$data['packs'][] = $p;
	}
	$data['classic'] = zv_packs_data()['classic'];
	if ( is_array( $in['classic'] ?? null ) ) {
		$c               = $in['classic'];
		$money           = fn( $v ) => max( 0, round( (float) str_replace( ',', '.', (string) $v ), 2 ) );
		$data['classic'] = array( 'on' => ! empty( $c['on'] ), 'eyebrow' => sanitize_text_field( (string) ( $c['eyebrow'] ?? '' ) ), 'title' => sanitize_text_field( (string) ( $c['title'] ?? '' ) ), 'text' => sanitize_text_field( (string) ( $c['text'] ?? '' ) ), 'packs' => array() );
		foreach ( (array) ( $c['packs'] ?? array() ) as $row ) {
			$row = (array) $row;
			$t   = fn( $k ) => sanitize_text_field( (string) ( $row[ $k ] ?? '' ) );
			$data['classic']['packs'][] = array(
				'name'  => $t( 'name' ),
				'title' => $t( 'title' ),
				'text'  => $t( 'text' ),
				'items' => trim( sanitize_textarea_field( (string) ( $row['items'] ?? '' ) ) ),
				'after' => $t( 'after' ),
				'price' => $money( $row['price'] ?? 0 ),
				'was'   => $money( $row['was'] ?? 0 ),
				'btn'   => $t( 'btn' ),
				'note'  => $t( 'note' ),
				'link'  => esc_url_raw( trim( (string) ( $row['link'] ?? '' ) ), array( 'http', 'https' ) ),
				'main'  => ! empty( $row['main'] ),
				'on'    => ! empty( $row['on'] ),
			);
		}
	}
	update_option( 'zv_packs', $data );
	update_option( 'zv_packs_setup', '2' );
	zv_seasonal_save( $in['seasonal'] ?? null );
	zv_giveaway_save( $in['giveaway'] ?? null );
	wp_safe_redirect( admin_url( 'admin.php?page=zv-packs&saved=1' . ( $held ? '&held=' . $held : '' ) ) );
	exit;
} );

function zv_packs_page() {
	$d    = zv_packs_data();
	$page = zv_packs_page_id();
	$url  = $page ? get_permalink( $page ) . '#packs' : '';
	$held = absint( $_GET['held'] ?? 0 ); // phpcs:ignore
	?>
	<div class="wrap zvpk">
		<div class="zvpk-top">
			<div>
				<h1>Offers</h1>
				<p>Everything on the Offers page, in three parts: <a href="#zvpkList">Packs</a> · <a href="#zvSeason">Seasonal specials</a> · <a href="#zvGiveaway">Giveaway</a>. One <b>Save changes</b> button at the bottom saves all of them.</p>
				<p><b>Packs.</b> Type a new price in the box, or press <b>Edit</b> to change everything else.</p>
			</div>
			<button type="button" class="button button-primary button-hero" id="zvpkAdd"><span aria-hidden="true">+</span> Add a pack</button>
		</div>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success inline zvj-saved"><p><b>Saved.</b> The Offers page now shows your changes.<?php if ( $url ) : ?> <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">See the page ↗</a><?php endif; ?></p></div>
		<?php endif; ?>
		<?php if ( $held ) : ?>
			<div class="notice notice-warning inline"><p><?php echo 1 === $held ? 'One pack is not finished yet, so it is under <b>Hidden</b>.' : esc_html( $held ) . ' packs are not finished yet, so they are under <b>Hidden</b>.'; ?> Fill in the ritual, sessions, minutes, price and validity, then switch it on.</p></div>
		<?php endif; ?>
		<?php if ( ! $page ) : ?>
			<div class="notice notice-warning inline"><p>No page shows these packs yet. Open the Offers page in the editor and add the block <b>Packs</b> to a section.</p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="zvpkForm">
			<input type="hidden" name="action" value="zv_packs">
			<?php wp_nonce_field( 'zv_packs' ); ?>
			<div class="zvpk-list" id="zvpkList">
				<?php foreach ( $d['packs'] as $i => $p ) { zv_packs_box( $i, $p ); } ?>
			</div>
			<template id="zvpkNew"><?php zv_packs_box( '__i__', array_merge( zv_packs_empty(), array( 'n' => '', 'price' => '' ) ) ); ?></template>
			<?php zv_packs_classic_box( $d['classic'] ); ?>
			<?php zv_seasonal_box(); ?>
			<?php zv_giveaway_box(); ?>
			<?php if ( function_exists( 'zv_es_ready' ) && zv_es_ready() ) : ?>
				<p class="zvj-help zvj-es"><span class="dashicons dashicons-translation" aria-hidden="true"></span> Prices, sessions and buttons are shown in Spanish by themselves. Texts you write yourself (a label, a name, a list) need a Spanish text: after saving, open <a href="<?php echo esc_url( admin_url( 'admin.php?page=zv-translations' ) ); ?>">Translations</a>.</p>
			<?php endif; ?>
			<div class="zvj-bar">
				<button type="submit" class="button button-primary button-hero">Save changes</button>
				<?php if ( $url ) : ?><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">See the Offers page ↗</a><?php endif; ?>
				<span class="zvj-dirty" id="zvpkDirty" role="status" hidden>You have changes that are not saved yet.</span>
				<label class="zvpk-per">Packs on each page
					<select name="per"><option value="4"<?php selected( $d['per'], 4 ); ?>>4</option><option value="8"<?php selected( $d['per'], 8 ); ?>>8</option></select>
				</label>
			</div>
		</form>
	</div>
	<?php
}

/** One pack on the Packs screen: a row, and the form behind "Edit". */
function zv_packs_box( $i, $p ) {
	$n     = fn( $k ) => esc_attr( 'packs[' . $i . '][' . $k . ']' );
	$price = '' === $p['price'] || ! $p['price'] ? '' : zv_packs_num( $p['price'] );
	$list  = zv_all_rituals();
	$known = in_array( (int) $p['ritual'], array_column( $list, 'id' ), true );
	$photo = $p['image'] ? zv_image_small( $p['image'] ) : '';
	$arrow = fn( $path ) => '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></svg>';
	?>
	<div class="zvpk-pack">
		<div class="zvpk-row">
			<div class="zvpk-move">
				<button type="button" data-zvpk="up" aria-label="Move up"><?php echo $arrow( 'M6 15l6-6 6 6' ); // phpcs:ignore ?></button>
				<button type="button" data-zvpk="down" aria-label="Move down"><?php echo $arrow( 'M6 9l6 6 6-6' ); // phpcs:ignore ?></button>
			</div>
			<span class="zvpk-thumb"><img data-out="photo" src="<?php echo esc_url( $photo ); ?>" alt=""></span>
			<div class="zvpk-name"><b data-out="name"></b><span data-out="info"></span></div>
			<label class="zvpk-price"><span aria-hidden="true">€</span><input type="text" inputmode="decimal" name="<?php echo $n( 'price' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $price ); ?>" data-f="price" aria-label="Pack price in euros"></label>
			<span class="zvpk-note" data-out="note"></span>
			<label class="zvpk-on"><span class="zv-switch"><input type="checkbox" name="<?php echo $n( 'on' ); // phpcs:ignore ?>" value="1" data-f="on" aria-label="Show on the website"<?php checked( ! empty( $p['on'] ) ); ?>><span></span></span> <span data-out="on"></span></label>
			<button type="button" class="button" data-zvpk="edit" aria-expanded="false">Edit</button>
		</div>
		<div class="zvpk-edit" hidden>
			<div class="zvpk-fields">
				<div class="zvpk-2">
					<label class="zvj-field"><span>Ritual</span>
						<select name="<?php echo $n( 'ritual' ); // phpcs:ignore ?>" data-f="ritual">
							<?php if ( $p['ritual'] && ! $known ) : ?><option value="<?php echo (int) $p['ritual']; ?>" selected><?php echo esc_html( zv_packs_ritual( $p )['name'] ); ?> (hidden)</option><?php endif; ?>
							<?php foreach ( $list as $r ) : ?><option value="<?php echo (int) $r['id']; ?>"<?php selected( (int) $p['ritual'], $r['id'] ); ?>><?php echo esc_html( $r['name'] ); ?></option><?php endforeach; ?>
							<option value="0"<?php selected( ! $p['ritual'] && ( '__i__' !== $i ) ); ?>>Another name…</option>
							<?php if ( '__i__' === $i ) : ?><option value="" selected>Choose a ritual</option><?php endif; ?>
						</select>
					</label>
					<label class="zvj-field"><span>Small label on the photo (optional)</span><input type="text" name="<?php echo $n( 'label' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['label'] ); ?>" data-f="label" maxlength="24" placeholder="For example: New"></label>
				</div>
				<label class="zvj-field" data-own-name><span>Name of the pack</span><input type="text" name="<?php echo $n( 'name' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['name'] ); ?>" data-f="name" maxlength="60" placeholder="For example: Summer pack"></label>
				<div class="zvpk-4">
					<label class="zvj-field"><span>Sessions</span><input type="text" inputmode="numeric" name="<?php echo $n( 'n' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['n'] ?: '' ); ?>" data-f="n"></label>
					<label class="zvj-field"><span>Minutes each</span><input type="text" inputmode="numeric" name="<?php echo $n( 'min' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['min'] ?: '' ); ?>" data-f="min"></label>
					<label class="zvj-field"><span>Pack price, €</span><input type="text" inputmode="decimal" value="<?php echo esc_attr( $price ); ?>" data-f="price2"></label>
					<div class="zvj-field"><span>Valid for</span><div class="zvpk-valid"><input type="text" inputmode="numeric" name="<?php echo $n( 'valid' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['valid'] ?: '' ); ?>" data-f="valid" aria-label="Valid for, number"><select name="<?php echo $n( 'unit' ); // phpcs:ignore ?>" data-f="unit" aria-label="Days or months"><option value="days"<?php selected( $p['unit'], 'days' ); ?>>days</option><option value="months"<?php selected( $p['unit'], 'months' ); ?>>months</option></select></div></div>
				</div>
				<p class="zvpk-sum" data-out="sum" aria-live="polite"></p>
				<label class="zvj-field"><span>Where the button goes</span><input type="text" inputmode="url" name="<?php echo $n( 'link' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['link'] ); ?>" data-f="link" placeholder="Paste the link of this pack from Mindbody"><small class="zvpk-help">With a link, guests buy the pack online. Left empty, the button opens WhatsApp with the name of the pack already written.</small></label>
				<label class="zvj-field"><span>Where the button goes, on the Spanish page</span><input type="text" inputmode="url" name="<?php echo $n( 'link_es' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['link_es'] ); ?>" data-f="link_es" placeholder="Paste the link of the Spanish pack from Mindbody"><small class="zvpk-help">Mindbody has a separate pack in Spanish. Left empty, the Spanish page uses the link above.</small></label>
				<p class="zvpk-help" data-out="mindbody">Changed the price, sessions or validity? Change them in Mindbody too, in the English and the Spanish pack: that is what guests pay there.</p>
				<p class="zvpk-end"><button type="button" class="button button-primary" data-zvpk="edit">Done</button> <button type="button" class="button zvj-del" data-zvpk="del">Delete this pack</button></p>
			</div>
			<div class="zvpk-side">
				<p>On the website</p>
				<div class="zvpk-card">
					<div class="zvpk-card-img"><img data-out="photo" src="<?php echo esc_url( $photo ); ?>" alt=""><span data-out="label"></span></div>
					<div class="zvpk-card-body"><p data-out="what"></p><strong data-out="name"></strong><p class="zvpk-card-price"><b data-out="price"></b><span data-out="save"></span></p><p data-out="valid"></p><span class="zvpk-card-btn">Buy this pack</span></div>
				</div>
				<input type="hidden" name="<?php echo $n( 'image' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['image'] ); ?>" data-f="image">
				<button type="button" class="button" data-zvpk="photo">Change photo</button>
			</div>
		</div>
		<div class="zvj-gone"><span></span> <button type="button" class="button" data-zvpk="undo">Undo</button></div>
	</div>
	<?php
}

/** The massage specials on the Packs screen: one switch for the section, and its rows. */
function zv_packs_classic_box( $c ) {
	?>
	<div class="zvpk-old<?php echo empty( $c['on'] ) ? ' is-off' : ''; ?>" id="zvpkOld">
		<div class="zvpk-old-top">
			<div><h2>Massage specials</h2><p>The cards under the packs, just above the Loyalty card.</p></div>
			<label class="zvpk-on"><span class="zv-switch"><input type="checkbox" name="classic[on]" value="1" data-old="all" aria-label="Show the massage specials on the website"<?php checked( ! empty( $c['on'] ) ); ?>><span></span></span> <span data-old-out="all"></span></label>
		</div>
		<div class="zvpk-old-body">
			<?php foreach ( $c['packs'] as $i => $p ) : $n = fn( $k ) => esc_attr( 'classic[packs][' . $i . '][' . $k . ']' ); ?>
			<div class="zvpk-old-pack">
				<div class="zvpk-old-row">
					<div class="zvpk-name"><b data-old-out="name"><?php echo esc_html( $p['name'] ); ?></b><span data-old-out="title"><?php echo esc_html( $p['title'] ); ?></span></div>
					<label class="zvpk-price"><span aria-hidden="true">€</span><input type="text" inputmode="decimal" name="<?php echo $n( 'price' ); // phpcs:ignore ?>" value="<?php echo esc_attr( zv_packs_num( $p['price'] ) ); ?>" data-old="price" aria-label="Price of <?php echo esc_attr( $p['name'] ); ?> in euros"></label>
					<label class="zvpk-price zvpk-was"><span>instead of €</span><input type="text" inputmode="decimal" name="<?php echo $n( 'was' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['was'] ? zv_packs_num( $p['was'] ) : '' ); ?>" data-old="was" aria-label="Price of <?php echo esc_attr( $p['name'] ); ?> without the pack, in euros"></label>
					<span class="zvpk-note" data-old-out="note"></span>
					<label class="zvpk-on"><span class="zv-switch"><input type="checkbox" name="<?php echo $n( 'on' ); // phpcs:ignore ?>" value="1" data-old="on" aria-label="Show <?php echo esc_attr( $p['name'] ); ?> on the website"<?php checked( ! empty( $p['on'] ) ); ?>><span></span></span> <span data-old-out="on"></span></label>
					<button type="button" class="button" data-old-edit aria-expanded="false">Edit</button>
				</div>
				<div class="zvpk-old-edit" hidden>
					<div class="zvpk-2">
						<label class="zvj-field"><span>Name</span><input type="text" name="<?php echo $n( 'name' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['name'] ); ?>" data-old="name" maxlength="40"></label>
						<label class="zvj-field"><span>Small line above the name, for example: 110 min</span><input type="text" name="<?php echo $n( 'title' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['title'] ); ?>" data-old="title" maxlength="60"></label>
					</div>
					<label class="zvj-field"><span>Text above the list (optional)</span><textarea rows="2" name="<?php echo $n( 'text' ); // phpcs:ignore ?>"><?php echo esc_textarea( $p['text'] ); ?></textarea></label>
					<label class="zvj-field"><span>What is included, one per line</span><textarea rows="6" name="<?php echo $n( 'items' ); // phpcs:ignore ?>"><?php echo esc_textarea( $p['items'] ); ?></textarea><small class="zvj-help">For a name with a description, put a | between them: <b>Swedish Massage · 60 min | A soothing massage with long strokes.</b></small></label>
					<label class="zvj-field"><span>Text under the list (optional)</span><textarea rows="2" name="<?php echo $n( 'after' ); // phpcs:ignore ?>"><?php echo esc_textarea( $p['after'] ); ?></textarea></label>
					<div class="zvpk-2">
						<label class="zvj-field"><span>Button</span><input type="text" name="<?php echo $n( 'btn' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['btn'] ); ?>" maxlength="40"></label>
						<label class="zvj-field"><span>Small line under the button (optional)</span><input type="text" name="<?php echo $n( 'note' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['note'] ); ?>" maxlength="80"></label>
					</div>
					<label class="zvj-field"><span>Where the button goes</span><input type="text" inputmode="url" name="<?php echo $n( 'link' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $p['link'] ); ?>" placeholder="Paste a link to buy this pack online"><small class="zvpk-help">Left empty, the button opens WhatsApp with the name of the pack already written.</small></label>
					<label class="zvpk-tick"><input type="checkbox" name="<?php echo $n( 'main' ); // phpcs:ignore ?>" value="1"<?php checked( ! empty( $p['main'] ) ); ?>> Make this one stand out (dark card)</label>
				</div>
			</div>
			<?php endforeach; ?>
			<div class="zvpk-2 zvpk-old-head">
				<label class="zvj-field"><span>Small heading</span><input type="text" name="classic[eyebrow]" value="<?php echo esc_attr( $c['eyebrow'] ); ?>" maxlength="40"></label>
				<label class="zvj-field"><span>Title</span><input type="text" name="classic[title]" value="<?php echo esc_attr( $c['title'] ); ?>" maxlength="60"></label>
				<label class="zvj-field"><span>Text under the title</span><textarea rows="2" name="classic[text]"><?php echo esc_textarea( $c['text'] ); ?></textarea></label>
			</div>
		</div>
	</div>
	<?php
}
