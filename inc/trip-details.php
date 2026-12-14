<?php
/**
 * Single trip page: editor fields and data helpers.
 *
 * Adds one tabbed "Trip page" box to the Trip editor:
 *   Photos     - gallery (drag to order, click to set focal point), route map, PDF
 *   Overview   - fact tiles, highlights, highest point for the altitude chart
 *   Itinerary  - one row per day, with up to 3 photos per day
 *   Prices/FAQ - group price tiers and questions
 *
 * Meta keys (all on the trip post):
 *   _trip_gallery    array of attachment IDs
 *   _trip_route_map  attachment ID
 *   _trip_pdf        attachment ID
 *   _trip_walking, _trip_accommodation, _trip_meals, _trip_transport,
 *   _trip_start_end, _trip_activity, _trip_permits   text
 *   _trip_highlights text, one per line
 *   _trip_peak_day   int, _trip_peak_name text (altitude comes from _trip_altitude)
 *   _trip_itinerary  array of { title, sub, desc, alt, walk, meals, stay, pics: [ { id, cap } ] }
 *   _trip_tiers      array of { from, to, price }
 *   _trip_faq        array of { q, a }
 * Focal points are stored on the image itself (_tw_focal = "x y", percent),
 * so the same photo crops the same way everywhere it is used.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------
 * Field lists.
 * ------------------------------------------------------------- */

function trekways_trip_fact_fields() {
	return array(
		'_trip_walking'       => array( __( 'Walking per day', 'trekways' ), '5-7 hours' ),
		'_trip_accommodation' => array( __( 'Accommodation', 'trekways' ), 'Hotel and teahouses' ),
		'_trip_meals'         => array( __( 'Meals', 'trekways' ), 'All meals on the trek' ),
		'_trip_transport'     => array( __( 'Transport', 'trekways' ), 'Flights and private car' ),
		'_trip_start_end'     => array( __( 'Start / end', 'trekways' ), 'Kathmandu' ),
		'_trip_activity'      => array( __( 'Activity', 'trekways' ), 'Trekking, sightseeing' ),
		'_trip_permits'       => array( __( 'Permits', 'trekways' ), 'National park, local area' ),
		'_trip_distance'      => array( __( 'Distance', 'trekways' ), '120 km' ),
	);
}

/* ---------------------------------------------------------------
 * Focal point helpers.
 * ------------------------------------------------------------- */

/**
 * Focal point of an image as array( x, y ) in percent.
 */
function trekways_focal( $id ) {
	$v = (string) get_post_meta( (int) $id, '_tw_focal', true );
	if ( preg_match( '/^(\d{1,3}) (\d{1,3})$/', $v, $m ) ) {
		return array( min( 100, (int) $m[1] ), min( 100, (int) $m[2] ) );
	}
	return array( 50, 50 );
}

/**
 * CSS for object-position.
 */
function trekways_focal_css( $id ) {
	$f = trekways_focal( $id );
	return 'object-position:' . $f[0] . '% ' . $f[1] . '%';
}

/**
 * Image tag with the focal point applied.
 */
function trekways_focal_img( $id, $size, $attr = array() ) {
	$attr['style'] = trekways_focal_css( $id ) . ( isset( $attr['style'] ) ? ';' . $attr['style'] : '' );
	return wp_get_attachment_image( (int) $id, $size, false, $attr );
}

/* ---------------------------------------------------------------
 * Data getters used by single-trip.php.
 * ------------------------------------------------------------- */

function trekways_trip_list( $post_id, $key ) {
	$v = get_post_meta( $post_id, $key, true );
	return is_array( $v ) ? $v : array();
}

function trekways_trip_lines( $post_id, $key ) {
	$v = (string) get_post_meta( $post_id, $key, true );
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $v ) ) ) );
}

/**
 * Number of days, from the Duration field, else the itinerary length.
 */
function trekways_trip_days( $post_id ) {
	if ( preg_match( '/\d+/', (string) get_post_meta( $post_id, '_trip_duration', true ), $m ) ) {
		return (int) $m[0];
	}
	return count( trekways_trip_list( $post_id, '_trip_itinerary' ) );
}

/**
 * Upcoming fixed departures for one trip, with status.
 * Status: guaranteed | available | limited (3 seats or fewer) | soldout.
 */
function trekways_trip_departures( $post_id ) {
	$rows  = trekways_trip_list( $post_id, '_trip_departures' );
	$today = current_time( 'Y-m-d' );
	$base  = (int) preg_replace( '/[^\d]/', '', (string) get_post_meta( $post_id, '_trip_price', true ) );
	$out   = array();
	foreach ( $rows as $r ) {
		if ( empty( $r['date'] ) || $r['date'] < $today ) {
			continue;
		}
		$seats  = (int) ( $r['seats'] ?? 0 );
		$booked = (int) ( $r['booked'] ?? 0 );
		$min    = max( 1, (int) ( $r['min'] ?? 1 ) );
		$left   = $seats ? max( 0, $seats - $booked ) : null;
		$sure   = $booked >= $min;
		if ( null !== $left && 0 === $left ) {
			$status = 'soldout';
			$line   = __( 'Fully booked', 'trekways' );
		} elseif ( null !== $left && $left <= 3 ) {
			$status = 'limited';
			/* translators: %d: seats left. */
			$line = sprintf( _n( 'Only %d seat left', 'Only %d seats left', $left, 'trekways' ), $left );
			if ( $sure ) {
				/* translators: %d: seats left. */
				$line = sprintf( _n( 'Guaranteed to run, only %d seat left', 'Guaranteed to run, only %d seats left', $left, 'trekways' ), $left );
			}
		} elseif ( $sure ) {
			$status = 'guaranteed';
			/* translators: %d: seats left. */
			$line = null === $left ? __( 'Seats available', 'trekways' ) : sprintf( __( '%d seats left', 'trekways' ), $left );
		} else {
			$status = 'available';
			$line   = null === $left
				/* translators: %d: travellers still needed. */
				? sprintf( __( '%d more to guarantee', 'trekways' ), $min - $booked )
				/* translators: 1: seats left, 2: travellers still needed. */
				: sprintf( __( '%1$d seats left, %2$d more to guarantee', 'trekways' ), $left, $min - $booked );
		}
		$out[] = array(
			'date'   => $r['date'],
			'price'  => (int) ( $r['price'] ?? 0 ) ? (int) $r['price'] : $base,
			'was'    => (int) ( $r['was'] ?? 0 ),
			'left'   => $left,
			'status' => $status,
			'line'   => $line,
		);
	}
	usort( $out, function ( $a, $b ) {
		return strcmp( $a['date'], $b['date'] );
	} );
	return $out;
}

/* ---------------------------------------------------------------
 * Classic editor for trips. The block editor tucks meta boxes into a
 * collapsed drawer at the bottom of the screen, which hides most of the
 * trip form. Return true from the filter to bring the block editor back.
 * ------------------------------------------------------------- */
function trekways_trip_classic_editor( $use, $post_type ) {
	return 'trip' === $post_type ? (bool) apply_filters( 'trekways_trip_block_editor', false ) : $use;
}
add_filter( 'use_block_editor_for_post_type', 'trekways_trip_classic_editor', 10, 2 );

/* ---------------------------------------------------------------
 * Meta box.
 * ------------------------------------------------------------- */

function trekways_trip_page_meta_box() {
	add_meta_box( 'trekways_trip_page', __( 'Trip page: photos, overview, itinerary, prices, FAQ', 'trekways' ), 'trekways_trip_page_render', 'trip', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'trekways_trip_page_meta_box' );

/**
 * Admin thumbnail for one image, with focal dot.
 */
function trekways_admin_thumb( $id ) {
	$src = wp_get_attachment_image_url( (int) $id, 'medium' );
	$f   = trekways_focal( $id );
	return '<div class="twa-pv" data-fid="' . (int) $id . '" title="' . esc_attr__( 'Click to set the focal point', 'trekways' ) . '">'
		. '<img src="' . esc_url( $src ? $src : '' ) . '" alt="" style="object-position:' . $f[0] . '% ' . $f[1] . '%">'
		. '<span class="twa-dot" style="left:' . $f[0] . '%;top:' . $f[1] . '%"></span></div>';
}

/**
 * Markup for one itinerary day. $k is any unique key; PHP keeps DOM order.
 */
function trekways_admin_day( $k, $d ) {
	$d = wp_parse_args( $d, array( 'title' => '', 'sub' => '', 'desc' => '', 'alt' => '', 'walk' => '', 'meals' => '', 'stay' => '', 'pics' => array() ) );
	$n = 'tw_it[' . $k . ']';
	ob_start();
	?>
	<div class="twa-day<?php echo $d['title'] ? '' : ' is-open'; ?>">
		<div class="twa-day__h">
			<span class="twa-grip" aria-hidden="true"></span>
			<b class="twa-day__n"></b>
			<span class="twa-day__t"><?php echo esc_html( $d['title'] ); ?></span>
			<span class="twa-day__c"><?php echo count( (array) $d['pics'] ) ? esc_html( sprintf( _n( '%d photo', '%d photos', count( (array) $d['pics'] ), 'trekways' ), count( (array) $d['pics'] ) ) ) : ''; ?></span>
			<button type="button" class="button-link twa-day__tog"><?php esc_html_e( 'Edit', 'trekways' ); ?></button>
			<button type="button" class="button-link twa-del"><?php esc_html_e( 'Remove day', 'trekways' ); ?></button>
		</div>
		<div class="twa-day__b">
			<label class="w2"><?php esc_html_e( 'Day title', 'trekways' ); ?><input type="text" class="twa-title" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $d['title'] ); ?>" placeholder="Phakding to Namche Bazaar"></label>
			<label class="w2"><?php esc_html_e( 'Short line (shown under the title)', 'trekways' ); ?><input type="text" name="<?php echo esc_attr( $n ); ?>[sub]" value="<?php echo esc_attr( $d['sub'] ); ?>" placeholder="Hillary Bridge, first Everest view"></label>
			<label class="w4"><?php esc_html_e( 'Description', 'trekways' ); ?><textarea name="<?php echo esc_attr( $n ); ?>[desc]" rows="4"><?php echo esc_textarea( $d['desc'] ); ?></textarea></label>
			<label><?php esc_html_e( 'Overnight altitude (m)', 'trekways' ); ?><input type="number" min="0" max="9000" name="<?php echo esc_attr( $n ); ?>[alt]" value="<?php echo esc_attr( $d['alt'] ); ?>" placeholder="3440"></label>
			<label><?php esc_html_e( 'Walking', 'trekways' ); ?><input type="text" name="<?php echo esc_attr( $n ); ?>[walk]" value="<?php echo esc_attr( $d['walk'] ); ?>" placeholder="6-7 hrs"></label>
			<label><?php esc_html_e( 'Meals', 'trekways' ); ?><input type="text" name="<?php echo esc_attr( $n ); ?>[meals]" value="<?php echo esc_attr( $d['meals'] ); ?>" placeholder="B L D"></label>
			<label><?php esc_html_e( 'Stay', 'trekways' ); ?><input type="text" name="<?php echo esc_attr( $n ); ?>[stay]" value="<?php echo esc_attr( $d['stay'] ); ?>" placeholder="Teahouse"></label>
			<div class="w4">
				<b class="twa-sub"><?php esc_html_e( 'Photos for this day (up to 3)', 'trekways' ); ?></b>
				<div class="twa-pics">
					<?php
					foreach ( (array) $d['pics'] as $pk => $p ) {
						if ( empty( $p['id'] ) || ! wp_attachment_is_image( (int) $p['id'] ) ) {
							continue;
						}
						echo trekways_admin_pic( $k, $pk, $p ); // phpcs:ignore -- escaped inside.
					}
					?>
					<button type="button" class="twa-add twa-pic-add"><?php esc_html_e( '+ Add photo', 'trekways' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function trekways_admin_pic( $k, $pk, $p ) {
	$n = 'tw_it[' . $k . '][pics][' . $pk . ']';
	return '<div class="twa-pic">' . trekways_admin_thumb( $p['id'] )
		. '<button type="button" class="twa-x" aria-label="' . esc_attr__( 'Remove photo', 'trekways' ) . '">&times;</button>'
		. '<input type="hidden" name="' . esc_attr( $n ) . '[id]" value="' . (int) $p['id'] . '">'
		. '<input type="text" name="' . esc_attr( $n ) . '[cap]" value="' . esc_attr( $p['cap'] ?? '' ) . '" placeholder="' . esc_attr__( 'Caption (optional)', 'trekways' ) . '"></div>';
}

function trekways_trip_page_render( $post ) {
	wp_nonce_field( 'trekways_trip_page', 'trekways_trip_page_nonce' );
	$id      = $post->ID;
	$gallery = array_filter( array_map( 'intval', trekways_trip_list( $id, '_trip_gallery' ) ), 'wp_attachment_is_image' );
	$days    = trekways_trip_list( $id, '_trip_itinerary' );
	$tiers   = trekways_trip_list( $id, '_trip_tiers' );
	$faq     = trekways_trip_list( $id, '_trip_faq' );
	$map     = (int) get_post_meta( $id, '_trip_route_map', true );
	$pdf     = (int) get_post_meta( $id, '_trip_pdf', true );
	?>
	<div class="twa" id="twa">
		<div class="twa-tabs" role="tablist">
			<button type="button" class="on" data-tab="photos"><?php esc_html_e( 'Photos', 'trekways' ); ?></button>
			<button type="button" data-tab="overview"><?php esc_html_e( 'Overview', 'trekways' ); ?></button>
			<button type="button" data-tab="itinerary"><?php esc_html_e( 'Itinerary', 'trekways' ); ?> <span class="twa-count" id="twa-daycount"><?php echo (int) count( $days ); ?></span></button>
			<button type="button" data-tab="gtk"><?php esc_html_e( 'Good to know', 'trekways' ); ?></button>
			<button type="button" data-tab="reviews"><?php esc_html_e( 'Reviews', 'trekways' ); ?> <span class="twa-count" id="twa-rvcount"><?php echo (int) count( trekways_trip_list( $id, '_trip_reviews' ) ); ?></span></button>
			<button type="button" data-tab="prices"><?php esc_html_e( 'Group prices', 'trekways' ); ?></button>
			<button type="button" data-tab="faq"><?php esc_html_e( 'FAQ', 'trekways' ); ?></button>
		</div>

		<?php /* ---------------- Photos ---------------- */ ?>
		<div class="twa-panel" data-panel="photos">
			<h4><?php esc_html_e( 'Gallery at the top of the page', 'trekways' ); ?></h4>
			<p class="description"><?php esc_html_e( 'The first 5 photos show in the top row on laptops; phones swipe through all of them. Drag to reorder. Click a photo to choose which part stays visible when it is cropped (the orange dot). Portrait crops are tall, so the left-right position matters most.', 'trekways' ); ?></p>
			<div class="twa-gal" id="twa-gal">
				<?php foreach ( $gallery as $gid ) : ?>
					<div class="twa-pic"><?php echo trekways_admin_thumb( $gid ); // phpcs:ignore -- escaped inside. ?><button type="button" class="twa-x" aria-label="<?php esc_attr_e( 'Remove photo', 'trekways' ); ?>">&times;</button><input type="hidden" name="tw_gallery[]" value="<?php echo (int) $gid; ?>"></div>
				<?php endforeach; ?>
				<button type="button" class="twa-add" id="twa-gal-add"><?php esc_html_e( '+ Add photos', 'trekways' ); ?></button>
			</div>
			<p class="description"><?php esc_html_e( 'Empty gallery: the featured image is used. Aim for 8 or more photos, at least 1600 px wide.', 'trekways' ); ?></p>

			<div class="twa-2">
				<div>
					<h4><?php esc_html_e( 'Route map image', 'trekways' ); ?></h4>
					<div class="twa-one" data-type="image">
						<div class="twa-one__pv"><?php echo $map ? wp_get_attachment_image( $map, 'medium' ) : ''; ?></div>
						<input type="hidden" name="tw_route_map" value="<?php echo (int) $map; ?>">
						<button type="button" class="button twa-one__pick"><?php esc_html_e( 'Choose image', 'trekways' ); ?></button>
						<button type="button" class="button-link twa-one__clear"<?php echo $map ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'trekways' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Shown in the Route map section. Empty hides the section.', 'trekways' ); ?></p>
				</div>
				<div>
					<h4><?php esc_html_e( 'Trip PDF (Download PDF button)', 'trekways' ); ?></h4>
					<div class="twa-one" data-type="application/pdf">
						<div class="twa-one__pv"><?php echo $pdf ? esc_html( basename( (string) get_attached_file( $pdf ) ) ) : ''; ?></div>
						<input type="hidden" name="tw_pdf" value="<?php echo (int) $pdf; ?>">
						<button type="button" class="button twa-one__pick"><?php esc_html_e( 'Choose PDF', 'trekways' ); ?></button>
						<button type="button" class="button-link twa-one__clear"<?php echo $pdf ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'trekways' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Optional. Empty: the site builds a PDF itself from the overview, itinerary and what is included (no dates or prices), and rebuilds it every time you update the trip.', 'trekways' ); ?></p>
				</div>
			</div>
			<div id="twa-focal" hidden></div>
		</div>

		<?php /* ---------------- Overview ---------------- */ ?>
		<div class="twa-panel" data-panel="overview" hidden>
			<p class="description"><?php esc_html_e( 'The overview text is the main editor above. Duration, difficulty, max altitude, group size and best season come from the Trip Details box. Fill in the rest here; empty tiles are hidden.', 'trekways' ); ?></p>
			<div class="twa-grid">
				<?php foreach ( trekways_trip_fact_fields() as $key => $f ) : ?>
					<label><?php echo esc_html( $f[0] ); ?><input type="text" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( get_post_meta( $id, $key, true ) ); ?>" placeholder="<?php echo esc_attr( $f[1] ); ?>"></label>
				<?php endforeach; ?>
			</div>
			<div class="twa-grid">
				<label class="w4"><?php esc_html_e( 'Highlights, one per line', 'trekways' ); ?><textarea name="_trip_highlights" rows="6" placeholder="Sunrise over Everest from Kala Patthar (5,545 m)"><?php echo esc_textarea( get_post_meta( $id, '_trip_highlights', true ) ); ?></textarea></label>
				<label class="w2"><?php esc_html_e( 'Highest point name (for the altitude chart)', 'trekways' ); ?><input type="text" name="_trip_peak_name" value="<?php echo esc_attr( get_post_meta( $id, '_trip_peak_name', true ) ); ?>" placeholder="Kala Patthar"></label>
				<label><?php esc_html_e( 'Reached on day', 'trekways' ); ?><input type="number" min="1" max="60" name="_trip_peak_day" value="<?php echo esc_attr( get_post_meta( $id, '_trip_peak_day', true ) ); ?>" placeholder="10"></label>
				<p class="description w4"><?php esc_html_e( 'The chart plots each night\'s altitude. A summit you climb and come back down from on the same day is not an overnight stop, so name it here; its height is the Max altitude from Trip Details.', 'trekways' ); ?></p>
			</div>
		</div>

		<?php /* ---------------- Itinerary ---------------- */ ?>
		<div class="twa-panel" data-panel="itinerary" hidden>
			<div class="twa-bar">
				<p class="description"><?php esc_html_e( 'Drag the handle to reorder days; day numbers update by themselves. The first photo of a day is the thumbnail on the closed row.', 'trekways' ); ?></p>
				<button type="button" class="button-link" id="twa-day-all"><?php esc_html_e( 'Open all', 'trekways' ); ?></button>
			</div>
			<div class="twa-days" id="twa-days">
				<?php
				foreach ( array_values( $days ) as $i => $d ) {
					echo trekways_admin_day( $i, $d ); // phpcs:ignore -- escaped inside.
				}
				?>
			</div>
			<p><button type="button" class="button button-primary" id="twa-day-add"><?php esc_html_e( '+ Add day', 'trekways' ); ?></button>
			<button type="button" class="button" id="twa-paste-tog"><?php esc_html_e( 'Paste several days', 'trekways' ); ?></button></p>
			<div class="twa-paste" id="twa-paste" hidden>
				<label><?php esc_html_e( 'One day per line: Title | Short line | Altitude. Short line and altitude are optional.', 'trekways' ); ?>
				<textarea rows="6" id="twa-paste-in" placeholder="Arrive in Kathmandu | Airport pickup | 1400&#10;Fly to Lukla, trek to Phakding | 35 min flight | 2610"></textarea></label>
				<button type="button" class="button" id="twa-paste-go"><?php esc_html_e( 'Add these days', 'trekways' ); ?></button>
			</div>
			<script type="text/html" id="tmpl-twa-day"><?php echo trekways_admin_day( '__K__', array() ); // phpcs:ignore -- escaped inside. ?></script>
		</div>

		<?php /* ---------------- Prices ---------------- */ ?>
		<div class="twa-panel" data-panel="prices" hidden>
			<p class="description"><?php esc_html_e( 'Price per person by group size. Shown in the price card and used for the live total when someone picks their own dates. Keep the Price field in Trip Details equal to your lowest price here, since that is the "from" price on cards.', 'trekways' ); ?></p>
			<div class="twa-rows" id="twa-tiers">
				<div class="twa-rh"><span><?php esc_html_e( 'From (people)', 'trekways' ); ?></span><span><?php esc_html_e( 'To (people)', 'trekways' ); ?></span><span><?php esc_html_e( 'Price per person (USD)', 'trekways' ); ?></span><span></span></div>
				<?php foreach ( $tiers as $t ) : ?>
					<div class="twa-row"><input type="number" min="1" name="tw_tiers[from][]" value="<?php echo (int) $t['from']; ?>"><input type="number" min="1" name="tw_tiers[to][]" value="<?php echo (int) $t['to']; ?>"><input type="number" min="0" name="tw_tiers[price][]" value="<?php echo (int) $t['price']; ?>"><button type="button" class="button-link twa-del"><?php esc_html_e( 'Remove', 'trekways' ); ?></button></div>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="button" id="twa-tier-add"><?php esc_html_e( '+ Add price row', 'trekways' ); ?></button></p>
			<script type="text/html" id="tmpl-twa-tier"><div class="twa-row"><input type="number" min="1" name="tw_tiers[from][]"><input type="number" min="1" name="tw_tiers[to][]"><input type="number" min="0" name="tw_tiers[price][]"><button type="button" class="button-link twa-del"><?php esc_html_e( 'Remove', 'trekways' ); ?></button></div></script>
		</div>

		<?php /* ---------------- FAQ ---------------- */ ?>
		<div class="twa-panel" data-panel="faq" hidden>
			<div class="twa-faq" id="twa-faq">
				<?php foreach ( $faq as $f ) : ?>
					<div class="twa-q"><span class="twa-grip" aria-hidden="true"></span><div><input type="text" name="tw_faq[q][]" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Question', 'trekways' ); ?>"><textarea name="tw_faq[a][]" rows="3" placeholder="<?php esc_attr_e( 'Answer', 'trekways' ); ?>"><?php echo esc_textarea( $f['a'] ); ?></textarea></div><button type="button" class="button-link twa-del"><?php esc_html_e( 'Remove', 'trekways' ); ?></button></div>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="button" id="twa-faq-add"><?php esc_html_e( '+ Add question', 'trekways' ); ?></button></p>
			<script type="text/html" id="tmpl-twa-faq"><div class="twa-q"><span class="twa-grip" aria-hidden="true"></span><div><input type="text" name="tw_faq[q][]" placeholder="<?php esc_attr_e( 'Question', 'trekways' ); ?>"><textarea name="tw_faq[a][]" rows="3" placeholder="<?php esc_attr_e( 'Answer', 'trekways' ); ?>"></textarea></div><button type="button" class="button-link twa-del"><?php esc_html_e( 'Remove', 'trekways' ); ?></button></div></script>
		</div>

		<?php do_action( 'trekways_trip_page_panels', $post ); ?>
	</div>
	<?php
}

/* ---------------------------------------------------------------
 * Save.
 * ------------------------------------------------------------- */

function trekways_trip_page_save( $post_id ) {
	if ( ! isset( $_POST['trekways_trip_page_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['trekways_trip_page_nonce'] ), 'trekways_trip_page' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$p = wp_unslash( $_POST ); // phpcs:ignore -- sanitised field by field below.

	// Gallery.
	$gal = array();
	foreach ( (array) ( $p['tw_gallery'] ?? array() ) as $g ) {
		$g = absint( $g );
		if ( $g && wp_attachment_is_image( $g ) && ! in_array( $g, $gal, true ) ) {
			$gal[] = $g;
		}
	}
	trekways_trip_put( $post_id, '_trip_gallery', $gal );

	// Single files.
	$map = absint( $p['tw_route_map'] ?? 0 );
	trekways_trip_put( $post_id, '_trip_route_map', $map && wp_attachment_is_image( $map ) ? $map : '' );
	$pdf = absint( $p['tw_pdf'] ?? 0 );
	trekways_trip_put( $post_id, '_trip_pdf', $pdf && 'attachment' === get_post_type( $pdf ) ? $pdf : '' );

	// Facts + overview.
	foreach ( array_keys( trekways_trip_fact_fields() ) as $key ) {
		trekways_trip_put( $post_id, $key, sanitize_text_field( $p[ $key ] ?? '' ) );
	}
	trekways_trip_put( $post_id, '_trip_highlights', sanitize_textarea_field( $p['_trip_highlights'] ?? '' ) );
	trekways_trip_put( $post_id, '_trip_peak_name', sanitize_text_field( $p['_trip_peak_name'] ?? '' ) );
	$pd = absint( $p['_trip_peak_day'] ?? 0 );
	trekways_trip_put( $post_id, '_trip_peak_day', $pd ? $pd : '' );

	// Itinerary.
	$days = array();
	foreach ( (array) ( $p['tw_it'] ?? array() ) as $d ) {
		if ( ! is_array( $d ) ) {
			continue;
		}
		$pics = array();
		foreach ( (array) ( $d['pics'] ?? array() ) as $pic ) {
			$pid = absint( $pic['id'] ?? 0 );
			if ( $pid && wp_attachment_is_image( $pid ) && count( $pics ) < 3 ) {
				$pics[] = array( 'id' => $pid, 'cap' => sanitize_text_field( $pic['cap'] ?? '' ) );
			}
		}
		$row = array(
			'title' => sanitize_text_field( $d['title'] ?? '' ),
			'sub'   => sanitize_text_field( $d['sub'] ?? '' ),
			'desc'  => wp_kses_post( $d['desc'] ?? '' ),
			'alt'   => '' === trim( (string) ( $d['alt'] ?? '' ) ) ? '' : min( 9000, absint( $d['alt'] ) ),
			'walk'  => sanitize_text_field( $d['walk'] ?? '' ),
			'meals' => sanitize_text_field( $d['meals'] ?? '' ),
			'stay'  => sanitize_text_field( $d['stay'] ?? '' ),
			'pics'  => $pics,
		);
		if ( '' === $row['title'] && '' === $row['desc'] && ! $pics ) {
			continue; // Skip empty rows.
		}
		$days[] = $row;
	}
	trekways_trip_put( $post_id, '_trip_itinerary', $days );

	// Group tiers, sorted by group size.
	$tiers = array();
	$t     = (array) ( $p['tw_tiers'] ?? array() );
	foreach ( (array) ( $t['from'] ?? array() ) as $i => $from ) {
		$from  = absint( $from );
		$to    = absint( $t['to'][ $i ] ?? 0 );
		$price = absint( $t['price'][ $i ] ?? 0 );
		if ( $from && $price ) {
			$tiers[] = array( 'from' => $from, 'to' => max( $from, $to ), 'price' => $price );
		}
	}
	usort( $tiers, function ( $a, $b ) {
		return $a['from'] - $b['from'];
	} );
	trekways_trip_put( $post_id, '_trip_tiers', $tiers );

	// FAQ.
	$faq = array();
	$f   = (array) ( $p['tw_faq'] ?? array() );
	foreach ( (array) ( $f['q'] ?? array() ) as $i => $q ) {
		$q = sanitize_text_field( $q );
		$a = wp_kses_post( $f['a'][ $i ] ?? '' );
		if ( $q && $a ) {
			$faq[] = array( 'q' => $q, 'a' => $a );
		}
	}
	trekways_trip_put( $post_id, '_trip_faq', $faq );

	// Focal points live on the images.
	foreach ( (array) ( $p['tw_focal'] ?? array() ) as $aid => $xy ) {
		$aid = absint( $aid );
		if ( $aid && preg_match( '/^(\d{1,3}) (\d{1,3})$/', (string) $xy, $m ) && current_user_can( 'edit_post', $aid ) ) {
			update_post_meta( $aid, '_tw_focal', min( 100, (int) $m[1] ) . ' ' . min( 100, (int) $m[2] ) );
		}
	}
}
add_action( 'save_post_trip', 'trekways_trip_page_save' );

/**
 * Update, or delete when empty, so the database stays clean.
 */
function trekways_trip_put( $post_id, $key, $val ) {
	if ( '' === $val || array() === $val || null === $val ) {
		delete_post_meta( $post_id, $key );
	} else {
		update_post_meta( $post_id, $key, $val );
	}
}

/* ---------------------------------------------------------------
 * Admin assets: only on the Trip editor.
 * ------------------------------------------------------------- */

function trekways_trip_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'trip' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_editor();
	wp_enqueue_style( 'trekways-trip-admin', TREKWAYS_URI . '/css/trip-admin.css', array(), filemtime( TREKWAYS_DIR . '/css/trip-admin.css' ) );
	wp_enqueue_script( 'trekways-trip-admin', TREKWAYS_URI . '/js/trip-admin.js', array( 'jquery', 'jquery-ui-sortable' ), filemtime( TREKWAYS_DIR . '/js/trip-admin.js' ), true );
	wp_localize_script( 'trekways-trip-admin', 'twaL10n', array(
		'day'      => __( 'Day', 'trekways' ),
		'photo'    => __( 'photo', 'trekways' ),
		'photos'   => __( 'photos', 'trekways' ),
		'edit'     => __( 'Edit', 'trekways' ),
		'close'    => __( 'Close', 'trekways' ),
		'openAll'  => __( 'Open all', 'trekways' ),
		'closeAll' => __( 'Close all', 'trekways' ),
		'pickGal'  => __( 'Add gallery photos', 'trekways' ),
		'pickDay'  => __( 'Add a photo for this day', 'trekways' ),
		'pickOne'  => __( 'Choose file', 'trekways' ),
		'use'      => __( 'Use this', 'trekways' ),
		'confirm'  => __( 'Remove this day?', 'trekways' ),
		'focal'    => __( 'Click to set the focal point', 'trekways' ),
		'remove'   => __( 'Remove photo', 'trekways' ),
		'caption'  => __( 'Caption (optional)', 'trekways' ),
		'newTopic' => __( 'New topic', 'trekways' ),
		'confirmT' => __( 'Remove this topic?', 'trekways' ),
		'pickPh'   => __( 'Choose a photo', 'trekways' ),
		'photoOpt' => __( 'Photo (optional)', 'trekways' ),
		'copied'   => __( 'topics added. Review them, then click Update.', 'trekways' ),
	) );
}
add_action( 'admin_enqueue_scripts', 'trekways_trip_admin_assets' );