<?php
/**
 * QR codes for event tickets, made on our own server (no outside service sees the codes).
 *
 * zv_qr_matrix( $text )  -> rows of true/false (dark) modules, byte mode, error correction M,
 *                           versions 1 to 10 (up to 213 bytes).
 * zv_qr_png( $text )     -> PNG bytes, for emails.
 * zv_qr_svg( $text )     -> inline SVG, for pages.
 * Follows the QR Code standard (ISO/IEC 18004), written after Project Nayuki's reference code.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zv_qr_gf_mul( $x, $y ) {
	$z = 0;
	for ( $i = 7; $i >= 0; $i-- ) {
		$z = ( ( $z << 1 ) ^ ( ( $z >> 7 ) * 0x11D ) ) & 0xFF;
		$z ^= ( ( $y >> $i ) & 1 ) * $x;
	}
	return $z;
}

function zv_qr_rs_divisor( $degree ) {
	$r       = array_fill( 0, $degree, 0 );
	$r[ $degree - 1 ] = 1;
	$root    = 1;
	for ( $i = 0; $i < $degree; $i++ ) {
		for ( $j = 0; $j < $degree; $j++ ) {
			$r[ $j ] = zv_qr_gf_mul( $r[ $j ], $root );
			if ( $j + 1 < $degree ) {
				$r[ $j ] ^= $r[ $j + 1 ];
			}
		}
		$root = zv_qr_gf_mul( $root, 0x02 );
	}
	return $r;
}

function zv_qr_rs_remainder( $data, $div ) {
	$r = array_fill( 0, count( $div ), 0 );
	foreach ( $data as $b ) {
		$f = $b ^ array_shift( $r );
		$r[] = 0;
		foreach ( $div as $i => $d ) {
			$r[ $i ] ^= zv_qr_gf_mul( $d, $f );
		}
	}
	return $r;
}

function zv_qr_raw_modules( $ver ) {
	$r = ( 16 * $ver + 128 ) * $ver + 64;
	if ( $ver >= 2 ) {
		$n  = intdiv( $ver, 7 ) + 2;
		$r -= ( 25 * $n - 10 ) * $n - 55;
		if ( $ver >= 7 ) {
			$r -= 36;
		}
	}
	return $r;
}

function zv_qr_align_positions( $ver, $size ) {
	if ( 1 === $ver ) {
		return array();
	}
	$n    = intdiv( $ver, 7 ) + 2;
	$step = (int) ( ceil( ( $ver * 4 + 4 ) / ( $n * 2 - 2 ) ) * 2 );
	$out  = array( 6 );
	for ( $pos = $size - 7; count( $out ) < $n; $pos -= $step ) {
		array_splice( $out, 1, 0, array( $pos ) );
	}
	return $out;
}

/** @return bool[][] modules[y][x], true = dark. Null when the text is too long. */
function zv_qr_matrix( $text ) {
	$ecc_per_block = array( 0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26 ); // level M
	$num_blocks    = array( 0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5 );
	$bytes         = array_values( unpack( 'C*', (string) $text ) ?: array() );
	$len           = count( $bytes );
	$ver           = 0;
	for ( $v = 1; $v <= 10; $v++ ) {
		$cap = intdiv( zv_qr_raw_modules( $v ), 8 ) - $ecc_per_block[ $v ] * $num_blocks[ $v ];
		if ( 4 + ( $v < 10 ? 8 : 16 ) + $len * 8 <= $cap * 8 ) {
			$ver = $v;
			break;
		}
	}
	if ( ! $ver ) {
		return null;
	}
	$cap = intdiv( zv_qr_raw_modules( $ver ), 8 ) - $ecc_per_block[ $ver ] * $num_blocks[ $ver ];

	// Data bits: byte mode, count, data, terminator, padding.
	$bits = array();
	$put  = function ( $val, $n ) use ( &$bits ) {
		for ( $i = $n - 1; $i >= 0; $i-- ) {
			$bits[] = ( $val >> $i ) & 1;
		}
	};
	$put( 4, 4 );
	$put( $len, $ver < 10 ? 8 : 16 );
	foreach ( $bytes as $b ) {
		$put( $b, 8 );
	}
	$put( 0, min( 4, $cap * 8 - count( $bits ) ) );
	$put( 0, ( 8 - count( $bits ) % 8 ) % 8 );
	for ( $pad = 0xEC; count( $bits ) < $cap * 8; $pad ^= 0xEC ^ 0x11 ) {
		$put( $pad, 8 );
	}
	$data = array();
	foreach ( array_chunk( $bits, 8 ) as $c ) {
		$data[] = bindec( implode( '', $c ) );
	}

	// Error correction, split into blocks and interleaved.
	$nb      = $num_blocks[ $ver ];
	$eclen   = $ecc_per_block[ $ver ];
	$raw     = intdiv( zv_qr_raw_modules( $ver ), 8 );
	$nshort  = $nb - $raw % $nb;
	$shortl  = intdiv( $raw, $nb );
	$div     = zv_qr_rs_divisor( $eclen );
	$blocks  = array();
	for ( $i = 0, $k = 0; $i < $nb; $i++ ) {
		$dl  = $shortl - $eclen + ( $i < $nshort ? 0 : 1 );
		$dat = array_slice( $data, $k, $dl );
		$k  += $dl;
		$ecc = zv_qr_rs_remainder( $dat, $div );
		if ( $i < $nshort ) {
			$dat[] = 0;
		}
		$blocks[] = array_merge( $dat, $ecc );
	}
	$code = array();
	$bl   = count( $blocks[0] );
	for ( $i = 0; $i < $bl; $i++ ) {
		foreach ( $blocks as $j => $b ) {
			if ( $i !== $shortl - $eclen || $j >= $nshort ) {
				$code[] = $b[ $i ];
			}
		}
	}

	// Function patterns.
	$size = $ver * 4 + 17;
	$m    = array_fill( 0, $size, array_fill( 0, $size, false ) );
	$fn   = array_fill( 0, $size, array_fill( 0, $size, false ) );
	$set  = function ( $x, $y, $dark ) use ( &$m, &$fn ) {
		$m[ $y ][ $x ]  = (bool) $dark;
		$fn[ $y ][ $x ] = true;
	};
	for ( $i = 0; $i < $size; $i++ ) {
		$set( 6, $i, 0 === $i % 2 );
		$set( $i, 6, 0 === $i % 2 );
	}
	foreach ( array( array( 3, 3 ), array( $size - 4, 3 ), array( 3, $size - 4 ) ) as $f ) {
		for ( $dy = -4; $dy <= 4; $dy++ ) {
			for ( $dx = -4; $dx <= 4; $dx++ ) {
				$x = $f[0] + $dx;
				$y = $f[1] + $dy;
				if ( $x >= 0 && $x < $size && $y >= 0 && $y < $size ) {
					$d = max( abs( $dx ), abs( $dy ) );
					$set( $x, $y, 2 !== $d && 4 !== $d );
				}
			}
		}
	}
	$al = zv_qr_align_positions( $ver, $size );
	$na = count( $al );
	for ( $i = 0; $i < $na; $i++ ) {
		for ( $j = 0; $j < $na; $j++ ) {
			if ( ( 0 === $i && 0 === $j ) || ( 0 === $i && $na - 1 === $j ) || ( $na - 1 === $i && 0 === $j ) ) {
				continue;
			}
			for ( $dy = -2; $dy <= 2; $dy++ ) {
				for ( $dx = -2; $dx <= 2; $dx++ ) {
					$set( $al[ $i ] + $dx, $al[ $j ] + $dy, 1 !== max( abs( $dx ), abs( $dy ) ) );
				}
			}
		}
	}
	$format = function ( $mask ) use ( $set, $size ) {
		$d   = ( 0 << 3 ) | $mask; // level M = 0
		$rem = $d;
		for ( $i = 0; $i < 10; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 9 ) * 0x537 );
		}
		$b  = ( ( $d << 10 ) | ( $rem & 0x3FF ) ) ^ 0x5412;
		$gb = fn( $i ) => ( $b >> $i ) & 1;
		for ( $i = 0; $i <= 5; $i++ ) {
			$set( 8, $i, $gb( $i ) );
		}
		$set( 8, 7, $gb( 6 ) );
		$set( 8, 8, $gb( 7 ) );
		$set( 7, 8, $gb( 8 ) );
		for ( $i = 9; $i < 15; $i++ ) {
			$set( 14 - $i, 8, $gb( $i ) );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$set( $size - 1 - $i, 8, $gb( $i ) );
		}
		for ( $i = 8; $i < 15; $i++ ) {
			$set( 8, $size - 15 + $i, $gb( $i ) );
		}
		$set( 8, $size - 8, 1 );
	};
	$format( 0 );
	if ( $ver >= 7 ) {
		$rem = $ver;
		for ( $i = 0; $i < 12; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 11 ) * 0x1F25 );
		}
		$b = ( $ver << 12 ) | ( $rem & 0xFFF );
		for ( $i = 0; $i < 18; $i++ ) {
			$bit = ( $b >> $i ) & 1;
			$a   = $size - 11 + $i % 3;
			$c   = intdiv( $i, 3 );
			$set( $a, $c, $bit );
			$set( $c, $a, $bit );
		}
	}

	// Data modules, zigzag from the bottom right.
	$i     = 0;
	$total = count( $code ) * 8;
	for ( $right = $size - 1; $right >= 1; $right -= 2 ) {
		if ( 6 === $right ) {
			$right = 5;
		}
		for ( $v = 0; $v < $size; $v++ ) {
			for ( $j = 0; $j < 2; $j++ ) {
				$x  = $right - $j;
				$up = 0 === ( ( $right + 1 ) & 2 );
				$y  = $up ? $size - 1 - $v : $v;
				if ( ! $fn[ $y ][ $x ] && $i < $total ) {
					$m[ $y ][ $x ] = (bool) ( ( $code[ $i >> 3 ] >> ( 7 - ( $i & 7 ) ) ) & 1 );
					$i++;
				}
			}
		}
	}

	// Pick the mask with the lowest penalty (runs, 2x2 blocks, dark balance).
	$masks = array(
		fn( $x, $y ) => 0 === ( $x + $y ) % 2,
		fn( $x, $y ) => 0 === $y % 2,
		fn( $x, $y ) => 0 === $x % 3,
		fn( $x, $y ) => 0 === ( $x + $y ) % 3,
		fn( $x, $y ) => 0 === ( intdiv( $x, 3 ) + intdiv( $y, 2 ) ) % 2,
		fn( $x, $y ) => 0 === $x * $y % 2 + $x * $y % 3,
		fn( $x, $y ) => 0 === ( $x * $y % 2 + $x * $y % 3 ) % 2,
		fn( $x, $y ) => 0 === ( ( $x + $y ) % 2 + $x * $y % 3 ) % 2,
	);
	$base = $m;
	$best = null;
	$bestm = 0;
	foreach ( $masks as $k => $mf ) {
		$m = $base;
		for ( $y = 0; $y < $size; $y++ ) {
			for ( $x = 0; $x < $size; $x++ ) {
				if ( ! $fn[ $y ][ $x ] && $mf( $x, $y ) ) {
					$m[ $y ][ $x ] = ! $m[ $y ][ $x ];
				}
			}
		}
		$format( $k );
		$p = zv_qr_penalty( $m, $size );
		if ( null === $best || $p < $best ) {
			$best  = $p;
			$bestm = $k;
			$keep  = $m;
		}
	}
	return $keep;
}

function zv_qr_penalty( $m, $size ) {
	$p    = 0;
	$dark = 0;
	for ( $a = 0; $a < $size; $a++ ) {
		$runr = 1;
		$runc = 1;
		for ( $b = 0; $b < $size; $b++ ) {
			$dark += $m[ $a ][ $b ] ? 1 : 0;
			if ( $b > 0 ) {
				if ( $m[ $a ][ $b ] === $m[ $a ][ $b - 1 ] ) {
					$runr++;
					if ( 5 === $runr ) {
						$p += 3;
					} elseif ( $runr > 5 ) {
						$p++;
					}
				} else {
					$runr = 1;
				}
				if ( $m[ $b ][ $a ] === $m[ $b - 1 ][ $a ] ) {
					$runc++;
					if ( 5 === $runc ) {
						$p += 3;
					} elseif ( $runc > 5 ) {
						$p++;
					}
				} else {
					$runc = 1;
				}
			}
			if ( $a > 0 && $b > 0 && $m[ $a ][ $b ] === $m[ $a - 1 ][ $b ] && $m[ $a ][ $b ] === $m[ $a ][ $b - 1 ] && $m[ $a ][ $b ] === $m[ $a - 1 ][ $b - 1 ] ) {
				$p += 3;
			}
		}
	}
	$total = $size * $size;
	$k     = (int) ceil( abs( $dark * 20 - $total * 10 ) / $total ) - 1;
	return $p + max( 0, $k ) * 10;
}

/** PNG bytes: black on white, $scale pixels per module, 4-module quiet zone. */
function zv_qr_png( $text, $scale = 8 ) {
	$m = zv_qr_matrix( $text );
	if ( ! $m ) {
		return '';
	}
	$n   = count( $m );
	$q   = 4;
	$w   = ( $n + 2 * $q ) * $scale;
	$raw = '';
	for ( $py = 0; $py < $w; $py++ ) {
		$y    = intdiv( $py, $scale ) - $q;
		$line = "\0";
		for ( $mx = -$q; $mx < $n + $q; $mx++ ) {
			$dark  = $y >= 0 && $y < $n && $mx >= 0 && $mx < $n && $m[ $y ][ $mx ];
			$line .= str_repeat( $dark ? "\x00" : "\xFF", $scale );
		}
		$raw .= $line;
	}
	$chunk = fn( $type, $data ) => pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
	return "\x89PNG\r\n\x1a\n" . $chunk( 'IHDR', pack( 'NNCCCCC', $w, $w, 8, 0, 0, 0, 0 ) ) . $chunk( 'IDAT', gzcompress( $raw, 9 ) ) . $chunk( 'IEND', '' );
}

/** Inline SVG (one path), for the confirmation page. */
function zv_qr_svg( $text, $px = 140, $label = 'Ticket QR code' ) {
	$m = zv_qr_matrix( $text );
	if ( ! $m ) {
		return '';
	}
	$n = count( $m );
	$d = '';
	foreach ( $m as $y => $row ) {
		foreach ( $row as $x => $dark ) {
			if ( $dark ) {
				$d .= 'M' . $x . ' ' . $y . 'h1v1h-1z';
			}
		}
	}
	return '<svg class="tk-qr" role="img" aria-label="' . esc_attr( $label ) . '" width="' . (int) $px . '" height="' . (int) $px . '" viewBox="-4 -4 ' . ( $n + 8 ) . ' ' . ( $n + 8 ) . '" shape-rendering="crispEdges"><rect x="-4" y="-4" width="' . ( $n + 8 ) . '" height="' . ( $n + 8 ) . '" fill="#fff"/><path d="' . $d . '" fill="#191919"/></svg>';
}
