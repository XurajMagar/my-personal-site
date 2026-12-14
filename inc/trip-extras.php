<?php
/**
 * Trip page extras: "Good to know" topics and traveller reviews.
 *
 * Meta keys (on the trip):
 *   _trip_gtk      array of { t: title, h: HTML }
 *   _trip_reviews  array of { name, country, month (YYYY-MM), photo (attachment ID), title, text, rating (0-5) }
 *
 * The two tabs render inside the Trip page box (inc/trip-details.php calls
 * the 'trekways_trip_page_panels' action). Saving shares that box's nonce.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------
 * Trip type taxonomy (Trekking, Peak climbing, Day tours, Tours ...).
 * ------------------------------------------------------------- */
function trekways_register_trip_type() {
	register_taxonomy( 'trip_type', array( 'trip' ), array(
		'labels'            => array(
			'name'          => __( 'Trip types', 'trekways' ),
			'singular_name' => __( 'Trip type', 'trekways' ),
			'menu_name'     => __( 'Trip types', 'trekways' ),
		),
		'hierarchical'      => true,
		'public'            => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'trip-type', 'with_front' => false ),
	) );
}
add_action( 'init', 'trekways_register_trip_type' );

/* ---------------------------------------------------------------
 * HTML clean-up shared by the editor save and the importer.
 * Removes Word / Google Docs styling, keeps structure.
 * ------------------------------------------------------------- */

function trekways_clean_html( $html ) {
	$html = (string) $html;
	$html = str_replace( array( '\\n', "\r" ), array( "\n", '' ), $html );
	$html = preg_replace( '#</?(span|font|o:p|div)[^>]*>#i', '', $html );
	$html = preg_replace( '#\s(style|class|dir|align|lang|id|data-[\w-]+)="[^"]*"#i', '', $html );
	$html = str_replace( array( '&nbsp;', "\xc2\xa0" ), ' ', $html );
	$html = wp_kses( $html, array(
		'p'      => array(),
		'br'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
		'h3'     => array(),
		'h4'     => array(),
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
	) );
	$html = preg_replace( '#<(b)>#i', '<strong>', $html );
	$html = preg_replace( '#</b>#i', '</strong>', $html );
	$html = preg_replace( '#<p>(\s|<br\s*/?>)*</p>#i', '', $html );
	$html = preg_replace( '#<strong>\s*</strong>#i', '', $html );
	$html = preg_replace( "#\n{3,}#", "\n\n", $html );
	return trim( trekways_strip_emoji( $html ) );
}

/**
 * Remove emoji and pictographs (site rule: no emoji anywhere).
 */
function trekways_strip_emoji( $text ) {
	return trim( preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}]/u', '', (string) $text ) );
}

/* ---------------------------------------------------------------
 * Admin panels.
 * ------------------------------------------------------------- */

function trekways_extras_admin_gtk_row( $k, $s ) {
	$s = wp_parse_args( $s, array( 't' => '', 'h' => '' ) );
	$n = 'tw_gtk[' . $k . ']';
	return '<div class="twa-gk' . ( $s['t'] ? '' : ' is-open' ) . '">'
		. '<div class="twa-gk__h"><span class="twa-arr"><button type="button" class="twa-up" aria-label="' . esc_attr__( 'Move up', 'trekways' ) . '">&uarr;</button><button type="button" class="twa-down" aria-label="' . esc_attr__( 'Move down', 'trekways' ) . '">&darr;</button></span>'
		. '<b class="twa-gk__t">' . esc_html( $s['t'] ? $s['t'] : __( 'New topic', 'trekways' ) ) . '</b>'
		. '<button type="button" class="button-link twa-gk__tog">' . esc_html( $s['t'] ? __( 'Edit', 'trekways' ) : __( 'Close', 'trekways' ) ) . '</button>'
		. '<button type="button" class="button-link twa-del">' . esc_html__( 'Remove', 'trekways' ) . '</button></div>'
		. '<div class="twa-gk__b"><label>' . esc_html__( 'Title', 'trekways' ) . '<input type="text" class="twa-gk__in" name="' . esc_attr( $n ) . '[t]" value="' . esc_attr( $s['t'] ) . '" placeholder="Altitude sickness"></label>'
		. '<textarea class="twa-gk__ed" id="twgk-' . esc_attr( $k ) . '" name="' . esc_attr( $n ) . '[h]" rows="8">' . esc_textarea( $s['h'] ) . '</textarea></div></div>';
}

function trekways_extras_admin_review_row( $k, $r ) {
	$r     = wp_parse_args( $r, array( 'name' => '', 'country' => '', 'month' => '', 'photo' => 0, 'title' => '', 'text' => '', 'rating' => 0 ) );
	$n     = 'tw_rv[' . $k . ']';
	$photo = (int) $r['photo'] ? wp_get_attachment_image_url( (int) $r['photo'], 'thumbnail' ) : '';
	$opts  = '<option value="0">' . esc_html__( 'No rating', 'trekways' ) . '</option>';
	for ( $i = 5; $i >= 1; $i-- ) {
		/* translators: %d: stars */
		$opts .= '<option value="' . $i . '"' . selected( (int) $r['rating'], $i, false ) . '>' . esc_html( sprintf( _n( '%d star', '%d stars', $i, 'trekways' ), $i ) ) . '</option>';
	}
	return '<div class="twa-rv"><span class="twa-grip" aria-hidden="true"></span>'
		. '<div class="twa-rv__ph"><button type="button" class="twa-rv__pick" aria-label="' . esc_attr__( 'Choose photo', 'trekways' ) . '">' . ( $photo ? '<img src="' . esc_url( $photo ) . '" alt="">' : esc_html__( 'Photo (optional)', 'trekways' ) ) . '</button>'
		. '<input type="hidden" name="' . esc_attr( $n ) . '[photo]" value="' . (int) $r['photo'] . '"><button type="button" class="button-link twa-rv__clear"' . ( $photo ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'trekways' ) . '</button></div>'
		. '<div class="twa-rv__f">'
		. '<label>' . esc_html__( 'Name', 'trekways' ) . '<input type="text" name="' . esc_attr( $n ) . '[name]" value="' . esc_attr( $r['name'] ) . '"></label>'
		. '<label>' . esc_html__( 'Country', 'trekways' ) . '<input type="text" name="' . esc_attr( $n ) . '[country]" value="' . esc_attr( $r['country'] ) . '"></label>'
		. '<label>' . esc_html__( 'Month', 'trekways' ) . '<input type="month" name="' . esc_attr( $n ) . '[month]" value="' . esc_attr( $r['month'] ) . '"></label>'
		. '<label>' . esc_html__( 'Rating', 'trekways' ) . '<select name="' . esc_attr( $n ) . '[rating]">' . $opts . '</select></label>'
		. '<label class="w">' . esc_html__( 'Title (optional)', 'trekways' ) . '<input type="text" name="' . esc_attr( $n ) . '[title]" value="' . esc_attr( $r['title'] ) . '"></label>'
		. '<label class="w">' . esc_html__( 'Review', 'trekways' ) . '<textarea name="' . esc_attr( $n ) . '[text]" rows="4">' . esc_textarea( $r['text'] ) . '</textarea></label>'
		. '</div><button type="button" class="button-link twa-del">' . esc_html__( 'Remove', 'trekways' ) . '</button></div>';
}

function trekways_extras_admin_panels( $post ) {
	$gtk = trekways_trip_list( $post->ID, '_trip_gtk' );
	$rvs = trekways_trip_list( $post->ID, '_trip_reviews' );
	$src = get_posts( array(
		'post_type'      => 'trip',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
		'posts_per_page' => 300,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'meta_key'       => '_trip_gtk', // phpcs:ignore -- admin only, small table.
		'post__not_in'   => array( $post->ID ),
		'fields'         => 'ids',
	) );
	?>
	<div class="twa-panel" data-panel="gtk" hidden>
		<p class="description"><?php esc_html_e( 'One block per topic: airport transfers, meals, altitude, packing list and so on. Use the arrows to reorder. Paste from Word or Google Docs freely; fonts and colours are cleaned on save. For a packing list, use a bulleted list: it shows as tick boxes.', 'trekways' ); ?></p>
		<div class="twa-gks" id="twa-gks">
			<?php
			foreach ( array_values( $gtk ) as $i => $s ) {
				echo trekways_extras_admin_gtk_row( 'g' . $i, $s ); // phpcs:ignore -- escaped inside.
			}
			?>
		</div>
		<p class="twa-gk-acts">
			<button type="button" class="button button-primary" id="twa-gk-add"><?php esc_html_e( '+ Add topic', 'trekways' ); ?></button>
			<?php if ( $src ) : ?>
				<select id="twa-gk-src" aria-label="<?php esc_attr_e( 'Copy topics from', 'trekways' ); ?>">
					<option value=""><?php esc_html_e( 'Copy topics from another trip...', 'trekways' ); ?></option>
					<?php foreach ( $src as $sid ) : ?><option value="<?php echo (int) $sid; ?>"><?php echo esc_html( get_the_title( $sid ) ); ?></option><?php endforeach; ?>
				</select>
				<button type="button" class="button" id="twa-gk-copy" data-nonce="<?php echo esc_attr( wp_create_nonce( 'trekways_gtk_copy' ) ); ?>"><?php esc_html_e( 'Add these topics', 'trekways' ); ?></button>
			<?php endif; ?>
		</p>
		<script type="text/html" id="tmpl-twa-gk"><?php echo trekways_extras_admin_gtk_row( '__K__', array() ); // phpcs:ignore -- escaped inside. ?></script>
	</div>

	<div class="twa-panel" data-panel="reviews" hidden>
		<p class="description"><?php esc_html_e( 'Reviews from people who did this trip. Rating is optional: only reviews with a real rating are sent to Google for star results, so never guess one.', 'trekways' ); ?></p>
		<div class="twa-rvs" id="twa-rvs">
			<?php
			foreach ( array_values( $rvs ) as $i => $r ) {
				echo trekways_extras_admin_review_row( 'r' . $i, $r ); // phpcs:ignore -- escaped inside.
			}
			?>
		</div>
		<p><button type="button" class="button button-primary" id="twa-rv-add"><?php esc_html_e( '+ Add review', 'trekways' ); ?></button></p>
		<script type="text/html" id="tmpl-twa-rv"><?php echo trekways_extras_admin_review_row( '__K__', array() ); // phpcs:ignore -- escaped inside. ?></script>
	</div>
	<?php
}
add_action( 'trekways_trip_page_panels', 'trekways_extras_admin_panels' );

/* ---------------------------------------------------------------
 * Save (runs with the Trip page box nonce).
 * ------------------------------------------------------------- */

function trekways_extras_save( $post_id ) {
	if ( ! isset( $_POST['trekways_trip_page_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['trekways_trip_page_nonce'] ), 'trekways_trip_page' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$gtk = array();
	foreach ( (array) wp_unslash( $_POST['tw_gtk'] ?? array() ) as $s ) { // phpcs:ignore -- sanitised below.
		$t = sanitize_text_field( $s['t'] ?? '' );
		$h = trekways_clean_html( $s['h'] ?? '' );
		if ( $t && '' !== trim( wp_strip_all_tags( $h ) ) ) {
			$gtk[] = array( 't' => $t, 'h' => $h );
		}
	}
	trekways_trip_put( $post_id, '_trip_gtk', $gtk );

	$rvs = array();
	foreach ( (array) wp_unslash( $_POST['tw_rv'] ?? array() ) as $r ) { // phpcs:ignore -- sanitised below.
		$row = array(
			'name'    => sanitize_text_field( $r['name'] ?? '' ),
			'country' => sanitize_text_field( $r['country'] ?? '' ),
			'month'   => preg_match( '/^\d{4}-\d{2}$/', (string) ( $r['month'] ?? '' ) ) ? $r['month'] : '',
			'photo'   => absint( $r['photo'] ?? 0 ),
			'title'   => trekways_strip_emoji( sanitize_text_field( $r['title'] ?? '' ) ),
			'text'    => trekways_strip_emoji( sanitize_textarea_field( $r['text'] ?? '' ) ),
			'rating'  => min( 5, absint( $r['rating'] ?? 0 ) ),
		);
		if ( $row['name'] && $row['text'] ) {
			$rvs[] = $row;
		}
	}
	trekways_trip_put( $post_id, '_trip_reviews', $rvs );
}
add_action( 'save_post_trip', 'trekways_extras_save' );

/**
 * AJAX: topics of another trip, for "Copy topics from".
 */
function trekways_extras_ajax_copy() {
	check_ajax_referer( 'trekways_gtk_copy', 'nonce' );
	$id = absint( $_POST['trip'] ?? 0 );
	if ( ! $id || 'trip' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_send_json_error();
	}
	wp_send_json_success( trekways_trip_list( $id, '_trip_gtk' ) );
}
add_action( 'wp_ajax_trekways_gtk_copy', 'trekways_extras_ajax_copy' );

/* ---------------------------------------------------------------
 * Front-end helpers.
 * ------------------------------------------------------------- */

/**
 * "2024-05" -> "May 2024".
 */
function trekways_review_month( $ym ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', (string) $ym, $m ) ) {
		return '';
	}
	return wp_date( 'M Y', gmmktime( 12, 0, 0, (int) $m[2], 1, (int) $m[1] ), new DateTimeZone( 'UTC' ) );
}

/**
 * Initials for the avatar circle.
 */
function trekways_review_initials( $name ) {
	$parts = array_values( array_filter( explode( ' ', preg_replace( '/^(mr|mrs|ms|dr)\.?\s+/i', '', trim( (string) $name ) ) ) ) );
	if ( ! $parts ) {
		return '';
	}
	$a = mb_substr( $parts[0], 0, 1 );
	$b = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
	return mb_strtoupper( $a . $b );
}