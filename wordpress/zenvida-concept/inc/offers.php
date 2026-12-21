<?php
/**
 * Offers & Packs and Gift Cards: pricing cards and the gift card builder.
 * Both pages are ordinary pages made of blocks, so every price, line and button is editable.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	$in_section = array( 'parent' => array( 'zv/section' ) );
	// layout: cards (side by side), rows (one compact row each) or plans (one photo card, with a switch between the plans).
	zv_register( 'packs', 'Pricing cards', 'money-alt', array(
		'layout'  => 'cards',
		'eyebrow' => '', // plans only: the heading sits inside the card
		'title'   => '',
		'text'    => '',
	), 'zv_render_packs', $in_section );
	zv_register( 'pack', 'Pricing card', 'tickets-alt', array(
		'tab'       => '', // plans: the switch label, e.g. "Just me" (empty = the name)
		'image'     => '', // plans: the photo shown with this plan
		'alt'       => '',
		'kicker'    => '',
		'title'     => '',
		'price'     => '',
		'was'       => '',
		'save'      => '',
		'items'     => '',
		'btnLabel'  => 'Get this pack',
		'btnUrl'    => '',
		'note'      => '',
		'featured'  => false,
	), 'zv_render_pack', array( 'parent' => array( 'zv/packs' ) ) );
	zv_register( 'gift-builder', 'Gift card builder', 'buttons', array(
		'eyebrow'   => '',
		'title'     => '',
		'text'      => '',
		'amounts'   => '50, 100, 150, 200, 250, 300',
		'btnLabel'  => 'Request my gift card',
		'note'      => 'We email you a secure payment link within the hour (10:00–21:00).',
		'points'    => "Good for 6 months | From the day it is sent. The date is printed on the card.\nAny ritual they like | They can change to a different ritual of the same value, or pay the difference.\nPrefer a printed card? | Pick one up at reception, in a ZenVida envelope. Calle de la Cruz, 16.",
	), 'zv_render_gift_builder', $in_section );
}, 20 );

function zv_render_packs( $a, $content, $block = null ) {
	if ( 'rows' === $a['layout'] ) {
		return '<div class="packs rows">' . $content . '</div>';
	}
	if ( 'plans' !== $a['layout'] ) {
		return '<div class="packs">' . $content . '</div>';
	}
	// One card: a photo beside a dark panel; a switch shows one plan at a time (all of them without JavaScript).
	$uid    = 'pl' . wp_rand( 100, 999 );
	$photos = array( zv_img( 'b84849_c712222e195e4824ace186914dd055df~mv2.jpg', 1000, 1000 ), zv_img( 'b84849_517a2c8c7d6a457bb147c3b85ec8b9e1~mv2.png', 1000, 1000 ) );
	$alts   = array( 'Foot reflexology by candlelight', 'A private massage room for two with its own sitting area' );
	$tabs   = '';
	$imgs   = '';
	foreach ( $block ? $block->parsed_block['innerBlocks'] : array() as $i => $b ) {
		$p     = $b['attrs'] ?? array();
		$label = trim( wp_strip_all_tags( ( $p['tab'] ?? '' ) ?: ( $p['kicker'] ?? '' ) ?: ( $p['title'] ?? '' ) ) );
		$tabs .= '<button type="button" role="tab" id="' . $uid . '-t' . $i . '" aria-controls="' . $uid . '-p' . $i . '" aria-selected="' . ( $i ? 'false' : 'true' ) . '"' . ( $i ? ' tabindex="-1"' : '' ) . '>' . zv_e( $label ) . '</button>';
		$img   = ( $p['image'] ?? '' ) ?: ( $photos[ $i ] ?? $photos[0] );
		$imgs .= zv_image( $img, array( 'sizes' => ZV_SIZES_HALF, 'alt' => ( $p['alt'] ?? '' ) ?: ( $p['image'] ?? '' ? '' : ( $alts[ $i ] ?? $alts[0] ) ), 'extra' => ' data-plan="' . $i . '"' . ( $i ? ' hidden' : '' ) ) );
	}
	$i     = 0; // tie each rendered plan to its switch
	$panes = preg_replace_callback( '/<div class="pack( featured)?">/', function () use ( &$i, $uid ) {
		$n = $i++;
		return '<div class="pack" role="tabpanel" id="' . $uid . '-p' . $n . '" aria-labelledby="' . $uid . '-t' . $n . '">';
	}, $content );
	return '<div class="plans" data-plans>'
		. '<div class="plans-photo">' . $imgs . '</div>'
		. '<div class="plans-body">'
		. ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' )
		. ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' )
		. ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' )
		. ( $i > 1 ? '<div class="plans-tabs" role="tablist" aria-label="' . esc_attr( zv__( 'Choose a plan' ) ) . '" hidden>' . $tabs . '</div>' : '' )
		. '<div class="plans-list">' . $panes . '</div>'
		. '</div></div>';
}

function zv_render_pack( $a ) {
	$items = array_filter( array_map( 'trim', explode( "\n", (string) $a['items'] ) ) );
	$name  = trim( wp_strip_all_tags( $a['kicker'] . ' ' . $a['title'] ) );
	$url   = $a['btnUrl'] ?: 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ) . '?text=' . rawurlencode( "Hi! I'd like the " . $name . '.' );
	$ext   = 0 !== strpos( $url, home_url() ) ? ' target="_blank" rel="noopener"' : '';
	return '<div class="pack' . ( $a['featured'] ? ' featured' : '' ) . '">'
		. ( $a['save'] ? '<span class="pack-save">' . zv_e( $a['save'] ) . '</span>' : '' )
		. ( $a['kicker'] ? '<span class="k">' . zv_e( $a['kicker'] ) . '</span>' : '' )
		. ( $a['title'] ? '<h3>' . zv_e( $a['title'] ) . '</h3>' : '' )
		. '<div class="pack-price">' . zv_pack_price( $a['price'] ) . ( $a['was'] ? '<s>' . zv_e( $a['was'] ) . '</s>' : '' ) . '</div>'
		. ( $items ? '<ul>' . implode( '', array_map( fn( $i ) => '<li>' . zv_icon( 'check' ) . '<span>' . zv_e( $i ) . '</span></li>', $items ) ) . '</ul>' : '' )
		. zv_btn( $a['btnLabel'], $url, $a['featured'] ? 'sand' : 'dark', $ext )
		. ( $a['note'] ? '<small>' . zv_e( $a['note'] ) . '</small>' : '' )
		. '</div>';
}

/** "€55 / month": the amount large, the rest small. */
function zv_pack_price( $price ) {
	$price = trim( (string) $price );
	if ( preg_match( '/^(\S+)\s+(.+)$/u', $price, $m ) ) {
		return '<b>' . zv_e( $m[1] ) . '</b><span class="per">' . zv_e( $m[2] ) . '</span>';
	}
	return '<b>' . zv_e( $price ) . '</b>';
}

function zv_render_gift_builder( $a ) {
	zv_forms_script();
	$online  = (bool) zv_giftup_id(); // paid on the page through Gift Up, see inc/giftup.php
	if ( $online ) {
		// Our own default texts are about a request; what the studio wrote in the block stays.
		$ours = array(
			'btnLabel' => array( 'Request my gift card' => 'Continue to payment' ),
			'note'     => array( 'We email you a secure payment link within the hour (10:00–21:00).' => 'Secure online payment. The card is emailed straight away, or on the day you choose.' ),
			'points'   => array( 'They can change to a different ritual of the same value, or pay the difference.' => 'The card works for every ritual. If it costs more, they pay the difference.' ),
		);
		foreach ( $ours as $k => $swap ) {
			$a[ $k ] = strtr( (string) $a[ $k ], $swap );
		}
	}
	$amounts = array_values( array_filter( array_map( 'absint', explode( ',', (string) $a['amounts'] ) ) ) );
	$first   = in_array( 50, $amounts, true ) ? 50 : ( $amounts[0] ?? 50 );
	$uid     = 'zg' . wp_rand( 100, 999 );
	$options = '';
	foreach ( $online ? array() : zv_areas() as $slug => $ar ) {
		$group = array_filter( zv_all_rituals(), fn( $r ) => $r['area'] === $slug );
		if ( ! $group ) {
			continue;
		}
		$options .= '<optgroup label="' . esc_attr( zv_tr( $ar['name'] ) ) . '">';
		foreach ( $group as $r ) {
			foreach ( $r['opts'] as $o ) {
				if ( null === $o[1] ) {
					continue;
				}
				$two      = in_array( 'two', $r['flags'], true );
				$label    = $r['name'] . ' · ' . $o[0] . ' min' . ( $two ? ' · for two' : '' );
				$shown    = zv_tr( $r['name'] ) . ' · ' . $o[0] . "\u{00A0}min" . ( $two ? ' · ' . zv__( 'for two' ) : '' ); // the request itself stays in English
				$options .= '<option value="' . esc_attr( $label ) . '" data-label="' . esc_attr( $shown ) . '" data-price="' . (int) $o[1] . '">' . esc_html( $shown . ' · €' . $o[1] ) . '</option>';
			}
		}
		$options .= '</optgroup>';
	}
	$chips = implode( '', array_map( fn( $v ) => '<button type="button" class="chip" data-amount="' . (int) $v . '" aria-pressed="' . ( $v === $first ? 'true' : 'false' ) . '">€' . (int) $v . '</button>', $amounts ) );

	$head = ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' )
		. ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' )
		. ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' );
	$points = '';
	foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $a['points'] ) ) ) as $line ) {
		$p       = array_map( 'trim', explode( '|', $line, 2 ) );
		$points .= '<li><b>' . zv_e( $p[0] ) . '</b>' . ( isset( $p[1] ) ? '<span>' . zv_e( $p[1] ) . '</span>' : '' ) . '</li>';
	}
	$dir = get_template_directory_uri() . '/assets/';
	// The studio's own card and envelope; what the visitor types is written on the card in the photo.
	$card = '<div class="gift-preview"><div class="gift-photo"><div class="gift-scene">'
		. '<img src="' . esc_url( $dir . 'img/gift-card.jpg' ) . '" width="1024" height="682" alt="' . esc_attr( zv__( 'ZenVida gift card with its cream envelope' ) ) . '" fetchpriority="high">'
		. '<div class="gcard" aria-hidden="true">'
		. '<div class="gc-top"><img src="' . esc_url( $dir . 'brand/logo-primary-dark.svg' ) . '" width="150" height="37" alt=""><span>Gift card</span></div>'
		. '<div><p class="gc-what" data-gp="what">€' . (int) $first . '</p><p class="gc-msg" data-gp="msg">Your message appears here.</p></div>'
		. '<div class="gc-foot"><span>For <b data-gp="to">…</b></span><span>From <b data-gp="from">…</b></span></div>'
		. '</div></div></div><p class="gift-preview-note">Your card, as you write it</p></div>';

	return '<div class="gift' . ( $head ? ' headed' : '' ) . '">'
		. ( $head ? '<div class="gift-head">' . $head . '</div>' : '' )
		. $card
		. '<form class="zform gift-form" data-zv-form="gift" novalidate>'
		. '<fieldset><legend><span>1</span>What would you like to give?</legend>'
		. ( $online ? '' : '<div class="seg gift-type" role="radiogroup"><button type="button" role="radio" aria-checked="true" data-type="amount">An amount</button><button type="button" role="radio" aria-checked="false" data-type="ritual">A ritual</button></div>' )
		. '<div class="gift-amount"><div class="chips">' . $chips . '<label class="gift-other">Other €<input type="number" min="10" max="1000" step="5" inputmode="numeric" aria-label="Other amount in euros"></label></div></div>'
		. ( $online ? '' : '<label class="gift-ritual" hidden>Ritual<select>' . $options . '</select></label>' )
		. '</fieldset>'
		. '<fieldset><legend><span>2</span>Make it personal</legend>'
		. '<div class="zf-row"><label>For<input type="text" data-k="To" maxlength="60" placeholder="Their name"></label><label>From<input type="text" data-k="From" maxlength="60" placeholder="Your name"></label></div>'
		. '<label>Message on the card <small>(optional)</small><textarea data-k="Card message" rows="3" maxlength="200" placeholder="Happy birthday! Time for you."></textarea></label>'
		// Gift Up asks for the delivery and the buyer's details itself.
		. ( $online ? '' : '<div class="seg gift-send" role="radiogroup"><button type="button" role="radio" aria-checked="true" data-send="me">Email it to me</button><button type="button" role="radio" aria-checked="false" data-send="them">Email it to them</button></div>'
		. '<div class="zf-row gift-them" hidden><label>Their email<input type="email" data-k="Recipient email" maxlength="120"></label><label>Send on<input type="date" data-k="Send on"></label></div>' )
		. '</fieldset>'
		. ( $online ? '' : '<fieldset><legend><span>3</span>Your details</legend>'
		. '<div class="zf-row"><label>Your name<input type="text" name="name" required autocomplete="name" maxlength="100"></label><label>Your email<input type="email" name="email" required autocomplete="email" maxlength="120"></label></div>'
		. '<label>Phone or WhatsApp <small>(optional)</small><input type="tel" name="phone" autocomplete="tel" maxlength="40"></label>'
		. zv_form_common( $uid . '-c' )
		. '</fieldset>' )
		. '<div class="gift-end"><p class="gift-total"><span>Gift card value</span><b data-gift-total>€' . (int) $first . '</b></p>'
		. '<button class="btn btn-dark" type="submit">' . zv_e( $a['btnLabel'] ) . '</button></div>'
		. '<p class="zf-status" role="status" aria-live="polite"></p>'
		. '<p class="gift-note">' . ( $a['note'] ? '<span>' . zv_e( $a['note'] ) . '</span> ' : '' ) . '<a class="gift-wa" href="#" data-gift-wa target="_blank" rel="noopener">Or ask on WhatsApp</a></p>'
		. '</form>'
		. ( $points ? '<ul class="gift-points">' . $points . '</ul>' : '' )
		. '</div>';
}

/* Gift cards are valid for 6 months (was 12): replace our old wording once on existing sites.
 * Only these gift card phrases change; packs and Siesta Club plans keep their own periods. */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || get_option( 'zv_gift_6_months' ) ) {
		return;
	}
	update_option( 'zv_gift_6_months', '1' );
	$old = array(
		'Valid for 12 months at our studio in Madrid Centro.',
		'or by walking in. Valid for 12 months.',
		'12 months from the day it is sent.',
		'sent by email in minutes and are valid for 12 months.',
		'sent by email in minutes. Valid for 12 months.',
		'The card is valid for 12 months.',
		'or a facial, valid for 12 months, close to Sol.',
		'straight to them. It is valid for 12 months.',
		'book any time in the next 12 months.',
	);
	$new = str_replace( '12 months', '6 months', $old );
	$fix = fn( $v ) => is_string( $v ) ? str_replace( $old, $new, $v ) : $v;
	global $wpdb;
	$ids = get_posts( array( 'post_type' => array( 'page', 'post', 'ritual', 'zv_event', 'zv_popup', 'wp_block' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		$p   = get_post( $id );
		$row = array();
		foreach ( array( 'post_content', 'post_excerpt' ) as $col ) {
			if ( $fix( $p->$col ) !== $p->$col ) {
				$row[ $col ] = $fix( $p->$col );
			}
		}
		if ( $row ) { // straight to the table: "last edited" stays as it was
			$wpdb->update( $wpdb->posts, $row, array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
		foreach ( array( 'zv_popup', 'zv_lead', 'zv_highlights', 'zv_desc', 'rank_math_description' ) as $k ) {
			$v = get_post_meta( $id, $k, true );
			$n = is_array( $v ) ? array_map( $fix, $v ) : $fix( $v );
			if ( $n !== $v ) {
				update_post_meta( $id, $k, wp_slash( $n ) );
			}
		}
	}
}, 36 );

/* ------------------------------------------------- compact Offers page (1.32.0)
 * Once per site: the page title with shortcuts on top, membership as one photo card with a switch,
 * packs as rows, the loyalty card as one band, and the questions beside a gift card.
 * Only the layout changes; every text and price stays as the studio wrote it. */

/** The page title, the line under it and the shortcuts (also used by the seed). */
function zv_offers_head_block() {
	return zv_b( 'zv/page-head', array(
		'text'  => 'A monthly ritual, packs that save, and a loyalty card for every visit.',
		'links' => "Membership | #membership\nPacks | #packs\nLoyalty card | #loyalty\nQuestions | #faq",
	) );
}

/** The gift card beside the questions (also used by the seed). */
function zv_offers_gift_callout( $attrs = array() ) {
	return zv_b( 'zv/callout', array_merge( array( 'icon' => '', 'text' => '<strong>Looking for a present?</strong> Gift cards for any ritual or amount, emailed in minutes.', 'price' => '', 'linkLabel' => 'Send a gift card', 'linkUrl' => '' ), $attrs, array(
		'image' => zv_img( 'b84849_9e0380cb868c40ad91407065069912cc~mv2.jpg', 1000, 560 ),
		'alt'   => 'A foot bath with rose petals',
	) ) );
}

/** Returns the new blocks, or null when the page is not the one we know (then it is left alone). */
function zv_offers_compact( $blocks ) {
	$blocks = array_values( array_filter( $blocks, fn( $b ) => ! empty( $b['blockName'] ) ) );
	$find   = array();
	foreach ( $blocks as $i => $b ) {
		if ( 'zv/page-head' === $b['blockName'] ) {
			return null; // already compact
		}
		if ( 'zv/section' !== $b['blockName'] ) {
			continue;
		}
		$inner = array_column( $b['innerBlocks'], 'blockName' );
		$anch  = $b['attrs']['anchor'] ?? '';
		if ( in_array( $anch, array( 'membership', 'packs', 'loyalty' ), true ) ) {
			$find[ $anch ] = $i;
		} elseif ( array( 'zv/callout' ) === $inner ) {
			$find['gift'] = $i;
		} elseif ( array( 'zv/faq' ) === $inner ) {
			$find['faq'] = $i;
		}
	}
	if ( ! isset( $find['membership'], $find['packs'] ) ) {
		return null;
	}
	$head_of = fn( $b ) => array_intersect_key( $b['attrs'], array_flip( array( 'eyebrow', 'title', 'text' ) ) );

	// Membership: the heading moves into the card.
	$m     = $blocks[ $find['membership'] ];
	$plans = null;
	foreach ( $m['innerBlocks'] as $b ) {
		if ( 'zv/packs' === $b['blockName'] ) {
			$plans = $b;
		}
	}
	if ( ! $plans ) {
		return null;
	}
	$tabs  = array( 'Monthly' => 'Just me', 'Monthly for two' => 'For two' );
	$packs = array();
	foreach ( $plans['innerBlocks'] as $p ) {
		$k = trim( wp_strip_all_tags( $p['attrs']['kicker'] ?? '' ) );
		if ( isset( $tabs[ $k ] ) && empty( $p['attrs']['tab'] ) ) {
			$p['attrs']['tab'] = $tabs[ $k ];
		}
		$packs[] = zv_b( 'zv/pack', $p['attrs'] );
	}
	$out   = array( zv_offers_head_block() );
	$out[] = zv_sec( array( 'anchor' => 'membership' ), array( zv_b( 'zv/packs', array_merge( $plans['attrs'], array( 'layout' => 'plans' ), $head_of( $m ) ), $packs ) ) );

	// Packs: one row each.
	$p = $blocks[ $find['packs'] ];
	foreach ( $p['innerBlocks'] as &$b ) {
		if ( 'zv/packs' === $b['blockName'] ) {
			$b['attrs']['layout'] = 'rows';
		}
	}
	unset( $b );
	unset( $p['attrs']['background'] );
	$out[] = $p;

	// Loyalty card: one band, its heading inside.
	if ( isset( $find['loyalty'] ) ) {
		$l     = $blocks[ $find['loyalty'] ];
		$inner = array();
		foreach ( $l['innerBlocks'] as $b ) {
			if ( 'zv/steps' === $b['blockName'] ) {
				$b = zv_b( 'zv/steps', array_merge( $b['attrs'], array( 'layout' => 'strip' ), array_intersect_key( $l['attrs'], array_flip( array( 'eyebrow', 'title' ) ) ) ), $b['innerBlocks'] );
			}
			$inner[] = $b;
		}
		$keep  = array_diff_key( $l['attrs'], array_flip( array( 'eyebrow', 'title', 'background' ) ) );
		$out[] = zv_sec( $keep, $inner );
	}

	// Questions with the gift card beside them.
	if ( isset( $find['faq'] ) ) {
		$f     = $blocks[ $find['faq'] ];
		$side  = array();
		if ( isset( $find['gift'] ) ) {
			$c    = $blocks[ $find['gift'] ]['innerBlocks'][0]['attrs'];
			$side = array( zv_offers_gift_callout( array_intersect_key( $c, array_flip( array( 'text', 'linkLabel', 'linkUrl' ) ) ) ) );
		}
		$faq   = $f['innerBlocks'][0];
		$faq   = zv_b( 'zv/faq', array_diff_key( $faq['attrs'], array( 'layout' => 1 ) ), $faq['innerBlocks'] );
		$out[] = zv_sec( array( 'anchor' => ( $f['attrs']['anchor'] ?? '' ) ?: 'faq' ), array( $side ? zv_b( 'zv/split', array(), array_merge( array( $faq ), $side ) ) : $faq ) );
	} elseif ( isset( $find['gift'] ) ) {
		$out[] = $blocks[ $find['gift'] ];
	}

	// Anything else the studio added stays, after these.
	$used = array_flip( $find );
	foreach ( $blocks as $i => $b ) {
		if ( ! isset( $used[ $i ] ) ) {
			$out[] = $b;
		}
	}
	return $out;
}

add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || get_option( 'zv_offers_compact' ) ) {
		return;
	}
	update_option( 'zv_offers_compact', '1' );
	$page = get_page_by_path( 'offers' );
	$new  = $page ? zv_offers_compact( parse_blocks( $page->post_content ) ) : null;
	if ( null === $new ) {
		return;
	}
	$kses = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	kses_remove_filters();
	wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( serialize_blocks( $new ) ) ) );
	if ( $kses ) {
		kses_init_filters();
	}
}, 37 );
