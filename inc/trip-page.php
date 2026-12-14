<?php
/**
 * Single trip page: front-end assets and render helpers for single-trip.php.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * CSS + JS only on trip pages: about 4 KB JS + 7.5 KB CSS gzipped, no libraries.
 */
function trekways_trip_assets() {
	if ( ! is_singular( 'trip' ) ) {
		return;
	}
	$id = get_queried_object_id();
	wp_enqueue_style( 'trekways-trip', TREKWAYS_URI . '/css/trip.css', array( 'trekways-style' ), filemtime( TREKWAYS_DIR . '/css/trip.css' ) );
	wp_enqueue_script( 'trekways-trip', TREKWAYS_URI . '/js/trip.js', array(), filemtime( TREKWAYS_DIR . '/js/trip.js' ), true );

	$tiers = array();
	foreach ( trekways_trip_list( $id, '_trip_tiers' ) as $t ) {
		$tiers[] = array( (int) $t['from'], (int) $t['to'], (int) $t['price'] );
	}
	$dates = array();
	foreach ( trekways_trip_departures( $id ) as $d ) {
		$dates[] = $d['date'];
	}
	wp_add_inline_script( 'trekways-trip', 'window.twTrip=' . wp_json_encode( array(
		'days'  => max( 1, trekways_trip_days( $id ) ),
		'lead'  => (int) apply_filters( 'trekways_trip_lead_days', 14 ),
		'maxPax' => (int) apply_filters( 'trekways_trip_max_pax', 16 ),
		'today' => current_time( 'Y-m-d' ),
		'base'  => (int) preg_replace( '/[^\d]/', '', (string) get_post_meta( $id, '_trip_price', true ) ),
		'tiers' => $tiers,
		'fixed' => $dates,
	) ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'trekways_trip_assets' );

/**
 * Line icons (24px grid, stroke only).
 */
function trekways_trip_icon( $name ) {
	$p = array(
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'grade'  => '<path d="M4 20v-5M10 20v-9M16 20V7M22 20V3"/>',
		'peak'   => '<path d="M2 20 9 8l4 6 3-4 6 10z"/>',
		'group'  => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 5.5a3 3 0 0 1 0 5.6M21 20c0-2.6-1.6-4.8-4-5.6"/>',
		'sun'    => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
		'bed'    => '<path d="M3 19V6M3 14h18v5M7 14v-3h7a3 3 0 0 1 3 3"/>',
		'meal'   => '<path d="M6 3v7a3 3 0 0 0 6 0V3M9 3v18M17 3c-2 1.5-3 4-3 7h3v11"/>',
		'plane'  => '<path d="M10.5 13 3 11l-1-2 9 .5L15 3h2l-1.5 7.5L21 11l1 2-6.5.5L17 21h-2z"/>',
		'pin'    => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'boot'   => '<path d="M7 3h5v8l6 3a3 3 0 0 1 2 3v2H4V8z"/><path d="M4 15h16"/>',
		'walk'   => '<circle cx="13" cy="4" r="2"/><path d="m9 21 2-6 3 3v3M7 12l3-4 4 1 2 3h3M10 8l-1 5"/>',
		'route'  => '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h7a3.5 3.5 0 0 0 0-7H9a3.5 3.5 0 0 1 0-7h7"/>',
		'permit' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
		'check'  => '<path d="M5 12.5l4.5 4.5L19 7"/>',
		'chev'   => '<path d="M6 9l6 6 6-6"/>',
		'cal'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/>',
		'edit'   => '<path d="M3 6h18M3 12h12M3 18h7M18 13v8M14 17h8"/>',
		'down'   => '<path d="M12 3v12M6.5 10 12 15.5 17.5 10M4 20h16"/>',
		'wa'     => '<path d="M12 2.5a9.5 9.5 0 0 0-8.2 14.3L2.5 21.5l4.8-1.3A9.5 9.5 0 1 0 12 2.5Z"/><path d="M8.6 7.6c.3-.6.6-.6.9-.6h.6c.2 0 .4 0 .6.5l.8 2c0 .2.1.4 0 .6l-.4.7c-.1.2-.1.4 0 .6.6 1 1.5 1.9 2.6 2.5.2.1.4.1.6-.1l.7-.9c.2-.2.4-.3.6-.2l1.9.9c.3.1.4.3.4.5 0 .7-.3 1.4-.9 1.8-.7.4-1.9.4-3.2-.2a9 9 0 0 1-4.3-4c-.8-1.5-1-2.8-.5-3.9Z"/>',
	);
	if ( ! isset( $p[ $name ] ) ) {
		return '';
	}
	return '<svg class="tw-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>';
}

/**
 * Difficulty as a 4-bar meter.
 */
function trekways_trip_meter( $level ) {
	$n   = array_search( $level, array( 'Easy', 'Moderate', 'Challenging', 'Strenuous' ), true );
	$n   = false === $n ? 0 : $n + 1;
	$out = '<span class="tp-meter" aria-hidden="true">';
	for ( $i = 1; $i <= 4; $i++ ) {
		$out .= '<i' . ( $i <= $n ? ' class="on"' : '' ) . '></i>';
	}
	return $out . '</span>';
}

/**
 * Altitude profile as inline SVG. Needs 2 or more days with an altitude.
 *
 * @param array  $days      Itinerary rows.
 * @param int    $peak_day  Day the highest point is reached (0 = none).
 * @param int    $peak_alt  Highest point in metres.
 * @param string $peak_name Name of the highest point.
 */
function trekways_trip_alt_svg( $days, $peak_day, $peak_alt, $peak_name ) {
	$pts = array();
	foreach ( array_values( $days ) as $i => $d ) {
		if ( '' !== $d['alt'] && (int) $d['alt'] > 0 ) {
			$pts[ $i ] = (int) $d['alt'];
		}
	}
	$count = count( $days );
	if ( count( $pts ) < 2 || $count < 2 ) {
		return '';
	}
	$hi  = max( max( $pts ), $peak_alt );
	$lo  = min( $pts );
	$max = (int) ( ceil( ( $hi + 300 ) / 1000 ) * 1000 );
	$min = (int) max( 0, floor( ( $lo - 300 ) / 1000 ) * 1000 );
	$w   = 760;
	$h   = 230;
	$l   = 46;
	$r   = 14;
	$t   = 26;
	$b   = 30;
	$x   = function ( $i ) use ( $w, $l, $r, $count ) {
		return round( $l + ( $w - $l - $r ) * $i / ( $count - 1 ), 1 );
	};
	$y   = function ( $a ) use ( $h, $t, $b, $min, $max ) {
		return round( $t + ( $h - $t - $b ) * ( 1 - ( $a - $min ) / ( $max - $min ) ), 1 );
	};

	// Peak sits just before the overnight point of its day.
	$pi   = $peak_day - 1;
	$peak = ( $peak_day > 1 && $peak_alt > 0 && isset( $pts[ $pi ] ) && $peak_alt > $pts[ $pi ] );
	$px   = $peak ? round( $x( $pi ) - ( $x( 1 ) - $x( 0 ) ) * 0.35, 1 ) : 0;
	$py   = $peak ? $y( $peak_alt ) : 0;

	$line = array();
	foreach ( $pts as $i => $a ) {
		if ( $peak && $i === $pi ) {
			$line[] = $px . ' ' . $py;
		}
		$line[] = $x( $i ) . ' ' . $y( $a );
	}
	$path  = 'M' . implode( ' L', $line );
	$first = array_key_first( $pts );
	$lastk = array_key_last( $pts );

	$o  = '<svg class="tw-alt__svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr__( 'Altitude profile by day', 'trekways' ) . '">';
	$o .= '<defs><linearGradient id="twAltFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8B6FE8" stop-opacity=".35"/><stop offset="1" stop-color="#8B6FE8" stop-opacity="0"/></linearGradient></defs><g class="grid">';
	$step = ( $max - $min ) > 6000 ? 2000 : 1000;
	for ( $a = $min + $step; $a < $max; $a += $step ) {
		$o .= '<line x1="' . $l . '" x2="' . ( $w - $r ) . '" y1="' . $y( $a ) . '" y2="' . $y( $a ) . '"/><text x="' . ( $l - 8 ) . '" y="' . ( $y( $a ) + 4 ) . '" text-anchor="end">' . esc_html( ( $a / 1000 ) . 'k' ) . '</text>';
	}
	$o    .= '</g><g class="days">';
	$every = $count > 22 ? 3 : ( $count > 14 ? 2 : 1 );
	for ( $i = 0; $i < $count; $i++ ) {
		if ( 0 === $i % $every || $i === $count - 1 ) {
			$o .= '<text x="' . $x( $i ) . '" y="' . ( $h - 8 ) . '" text-anchor="middle">' . ( $i + 1 ) . '</text>';
		}
	}
	$o .= '</g><path class="area" d="' . esc_attr( $path . ' L' . $x( $lastk ) . ' ' . ( $h - $b ) . ' L' . $x( $first ) . ' ' . ( $h - $b ) . 'Z' ) . '"/><path class="line" d="' . esc_attr( $path ) . '"/>';
	if ( $peak ) {
		$label = trim( $peak_name . ' ' . number_format_i18n( $peak_alt ) . ' m' );
		$right = $px > $w / 2;
		$o    .= '<g class="peak"><circle cx="' . $px . '" cy="' . $py . '" r="5"/><text x="' . ( $right ? $px - 8 : $px + 8 ) . '" y="' . ( $py - 10 ) . '" text-anchor="' . ( $right ? 'end' : 'start' ) . '">' . esc_html( $label ) . '</text></g>';
	}
	foreach ( $pts as $i => $a ) {
		/* translators: 1: day number, 2: altitude. */
		$lbl = sprintf( __( 'Day %1$d, %2$s m', 'trekways' ), $i + 1, number_format_i18n( $a ) );
		$o  .= '<circle class="pt" data-d="' . ( $i + 1 ) . '" cx="' . $x( $i ) . '" cy="' . $y( $a ) . '" r="4.5" tabindex="0" role="button" aria-label="' . esc_attr( $lbl ) . '"><title>' . esc_html( $lbl ) . '</title></circle>';
	}
	return $o . '</svg>';
}

/**
 * Deepest region term of a trip (e.g. Everest Region rather than Nepal).
 */
function trekways_trip_region( $post_id ) {
	$terms = get_the_terms( $post_id, 'region' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	usort( $terms, function ( $a, $b ) {
		return count( get_ancestors( $b->term_id, 'region' ) ) - count( get_ancestors( $a->term_id, 'region' ) );
	} );
	return $terms[0];
}

/**
 * Short date, e.g. 15 Sep 2027.
 */
function trekways_trip_date( $ymd, $offset = 0 ) {
	$ts = strtotime( $ymd . ' 12:00:00 UTC' ) + $offset * DAY_IN_SECONDS;
	return wp_date( 'j M Y', $ts, new DateTimeZone( 'UTC' ) );
}