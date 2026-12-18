<?php
/**
 * Press: articles about ZenVida.
 *
 * Admin: Press → Add article. A short form (newspaper, logo, photo, date, summary, link and
 * the kind of link for Google). Articles have no page of their own: they link to the newspaper.
 * Site: the "Press articles" block lists them by date, the newest as large cards and the rest
 * as a compact list, so the page works with two articles or fifty.
 * Blocks: press hero, press articles, press quote, invitation (photo beside text and buttons),
 *         press logos (the newspapers' logos with a link to the Press page, on the home page).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZV_PRESS_SLUG', 'press' );

/* ------------------------------------------------------------- post type */

add_action( 'init', function () {
	register_post_type( 'zv_press', array(
		'labels'        => array(
			'name'               => 'Press',
			'singular_name'      => 'Press article',
			'menu_name'          => 'Press',
			'all_items'          => 'All articles',
			'add_new'            => 'Add article',
			'add_new_item'       => 'Add press article',
			'edit_item'          => 'Edit press article',
			'search_items'       => 'Search articles',
			'not_found'          => 'No articles yet. Click "Add article" to add one.',
			'not_found_in_trash' => 'No articles in the trash.',
		),
		'public'        => false, // no page per article: each one links to the newspaper
		'show_ui'       => true,
		'show_in_rest'  => false, // plain form
		'menu_icon'     => 'dashicons-media-document',
		'menu_position' => 7,
		'supports'      => array( 'title' ),
	) );
} );

add_filter( 'enter_title_here', fn( $t, $post ) => 'zv_press' === $post->post_type ? 'Headline, as printed in the newspaper' : $t, 10, 2 );

function zv_press_defaults() {
	return array( 'paper' => '', 'logo' => '', 'image' => '', 'focus' => 'center', 'summary' => '', 'date' => '', 'url' => '', 'rel' => 'nofollow' );
}

function zv_press( $id ) {
	$m = get_post_meta( $id, 'zv_press', true );
	return wp_parse_args( is_array( $m ) ? $m : array(), zv_press_defaults() );
}

/** Kinds of link: value => [label in the admin, rel attribute on the site]. */
function zv_press_rels() {
	return array(
		'nofollow'  => array( 'No-follow', 'nofollow noopener' ),
		'sponsored' => array( 'Sponsored (paid or exchanged)', 'sponsored nofollow noopener' ),
		'follow'    => array( 'Normal link', 'noopener' ),
	);
}

/** Published, switched-on articles, newest first: [post, details]. */
function zv_press_articles() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'zv_press', 'post_status' => 'publish', 'numberposts' => 200 ) ) as $p ) {
		if ( ! get_post_meta( $p->ID, 'zv_hidden', true ) ) {
			$out[] = array( $p, zv_press( $p->ID ) );
		}
	}
	usort( $out, fn( $a, $b ) => array( $b[1]['date'], $b[0]->ID ) <=> array( $a[1]['date'], $a[0]->ID ) );
	return $out;
}

/** "April 3, 2026", or "3 de abril de 2026" on the Spanish site. */
function zv_press_date( $ymd ) {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $ymd );
	if ( ! $d ) {
		return '';
	}
	$es   = array( 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' );
	$text = 'es' === zv_lang() ? $d->format( 'j' ) . ' de ' . $es[ (int) $d->format( 'n' ) - 1 ] . ' de ' . $d->format( 'Y' ) : $d->format( 'F j, Y' );
	return '<time datetime="' . esc_attr( $ymd ) . '" data-no-translation>' . esc_html( $text ) . '</time>';
}

/* ----------------------------------------------------------------- blocks */

add_action( 'init', function () {
	$in_section = array( 'parent' => array( 'zv/section' ) );
	zv_register( 'press-hero', 'Press: title and photo', 'cover-image', array(
		'title' => 'ZenVida in the press',
		'text'  => '',
		'image' => '',
		'alt'   => '',
	), 'zv_render_press_hero' );
	zv_register( 'press', 'Press articles', 'media-document', array(
		'big'       => '2',
		'linkLabel' => 'Read the article',
		'moreTitle' => 'More articles',
		'empty'     => 'The first articles are on their way.',
	), 'zv_render_press', $in_section );
	zv_register( 'press-logos', 'Press logos', 'awards', array(
		'title'     => 'ZenVida in the press',
		'text'      => 'Newspapers and magazines have walked in too. Here is what they wrote.',
		'linkLabel' => 'Read the articles',
	), 'zv_render_press_logos', $in_section );
	zv_register( 'press-quote', 'Press quote', 'format-quote', array( 'text' => '', 'source' => '' ), 'zv_render_press_quote' );
	zv_register( 'invite', 'Invitation with photo', 'align-pull-left', array(
		'image'     => '',
		'alt'       => '',
		'title'     => 'Come feel it for yourself',
		'text'      => '',
		'btn1Label' => 'Book a ritual',
		'btn1Url'   => '',
		'btn2Label' => 'See all rituals',
		'btn2Url'   => '',
		'note'      => '',
	), 'zv_render_invite', $in_section );
}, 20 );

/** The brand's small "V" mark, used as an accent above centred titles. */
function zv_isotype_mark() {
	return '<img class="iso-mark" src="' . esc_url( get_template_directory_uri() . '/assets/brand/isotype.svg' ) . '" width="44" height="31" alt="">';
}

function zv_render_press_hero( $a ) {
	return '<section class="press-hero' . ( $a['image'] ? '' : ' no-photo' ) . '"><div class="press-intro"><div class="wrap">' . zv_isotype_mark()
		. '<h1>' . zv_k( $a['title'] ) . '</h1>' . ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' ) . '</div></div>'
		. ( $a['image'] ? '<div class="wrap"><div class="press-photo">' . zv_image( $a['image'], array( 'eager' => true, 'sizes' => '(max-width: 1200px) 100vw, 1152px', 'alt' => $a['alt'] ) ) . '</div></div>' : '' )
		. '</section>';
}

/** Newspaper logo, or its name in letters when there is no logo file yet. */
function zv_press_logo( $e ) {
	if ( '' !== $e['logo'] ) {
		// The name is the alt text; a logo has no other description to show.
		return '<span class="press-logo" data-no-translation><img src="' . esc_url( zv_image_set( $e['logo'] )[0] ) . '" alt="' . esc_attr( $e['paper'] ) . '" loading="lazy" decoding="async"></span>';
	}
	return '' !== $e['paper'] ? '<span class="press-logo press-name" data-no-translation>' . zv_e( $e['paper'] ) . '</span>' : '';
}

/** "Read the article ↗", in a new tab, with the kind of link chosen in the admin. */
function zv_press_link( $e, $title, $label ) {
	if ( '' === $e['url'] || '' === trim( $label ) ) {
		return '';
	}
	$rel = ( zv_press_rels()[ $e['rel'] ] ?? zv_press_rels()['nofollow'] )[1];
	return '<a class="press-link" href="' . esc_url( $e['url'] ) . '" target="_blank" rel="' . esc_attr( $rel ) . '"><span>' . zv_e( $label ) . '</span>'
		. '<span class="screen-reader-text" data-no-translation>: ' . zv_e( $title ) . ' (' . zv_e( zv__( 'opens in a new tab' ) ) . ')</span>'
		. '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 16L16.5 7.5M9 7h8v8"/></svg></a>';
}

function zv_render_press( $a ) {
	$rows = zv_press_articles();
	if ( ! $rows ) {
		return $a['empty'] ? '<p class="lead">' . zv_e( $a['empty'] ) . '</p>' : '';
	}
	$name  = fn( $p ) => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
	$big   = min( max( 1, (int) $a['big'] ), count( $rows ) );
	$cards = '';
	foreach ( array_slice( $rows, 0, $big ) as list( $p, $e ) ) {
		$focus  = in_array( $e['focus'], array( 'left', 'right' ), true ) ? ' focus-' . $e['focus'] : '';
		$cards .= '<article class="press-card' . ( $e['image'] ? '' : ' no-photo' ) . '">'
			. ( $e['image'] ? zv_image( $e['image'], array( 'sizes' => '(max-width: 940px) 100vw, 800px', 'class' => 'press-shot' . $focus ) ) : '' )
			. '<div class="press-paper">' . zv_press_logo( $e ) . '<h2 data-no-translation>' . zv_e( $name( $p ) ) . '</h2>'
			. ( $e['summary'] ? '<p>' . zv_e( $e['summary'] ) . '</p>' : '' )
			. zv_press_link( $e, $name( $p ), $a['linkLabel'] ) . zv_press_date( $e['date'] ) . '</div></article>';
	}
	$list = '';
	foreach ( array_slice( $rows, $big ) as list( $p, $e ) ) {
		$list .= '<li>' . ( zv_press_logo( $e ) ?: '<span class="press-logo"></span>' ) . '<div><h3 data-no-translation>' . zv_e( $name( $p ) ) . '</h3>' . zv_press_date( $e['date'] ) . '</div>'
			. zv_press_link( $e, $name( $p ), $a['linkLabel'] ) . '</li>';
	}
	return '<div class="press-cards n' . $big . '">' . $cards . '</div>'
		. ( $list ? '<div class="press-more">' . ( $a['moreTitle'] ? zv_heading( zv_k( $a['moreTitle'] ) ) : '' ) . '<ul>' . $list . '</ul></div>' : '' );
}

/** Each newspaper once, newest article first, with a link to the Press page. Nothing without articles or page. */
function zv_render_press_logos( $a ) {
	$url   = zv_press_url();
	$logos = array();
	foreach ( zv_press_articles() as list( , $e ) ) {
		if ( '' !== $e['paper'] && ! isset( $logos[ $e['paper'] ] ) ) {
			$logos[ $e['paper'] ] = '<li>' . zv_press_logo( $e ) . '</li>';
		}
	}
	if ( ! $logos || ! $url ) {
		return '';
	}
	return '<div class="press-strip">' . ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . ( $a['text'] ? '<p>' . zv_k( $a['text'] ) . '</p>' : '' )
		. '<ul>' . implode( '', array_slice( $logos, 0, 6 ) ) . '</ul>'
		. ( $a['linkLabel'] ? '<a class="press-strip-link" href="' . esc_url( $url ) . '">' . zv_e( $a['linkLabel'] ) . '</a>' : '' ) . '</div>';
}

function zv_render_press_quote( $a ) {
	if ( '' === trim( $a['text'] ) ) {
		return '';
	}
	return '<figure class="press-quote"><div class="wrap">' . zv_isotype_mark() . '<blockquote><p>' . zv_k( $a['text'] ) . '</p></blockquote>'
		. ( $a['source'] ? '<figcaption>' . zv_e( $a['source'] ) . '</figcaption>' : '' ) . '</div></figure>';
}

function zv_render_invite( $a ) {
	return '<div class="invite">'
		. ( $a['image'] ? '<div class="invite-photo">' . zv_image( $a['image'], array( 'sizes' => ZV_SIZES_HALF, 'alt' => $a['alt'] ) ) . '</div>' : '' )
		. '<div>' . ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' )
		. '<div class="invite-btns">' . zv_btn( $a['btn1Label'], $a['btn1Url'] ?: ( zv_opt( 'header_url' ) ?: zv_rituals_url() ) ) . zv_btn( $a['btn2Label'], $a['btn2Url'] ?: zv_rituals_url(), 'ghost' ) . '</div>'
		. ( $a['note'] ? '<p class="invite-note">' . zv_k( $a['note'] ) . '</p>' : '' ) . '</div></div>';
}

/* ------------------------------------------------------------------ admin */

add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'zv_press' !== $post->post_type ) {
		return;
	}
	wp_nonce_field( 'zv_press', 'zv_press_nonce' );
	$e = zv_press( $post->ID );
	$n = fn( $k ) => 'zv_press[' . $k . ']';
	// A newspaper used before brings its logo along (assets/js/admin.js).
	$papers = array();
	foreach ( get_posts( array( 'post_type' => 'zv_press', 'post_status' => 'any', 'numberposts' => 200 ) ) as $p ) {
		$x = zv_press( $p->ID );
		if ( '' !== $x['paper'] && empty( $papers[ $x['paper'] ] ) ) {
			$papers[ $x['paper'] ] = $x['logo'];
		}
	}
	?>
	<div class="postbox zv-event-box"><div class="inside zv-box">
		<div class="zv-visible">
			<label class="zv-switch"><input type="checkbox" name="zv_press_visible" value="1" <?php checked( ! get_post_meta( $post->ID, 'zv_hidden', true ) ); ?>><span></span></label>
			<div><b>Show on the website</b><br><span class="description">Articles are sorted by date. The newest are large cards, the rest a list below them.</span></div>
		</div>

		<h3>1. The newspaper</h3>
		<div class="zv-popup-grid">
			<div class="zv-logo-field"><?php zv_media_field( $n( 'logo' ), $e['logo'], 'Logo', 'A PNG with a transparent background looks best. Without a logo, the name is shown in letters.' ); ?></div>
			<div>
				<p><label class="zv-label" for="zv-press-paper">Name</label>
					<input type="text" class="regular-text" id="zv-press-paper" list="zv-press-papers" data-zv-paper name="<?php echo esc_attr( $n( 'paper' ) ); ?>" value="<?php echo esc_attr( $e['paper'] ); ?>" placeholder="e.g. Madrid Metropolitan" required>
					<datalist id="zv-press-papers"><?php foreach ( $papers as $name => $logo ) : ?><option value="<?php echo esc_attr( $name ); ?>" data-logo="<?php echo esc_attr( $logo ); ?>"></option><?php endforeach; ?></datalist></p>
				<p><label class="zv-label" for="zv-press-date">Published on</label>
					<input type="date" id="zv-press-date" name="<?php echo esc_attr( $n( 'date' ) ); ?>" value="<?php echo esc_attr( $e['date'] ?: wp_date( 'Y-m-d' ) ); ?>" required></p>
			</div>
		</div>

		<h3>2. The article</h3>
		<div class="zv-popup-grid">
			<div><?php zv_media_field( $n( 'image' ), $e['image'], 'Photo', 'One of our own photos. Shown on the large cards only.' ); ?>
				<p><label>Keep in view <select name="<?php echo esc_attr( $n( 'focus' ) ); ?>"><?php foreach ( array( 'center' => 'the middle', 'left' => 'the left side', 'right' => 'the right side' ) as $v => $l ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $e['focus'], $v ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label></p></div>
			<div>
				<p><label class="zv-label" for="zv-press-summary">Short summary</label>
					<textarea class="widefat" rows="3" id="zv-press-summary" name="<?php echo esc_attr( $n( 'summary' ) ); ?>" placeholder="One sentence, in our own words."><?php echo esc_textarea( $e['summary'] ); ?></textarea></p>
				<p><label class="zv-label" for="zv-press-url">Link to the article</label>
					<input type="url" class="widefat" id="zv-press-url" name="<?php echo esc_attr( $n( 'url' ) ); ?>" value="<?php echo esc_attr( $e['url'] ); ?>" placeholder="https://"></p>
				<p><label class="zv-label" for="zv-press-rel">Kind of link (for Google)</label>
					<select id="zv-press-rel" name="<?php echo esc_attr( $n( 'rel' ) ); ?>"><?php foreach ( zv_press_rels() as $v => $l ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $e['rel'], $v ); ?>><?php echo esc_html( $l[0] ); ?></option><?php endforeach; ?></select>
					<br><span class="description">Visitors see no difference. Choose "Sponsored" when the article was paid for or exchanged for a treatment.</span></p>
			</div>
		</div>
	</div></div>
	<?php
} );

add_action( 'save_post_zv_press', function ( $id ) {
	if ( ! zv_box_can_save( $id, 'zv_press_nonce', 'zv_press' ) ) {
		return;
	}
	$in   = (array) wp_unslash( $_POST['zv_press'] ?? array() ); // phpcs:ignore -- cleaned below
	$one  = fn( $k, $allowed, $def ) => in_array( $in[ $k ] ?? '', $allowed, true ) ? $in[ $k ] : $def;
	$date = (string) ( $in['date'] ?? '' );
	update_post_meta( $id, 'zv_press', array(
		'paper'   => sanitize_text_field( $in['paper'] ?? '' ),
		'logo'    => esc_url_raw( $in['logo'] ?? '' ),
		'image'   => esc_url_raw( $in['image'] ?? '' ),
		'focus'   => $one( 'focus', array( 'left', 'right' ), 'center' ),
		'summary' => sanitize_textarea_field( $in['summary'] ?? '' ),
		'date'    => preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $date : '',
		'url'     => esc_url_raw( trim( $in['url'] ?? '' ) ),
		'rel'     => $one( 'rel', array_keys( zv_press_rels() ), 'nofollow' ),
	) );
	update_post_meta( $id, 'zv_hidden', empty( $_POST['zv_press_visible'] ) ? '1' : '' ); // phpcs:ignore
	update_post_meta( $id, 'zv_press_date', $date ); // for sorting the admin list
} );

/** Address of the Press page, or ''. */
function zv_press_url() {
	$p = get_page_by_path( ZV_PRESS_SLUG );
	return $p && 'publish' === $p->post_status ? get_permalink( $p ) : '';
}

add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'zv_press' !== $s->post_type ) {
		return;
	}
	if ( 'edit' === $s->base && zv_press_url() ) {
		echo '<div class="notice notice-info zv-tip"><p>These articles are on the <a href="' . esc_url( zv_press_url() ) . '" target="_blank">Press page</a>. To change its title, photo or quote, <a href="' . esc_url( get_edit_post_link( get_page_by_path( ZV_PRESS_SLUG ) ) ) . '">edit the page</a>.</p></div>';
	} elseif ( 'post' === $s->base && ! empty( $_GET['post'] ) && '' === zv_press( absint( $_GET['post'] ) )['url'] ) { // phpcs:ignore
		echo '<div class="notice notice-warning"><p>This article has no link yet, so visitors see it without "Read the article".</p></div>';
	}
} );

add_filter( 'post_updated_messages', function ( $m ) {
	$view             = zv_press_url() ? ' <a href="' . esc_url( zv_press_url() ) . '">View the Press page</a>' : '';
	$m['zv_press']    = array_fill( 0, 11, 'Article saved.' . $view );
	$m['zv_press'][6] = 'Article published.' . $view;
	return $m;
} );

add_filter( 'manage_zv_press_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'zv_thumb' => 'Photo', 'title' => 'Headline', 'zvp_paper' => 'Newspaper', 'zvp_date' => 'Published', 'zvp_rel' => 'Link', 'zv_visible' => 'On website' ) );
add_action( 'manage_zv_press_posts_custom_column', function ( $col, $id ) {
	$e = zv_press( $id );
	if ( 'zv_thumb' === $col ) {
		echo $e['image'] ? '<img class="zv-thumb" src="' . esc_url( zv_thumb_url( $e['image'] ) ) . '" alt="">' : '<span class="zv-thumb empty"></span>';
	} elseif ( 'zvp_paper' === $col ) {
		echo esc_html( $e['paper'] );
	} elseif ( 'zvp_date' === $col ) {
		echo $e['date'] ? esc_html( wp_date( 'j M Y', strtotime( $e['date'] . ' 12:00' ) ) ) : '–';
	} elseif ( 'zvp_rel' === $col ) {
		echo $e['url'] ? '<a href="' . esc_url( $e['url'] ) . '" target="_blank" rel="noopener">Open</a><br><span class="description">' . esc_html( strtok( zv_press_rels()[ $e['rel'] ][0] ?? '', '(' ) ) . '</span>' : '<span class="description">No link</span>';
	} elseif ( 'zv_visible' === $col ) {
		printf( '<label class="zv-switch" title="Show or hide on the website"><input type="checkbox" data-zv-visible="%d" %s><span></span></label>', (int) $id, checked( ! get_post_meta( $id, 'zv_hidden', true ) && 'publish' === get_post_status( $id ), true, false ) );
	}
}, 10, 2 );

// Admin list: newest first, like the website.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'zv_press' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'meta_query', array(
			'relation' => 'OR',
			'zv_date'  => array( 'key' => 'zv_press_date', 'compare' => 'EXISTS' ),
			array( 'key' => 'zv_press_date', 'compare' => 'NOT EXISTS' ),
		) );
		$q->set( 'orderby', array( 'zv_date' => 'DESC', 'date' => 'DESC' ) );
	}
} );

/* --------------------------------------------------- first page and articles */

/** The photos of the page: key => [Wix file id, name in the media library, alt text, width, height]. */
function zv_press_photos() {
	return array(
		'studio' => array( 'b84849_b3938688d92a47d88ccd159ba85c59ca~mv2.png', 'zenvida-studio-reflexology-guests', 'Guests resting in armchairs during foot reflexology at the ZenVida studio in Madrid', 1400, 1120 ),
		'room'   => array( 'b84849_517a2c8c7d6a457bb147c3b85ec8b9e1~mv2.png', 'zenvida-massage-room', 'Massage room at ZenVida with warm light and fresh towels', 1400, 798 ),
		'feet'   => array( 'b84849_c712222e195e4824ace186914dd055df~mv2.jpg', 'zenvida-foot-massage-candlelight', 'Foot massage by candlelight', 1200, 900 ),
		'chairs' => array( 'b84849_d6df3e1797cb47fab1544f5338100162~mv2.jpg', 'zenvida-reflexology-armchairs', 'Reflexology armchairs in the ZenVida studio', 700, 900 ),
		'above'  => array( 'b84849_93ad4375ecea4ce9b270cdfe4824a3de~mv2.jpg', 'zenvida-foot-massage', 'Foot massage seen from above', 1200, 1800 ),
		'oil'    => array( 'b84849_d93d7ba1b1174176a6c24478a36f335d~mv2.png', 'zenvida-massage-with-oil', 'Back massage with oil', 1400, 1120 ),
	);
}

/** Address of a photo: the media library copy when there is one (the Gift Cards page shares two), otherwise Wix. */
function zv_press_photo( $key ) {
	list( $id, $name, , $w, $h ) = zv_press_photos()[ $key ];
	return zv_library_file( $name ) ?: 'https://static.wixstatic.com/media/' . $id . '/v1/fill/w_' . $w . ',h_' . $h . ',al_c,q_85,enc_auto/' . $id;
}

/** Logos that come with the theme, then live in the media library to be picked again: key => [newspaper, name in the media library, file]. */
function zv_press_logos() {
	return array(
		'logo'     => array( 'Madrid Metropolitan', 'madrid-metropolitan-logo', 'press-madrid-metropolitan.png' ),
		'elle'     => array( 'Elle', 'elle-logo', 'press-elle.png' ),
		'traveler' => array( 'Condé Nast Traveler', 'conde-nast-traveler-logo', 'press-conde-nast-traveler.png' ),
	);
}

function zv_press_logo_file( $key ) {
	return get_template_directory_uri() . '/assets/img/' . zv_press_logos()[ $key ][2];
}

function zv_press_blocks() {
	$alt = fn( $k ) => zv_press_photos()[ $k ][2];
	return array(
		zv_b( 'zv/press-hero', array( 'title' => 'ZenVida in the press', 'text' => 'They walked in from the streets of Madrid, took off their shoes, and wrote about it.', 'image' => zv_press_photo( 'studio' ), 'alt' => $alt( 'studio' ) ) ),
		zv_sec( array(), array( zv_b( 'zv/press' ) ) ),
		zv_b( 'zv/press-quote', array( 'text' => 'There is an unspoken peacefulness that lingers over ZenVida.', 'source' => 'Madrid Metropolitan' ) ),
		zv_sec( array(), array( zv_b( 'zv/invite', array(
			'image' => zv_press_photo( 'chairs' ), 'alt' => $alt( 'chairs' ),
			'title' => 'Come feel it for yourself', 'text' => 'Sink into an armchair and let your feet rest. There is nowhere else you need to be.',
			'note'  => 'Or just walk in. No appointment needed.',
		) ) ) ),
	);
}

function zv_press_first_articles() {
	return array(
		array( 'La reflexología no se limita a masajear los pies cansados', array(
			'paper' => 'Elle', 'logo' => zv_press_logo_file( 'elle' ), 'image' => zv_press_photo( 'above' ), 'date' => '2026-10-04',
			'summary' => 'Sara on how reflexology differs from a foot massage, and why we ask you to put your phone away.',
			'url'     => 'https://www.elle.com/es/belleza/salud-fitness/a73821418/sara-del-popolo-experta-en-reflexologia-podal-la-reflexologia-no-se-limita-a-masajear-los-pies-cansados/',
		) ),
		array( 'El neceser necesario: del relax por los pies al brillo de la vitamina C en el rostro', array(
			'paper' => 'Condé Nast Traveler', 'logo' => zv_press_logo_file( 'traveler' ), 'image' => zv_press_photo( 'oil' ), 'date' => '2026-06-10',
			'summary' => 'A beauty column that found a studio full of Spain: almond oil, lavender from Alicante and soft guitar.',
			'url'     => 'https://www.traveler.es/articulos/el-neceser-de-junio-2026',
		) ),
		array( 'At Your Feet: Real Reflexology Arrives in Madrid!', array(
			'paper' => 'Madrid Metropolitan', 'logo' => zv_press_logo_file( 'logo' ), 'image' => zv_press_photo( 'feet' ), 'date' => '2026-04-03',
			'summary' => 'An hour with us, and the story of the ritual Sara and Scott missed when they left Sydney.',
			'url'     => 'https://www.madridmetropolitan.com/at-your-feet-real-reflexology-arrives-in-madrid/',
		) ),
		array( 'Madrid welcomes a new massage parlour', array(
			'paper' => 'The Olive Press', 'image' => zv_press_photo( 'room' ), 'focus' => 'right', 'date' => '2026-03-08',
			'summary' => 'A first visit to Calle de la Cruz, one month after we opened our doors.',
			'url'     => 'https://www.theolivepress.es/spain-news/2026/03/08/madrid-welcomes-a-new-massage-parlour-of-course-the-olive-press-went-to-try-it-out/',
		) ),
	);
}

/** Create the page and its first two articles (only when there is no Press page yet). Returns the page's id. */
/** Add the articles we know, except those whose link is there already. */
function zv_press_add_first() {
	$posts = get_posts( array( 'post_type' => 'zv_press', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'numberposts' => 200 ) );
	$have  = array_map( fn( $p ) => zv_press( $p->ID )['url'], $posts );
	foreach ( zv_press_first_articles() as list( $title, $e ) ) {
		if ( in_array( $e['url'], $have, true ) ) {
			continue;
		}
		$pid = wp_insert_post( wp_slash( array( 'post_type' => 'zv_press', 'post_status' => 'publish', 'post_title' => $title ) ) );
		if ( $pid && ! is_wp_error( $pid ) ) {
			update_post_meta( $pid, 'zv_press', wp_slash( array_merge( zv_press_defaults(), $e ) ) );
			update_post_meta( $pid, 'zv_press_date', $e['date'] );
		}
	}
}

function zv_seed_press_page() {
	$have = get_page_by_path( ZV_PRESS_SLUG );
	if ( $have ) {
		return (int) $have->ID;
	}
	kses_remove_filters();
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Press',
		'post_name'    => ZV_PRESS_SLUG,
		'post_content' => wp_slash( serialize_blocks( zv_press_blocks() ) ),
	) );
	kses_init();
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, 'rank_math_title', 'ZenVida in the Press | Foot & Body Massage Madrid' );
	update_post_meta( $id, 'rank_math_description', 'What newspapers and magazines write about ZenVida Foot & Body, the reflexology and massage studio on Calle de la Cruz, 3 minutes from Puerta del Sol in Madrid.' );
	if ( ! get_posts( array( 'post_type' => 'zv_press', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
		zv_press_add_first();
	}
	if ( 'demo' !== get_option( 'zv_seeded' ) ) {
		wp_schedule_single_event( time() + 5, 'zv_press_photos' );
	}
	return (int) $id;
}

// Add the page once, on the first request after the update. A fresh install gets it from zv_seed().
add_action( 'init', function () {
	$done = (int) get_option( 'zv_press_setup' );
	if ( $done >= 2 || ! get_option( 'zv_seeded' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_press_setup', '2' );
	if ( 1 === $done ) { // has the page already (1.25.0): add the Elle and Condé Nast Traveler articles
		zv_press_add_first();
		wp_schedule_single_event( time() + 5, 'zv_press_photos' );
		return;
	}
	zv_footer_info_link( zv_seed_press_page(), 'Press', ZV_PRESS_SLUG, ZV_SPACE_SLUG );
}, 38 );

/** The home page section: newspaper logos and a link to the Press page. */
function zv_press_home_section() {
	return zv_sec( array( 'padTop' => false ), array( zv_b( 'zv/press-logos' ) ) );
}

// Add it to an existing home page once, under the guest reviews. A fresh install gets it from zv_home_blocks().
add_action( 'init', function () {
	if ( get_option( 'zv_press_home' ) || ! get_option( 'zv_seeded' ) || wp_installing() ) {
		return;
	}
	update_option( 'zv_press_home', '1' );
	$home = get_post( (int) get_option( 'page_on_front' ) );
	if ( ! $home || 'page' !== $home->post_type || false !== strpos( $home->post_content, 'wp:zv/press-logos' ) ) {
		return;
	}
	$has = function ( $b ) use ( &$has ) {
		return 'zv/reviews' === $b['blockName'] || array_filter( $b['innerBlocks'], $has );
	};
	$out  = array();
	$done = false;
	foreach ( parse_blocks( $home->post_content ) as $b ) {
		$out[] = $b;
		if ( ! $done && $has( $b ) ) {
			$out[] = zv_press_home_section();
			$done  = true;
		}
	}
	if ( ! $done ) {
		$out[] = zv_press_home_section();
	}
	kses_remove_filters();
	wp_update_post( wp_slash( array( 'ID' => $home->ID, 'post_content' => serialize_blocks( $out ) ) ) );
	kses_init();
}, 39 );

// Copy the logo and the photos into the media library in the background, one per run.
add_action( 'zv_press_photos', function () {
	$page = get_page_by_path( ZV_PRESS_SLUG );
	if ( ! $page ) {
		return;
	}
	$posts = get_posts( array( 'post_type' => 'zv_press', 'post_status' => 'any', 'numberposts' => 200 ) );
	$files = array();
	foreach ( zv_press_logos() as $key => list( $paper, $name, $file ) ) {
		$files[ $key ] = array( '', $name, $paper, zv_press_logo_file( $key ), $file );
	}
	foreach ( zv_press_photos() as $key => $p ) {
		$files[ $key ] = array( $p[0], $p[1], $p[2], 'https://static.wixstatic.com/media/' . $p[0] . '/v1/fill/w_' . $p[3] . ',h_' . $p[4] . ',al_c,q_85,enc_auto/' . $p[0] );
	}
	$tries = (array) get_option( 'zv_press_photo_tries', array() );
	foreach ( $files as $key => $f ) {
		list( $wix, $name, $alt, $url ) = $f;
		$in    = fn( $p ) => array_filter( array( 'logo', 'image' ), fn( $k ) => zv_press( $p->ID )[ $k ] === $url );
		$using = array_filter( $posts, $in );
		if ( ( ! $using && false === strpos( $page->post_content, $url ) ) || ( $tries[ $key ] ?? 0 ) >= 3 ) {
			continue; // copied already, replaced in the admin, or not reachable
		}
		$tries[ $key ] = ( $tries[ $key ] ?? 0 ) + 1;
		update_option( 'zv_press_photo_tries', $tries, false );
		wp_schedule_single_event( time() + 10, 'zv_press_photos' );
		$new = zv_library_file( $name ) ?: ( $wix ? zv_library_add_wix( $wix, $name, $alt, $page ) : zv_library_add_file( get_template_directory() . '/assets/img/' . $f[4], $name, $alt, $page ) );
		if ( '' === $new ) {
			return;
		}
		foreach ( $using as $p ) {
			$e = zv_press( $p->ID );
			foreach ( $in( $p ) as $k ) {
				$e[ $k ] = $new;
			}
			update_post_meta( $p->ID, 'zv_press', wp_slash( $e ) );
		}
		clean_post_cache( $page->ID );
		$content = get_post( $page->ID )->post_content;
		if ( false !== strpos( $content, $url ) ) {
			kses_remove_filters();
			wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => str_replace( $url, $new, $content ) ) ) );
			kses_init();
		}
		return;
	}
} );
