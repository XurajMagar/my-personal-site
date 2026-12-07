<?php
/**
 * Trip Details box: listing, price, trip facts, included / not included.
 *
 * Meta keys are unchanged, so existing trips keep their data:
 *   _trip_featured ('1' or ''), _trip_badge, _trip_tier, _trip_book_url,
 *   _trip_price, _trip_price_was (stored as text, e.g. "USD 1,390"),
 *   _trip_duration, _trip_group_size, _trip_altitude, _trip_difficulty, _trip_season,
 *   _trip_includes, _trip_excludes (one item per line).
 *
 * Styles and script: css/trip-admin.css, js/trip-admin.js (Trip editor only).
 *
 * @package TrekWays
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Field list: key => type. Used by the save routine.
 */
function trekways_trip_fields() {
	return array(
		'_trip_featured'   => 'checkbox',
		'_trip_badge'      => 'text',
		'_trip_tier'       => 'select',
		'_trip_book_url'   => 'url',
		'_trip_price'      => 'money',
		'_trip_price_was'  => 'money',
		'_trip_duration'   => 'text',
		'_trip_group_size' => 'text',
		'_trip_altitude'   => 'text',
		'_trip_difficulty' => 'difficulty',
		'_trip_season'     => 'text',
		'_trip_includes'   => 'textarea',
		'_trip_excludes'   => 'textarea',
	);
}

function trekways_trip_tiers_list() {
	return array(
		''         => __( 'Not in comparison', 'trekways' ),
		'standard' => __( 'Standard', 'trekways' ),
		'best'     => __( 'Most booked', 'trekways' ),
		'luxury'   => __( 'Luxury', 'trekways' ),
	);
}

function trekways_trip_difficulties() {
	return array( 'Easy', 'Moderate', 'Challenging', 'Strenuous' );
}

/**
 * "USD 1,390" -> "1,390" for the input; free text is left alone.
 */
function trekways_money_in( $val ) {
	return trim( preg_replace( '/^\s*(USD|US\$|\$)\s*/i', '', (string) $val ) );
}

/**
 * "1390" or "1,390" -> "USD 1,390". Anything that is not a number is kept as typed.
 */
function trekways_money_out( $val ) {
	$val = trim( sanitize_text_field( $val ) );
	if ( '' === $val ) {
		return '';
	}
	$bare = trekways_money_in( $val );
	if ( preg_match( '/^[\d,\s.]+$/', $bare ) ) {
		$n = (int) preg_replace( '/[^\d]/', '', preg_replace( '/\.\d{1,2}$/', '', $bare ) );
		return $n ? 'USD ' . number_format( $n ) : '';
	}
	return $val;
}

/**
 * Register the meta box.
 */
function trekways_add_trip_meta_box() {
	add_meta_box( 'trekways_trip_details', __( 'Trip details', 'trekways' ), 'trekways_render_trip_meta_box', 'trip', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'trekways_add_trip_meta_box' );

/**
 * One labelled field with an optional hint.
 */
function trekways_td_field( $key, $label, $input, $hint = '', $class = '' ) {
	echo '<label class="twd-f' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" for="' . esc_attr( $key ) . '"><span>' . $label . '</span>' . $input; // phpcs:ignore -- built from escaped parts.
	if ( $hint ) {
		echo '<small>' . esc_html( $hint ) . '</small>';
	}
	echo '</label>';
}

function trekways_td_text( $key, $val, $ph = '', $type = 'text' ) {
	return '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" placeholder="' . esc_attr( $ph ) . '">';
}

/**
 * Render the meta box.
 */
function trekways_render_trip_meta_box( $post ) {
	wp_nonce_field( 'trekways_save_trip', 'trekways_trip_nonce' );
	$v = array();
	foreach ( array_keys( trekways_trip_fields() ) as $k ) {
		$v[ $k ] = (string) get_post_meta( $post->ID, $k, true );
	}
	?>
	<div class="twd">

		<section class="twd-sec">
			<div class="twd-sec__h"><b><?php esc_html_e( 'Listing', 'trekways' ); ?></b><p><?php esc_html_e( 'How this trip shows up on the homepage and in lists.', 'trekways' ); ?></p></div>
			<div class="twd-grid">
				<label class="twd-switch w3">
					<input type="checkbox" name="_trip_featured" value="1" <?php checked( $v['_trip_featured'], '1' ); ?>><i aria-hidden="true"></i>
					<span><b><?php esc_html_e( 'Featured trip', 'trekways' ); ?></b><small><?php esc_html_e( 'Shows in the Featured Trips carousel on the homepage.', 'trekways' ); ?></small></span>
				</label>
				<?php
				trekways_td_field( '_trip_badge', esc_html__( 'Badge', 'trekways' ), trekways_td_text( '_trip_badge', $v['_trip_badge'], 'Best Seller, New, Last seats' ), __( 'Empty shows no badge.', 'trekways' ) );

				$sel = '<select id="_trip_tier" name="_trip_tier">';
				foreach ( trekways_trip_tiers_list() as $ov => $ol ) {
					$sel .= '<option value="' . esc_attr( $ov ) . '"' . selected( $v['_trip_tier'], $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				$sel .= '</select>';
				trekways_td_field( '_trip_tier', esc_html__( 'Comparison tier', 'trekways' ), $sel, __( 'Places the trip in the package comparison section.', 'trekways' ) );

				trekways_td_field( '_trip_book_url', esc_html__( 'Book now link', 'trekways' ), trekways_td_text( '_trip_book_url', $v['_trip_book_url'], 'https://', 'url' ), __( 'Empty sends people to this trip page.', 'trekways' ) );
				?>
			</div>
		</section>

		<section class="twd-sec">
			<div class="twd-sec__h"><b><?php esc_html_e( 'Price', 'trekways' ); ?></b><p><?php esc_html_e( 'Per person. Group prices are in the Trip page box; departure prices in Fixed departures.', 'trekways' ); ?></p></div>
			<div class="twd-grid">
				<?php
				trekways_td_field(
					'_trip_price',
					esc_html__( 'From price', 'trekways' ),
					'<span class="twd-money">' . trekways_td_text( '_trip_price', trekways_money_in( $v['_trip_price'] ), '1,390' ) . '</span>',
					__( 'Shown on cards and the trip page. Use your lowest group price.', 'trekways' )
				);
				trekways_td_field(
					'_trip_price_was',
					esc_html__( 'Old price', 'trekways' ) . ' <em class="twd-save" id="twd-save" hidden></em>',
					'<span class="twd-money">' . trekways_td_text( '_trip_price_was', trekways_money_in( $v['_trip_price_was'] ), '1,590' ) . '</span>',
					__( 'Optional. Shows struck out on trip cards.', 'trekways' )
				);
				?>
			</div>
		</section>

		<section class="twd-sec">
			<div class="twd-sec__h"><b><?php esc_html_e( 'Trip facts', 'trekways' ); ?></b><p><?php esc_html_e( 'The tiles at the top of the trip overview.', 'trekways' ); ?></p></div>
			<div class="twd-grid">
				<?php
				trekways_td_field( '_trip_duration', esc_html__( 'Duration', 'trekways' ), trekways_td_text( '_trip_duration', $v['_trip_duration'], '14 Days' ), __( 'Also sets the finish date of each departure.', 'trekways' ) );
				trekways_td_field( '_trip_group_size', esc_html__( 'Group size', 'trekways' ), trekways_td_text( '_trip_group_size', $v['_trip_group_size'], '2-12 people' ) );
				trekways_td_field( '_trip_altitude', esc_html__( 'Max altitude', 'trekways' ), trekways_td_text( '_trip_altitude', $v['_trip_altitude'], '5,364 m' ) );
				?>
				<div class="twd-f w2">
					<span id="twd-diff-l"><?php esc_html_e( 'Difficulty', 'trekways' ); ?>
						<button type="button" class="button-link twd-clear" id="twd-diff-clear"<?php echo $v['_trip_difficulty'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Clear', 'trekways' ); ?></button></span>
					<div class="twd-seg" role="radiogroup" aria-labelledby="twd-diff-l">
						<?php foreach ( trekways_trip_difficulties() as $i => $d ) : ?>
							<label><input type="radio" name="_trip_difficulty" value="<?php echo esc_attr( $d ); ?>" <?php checked( $v['_trip_difficulty'], $d ); ?>><span><em aria-hidden="true"><?php for ( $b = 0; $b < 4; $b++ ) { echo '<b' . ( $b <= $i ? ' class="on"' : '' ) . '></b>'; } ?></em><?php echo esc_html( $d ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</div>
				<?php trekways_td_field( '_trip_season', esc_html__( 'Best season', 'trekways' ), trekways_td_text( '_trip_season', $v['_trip_season'], 'Mar-May, Sep-Nov' ) ); ?>
			</div>
		</section>

		<section class="twd-sec">
			<div class="twd-sec__h"><b><?php esc_html_e( "What's included", 'trekways' ); ?></b><p><?php esc_html_e( 'One item per line. Each line becomes a bullet on the trip page.', 'trekways' ); ?></p></div>
			<div class="twd-lists">
				<div class="twd-list twd-list--yes">
					<header><i aria-hidden="true">&#10003;</i><label for="_trip_includes"><?php esc_html_e( 'Included', 'trekways' ); ?></label><small data-count="_trip_includes"></small></header>
					<textarea id="_trip_includes" name="_trip_includes" rows="8"><?php echo esc_textarea( $v['_trip_includes'] ); ?></textarea>
				</div>
				<div class="twd-list twd-list--no">
					<header><i aria-hidden="true">&times;</i><label for="_trip_excludes"><?php esc_html_e( 'Not included', 'trekways' ); ?></label><small data-count="_trip_excludes"></small></header>
					<textarea id="_trip_excludes" name="_trip_excludes" rows="8"><?php echo esc_textarea( $v['_trip_excludes'] ); ?></textarea>
				</div>
			</div>
		</section>
	</div>
	<?php
}

/**
 * Save the fields.
 */
function trekways_save_trip_meta( $post_id ) {
	if ( ! isset( $_POST['trekways_trip_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['trekways_trip_nonce'] ), 'trekways_save_trip' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( trekways_trip_fields() as $key => $type ) {
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore -- sanitised per type below.
		switch ( $type ) {
			case 'checkbox':
				$val = $raw ? '1' : '';
				break;
			case 'textarea':
				$val = sanitize_textarea_field( $raw );
				break;
			case 'url':
				$val = esc_url_raw( trim( $raw ) );
				break;
			case 'money':
				$val = trekways_money_out( $raw );
				break;
			case 'select':
				$val = array_key_exists( $raw, trekways_trip_tiers_list() ) ? $raw : '';
				break;
			case 'difficulty':
				$val = in_array( $raw, trekways_trip_difficulties(), true ) ? $raw : '';
				break;
			default:
				$val = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, $key, $val );
	}
}
add_action( 'save_post_trip', 'trekways_save_trip_meta' );