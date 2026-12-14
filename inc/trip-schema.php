<?php
/**
 * Structured data (JSON-LD) for trip pages.
 *
 * One @graph in <head> on every trip page:
 *   - Organization          the operator (name, logo, phones, offices, social profiles)
 *   - TouristTrip + Product the trip: photos, description, facts, day-by-day itinerary,
 *                           start point, price range and every upcoming departure as an offer
 *   - FAQPage               the trip's questions, when it has any
 *   - BreadcrumbList        Home / region / trip (skipped when Rank Math or Yoast is active,
 *                           because they already print one)
 *
 * Everything comes from fields the editor already fills in; nothing new to enter.
 * Ratings: only this trip's own reviews that carry a rating are marked up,
 * never the site-wide Tripadvisor score.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Plain text, trimmed to a word count.
 */
function trekways_schema_text( $html, $words = 0 ) {
	$t = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( (string) $html ) ) ) );
	return $words ? wp_trim_words( $t, $words, '...' ) : $t;
}

/**
 * The operator, shared by every trip.
 */
function trekways_schema_org() {
	$home = home_url( '/' );
	$org  = array(
		'@type' => 'TravelAgency',
		'@id'   => $home . '#organization',
		'name'  => get_bloginfo( 'name' ),
		'url'   => $home,
	);
	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo && wp_get_attachment_image_url( $logo, 'full' ) ) {
		$org['logo'] = wp_get_attachment_image_url( $logo, 'full' );
	} elseif ( get_site_icon_url( 512 ) ) {
		$org['logo'] = get_site_icon_url( 512 );
	}
	if ( ! empty( $org['logo'] ) ) {
		$org['image'] = $org['logo'];
	}

	$offices = get_posts( array( 'post_type' => 'tw_office', 'post_status' => 'publish', 'numberposts' => 12, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ) ) );
	$points  = array();
	foreach ( $offices as $o ) {
		$ph = trim( (string) get_post_meta( $o->ID, '_office_phone', true ) );
		$em = trim( (string) get_post_meta( $o->ID, '_office_email', true ) );
		$ad = trim( (string) get_post_meta( $o->ID, '_office_address', true ) );
		if ( $ph && empty( $org['telephone'] ) ) {
			$org['telephone'] = $ph;
		}
		if ( $em && empty( $org['email'] ) ) {
			$org['email'] = $em;
		}
		if ( $ad && empty( $org['address'] ) ) {
			$cc             = array( 'np' => 'NP', 'us' => 'US' );
			$fl             = (string) get_post_meta( $o->ID, '_office_flag', true );
			$org['address'] = array_filter( array(
				'@type'          => 'PostalAddress',
				'streetAddress'  => $ad,
				'addressCountry' => $cc[ $fl ] ?? '',
			) );
		}
		if ( $ph || $em ) {
			$points[] = array_filter( array(
				'@type'       => 'ContactPoint',
				'contactType' => 'customer service',
				'name'        => get_the_title( $o ),
				'telephone'   => $ph,
				'email'       => $em,
			) );
		}
	}
	if ( $points ) {
		$org['contactPoint'] = $points;
	}

	$same = array();
	if ( function_exists( 'trekways_footer_networks' ) ) {
		foreach ( array_keys( trekways_footer_networks() ) as $k ) {
			$u = trim( (string) get_theme_mod( 'trekways_social_' . $k, '' ) );
			if ( $u && preg_match( '#^https?://#i', $u ) ) {
				$same[] = esc_url_raw( $u );
			}
		}
	}
	$ta = function_exists( 'trekways_reviews_mod' ) ? trim( (string) trekways_reviews_mod( 'listing_url' ) ) : '';
	if ( $ta && preg_match( '#^https?://#i', $ta ) ) {
		$same[] = esc_url_raw( $ta );
	}
	if ( $same ) {
		$org['sameAs'] = array_values( array_unique( $same ) );
	}
	return $org;
}

/**
 * The full graph for one trip.
 */
function trekways_schema_trip( $post ) {
	$id   = $post->ID;
	$url  = get_permalink( $post );
	$home = home_url( '/' );
	$m    = function ( $k ) use ( $id ) {
		return trim( (string) get_post_meta( $id, $k, true ) );
	};
	$num  = function ( $v ) {
		return (int) preg_replace( '/[^\d]/', '', (string) $v );
	};

	// Description: excerpt, else the start of the overview.
	$desc = has_excerpt( $post ) ? trekways_schema_text( $post->post_excerpt ) : trekways_schema_text( $post->post_content, 60 );

	// Photos: featured first, then the gallery.
	$imgs = array();
	if ( has_post_thumbnail( $post ) ) {
		$imgs[] = wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'full' );
	}
	foreach ( trekways_trip_list( $id, '_trip_gallery' ) as $g ) {
		$u = wp_get_attachment_image_url( (int) $g, 'full' );
		if ( $u ) {
			$imgs[] = $u;
		}
	}
	$imgs = array_slice( array_values( array_unique( array_filter( $imgs ) ) ), 0, 10 );

	$trip = array(
		'@type'    => array( 'TouristTrip', 'Product' ),
		'@id'      => $url . '#trip',
		'name'     => get_the_title( $post ),
		'url'      => $url,
		'provider' => array( '@id' => $home . '#organization' ),
		'brand'    => array( '@id' => $home . '#organization' ),
	);
	if ( $desc ) {
		$trip['description'] = $desc;
	}
	if ( $imgs ) {
		$trip['image'] = $imgs;
	}

	$region = trekways_trip_region( $id );
	if ( $region ) {
		$trip['category'] = $region->name;
	}
	$type = $m( '_trip_activity' );
	if ( $type ) {
		$trip['touristType'] = $type;
	}
	$start = $m( '_trip_start_end' );
	if ( $start ) {
		$trip['tripOrigin'] = array( '@type' => 'Place', 'name' => $start );
	}

	// Facts as name/value pairs.
	$facts = array(
		'Duration'        => $m( '_trip_duration' ),
		'Difficulty'      => $m( '_trip_difficulty' ),
		'Maximum altitude' => trim( $m( '_trip_altitude' ) . ( $m( '_trip_peak_name' ) ? ' (' . $m( '_trip_peak_name' ) . ')' : '' ) ),
		'Group size'      => $m( '_trip_group_size' ),
		'Best season'     => $m( '_trip_season' ),
		'Walking per day' => $m( '_trip_walking' ),
		'Accommodation'   => $m( '_trip_accommodation' ),
		'Meals'           => $m( '_trip_meals' ),
		'Transport'       => $m( '_trip_transport' ),
		'Start and end'   => $start,
		'Permits'         => $m( '_trip_permits' ),
		'Distance'        => $m( '_trip_distance' ),
		'Included'        => implode( '; ', trekways_trip_lines( $id, '_trip_includes' ) ),
		'Not included'    => implode( '; ', trekways_trip_lines( $id, '_trip_excludes' ) ),
		'Highlights'      => implode( '; ', trekways_trip_lines( $id, '_trip_highlights' ) ),
	);
	$props = array();
	foreach ( $facts as $k => $v ) {
		if ( '' !== $v ) {
			$props[] = array( '@type' => 'PropertyValue', 'name' => $k, 'value' => $v );
		}
	}
	if ( $props ) {
		$trip['additionalProperty'] = $props;
	}

	// Itinerary: one list item per day.
	$days = trekways_trip_list( $id, '_trip_itinerary' );
	if ( $days ) {
		$items = array();
		foreach ( array_values( $days ) as $i => $d ) {
			$text = trim( ( $d['sub'] ? $d['sub'] . '. ' : '' ) . trekways_schema_text( $d['desc'], 60 ) );
			$bits = array();
			if ( $d['alt'] ) {
				$bits[] = 'Overnight altitude ' . number_format( (int) $d['alt'] ) . ' m';
			}
			if ( $d['walk'] ) {
				$bits[] = 'Walking ' . $d['walk'];
			}
			if ( $d['stay'] ) {
				$bits[] = 'Stay: ' . $d['stay'];
			}
			if ( $bits ) {
				$text = trim( $text . ' ' . implode( '. ', $bits ) . '.' );
			}
			$item = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => 'Day ' . ( $i + 1 ) . ': ' . $d['title'],
			);
			if ( $text ) {
				$item['description'] = $text;
			}
			$items[] = $item;
		}
		$trip['itinerary'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $items ),
			'itemListElement' => $items,
		);
	}

	// Prices: the "from" price, group tiers and upcoming departures.
	$prices = array();
	$base   = $num( $m( '_trip_price' ) );
	if ( $base ) {
		$prices[] = $base;
	}
	foreach ( trekways_trip_list( $id, '_trip_tiers' ) as $t ) {
		if ( (int) $t['price'] ) {
			$prices[] = (int) $t['price'];
		}
	}
	$deps   = trekways_trip_departures( $id );
	$offers = array();
	$avail  = array(
		'guaranteed' => 'https://schema.org/InStock',
		'available'  => 'https://schema.org/InStock',
		'limited'    => 'https://schema.org/LimitedAvailability',
		'soldout'    => 'https://schema.org/SoldOut',
	);
	$days_n = trekways_trip_days( $id );
	foreach ( $deps as $d ) {
		if ( ! $d['price'] ) {
			continue;
		}
		$prices[] = $d['price'];
		$o        = array(
			'@type'           => 'Offer',
			'name'            => 'Departure ' . $d['date'],
			'price'           => (string) $d['price'],
			'priceCurrency'   => 'USD',
			'availability'    => $avail[ $d['status'] ],
			'priceValidUntil' => $d['date'],
			'url'             => $url . '#tw-dates',
			'validThrough'    => $d['date'],
		);
		if ( null !== $d['left'] ) {
			$o['inventoryLevel'] = array( '@type' => 'QuantitativeValue', 'value' => (int) $d['left'] );
		}
		$o['itemOffered'] = array_filter( array(
			'@type'         => 'TouristTrip',
			'name'          => get_the_title( $post ) . ', ' . $d['date'],
			'departureTime' => $d['date'],
			'arrivalTime'   => $days_n > 1 ? gmdate( 'Y-m-d', strtotime( $d['date'] . ' +' . ( $days_n - 1 ) . ' days' ) ) : '',
		) );
		$offers[] = $o;
	}
	if ( $prices ) {
		$agg = array(
			'@type'         => 'AggregateOffer',
			'priceCurrency' => 'USD',
			'lowPrice'      => (string) min( $prices ),
			'highPrice'     => (string) max( $prices ),
			'availability'  => 'https://schema.org/InStock',
			'url'           => $url,
			'seller'        => array( '@id' => $home . '#organization' ),
		);
		if ( $offers ) {
			$agg['offerCount'] = count( $offers );
			$agg['offers']     = $offers;
		}
		$trip['offers'] = $agg;
	}

	// Reviews: only the ones with a real rating count for Google.
	$rated = array();
	foreach ( trekways_trip_list( $id, '_trip_reviews' ) as $r ) {
		if ( (int) $r['rating'] < 1 || ! $r['name'] || ! $r['text'] ) {
			continue;
		}
		$rv = array(
			'@type'        => 'Review',
			'author'       => array( '@type' => 'Person', 'name' => $r['name'] ),
			'reviewBody'   => wp_trim_words( $r['text'], 80, '...' ),
			'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => (int) $r['rating'], 'bestRating' => 5, 'worstRating' => 1 ),
		);
		if ( ! empty( $r['month'] ) ) {
			$rv['datePublished'] = $r['month'] . '-01';
		}
		if ( mb_strlen( (string) $r['title'] ) > 4 ) {
			$rv['name'] = $r['title'];
		}
		$rated[] = $rv;
	}
	if ( $rated ) {
		$sum = 0;
		foreach ( $rated as $rv ) {
			$sum += $rv['reviewRating']['ratingValue'];
		}
		$trip['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => round( $sum / count( $rated ), 1 ),
			'reviewCount' => count( $rated ),
			'bestRating'  => 5,
			'worstRating' => 1,
		);
		$trip['review'] = array_slice( $rated, 0, 10 );
	}

	$graph = array( trekways_schema_org(), $trip );

	// FAQ.
	$faq = trekways_trip_list( $id, '_trip_faq' );
	if ( $faq ) {
		$qs = array();
		foreach ( $faq as $q ) {
			$qs[] = array(
				'@type'          => 'Question',
				'name'           => $q['q'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => trekways_schema_text( $q['a'] ) ),
			);
		}
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => $url . '#faq',
			'url'        => $url,
			'mainEntity' => $qs,
		);
	}

	// Breadcrumbs, unless an SEO plugin already prints them.
	$seo_plugin = defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' );
	if ( ! apply_filters( 'trekways_schema_breadcrumbs', ! $seo_plugin ) ) {
		return $graph;
	}
	$crumbs = array( array( get_bloginfo( 'name' ), $home ) );
	if ( $region ) {
		foreach ( array_reverse( get_ancestors( $region->term_id, 'region' ) ) as $anc ) {
			$t = get_term( $anc, 'region' );
			if ( $t && ! is_wp_error( $t ) ) {
				$crumbs[] = array( $t->name, get_term_link( $t ) );
			}
		}
		$crumbs[] = array( $region->name, get_term_link( $region ) );
	}
	$crumbs[] = array( get_the_title( $post ), $url );
	$list     = array();
	foreach ( $crumbs as $i => $c ) {
		if ( is_wp_error( $c[1] ) ) {
			continue;
		}
		$list[] = array( '@type' => 'ListItem', 'position' => count( $list ) + 1, 'name' => $c[0], 'item' => $c[1] );
	}
	$graph[] = array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list );

	return $graph;
}

/**
 * Print it in <head>.
 */
function trekways_schema_print() {
	if ( ! is_singular( 'trip' ) ) {
		return;
	}
	$graph = apply_filters( 'trekways_trip_schema', trekways_schema_trip( get_queried_object() ) );
	if ( ! $graph ) {
		return;
	}
	$json = wp_json_encode(
		array( '@context' => 'https://schema.org', '@graph' => $graph ),
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
	);
	echo "\n<script type=\"application/ld+json\">" . $json . "</script>\n"; // phpcs:ignore -- JSON with tags hex-escaped.
}
add_action( 'wp_head', 'trekways_schema_print', 20 );