<?php
/**
 * ZenVida Concept theme.
 *
 * Content model
 *  - Pages are built from ZenVida blocks (inc/blocks.php): every heading, button,
 *    image and list item is editable in the block editor.
 *  - Rituals are a post type with Area and Need taxonomies; prices live in "Ritual details".
 *  - Contact details, opening hours, rating, promo bar and demo mode live in
 *    Appearance → ZenVida settings (inc/settings.php). Menus live in Appearance → Menus.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_VERSION', '1.44.0' );
define( 'ZV_CONCEPTS_URL', 'https://canberkbalcilar.github.io/zenvida-redesign-concept/' );

require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/brand.php';
require_once __DIR__ . '/inc/i18n.php';
require_once __DIR__ . '/inc/translations.php';
require_once __DIR__ . '/inc/media.php';
require_once __DIR__ . '/inc/blocks.php';
require_once __DIR__ . '/inc/seed.php';
require_once __DIR__ . '/inc/admin.php';
require_once __DIR__ . '/inc/popups.php';
require_once __DIR__ . '/inc/events.php';
require_once __DIR__ . '/inc/qr.php';
require_once __DIR__ . '/inc/tickets.php';
require_once __DIR__ . '/inc/tickets-front.php';
require_once __DIR__ . '/inc/tickets-mail.php';
require_once __DIR__ . '/inc/tickets-admin.php';
require_once __DIR__ . '/inc/messages.php';
require_once __DIR__ . '/inc/newsletter.php';
require_once __DIR__ . '/inc/offers.php';
require_once __DIR__ . '/inc/careers.php';
require_once __DIR__ . '/inc/jobs.php';
require_once __DIR__ . '/inc/bodymap.php';
require_once __DIR__ . '/inc/findus.php';
require_once __DIR__ . '/inc/pricing.php';
require_once __DIR__ . '/inc/referral.php';
require_once __DIR__ . '/inc/specials.php';
require_once __DIR__ . '/inc/promos.php';
require_once __DIR__ . '/inc/terms-pages.php';
require_once __DIR__ . '/inc/import.php';
require_once __DIR__ . '/inc/contacts.php';
require_once __DIR__ . '/inc/updater.php';
require_once __DIR__ . '/inc/booking.php';
require_once __DIR__ . '/inc/price-sync.php';
require_once __DIR__ . '/inc/booking-gaps.php';
require_once __DIR__ . '/inc/most-booked.php';
require_once __DIR__ . '/inc/bookings.php';
require_once __DIR__ . '/inc/speed.php';
require_once __DIR__ . '/inc/media-folders.php';
require_once __DIR__ . '/inc/price-codes.php';
require_once __DIR__ . '/inc/greviews.php';
require_once __DIR__ . '/inc/schema.php';
require_once __DIR__ . '/inc/siesta.php';
require_once __DIR__ . '/inc/siesta-editorial.php';
require_once __DIR__ . '/inc/seo-meta.php';
require_once __DIR__ . '/inc/ritual-pages.php';
require_once __DIR__ . '/inc/ritual-about.php';
require_once __DIR__ . '/inc/space.php';
require_once __DIR__ . '/inc/gift-page.php';
require_once __DIR__ . '/inc/giftup.php';
require_once __DIR__ . '/inc/press.php';
require_once __DIR__ . '/inc/about.php';
require_once __DIR__ . '/inc/memberships.php';
require_once __DIR__ . '/inc/packs.php';
require_once __DIR__ . '/inc/wix-events.php';
require_once __DIR__ . '/inc/old-addresses.php';

/* -------------------------------------------------------------------------
 * Theme setup
 * ---------------------------------------------------------------------- */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 400, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_editor_style( array_values( array_filter( array( zv_google_fonts_url(), 'assets/css/zenvida.css', 'assets/css/editor.css' ) ) ) );
	register_nav_menus( array(
		'primary'  => 'Main menu',
		'footer-1' => 'Footer column 1',
		'footer-2' => 'Footer column 2',
		'footer-3' => 'Footer column 3',
		'legal'    => 'Footer legal links',
	) );
} );

add_filter( 'document_title_separator', fn() => '|' );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return $parts; // An SEO plugin manages titles.
	}
	if ( is_post_type_archive( 'ritual' ) ) {
		$parts['title'] = zv_tr( zv_opt( 'seo_rituals' ) );
	} elseif ( is_singular( 'ritual' ) ) {
		$parts['title'] = trim( zv_tr( get_the_title() ) . ' ' . zv_tr( zv_opt( 'seo_ritual_suffix' ) ) );
	} elseif ( is_front_page() ) {
		$parts['title'] = zv_tr( zv_opt( 'seo_home' ) );
	}
	unset( $parts['tagline'] );
	return $parts;
} );
add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return;
	}
	$d = function_exists( 'zv_seo_meta' ) ? zv_seo_meta( 'description' ) : '';
	if ( '' !== $d ) {
		// the page's own Google description (inc/seo-meta.php)
	} elseif ( is_front_page() ) {
		$d = zv_opt( 'seo_home_desc' );
	} elseif ( is_singular( 'ritual' ) ) {
		$d = get_post_meta( get_queried_object_id(), 'zv_desc', true );
	} elseif ( is_post_type_archive( 'ritual' ) ) {
		$d = zv_opt( 'seo_rituals_desc' );
	} elseif ( is_tax( 'area' ) ) {
		$d = term_description();
	}
	if ( $d ) {
		echo '<meta name="description" content="' . esc_attr( zv_tr( wp_strip_all_tags( $d ) ) ) . '">' . "\n";
	}
}, 1 );

/** Questions every ritual starts with (also used by the demo content). */
function zv_basic_faq() {
	return array(
		array( 'Do I need to book?', 'No, walk-ins are welcome. Booking ahead guarantees your time, especially at weekends; a €25 deposit per person (€45 for rituals from €80) secures it and counts towards the price.', true ),
		array( 'What is your cancellation policy?', "Please give at least 4 hours' notice to cancel or reschedule. Appointments cancelled with less notice, or missed, are charged in full." ),
		array( 'Can I come with a friend?', 'Yes, you can relax side by side. Groups of two or more are arranged by our reception team: send us a WhatsApp or call and we will find times for everyone.' ),
	);
}

/** Page sections a new ritual starts with (block editor template). */
function zv_ritual_template() {
	$faq = array_map( fn( $q ) => array( 'zv/faq-item', array( 'question' => $q[0], 'answer' => $q[1], 'open' => ! empty( $q[2] ) ) ), zv_basic_faq() );
	return array(
		array( 'zv/section', array( 'eyebrow' => 'FAQ', 'title' => 'Good to know' ), array( array( 'zv/faq', array(), $faq ) ) ),
		array( 'zv/section', array( 'background' => 'cream', 'anchor' => 'visit', 'eyebrow' => 'Visit us', 'title' => 'A sanctuary in the heart of Madrid', 'text' => "A private, calm studio five minutes' walk from Puerta del Sol." ), array( array( 'zv/visit', array( 'eyebrow' => '', 'title' => '', 'layout' => 'wide' ) ) ) ),
	);
}

/* -------------------------------------------------------------------------
 * Content model: Area + Need taxonomies, Ritual post type.
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	register_taxonomy( 'area', 'ritual', array(
		'labels'            => array( 'name' => 'Areas', 'singular_name' => 'Area', 'menu_name' => 'Areas', 'edit_item' => 'Edit area', 'add_new_item' => 'Add new area', 'update_item' => 'Save area', 'search_items' => 'Search areas', 'back_to_items' => '← Back to areas', 'not_found' => 'No areas yet.' ),
		'public'            => true,
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => false, // Chosen in "Ritual details".
		'meta_box_cb'       => false,
		'rewrite'           => array( 'slug' => 'rituals', 'with_front' => false ),
	) );

	register_taxonomy( 'need', 'ritual', array(
		'labels'             => array( 'name' => 'Needs', 'singular_name' => 'Need', 'menu_name' => 'Needs ("how do you feel")', 'edit_item' => 'Edit need', 'add_new_item' => 'Add new need', 'update_item' => 'Save need', 'search_items' => 'Search needs', 'back_to_items' => '← Back to needs', 'not_found' => 'No needs yet.' ),
		'public'             => true,
		'publicly_queryable' => false,
		'hierarchical'       => true,
		'show_admin_column'  => false,
		'show_in_rest'       => false, // Chosen in "Ritual details".
		'meta_box_cb'        => false,
		'rewrite'            => false,
	) );

	register_post_type( 'ritual', array(
		'labels'        => array(
			'name'          => 'Rituals',
			'singular_name' => 'Ritual',
			'add_new_item'  => 'Add new ritual',
			'edit_item'     => 'Edit ritual',
			'all_items'     => 'All rituals',
		),
		'public'        => true,
		'menu_icon'     => 'dashicons-heart',
		'menu_position' => 5,
		'has_archive'   => 'rituals',
		'show_in_rest'  => true,
		'supports'      => array( 'title', 'editor', 'revisions' ),
		'taxonomies'    => array( 'area', 'need' ),
		'rewrite'       => array( 'slug' => 'rituals/%area%', 'with_front' => false ),
		'template'      => zv_ritual_template(), // New rituals start with an FAQ and "Visit us".
	) );

	add_rewrite_tag( '%area%', '([^/]+)', 'area=' );
} );

// /rituals/%area%/slug/ → the ritual's first Area term.
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'ritual' !== $post->post_type || false === strpos( $link, '%area%' ) ) {
		return $link;
	}
	$terms = get_the_terms( $post, 'area' );
	$slug  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : 'all';
	return str_replace( '%area%', $slug, $link );
}, 10, 2 );

add_action( 'template_redirect', function () {
	// A ritual opened under the wrong area (e.g. /rituals/massage/deluxe-reflexology/) → 301 to its real URL.
	if ( is_singular( 'ritual' ) && get_option( 'permalink_structure' ) ) {
		$req   = get_query_var( 'area' );
		$terms = get_the_terms( get_queried_object(), 'area' );
		if ( $req && $terms && ! is_wp_error( $terms ) && $req !== $terms[0]->slug ) {
			wp_safe_redirect( get_permalink( get_queried_object() ), 301 );
			exit;
		}
	}
	// A ritual switched off in the admin is not shown to visitors.
	if ( is_singular( 'ritual' ) && get_post_meta( get_queried_object_id(), 'zv_hidden', true ) && ! current_user_can( 'edit_post', get_queried_object_id() ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		return;
	}
	// Author archives only list journal posts and reveal user names: send them to the journal.
	if ( is_author() ) {
		wp_safe_redirect( get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/' ), 301 );
		exit;
	}
	// The page that holds the Rituals blocks is shown at /rituals/, not at its own URL.
	$rp = (int) zv_opt( 'rituals_page' );
	if ( $rp && is_page( $rp ) && ! is_preview() ) {
		wp_safe_redirect( zv_rituals_url(), 301 );
		exit;
	}
} );

/* -------------------------------------------------------------------------
 * Rituals filters are #anchors: rewrite links saved in pages as /rituals/?need=x (once).
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	if ( '1' === get_option( 'zv_hash_links' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_hash_links', '1', false );
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private','future') AND (post_content LIKE '%?need=%' OR post_content LIKE '%?area=%' OR post_content LIKE '%?quiz=%')" );
	foreach ( $ids as $id ) {
		$c = (string) get_post_field( 'post_content', $id );
		$n = preg_replace( '#(/rituals/?)\?(?:need|area)=([a-z0-9-]+)#i', '$1#$2', $c );
		$n = preg_replace( '#(/rituals/?)\?quiz=1#i', '$1#quiz', $n );
		if ( $n !== $c ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => $n ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
	}
}, 33 );

/* -------------------------------------------------------------------------
 * Canonical address for pages WordPress gives none (rituals, areas, events, journal),
 * until an SEO plugin takes over. Singular pages already have WordPress's own.
 * ---------------------------------------------------------------------- */
add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || is_singular() || is_search() || is_404() || ! function_exists( 'zv_sd_current_url' ) ) {
		return;
	}
	$url = zv_sd_current_url();
	$pg  = (int) get_query_var( 'paged' );
	if ( $pg > 1 ) {
		$url = trailingslashit( $url ) . 'page/' . $pg . '/';
	}
	echo '<link rel="canonical" href="' . esc_url( zv_sd_url( $url ) ) . '">' . "\n";
}, 5 );

/* -------------------------------------------------------------------------
 * Main menu dropdowns: a small button after a link that has sub-items.
 * ---------------------------------------------------------------------- */
add_filter( 'walker_nav_menu_start_el', function ( $html, $item, $depth, $args ) {
	if ( 0 !== $depth || 'primary' !== ( $args->theme_location ?? '' ) || ! in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		return $html;
	}
	$label = zv__( 'Show submenu: {name}', array( 'name' => zv_tr( wp_strip_all_tags( $item->title ) ) ) );
	return $html . '<button type="button" class="sub-toggle" aria-expanded="false" aria-label="' . esc_attr( $label ) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>';
}, 10, 4 );

/* -------------------------------------------------------------------------
 * Sara's review, December 2026, applied once to a site that is already set up:
 * main menu labels ("About us" reads "About", "Memberships" reads "Membership"), two home page headings
 * and the Spanish for the new texts. A label, heading or translation the team typed differently stays.
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || '1' === get_option( 'zv_review_dec_v' ) ) {
		return;
	}
	update_option( 'zv_review_dec_v', '1', false );
	$new  = array( 'About us' => 'About', 'Memberships' => 'Membership' );
	$menu = get_nav_menu_locations()['primary'] ?? 0;
	foreach ( $menu ? (array) wp_get_nav_menu_items( $menu ) : array() as $it ) {
		$to = $it ? ( $new[ trim( wp_strip_all_tags( $it->title ) ) ] ?? '' ) : '';
		if ( $to ) {
			wp_update_post( wp_slash( array( 'ID' => $it->ID, 'post_title' => $to ) ) );
		}
	}
	update_option( 'zv_tx_menus_v', (string) time(), false );

	// Home page: two section headings, changed only where they still read as they did at the start.
	$home = (int) get_option( 'page_on_front' );
	$post = $home ? get_post( $home ) : null;
	if ( $post ) {
		$content = preg_replace_callback( '~<!-- wp:zv/section (\{.*?\}) -->~', function ( $m ) {
			$at = json_decode( $m[1], true );
			if ( ! is_array( $at ) ) {
				return $m[0];
			}
			$title = (string) ( $at['title'] ?? '' );
			if ( 'Body map' === ( $at['eyebrow'] ?? '' ) && 'Where do you feel it <em>today</em>?' === $title ) {
				unset( $at['eyebrow'] );
				$at['title'] = 'Body Map: Where do you feel it <em>today</em>?';
			} elseif ( 'Or choose by area' === $title ) {
				$at['title'] = 'Choose by area';
			} else {
				return $m[0];
			}
			return '<!-- wp:zv/section ' . serialize_block_attributes( $at ) . ' -->';
		}, $post->post_content );
		if ( is_string( $content ) && $content !== $post->post_content ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $home ) ); // straight to the table: no revision, the page's date stays
			clean_post_cache( $home );
		}
	}

	// Membership price, €55 → €58 a month: the home page card, the Offers page card and its search description.
	$offers = get_page_by_path( 'offers' );
	$swap   = array(
		$home                      => array( '"title":"€55 / month"' => '"title":"€58 / month"' ),
		$offers ? $offers->ID : 0  => array( '"price":"€55 / month"' => '"price":"€58 / month"' ),
	);
	foreach ( $swap as $id => $pairs ) {
		$p   = $id ? get_post( $id ) : null;
		$now = $p ? strtr( $p->post_content, $pairs ) : '';
		if ( $p && $now !== $p->post_content ) {
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => $now ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
	}
	$desc = $offers ? (string) get_post_meta( $offers->ID, 'rank_math_description', true ) : '';
	if ( false !== strpos( $desc, 'a monthly ritual from €55.' ) ) {
		update_post_meta( $offers->ID, 'rank_math_description', wp_slash( str_replace( 'a monthly ritual from €55.', 'a monthly ritual from €58.', $desc ) ) );
	}

	// Ritual pages: the street name leaves the intro under the title; the rest of the sentence stays as it is.
	$street = array(
		' in a private room on Calle de la Cruz, a few minutes'         => ' in a private room a few minutes',
		', the price for two, on Calle de la Cruz near Puerta del Sol.' => ', the price for two, near Puerta del Sol.',
		' in a private room on Calle de la Cruz near Puerta del Sol.'   => ' in a private room near Puerta del Sol.',
		' at our studio on Calle de la Cruz, near Puerta del Sol.'      => ' at our studio near Puerta del Sol.',
	);
	foreach ( get_posts( array( 'post_type' => 'ritual', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		$lead = (string) get_post_meta( $id, 'zv_lead', true );
		$now  = strtr( $lead, $street );
		if ( $now !== $lead ) {
			update_post_meta( $id, 'zv_lead', wp_slash( $now ) );
		}
	}
	// Each ritual gets the photo it has on the current site (they shared their area's photo). Fetched a little later, one by one.
	update_option( 'zv_ritual_photos_todo', array(
		'reflexology'                 => 'b84849_90199fc65ff145fe825bae7b01e1de01~mv2.jpg',
		'swedish-massage'             => 'b84849_860f30336a4a4fdd9508b0bccda0d2d1~mv2.jpg',
		'deep-tissue-massage'         => 'b84849_5b2764a8d23d4deaa9df5c54bf4f8960~mv2.jpg',
		'thai-massage'                => 'b84849_b171441085d3434c8258991a53237047~mv2.jpg',
		'sports-massage'              => 'b84849_7d58b754bed343dfa90feaa9acacdbfd~mv2.jpg',
		'lomi-lomi-massage'           => 'b84849_952fc89a924c43b4b4657a68be426431~mv2.jpg',
		'lymphatic-drainage-massage'  => 'b84849_4e8d66b9b6d145ca963603d3e50950ee~mv2.jpg',
		'combined-massage'            => 'b84849_af1a886ba758405b8489c19e32d7a91f~mv2.jpg',
		'pregnancy-massage'           => 'b84849_a7e932b2846e4cbcb4c680d23632aa01~mv2.jpg',
		'classic-facial-massage'      => 'b84849_18fa73ce6fb64e5d9767e3eea2c87528~mv2.jpg',
		'kobido-facial-massage'       => 'b84849_3d55dc7d02a747aa8145262872ad4e73~mv2.jpg',
		'ritual-levante'              => 'b84849_cef8848b33434ab3b4c5fb856ea0ab04~mv2.png',
	), false );

	// Foot Massage is an in-store promotion, not a ritual on the site: its page becomes a draft (publish it again to bring
	// it back), the promo bar that advertises it is switched off, and the boxes on other pages that point to it go.
	$foot = get_page_by_path( 'foot-massage', OBJECT, 'ritual' );
	if ( $foot && 'publish' === $foot->post_status ) {
		wp_update_post( array( 'ID' => $foot->ID, 'post_status' => 'draft' ) );
	}
	$o = get_option( 'zv_settings', array() );
	if ( is_array( $o ) && '1' === (string) ( $o['promo_show'] ?? '' ) && false !== strpos( (string) ( $o['promo_text'] ?? '' ), 'Foot Massage' ) ) {
		$o['promo_show'] = '0';
		update_option( 'zv_settings', $o );
	}
	$gone = 0;
	$drop = function ( array $blocks ) use ( &$drop, &$gone ) { // keeps each block's position as its key
		$out = array();
		foreach ( $blocks as $i => $b ) {
			$name = $b['blockName'] ?? '';
			$at   = (array) ( $b['attrs'] ?? array() );
			if ( ( 'zv/callout' === $name && false !== strpos( (string) ( $at['text'] ?? '' ), 'Foot Massage' ) )
				|| ( 'zv/compare' === $name && in_array( 'Foot Massage', array( $at['leftTitle'] ?? '', $at['rightTitle'] ?? '' ), true ) ) ) {
				$gone++;
				continue;
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$kept = $drop( $b['innerBlocks'] );
				if ( count( $kept ) !== count( $b['innerBlocks'] ) ) {
					$n                 = -1; // innerContent holds a null where each inner block stands
					$b['innerContent'] = array_values( array_filter( (array) $b['innerContent'], function ( $c ) use ( &$n, $kept ) {
						if ( null !== $c ) {
							return true;
						}
						$n++;
						return isset( $kept[ $n ] );
					} ) );
					$b['innerBlocks']  = array_values( $kept );
					if ( 'zv/section' === $name && ! $kept ) {
						continue; // the section held nothing else
					}
				}
			}
			$out[ $i ] = $b;
		}
		return $out;
	};
	$ids = $GLOBALS['wpdb']->get_col( "SELECT ID FROM {$GLOBALS['wpdb']->posts} WHERE post_type IN ('page','ritual') AND post_status IN ('publish','draft','private') AND post_content LIKE '%Foot Massage%'" );
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p || ( $foot && (int) $id === (int) $foot->ID ) ) {
			continue;
		}
		$gone = 0;
		$now  = array_values( $drop( parse_blocks( $p->post_content ) ) );
		if ( $gone ) {
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => serialize_blocks( $now ) ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
	}
	$feet = get_term_by( 'slug', 'feet-legs', 'area' );
	$desc = $feet ? (string) get_term_meta( $feet->term_id, 'rank_math_description', true ) : '';
	if ( false !== strpos( $desc, ', plus foot massage from {price foot-massage},' ) ) {
		update_term_meta( $feet->term_id, 'rank_math_description', wp_slash( str_replace( ', plus foot massage from {price foot-massage},', ',', $desc ) ) );
	}

	// Card texts in Sara's wording (ritual => old, new): changed where the card still has the old text.
	$cards = array(
		'deluxe-reflexology'           => array( 'Aromatherapy foot spa, reflexology and calf work, plus a neck & shoulder massage.', 'Foot reflexology plus calves, Aromatherapy foot spa with neck, shoulder & back massage.' ),
		'reflexology'                  => array( 'Focused reflexology on the feet, plus the calves, for tired feet and legs.', 'Foot reflexology plus the calves. Quick relief for tired feet and legs.' ),
		'full-body-reset'              => array( 'Facial and scalp massage, a slow full-body massage, then reflexology to finish.', 'Our most indulgent head-to-toe massage experience is a ritual of relaxation & renewal.' ),
		'thai-massage'                 => array( 'Stretching and pressure to release deep tension from sitting and screens.', 'Combines focussed pressure, stretching & natural movements for overall wellbeing.' ),
		'lymphatic-drainage-massage'   => array( 'A gentle, rhythmic massage that leaves your legs feeling lighter.', 'A soothing treatment to stimulate your body’s natural cleansing system & reduce swelling.' ),
		'energy-balance'               => array( 'Full-body massage, meridian work, Reiki and chakra balancing.', 'A gentle full-body massage, meridian work, Reiki & chakra balancing.' ),
		'kobido-facial-massage'        => array( 'A fast, rhythmic Japanese facial massage, hands only, for a face that feels awake.', 'A rhythmic Japanese massage that tones facial muscles for a natural lift.' ),
		'classic-facial-massage'       => array( 'A soft, soothing face and neck massage that leaves you looking rested.', 'Relieves face and neck tension, reduces stress & improves circulation.' ),
	);
	foreach ( $cards as $slug => $c ) {
		$r = get_page_by_path( $slug, OBJECT, 'ritual' );
		if ( $r && trim( (string) get_post_meta( $r->ID, 'zv_desc', true ) ) === $c[0] ) {
			update_post_meta( $r->ID, 'zv_desc', wp_slash( $c[1] ) );
			if ( $r->post_excerpt === $c[0] ) {
				$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_excerpt' => $c[1] ), array( 'ID' => $r->ID ) );
				clean_post_cache( $r->ID );
			}
		}
	}
	// Couples: what the 120-minute and the 60-minute options include, at the end of the intro.
	$r    = get_page_by_path( 'couples-massage', OBJECT, 'ritual' );
	$lead = $r ? (string) get_post_meta( $r->ID, 'zv_lead', true ) : '';
	$end  = 'For partners, friends or family.';
	if ( '' !== $lead && substr( $lead, -strlen( $end ) ) === $end ) {
		update_post_meta( $r->ID, 'zv_lead', wp_slash( $lead . ' *120-minute experience includes both facial massage and reflexology. The 60-minute option is a standard Couples Massage: a Swedish massage in the same room, no extras.' ) );
	}

	// "Couples Massage" is called "Couples Retreat" (the 90 and 120 minute ritual with cava). The page keeps its address.
	// The name changes in the page title and in our texts; search titles, the event and a guest's own words keep theirs.
	$keep   = array( 'Booked the Couples Massage for our anniversary', 'Couples Massage Evening', 'Couples Massage in Madrid', 'standard Couples Massage' );
	$rename = function ( $text ) use ( $keep ) {
		if ( ! is_string( $text ) || false === strpos( $text, 'Couples Massage' ) ) {
			return $text;
		}
		$marks = array_map( fn( $i ) => "\x00$i\x00", array_keys( $keep ) );
		return str_replace( $marks, $keep, str_replace( 'Couples Massage', 'Couples Retreat', str_replace( $keep, $marks, $text ) ) );
	};
	$GLOBALS['zv_couples_rename'] = $rename; // also used for the Spanish texts further down
	$wpdb = $GLOBALS['wpdb'];
	foreach ( $wpdb->get_results( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type IN ('page','ritual') AND post_status IN ('publish','draft','private') AND ( post_title = 'Couples Massage' OR post_content LIKE '%Couples Massage%' )" ) as $row ) {
		$set = array_filter( array(
			'post_title'   => 'Couples Massage' === $row->post_title ? 'Couples Retreat' : null,
			'post_content' => $rename( $row->post_content ) !== $row->post_content ? $rename( $row->post_content ) : null,
		), 'is_string' );
		if ( $set ) {
			$wpdb->update( $wpdb->posts, $set, array( 'ID' => $row->ID ) );
			clean_post_cache( (int) $row->ID );
		}
	}
	foreach ( $wpdb->get_results( "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('zv_highlights','zv_popup','zv_desc') AND meta_value LIKE '%Couples Massage%'" ) as $row ) {
		if ( $rename( $row->meta_value ) !== $row->meta_value ) {
			update_post_meta( (int) $row->post_id, $row->meta_key, wp_slash( $rename( $row->meta_value ) ) );
		}
	}
	$o = get_option( 'zv_settings', array() );
	if ( is_array( $o ) ) {
		$walk = function ( $v ) use ( &$walk, $rename ) {
			return is_array( $v ) ? array_map( $walk, $v ) : $rename( $v );
		};
		$now = $walk( $o );
		if ( $now !== $o ) {
			update_option( 'zv_settings', $now );
		}
	}

	// Membership and Offers pages, see inc/offers.php.
	zv_review_offers_apply();

	// The label under a ritual's title: "groups up to 8" where it still read "groups via our team".
	$o = get_option( 'zv_settings', array() );
	if ( is_array( $o ) && 'Solo, or groups via our team' === ( $o['book_group'] ?? '' ) ) {
		$o['book_group'] = 'Solo, or groups up to 8';
		update_option( 'zv_settings', $o );
	}

	if ( ! function_exists( 'zv_es_ready' ) || ! zv_es_ready() ) {
		return;
	}
	// English => Spanish, written when the text has no Spanish yet (or still has the listed old one).
	// "About" alone was the contact form label ("Sobre"); that label now has its own text, the menu keeps "Sobre nosotros".
	$es = array(
		'About'      => array( 'Sobre nosotros', 'Sobre' ),
		'Membership' => array( 'Membresía' ),
		'Authentically Spanish foot and body massage, three minutes from Puerta del Sol. Walk in, or book online in under a minute.' => array( 'Auténtico masaje español de pies y cuerpo, a tres minutos de la Puerta del Sol. Ven sin cita o reserva online en menos de un minuto.' ),
		'Confirm ritual online with a deposit' => array( 'Confirma tu ritual online con un depósito' ),
		'Body Map: Where do you feel it'       => array( 'Mapa corporal: ¿dónde lo notas' ),
		'Choose by area'                       => array( 'Elige por zona' ),
		'€58 / month'                          => array( '58 € / mes' ),
		'Solo, or groups up to 8'              => array( 'Individual, o en grupos de hasta 8' ),
		'Book online / Walk in'                => array( 'Reserva online / Ven sin cita' ),
	);
	// The ritual intros without the street name and the Offers description with the new price: Spanish from inc/data/es.json.
	$file = __DIR__ . '/inc/data/es.json';
	foreach ( file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array() as $en => $t ) { // phpcs:ignore
		if ( preg_match( '~(in a private room|at our studio|the price for two,) (near Puerta del Sol|a few minutes)|a monthly ritual from €58\.~', (string) $en ) ) {
			$es[ $en ] = array( (string) $t );
		}
	}
	$json = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore
	foreach ( array_merge( zv_review_offers_texts(), zv_specials_texts(), zv_journal_texts() ) as $en ) {
		$en = esc_html( $en ); // as the page prints it
		if ( isset( $json[ $en ] ) ) {
			$es[ $en ] = array( (string) $json[ $en ] );
		}
	}
	// The renamed ritual keeps its Spanish: every translated text with the old name gets a twin with the new one.
	$table = zv_trp()->get_component( 'query' )->get_table_name( ZV_ES );
	$twins = array();
	foreach ( (array) $wpdb->get_results( "SELECT original, translated FROM `$table` WHERE status > 0 AND translated <> '' AND original LIKE '%Couples Massage%'", ARRAY_A ) as $row ) { // phpcs:ignore
		$to = $rename( $row['original'] );
		if ( $to !== $row['original'] ) {
			$twins[ $to ] = $row['translated'];
		}
	}
	if ( $twins ) {
		$ids  = zv_tx_insert( array_keys( $twins ) );
		$done = (array) zv_trp()->get_component( 'query' )->get_existing_translations( array_keys( $twins ), ZV_ES );
		$set  = array();
		foreach ( $ids as $en => $id ) {
			if ( empty( $done[ $en ]->translated ) && isset( $twins[ $en ] ) ) {
				$set[ $id ] = $twins[ $en ];
			}
		}
		zv_tx_write( $set );
	}

	$have  = zv_tr_dictionary();
	$write = array();
	foreach ( $es as $en => $t ) {
		$now = (string) ( $have[ $en ] ?? '' );
		if ( '' === $now || $now === ( $t[1] ?? null ) ) {
			foreach ( zv_tx_insert( array( $en ) ) as $id ) {
				$write[ $id ] = $t[0];
			}
		}
	}
	zv_tx_write( $write );
}, 37 );

/**
 * Ritual photos waiting to be set (zv_ritual_photos_todo: ritual => ZenVida photo id).
 * On a live site the photo is copied into the media library, one per page load in wp-admin or cron,
 * so no visitor waits for it. A ritual whose photo the team already changed keeps theirs.
 */
add_action( 'init', function () {
	$todo = get_option( 'zv_ritual_photos_todo' );
	if ( ! is_array( $todo ) || ! $todo || wp_installing() ) {
		return;
	}
	$live = 'live' === get_option( 'zv_seeded' );
	if ( $live && ( ! ( is_admin() || wp_doing_cron() ) || wp_doing_ajax() || get_transient( 'zv_ritual_photos_wait' ) ) ) {
		return;
	}
	$areas = array( 'b84849_bc97f0d7591f40d3a0dce6cb229264c7~mv2.png', 'b84849_053fa3c0ce6547089bbdce2b11a786e6~mv2.png', 'b84849_a884823698e844ed8db2619d9bece665~mv2.png', 'b84849_f8657f30cf25410c9d3a2c4b899b82f3~mv2.jpg' );
	foreach ( $todo as $slug => $photo ) {
		$map  = (array) get_option( 'zv_local_images', array() );
		$post = get_page_by_path( $slug, OBJECT, 'ritual' );
		$old  = $post ? (string) get_post_meta( $post->ID, 'zv_image', true ) : '';
		$ours = '' === $old; // still the area's photo, as the starter content set it
		foreach ( $areas as $a ) {
			$ours = $ours || false !== strpos( $old, $a ) || ( ! empty( $map[ $a ] ) && $old === $map[ $a ] );
		}
		$new = '';
		if ( $post && $ours ) {
			$new = $live ? ( $map[ $photo ] ?? zv_localize_image( $photo ) ) : zv_img( $photo, 1600, 1000 );
			if ( '' === (string) $new ) {
				set_transient( 'zv_ritual_photos_wait', 1, 15 * MINUTE_IN_SECONDS ); // the download failed: tried again later
				break;
			}
			update_post_meta( $post->ID, 'zv_image', esc_url_raw( $new ) );
		}
		unset( $todo[ $slug ] );
		if ( $live && '' !== $new && empty( $map[ $photo ] ) ) {
			break; // one download per page load
		}
	}
	update_option( 'zv_ritual_photos_todo', $todo, false );
}, 38 );

/* -------------------------------------------------------------------------
 * Front-end assets
 * ---------------------------------------------------------------------- */
/** Snow on the home page: switched on in Site settings and only from 1 December to 6 January. */
function zv_snow_on() {
	$day = wp_date( 'md', null, new DateTimeZone( zv_tz() ) );
	return '1' === (string) zv_opt( 'snow' ) && ( $day >= '1201' || $day <= '0106' );
}

add_action( 'wp_enqueue_scripts', function () {
	foreach ( array( 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ) as $h ) {
		wp_dequeue_style( $h );
	}
	$uri = get_template_directory_uri() . '/assets';
	$ver = fn( $f ) => ZV_VERSION . '.' . filemtime( get_template_directory() . '/assets/' . $f ); // new file = new URL, no stale cache
	if ( zv_google_fonts_url() ) {
		wp_enqueue_style( 'zv-fonts', zv_google_fonts_url(), array(), null );
	}
	wp_enqueue_style( 'zv-site', "$uri/css/zenvida.css", array(), $ver( 'css/zenvida.css' ) );
	wp_enqueue_script( 'zv-site', "$uri/js/site.js", array(), $ver( 'js/site.js' ), true );
	wp_add_inline_script( 'zv-site', 'window.ZV_SITE = ' . wp_json_encode( array( 'hours' => zv_hours(), 'tz' => zv_tz(), 'whatsapp' => preg_replace( '/\D/', '', zv_opt( 'whatsapp' ) ), 'lang' => zv_lang(), 'ajax' => admin_url( 'admin-ajax.php' ), 'booked' => zv_widget_on() ? esc_url_raw( rest_url( 'zv/v1/booking' ) ) : '', 'i18n' => (object) zv_ui_strings( zv_lang() ) ) ) . ';', 'before' );
	if ( is_front_page() && zv_snow_on() ) {
		wp_enqueue_script( 'zv-snow', "$uri/js/snow.js", array(), $ver( 'js/snow.js' ), true );
	}
	if ( is_singular( 'ritual' ) ) {
		wp_enqueue_script( 'zv-single', "$uri/js/single.js", array( 'zv-site' ), $ver( 'js/single.js' ), true );
		wp_add_inline_script( 'zv-single', 'window.ZV_SINGLE = ' . wp_json_encode( zv_tr_row( zv_ritual_data( get_queried_object() ), array( 'name', 'areaName', 'desc' ) ) ) . ';', 'before' );
	}
}, 20 );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

// Editor: data the block previews need, and sidebar styling.
add_action( 'enqueue_block_editor_assets', function () {
	wp_add_inline_script( 'zv-blocks', 'window.ZV_EDITOR = ' . wp_json_encode( array(
		'rating'      => zv_opt( 'rating' ),
		'ratingCount' => zv_opt( 'rating_count' ),
		'footSvg'     => zv_foot_svg(),
		'isotype'     => get_template_directory_uri() . '/assets/brand/isotype.svg',
		'icons'       => array_merge(
			array_combine( $n = array( 'home', 'heart', 'leaf', 'wave', 'moon', 'walk', 'star', 'pin', 'clock', 'award', 'users', 'check', 'arrow' ), array_map( 'zv_icon', $n ) ),
			array_combine( $b = array_keys( zv_brand_icons() ), array_map( fn( $k ) => zv_brand_svg( 'icon-' . $k ), $b ) )
		),
		'jobsUrl'     => admin_url( 'admin.php?page=zv-jobs' ),
		'packsUrl'    => admin_url( 'admin.php?page=zv-packs' ),
		'clubIcons'   => array_map( fn( $k ) => array( $k, zv_mship_icons()[ $k ][0], zv_mship_icon( $k ) ), array_keys( zv_mship_icons() ) ),
		'aboutIcons'  => array_map( fn( $k ) => array( $k, zv_about_icons()[ $k ][0], zv_about_icon( $k ) ), array_keys( zv_about_icons() ) ),
		'img'         => array(
			'hero'     => zv_img( 'b84849_1f76460dcaab4a9d9b293ecf6b206bf4~mv2.jpg', 2000, 1200 ),
			'room'     => zv_img( 'b84849_f89b8ba73adb4a0f9025817ccebf6178~mv2.jpg', 1200, 960 ),
			'roomTall' => zv_img( 'b84849_f89b8ba73adb4a0f9025817ccebf6178~mv2.jpg', 1000, 1250 ),
		),
	) ) . ';', 'before' );
	wp_add_inline_style( 'wp-edit-blocks', '.zv-side-img p{font-size:11px;text-transform:uppercase;font-weight:500;margin:0 0 8px}.zv-side-img img{width:100%;border-radius:6px;margin-bottom:8px;display:block}.zv-side-img{margin-bottom:18px}.zv-note{margin:0 0 16px}' );
	wp_add_inline_script( 'wp-edit-post', "wp.domReady(function(){ wp.data.dispatch('core/preferences').set('core/edit-post','welcomeGuide',false); });" );
} );

/* -------------------------------------------------------------------------
 * Data helpers (shared by blocks, templates and front-end scripts)
 * ---------------------------------------------------------------------- */

/** Parse "60:80, 90:110" into [[60,80],[90,110]]. A missing price becomes null. */
function zv_parse_options( $raw ) {
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) $raw ) ) ) as $pair ) {
		$parts = array_map( 'trim', explode( ':', $pair ) );
		$min   = (int) $parts[0];
		if ( $min > 0 ) {
			$out[] = array( $min, ( isset( $parts[1] ) && '' !== $parts[1] ) ? (int) $parts[1] : null );
		}
	}
	return $out ?: array( array( 60, null ) );
}

function zv_ritual_data( $post ) {
	$post  = get_post( $post );
	$area  = get_the_terms( $post, 'area' );
	$needs = get_the_terms( $post, 'need' );
	$flags = array_values( array_filter( array(
		get_post_meta( $post->ID, 'zv_signature', true ) ? 'sig' : null,
		get_post_meta( $post->ID, 'zv_seasonal', true ) ? 'seas' : null,
		get_post_meta( $post->ID, 'zv_couples', true ) ? 'two' : null,
	) ) );
	return array(
		'id'       => $post->ID,
		'slug'     => $post->post_name,
		'name'     => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ), // plain text; escaped where printed
		'area'     => ( $area && ! is_wp_error( $area ) ) ? $area[0]->slug : '',
		'areaName' => ( $area && ! is_wp_error( $area ) ) ? $area[0]->name : '',
		'desc'     => (string) get_post_meta( $post->ID, 'zv_desc', true ),
		'opts'     => zv_parse_options( get_post_meta( $post->ID, 'zv_options', true ) ),
		'needs'    => ( $needs && ! is_wp_error( $needs ) ) ? wp_list_pluck( $needs, 'slug' ) : array(),
		'flags'    => $flags,
		'pop'      => (int) get_post_meta( $post->ID, 'zv_popularity', true ),
		'hint'     => (string) get_post_meta( $post->ID, 'zv_list_hint', true ), // extra words for short lists, e.g. "for Relaxing"
		'deposit'  => '' !== (string) get_post_meta( $post->ID, 'zv_deposit', true ) ? (int) get_post_meta( $post->ID, 'zv_deposit', true ) : null, // null = standard rule
		'baths'    => (bool) get_post_meta( $post->ID, 'zv_baths', true ),
		'hidden'   => (bool) get_post_meta( $post->ID, 'zv_hidden', true ),
		'url'      => get_permalink( $post ),
	);
}

/** Terms of a taxonomy by their "Position" field (terms without one go last). */
function zv_terms_ordered( $tax ) {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$pos = fn( $t ) => metadata_exists( 'term', $t->term_id, 'zv_order' ) ? (int) get_term_meta( $t->term_id, 'zv_order', true ) : PHP_INT_MAX;
	usort( $terms, fn( $a, $b ) => $pos( $a ) <=> $pos( $b ) ?: strcmp( $a->name, $b->name ) );
	return $terms;
}

function zv_areas() {
	$out = array();
	foreach ( zv_terms_ordered( 'area' ) as $t ) {
		$out[ $t->slug ] = array(
			'name'  => $t->name,
			'c'     => get_term_meta( $t->term_id, 'zv_color', true ) ?: '#B0956A',
			'img'   => get_term_meta( $t->term_id, 'zv_image', true ) ?: null,
			'imgSet' => ( $zv_i = get_term_meta( $t->term_id, 'zv_image', true ) ) ? zv_image_set( $zv_i )[1] : '',
			'intro' => $t->description,
			'long'  => (string) get_term_meta( $t->term_id, 'zv_long', true ),
			'url'   => get_term_link( $t ),
		);
	}
	return $out;
}

function zv_needs() {
	$out = array();
	foreach ( zv_terms_ordered( 'need' ) as $t ) {
		$out[ $t->slug ] = $t->name;
	}
	return $out;
}

function zv_all_rituals() {
	static $cache = null;
	if ( null === $cache ) {
		$posts = get_posts( array( 'post_type' => 'ritual', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		$cache = array_values( array_filter( array_map( 'zv_ritual_data', $posts ), fn( $r ) => ! $r['hidden'] ) );
	}
	return $cache;
}

function zv_archive_data() {
	$initial = is_tax( 'area' ) ? get_queried_object()->slug : 'all';
	return array(
		'areas'       => zv_areas(),
		'needs'       => zv_needs(),
		'rituals'     => zv_all_rituals(),
		'initialArea' => $initial,
		'quiz'        => array_map( fn( $q ) => array( 'q' => $q['q'], 'o' => array_map( fn( $a ) => array( $a[2], $a[0], $a[1] ), $q['a'] ) ), zv_quiz() ),
	);
}

/** Logo: the uploaded one (Customize → Site Identity), otherwise the ZenVida primary logo (brand SVG). */
function zv_logo( $tone = 'dark' ) {
	$id = (int) get_theme_mod( 'custom_logo' );
	echo '<a class="logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . ' home">';
	if ( $id ) {
		echo wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'logo-img', 'alt' => get_bloginfo( 'name' ) ) );
	} else {
		echo '<img class="logo-brand" src="' . esc_url( get_template_directory_uri() . '/assets/brand/logo-primary-' . ( 'ivory' === $tone ? 'ivory' : 'dark' ) . '.svg' ) . '" width="150" height="37" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
	}
	echo '</a>';
}

/**
 * Deposit per person (Reservations Policy): €25, or €45 for services of €80 or more (as in the booking system).
 * A ritual can set its own amount in "Ritual details".
 */
function zv_deposit( $price, $custom = null ) {
	if ( null !== $custom ) {
		return (int) $custom;
	}
	return ( null !== $price && (int) $price >= 80 ) ? 45 : 25;
}

function zv_eur( $n ) {
	return null === $n ? 'Price at studio' : '€' . $n;
}

/** Server-rendered ritual card. Mirrors card() in assets/js/listing.js. */
function zv_card_html( $r, $areas, $needs ) {
	$a      = $areas[ $r['area'] ] ?? array( 'name' => '', 'c' => '#999' );
	$o      = $r['opts'][0];
	$badges = ( in_array( 'sig', $r['flags'], true ) ? '<span class="badge sig">Signature</span>' : '' )
		. ( in_array( 'seas', $r['flags'], true ) ? '<span class="badge seas">Seasonal</span>' : '' );
	$need   = implode( '', array_map( fn( $n ) => '<span>' . esc_html( $needs[ $n ] ?? $n ) . '</span>', $r['needs'] ) );
	if ( count( $r['opts'] ) > 1 ) {
		$opts = '';
		foreach ( $r['opts'] as $j => $op ) {
			$opts .= sprintf( '<button class="opt" data-slug="%s" data-i="%d" aria-pressed="%s"><b>%d min</b><small>%s</small></button>', esc_attr( $r['slug'] ), $j, 0 === $j ? 'true' : 'false', $op[0], esc_html( zv_eur( $op[1] ) ) );
		}
	} else {
		$opts = sprintf( '<span class="opt" style="cursor:default"><b>%d min</b><small>%s</small></span>', $o[0], esc_html( zv_eur( $o[1] ) ) );
	}
	return sprintf(
		'<article class="card" style="--c:%1$s"><div class="ctop"><span class="area-dot">%2$s</span>%3$s</div><h3>%4$s</h3><p>%5$s</p><div class="needs">%6$s</div><div class="opts" role="group" aria-label="Duration">%7$s</div><div class="cfoot"><a href="%8$s">Details</a><button class="btn btn-dark" data-book="%9$s" data-i="0">Book%10$s</button></div></article>',
		esc_attr( $a['c'] ), esc_html( $a['name'] ), $badges, esc_html( $r['name'] ), esc_html( $r['desc'] ), $need, $opts,
		esc_url( $r['url'] ), esc_attr( $r['slug'] ), $o[1] ? ' · €' . $o[1] : ''
	);
}

/** Render a page's blocks (used for the Rituals page shown at /rituals/). */
function zv_render_page_content( $page_id ) {
	$page = $page_id ? get_post( $page_id ) : null;
	if ( ! $page ) {
		return '';
	}
	return apply_filters( 'the_content', $page->post_content ); // phpcs:ignore
}

// Admin list: same order as the site, with a price column.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'ritual' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order' );
		$q->set( 'order', 'ASC' );
	}
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_post_type_archive( 'ritual' ) || $q->is_tax( 'area' ) ) ) {
		$q->set( 'posts_per_page', -1 );
	}
} );

/* -------------------------------------------------------------------------
 * Rituals and events switched off in the admin: out of search, feeds and sitemaps too.
 * ---------------------------------------------------------------------- */
function zv_hidden_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = get_posts( array( 'post_type' => array( 'ritual', 'zv_event' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'zv_hidden', 'meta_value' => '1', 'suppress_filters' => false ) );
	}
	return $ids;
}
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_search() || $q->is_feed() ) ) {
		$exclude = zv_hidden_ids();
		if ( (int) zv_opt( 'rituals_page' ) ) {
			$exclude[] = (int) zv_opt( 'rituals_page' ); // helper page, shown at /rituals/
		}
		if ( $exclude ) {
			$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), $exclude ) );
		}
	}
} );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	if ( in_array( $type, array( 'ritual', 'zv_event' ), true ) && zv_hidden_ids() ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), zv_hidden_ids() );
	}
	return $args;
}, 10, 2 );
// Yoast SEO sitemaps.
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', fn( $ids ) => array_merge( (array) $ids, zv_hidden_ids(), array_filter( array( (int) zv_opt( 'rituals_page' ) ) ) ) );

/* -------------------------------------------------------------------------
 * Sitemap: no user list, no helper page that only redirects to /rituals/.
 * ---------------------------------------------------------------------- */
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	if ( 'page' === $type && (int) zv_opt( 'rituals_page' ) ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), array( (int) zv_opt( 'rituals_page' ) ) );
	}
	return $args;
}, 10, 2 );
