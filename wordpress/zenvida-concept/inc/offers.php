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
		// A line under the amounts while an offer runs. {pay} = the chosen amount less the discount.
		'offerText'   => '',
		'offerTextEs' => '',
		'offerPct'    => '',
		'offerEnd'    => '', // "2027-01-02T23:59", Madrid time; empty = until the text is removed
		'offerColor'  => '', // text colour and background of the line; empty = the theme's own
		'offerBg'     => '',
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

/**
 * The offer line under the amounts of the gift card builder ("A 30% discount coupon … You will pay €35.").
 * The studio writes it on the Gift Cards page; {pay} follows the amount the visitor picks (assets/js/forms.js).
 * After the end date it is gone: here when the page is built, and in the visitor's browser on a cached page.
 */
function zv_gift_offer( $a, $amount ) {
	$en   = trim( (string) ( $a['offerText'] ?? '' ) );
	$es   = trim( (string) ( $a['offerTextEs'] ?? '' ) );
	$text = ( 'es' === zv_lang() && '' !== $es ) ? $es : $en;
	if ( '' === $text ) {
		return '';
	}
	$pct    = max( 0, min( 95, (int) preg_replace( '/\D/', '', (string) ( $a['offerPct'] ?? '' ) ) ) );
	$end    = zv_popup_time( (string) ( $a['offerEnd'] ?? '' ) );
	$editor = defined( 'REST_REQUEST' ) && REST_REQUEST; // the preview inside the page editor
	if ( $end && $end < time() ) {
		return $editor ? '<p class="gift-offer ended">This offer note ended on ' . esc_html( wp_date( 'j F Y, H:i', $end ) ) . '. Visitors no longer see it.</p>' : '';
	}
	$pay   = zv_tk_money( (int) round( $amount * ( 100 - $pct ) ), null, true );
	$fg    = zv_promo_colour( $a['offerColor'] ?? '' ); // '' for anything that is not a colour code
	$bg    = zv_promo_colour( $a['offerBg'] ?? '' );
	$style = ( $fg ? '--go-fg:' . $fg . ';' : '' ) . ( $bg ? '--go-bg:' . $bg . ';' : '' );
	return '<p class="gift-offer"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . ' data-gift-offer data-no-translation data-pct="' . $pct . '" data-end="' . ( $end * 1000 ) . '" data-text="' . esc_attr( $text ) . '">'
		. esc_html( str_replace( '{pay}', $pay, $text ) ) . '</p>';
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
	$offer = zv_gift_offer( $a, $first );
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
		. '<div class="gift-amount"><div class="chips">' . $chips . '<label class="gift-other">Other €<input type="number" min="10" max="1000" step="5" inputmode="numeric" aria-label="Other amount in euros"></label></div>' . $offer . '</div>'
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
		'text'  => 'Save on every visit with session packs, a loyalty card and our massage specials.',
		'links' => "Seasonal specials | #seasonal\nPacks | #packs\nMassage specials | #specials\nLoyalty card | #loyalty\nQuestions | #faq",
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

/* ------------------------------------------------- review of Membership and Offers (1.36.11)
 * Run once by the review update in functions.php. Membership page: the table heading, and
 * "Refer a Friend" under Membership in the header menu. Offers page: no membership on it any more
 * (section, shortcut, question), new heading texts, and massage specials in place of the three
 * classic packs. Only our own starter texts and sections change; what the team wrote stays. */
function zv_review_offers_apply() {
	global $wpdb;
	$save = function ( $post, $content ) use ( $wpdb ) {
		if ( is_string( $content ) && '' !== $content && $content !== $post->post_content ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $post->ID ) ); // no revision, the page's date stays
			clean_post_cache( (int) $post->ID );
		}
	};
	$mship     = get_page_by_path( ZV_MEMBERSHIPS_SLUG );
	$mship_url = $mship ? get_permalink( $mship ) : home_url( '/' . ZV_MEMBERSHIPS_SLUG . '/' );
	if ( $mship ) {
		$save( $mship, str_replace( '"title":"Which club is for you?"', '"title":"Which membership is for you?"', $mship->post_content ) );
	}

	// Header menu: "Refer a Friend" opens under Membership.
	$refer = get_page_by_path( 'refer-a-friend' );
	$menu  = get_nav_menu_locations()['primary'] ?? 0;
	if ( $menu && $mship && $refer && 'publish' === $refer->post_status ) {
		$parent = 0;
		$there  = false;
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $it ) {
			$there = $there || ( 'page' === $it->object && (int) $it->object_id === (int) $refer->ID );
			if ( ! $parent && ! (int) $it->menu_item_parent && 'page' === $it->object && (int) $it->object_id === (int) $mship->ID ) {
				$parent = (int) $it->ID;
			}
		}
		if ( $parent && ! $there ) {
			wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Refer a Friend', 'menu-item-object' => 'page', 'menu-item-object-id' => $refer->ID, 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
			update_option( 'zv_tx_menus_v', (string) time(), false );
		}
	}

	// Header menu: Packs, Massage Specials and Loyalty Card open under Offers & Packs and go to that part of the page.
	$offers_page = get_page_by_path( 'offers' );
	if ( $menu && $offers_page ) {
		$parent = 0;
		$kids   = 0;
		$url    = get_permalink( $offers_page );
		$items  = (array) wp_get_nav_menu_items( $menu );
		foreach ( $items as $it ) {
			if ( ! $parent && ! (int) $it->menu_item_parent && ( ( 'page' === $it->object && (int) $it->object_id === (int) $offers_page->ID ) || untrailingslashit( (string) $it->url ) === untrailingslashit( $url ) ) ) {
				$parent = (int) $it->ID;
			}
		}
		foreach ( $items as $it ) {
			$kids += $parent && (int) $it->menu_item_parent === $parent ? 1 : 0;
		}
		if ( $parent && ! $kids ) {
			foreach ( array( 'Packs' => '#packs', 'Massage Specials' => '#specials', 'Loyalty Card' => '#loyalty' ) as $title => $hash ) {
				wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $title, 'menu-item-url' => $url . $hash, 'menu-item-type' => 'custom', 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
			}
			update_option( 'zv_tx_menus_v', (string) time(), false );
		}
	}
	zv_seed_giveaway_pages(); // "Win a Year of Massages" and its terms, where they do not exist yet

	// Links that pointed at the membership section of the Offers page go to the Membership page.
	foreach ( $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status IN ('publish','draft','private') AND post_content LIKE '%/offers/#membership%'" ) as $row ) {
		$save( $row, preg_replace( '~"url":"[^"]*/offers/#membership"~', '"url":' . wp_json_encode( $mship_url, JSON_UNESCAPED_SLASHES ), $row->post_content ) );
	}
	foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_url' AND meta_value LIKE '%/offers/#membership'" ) as $row ) {
		update_post_meta( (int) $row->post_id, '_menu_item_url', esc_url_raw( $mship_url ) );
	}

	$offers = get_page_by_path( 'offers' );
	if ( $offers ) {
		$names = fn( $b ) => array_values( array_filter( array_column( $b['innerBlocks'], 'blockName' ) ) );
		$faq   = function ( $blocks ) use ( &$faq ) { // the membership question goes; "How do I pay?" speaks of packs only
			foreach ( $blocks as &$b ) {
				if ( 'zv/faq' === ( $b['blockName'] ?? '' ) ) {
					foreach ( $b['innerBlocks'] as $i => $q ) {
						$text = $q['attrs']['question'] ?? '';
						if ( 'Can I cancel my membership?' === $text ) {
							$n = -1;
							foreach ( $b['innerContent'] as $k => $c ) {
								if ( null === $c && ++$n === $i ) {
									$b['innerContent'][ $k ] = '';
								}
							}
							$b['innerBlocks'][ $i ] = null;
						} elseif ( 'How do I pay?' === $text && 'Packs: online when you buy them, or at the studio by card or cash. Memberships: at the studio, or we send you a secure payment link.' === ( $q['attrs']['answer'] ?? '' ) ) {
							$b['innerBlocks'][ $i ]['attrs']['answer'] = 'Packs: online when you buy them, or at the studio by card or cash.';
						}
					}
					$b['innerBlocks']  = array_values( array_filter( $b['innerBlocks'] ) );
					$b['innerContent'] = array_values( array_filter( $b['innerContent'], fn( $c ) => '' !== $c ) );
				} elseif ( ! empty( $b['innerBlocks'] ) ) {
					$b['innerBlocks'] = $faq( $b['innerBlocks'] );
				}
			}
			return $blocks;
		};
		$out = array();
		foreach ( parse_blocks( $offers->post_content ) as $b ) {
			$name = $b['blockName'] ?? '';
			if ( 'zv/page-head' === $name ) {
				if ( 'A monthly ritual, session packs, and a loyalty card for every visit.' === ( $b['attrs']['text'] ?? '' ) ) {
					$b['attrs']['text'] = 'Save on every visit with session packs, a loyalty card and our massage specials.';
				}
				$links = array();
				foreach ( array_filter( array_map( 'trim', explode( "\n", (string) ( $b['attrs']['links'] ?? '' ) ) ) ) as $line ) {
					$to = trim( explode( '|', $line, 2 )[1] ?? '' );
					if ( '#membership' === $to ) {
						continue;
					}
					$links[] = $line;
					if ( '#packs' === $to && false === strpos( (string) $b['attrs']['links'], '#specials' ) ) {
						$links[] = 'Massage specials | #specials';
					}
				}
				if ( false === strpos( implode( "\n", $links ), '#seasonal' ) ) {
					array_unshift( $links, 'Seasonal specials | #seasonal' );
				}
				$b['attrs']['links'] = implode( "\n", $links );
				$out[]               = $b;
				if ( false === strpos( $offers->post_content, '<!-- wp:zv/seasonal' ) ) {
					$out[] = zv_b( 'zv/seasonal' ); // the seasonal specials come right under the page title
				}
				continue;
			} elseif ( 'zv/section' === $name && 'membership' === ( $b['attrs']['anchor'] ?? '' ) && array( 'zv/packs' ) === $names( $b ) ) {
				continue; // memberships have their own page
			} elseif ( 'zv/section' === $name && 'packs' === ( $b['attrs']['anchor'] ?? '' ) && 'More sessions, one price' === ( $b['attrs']['title'] ?? '' ) ) {
				$b['attrs']['title'] = 'Come back for less';
			}
			$out[] = $b;
		}
		$save( $offers, serialize_blocks( $faq( $out ) ) );

		$old = array( 'Massage packs in Madrid: 3, 5 or 10 sessions of massage or reflexology in one payment, and a monthly ritual from €55. Three minutes from Sol.', 'Massage packs in Madrid: 3, 5 or 10 sessions of massage or reflexology in one payment, and a monthly ritual from €58. Three minutes from Sol.' );
		if ( in_array( (string) get_post_meta( $offers->ID, 'rank_math_description', true ), $old, true ) ) {
			update_post_meta( $offers->ID, 'rank_math_description', 'Massage packs in Madrid: 3, 5 or 10 sessions of massage or reflexology in one payment, plus massage specials and a loyalty card. Three minutes from Sol.' );
		}
	}

	// Under the packs: the three massage specials, where the three classic packs are still the ones we put there.
	$data = get_option( 'zv_packs' );
	if ( is_array( $data ) && zv_packs_classic_is_old( $data['classic'] ?? null ) ) {
		$data['classic'] = array_merge( zv_packs_classic_defaults(), array( 'on' => ! empty( $data['classic']['on'] ) ) );
		update_option( 'zv_packs', $data );
	}
}

/** The English texts this review added, as the pages print them: their Spanish is in inc/data/es.json. */
function zv_review_offers_texts() {
	$out = array(
		'Which membership is for you?', 'Save on every visit with session packs, a loyalty card and our massage specials.', 'Massage specials',
		'Packs: online when you buy them, or at the studio by card or cash.',
		'Massage packs in Madrid: 3, 5 or 10 sessions of massage or reflexology in one payment, plus massage specials and a loyalty card. Three minutes from Sol.',
	);
	$c   = zv_packs_classic_defaults();
	$out = array_merge( $out, array( $c['title'] ) );
	foreach ( $c['packs'] as $p ) {
		$out = array_merge( $out, array( $p['name'], $p['text'], $p['after'], $p['btn'] ), array_map( 'trim', explode( '|', str_replace( "\n", '|', $p['items'] ) ) ) );
	}
	return array_values( array_unique( array_filter( $out ) ) );
}

/**
 * One-time (1.36.14): the membership left the Offers page, so its search title no longer
 * says "Monthly Plans". A title the team already changed is left alone.
 */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || '1' === get_option( 'zv_offers_title_v' ) ) {
		return;
	}
	update_option( 'zv_offers_title_v', '1' );
	$new    = 'Massage Packs in Madrid | ZenVida';
	$offers = get_page_by_path( 'offers' );
	if ( $offers && 'Massage Packs & Monthly Plans in Madrid | ZenVida' === (string) get_post_meta( $offers->ID, 'rank_math_title', true ) ) {
		update_post_meta( $offers->ID, 'rank_math_title', $new );
	}
	$file = get_template_directory() . '/inc/data/es.json';
	$json = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
	if ( function_exists( 'zv_es_ready' ) && zv_es_ready() && isset( $json[ $new ] ) && '' === (string) ( zv_tr_dictionary()[ $new ] ?? '' ) ) {
		$write = array();
		foreach ( zv_tx_insert( array( $new ) ) as $id ) {
			$write[ $id ] = (string) $json[ $new ];
		}
		zv_tx_write( $write );
	}
}, 41 );
