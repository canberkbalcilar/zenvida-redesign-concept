<?php
/**
 * About us: the story of the studio, its inspiration and the space.
 *
 * Blocks: title and photo, one-sentence statement, story with photo, brand cards and the space
 * (features beside three photos). Reviews, "Visit us" and the closing invitation reuse the site's blocks.
 * The page keeps the old Wix address (/about/), so links and Google keep working.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_ABOUT_SLUG', 'about' );

add_action( 'init', function () {
	$in_section = array( 'parent' => array( 'zv/section' ) );
	zv_register( 'about-hero', 'About: title and photo', 'cover-image', array(
		'eyebrow'   => 'About us',
		'title'     => '',
		'text'      => '',
		'btn1Label' => '', 'btn1Url' => '',
		'btn2Label' => '', 'btn2Url' => '',
		'image'     => '', 'alt' => '',
	), 'zv_render_about_hero' );
	zv_register( 'statement', 'One sentence', 'editor-quote', array( 'text' => '' ), 'zv_render_statement', $in_section );
	zv_register( 'photo-story', 'Story with photo', 'align-pull-left', array(
		'image' => '', 'alt' => '', 'side' => 'left',
		'eyebrow' => '', 'title' => '', 'text' => '', 'text2' => '',
	), 'zv_render_photo_story', $in_section );
	zv_register( 'brand-cards', 'Cards with brand icons', 'grid-view', array(), 'zv_render_wrap_inner', $in_section );
	zv_register( 'brand-card', 'Card with brand icon', 'format-aside', array( 'icon' => 'culture', 'title' => '', 'text' => '' ), 'zv_render_brand_card', array( 'parent' => array( 'zv/brand-cards' ) ) );
	zv_register( 'space-list', 'Features beside photos', 'images-alt', array(
		'eyebrow' => '', 'title' => '',
		'photo1' => '', 'alt1' => '', 'photo2' => '', 'alt2' => '', 'photo3' => '', 'alt3' => '',
	), 'zv_render_space_list', $in_section );
	zv_register( 'space-point', 'Feature', 'yes', array( 'icon' => 'door', 'title' => '', 'text' => '' ), 'zv_render_space_point', array( 'parent' => array( 'zv/space-list' ) ) );
	zv_register( 'cta', 'Closing invitation', 'megaphone', array(
		'title' => '', 'text' => '',
		'btn1Label' => '', 'btn1Url' => '',
		'btn2Label' => '', 'btn2Url' => '',
	), 'zv_render_cta', $in_section );
}, 20 );

/* --------------------------------------------------------------- renderers */

/** Small line icons for the space features (24 px grid, drawn with the stroke colour). */
function zv_about_icons() {
	return array(
		'door'  => array( 'Door', '<path d="M6 21V4.5A1.5 1.5 0 0 1 7.5 3h9A1.5 1.5 0 0 1 18 4.5V21M3.5 21h17M14.5 12.5v.01"/>' ),
		'chat'  => array( 'Speech bubble', '<path d="M4 5.5h16v10H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>' ),
		'chair' => array( 'Armchair', '<path d="M6 11V6.5A2.5 2.5 0 0 1 8.5 4h7A2.5 2.5 0 0 1 18 6.5V11"/><path d="M4 11.5a2 2 0 0 1 4 0V14h8v-2.5a2 2 0 0 1 4 0V18H4zM6.5 18v2.5M17.5 18v2.5"/>' ),
		'room'  => array( 'Room', '<rect x="3.5" y="4" width="17" height="16" rx="2"/><path d="M3.5 13h10v7M13.5 9h7"/>' ),
		'leaf'  => array( 'Leaf', '<path d="M5 19c0-8 5-13.5 14-14 .5 9-5 14-14 14z"/><path d="M5 19c3-4 6-6.5 9-8"/>' ),
		'pin'   => array( 'Location', '<path d="M12 21s6.5-5.6 6.5-11A6.5 6.5 0 0 0 5.5 10c0 5.4 6.5 11 6.5 11z"/><circle cx="12" cy="10" r="2.3"/>' ),
		'clock' => array( 'Clock', '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>' ),
		'train' => array( 'Metro', '<rect x="6" y="3.5" width="12" height="13" rx="3"/><path d="M6 11h12M9 20l1.5-3.5M15 20l-1.5-3.5"/>' ),
		'heart' => array( 'Heart', '<path d="M12 20s-7.5-4.9-7.5-10.2A4.2 4.2 0 0 1 12 7.3a4.2 4.2 0 0 1 7.5 2.5C19.5 15.1 12 20 12 20z"/>' ),
	);
}

function zv_about_icon( $name ) {
	$all = zv_about_icons();
	$p   = $all[ $name ][1] ?? $all['leaf'][1];
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function zv_render_about_hero( $a ) {
	return '<div class="wrap"><section class="about-hero"><div>'
		. ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' )
		. '<h1>' . zv_k( $a['title'] ) . '</h1>'
		. ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' )
		. '<div class="hero-ctas">' . zv_btn( $a['btn1Label'], $a['btn1Url'] ) . zv_btn( $a['btn2Label'], $a['btn2Url'], 'ghost' ) . '</div></div>'
		. ( $a['image'] ? '<div class="about-hero-img">' . zv_image( $a['image'], array( 'eager' => true, 'sizes' => '(max-width: 1040px) 100vw, 640px', 'alt' => $a['alt'] ) ) . '</div>' : '' )
		. '</section></div>';
}

function zv_render_statement( $a ) {
	return '' === trim( (string) $a['text'] ) ? '' : '<div class="statement">' . zv_isotype_mark() . '<p>' . zv_k( $a['text'] ) . '</p></div>';
}

function zv_render_photo_story( $a ) {
	$text = ( $a['text'] ? '<p>' . zv_k( $a['text'] ) . '</p>' : '' ) . ( $a['text2'] ? '<p>' . zv_k( $a['text2'] ) . '</p>' : '' );
	return '<div class="photo-story' . ( 'right' === $a['side'] ? ' flip' : '' ) . '">'
		. ( $a['image'] ? '<div class="photo-story-img">' . zv_image( $a['image'], array( 'sizes' => ZV_SIZES_HALF, 'alt' => $a['alt'] ) ) . '</div>' : '' )
		. '<div>' . ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' )
		. ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . $text . '</div></div>';
}

function zv_render_brand_card( $a ) {
	$key = isset( zv_brand_icons()[ $a['icon'] ] ) ? $a['icon'] : 'culture';
	return '<div class="brand-card">' . zv_brand_svg( 'icon-' . $key ) . '<h3>' . zv_e( $a['title'] ) . '</h3>'
		. ( $a['text'] ? '<p>' . zv_k( $a['text'] ) . '</p>' : '' ) . '</div>';
}

function zv_render_space_list( $a, $content ) {
	$photos = '';
	foreach ( array( 1, 2, 3 ) as $i ) {
		if ( '' !== (string) $a[ 'photo' . $i ] ) {
			$photos .= '<figure>' . zv_image( $a[ 'photo' . $i ], array( 'sizes' => 1 === $i ? '(max-width: 1040px) 100vw, 640px' : '(max-width: 1040px) 50vw, 320px', 'alt' => $a[ 'alt' . $i ] ) ) . '</figure>';
		}
	}
	return '<div class="space-list"><div>' . ( $a['eyebrow'] ? '<span class="eyebrow">' . zv_e( $a['eyebrow'] ) . '</span>' : '' )
		. ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . '<ul class="space-points">' . $content . '</ul></div>'
		. ( $photos ? '<div class="mosaic">' . $photos . '</div>' : '' ) . '</div>';
}

function zv_render_space_point( $a ) {
	return '<li><span class="ic">' . zv_about_icon( $a['icon'] ) . '</span><span><b>' . zv_e( $a['title'] ) . '</b>'
		. ( $a['text'] ? '<span>' . zv_k( $a['text'] ) . '</span>' : '' ) . '</span></li>';
}

function zv_render_cta( $a ) {
	$gift = get_page_by_path( 'gift-cards' );
	foreach ( array( 'btn1Url', 'btn2Url' ) as $k ) {
		if ( 'whatsapp' === strtolower( trim( (string) $a[ $k ] ) ) ) {
			$a[ $k ] = 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) );
		}
	}
	return '<div class="cta">' . ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' )
		. '<div class="hero-ctas">' . zv_btn( $a['btn1Label'], $a['btn1Url'] ?: zv_rituals_url() )
		. zv_btn( $a['btn2Label'], $a['btn2Url'] ?: ( $gift ? get_permalink( $gift ) : home_url( '/' ) ), 'ghost' ) . '</div></div>';
}

/* ------------------------------------------------------------------- page */

/** The photos of the page: key => [Wix file id, name in the media library, alt text]. */
function zv_about_photos() {
	return array(
		'hero'     => array( 'b84849_b3938688d92a47d88ccd159ba85c59ca~mv2.png', 'zenvida-reflexology-armchairs', 'Guests relaxing in the reflexology armchairs at ZenVida' ),
		'alhambra' => array( 'b84849_c21a6ea1631e4f1e9c3ac37e6be8c520~mv2.png', 'zenvida-inspiration-alhambra', 'A carved arch and windows in the Alhambra, Granada' ),
		'room'     => array( 'b84849_517a2c8c7d6a457bb147c3b85ec8b9e1~mv2.png', 'zenvida-private-massage-room', 'A private massage room for two with its own sitting area' ),
	);
}

/** Address of a photo while it is still on Wix (replaced by the media library copy, see below). */
function zv_about_wix( $key ) {
	$id = zv_about_photos()[ $key ][0];
	return 'https://static.wixstatic.com/media/' . $id . '/v1/fit/w_1400,h_1400,q_85,enc_auto/' . $id;
}

function zv_about_blocks() {
	$point = fn( $icon, $title, $text ) => zv_b( 'zv/space-point', array( 'icon' => $icon, 'title' => $title, 'text' => $text ) );
	$card  = fn( $icon, $title, $text ) => zv_b( 'zv/brand-card', array( 'icon' => $icon, 'title' => $title, 'text' => $text ) );
	$rev   = fn( $text, $author ) => zv_b( 'zv/review', array( 'text' => $text, 'author' => $author ) );
	return array(
		zv_b( 'zv/about-hero', array(
			'title'     => 'A sanctuary inspired by the soul of Spain',
			'text'      => 'Andalusian design, the scent of orange blossom and rosemary, and an atmosphere of pure calm, three minutes from Puerta del Sol.',
			'btn1Label' => 'See our space', 'btn1Url' => '#space',
			'btn2Label' => 'Visit us', 'btn2Url' => '#visit',
			'image'     => zv_about_wix( 'hero' ), 'alt' => zv_about_photos()['hero'][2],
		) ),
		zv_sec( array(), array( zv_b( 'zv/statement', array( 'text' => 'At ZenVida, every detail is designed to slow you down.' ) ) ) ),
		zv_sec( array( 'padTop' => false ), array( zv_b( 'zv/photo-story', array(
			'image'   => zv_about_wix( 'alhambra' ), 'alt' => zv_about_photos()['alhambra'][2],
			'eyebrow' => 'Our inspiration',
			'title'   => 'The courtyards of the Alhambra, the patios of Córdoba',
			'text'    => 'Our interior draws on the meditative fountain courtyards of the Alhambra and the timeless patios of Córdoba, reimagined into a soothing, intimate setting in the heart of Madrid.',
			'text2'   => 'More than a spa, ZenVida is a place to disconnect from the outside world and reconnect with yourself. Time softens, the mind quiets, and body, mind and soul return to balance.',
		) ) ) ),
		zv_sec( array( 'background' => 'cream', 'title' => 'Spain, in every sense' ), array( zv_b( 'zv/brand-cards', array(), array(
			$card( 'culture', 'Andalusian design', 'A warm, intimate interior inspired by the courtyards and patios of the south.' ),
			$card( 'herbal', 'Orange blossom and rosemary', 'The scents of Spain fill the space and create an atmosphere of pure calm.' ),
			$card( 'bag', 'Organic Spanish products', 'Our retail area holds organic Spanish products. Try them before you buy.' ),
		) ) ) ),
		zv_sec( array( 'anchor' => 'space' ), array( zv_b( 'zv/space-list', array(
			'eyebrow' => 'Our space', 'title' => 'Made for slowing down',
			'photo1'  => zv_about_wix( 'room' ), 'alt1' => zv_about_photos()['room'][2],
			'photo2'  => zv_img( 'b84849_f89b8ba73adb4a0f9025817ccebf6178~mv2.jpg', 1000, 850 ), 'alt2' => 'A massage table prepared with rose petals',
			'photo3'  => zv_img( 'b84849_9e0380cb868c40ad91407065069912cc~mv2.jpg', 1000, 850 ), 'alt3' => 'A foot bath with rose petals',
		), array(
			$point( 'door', 'Easy walk-in', 'Step straight in from street level.' ),
			$point( 'chat', 'English-speaking team', 'English-speaking therapists, bilingual in Spanish.' ),
			$point( 'chair', 'Reclining armchairs', 'Luxuriously comfortable chairs for reflexology.' ),
			$point( 'room', 'Oversized private rooms', 'Each massage room has its own sitting area.' ),
			$point( 'leaf', 'A small Spanish shop', 'Organic Spanish products to try before you buy.' ),
		) ) ) ),
		zv_sec( array( 'padTop' => false ), array( zv_b( 'zv/reviews', array( 'eyebrow' => 'What guests say', 'showSample' => false, 'count' => 6 ), array(
			$rev( 'Beautiful, premium salon in city centre. … Everything feels clean and high-quality and my treatment was perfect.', 'liz' ),
			$rev( 'Professional, clean, skilled staff. All in all a nice experience and I think the price is quite right for the experience.', 'Synnøve' ),
			$rev( 'My wife and I would highly recommend ZenVida. Our therapists were excellent. We were visiting Madrid to see family.', 'Mike G.' ),
		) ) ) ),
		zv_sec( array( 'anchor' => 'visit', 'padTop' => false ), array( zv_b( 'zv/visit', array(
			'layout'    => 'wide',
			'bookLabel' => 'Get directions', 'bookUrl' => zv_opt( 'maps_url' ),
			'image'     => zv_img( 'b84849_c712222e195e4824ace186914dd055df~mv2.jpg', 1000, 1000 ), 'alt' => 'Foot reflexology by candlelight',
		) ) ) ),
		zv_sec( array( 'padTop' => false ), array( zv_b( 'zv/cta', array(
			'title'     => 'Come and slow down',
			'text'      => 'Walk in, or book your ritual online in under a minute.',
			'btn1Label' => 'Explore our rituals',
			'btn2Label' => 'Buy a gift card',
		) ) ) ),
	);
}

/** Create the page (only when it does not exist yet). Returns its id. */
function zv_seed_about_page() {
	$have = get_page_by_path( ZV_ABOUT_SLUG );
	if ( $have ) {
		return (int) $have->ID;
	}
	kses_remove_filters();
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'About us',
		'post_name'    => ZV_ABOUT_SLUG,
		'post_content' => wp_slash( serialize_blocks( zv_about_blocks() ) ),
	) );
	kses_init();
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	if ( 'demo' !== get_option( 'zv_seeded' ) ) {
		wp_schedule_single_event( time() + 5, 'zv_about_photos' );
	}
	update_post_meta( $id, 'rank_math_title', 'About ZenVida | Foot & Body Massage Studio in Madrid' );
	update_post_meta( $id, 'rank_math_description', 'ZenVida is a foot and body massage studio inspired by the Alhambra and the patios of Córdoba, on Calle de la Cruz, three minutes from Puerta del Sol in Madrid.' );
	return (int) $id;
}

// Add the page once, on the first request after the update. A fresh install gets it from zv_seed().
add_action( 'init', function () {
	if ( get_option( 'zv_about_setup' ) || ! get_option( 'zv_seeded' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_about_setup', '1' );
	zv_footer_info_link( zv_seed_about_page(), 'About us', ZV_ABOUT_SLUG, '' );
}, 39 );

/* ----------------------------------------------------------------- photos */

// The photos start on Wix and are copied into the media library in the background, one per run.
add_action( 'zv_about_photos', function () {
	$page = get_page_by_path( ZV_ABOUT_SLUG );
	if ( $page ) {
		$list = array();
		foreach ( zv_about_photos() as $key => $p ) {
			$list[ $key ] = array( $p[0], $p[1], $p[2], zv_about_wix( $key ) );
		}
		zv_copy_next_photo( $page, $list, 'zv_about_photos', 'zv_about_photo_tries' );
	}
} );
