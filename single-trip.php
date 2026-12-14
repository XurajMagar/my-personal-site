<?php
/**
 * Single trip page.
 *
 * Content comes from the Trip editor: main editor (overview text),
 * Trip Details box, Fixed departures box and the Trip page box.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_template_part( 'parts/header' );

while ( have_posts() ) :
	the_post();
	$tid      = get_the_ID();
	$title    = get_the_title();
	$days_n   = trekways_trip_days( $tid );
	$price    = trekways_meta( $tid, '_trip_price' );
	$badge    = trekways_meta( $tid, '_trip_badge' );
	$region   = trekways_trip_region( $tid );
	$it       = trekways_trip_list( $tid, '_trip_itinerary' );
	$tiers    = trekways_trip_list( $tid, '_trip_tiers' );
	$faq      = trekways_trip_list( $tid, '_trip_faq' );
	$gtk      = trekways_trip_list( $tid, '_trip_gtk' );
	$reviews  = trekways_trip_list( $tid, '_trip_reviews' );
	$deps     = trekways_trip_departures( $tid );
	$inc      = trekways_trip_lines( $tid, '_trip_includes' );
	$exc      = trekways_trip_lines( $tid, '_trip_excludes' );
	$hls      = trekways_trip_lines( $tid, '_trip_highlights' );
	$map      = (int) get_post_meta( $tid, '_trip_route_map', true );
	$pdf      = (int) get_post_meta( $tid, '_trip_pdf', true );
	$start    = trekways_meta( $tid, '_trip_start_end' );
	$max_alt  = (int) preg_replace( '/[^\d]/', '', (string) trekways_meta( $tid, '_trip_altitude' ) );
	$peak_nm  = trekways_meta( $tid, '_trip_peak_name' );
	$book_url = admin_url( 'admin-post.php' );

	// Gallery: chosen photos, else featured image, else placeholder.
	$gallery = array_values( array_filter( array_map( 'intval', trekways_trip_list( $tid, '_trip_gallery' ) ), 'wp_attachment_is_image' ) );
	if ( ! $gallery && has_post_thumbnail() ) {
		$gallery = array( (int) get_post_thumbnail_id() );
	}
	$g_count = count( $gallery );

	// Sections in page order; the tab bar is built from this.
	$secs = array( 'overview' => __( 'Overview', 'trekways' ) );
	if ( $it ) {
		$secs['itinerary'] = __( 'Itinerary', 'trekways' );
	}
	if ( $inc || $exc ) {
		$secs['includes'] = __( 'Includes', 'trekways' );
	}
	if ( $gtk ) {
		$secs['good'] = __( 'Good to know', 'trekways' );
	}
	$secs['dates'] = __( 'Dates & prices', 'trekways' );
	if ( $map ) {
		$secs['route'] = __( 'Route map', 'trekways' );
	}
	if ( $reviews ) {
		$secs['reviews'] = __( 'Reviews', 'trekways' );
	}
	if ( $faq ) {
		$secs['faq'] = __( 'FAQ', 'trekways' );
	}
	$nights = $days_n > 1
		/* translators: 1: nights, 2: days. */
		? sprintf( __( '%1$d Nights %2$d Days', 'trekways' ), $days_n - 1, $days_n )
		: trekways_meta( $tid, '_trip_duration' );
	$state  = isset( $_GET['booking'] ) ? sanitize_key( wp_unslash( $_GET['booking'] ) ) : ''; // phpcs:ignore -- display only.
	?>
<div class="tw-trip">

	<?php if ( 'sent' === $state || 'error' === $state ) : ?>
	<div class="tw-note tw-note--<?php echo esc_attr( $state ); ?>" role="status">
		<?php
		if ( 'sent' === $state ) {
			esc_html_e( 'Thank you. Your request is in, and a copy is on its way to your inbox. We reply within 24 hours.', 'trekways' );
		} else {
			esc_html_e( 'Something went wrong. Please check your name and email and try again, or call us.', 'trekways' );
		}
		?>
	</div>
	<?php endif; ?>

	<div class="tw-wrap">
		<?php if ( $g_count ) : ?>
		<section class="tw-sg<?php echo 1 === $g_count ? ' tw-sg--one' : ''; ?>" aria-label="<?php esc_attr_e( 'Trip photos', 'trekways' ); ?>" style="--n:<?php echo (int) min( 5, $g_count ); ?>">
			<ul class="tw-sg__row" id="tw-sg">
				<?php
				foreach ( $gallery as $i => $gid ) :
					$cap = wp_get_attachment_caption( $gid );
					$cap = $cap ? $cap : $title;
					$alt = get_post_meta( $gid, '_wp_attachment_image_alt', true );
					?>
					<li style="--i:<?php echo (int) $i; ?>">
						<button type="button" class="tw-sg__ph" data-full="<?php echo esc_url( wp_get_attachment_image_url( $gid, '1536x1536' ) ); ?>" data-cap="<?php echo esc_attr( $cap ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: caption */ __( 'Open photo: %s', 'trekways' ), $cap ) ); ?>">
							<?php
							echo trekways_focal_img( $gid, 'large', array( // phpcs:ignore -- core-escaped.
								'alt'      => $alt ? $alt : $cap,
								'sizes'    => 1 === $g_count ? '100vw' : '(max-width: 760px) 42vw, ' . (int) ceil( 100 / min( 5, $g_count ) ) . 'vw',
								'loading'  => $i < 5 ? 'eager' : 'lazy',
								'decoding' => 'async',
							) );
							?>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $g_count > 1 ) : ?>
				<button type="button" class="tw-sg__all" data-lb="0">
					<?php /* translators: %d: number of photos. */ echo esc_html( sprintf( __( 'View all (%d)', 'trekways' ), $g_count ) ); ?>
				</button>
				<div class="tw-sg__bar"><div class="tw-sg__track" aria-hidden="true"><i id="tw-sgbar"></i></div><button type="button" data-lb="0"><?php /* translators: %d: number of photos. */ echo esc_html( sprintf( __( 'All photos (%d)', 'trekways' ), $g_count ) ); ?></button></div>
			<?php endif; ?>
		</section>
		<?php endif; ?>

		<div class="tw-tt" id="tw-tt">
			<ol class="tw-crumbs">
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'trekways' ); ?></a></li>
				<?php
				if ( $region ) :
					foreach ( array_reverse( get_ancestors( $region->term_id, 'region' ) ) as $anc ) :
						$at = get_term( $anc, 'region' );
						if ( $at && ! is_wp_error( $at ) ) :
							?>
							<li><a href="<?php echo esc_url( get_term_link( $at ) ); ?>"><?php echo esc_html( $at->name ); ?></a></li>
							<?php
						endif;
					endforeach;
					?>
					<li><a href="<?php echo esc_url( get_term_link( $region ) ); ?>"><?php echo esc_html( $region->name ); ?></a></li>
				<?php endif; ?>
				<li aria-current="page"><?php echo esc_html( $title ); ?></li>
			</ol>
			<h1><?php echo esc_html( $title ); ?></h1>
			<div class="tw-tt__sub">
				<?php if ( $badge ) : ?><span class="tw-tag tw-tag--hot"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
				<?php if ( $region ) : ?><span class="tw-tag"><?php echo esc_html( $region->name ); ?></span><?php endif; ?>
				<?php if ( $days_n ) : ?>
					<span>
						<?php
						/* translators: %d: number of days. */
						echo esc_html( sprintf( _n( '%d day', '%d days', $days_n, 'trekways' ), $days_n ) );
						if ( $start ) {
							/* translators: 1: start, 2: end. */
							echo esc_html( ', ' . ( preg_match( '#/| to |-#', $start ) ? $start : sprintf( __( '%1$s to %2$s', 'trekways' ), $start, $start ) ) );
						}
						?>
					</span>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<nav class="tw-tn" aria-label="<?php esc_attr_e( 'Trip sections', 'trekways' ); ?>">
		<ul id="tw-tn">
			<?php foreach ( $secs as $sk => $sl ) : ?>
				<li><a href="#tw-<?php echo esc_attr( $sk ); ?>"><?php echo esc_html( $sl ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<div class="tw-tl">
		<div class="tw-tl__main">

			<?php /* ============ Overview ============ */ ?>
			<section class="tw-ts" id="tw-overview">
				<h2><?php esc_html_e( 'Trip overview', 'trekways' ); ?></h2>
				<?php
				$diff  = trekways_meta( $tid, '_trip_difficulty' );
				$alt_t = trekways_meta( $tid, '_trip_altitude' );
				$facts = array(
					array( 'clock', __( 'Duration', 'trekways' ), esc_html( trekways_meta( $tid, '_trip_duration' ) ) ),
					array( 'grade', __( 'Difficulty', 'trekways' ), $diff ? trekways_trip_meter( $diff ) . esc_html( $diff ) : '' ),
					array( 'peak', __( 'Max altitude', 'trekways' ), esc_html( $alt_t && $peak_nm ? $alt_t . ', ' . $peak_nm : $alt_t ) ),
					array( 'group', __( 'Group size', 'trekways' ), esc_html( trekways_meta( $tid, '_trip_group_size' ) ) ),
					array( 'sun', __( 'Best season', 'trekways' ), esc_html( trekways_meta( $tid, '_trip_season' ) ) ),
				);
				$fmap = array( '_trip_walking' => 'walk', '_trip_accommodation' => 'bed', '_trip_meals' => 'meal', '_trip_transport' => 'plane', '_trip_start_end' => 'pin', '_trip_activity' => 'boot', '_trip_permits' => 'permit', '_trip_distance' => 'route' );
				foreach ( trekways_trip_fact_fields() as $fk => $fd ) {
					$facts[] = array( $fmap[ $fk ], $fd[0], esc_html( trekways_meta( $tid, $fk ) ) );
				}
				$facts = array_filter( $facts, function ( $f ) {
					return '' !== $f[2];
				} );
				if ( $facts ) :
					?>
					<ul class="tw-ov">
						<?php foreach ( $facts as $f ) : ?>
							<li><span class="tw-ov__ic"><?php echo trekways_trip_icon( $f[0] ); // phpcs:ignore -- static SVG. ?></span><div><small><?php echo esc_html( $f[1] ); ?></small><b><?php echo $f[2]; // phpcs:ignore -- escaped when built. ?></b></div></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( $hls ) : ?>
					<div class="tw-hlbox">
						<h3><?php esc_html_e( 'Highlights', 'trekways' ); ?></h3>
						<ul class="tw-hl">
							<?php foreach ( $hls as $h ) : ?><li><?php echo esc_html( $h ); ?></li><?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<div class="tw-prose"><?php the_content(); ?></div>
			</section>

			<?php /* ============ Itinerary ============ */ ?>
			<?php if ( $it ) : ?>
			<section class="tw-ts" id="tw-itinerary">
				<h2><?php esc_html_e( 'Itinerary', 'trekways' ); ?></h2>
				<?php
				$alt_svg = trekways_trip_alt_svg( $it, (int) get_post_meta( $tid, '_trip_peak_day', true ), $max_alt, $peak_nm );
				if ( $alt_svg ) :
					?>
					<div class="tw-alt">
						<div class="tw-alt__head"><b><?php esc_html_e( 'Altitude by day', 'trekways' ); ?></b><span><?php esc_html_e( 'Overnight altitude. Tap a point to open that day.', 'trekways' ); ?></span></div>
						<?php echo $alt_svg; // phpcs:ignore -- built and escaped in trekways_trip_alt_svg(). ?>
					</div>
				<?php endif; ?>
				<div class="tw-it__tools"><button type="button" id="tw-it-all" data-open="<?php esc_attr_e( 'Expand all', 'trekways' ); ?>" data-close="<?php esc_attr_e( 'Collapse all', 'trekways' ); ?>"><?php esc_html_e( 'Expand all', 'trekways' ); ?></button></div>
				<ol class="tw-it" id="tw-it">
					<?php
					foreach ( array_values( $it ) as $di => $d ) :
						$dn   = $di + 1;
						$pics = (array) $d['pics'];
						$np   = count( $pics );
						?>
						<li>
							<details class="tw-day<?php echo $np ? ' has-pic' : ''; ?>" id="tw-day-<?php echo (int) $dn; ?>"<?php echo 0 === $di ? ' open' : ''; ?>>
								<summary>
									<span class="tw-day__n"><?php echo esc_html( 'D' . $dn ); ?></span>
									<?php if ( $np ) : ?>
										<span class="tw-day__thumb" aria-hidden="true"><?php echo trekways_focal_img( $pics[0]['id'], 'medium', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '46px' ) ); // phpcs:ignore -- core-escaped. ?><?php if ( $np > 1 ) : ?><i><?php echo esc_html( '+' . ( $np - 1 ) ); ?></i><?php endif; ?></span>
									<?php endif; ?>
									<span class="tw-day__t"><small class="tw-day__k"><?php /* translators: %d: day number */ echo esc_html( sprintf( __( 'Day %d', 'trekways' ), $dn ) ); ?></small><b><?php echo esc_html( $d['title'] ); ?></b><?php if ( $d['sub'] ) : ?><span><?php echo esc_html( $d['sub'] ); ?></span><?php endif; ?></span>
									<?php if ( $d['alt'] ) : ?><span class="tw-day__alt"><?php echo esc_html( number_format_i18n( (int) $d['alt'] ) . ' m' ); ?></span><?php endif; ?>
									<?php echo str_replace( 'tw-ic', 'tw-ic tw-day__chev', trekways_trip_icon( 'chev' ) ); // phpcs:ignore -- static SVG. ?>
								</summary>
								<div class="tw-day__body">
									<div class="tw-day__txt">
										<?php echo wp_kses_post( wpautop( $d['desc'] ) ); ?>
										<div class="tw-day__meta">
											<?php if ( $d['alt'] ) : ?><span><?php echo trekways_trip_icon( 'peak' ); // phpcs:ignore ?><?php echo esc_html( number_format_i18n( (int) $d['alt'] ) . ' m' ); ?></span><?php endif; ?>
											<?php if ( $d['walk'] ) : ?><span><?php echo trekways_trip_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( $d['walk'] ); ?></span><?php endif; ?>
											<?php if ( $d['meals'] ) : ?><span><?php echo trekways_trip_icon( 'meal' ); // phpcs:ignore ?><?php echo esc_html( $d['meals'] ); ?></span><?php endif; ?>
											<?php if ( $d['stay'] ) : ?><span><?php echo trekways_trip_icon( 'bed' ); // phpcs:ignore ?><?php echo esc_html( $d['stay'] ); ?></span><?php endif; ?>
										</div>
									</div>
									<?php if ( $np ) : ?>
										<div class="tw-day__pics tw-day__pics--<?php echo (int) min( 3, $np ); ?>">
											<?php
											foreach ( $pics as $pi => $p ) :
												/* translators: 1: day number, 2: day title. */
												$pcap = sprintf( __( 'Day %1$d: %2$s', 'trekways' ), $dn, $d['title'] ) . ( $p['cap'] ? ', ' . $p['cap'] : '' );
												?>
												<button type="button" class="tw-day__pic" data-full="<?php echo esc_url( wp_get_attachment_image_url( $p['id'], '1536x1536' ) ); ?>" data-cap="<?php echo esc_attr( $pcap ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: caption */ __( 'Open photo: %s', 'trekways' ), $p['cap'] ? $p['cap'] : $d['title'] ) ); ?>">
													<?php echo trekways_focal_img( $p['id'], 'large', array( 'alt' => $p['cap'], 'loading' => 'lazy', 'sizes' => '(max-width: 760px) 92vw, 380px' ) ); // phpcs:ignore -- core-escaped. ?>
													<?php if ( 0 === $pi && $p['cap'] ) : ?><span><?php echo esc_html( $p['cap'] ); ?></span><?php endif; ?>
												</button>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>
							</details>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
			<?php endif; ?>

			<?php /* ============ Includes ============ */ ?>
			<?php if ( $inc || $exc ) : ?>
			<section class="tw-ts" id="tw-includes">
				<h2><?php esc_html_e( "What's included", 'trekways' ); ?></h2>
				<div class="tw-inc">
					<?php if ( $inc ) : ?>
					<div class="yes"><h3><i aria-hidden="true"><?php echo trekways_trip_icon( 'check' ); // phpcs:ignore ?></i><?php esc_html_e( 'Included', 'trekways' ); ?></h3><ul>
						<?php foreach ( $inc as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?>
					</ul></div>
					<?php endif; ?>
					<?php if ( $exc ) : ?>
					<div class="no"><h3><i aria-hidden="true"><?php echo trekways_plan_icon( 'close', 14 ); // phpcs:ignore ?></i><?php esc_html_e( 'Not included', 'trekways' ); ?></h3><ul>
						<?php foreach ( $exc as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?>
					</ul></div>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>

			<?php /* ============ Good to know ============ */ ?>
			<?php if ( $gtk ) : ?>
			<section class="tw-ts" id="tw-good">
				<h2><?php esc_html_e( 'Good to know', 'trekways' ); ?></h2>
				<div class="tw-gk">
					<div class="tw-gk__nav" role="tablist" aria-label="<?php esc_attr_e( 'Good to know topics', 'trekways' ); ?>">
						<?php foreach ( array_values( $gtk ) as $gi => $g ) : ?>
							<button type="button" role="tab" id="tw-gk-t<?php echo (int) $gi; ?>" aria-controls="tw-gk-p<?php echo (int) $gi; ?>" aria-selected="<?php echo 0 === $gi ? 'true' : 'false'; ?>"<?php echo 0 === $gi ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $g['t'] ); ?></button>
						<?php endforeach; ?>
					</div>
					<div class="tw-gk__panels">
						<?php foreach ( array_values( $gtk ) as $gi => $g ) : ?>
							<details class="tw-gk__p" id="tw-gk-p<?php echo (int) $gi; ?>" role="tabpanel" aria-labelledby="tw-gk-t<?php echo (int) $gi; ?>"<?php echo 0 === $gi ? ' open' : ''; ?>>
								<summary><?php echo esc_html( $g['t'] ); ?></summary>
								<div class="tw-gk__body"><?php echo wp_kses_post( wpautop( $g['h'] ) ); ?></div>
							</details>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<?php endif; ?>

			<?php /* ============ Dates ============ */ ?>
			<section class="tw-ts" id="tw-dates">
				<h2><?php esc_html_e( 'Dates & availability', 'trekways' ); ?></h2>
				<?php if ( $deps ) : ?>
					<p class="tw-lead"><?php esc_html_e( 'Join a fixed group departure, or pick your own start date for a private trek.', 'trekways' ); ?></p>
					<?php
					$months = array();
					foreach ( $deps as $d ) {
						$months[ substr( $d['date'], 0, 7 ) ] = wp_date( 'M Y', strtotime( $d['date'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
					}
					if ( count( $months ) > 1 ) :
						?>
						<div class="tw-dm" id="tw-dm" role="group" aria-label="<?php esc_attr_e( 'Filter by month', 'trekways' ); ?>">
							<button type="button" data-m="all" aria-pressed="true"><?php esc_html_e( 'All dates', 'trekways' ); ?></button>
							<?php foreach ( $months as $mk => $ml ) : ?><button type="button" data-m="<?php echo esc_attr( $mk ); ?>" aria-pressed="false"><?php echo esc_html( $ml ); ?></button><?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php
					$st_lbl = array(
						'guaranteed' => __( 'Guaranteed', 'trekways' ),
						'available'  => __( 'Available', 'trekways' ),
						'limited'    => __( 'Limited', 'trekways' ),
						'soldout'    => __( 'Sold out', 'trekways' ),
					);
					?>
					<ul class="tw-dl" id="tw-dl">
						<?php
						foreach ( $deps as $d ) :
							$off  = 'soldout' === $d['status'];
							$from = trekways_trip_date( $d['date'] );
							$to   = trekways_trip_date( $d['date'], max( 0, $days_n - 1 ) );
							$dow1 = wp_date( 'D', strtotime( $d['date'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
							$dow2 = wp_date( 'D', strtotime( $d['date'] . ' 12:00:00 UTC' ) + max( 0, $days_n - 1 ) * DAY_IN_SECONDS, new DateTimeZone( 'UTC' ) );
							?>
							<li class="tw-d<?php echo $off ? ' soldout' : ''; ?>" data-m="<?php echo esc_attr( substr( $d['date'], 0, 7 ) ); ?>">
								<div class="tw-d__when"><b><?php echo esc_html( $from . ' - ' . $to ); ?></b><small><?php /* translators: 1: weekday, 2: weekday, 3: days. */ echo esc_html( sprintf( __( '%1$s to %2$s, %3$d days', 'trekways' ), $dow1, $dow2, $days_n ) ); ?></small></div>
								<div class="tw-d__price"><small><?php esc_html_e( 'Per person', 'trekways' ); ?></small><?php if ( $d['was'] > $d['price'] ) : ?><s><?php echo esc_html( trekways_fd_money( $d['was'] ) ); ?></s><?php endif; ?><strong><?php echo esc_html( trekways_fd_money( $d['price'] ) ); ?></strong></div>
								<div class="tw-d__status"><span class="tw-dst tw-dst--<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( $st_lbl[ $d['status'] ] ); ?></span><span class="tw-d__seat"><?php echo esc_html( $d['line'] ); ?></span></div>
								<?php if ( $off ) : ?>
									<button type="button" class="tw-d__btn" disabled><?php esc_html_e( 'Sold out', 'trekways' ); ?></button>
								<?php else : ?>
									<button type="button" class="tw-d__btn" data-book="<?php echo esc_attr( $d['date'] ); ?>" data-range="<?php echo esc_attr( $from . ' - ' . $to ); ?>" data-price="<?php echo esc_attr( trekways_fd_money( $d['price'] ) ); ?>" data-status="<?php echo esc_attr( $st_lbl[ $d['status'] ] . ', ' . strtolower( $d['line'] ) ); ?>"><?php esc_html_e( 'Book', 'trekways' ); ?></button>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="tw-lead"><?php esc_html_e( 'No fixed group dates are listed right now. Pick your own start date and we will run it privately, or ask us about joining a group.', 'trekways' ); ?></p>
				<?php endif; ?>
				<div class="tw-own">
					<span class="tw-own__ic"><?php echo trekways_trip_icon( 'cal' ); // phpcs:ignore ?></span>
					<div><b><?php echo $deps ? esc_html__( 'None of these dates work?', 'trekways' ) : esc_html__( 'Choose your start date', 'trekways' ); ?></b><small><?php esc_html_e( 'Pick your own start date. We run this trip privately for 1 person or more.', 'trekways' ); ?></small></div>
					<button type="button" class="tp-btn tp-btn--dark" data-own><?php esc_html_e( 'Choose your own dates', 'trekways' ); ?></button>
				</div>
			</section>

			<?php /* ============ Route map ============ */ ?>
			<?php if ( $map ) : ?>
			<section class="tw-ts" id="tw-route">
				<h2><?php esc_html_e( 'Route map', 'trekways' ); ?></h2>
				<button type="button" class="tw-map" data-full="<?php echo esc_url( wp_get_attachment_image_url( $map, 'full' ) ); ?>" data-cap="<?php /* translators: %s: trip title */ echo esc_attr( sprintf( __( '%s route map', 'trekways' ), $title ) ); ?>" aria-label="<?php esc_attr_e( 'Open the route map full size', 'trekways' ); ?>">
					<?php echo wp_get_attachment_image( $map, 'large', false, array( 'loading' => 'lazy', 'alt' => sprintf( /* translators: %s: trip title */ __( '%s route map', 'trekways' ), $title ) ) ); ?>
				</button>
			</section>
			<?php endif; ?>

			<?php /* ============ Reviews ============ */ ?>
			<?php if ( $reviews ) : ?>
			<section class="tw-ts" id="tw-reviews">
				<div class="tw-rv__top">
					<div>
						<h2><?php esc_html_e( 'Traveller reviews', 'trekways' ); ?></h2>
						<p class="tw-lead">
							<?php
							/* translators: %d: number of reviews */
							echo esc_html( sprintf( _n( '%d review from someone who did this trip with us.', '%d reviews from people who did this trip with us.', count( $reviews ), 'trekways' ), count( $reviews ) ) );
							?>
						</p>
					</div>
					<?php
					$rv_score = trekways_reviews_mod( 'score' );
					$rv_url   = trekways_reviews_mod( 'listing_url' );
					if ( $rv_score ) :
						?>
						<div class="tw-rv__ta"><span><b><?php echo esc_html( $rv_score ); ?></b> <?php echo trekways_reviews_bubbles( $rv_score ); // phpcs:ignore -- escaped inside. ?> <?php echo esc_html( get_bloginfo( 'name' ) . ' ' . __( 'on Tripadvisor', 'trekways' ) ); ?></span><?php if ( $rv_url ) : ?><a href="<?php echo esc_url( $rv_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read all reviews', 'trekways' ); ?></a><?php endif; ?></div>
					<?php endif; ?>
				</div>
				<div class="tw-rvs" id="tw-rvs">
					<?php
					foreach ( array_values( $reviews ) as $ri => $r ) :
						$r_meta = array_filter( array( $r['country'], trekways_review_month( $r['month'] ) ) );
						?>
						<article class="tw-rv"<?php echo $ri >= 4 ? ' hidden' : ''; ?>>
							<header>
								<?php if ( (int) $r['photo'] && wp_get_attachment_image_url( (int) $r['photo'], 'thumbnail' ) ) : ?>
									<?php echo wp_get_attachment_image( (int) $r['photo'], 'thumbnail', false, array( 'class' => 'tw-rv__av', 'alt' => '', 'loading' => 'lazy' ) ); ?>
								<?php else : ?>
									<span class="tw-rv__av" aria-hidden="true"><?php echo esc_html( trekways_review_initials( $r['name'] ) ); ?></span>
								<?php endif; ?>
								<div><b><?php echo esc_html( $r['name'] ); ?></b><?php if ( $r_meta ) : ?><small><?php echo esc_html( implode( ' / ', $r_meta ) ); ?></small><?php endif; ?></div>
								<?php if ( (int) $r['rating'] ) : ?><span class="tw-rv__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rating */ __( 'Rated %d out of 5', 'trekways' ), (int) $r['rating'] ) ); ?>"><?php echo str_repeat( '<i class="on"></i>', (int) $r['rating'] ) . str_repeat( '<i></i>', 5 - (int) $r['rating'] ); // phpcs:ignore -- static markup. ?></span><?php endif; ?>
							</header>
							<?php if ( mb_strlen( $r['title'] ) > 4 ) : ?><h3><?php echo esc_html( $r['title'] ); ?></h3><?php endif; ?>
							<p class="tw-rv__t"><?php echo esc_html( $r['text'] ); ?></p>
							<button type="button" class="tw-rv__more" data-more="<?php esc_attr_e( 'Read more', 'trekways' ); ?>" data-less="<?php esc_attr_e( 'Show less', 'trekways' ); ?>"><?php esc_html_e( 'Read more', 'trekways' ); ?></button>
						</article>
					<?php endforeach; ?>
				</div>
				<?php if ( count( $reviews ) > 4 ) : ?>
					<button type="button" class="tw-rv__all" id="tw-rv-all"><?php /* translators: %d: reviews */ echo esc_html( sprintf( __( 'Show all %d reviews', 'trekways' ), count( $reviews ) ) ); ?></button>
				<?php endif; ?>
			</section>
			<?php endif; ?>

			<?php /* ============ FAQ ============ */ ?>
			<?php if ( $faq ) : ?>
			<section class="tw-ts" id="tw-faq">
				<h2><?php esc_html_e( 'Frequently asked questions', 'trekways' ); ?></h2>
				<div class="tw-faq">
					<?php foreach ( $faq as $q ) : ?>
						<details><summary><?php echo esc_html( $q['q'] ); ?></summary><div class="tw-faq__a"><?php echo wp_kses_post( wpautop( $q['a'] ) ); ?></div></details>
					<?php endforeach; ?>
				</div>
			</section>
			<?php endif; ?>
		</div>

		<?php /* ============ Sidebar ============ */ ?>
		<aside class="tw-side" aria-label="<?php esc_attr_e( 'Price and booking', 'trekways' ); ?>">
			<div class="tw-price">
				<div class="tw-price__top">
					<?php if ( $price ) : ?>
						<small><?php esc_html_e( 'All inclusive price, from', 'trekways' ); ?></small>
						<strong><?php echo esc_html( $price ); ?></strong>
					<?php else : ?>
						<strong class="tw-price__ask"><?php esc_html_e( 'Price on request', 'trekways' ); ?></strong>
					<?php endif; ?>
					<?php if ( $nights ) : ?><span class="tw-price__days"><?php echo trekways_trip_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( $nights ); ?></span><?php endif; ?>
				</div>
				<?php if ( $tiers ) : ?>
				<div class="tw-gp open" id="tw-gp">
					<button type="button" class="tw-gp__toggle" id="tw-gp-btn" aria-expanded="true" aria-controls="tw-gp-body"><?php esc_html_e( 'Group size & price', 'trekways' ); ?> <i aria-hidden="true"></i></button>
					<div class="tw-gp__body" id="tw-gp-body"><div><div class="tw-gp__inner">
						<p class="tw-gp__note"><?php esc_html_e( 'The bigger the group, the lower the price per person', 'trekways' ); ?></p>
						<div class="tw-gp__head"><span><?php esc_html_e( 'No. of travellers', 'trekways' ); ?></span><span><?php esc_html_e( 'Price per person', 'trekways' ); ?></span></div>
						<?php foreach ( $tiers as $t ) : ?>
							<div class="tw-gp__row" data-from="<?php echo (int) $t['from']; ?>" data-to="<?php echo (int) $t['to']; ?>"><span><?php echo esc_html( $t['from'] === $t['to'] ? $t['from'] . ' Pax' : $t['from'] . ' - ' . $t['to'] . ' Pax' ); ?></span><i aria-hidden="true"></i><b><?php echo esc_html( trekways_fd_money( $t['price'] ) ); ?></b></div>
						<?php endforeach; ?>
					</div></div></div>
				</div>
				<?php endif; ?>
				<div class="tw-price__acts">
					<a class="tp-btn tp-btn--amber" href="#tw-dates"><?php esc_html_e( 'Check availability', 'trekways' ); ?></a>
					<button type="button" class="tp-btn tp-btn--line" data-inq><?php esc_html_e( 'Make an inquiry', 'trekways' ); ?></button>
				</div>
				<ul class="tw-price__trust">
					<?php
					$trust = apply_filters( 'trekways_trip_trust', array(
						__( 'No payment to request', 'trekways' ),
						__( 'Reply within 24 hours', 'trekways' ),
						__( 'Private dates on request', 'trekways' ),
						__( 'Licensed local operator', 'trekways' ),
					) );
					foreach ( $trust as $tr ) :
						?>
						<li><?php echo trekways_trip_icon( 'check' ); // phpcs:ignore ?><?php echo esc_html( $tr ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php
				$ta_score = trekways_reviews_mod( 'score' );
				$ta_count = trekways_reviews_mod( 'count' );
				$ta_url   = trekways_reviews_mod( 'listing_url' );
				if ( $ta_score ) :
					?>
					<div class="tw-price__ta">
						<div>
							<b><?php echo esc_html( $ta_score ); ?></b> <?php echo trekways_reviews_bubbles( $ta_score ); // phpcs:ignore -- escaped inside. ?>
							<small>
								<?php
								echo esc_html( get_bloginfo( 'name' ) . ' ' . __( 'on Tripadvisor', 'trekways' ) );
								if ( $ta_count ) {
									/* translators: %s: number of reviews. */
									echo esc_html( ', ' . sprintf( __( '%s reviews', 'trekways' ), $ta_count ) );
								}
								?>
							</small>
						</div>
						<?php if ( $ta_url ) : ?><a href="<?php echo esc_url( $ta_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read reviews', 'trekways' ); ?></a><?php endif; ?>
					</div>
				<?php endif; ?>
				<div class="tw-price__more">
					<a href="#" data-inq><?php echo trekways_trip_icon( 'edit' ); // phpcs:ignore ?><?php esc_html_e( 'Customize trip', 'trekways' ); ?></a>
					<a href="<?php echo esc_url( trekways_trip_pdf_url( $tid ) ); ?>" rel="nofollow" download><?php echo trekways_trip_icon( 'down' ); // phpcs:ignore ?><?php esc_html_e( 'Download PDF', 'trekways' ); ?></a>
				</div>
			</div>

			<?php
			$offices = get_posts( array(
				'post_type'   => 'tw_office',
				'post_status' => 'publish',
				'numberposts' => 6,
				'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
			) );
			$wa      = preg_replace( '/[^\d]/', '', (string) trekways_plan_mod( 'whatsapp' ) );
			if ( $offices || $wa ) :
				?>
				<div class="tw-ex">
					<div class="tw-ex__head"><span class="tw-ex__av" aria-hidden="true"><i></i><i></i><i></i></span><div><b><?php esc_html_e( 'Talk to an expert', 'trekways' ); ?></b><small><?php esc_html_e( 'Usually replies within 24 hours', 'trekways' ); ?></small></div></div>
					<ul>
						<?php
						foreach ( $offices as $o ) :
							$ph = get_post_meta( $o->ID, '_office_phone', true );
							if ( ! $ph ) {
								continue;
							}
							$fl  = get_post_meta( $o->ID, '_office_flag', true );
							$img = '';
							if ( has_post_thumbnail( $o ) ) {
								$img = get_the_post_thumbnail( $o, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) );
							} elseif ( $fl && file_exists( TREKWAYS_DIR . '/images/flags/' . $fl . '.svg' ) ) {
								$img = '<img src="' . esc_url( TREKWAYS_URI . '/images/flags/' . $fl . '.svg' ) . '" alt="" width="24" height="17" loading="lazy">';
							}
							?>
							<li><?php echo $img; // phpcs:ignore -- escaped above or core-escaped. ?><div><span><?php echo esc_html( get_the_title( $o ) ); ?></span><a class="tel" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $ph ) ); ?>"><?php echo esc_html( $ph ); ?></a></div></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $wa ) : ?>
						<a class="tw-ex__wa" href="<?php echo esc_url( 'https://wa.me/' . $wa . '?text=' . rawurlencode( sprintf( /* translators: %s: trip title */ __( 'Hi, I have a question about the %s.', 'trekways' ), $title ) ) ); ?>" target="_blank" rel="noopener"><?php echo trekways_trip_icon( 'wa' ); // phpcs:ignore ?><?php esc_html_e( 'Chat on WhatsApp', 'trekways' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</aside>
	</div>

	<?php
	/* ============ Related trips ============ */
	$rel_args = array(
		'post_type'      => 'trip',
		'post_status'    => 'publish',
		'posts_per_page' => 4,
		'post__not_in'   => array( $tid ),
		'no_found_rows'  => true,
	);
	if ( $region ) {
		$rel_args['tax_query'] = array( array( 'taxonomy' => 'region', 'terms' => $region->term_id ) ); // phpcs:ignore -- 4 posts.
	}
	$rel = new WP_Query( $rel_args );
	if ( $rel->have_posts() ) :
		?>
		<section class="tw-rel" aria-labelledby="tw-rel-title">
			<h2 id="tw-rel-title">
				<?php
				/* translators: %s: region name. */
				echo esc_html( $region ? sprintf( __( 'More trips in %s', 'trekways' ), $region->name ) : __( 'More trips', 'trekways' ) );
				?>
			</h2>
			<div class="tw-rel__row">
				<?php
				while ( $rel->have_posts() ) :
					$rel->the_post();
					$rp = trekways_meta( get_the_ID(), '_trip_price' );
					$rd = trekways_meta( get_the_ID(), '_trip_duration' );
					?>
					<a href="<?php the_permalink(); ?>">
						<?php
						if ( has_post_thumbnail() ) {
							echo trekways_focal_img( get_post_thumbnail_id(), 'trekways_card', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore -- core-escaped.
						} else {
							echo '<img src="' . esc_url( TREKWAYS_URI . '/images/trip-placeholder.webp' ) . '" alt="" loading="lazy">';
						}
						?>
						<div><b><?php the_title(); ?></b><span><?php echo esc_html( implode( ' / ', array_filter( array( $rd, $rp ? sprintf( /* translators: %s: price */ __( 'from %s', 'trekways' ), $rp ) : '' ) ) ) ); ?></span></div>
					</a>
				<?php endwhile; ?>
			</div>
		</section>
		<?php
		wp_reset_postdata();
	endif;
	?>

	<?php /* ============ Mobile bar, dialogs, lightbox ============ */ ?>
	<div class="tw-mbar" id="tw-mbar">
		<div><?php if ( $price ) : ?><small><?php esc_html_e( 'From, per person', 'trekways' ); ?></small><strong><?php echo esc_html( $price ); ?></strong><?php endif; ?></div>
		<a class="tp-btn tp-btn--amber" href="#tw-dates"><?php esc_html_e( 'Check availability', 'trekways' ); ?></a>
	</div>

	<dialog class="tw-dlg" id="tw-dlg-inq" aria-labelledby="tw-inq-t">
		<form method="post" action="<?php echo esc_url( $book_url ); ?>">
			<button type="button" class="tw-dlg__x" data-close aria-label="<?php esc_attr_e( 'Close', 'trekways' ); ?>">&times;</button>
			<h3 id="tw-inq-t"><?php esc_html_e( 'Quick inquiry', 'trekways' ); ?></h3>
			<p class="tw-dlg__sub"><?php echo esc_html( $title . '. ' . __( 'Ask anything: dates, fitness, a custom itinerary.', 'trekways' ) ); ?></p>
			<input type="hidden" name="action" value="trekways_booking">
			<input type="hidden" name="booking_type" value="inquiry">
			<input type="hidden" name="trip_id" value="<?php echo (int) $tid; ?>">
			<input type="hidden" name="trip_name" value="<?php echo esc_attr( $title ); ?>">
			<input type="hidden" name="trekways_booking_nonce" value="<?php echo esc_attr( wp_create_nonce( 'trekways_booking' ) ); ?>">
			<?php wp_referer_field(); ?>
			<div class="tw-hp" aria-hidden="true"><label>Website<input type="text" name="tw_website" tabindex="-1" autocomplete="off"></label></div>
			<div class="tw-f">
				<label><?php esc_html_e( 'Full name', 'trekways' ); ?><input name="full_name" autocomplete="name" required></label>
				<label><?php esc_html_e( 'Email', 'trekways' ); ?><input type="email" name="email" autocomplete="email" required></label>
				<label><?php esc_html_e( 'Phone / WhatsApp', 'trekways' ); ?><input type="tel" name="phone" autocomplete="tel"></label>
				<label><?php esc_html_e( 'Travellers', 'trekways' ); ?><input type="number" name="travellers" min="1" max="50" value="2"></label>
				<label class="w"><?php esc_html_e( 'Your question', 'trekways' ); ?><textarea name="message" rows="3"></textarea></label>
			</div>
			<button type="submit" class="tp-btn tp-btn--amber"><?php esc_html_e( 'Send inquiry', 'trekways' ); ?></button>
			<p class="tw-dlg__note"><?php esc_html_e( 'We reply by email, usually within 24 hours.', 'trekways' ); ?></p>
		</form>
	</dialog>

	<dialog class="tw-dlg tw-dlg--wide" id="tw-dlg-bk" aria-labelledby="tw-bk-t">
		<form method="post" action="<?php echo esc_url( $book_url ); ?>" id="tw-bk-form">
			<button type="button" class="tw-dlg__x" data-close aria-label="<?php esc_attr_e( 'Close', 'trekways' ); ?>">&times;</button>
			<h3 id="tw-bk-t"><?php esc_html_e( 'Book this trip', 'trekways' ); ?></h3>
			<p class="tw-dlg__sub" id="tw-bk-sub"></p>
			<input type="hidden" name="action" value="trekways_booking">
			<input type="hidden" name="booking_type" id="tw-bk-type" value="custom">
			<input type="hidden" name="trip_id" value="<?php echo (int) $tid; ?>">
			<input type="hidden" name="trip_name" value="<?php echo esc_attr( $title ); ?>">
			<input type="hidden" name="departure_date" id="tw-bk-dep" value="">
			<input type="hidden" name="trekways_booking_nonce" value="<?php echo esc_attr( wp_create_nonce( 'trekways_booking' ) ); ?>">
			<?php wp_referer_field(); ?>
			<div class="tw-hp" aria-hidden="true"><label>Website<input type="text" name="tw_website" tabindex="-1" autocomplete="off"></label></div>
			<div class="tw-oc" id="tw-bk-own">
				<div class="tw-ocal">
					<div class="tw-ocal__top"><button type="button" class="tw-ocal__nav" id="tw-oc-prev" aria-label="<?php esc_attr_e( 'Previous month', 'trekways' ); ?>">&lsaquo;</button><b id="tw-oc-title" aria-live="polite"></b><button type="button" class="tw-ocal__nav" id="tw-oc-next" aria-label="<?php esc_attr_e( 'Next month', 'trekways' ); ?>">&rsaquo;</button></div>
					<div class="tw-ocal__g" id="tw-oc-grid"></div>
					<?php if ( $deps ) : ?><div class="tw-ocal__leg"><?php esc_html_e( 'Fixed group departure that day', 'trekways' ); ?></div><?php endif; ?>
				</div>
				<div class="tw-sum">
					<div><small><?php esc_html_e( 'Start', 'trekways' ); ?></small><b id="tw-oc-start"><?php esc_html_e( 'Pick a date', 'trekways' ); ?></b></div>
					<div><small><?php esc_html_e( 'Finish', 'trekways' ); ?></small><b id="tw-oc-end">-</b></div>
					<div><small><?php esc_html_e( 'Travellers', 'trekways' ); ?></small><span class="tw-step"><button type="button" id="tw-pax-m" aria-label="<?php esc_attr_e( 'Fewer travellers', 'trekways' ); ?>">-</button><output id="tw-pax-o">2</output><button type="button" id="tw-pax-p" aria-label="<?php esc_attr_e( 'More travellers', 'trekways' ); ?>">+</button></span></div>
					<div class="tot"><small><?php esc_html_e( 'Estimated total', 'trekways' ); ?></small><b id="tw-oc-tot"></b><span id="tw-oc-pp"></span></div>
				</div>
			</div>
			<div class="tw-f">
				<label class="w" id="tw-bk-datewrap" hidden><?php esc_html_e( 'Departure', 'trekways' ); ?><input id="tw-bk-date" readonly tabindex="-1"></label>
				<label id="tw-bk-paxwrap" hidden><?php esc_html_e( 'Travellers', 'trekways' ); ?><input type="number" name="travellers" id="tw-bk-pax" min="1" max="50" value="2"></label>
				<label><?php esc_html_e( 'Full name', 'trekways' ); ?><input name="full_name" autocomplete="name" required></label>
				<label><?php esc_html_e( 'Email', 'trekways' ); ?><input type="email" name="email" autocomplete="email" required></label>
				<label><?php esc_html_e( 'Phone / WhatsApp', 'trekways' ); ?><input type="tel" name="phone" autocomplete="tel"></label>
				<label><?php esc_html_e( 'Country', 'trekways' ); ?><input name="country" autocomplete="country-name"></label>
				<label class="w"><?php esc_html_e( 'Message (optional)', 'trekways' ); ?><textarea name="message" rows="2"></textarea></label>
			</div>
			<button type="submit" class="tp-btn tp-btn--amber" id="tw-bk-send"><?php esc_html_e( 'Send booking request', 'trekways' ); ?></button>
			<p class="tw-dlg__note"><?php esc_html_e( 'No payment now. We confirm availability by email first.', 'trekways' ); ?></p>
		</form>
	</dialog>

	<div class="tw-lb" id="tw-lb" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Photo gallery', 'trekways' ); ?>" hidden>
		<button type="button" class="tw-lb__x" id="tw-lbx" aria-label="<?php esc_attr_e( 'Close', 'trekways' ); ?>">&times;</button>
		<button type="button" class="tw-lb__btn tw-lb__prev" id="tw-lbp" aria-label="<?php esc_attr_e( 'Previous photo', 'trekways' ); ?>">&lsaquo;</button>
		<img id="tw-lbi" alt="">
		<button type="button" class="tw-lb__btn tw-lb__next" id="tw-lbn" aria-label="<?php esc_attr_e( 'Next photo', 'trekways' ); ?>">&rsaquo;</button>
		<div class="tw-lb__cap" id="tw-lbc"></div>
	</div>
</div>
	<?php
endwhile;

get_template_part( 'parts/footer' );