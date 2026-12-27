<?php
/**
 * Memberships: Barefoot Club, Siesta Club Gold and Siesta Club Platinum on one page (/member-ship/).
 *
 * Blocks: title with the club cards, benefits with a filter per club, and the comparison table.
 * The questions and the closing invitation reuse the site's FAQ and "Closing invitation" blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_MEMBERSHIPS_SLUG', 'member-ship' );

add_action( 'init', function () {
	$in_section = array( 'parent' => array( 'zv/section' ) );
	zv_register( 'mship', 'Memberships: title and cards', 'id-alt', array(
		'title'  => 'Memberships',
		'text'   => '',
		'label1' => '', // above the first card
		'label2' => '', // above the other cards
		'note'   => '', // right of label 2
	), 'zv_render_mships' );
	zv_register( 'mship-card', 'Membership card', 'id', array(
		'club'      => 'barefoot', // which benefits "Learn more" shows
		'look'      => 'white',    // white, cream or dark
		'image'     => '', 'alt' => '',
		'name'      => '',
		'title'     => '',
		'price'     => '',
		'note'      => '',
		'items'     => '',
		'btn1Label' => 'Contact us', 'btn1Url' => '',
		'btn2Label' => 'Learn more',
	), 'zv_render_mship_card', array( 'parent' => array( 'zv/mship' ) ) );
	zv_register( 'mship-benefits', 'Membership benefits', 'awards', array( 'eyebrow' => '', 'title' => '' ), 'zv_render_mship_benefits', $in_section );
	zv_register( 'mship-benefit', 'Membership benefit', 'yes', array(
		'icon' => 'drop', 'title' => '', 'text' => '',
		'barefoot' => false, 'gold' => false, 'platinum' => false,
	), 'zv_render_mship_benefit', array( 'parent' => array( 'zv/mship-benefits' ) ) );
	zv_register( 'mship-table', 'Compare memberships', 'editor-table', array(
		'eyebrow'  => '',
		'title'    => '',
		'clubs'    => '', // one per line: Name | short line
		'rows'     => '', // one per line: What | club 1 | club 2 | club 3; // starts a new line in a cell
		'btnLabel' => 'Contact us',
	), 'zv_render_mship_table', $in_section );
}, 20 );

/** The clubs as the filter and the labels on each benefit name them. */
function zv_mship_names() {
	return array( 'barefoot' => 'Barefoot', 'gold' => 'Gold', 'platinum' => 'Platinum' );
}

/** WhatsApp chat with the studio, already asking about one club. */
function zv_mship_whatsapp( $name ) {
	$name = trim( wp_strip_all_tags( (string) $name ) );
	return 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) )
		. '?text=' . rawurlencode( zv__( 'Hi ZenVida! I would like to know more about {club}.', array( 'club' => $name ) ) );
}

/** Line icons for the benefits (24 px grid): key => [name in the editor, path]. */
function zv_mship_icons() {
	return array(
		'drop'     => array( 'Drop', 'M12 3c-3 4-5 6.5-5 9.5a5 5 0 0 0 10 0C17 9.5 15 7 12 3z' ),
		'card'     => array( 'Card', 'M3 6h18v12H3zM3 10h18M7 15h3' ),
		'tag'      => array( 'Price tag', 'M3 12V4h8l10 10-8 8zM7.5 8h.01' ),
		'calendar' => array( 'Calendar', 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4' ),
		'ticket'   => array( 'Ticket', 'M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM14 7v10' ),
		'people'   => array( 'People', 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M21 20a6 6 0 0 0-4-5.6' ),
		'repeat'   => array( 'Carry over', 'M4 12a8 8 0 0 1 14-5.3L20 9M20 4v5h-5M20 12a8 8 0 0 1-14 5.3L4 15M4 20v-5h5' ),
		'gift'     => array( 'Gift', 'M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7c-1-3-5-4-5-1.5S10 7 12 7zM12 7c1-3 5-4 5-1.5S14 7 12 7z' ),
		'star'     => array( 'Star', 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z' ),
	);
}

function zv_mship_icon( $name ) {
	$all = zv_mship_icons();
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( $all[ $name ][1] ?? $all['star'][1] ) . '"/></svg>';
}

/** Lines of a text field, without empty ones. */
function zv_mship_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) );
}

/* --------------------------------------------------------------- renderers */

function zv_render_mships( $a, $content ) {
	$labels = '';
	if ( $a['label1'] || $a['label2'] ) {
		$labels = '<div class="mship-labels"><p>' . zv_e( $a['label1'] ) . '</p><p><span>' . zv_e( $a['label2'] ) . '</span>'
			. ( $a['note'] ? '<span class="n">' . zv_e( $a['note'] ) . '</span>' : '' ) . '</p></div>';
	}
	return '<section class="block mship"><div class="wrap"><div class="mship-head"><h1>' . zv_k( $a['title'] ) . '</h1>'
		. ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' ) . '</div>'
		. $labels . '<div class="mship-list">' . $content . '</div></div></section>';
}

function zv_render_mship_card( $a ) {
	$look  = in_array( $a['look'], array( 'cream', 'dark' ), true ) ? $a['look'] : 'white';
	$items = zv_mship_lines( $a['items'] );
	$club  = isset( zv_mship_names()[ $a['club'] ] ) ? $a['club'] : 'all';
	$url   = $a['btn1Url'] ?: zv_mship_whatsapp( $a['name'] );
	$ext   = 0 !== strpos( $url, home_url() ) && preg_match( '~^https?://~', $url ) ? ' target="_blank" rel="noopener"' : '';
	$about = trim( wp_strip_all_tags( $a['name'] ) );
	return '<article class="mship-card ' . $look . '">'
		. ( $a['image'] ? '<div class="mship-card-img">' . zv_image( $a['image'], array( 'eager' => true, 'sizes' => '(max-width: 900px) 86vw, 380px', 'alt' => $a['alt'] ) ) . '</div>' : '' )
		. '<div class="mship-card-body">'
		. '<p class="k">' . zv_e( $a['name'] ) . '</p>'
		. ( $a['title'] ? '<h2>' . zv_k( $a['title'] ) . '</h2>' : '' )
		. '<p class="mship-price">' . zv_pack_price( $a['price'] ) . '</p>'
		. ( $a['note'] ? '<p class="mship-note">' . zv_e( $a['note'] ) . '</p>' : '' )
		. ( $items ? '<ul>' . implode( '', array_map( fn( $i ) => '<li>' . zv_icon( 'check' ) . '<span>' . zv_k( $i ) . '</span></li>', $items ) ) . '</ul>' : '' )
		. '<div class="mship-btns">' . zv_btn( $a['btn1Label'], $url, 'dark' === $look ? 'light' : 'dark', $ext )
		. zv_btn( $a['btn2Label'], '#benefits', 'ghost', ' data-club="' . esc_attr( $club ) . '" aria-label="' . esc_attr( zv_tr( $a['btn2Label'] ) . ': ' . $about ) . '"' ) . '</div>'
		. '</div></article>';
}

function zv_render_mship_benefits( $a, $content ) {
	$f = get_template_directory() . '/assets/js/memberships.js';
	wp_enqueue_script( 'zv-memberships', get_template_directory_uri() . '/assets/js/memberships.js', array(), ZV_VERSION . '.' . filemtime( $f ), true );
	$n    = substr_count( $content, 'class="mship-benefit"' );
	$all  = zv__( 'All {n} benefits, and which club includes each.', array( 'n' => $n ) );
	$tabs = '';
	foreach ( zv_mship_names() as $key => $label ) {
		$has   = preg_match_all( '/data-clubs="[^"]*\b' . $key . '\b/', $content );
		$full  = 'barefoot' === $key ? 'Barefoot Club' : 'Siesta Club ' . $label;
		$count = zv__( '{n} benefits come with {club}.', array( 'n' => $has, 'club' => $full ) );
		$tabs .= '<button type="button" aria-pressed="false" data-club="' . $key . '" data-count="' . esc_attr( $count ) . '">' . esc_html( $label ) . '</button>';
	}
	$tabs .= '<button type="button" aria-pressed="true" data-club="all" data-count="' . esc_attr( $all ) . '">' . esc_html( zv__( 'All' ) ) . '</button>'; // "All" comes last, and is what the page opens with
	// The filter's texts are translated here, so TranslatePress leaves them alone when they change.
	return '<div class="mship-benefits" data-club-benefits><div class="mship-benefits-head"><div>'
		. ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' ) . ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . '</div>'
		. '<div class="mship-filter" role="group" aria-label="' . esc_attr( zv__( 'Show benefits for' ) ) . '" data-no-translation>' . $tabs . '</div></div>'
		. '<noscript><style>.mship-filter{display:none!important}</style></noscript>'
		. '<p class="mship-count screen-reader-text" aria-live="polite" data-no-translation>' . esc_html( $all ) . '</p>'
		. '<div class="mship-benefits-list">' . $content . '</div></div>';
}

function zv_render_mship_benefit( $a ) {
	$in = array_filter( zv_mship_names(), fn( $k ) => ! empty( $a[ $k ] ), ARRAY_FILTER_USE_KEY );
	return '<div class="mship-benefit" data-clubs="' . esc_attr( implode( ' ', array_keys( $in ) ) ) . '"><span class="ic">' . zv_mship_icon( $a['icon'] ) . '</span>'
		. '<h3>' . zv_e( $a['title'] ) . '</h3><p>' . zv_k( $a['text'] ) . '</p>'
		. '<ul class="mship-tags" data-no-translation aria-label="' . esc_attr( zv__( 'Included in' ) ) . '">' . implode( '', array_map( fn( $k, $l ) => '<li class="' . $k . '">' . esc_html( $l ) . '</li>', array_keys( $in ), $in ) ) . '</ul></div>';
}

function zv_render_mship_table( $a ) {
	$cells = fn( $line ) => array_map( 'trim', explode( '|', $line ) );
	$clubs = array_map( $cells, zv_mship_lines( $a['clubs'] ) );
	if ( ! $clubs ) {
		return '';
	}
	$n    = count( $clubs );
	$head = '<th scope="col"><span class="screen-reader-text">' . esc_html( zv__( 'Benefit' ) ) . '</span></th>';
	$btns = '';
	foreach ( $clubs as $i => $c ) {
		$head .= '<th scope="col"><b>' . zv_e( $c[0] ) . '</b>' . ( isset( $c[1] ) ? '<span>' . zv_e( $c[1] ) . '</span>' : '' ) . '</th>';
		$btns .= '<td>' . zv_btn( $a['btnLabel'], zv_mship_whatsapp( $c[0] ), $i === $n - 1 ? 'dark' : 'ghost', ' target="_blank" rel="noopener" aria-label="' . esc_attr( zv_tr( $a['btnLabel'] ) . ': ' . $c[0] ) . '"' ) . '</td>';
	}
	$body = '';
	foreach ( zv_mship_lines( $a['rows'] ) as $line ) {
		$c     = array_slice( array_pad( $cells( $line ), $n + 1, '' ), 0, $n + 1 );
		$body .= '<tr><th scope="row">' . zv_e( array_shift( $c ) ) . '</th>';
		foreach ( $c as $v ) {
			$body .= '<td>' . implode( '<br>', array_map( 'zv_k', preg_split( '~\s*(?<!:)//\s*~', $v ) ) ) . '</td>';
		}
		$body .= '</tr>';
	}
	$name = $a['title'] ? zv_tr( wp_strip_all_tags( $a['title'] ) ) : zv__( 'Benefit' );
	return '<div class="mship-compare">' . ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' ) . ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' )
		. '<div class="mship-table" role="region" tabindex="0" aria-label="' . esc_attr( $name ) . '"><table><thead><tr>' . $head . '</tr></thead><tbody>' . $body
		. ( $a['btnLabel'] ? '<tr class="btns"><td></td>' . $btns . '</tr>' : '' ) . '</tbody></table></div></div>';
}

/* ------------------------------------------------------------------- page */

/** The photos of the page: key => [Wix file id, name in the media library, alt text]. */
function zv_memberships_photos() {
	return array(
		'candle' => array( 'b84849_c712222e195e4824ace186914dd055df~mv2.jpg', 'zenvida-foot-reflexology-candlelight', 'Foot reflexology by candlelight' ),
		'room'   => array( 'b84849_517a2c8c7d6a457bb147c3b85ec8b9e1~mv2.png', 'zenvida-private-massage-room-for-two', 'A private massage room for two with its own sitting area' ),
		'rose'   => array( 'b84849_f89b8ba73adb4a0f9025817ccebf6178~mv2.jpg', 'zenvida-massage-table-rose-petals', 'A massage table prepared with rose petals' ),
	);
}

/** Address of a photo: the media library copy when there is one, otherwise Wix (copied later, see below). */
function zv_memberships_photo( $key ) {
	return zv_img( zv_memberships_photos()[ $key ][0], 1200, 750 );
}

function zv_memberships_blocks() {
	$photo   = fn( $key ) => array( 'image' => zv_memberships_photo( $key ), 'alt' => zv_memberships_photos()[ $key ][2] );
	$benefit = fn( $icon, $title, $text, $clubs ) => zv_b( 'zv/mship-benefit', array( 'icon' => $icon, 'title' => $title, 'text' => $text ) + array_fill_keys( $clubs, true ) );
	$every   = array( 'barefoot', 'gold', 'platinum' );
	$siesta  = array( 'gold', 'platinum' );
	return array(
		zv_b( 'zv/mship', array(
			'title'  => 'Memberships',
			'text'   => 'Barefoot makes it a habit; Siesta makes it VIP.',
			'label1' => 'The ritual · Everyday wellness',
			'label2' => 'The luxury · VIP wellness',
			'note'   => '40 founding places, until 28 February 2027',
		), array(
			zv_b( 'zv/mship-card', array(
				'club'  => 'barefoot', 'look' => 'white',
				'name'  => 'Barefoot Club', 'title' => 'Everyday wellness for locals',
				'price' => '€58 / month', 'note' => 'First 3 months upfront (€174), then monthly.',
				'items' => "A Deluxe Reflexology (60 min) every month, Monday to Thursday\n€10 of credit a month, building up to €20\n10% off services Monday to Thursday, and products\nMembers’ events, a birthday gift and more",
			) + $photo( 'candle' ) ),
			zv_b( 'zv/mship-card', array(
				'club'  => 'gold', 'look' => 'cream',
				'name'  => 'Siesta Club Gold', 'title' => 'Unlimited body, midweek',
				'price' => '€1,494 six months', 'note' => 'Or €2,529 for twelve. 10% less when paid at once.',
				'items' => "Unlimited 60-minute massages: Swedish, Lomi Lomi, Thai and more\nMonday to Wednesday all day, Thursday and Friday until four\nOne ritual a day, booked up to seven days ahead\nA Siesta Club evening each quarter",
			) + $photo( 'room' ) ),
			zv_b( 'zv/mship-card', array(
				'club'  => 'platinum', 'look' => 'dark',
				'name'  => 'Siesta Club Platinum', 'title' => 'Unlimited everything, any hour',
				'price' => '€2,529 six months', 'note' => 'Or €4,553 for twelve. 10% less when paid at once.',
				'items' => "All of Gold, plus the ninety-minute massages\nDeluxe Reflexology, facials and the Signature Rituals\nEvery day we are open\nFour workshop tickets every six months",
			) + $photo( 'rose' ) ),
		) ),
		zv_sec( array( 'anchor' => 'benefits' ), array( zv_b( 'zv/mship-benefits', array( 'eyebrow' => 'Membership benefits', 'title' => 'What members get' ), array(
			$benefit( 'drop', 'A ritual, built in', 'Barefoot: a Deluxe Reflexology every month. Siesta: unlimited massages, one a day.', $every ),
			$benefit( 'card', 'Monthly credit', '€10 every month for any massage, product or a guest booked with you. It builds up to €20.', array( 'barefoot' ) ),
			$benefit( 'tag', 'Member prices', '10% off services Monday to Thursday, and 10% off products.', array( 'barefoot' ) ),
			$benefit( 'calendar', 'Members’ events', 'Barefoot: a seasonal members’ event and special events 2 days early. Siesta: an evening each quarter, premium events 15% or 20% off.', $every ),
			$benefit( 'ticket', 'Workshops', 'Two (Gold) or four (Platinum) workshop tickets every six months.', $siesta ),
			$benefit( 'people', 'Bring someone', 'Barefoot: a 30-min reflexology for €30 for one guest. Siesta: a Deluxe Reflexology for a first-time guest.', $every ),
			$benefit( 'repeat', 'Never lose a visit', 'Barefoot: carry your Deluxe over a month, or gift it to a friend. Siesta: carry over up to two or four passes.', $every ),
			$benefit( 'gift', 'Birthday and referral gifts', 'Barefoot: a free add-on in your birthday month, and a 60-min Swedish when a friend joins. Siesta: two weeks more.', $every ),
			$benefit( 'star', 'Founding extras', 'For the first forty: your founding rate at renewal, a holiday pause, a welcome kit and new rituals first.', $siesta ),
		) ) ) ),
		zv_sec( array( 'anchor' => 'compare' ), array( zv_b( 'zv/mship-table', array(
			'eyebrow' => 'Side by side', 'title' => 'Which membership is for you?',
			'clubs'   => "Barefoot Club | Everyday wellness\nSiesta Club Gold | Unlimited body, midweek\nSiesta Club Platinum | Unlimited everything, any hour",
			'rows'    => implode( "\n", array(
				'Price | <b>€58</b> a month | <b>€1,494</b> six months // <b>€2,529</b> twelve months | <b>€2,529</b> six months // <b>€4,553</b> twelve months',
				'How you pay | First 3 months upfront, then monthly | Prepaid; 10% less when paid at once | Prepaid; 10% less when paid at once',
				'Rituals | One Deluxe Reflexology a month | Unlimited 60-minute massages, one a day | Unlimited, the whole menu, one a day',
				'When | Monday to Thursday | Monday to Wednesday all day, Thursday and Friday until four | Every day we are open',
				'Credit and discounts | €10 credit a month, up to €20; 10% off services (Monday to Thursday) and products | Premium events 15% off | Premium events 20% off, and one free',
				'Events | Seasonal members’ event; special events 2 days early | A Siesta Club evening each quarter | A Siesta Club evening each quarter',
				'Bring someone | One guest in your first 3 months: 30-min reflexology for €30 | Deluxe Reflexology for a first-time guest every two months | Deluxe Reflexology for a first-time guest every month',
			) ),
		) ) ) ),
		zv_sec( array( 'anchor' => 'faq' ), array( zv_faq( array(
			array( 'What is the difference between Barefoot and Siesta?', 'Barefoot Club is one Deluxe Reflexology a month, plus credit and member prices, for €58 a month. Siesta Club is unlimited massages, one a day, for six or twelve months: Gold is midweek, Platinum is the whole menu, every day we are open.', true ),
			array( 'How do I pay?', 'Barefoot: the first 3 months upfront (€174), then monthly by direct debit, or 6 months upfront (€348) with a bonus add-on. Siesta: prepaid, at once for 10% less, or in two or three parts over 60 days, without interest. VAT included.' ),
			array( 'What if I miss a month?', 'Barefoot: your Deluxe Reflexology carries over one month, or you can gift it to a friend. Siesta: when you renew early, up to two unused passes (Gold) or four (Platinum) come with you.' ),
			array( 'Can I change my mind?', 'Yes, you have 14 days. Barefoot is refunded less the services you have used. After the 14 days, Siesta can be cancelled with 7 days’ notice for a refund of the unused balance.' ),
			array( 'How do I book my rituals?', 'On WhatsApp or at reception. Siesta members book up to 7 days ahead, with 4 hours’ notice to cancel.' ),
			array( 'Can I move from Gold to Platinum?', 'Yes, at any time. You pay the difference for the months left, and your plan keeps its original end date.' ),
			array( 'What do Siesta founding members get?', 'The first forty keep today’s price for their first renewal, can pause their plan for a holiday (2 weeks on six months, 4 weeks on twelve), and receive a welcome kit with a numbered card. They also try new rituals first.' ),
			array( 'Does a membership renew by itself?', 'Siesta never does: it ends unless you choose to renew. Barefoot continues month by month after the first 3 months.' ),
		), array( 'layout' => 'side', 'eyebrow' => 'Questions', 'title' => 'Good to know', 'text' => 'Paying, booking and changing your mind.' ) ) ) ),
		zv_sec( array( 'anchor' => 'contact' ), array( zv_b( 'zv/cta', array(
			'title'     => 'Not sure which club is for you?',
			'text'      => 'Write to us and we will help you choose. No payment until your place is confirmed.',
			'btn1Label' => 'WhatsApp us', 'btn1Url' => 'whatsapp',
			'btn2Label' => 'Send a message', 'btn2Url' => home_url( '/contact/' ),
		) ) ) ),
	);
}

/** Create the page (only when it does not exist yet). Returns its id. */
function zv_seed_memberships_page() {
	$have = get_page_by_path( ZV_MEMBERSHIPS_SLUG );
	if ( $have ) {
		return (int) $have->ID;
	}
	kses_remove_filters();
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Memberships',
		'post_name'    => ZV_MEMBERSHIPS_SLUG,
		'post_content' => wp_slash( serialize_blocks( zv_memberships_blocks() ) ),
	) );
	kses_init();
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	if ( 'demo' !== get_option( 'zv_seeded' ) ) {
		wp_schedule_single_event( time() + 5, 'zv_memberships_photos' );
	}
	update_post_meta( $id, 'rank_math_title', 'Massage Memberships in Madrid from €58 | ZenVida' );
	update_post_meta( $id, 'rank_math_description', 'Three massage memberships in Madrid Centro: Barefoot Club from €58 a month, and Siesta Club Gold or Platinum with unlimited massages. Compare what each includes.' );
	return (int) $id;
}

// Add the page once, on the first request after the update. A fresh install gets it from zv_seed().
add_action( 'init', function () {
	if ( get_option( 'zv_memberships_setup' ) || ! get_option( 'zv_seeded' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_memberships_setup', '1' );
	zv_seed_memberships_page();
}, 40 );

// Photos that are still on Wix are copied into the media library in the background, one per run.
add_action( 'zv_memberships_photos', function () {
	$page = get_page_by_path( ZV_MEMBERSHIPS_SLUG );
	if ( $page ) {
		$list = array();
		foreach ( zv_memberships_photos() as $key => $p ) {
			$list[ $key ] = array( $p[0], $p[1], $p[2], 'https://static.wixstatic.com/media/' . $p[0] . '/v1/fill/w_1200,h_750,al_c,q_80,enc_auto/' . $p[0] );
		}
		zv_copy_next_photo( $page, $list, 'zv_memberships_photos', 'zv_memberships_photo_tries' );
	}
} );
