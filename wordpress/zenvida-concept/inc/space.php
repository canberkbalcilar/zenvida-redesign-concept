<?php
/**
 * Space Rental: the page that offers the lower floor for classes, workshops and parties.
 *
 * Blocks: facts bar, title beside text, uses (text + up to three photos each) and the quote
 * request (contact details beside the form). Requests arrive under Messages like any other.
 * The page keeps its old address (/space-rental-centro-madrid/), so links and Google keep working.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_SPACE_SLUG', 'space-rental-centro-madrid' );

add_action( 'init', function () {
	$in_section = array( 'parent' => array( 'zv/section' ) );
	zv_register( 'facts', 'Facts bar', 'info-outline', array(
		'items' => "Approx. 40 m² | private lower floor\nPrivate | bathroom\n3 minutes | on foot from Puerta del Sol\nYour quote | made to fit your event",
	), 'zv_render_facts' );
	zv_register( 'lede', 'Title beside text', 'align-pull-right', array( 'title' => '', 'text' => '', 'text2' => '' ), 'zv_render_lede', $in_section );
	zv_register( 'uses', 'Uses with photos', 'images-alt2', array(), 'zv_render_uses', $in_section );
	zv_register( 'use', 'Use with photos', 'format-gallery', array(
		'title'  => '',
		'text'   => '',
		'side'   => 'right',
		'photo1' => '', 'label1' => '',
		'photo2' => '', 'label2' => '',
		'photo3' => '', 'label3' => '',
	), 'zv_render_use', array( 'parent' => array( 'zv/uses' ) ) );
	zv_register( 'quote', 'Quote request', 'feedback', array(
		'title'       => 'Tell us about your event',
		'text'        => 'Every booking is quoted to fit your event. Send us the details here, or write to us on WhatsApp.',
		'waLabel'     => 'WhatsApp us',
		'topics'      => 'Yoga or meditation class, Workshop or talk, Corporate or team event, Private party, Something else',
		'buttonLabel' => 'Ask for a quote',
		'request'     => 'Space rental',
	), 'zv_render_quote', $in_section );
}, 20 );

/* --------------------------------------------------------------- renderers */

function zv_render_facts( $a ) {
	$out = '';
	foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $a['items'] ) ) ) as $line ) {
		$p    = array_map( 'trim', explode( '|', $line, 2 ) );
		$out .= '<li><b>' . zv_e( $p[0] ) . '</b>' . ( isset( $p[1] ) ? '<span>' . zv_e( $p[1] ) . '</span>' : '' ) . '</li>';
	}
	return $out ? '<div class="wrap facts-wrap"><ul class="facts">' . $out . '</ul></div>' : '';
}

function zv_render_lede( $a ) {
	return '<div class="lede">' . ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' )
		. '<div>' . ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' ) . ( $a['text2'] ? '<p class="lead">' . zv_k( $a['text2'] ) . '</p>' : '' ) . '</div></div>';
}

function zv_render_uses( $a, $content ) {
	return '<div class="uses">' . $content . '</div>';
}

function zv_render_use( $a ) {
	$photos = '';
	$n      = 0;
	foreach ( array( 1, 2, 3 ) as $i ) {
		if ( '' === (string) $a[ 'photo' . $i ] ) {
			continue;
		}
		$n++;
		$label   = (string) $a[ 'label' . $i ];
		$photos .= '<figure>' . zv_image( $a[ 'photo' . $i ], array( 'sizes' => '(max-width: 900px) 100vw, 720px', 'alt' => wp_strip_all_tags( $label ) ) )
			. ( '' !== $label ? '<figcaption>' . zv_e( $label ) . '</figcaption>' : '' ) . '</figure>';
	}
	return '<article class="use' . ( 'left' === $a['side'] ? ' flip' : '' ) . '"><div class="use-text">'
		. ( $a['title'] ? '<h3>' . zv_k( $a['title'] ) . '</h3>' : '' ) . ( $a['text'] ? '<p>' . zv_k( $a['text'] ) . '</p>' : '' ) . '</div>'
		. ( $n ? '<div class="use-photos n' . $n . '">' . $photos . '</div>' : '' ) . '</article>';
}

function zv_render_quote( $a ) {
	$tel = preg_replace( '/[^\d+]/', '', zv_opt( 'phone' ) );
	return '<div class="rfq"><div class="rfq-info">'
		. ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' )
		. ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' )
		. zv_btn( $a['waLabel'], 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ), 'ghost' )
		. '<address><b>' . zv_e( zv_opt( 'address1' ) ) . '</b><span>' . zv_e( zv_opt( 'address2' ) ) . '</span>'
		. '<a href="' . esc_url( 'tel:' . $tel ) . '">' . zv_e( zv_opt( 'phone' ) ) . '</a>'
		. '<a href="mailto:' . esc_attr( zv_opt( 'email' ) ) . '">' . zv_e( zv_opt( 'email' ) ) . '</a></address></div>'
		. '<div class="rfq-card">' . zv_render_contact_form( array(
			'topics'      => $a['topics'],
			'topicsLabel' => 'Type of event',
			'buttonLabel' => $a['buttonLabel'],
			'showPhone'   => true,
			'codeLabel'   => '',
			'showEvent'   => true,
			'request'     => $a['request'],
		) ) . '</div></div>';
}

/* ------------------------------------------------------------------- page */

/** The photos of the page: key => [Wix file id, name in the media library, alt text]. */
function zv_space_photos() {
	return array(
		'hero'         => array( 'b84849_8ba8026c16f04a3da56d01792666641b~mv2.png', 'zenvida-space-rental', 'Yoga class in the private lower-floor space at ZenVida' ),
		'yoga'         => array( 'b84849_7e9e425f5dc842a1a0579a7f38cdcfbd~mv2.png', 'zenvida-space-yoga-class', 'Yoga class on mats in the lower-floor space' ),
		'meditation'   => array( 'b84849_9c447588ac27490b878b0a60ea9e8da1~mv2.png', 'zenvida-space-meditation', 'Four people meditating in warm light' ),
		'talks'        => array( 'b84849_5d67b4e737ee484392e750dfb82abcb8~mv2.png', 'zenvida-space-wellness-talk', 'Group sitting in a circle around a tea tray' ),
		'workshop'     => array( 'b84849_7201230ba64b4b29a164b54fa4f95633~mv2.png', 'zenvida-space-workshop', 'Small group around a table with a speaker' ),
		'classes'      => array( 'b84849_054034d0dd3947478a1b9e98a8fa6db4~mv2.png', 'zenvida-space-massage-class', 'Massage class with students at four tables' ),
		'presentation' => array( 'b84849_fd21702e79fe4075bdc0c2d18a17fc65~mv2.png', 'zenvida-space-presentation', 'Presentation with a projector and rows of chairs' ),
		'retreat'      => array( 'b84849_d762824c755842418e78e833bb878d40~mv2.png', 'zenvida-space-team-retreat', 'Team talking around massage tables' ),
		'party'        => array( 'b84849_1cb1c6ae909844599771c56081e5ffcd~mv2.png', 'zenvida-space-hen-party', 'Friends celebrating a hen party on floor cushions' ),
	);
}

/** Address of a photo while it is still on Wix (replaced by the media library copy, see below). */
function zv_space_wix( $key ) {
	$id = zv_space_photos()[ $key ][0];
	return 'https://static.wixstatic.com/media/' . $id . '/v1/fill/' . ( 'hero' === $key ? 'w_2000,h_1125' : 'w_1200,h_1000' ) . ',al_c,q_85,enc_auto/' . $id;
}

function zv_space_blocks() {
	$use = fn( $title, $text, $side, $photos ) => zv_b( 'zv/use', array_merge(
		array( 'title' => $title, 'text' => $text, 'side' => $side ),
		...array_map( fn( $i, $k ) => array( 'photo' . ( $i + 1 ) => zv_space_wix( $k ), 'label' . ( $i + 1 ) => $photos[ $k ] ), array_keys( array_keys( $photos ) ), array_keys( $photos ) )
	) );
	return array(
		zv_b( 'zv/hero', array(
			'image' => zv_space_wix( 'hero' ), 'eyebrow' => '', 'title' => 'Space <em>Rental</em>', 'text' => 'Madrid Centro, 3 minutes from Puerta del Sol',
			'btn1Label' => 'Ask for a quote', 'btn1Url' => '#quote', 'btn2Label' => 'WhatsApp us', 'btn2Url' => 'https://wa.me/' . preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ),
			'showRating' => false, 'showOpen' => false, 'trust1' => '', 'trust2' => '',
		) ),
		zv_b( 'zv/facts' ),
		zv_sec( array(), array( zv_b( 'zv/lede', array(
			'title' => 'A versatile space for wellness, teams, and meaningful events',
			'text'  => 'ZenVida Foot & Body rents out its private lower-floor space at Calle de la Cruz 16, 28012 Madrid, for yoga and meditation classes, workshops and talks, corporate wellness sessions and private celebrations.',
			'text2' => 'The space is about a 3-minute walk from Puerta del Sol, and every booking is quoted to fit your event.',
		) ) ) ),
		zv_sec( array( 'background' => 'cream', 'title' => 'Endless possibilities', 'text' => 'The lower floor at ZenVida suits small, calm events that need a central Madrid location and a relaxed setting rather than a conference room.' ), array( zv_b( 'zv/uses', array(), array(
			$use( 'Yoga and meditation classes', 'A single class, a weekend session or a regular series, in a room set below street level, away from the foot traffic on Calle de la Cruz.', 'right', array( 'yoga' => 'Yoga classes', 'meditation' => 'Meditation' ) ),
			$use( 'Workshops and talks', 'Breathwork, aromatherapy and essential oils, mindfulness, wellness talks, book clubs and creative workshops.', 'left', array( 'talks' => 'Wellness talks', 'workshop' => 'Workshops', 'classes' => 'Classes' ) ),
			$use( 'Corporate wellness and team events', 'An offsite, a team workshop or a calmer break from the working day, in the historic centre and easy for everyone to reach.', 'right', array( 'presentation' => 'Presentations', 'retreat' => 'Team retreats' ) ),
			$use( 'Private parties', 'Hen parties, birthdays and small celebrations with a wellness theme.', 'left', array( 'party' => 'Celebrations' ) ),
		) ) ) ),
		zv_sec( array( 'anchor' => 'quote' ), array( zv_b( 'zv/quote' ) ) ),
	);
}

/** Create the page (only when it does not exist yet). Returns its id. */
function zv_seed_space_page() {
	$have = get_page_by_path( ZV_SPACE_SLUG );
	if ( $have ) {
		return (int) $have->ID;
	}
	kses_remove_filters();
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Space Rental',
		'post_name'    => ZV_SPACE_SLUG,
		'post_content' => wp_slash( serialize_blocks( zv_space_blocks() ) ),
	) );
	kses_init();
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	if ( 'demo' !== get_option( 'zv_seeded' ) ) {
		wp_schedule_single_event( time() + 5, 'zv_space_photos' );
	}
	update_post_meta( $id, 'rank_math_title', 'Space Rental in Madrid Centro for Events | ZenVida' );
	update_post_meta( $id, 'rank_math_description', 'Space rental in Madrid Centro: a private 40 m² room for yoga, workshops, team events and small parties, 3 minutes from Puerta del Sol. Ask for your quote.' );
	return (int) $id;
}

/** Add "Space rental" to the footer, after "Group appointments", once. */
function zv_space_menu_link( $page_id ) {
	$menu = get_nav_menu_locations()['footer-3'] ?? 0;
	if ( ! $menu || ! $page_id ) {
		return;
	}
	$items = (array) wp_get_nav_menu_items( $menu );
	$after = 0;
	foreach ( $items as $it ) {
		if ( (int) $it->object_id === (int) $page_id || false !== strpos( (string) $it->url, ZV_SPACE_SLUG ) ) {
			return;
		}
		if ( false !== strpos( (string) $it->url, 'group-appointments' ) ) {
			$after = (int) $it->menu_order;
		}
	}
	$pos = $after ? $after + 1 : count( $items ) + 1;
	foreach ( $items as $it ) {
		if ( (int) $it->menu_order >= $pos ) {
			wp_update_post( array( 'ID' => $it->ID, 'menu_order' => $it->menu_order + 1 ) );
		}
	}
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Space rental', 'menu-item-object' => 'page', 'menu-item-object-id' => $page_id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $pos ) );
}

// Add the page once, on the first request after the update. A fresh install gets it from zv_seed().
add_action( 'init', function () {
	if ( get_option( 'zv_space_setup' ) || ! get_option( 'zv_seeded' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_space_setup', '1' );
	zv_space_menu_link( zv_seed_space_page() );
}, 32 );

/* ----------------------------------------------------------------- photos */

// The photos start on Wix and are copied into the media library in the background, one per run,
// so no visitor waits for them and the page does not depend on the old site.
add_action( 'zv_space_photos', function () {
	$tries = (array) get_option( 'zv_space_photo_tries', array() );
	$page  = get_page_by_path( ZV_SPACE_SLUG );
	if ( ! $page ) {
		return;
	}
	foreach ( array_keys( zv_space_photos() ) as $key ) {
		if ( false === strpos( $page->post_content, zv_space_wix( $key ) ) || ( $tries[ $key ] ?? 0 ) >= 3 ) {
			continue; // copied already, replaced by the editor, or not reachable
		}
		$tries[ $key ] = ( $tries[ $key ] ?? 0 ) + 1;
		update_option( 'zv_space_photo_tries', $tries, false );
		wp_schedule_single_event( time() + 10, 'zv_space_photos' );
		zv_space_copy_photo( $page->ID, $key );
		return;
	}
} );

/** Copy one photo into the media library and use that copy on the page. */
function zv_space_copy_photo( $page_id, $key ) {
	list( $wix, $name, $alt ) = zv_space_photos()[ $key ];
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	// The originals are heavy PNGs; Wix hands them over as JPG.
	$tmp = download_url( 'https://static.wixstatic.com/media/' . $wix . '/v1/fit/w_2000,h_2000,q_88,enc_jpg/' . $name . '.jpg', 30 );
	if ( is_wp_error( $tmp ) ) {
		return false;
	}
	$att = media_handle_sideload( array( 'name' => $name . '.jpg', 'tmp_name' => $tmp ), $page_id, 'Space Rental' );
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		return false;
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	clean_post_cache( $page_id );
	$content = str_replace( zv_space_wix( $key ), wp_get_attachment_url( $att ), get_post( $page_id )->post_content );
	kses_remove_filters();
	wp_update_post( wp_slash( array( 'ID' => $page_id, 'post_content' => $content ) ) );
	kses_init();
	return true;
}
