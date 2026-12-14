<?php
/**
 * Trip PDF: an uploaded PDF wins; otherwise the site builds one from the trip.
 *
 * URL: /{trip-slug}/?trip-pdf=1
 * Contents: cover photo, facts, overview, highlights, itinerary, included / not included,
 * contact block. No dates or prices (they change too often for a file people keep).
 *
 * Built with dompdf (lib/dompdf, server side only, nothing loads in the browser).
 * Each PDF is cached in uploads/trekways-pdf/ and rebuilt when the trip is updated.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Link for the Download PDF button.
 */
function trekways_trip_pdf_url( $post_id ) {
	$pdf = (int) get_post_meta( $post_id, '_trip_pdf', true );
	if ( $pdf && wp_get_attachment_url( $pdf ) ) {
		return wp_get_attachment_url( $pdf );
	}
	return add_query_arg( 'trip-pdf', '1', get_permalink( $post_id ) );
}

/**
 * Cache folder (created on first use, not browsable).
 */
function trekways_trip_pdf_dir() {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'trekways-pdf';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
	}
	return $dir;
}

/**
 * Serve the PDF on /{trip}/?trip-pdf=1.
 */
function trekways_trip_pdf_serve() {
	if ( ! isset( $_GET['trip-pdf'] ) || ! is_singular( 'trip' ) ) { // phpcs:ignore -- read-only switch.
		return;
	}
	$post = get_queried_object();
	if ( ! $post || 'publish' !== $post->post_status ) {
		return;
	}
	$name = sanitize_file_name( $post->post_name . '-trek-ways-nepal.pdf' );

	// Uploaded file wins.
	$upload = (int) get_post_meta( $post->ID, '_trip_pdf', true );
	if ( $upload && wp_get_attachment_url( $upload ) ) {
		wp_safe_redirect( wp_get_attachment_url( $upload ) );
		exit;
	}

	$dir  = trekways_trip_pdf_dir();
	$key  = substr( md5( $post->post_modified_gmt . '|' . filemtime( __FILE__ ) . '|' . get_option( 'trekways_pdf_salt', '1' ) ), 0, 10 );
	$file = $dir . '/' . $post->ID . '-' . $key . '.pdf';

	if ( ! file_exists( $file ) ) {
		$bytes = trekways_trip_pdf_build( $post );
		if ( ! $bytes ) {
			wp_die( esc_html__( 'Sorry, the PDF could not be created right now. Please try again, or ask us to email it to you.', 'trekways' ), '', array( 'response' => 500 ) );
		}
		foreach ( (array) glob( $dir . '/' . $post->ID . '-*.pdf' ) as $old ) {
			wp_delete_file( $old ); // Drop older versions of this trip.
		}
		file_put_contents( $file, $bytes ); // phpcs:ignore
	}

	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $file ) );
	header( 'X-Robots-Tag: noindex, nofollow' );
	readfile( $file ); // phpcs:ignore
	exit;
}
add_action( 'template_redirect', 'trekways_trip_pdf_serve', 1 );

/**
 * Rebuild everything after contact details change (Customizer or offices).
 */
function trekways_trip_pdf_flush() {
	update_option( 'trekways_pdf_salt', (string) time(), false );
}
add_action( 'customize_save_after', 'trekways_trip_pdf_flush' );
add_action( 'save_post_tw_office', 'trekways_trip_pdf_flush' );

/**
 * Cover image cropped to 16:7 around the focal point, as a local file path.
 */
function trekways_trip_pdf_cover( $post_id ) {
	$gal = array_values( array_filter( array_map( 'intval', trekways_trip_list( $post_id, '_trip_gallery' ) ), 'wp_attachment_is_image' ) );
	$id  = has_post_thumbnail( $post_id ) ? (int) get_post_thumbnail_id( $post_id ) : ( $gal ? $gal[0] : 0 );
	if ( ! $id ) {
		return '';
	}
	$src = get_attached_file( $id );
	if ( ! $src || ! file_exists( $src ) ) {
		return '';
	}
	$f    = trekways_focal( $id );
	$out  = trekways_trip_pdf_dir() . '/cover-' . $id . '-' . $f[0] . '-' . $f[1] . '.jpg';
	if ( file_exists( $out ) ) {
		return $out;
	}
	$ed = wp_get_image_editor( $src );
	if ( is_wp_error( $ed ) ) {
		return '';
	}
	$size = $ed->get_size();
	$w    = $size['width'];
	$h    = $size['height'];
	$tw   = $w;
	$th   = (int) round( $w * 7 / 16 );
	if ( $th > $h ) {
		$th = $h;
		$tw = (int) round( $h * 16 / 7 );
	}
	$x = (int) max( 0, min( $w - $tw, round( $w * $f[0] / 100 - $tw / 2 ) ) );
	$y = (int) max( 0, min( $h - $th, round( $h * $f[1] / 100 - $th / 2 ) ) );
	$ed->crop( $x, $y, $tw, $th, 1600, 700 );
	$ed->set_quality( 78 );
	$saved = $ed->save( $out, 'image/jpeg' );
	return is_wp_error( $saved ) ? '' : $saved['path'];
}

/**
 * Route map image as a local file path ('' when the trip has none).
 * Uses the 1536 or large size so the PDF stays light; falls back to the original.
 */
function trekways_trip_pdf_map( $post_id ) {
	$id = (int) get_post_meta( $post_id, '_trip_route_map', true );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return '';
	}
	$up = wp_upload_dir();
	foreach ( array( '1536x1536', 'large' ) as $size ) {
		$i = image_get_intermediate_size( $id, $size );
		if ( $i && ! empty( $i['path'] ) && file_exists( trailingslashit( $up['basedir'] ) . $i['path'] ) ) {
			return trailingslashit( $up['basedir'] ) . $i['path'];
		}
	}
	$f = get_attached_file( $id );
	return ( $f && file_exists( $f ) ) ? $f : '';
}

/**
 * Build the PDF. Returns the bytes, or '' on failure.
 */
function trekways_trip_pdf_build( $post ) {
	if ( ! class_exists( '\Dompdf\Dompdf' ) ) {
		require_once TREKWAYS_DIR . '/lib/dompdf/autoload.inc.php';
	}
	try {
		$opt = new \Dompdf\Options();
		$opt->set( 'isRemoteEnabled', false );
		$opt->set( 'isPhpEnabled', false );
		$opt->set( 'isFontSubsettingEnabled', true );
		$opt->set( 'defaultFont', 'helvetica' );
		$opt->set( 'chroot', array( TREKWAYS_DIR, trekways_trip_pdf_dir(), wp_upload_dir()['basedir'] ) );
		$opt->set( 'fontDir', trekways_trip_pdf_dir() );
		$opt->set( 'fontCache', trekways_trip_pdf_dir() );
		$opt->set( 'tempDir', trekways_trip_pdf_dir() );
		$pdf = new \Dompdf\Dompdf( $opt );
		$pdf->setPaper( 'A4', 'portrait' );
		$pdf->loadHtml( trekways_trip_pdf_html( $post ), 'UTF-8' );
		$pdf->render();

		// Footer on every page.
		$canvas = $pdf->getCanvas();
		$fm     = $pdf->getFontMetrics();
		$font   = $fm->getFont( 'manrope' );
		$foot   = wp_parse_url( home_url(), PHP_URL_HOST ) . '   |   ' . $post->post_title;
		$canvas->page_text( 40, 812, $foot, $font, 7.5, array( 0.42, 0.40, 0.52 ) );
		$canvas->page_text( 515, 812, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7.5, array( 0.42, 0.40, 0.52 ) );

		return $pdf->output();
	} catch ( \Throwable $e ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Trek Ways PDF: ' . $e->getMessage() ); // phpcs:ignore
		}
		return '';
	}
}

/**
 * The HTML that dompdf turns into the PDF (CSS 2.1 + tables: dompdf has no flex or grid).
 */
function trekways_trip_pdf_html( $post ) {
	$id     = $post->ID;
	$m      = function ( $k ) use ( $id ) {
		return trim( (string) get_post_meta( $id, $k, true ) );
	};
	$days_n = trekways_trip_days( $id );
	$region = trekways_trip_region( $id );
	$it     = trekways_trip_list( $id, '_trip_itinerary' );
	$inc    = trekways_trip_lines( $id, '_trip_includes' );
	$exc    = trekways_trip_lines( $id, '_trip_excludes' );
	$hls    = trekways_trip_lines( $id, '_trip_highlights' );
	$cover  = trekways_trip_pdf_cover( $id );
	$map    = trekways_trip_pdf_map( $id );
	$gtk    = trekways_trip_list( $id, '_trip_gtk' );
	$start  = $m( '_trip_start_end' );
	$fonts  = TREKWAYS_DIR . '/fonts/pdf/';

	// Overview text: the editor content without blocks, shortcodes, images or embeds.
	$body = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore -- core hook.
	$body = wp_kses( $body, array( 'p' => array(), 'br' => array(), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array() ) );

	$facts = array(
		__( 'Duration', 'trekways' )        => $m( '_trip_duration' ),
		__( 'Difficulty', 'trekways' )      => $m( '_trip_difficulty' ),
		__( 'Max altitude', 'trekways' )    => trim( $m( '_trip_altitude' ) . ( $m( '_trip_peak_name' ) ? ', ' . $m( '_trip_peak_name' ) : '' ), ', ' ),
		__( 'Group size', 'trekways' )      => $m( '_trip_group_size' ),
		__( 'Best season', 'trekways' )     => $m( '_trip_season' ),
		__( 'Walking per day', 'trekways' ) => $m( '_trip_walking' ),
		__( 'Accommodation', 'trekways' )   => $m( '_trip_accommodation' ),
		__( 'Meals', 'trekways' )           => $m( '_trip_meals' ),
		__( 'Transport', 'trekways' )       => $m( '_trip_transport' ),
		__( 'Start / end', 'trekways' )     => $start,
		__( 'Activity', 'trekways' )        => $m( '_trip_activity' ),
		__( 'Permits', 'trekways' )         => $m( '_trip_permits' ),
		__( 'Distance', 'trekways' )        => $m( '_trip_distance' ),
	);
	$facts = array_filter( $facts, 'strlen' );

	$offices = get_posts( array( 'post_type' => 'tw_office', 'post_status' => 'publish', 'numberposts' => 4, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ) ) );
	$wa      = preg_replace( '/[^\d]/', '', (string) trekways_plan_mod( 'whatsapp' ) );
	$alt_svg = $it ? trekways_trip_alt_svg( $it, (int) $m( '_trip_peak_day' ), (int) preg_replace( '/[^\d]/', '', $m( '_trip_altitude' ) ), $m( '_trip_peak_name' ) ) : '';

	ob_start();
	?>
<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
@font-face { font-family: 'manrope'; font-weight: normal; src: url('<?php echo esc_attr( $fonts . 'Manrope-Regular.ttf' ); ?>'); }
@font-face { font-family: 'manrope'; font-weight: bold; src: url('<?php echo esc_attr( $fonts . 'Manrope-Bold.ttf' ); ?>'); }
@font-face { font-family: 'bricolage'; font-weight: bold; src: url('<?php echo esc_attr( $fonts . 'Bricolage-Bold.ttf' ); ?>'); }
@page { margin: 0 0 48px 0; }
body { margin: 0; font-family: 'manrope', helvetica, sans-serif; font-size: 10pt; line-height: 1.55; color: #2b2540; }
.band { background: #2F195F; color: #fff; padding: 18px 40px; }
.band table { width: 100%; border-collapse: collapse; }
.brand { font-family: 'bricolage'; font-weight: bold; font-size: 15pt; color: #fff; }
.brand span { color: #FF9E45; }
.site { text-align: right; font-size: 8.5pt; color: #d9d0f5; }
.cover { display: block; width: 100%; height: auto; }
.wrap { padding: 0 40px; }
.kicker { margin: 22px 0 4px; font-size: 8pt; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #8B6FE8; }
h1 { margin: 0 0 4px; font-family: 'bricolage'; font-weight: bold; font-size: 26pt; line-height: 1.1; color: #2F195F; }
.sub { margin: 0 0 16px; color: #6b6585; font-size: 10.5pt; }
h2 { margin: 26px 0 10px; font-family: 'bricolage'; font-weight: bold; font-size: 16pt; color: #2F195F; page-break-after: avoid; }
h2 i { display: inline-block; width: 22px; height: 3px; margin-right: 8px; background: #F2762E; vertical-align: middle; }
h3, h4 { margin: 14px 0 6px; font-size: 11pt; color: #2b2540; }
p { margin: 0 0 8px; }
.facts { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #e6e1f3; }
.facts td { width: 33.33%; padding: 9px 12px; vertical-align: top; border-bottom: 1px solid #efebf8; border-right: 1px solid #efebf8; }
.facts small { display: block; font-size: 7.5pt; font-weight: bold; letter-spacing: .6px; text-transform: uppercase; color: #8a84a0; }
.facts b { font-size: 10pt; color: #2b2540; }
ul.hl { margin: 6px 0 0; padding: 0; list-style: none; }
ul.hl li { margin: 0 0 5px; padding-left: 16px; position: relative; }
ul.hl li:before { content: ""; position: absolute; left: 0; top: 14px; width: 7px; height: 7px; background: #F2762E; border-radius: 4px; }
.chart { page-break-inside: avoid; margin: 0 0 10px; padding: 10px 12px 4px; border: 1px solid #e6e1f3; }
.chart small { display: block; font-size: 7.5pt; font-weight: bold; letter-spacing: .6px; text-transform: uppercase; color: #8a84a0; }
.chart img { width: 100%; height: auto; }
.day { padding: 10px 0 8px; border-top: 1px solid #efebf8; }
table.dh { width: 100%; border-collapse: collapse; page-break-inside: avoid; page-break-after: avoid; }
table.dh td { vertical-align: top; padding: 0; }
td.dn { width: 58px; }
.dn span { display: block; width: 44px; padding: 6px 0 5px; text-align: center; background: #f3f0fb; color: #2F195F; font-size: 7pt; font-weight: bold; letter-spacing: .8px; text-transform: uppercase; line-height: 1.2; }
.dn span b { display: block; font-family: 'bricolage'; font-size: 15pt; letter-spacing: 0; }
.db { padding-left: 58px; margin-top: 4px; }
.dt { font-weight: bold; font-size: 11pt; color: #2b2540; }
.ds { color: #6b6585; font-size: 9pt; margin: 1px 0 5px; }
.dd p { margin: 0 0 5px; }
.meta { margin-top: 3px; font-size: 8.5pt; color: #4b4566; }
.meta span { display: inline-block; margin-right: 6px; padding: 2px 7px; background: #f3f0fb; }
.incs { border: 1px solid #e6e1f3; padding: 12px 14px; margin-bottom: 10px; }
.incs h3 { margin: 0 0 8px; font-size: 10.5pt; page-break-after: avoid; }
.yes h3 { color: #1f9d67; } .no h3 { color: #c0392b; }
.incs ul { margin: 0; padding: 0; list-style: none; }
.incs li { margin: 0 0 5px; padding-left: 14px; position: relative; font-size: 9.5pt; page-break-inside: avoid; }
.incs li:before { content: ""; position: absolute; left: 0; top: 13px; width: 6px; height: 6px; border-radius: 3px; }
.yes li:before { background: #1f9d67; } .no li:before { background: #e07a6c; }
.map { page-break-inside: avoid; }
.map img { display: block; max-width: 100%; max-height: 640px; width: auto; height: auto; margin: 0 auto; border: 1px solid #e6e1f3; }
.gk h3 { margin: 16px 0 6px; font-size: 11pt; color: #2F195F; page-break-after: avoid; }
.gk h4 { margin: 10px 0 4px; font-size: 8.5pt; letter-spacing: .8px; text-transform: uppercase; color: #8B6FE8; page-break-after: avoid; }
.gk p { font-size: 9.5pt; }
.gk ul { margin: 0 0 8px; padding: 0; list-style: none; }
.gk li { margin: 0 0 3px; padding-left: 16px; position: relative; font-size: 9.5pt; page-break-inside: avoid; }
.gk li:before { content: ""; position: absolute; left: 0; top: 12px; width: 7px; height: 7px; border: 1px solid #b9aef0; }
.contact { margin-top: 26px; padding: 18px 20px; background: #2F195F; color: #fff; page-break-inside: avoid; }
.contact .t { font-family: 'bricolage'; font-weight: bold; font-size: 14pt; margin: 0 0 4px; }
.contact p { color: #d9d0f5; font-size: 9.5pt; }
.contact table { width: 100%; border-collapse: collapse; margin-top: 6px; }
.contact td { padding: 3px 0; font-size: 9.5pt; color: #fff; vertical-align: top; }
.contact td.k { width: 130px; color: #d9d0f5; }
.contact a { color: #FF9E45; text-decoration: none; }
.note { margin: 10px 0 0; font-size: 8pt; color: #8a84a0; }
</style></head>
<body>
	<div class="band"><table><tr>
		<td class="brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></td>
		<td class="site"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?><br><?php esc_html_e( 'Trip notes', 'trekways' ); ?></td>
	</tr></table></div>
	<?php if ( $cover ) : ?><img class="cover" src="<?php echo esc_attr( $cover ); ?>" alt=""><?php endif; ?>

	<div class="wrap">
		<?php if ( $region ) : ?><p class="kicker"><?php echo esc_html( $region->name ); ?></p><?php else : ?><p class="kicker">&nbsp;</p><?php endif; ?>
		<h1><?php echo esc_html( $post->post_title ); ?></h1>
		<p class="sub">
			<?php
			$sub = array();
			if ( $days_n ) {
				/* translators: %d: days */
				$sub[] = sprintf( _n( '%d day', '%d days', $days_n, 'trekways' ), $days_n );
			}
			if ( $start ) {
				/* translators: 1: start, 2: end */
				$sub[] = preg_match( '#/| to |-#', $start ) ? $start : sprintf( __( '%1$s to %2$s', 'trekways' ), $start, $start );
			}
			if ( $m( '_trip_difficulty' ) ) {
				$sub[] = $m( '_trip_difficulty' );
			}
			echo esc_html( implode( '   |   ', $sub ) );
			?>
		</p>

		<?php if ( $facts ) : ?>
			<table class="facts">
				<?php
				$cells = array();
				foreach ( $facts as $k => $v ) {
					$cells[] = '<td><small>' . esc_html( $k ) . '</small><b>' . esc_html( $v ) . '</b></td>';
				}
				while ( count( $cells ) % 3 ) {
					$cells[] = '<td></td>';
				}
				foreach ( array_chunk( $cells, 3 ) as $row ) {
					echo '<tr>' . implode( '', $row ) . '</tr>'; // phpcs:ignore -- escaped above.
				}
				?>
			</table>
		<?php endif; ?>

		<?php if ( $hls ) : ?>
			<h3><?php esc_html_e( 'Highlights', 'trekways' ); ?></h3>
			<ul class="hl"><?php foreach ( $hls as $h ) : ?><li><?php echo esc_html( $h ); ?></li><?php endforeach; ?></ul>
		<?php endif; ?>

		<?php if ( trim( wp_strip_all_tags( $body ) ) ) : ?>
			<h2><i></i><?php esc_html_e( 'Overview', 'trekways' ); ?></h2>
			<?php echo $body; // phpcs:ignore -- kses above. ?>
		<?php endif; ?>

		<?php if ( $it ) : ?>
			<h2><i></i><?php esc_html_e( 'Itinerary', 'trekways' ); ?></h2>
			<?php if ( $alt_svg ) : ?>
				<div class="chart"><small><?php esc_html_e( 'Overnight altitude by day', 'trekways' ); ?></small>
					<img src="data:image/svg+xml;base64,<?php echo base64_encode( trekways_trip_pdf_svg( $alt_svg ) ); // phpcs:ignore ?>" alt="">
				</div>
			<?php endif; ?>
			<?php foreach ( array_values( $it ) as $i => $d ) : ?>
				<div class="day">
					<table class="dh"><tr>
						<td class="dn"><span><?php esc_html_e( 'Day', 'trekways' ); ?><b><?php echo (int) ( $i + 1 ); ?></b></span></td>
						<td><div class="dt"><?php echo esc_html( $d['title'] ); ?></div><?php if ( $d['sub'] ) : ?><div class="ds"><?php echo esc_html( $d['sub'] ); ?></div><?php endif; ?></td>
					</tr></table>
					<div class="db">
						<?php if ( trim( wp_strip_all_tags( $d['desc'] ) ) ) : ?><div class="dd"><?php echo wp_kses( wpautop( $d['desc'] ), array( 'p' => array(), 'br' => array(), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array() ) ); ?></div><?php endif; ?>
						<?php
						$meta = array();
						if ( $d['alt'] ) {
							$meta[] = number_format_i18n( (int) $d['alt'] ) . ' m';
						}
						if ( $d['walk'] ) {
							$meta[] = __( 'Walk', 'trekways' ) . ' ' . $d['walk'];
						}
						if ( $d['meals'] ) {
							$meta[] = __( 'Meals', 'trekways' ) . ' ' . $d['meals'];
						}
						if ( $d['stay'] ) {
							$meta[] = $d['stay'];
						}
						if ( $meta ) {
							echo '<div class="meta">';
							foreach ( $meta as $mt ) {
								echo '<span>' . esc_html( $mt ) . '</span>';
							}
							echo '</div>';
						}
						?>
					</div>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>

		<?php if ( $map ) : ?>
			<div class="map">
				<h2><i></i><?php esc_html_e( 'Route map', 'trekways' ); ?></h2>
				<img src="<?php echo esc_attr( $map ); ?>" alt="">
			</div>
		<?php endif; ?>

		<?php if ( $inc || $exc ) : ?>
			<h2><i></i><?php esc_html_e( "What's included", 'trekways' ); ?></h2>
			<?php if ( $inc ) : ?><div class="incs yes"><h3><?php esc_html_e( 'Included', 'trekways' ); ?></h3><ul><?php foreach ( $inc as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
			<?php if ( $exc ) : ?><div class="incs no"><h3><?php esc_html_e( 'Not included', 'trekways' ); ?></h3><ul><?php foreach ( $exc as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
		<?php endif; ?>

		<?php if ( $gtk ) : ?>
			<h2><i></i><?php esc_html_e( 'Good to know', 'trekways' ); ?></h2>
			<?php foreach ( $gtk as $g ) : ?>
				<div class="gk">
					<h3><?php echo esc_html( $g['t'] ); ?></h3>
					<?php echo wp_kses( wpautop( $g['h'] ), array( 'p' => array(), 'br' => array(), 'strong' => array(), 'em' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'h3' => array(), 'h4' => array() ) ); ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>

		<div class="contact">
			<div class="t"><?php esc_html_e( 'Questions, or ready to book?', 'trekways' ); ?></div>
			<p><?php esc_html_e( 'Current dates and prices are on the trip page. We reply within 24 hours.', 'trekways' ); ?></p>
			<table>
				<tr><td class="k"><?php esc_html_e( 'Trip page', 'trekways' ); ?></td><td><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( preg_replace( '#^https?://#', '', get_permalink( $post ) ) ); ?></a></td></tr>
				<?php
				$email_done = false;
				foreach ( $offices as $o ) :
					$ph = get_post_meta( $o->ID, '_office_phone', true );
					$em = get_post_meta( $o->ID, '_office_email', true );
					if ( $ph ) :
						?>
						<tr><td class="k"><?php echo esc_html( get_the_title( $o ) ); ?></td><td><?php echo esc_html( $ph ); ?></td></tr>
						<?php
					endif;
					if ( $em && ! $email_done ) :
						$email_done = true;
						?>
						<tr><td class="k"><?php esc_html_e( 'Email', 'trekways' ); ?></td><td><a href="<?php echo esc_url( 'mailto:' . $em ); ?>"><?php echo esc_html( $em ); ?></a></td></tr>
						<?php
					endif;
				endforeach;
				if ( $wa ) :
					?>
					<tr><td class="k">WhatsApp</td><td><a href="<?php echo esc_url( 'https://wa.me/' . $wa ); ?>">+<?php echo esc_html( $wa ); ?></a></td></tr>
				<?php endif; ?>
			</table>
		</div>
		<p class="note">
			<?php
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'Prepared %s. The itinerary can change with weather, flights and trail conditions; your guide decides on the day.', 'trekways' ), wp_date( 'j F Y' ) ) );
			?>
		</p>
	</div>
</body></html>
	<?php
	return ob_get_clean();
}

/**
 * Make the on-page altitude SVG standalone for dompdf: fixed colours instead of CSS classes.
 */
function trekways_trip_pdf_svg( $svg ) {
	$svg = str_replace( '<svg ', '<svg xmlns="http://www.w3.org/2000/svg" width="760" height="230" ', $svg );
	$map = array(
		'<g class="grid">'   => '<g stroke="#ece8f6" fill="#8a84a0" font-family="Helvetica" font-size="11">',
		'<g class="days">'   => '<g fill="#8a84a0" font-family="Helvetica" font-size="11">',
		'class="area"'       => 'fill="#e9e3fb"',
		'class="line"'       => 'fill="none" stroke="#8B6FE8" stroke-width="2.5"',
		'<g class="peak">'   => '<g fill="#F2762E" font-family="Helvetica" font-size="12" font-weight="bold">',
		'class="pt"'         => 'fill="#ffffff" stroke="#8B6FE8" stroke-width="2"',
	);
	$svg = str_replace( array_keys( $map ), array_values( $map ), $svg );
	$svg = str_replace( '<text ', '<text stroke="none" ', $svg );
	$svg = preg_replace( '#<title>.*?</title>#', '', $svg );
	$svg = preg_replace( '# (tabindex|role|aria-label|data-d)="[^"]*"#', '', $svg );
	return preg_replace( '#<defs>.*?</defs>#s', '', $svg );
}