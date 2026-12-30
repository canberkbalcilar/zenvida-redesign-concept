<?php
/**
 * Translations (wp-admin): every text of the site, English and Spanish side by side.
 *
 * Where the texts come from:
 * - The screen opens each Spanish page in TranslatePress's preview, where every text carries its
 *   number in the TranslatePress dictionary. What is found is kept in the option zv_tx_index, so
 *   the next visit only reads pages that changed.
 * - Texts the theme translates itself (quiz, booking card, Google titles) are reported by zv_tr().
 * - Buttons and form messages are in inc/data/es-ui.json; changes to them are in the option zv_ui_texts.
 * Spanish is saved in the TranslatePress dictionary, so "Translate Page" on the site shows the same.
 *
 * English can be changed here for short names: menu labels, the header button, the promo bar,
 * ritual / event / journal titles, buttons and forms. The Spanish moves along with the new name.
 * Long page texts are edited on the page itself.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZV_TX_CAP = 'edit_others_posts'; // Editors and administrators

/** Site settings whose English can be changed on this screen. */
const ZV_TX_OPTS = array( 'header_label', 'footer_about' );

add_action( 'admin_menu', function () {
	add_menu_page( 'Translations', 'Translations', ZV_TX_CAP, 'zv-translations', 'zv_tx_page', 'dashicons-translation', 4 );
} );

/* ------------------------------------------------- texts the theme translates itself */

// While this screen reads a page, zv_tr() reports what it translated.
add_action( 'template_redirect', function () {
	if ( 'preview' !== ( $_GET['trp-edit-translation'] ?? '' ) || ! isset( $_GET['zv_tx'] ) || ! current_user_can( ZV_TX_CAP ) ) { // phpcs:ignore
		return;
	}
	$used = array();
	add_action( 'zv_tr_used', function ( $s ) use ( &$used ) {
		$used[ zv_tr_norm( $s ) ] = true;
	} );
	add_action( 'wp_footer', function () use ( &$used ) {
		echo '<script type="application/json" id="zv-tx-used">' . wp_json_encode( array_map( 'strval', array_keys( $used ) ), JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
	}, 999 );
}, 1 );

/* ------------------------------------------------------------------- dictionary */

/** False for what nobody translates: numbers, prices, stars, "IV.", addresses on the internet. */
function zv_tx_is_text( $s ) {
	return (bool) preg_match( '/\p{L}{2}/u', $s ) && ! preg_match( '~^(https?://\S+|[^\s@]+@[^\s@]+|[\d\s.,:€%+-]+(min|h|am|pm)?|[ivx]+\.?)$~iu', $s );
}

/**
 * The whole dictionary. The same text can be stored more than once ("&amp;" and "&#038;"),
 * so rows are grouped by how they read: one line on the screen, saved to all of them.
 */
function zv_tx_dict( $fresh = false ) {
	static $d = null;
	if ( null !== $d && ! $fresh ) {
		return $d;
	}
	global $wpdb;
	$table = zv_trp()->get_component( 'query' )->get_table_name( ZV_ES );
	$d     = array( 'rows' => array(), 'gid' => array(), 'norm' => array(), 'es' => array() );
	foreach ( (array) $wpdb->get_results( "SELECT id, original, translated, status FROM `$table` ORDER BY id", ARRAY_A ) as $r ) { // phpcs:ignore
		$n = zv_tr_norm( $r['original'] );
		if ( '' === $n ) {
			continue;
		}
		$id = (int) $r['id'];
		$g  = $d['norm'][ $n ] ?? ( $d['norm'][ $n ] = $id );
		$es = (int) $r['status'] > 0 ? zv_tx_plain( $r['translated'] ) : '';

		$d['gid'][ $id ]    = $g;
		$d['rows'][ $g ]    = $d['rows'][ $g ] ?? array( 'en' => zv_tx_plain( $r['original'] ), 'es' => '', 'ids' => array() );
		$d['rows'][ $g ]['ids'][ $id ] = $r['original'];
		if ( '' !== $es ) {
			$d['rows'][ $g ]['es']        = $es;
			$d['es'][ zv_tr_norm( $es ) ] = true;
		}
	}
	return $d;
}

/** A stored text as people read it: no tags, no "&amp;". */
function zv_tx_plain( $s ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/** A typed text as it is stored. A ritual name inside a longer text keeps TranslatePress's marker. */
function zv_tx_stored( $es, $original, $old ) {
	$out = htmlspecialchars( $es, ENT_NOQUOTES, 'UTF-8' );
	if ( preg_match( '~<trp-post-container[^>]*>~', $original, $open ) && preg_match( '~<trp-post-container[^>]*>(.*?)</trp-post-container>~s', (string) $old, $m ) && '' !== $m[1] ) {
		$at = strpos( $out, $m[1] );
		if ( false !== $at ) {
			$out = substr_replace( $out, $open[0] . $m[1] . '</trp-post-container>', $at, strlen( $m[1] ) );
		}
	}
	return $out;
}

/** Write Spanish for dictionary rows: id => text as stored ('' = not translated). */
function zv_tx_write( $set ) {
	if ( ! $set ) {
		return;
	}
	$rows = array();
	foreach ( $set as $id => $es ) {
		$rows[] = array( 'id' => (int) $id, 'translated' => $es, 'status' => '' === $es ? 0 : 2 );
	}
	zv_trp()->get_component( 'query' )->update_strings( $rows, ZV_ES, array( 'id', 'translated', 'status' ) );
}

/** The ways one plain text can stand in the page source. */
function zv_tx_forms( $plain ) {
	$t = wptexturize( $plain );
	return array_values( array_unique( array(
		$plain,
		esc_html( $plain ),
		esc_html( $t ),
		str_replace( '&amp;', '&#038;', esc_html( $t ) ),
	) ) );
}

/** Add texts to the dictionary (those already there are kept). Returns original => row id. */
function zv_tx_insert( $originals ) {
	$originals = array_values( array_unique( array_filter( $originals, 'strlen' ) ) );
	if ( ! $originals ) {
		return array();
	}
	$q   = zv_trp()->get_component( 'query' );
	$ids = (array) $q->get_string_ids( $originals, ZV_ES );
	$new = array_values( array_diff( $originals, array_keys( $ids ) ) );
	if ( $new ) {
		$q->insert_strings( $new, ZV_ES );
		$ids = (array) $q->get_string_ids( $originals, ZV_ES );
	}
	return array_map( fn( $r ) => (int) $r->id, $ids );
}

/**
 * Spanish for a text that only differs in its numbers from one that is translated:
 * "Book · €60" => "Reservar · 60 €" gives "Book · €70" => "Reservar · 70 €". Null when unsure.
 */
function zv_tx_by_numbers( $en ) {
	static $known = null;
	if ( preg_match( '/^(.+) · (\d+) min · €(\d+)$/u', $en, $m ) ) { // a ritual in a list to choose from
		$dict = zv_tx_dict();
		$name = $dict['rows'][ $dict['norm'][ zv_tr_norm( $m[1] ) ] ?? 0 ]['es'] ?? '';
		if ( '' !== $name ) {
			return $name . ' · ' . $m[2] . ' min · ' . $m[3] . ' €';
		}
	}
	$num  = '/\d+(?:[.,]\d+)*/';
	$mask = fn( $t ) => preg_replace( $num, '#', zv_tr_norm( $t ) );
	if ( ! preg_match( $num, $en ) ) {
		return null;
	}
	if ( null === $known ) {
		$known = array();
		foreach ( zv_tx_dict()['rows'] as $row ) {
			if ( '' !== $row['es'] && $row['es'] !== $row['en'] && preg_match( $num, $row['en'] ) ) {
				$known[ $mask( $row['en'] ) ][] = $row;
			}
		}
	}
	preg_match_all( $num, zv_tr_norm( $en ), $new );
	foreach ( $known[ $mask( $en ) ] ?? array() as $row ) {
		preg_match_all( $num, zv_tr_norm( $row['en'] ), $old );
		preg_match_all( $num, $row['es'], $es );
		if ( $old[0] === $es[0] ) { // same numbers, same order
			$i = 0;
			return preg_replace_callback( $num, function () use ( &$i, $new ) {
				return $new[0][ $i++ ];
			}, $row['es'] );
		}
		$a = $old[0];
		$b = $es[0];
		sort( $a );
		sort( $b );
		if ( $a !== $b || count( array_unique( $a ) ) !== count( $a ) ) {
			continue; // other numbers in the Spanish, or the same number twice
		}
		$map = array_combine( $old[0], $new[0] );
		return preg_replace_callback( $num, fn( $m ) => $map[ $m[0] ], $row['es'] );
	}
	return null;
}

/* --------------------------------------------------------------------- sections */

/** Every page the screen reads: id => name, group, address, edit link and its own names. */
function zv_tx_sections() {
	$out   = array();
	$front = (int) get_option( 'page_on_front' );
	$blog  = (int) get_option( 'page_for_posts' );
	$opts  = md5( (string) wp_json_encode( get_option( 'zv_settings' ) ) );
	$menus = (string) get_option( 'zv_tx_menus_v', '' );
	$add   = function ( $id, $group, $name, $url, $edit, $stamp, $hints = array(), $post = 0 ) use ( &$out ) {
		$out[ $id ] = array(
			'id'    => $id,
			'group' => $group,
			'name'  => html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ),
			'url'   => $url,
			'edit'  => (string) $edit,
			'stamp' => md5( ZV_VERSION . '|' . $stamp . zv_prices_stamp() ), // a new price changes texts on any page
			'hints' => array_filter( array_map( 'trim', array_map( 'zv_prices_fill', $hints ) ), 'strlen' ),
			'post'  => $post,
		);
	};
	$seo = fn( $id, $get ) => array( 'Google title' => (string) $get( $id, 'rank_math_title', true ), 'Google description' => (string) $get( $id, 'rank_math_description', true ) );

	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	usort( $pages, fn( $a, $b ) => ( $b->ID === $front ) <=> ( $a->ID === $front ) ?: strcasecmp( $a->post_title, $b->post_title ) );
	$rit  = (int) zv_opt( 'rituals_page' );
	$jobs = function_exists( 'zv_jobs_page_id' ) ? zv_jobs_page_id() : 0; // its jobs come from Jobs in wp-admin
	$packs = function_exists( 'zv_packs_page_id' ) ? zv_packs_page_id() : 0; // and its packs from Packs
	foreach ( $pages as $p ) {
		if ( $p->ID === $rit || post_password_required( $p ) ) {
			continue; // shown on /rituals/
		}
		$home = $p->ID === $front;
		$add( 'p' . $p->ID, 'Pages', $home ? 'Home' : $p->post_title, $home ? home_url( '/' ) : get_permalink( $p ), get_edit_post_link( $p->ID, 'raw' ), $p->post_modified_gmt . ( $home ? $opts . $menus : '' ) . ( $p->ID === $blog ? 'blog' : '' ) . ( $p->ID === $jobs ? md5( wp_json_encode( get_option( 'zv_jobs' ) ) ) : '' ) . ( $p->ID === $packs ? md5( wp_json_encode( get_option( 'zv_packs' ) ) ) : '' ), $seo( $p->ID, 'get_post_meta' ) );
	}

	$rp = $rit ? get_post( $rit ) : null;
	$add( 'rituals', 'Rituals', 'All rituals page', get_post_type_archive_link( 'ritual' ), $rit ? get_edit_post_link( $rit, 'raw' ) : '', ( $rp ? $rp->post_modified_gmt : '' ) . $opts, array( 'Google title' => zv_opt( 'seo_rituals' ), 'Google description' => zv_opt( 'seo_rituals_desc' ) ) );
	foreach ( zv_terms_ordered( 'area' ) as $t ) {
		$add( 't' . $t->term_id, 'Rituals', 'Category: ' . $t->name, get_term_link( $t ), get_edit_term_link( $t, 'area' ), $t->name . $t->description . wp_json_encode( get_term_meta( $t->term_id ) ), $seo( $t->term_id, 'get_term_meta' ) );
	}
	foreach ( array( 'ritual' => 'Rituals', 'zv_event' => 'Events', 'post' => 'Journal' ) as $type => $group ) {
		if ( 'zv_event' === $type ) {
			$add( 'events', $group, 'All events page', get_post_type_archive_link( 'zv_event' ), admin_url( 'edit.php?post_type=zv_event&page=zv-events-page' ), $opts, array( 'Google title' => zv_opt( 'seo_events_title' ), 'Google description' => zv_opt( 'seo_events_desc' ) ) );
		}
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$h = array( 'Name' => get_the_title( $p ) ) + ( 'ritual' === $type ? array( 'Short description' => (string) get_post_meta( $p->ID, 'zv_desc', true ) ) : array() ) + $seo( $p->ID, 'get_post_meta' );
			$add( 'p' . $p->ID, $group, get_the_title( $p ), get_permalink( $p ), get_edit_post_link( $p->ID, 'raw' ), $p->post_modified_gmt, $h, $p->ID );
		}
	}
	$conv = zv_trp()->get_component( 'url_converter' );
	foreach ( $out as $id => $s ) {
		if ( ! is_string( $s['url'] ) || '' === $s['url'] ) {
			unset( $out[ $id ] );
			continue;
		}
		$out[ $id ]['en']  = $s['url'];
		$out[ $id ]['url'] = $conv->get_url_for_language( ZV_ES, $s['url'], '' );
	}
	return $out;
}

// Menus have no "changed" date of their own.
foreach ( array( 'wp_update_nav_menu', 'wp_delete_nav_menu' ) as $zv_h ) {
	add_action( $zv_h, fn() => update_option( 'zv_tx_menus_v', (string) time(), false ) );
}
unset( $zv_h );

/** Short English texts that can be changed here: how it reads => where it is kept. */
function zv_tx_sources() {
	$out = array();
	foreach ( array_unique( array_filter( get_nav_menu_locations() ) ) as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $it ) {
			if ( $it ) {
				$out[ zv_tr_norm( $it->title ) ]['menu'][] = (int) $it->ID;
			}
		}
	}
	foreach ( ZV_TX_OPTS as $k ) {
		$out[ zv_tr_norm( zv_prices_fill( (string) zv_opt( $k ) ) ) ]['opt'][] = $k;
	}
	foreach ( zv_promos() as $p ) { // Site settings → Promo bar
		foreach ( array( 'title', 'text', 'btn' ) as $k ) {
			$out[ zv_tr_norm( zv_prices_fill( $p[ $k ] ) ) ]['promo'][] = array( $p['id'], $k );
		}
	}
	unset( $out[''] );
	return $out;
}

/** Where each button or form text is used, from the theme's files (kept until the next version). */
function zv_tx_ui_where() {
	$c = get_transient( 'zv_tx_where' );
	if ( is_array( $c ) && ( $c['v'] ?? '' ) === ZV_VERSION ) {
		return $c['w'];
	}
	$files = array(
		'Booking card'  => array( 'assets/js/single.js', 'inc/booking.php', 'single-ritual.php' ),
		'Gift cards'    => array( 'inc/offers.php', 'inc/giftup.php', 'inc/gift-page.php' ),
		'Form'          => array( 'assets/js/forms.js', 'inc/messages.php', 'inc/referral.php' ),
		'Rituals list'  => array( 'assets/js/listing.js' ),
		'Body map'      => array( 'assets/js/bodymap.js', 'inc/bodymap.php' ),
		'Siesta Club'   => array( 'inc/siesta.php', 'inc/siesta-editorial.php', 'assets/js/club.js' ),
		'Memberships'   => array( 'inc/memberships.php' ),
		'Packs'         => array( 'inc/packs.php' ),
		'Reviews'       => array( 'inc/greviews.php' ),
		'Search'        => array( 'search.php' ),
		'Every page'    => array( 'assets/js/site.js', 'inc/i18n.php', 'functions.php', 'inc/findus.php' ),
		'Events'        => array( 'inc/events.php' ),
	);
	$src = array();
	foreach ( $files as $label => $list ) {
		$src[ $label ] = '';
		foreach ( $list as $f ) {
			$f              = get_template_directory() . '/' . $f;
			$src[ $label ] .= file_exists( $f ) ? (string) file_get_contents( $f ) : ''; // phpcs:ignore
		}
	}
	$w = array();
	foreach ( array_keys( zv_ui_defaults() ) as $key ) {
		$w[ $key ] = 'Other';
		foreach ( $src as $label => $code ) {
			foreach ( array( "'" . $key . "'", '"' . $key . '"', "'" . addcslashes( $key, "'" ) . "'" ) as $needle ) {
				if ( false !== strpos( $code, $needle ) ) {
					$w[ $key ] = $label;
					break 2;
				}
			}
		}
	}
	set_transient( 'zv_tx_where', array( 'v' => ZV_VERSION, 'w' => $w ), MONTH_IN_SECONDS );
	return $w;
}

/* ----------------------------------------------------------------- data for the screen */

function zv_tx_data() {
	$dict     = zv_tx_dict( true );
	$sections = zv_tx_sections();
	$index    = (array) get_option( 'zv_tx_index', array() );
	$reviewed = (array) get_option( 'zv_tx_reviewed', array() );
	$texts    = array();
	$list     = array();
	$sources  = zv_tx_sources();
	$can      = array();
	foreach ( $sources as $n => $src ) {
		if ( isset( $dict['norm'][ $n ] ) ) {
			$can[ $dict['norm'][ $n ] ] = 1;
		}
	}
	foreach ( $sections as $id => $s ) {
		$items = array();
		$seen  = array();
		$kinds = array();
		foreach ( $s['hints'] as $kind => $text ) {
			$g = $dict['norm'][ zv_tr_norm( $text ) ] ?? 0;
			if ( $g && ! isset( $kinds[ $g ] ) ) {
				$kinds[ $g ] = $kind;
				$texts[ $g ] = array( $dict['rows'][ $g ]['en'], $dict['rows'][ $g ]['es'] ); // also before the page is read again
			}
		}
		foreach ( (array) ( $index[ $id ]['items'] ?? array() ) as $it ) {
			$g = $dict['gid'][ (int) $it[0] ] ?? 0;
			if ( ! $g || isset( $seen[ $g . $it[2] ] ) || ! zv_tx_is_text( $dict['rows'][ $g ]['en'] ) ) {
				continue;
			}
			$row = $dict['rows'][ $g ];
			if ( '' === $row['es'] && isset( $dict['es'][ zv_tr_norm( $row['en'] ) ] ) ) {
				continue; // printed in Spanish by the theme already
			}
			$seen[ $g . $it[2] ] = true;
			$texts[ $g ]         = array( $row['en'], $row['es'] );
			$items[]             = array( $g, $kinds[ $g ] ?? $it[1], $it[2] );
		}
		$list[] = array(
			'id'       => $id,
			'group'    => $s['group'],
			'name'     => $s['name'],
			'url'      => $s['url'],
			'enUrl'    => $s['en'],
			'edit'     => $s['edit'],
			'own'      => $s['post'] ? array_keys( array_filter( $kinds, fn( $k ) => in_array( $k, array( 'Name', 'Short description' ), true ) ) ) : array(),
			'title'    => $s['post'] ? (int) array_search( 'Name', $kinds, true ) : 0,
			'items'    => $items,
			'stale'    => ( $index[ $id ]['stamp'] ?? '' ) !== $s['stamp'],
			'reviewed' => isset( $reviewed[ $id ] ) ? zv_tx_reviewed_label( $reviewed[ $id ] ) : '',
		);
	}
	$ui   = array();
	$over = (array) get_option( 'zv_ui_texts', array() );
	$where = zv_tx_ui_where();
	foreach ( zv_ui_defaults() as $key => $es ) {
		$ui[] = array( $key, ( $over[ $key ]['en'] ?? '' ) ?: $key, ( $over[ $key ]['es'] ?? '' ) ?: $es, $where[ $key ] ?? 'Other' );
	}
	$fixed = array();
	foreach ( array( 'frame', 'ui', 'common' ) as $k ) {
		$fixed[ $k ] = isset( $reviewed[ $k ] ) ? zv_tx_reviewed_label( $reviewed[ $k ] ) : '';
	}
	return array(
		'sections' => $list,
		'texts'    => (object) $texts,
		'en'       => (object) $can,
		'ui'       => $ui,
		'reviewed' => $fixed,
		'settings' => current_user_can( 'edit_theme_options' ) ? admin_url( 'admin.php?page=zv-settings' ) : '',
	);
}

function zv_tx_reviewed_label( $r ) {
	return 'Reviewed by ' . $r['by'] . ', ' . wp_date( 'j M Y', (int) $r['at'] );
}

/* ------------------------------------------------------------------------ requests */

function zv_tx_request() {
	check_ajax_referer( 'zv_tx', 'nonce' );
	if ( ! current_user_can( ZV_TX_CAP ) ) {
		wp_send_json_error( array( 'message' => 'You are not allowed to change translations.' ), 403 );
	}
	if ( ! zv_es_ready() ) {
		wp_send_json_error( array( 'message' => 'TranslatePress is not active.' ) );
	}
	$data = json_decode( (string) wp_unslash( $_POST['data'] ?? '' ), true ); // phpcs:ignore -- each value is cleaned where it is used
	return is_array( $data ) ? $data : array();
}

add_action( 'wp_ajax_zv_tx_data', function () {
	zv_tx_request();
	wp_send_json_success( zv_tx_data() );
} );

// What was found on one page: [ row id or text, kind, 'm' page / 'f' header, footer, popup ].
add_action( 'wp_ajax_zv_tx_index', function () {
	$in = zv_tx_request();
	$id = (string) ( $in['section'] ?? '' );
	$s  = zv_tx_sections()[ $id ] ?? null;
	if ( ! $s ) {
		wp_send_json_error( array( 'message' => 'This page no longer exists.' ) );
	}
	$dict  = zv_tx_dict();
	$items = array();
	$add   = array();
	$raw   = array_slice( (array) ( $in['items'] ?? array() ), 0, 1500 );
	foreach ( $s['hints'] as $kind => $text ) {
		$raw[] = array( $text, $kind, 'm' );
	}
	foreach ( $raw as $it ) {
		$kind = sanitize_text_field( (string) ( $it[1] ?? '' ) );
		$area = 'f' === ( $it[2] ?? '' ) ? 'f' : 'm';
		if ( is_int( $it[0] ?? null ) ) {
			if ( isset( $dict['gid'][ $it[0] ] ) ) {
				$items[] = array( $it[0], $kind, $area );
			}
			continue;
		}
		$text = zv_tx_plain( $it[0] ?? '' );
		$n    = zv_tr_norm( $text );
		if ( ! zv_tx_is_text( $text ) || isset( $dict['es'][ $n ] ) && ! isset( $dict['norm'][ $n ] ) ) {
			continue;
		}
		if ( isset( $dict['norm'][ $n ] ) ) {
			$items[] = array( $dict['norm'][ $n ], $kind, $area );
		} else {
			$add[ $text ] = array( $kind, $area );
		}
	}
	foreach ( zv_tx_insert( array_map( 'strval', array_keys( $add ) ) ) as $text => $row ) {
		$items[] = array( $row, $add[ $text ][0], $add[ $text ][1] );
	}
	// Prices and other numbers change; the words around them are already translated.
	$dict  = zv_tx_dict( true );
	$write = array();
	$gaps  = array();
	foreach ( $items as $it ) {
		$row = $dict['rows'][ $dict['gid'][ $it[0] ] ?? 0 ] ?? null;
		if ( ! $row || '' !== $row['es'] || ! zv_tx_is_text( $row['en'] ) ) {
			continue;
		}
		$es = zv_tx_by_numbers( $row['en'] );
		if ( null === $es ) {
			$gaps[ $it[0] ] = $row['en'];
			continue;
		}
		foreach ( array_keys( $row['ids'] ) as $row_id ) {
			$write[ $row_id ] = htmlspecialchars( $es, ENT_NOQUOTES, 'UTF-8' );
		}
	}
	zv_tx_write( $write );
	$index        = (array) get_option( 'zv_tx_index', array() );
	$index[ $id ] = array( 'stamp' => $s['stamp'], 'items' => $items );
	update_option( 'zv_tx_index', array_intersect_key( $index, zv_tx_sections() ), false );
	wp_send_json_success( array( 'gaps' => (object) $gaps ) );
} );

// Untranslated texts that are not on the English page: the theme printed them in Spanish (dates, "Opiniones").
add_action( 'wp_ajax_zv_tx_drop', function () {
	$in    = zv_tx_request();
	$id    = (string) ( $in['section'] ?? '' );
	$ids   = array_map( 'intval', (array) ( $in['ids'] ?? array() ) );
	$index = (array) get_option( 'zv_tx_index', array() );
	if ( isset( $index[ $id ] ) ) {
		$index[ $id ]['items'] = array_values( array_filter( $index[ $id ]['items'], fn( $it ) => ! in_array( (int) $it[0], $ids, true ) ) );
		update_option( 'zv_tx_index', $index, false );
	}
	wp_send_json_success();
} );

add_action( 'wp_ajax_zv_tx_review', function () {
	$in  = zv_tx_request();
	$id  = sanitize_key( $in['section'] ?? '' );
	$all = (array) get_option( 'zv_tx_reviewed', array() );
	if ( ! empty( $in['on'] ) ) {
		$all[ $id ] = array( 'by' => wp_get_current_user()->display_name, 'at' => time() );
	} else {
		unset( $all[ $id ] );
	}
	update_option( 'zv_tx_reviewed', $all, false );
	wp_send_json_success( array( 'label' => isset( $all[ $id ] ) ? zv_tx_reviewed_label( $all[ $id ] ) : '' ) );
} );

/** {n}, {name}… in a text, sorted. */
function zv_tx_holes( $s ) {
	preg_match_all( '/\{\w+\}/', $s, $m );
	$h = array_unique( $m[0] );
	sort( $h );
	return $h;
}

// Changes: [ { g: row group or "u:" + button text, en?, es?, post? } ].
add_action( 'wp_ajax_zv_tx_save', function () {
	$in      = zv_tx_request();
	$dict    = zv_tx_dict();
	$sources = zv_tx_sources();
	$ui      = zv_ui_defaults();
	$over    = (array) get_option( 'zv_ui_texts', array() );
	$write   = array();
	$errors  = array();
	$renamed = false;
	$old     = array(); // former names of rituals, events and articles
	$changes = array_slice( (array) ( $in['changes'] ?? array() ), 0, 1000 );
	$clean   = fn( $s ) => trim( sanitize_textarea_field( (string) $s ) );

	foreach ( $changes as $c ) {
		$g  = (string) ( $c['g'] ?? '' );
		$en = isset( $c['en'] ) ? $clean( $c['en'] ) : null;
		$es = isset( $c['es'] ) ? $clean( $c['es'] ) : null;
		if ( '' === $en ) {
			$errors[ $g ] = 'The English text cannot be empty.';
			continue;
		}

		if ( 0 === strpos( $g, 'u:' ) ) { // buttons and forms
			$key = substr( $g, 2 );
			if ( ! isset( $ui[ $key ] ) ) {
				continue;
			}
			foreach ( array( $en, $es ) as $t ) {
				if ( null !== $t && '' !== $t && zv_tx_holes( $t ) !== zv_tx_holes( $key ) ) {
					$errors[ $g ] = 'Keep ' . implode( ' and ', zv_tx_holes( $key ) ) . ' in the text. The site puts a number or a name there.';
					continue 2;
				}
			}
			foreach ( array( 'en' => array( $en, $key ), 'es' => array( $es, $ui[ $key ] ) ) as $lang => $t ) {
				if ( null === $t[0] ) {
					continue;
				}
				if ( '' === $t[0] || $t[0] === $t[1] ) { // back to the theme's own text
					unset( $over[ $key ][ $lang ] );
				} else {
					$over[ $key ][ $lang ] = $t[0];
				}
			}
			if ( empty( $over[ $key ] ) ) {
				unset( $over[ $key ] );
			}
			continue;
		}

		$gid = (int) $g;
		$row = $dict['rows'][ $gid ] ?? null;
		if ( ! $row ) {
			$errors[ $g ] = 'This text is no longer on the site.';
			continue;
		}
		$new_es = null === $es ? $row['es'] : $es;
		$old_n  = zv_tr_norm( $row['en'] );
		$post   = (int) ( $c['post'] ?? 0 );
		$is_own = $post && in_array( get_post_type( $post ), array( 'ritual', 'zv_event', 'post' ), true ) && zv_tr_norm( get_the_title( $post ) ) === $old_n;

		if ( null !== $es && $es !== $row['es'] ) {
			global $wpdb;
			$table = zv_trp()->get_component( 'query' )->get_table_name( ZV_ES );
			$in_q  = implode( ',', array_map( 'intval', array_keys( $row['ids'] ) ) );
			$olds  = $wpdb->get_results( "SELECT id, translated FROM `$table` WHERE id IN ($in_q)", OBJECT_K ); // phpcs:ignore
			foreach ( $row['ids'] as $id => $original ) {
				$write[ $id ] = '' === $es ? '' : zv_tx_stored( $es, $original, $olds[ $id ]->translated ?? '' );
			}
		}

		$renames = null !== $en && zv_tr_norm( $en ) !== $old_n;
		if ( $renames ) {
			$src = $sources[ $old_n ] ?? array();
			if ( ! $src && ! $is_own ) {
				$errors[ $g ] = 'This English text is edited on its own page.';
				continue;
			}
			if ( $is_own ) {
				if ( ! current_user_can( 'edit_post', $post ) ) {
					$errors[ $g ] = 'You are not allowed to rename this.';
					continue;
				}
				wp_update_post( wp_slash( array( 'ID' => $post, 'post_title' => $en ) ) ); // the address of the page stays
			}
			foreach ( $src['menu'] ?? array() as $item ) {
				$it = get_post( $item );
				if ( $it && 'nav_menu_item' === $it->post_type ) {
					wp_update_post( wp_slash( array( 'ID' => $item, 'post_title' => $en ) ) );
				}
			}
			if ( ! empty( $src['opt'] ) ) {
				$o = (array) get_option( 'zv_settings', array() );
				foreach ( $src['opt'] as $k ) {
					$o[ $k ] = zv_prices_keep( (string) zv_opt( $k ), $en ); // a price code in the text stays a code
				}
				zv_tx_save_settings( $o );
			}
			if ( ! empty( $src['promo'] ) ) {
				$bars = zv_promos();
				foreach ( $bars as $i => $p ) {
					foreach ( $src['promo'] as $hit ) {
						if ( $p['id'] === $hit[0] ) {
							$bars[ $i ][ $hit[1] ] = zv_prices_keep( $p[ $hit[1] ], $en ); // a price code in the text stays a code
						}
					}
				}
				zv_promos_save( $bars );
			}
			if ( ! empty( $src['menu'] ) ) {
				update_option( 'zv_tx_menus_v', (string) microtime( true ), false );
			}
			if ( '' !== $new_es ) {
				foreach ( zv_tx_insert( zv_tx_forms( $en ) ) as $id ) {
					$write[ $id ] = htmlspecialchars( $new_es, ENT_NOQUOTES, 'UTF-8' );
				}
			}
			$renamed = true;
			if ( $is_own ) {
				$old[] = $old_n;
			}
		}
		// The name inside longer texts ("Book Deluxe Reflexology").
		if ( $is_own && ( $renames || ( null !== $es && $es !== $row['es'] ) ) ) {
			$write += zv_tx_names( $post, $row, $renames ? $en : $row['en'], $new_es );
		}
	}
	zv_tx_write( $write );
	if ( $old ) { // pages that showed the old name are read again
		$index = (array) get_option( 'zv_tx_index', array() );
		foreach ( $index as $id => $sec ) {
			foreach ( $sec['items'] as $it ) {
				$text = $dict['rows'][ $dict['gid'][ $it[0] ] ?? 0 ]['en'] ?? '';
				if ( '' !== $text && array_filter( $old, fn( $o ) => false !== strpos( zv_tr_norm( $text ), $o ) ) ) {
					$index[ $id ]['stamp'] = '';
					break;
				}
			}
		}
		update_option( 'zv_tx_index', $index, false );
	}
	update_option( 'zv_ui_texts', $over );
	wp_send_json_success( array( 'errors' => (object) $errors, 'renamed' => $renamed ) );
} );

/** Save the site settings as they are, without the form's own clean-up. */
function zv_tx_save_settings( $o ) {
	global $wp_filter;
	$keep = isset( $wp_filter['sanitize_option_zv_settings'] ) ? clone $wp_filter['sanitize_option_zv_settings'] : null;
	remove_all_filters( 'sanitize_option_zv_settings' );
	update_option( 'zv_settings', $o );
	if ( $keep ) {
		$wp_filter['sanitize_option_zv_settings'] = $keep; // phpcs:ignore
	}
}

/**
 * Texts built around a ritual's name ("Book Deluxe Reflexology", "Deluxe Reflexology · 60 min · €50"):
 * the same text with the new name, in both languages. Sentences someone wrote are left alone.
 */
function zv_tx_names( $post, $row, $en, $es ) {
	global $wpdb;
	if ( '' === $es || '' === $row['es'] ) {
		return array();
	}
	$table = zv_trp()->get_component( 'query' )->get_table_name( ZV_ES );
	$like  = '%' . $wpdb->esc_like( "data-trp-post-id='" . $post . "'" ) . '%';
	$out   = array();
	$swap  = function ( $s, $from, $to ) {
		return preg_replace_callback( '~(<trp-post-container[^>]*>)(.*?)(</trp-post-container>)~s', function ( $m ) use ( $from, $to ) {
			return zv_tr_norm( $m[2] ) === zv_tr_norm( $from ) ? $m[1] . $to . $m[3] : $m[0];
		}, $s );
	};
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, original, translated FROM `$table` WHERE original LIKE %s AND status > 0", $like ) ) as $r ) { // phpcs:ignore
		$to_es = $swap( $r->translated, $row['es'], htmlspecialchars( $es, ENT_NOQUOTES, 'UTF-8' ) );
		if ( zv_tr_norm( $en ) === zv_tr_norm( $row['en'] ) ) {
			if ( $to_es !== $r->translated ) {
				$out[ (int) $r->id ] = $to_es;
			}
			continue;
		}
		$forms = array_map( fn( $f ) => $swap( $r->original, $row['en'], $f ), zv_tx_forms( $en ) );
		foreach ( zv_tx_insert( array_diff( $forms, array( $r->original ) ) ) as $id ) {
			$out[ $id ] = $to_es;
		}
	}
	// In lists to choose from: "Name · 60 min · €50".
	$from = zv_tr_norm( $row['en'] ) . ' · ';
	foreach ( zv_tx_dict()['rows'] as $r ) {
		if ( 0 !== strpos( zv_tr_norm( $r['en'] ), $from ) || 0 !== strpos( zv_tr_norm( $r['es'] ), zv_tr_norm( $row['es'] ) . ' · ' ) ) {
			continue;
		}
		$tail  = fn( $t ) => substr( $t, strpos( $t, ' · ' ) );
		$ids   = zv_tr_norm( $en ) === zv_tr_norm( $row['en'] ) ? array_keys( $r['ids'] ) : zv_tx_insert( zv_tx_forms( $en . $tail( $r['en'] ) ) );
		$out  += array_fill_keys( $ids, htmlspecialchars( $es . $tail( $r['es'] ), ENT_NOQUOTES, 'UTF-8' ) );
	}
	return $out;
}

/* -------------------------------------------------------------------------- screen */

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_zv-translations' !== $hook || ! zv_es_ready() ) {
		return;
	}
	$f = '/assets/js/translations.js';
	wp_enqueue_script( 'zv-translations', get_template_directory_uri() . $f, array(), ZV_VERSION . '.' . filemtime( get_template_directory() . $f ), true );
	wp_add_inline_script( 'zv-translations', 'window.ZV_TX = ' . wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'zv_tx' ), 'data' => zv_tx_data() ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
} );

function zv_tx_page() {
	echo '<div class="wrap zv-tx-wrap">';
	if ( ! zv_es_ready() ) {
		echo '<h1>Translations</h1><div class="notice notice-info inline"><p>The Spanish version needs the free plugin <b>TranslatePress</b>. Install it under Plugins, then click "Install Spanish translations" on the dashboard.</p></div></div>';
		return;
	}
	?>
	<div class="zv-tx-top">
		<h1>Translations</h1>
		<p class="zv-tx-scan" id="zvTxScan" role="status"></p>
		<input type="search" id="zvTxSearch" aria-label="Search all texts" placeholder="Search all texts, English or Spanish">
	</div>
	<hr class="wp-header-end">
	<div class="zv-tx">
		<nav class="zv-tx-nav" id="zvTxNav" aria-label="Parts of the site"></nav>
		<section class="zv-tx-main" id="zvTxMain" aria-live="off"></section>
	</div>
	</div>
	<?php
}
