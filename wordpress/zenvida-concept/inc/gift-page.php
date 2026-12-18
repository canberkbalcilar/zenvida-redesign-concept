<?php
/**
 * Gift Cards page: the photo carousel (a block for any page), the page's photos and the one-time
 * update of an existing Gift Cards page. The gift card builder itself is in inc/offers.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	zv_register( 'photos', 'Photo carousel', 'images-alt', array( 'title' => '', 'text' => '' ), 'zv_render_photos', array( 'parent' => array( 'zv/section' ) ) );
	zv_register( 'photo', 'Photo', 'format-image', array( 'photo' => '', 'alt' => '' ), 'zv_render_photo', array( 'parent' => array( 'zv/photos' ) ) );
}, 20 );

/** Title and arrows, then a strip of photos of equal height that runs to the edges of the screen. */
function zv_render_photos( $a, $content ) {
	if ( '' === trim( (string) $content ) ) {
		return '';
	}
	$arrow = fn( $d ) => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
	return '<div class="shots" data-carousel><div class="shots-head"><div>'
		. ( $a['title'] ? zv_heading( zv_k( $a['title'] ) ) : '' ) . ( $a['text'] ? '<p class="lead">' . zv_k( $a['text'] ) . '</p>' : '' ) . '</div>'
		. '<div class="rev-nav" hidden><button type="button" class="rev-prev" aria-label="' . esc_attr( zv__( 'Previous photos' ) ) . '">' . $arrow( 'M15 5l-7 7 7 7' ) . '</button>'
		. '<button type="button" class="rev-next" aria-label="' . esc_attr( zv__( 'More photos' ) ) . '">' . $arrow( 'M9 5l7 7-7 7' ) . '</button></div></div>'
		. '<ul class="shots-list" tabindex="0" aria-label="' . esc_attr( zv__( 'Photos' ) ) . '">' . $content . '</ul></div>';
}

function zv_render_photo( $a ) {
	$url = (string) $a['photo'];
	if ( '' === $url ) {
		return '';
	}
	// The photo keeps its own shape, known before it loads so the strip does not jump.
	$w    = 3;
	$h    = 2;
	$meta = ( $id = zv_image_id( $url ) ) ? wp_get_attachment_metadata( $id ) : array();
	if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		list( $w, $h ) = array( (int) $meta['width'], (int) $meta['height'] );
	} elseif ( preg_match( '#/v1/fill/w_(\d+),h_(\d+)#', $url, $m ) ) {
		list( $w, $h ) = array( (int) $m[1], max( 1, (int) $m[2] ) );
	}
	$ratio = round( min( 1.8, max( 0.6, $w / $h ) ), 4 );
	return '<li style="aspect-ratio:' . $ratio . '">' . zv_image( $url, array(
		'sizes' => '(max-width: 900px) ' . (int) ceil( 300 * $ratio ) . 'px, ' . (int) ceil( 420 * $ratio ) . 'px',
		'alt'   => (string) $a['alt'],
	) ) . '</li>';
}

/* ------------------------------------------------------------- page content */

/** The photos of the page: [Wix file id, width, height, name in the media library, alt text]. */
function zv_gift_photos() {
	return array(
		array( 'b84849_9d017b7303044b9cb6293460eb2d4b12~mv2.png', 675, 900, 'zenvida-head-massage', 'Head massage in a seated position' ),
		array( 'b84849_c712222e195e4824ace186914dd055df~mv2.jpg', 1200, 900, 'zenvida-foot-massage-candlelight', 'Foot massage by candlelight' ),
		array( 'b84849_d6df3e1797cb47fab1544f5338100162~mv2.jpg', 700, 900, 'zenvida-reflexology-armchairs', 'Reflexology armchairs in the ZenVida studio' ),
		array( 'b84849_01442ffe7ab84818bf45ee6b641179ea~mv2.jpg', 1600, 900, 'zenvida-facial-massage', 'Facial massage' ),
		array( 'b84849_f2791b8671f24114be7951a225d3a67f~mv2.jpg', 1350, 900, 'zenvida-back-massage', 'Back massage in warm light' ),
		array( 'b84849_93ad4375ecea4ce9b270cdfe4824a3de~mv2.jpg', 600, 900, 'zenvida-foot-massage', 'Foot massage seen from above' ),
		array( 'b84849_28415f0b43c54cc4a21ea6cbe75b29e1~mv2.png', 1350, 900, 'zenvida-thai-massage-stretch', 'Assisted stretch during a Thai massage' ),
		array( 'b84849_d93d7ba1b1174176a6c24478a36f335d~mv2.png', 1125, 900, 'zenvida-massage-with-oil', 'Back massage with oil' ),
		array( 'b84849_0083bb5deafe4bf2bf2bbb35dc064528~mv2.jpg', 1350, 900, 'zenvida-neck-shoulder-massage', 'Neck and shoulder massage' ),
	);
}

/** Address of a photo while it is still on Wix (replaced by the media library copy, see below). */
function zv_gift_wix( $p ) {
	return 'https://static.wixstatic.com/media/' . $p[0] . '/v1/fill/w_' . $p[1] . ',h_' . $p[2] . ',al_c,q_85,enc_auto/' . $p[0];
}

function zv_gift_photos_section() {
	return zv_sec( array( 'background' => 'cream' ), array( zv_b( 'zv/photos', array(
		'title' => 'The perfect gift that actually gets used',
		'text'  => 'For Christmas, a birthday, an anniversary, a thank-you or a quiet moment of care: a gift that is felt long after it is given.',
	), array_map( fn( $p ) => zv_b( 'zv/photo', array( 'photo' => zv_gift_wix( $p ), 'alt' => $p[4] ) ), zv_gift_photos() ) ) ) );
}

/**
 * An existing Gift Cards page in the new layout: the section title moves beside the card, the
 * carousel follows the form, and our own untouched starter texts get the new look. Texts, questions
 * and sections the studio wrote stay as they are. Returns null when there is nothing to do.
 */
function zv_gift_page_update( $content ) {
	if ( false === strpos( $content, '<!-- wp:zv/gift-builder' ) || false !== strpos( $content, '<!-- wp:zv/photos' ) ) {
		return null;
	}
	$out  = array();
	$done = false;
	foreach ( parse_blocks( $content ) as $b ) {
		$name = fn( $x ) => $x['blockName'] ?? '';
		$kids = array_map( $name, $b['innerBlocks'] );
		$at   = array_search( 'zv/gift-builder', $kids, true );
		if ( 'zv/section' !== $b['blockName'] ) {
			$out[] = $b;
			continue;
		}
		if ( false !== $at && ! $done ) {
			$g = &$b['innerBlocks'][ $at ]['attrs'];
			if ( empty( $g['title'] ) ) {
				foreach ( array( 'eyebrow', 'title', 'text' ) as $k ) {
					if ( ! empty( $b['attrs'][ $k ] ) ) {
						$g[ $k ] = $b['attrs'][ $k ];
					}
					unset( $b['attrs'][ $k ] );
				}
			}
			unset( $g );
			$out[] = $b;
			$out[] = zv_gift_photos_section();
			$done  = true;
			continue;
		}
		$at = array_search( 'zv/steps', $kids, true );
		if ( false !== $at && 'Simple for you, lovely to receive' === ( $b['attrs']['title'] ?? '' ) ) {
			unset( $b['attrs']['background'] );
			if ( 'How it works' === ( $b['attrs']['eyebrow'] ?? '' ) ) {
				unset( $b['attrs']['eyebrow'] );
			}
			foreach ( $b['innerBlocks'][ $at ]['innerBlocks'] as &$s ) {
				if ( 'Add their name and a few words. We print nothing: it is all digital.' === ( $s['attrs']['text'] ?? '' ) ) {
					$s['attrs']['text'] = 'Add their name and a few words for the card.';
				}
			}
			unset( $s );
		}
		$at = array_search( 'zv/faq', $kids, true );
		if ( false !== $at && 'Good to know' === ( $b['innerBlocks'][ $at ]['attrs']['title'] ?? '' ) ) {
			$b['innerBlocks'][ $at ]['attrs']['layout'] = 'side';
			if ( 'Questions' === ( $b['innerBlocks'][ $at ]['attrs']['eyebrow'] ?? '' ) ) {
				unset( $b['innerBlocks'][ $at ]['attrs']['eyebrow'] );
			}
			$b['attrs']['padTop'] = false;
		}
		$out[] = $b;
	}
	return $done ? serialize_blocks( $out ) : null;
}

// Once, on the first request after the update. A fresh install gets the new page from zv_seed().
add_action( 'init', function () {
	if ( wp_installing() || ! get_option( 'zv_seeded' ) || get_option( 'zv_gift_page_v2' ) ) {
		return;
	}
	update_option( 'zv_gift_page_v2', '1' );
	$page = get_page_by_path( 'gift-cards' );
	$new  = $page ? zv_gift_page_update( $page->post_content ) : null;
	if ( null === $new ) {
		return;
	}
	kses_remove_filters();
	wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $new ) ) ); // the old version stays under Revisions
	kses_init();
	if ( 'demo' !== get_option( 'zv_seeded' ) ) {
		wp_schedule_single_event( time() + 5, 'zv_gift_photos' );
	}
}, 37 );

// Copy the photos from Wix into the media library in the background, one per run.
add_action( 'zv_gift_photos', function () {
	$page = get_page_by_path( 'gift-cards' );
	if ( $page ) {
		$list = array();
		foreach ( zv_gift_photos() as $p ) {
			$list[ $p[3] ] = array( $p[0], $p[3], $p[4], zv_gift_wix( $p ) );
		}
		zv_copy_next_photo( $page, $list, 'zv_gift_photos', 'zv_gift_photo_tries' );
	}
} );
