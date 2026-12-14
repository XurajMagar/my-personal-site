<?php
/**
 * One-time importer: old Trek Ways site (Laravel, by Web House Nepal) -> this theme.
 *
 * Tools > Import old site.
 *   1. Import the old .sql into its own database next to WordPress (same MySQL user).
 *   2. Point "Images" at a copy of the old public_html/images folder, or leave the
 *      default URL to download straight from the old site.
 *   3. Click Start. Trips, then blog posts, are imported one per request with a live log.
 *
 * Safe to run again: trips and posts are matched by their old ID and updated, images
 * are matched by their old path and never downloaded twice.
 *
 * Remove this file (and its require line) once the migration is finished.
 *
 * @package TrekWays
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const TREKWAYS_IMPORT_OPT = 'trekways_import_settings';

/* ---------------------------------------------------------------
 * Settings + old database connection.
 * ------------------------------------------------------------- */

function trekways_import_settings() {
	return wp_parse_args( get_option( TREKWAYS_IMPORT_OPT, array() ), array(
		'db'      => 'trekways_old',
		'user'    => DB_USER,
		'pass'    => DB_PASSWORD,
		'host'    => DB_HOST,
		'images'  => 'https://trekwaysnepal.com/images/',
		'types'   => 'trip_type',
		'months'  => 12,
	) );
}

function trekways_import_db() {
	static $db = null;
	if ( null === $db ) {
		$s  = trekways_import_settings();
		$db = new wpdb( $s['user'], $s['pass'], $s['db'], $s['host'] );
		$db->suppress_errors( true );
		$db->show_errors( false );
		if ( ! $db->dbh || $db->error ) {
			return null;
		}
		$db->set_charset( $db->dbh, 'utf8mb4' );
	}
	return $db;
}

/* ---------------------------------------------------------------
 * Admin page.
 * ------------------------------------------------------------- */

function trekways_import_menu() {
	add_management_page( __( 'Import old site', 'trekways' ), __( 'Import old site', 'trekways' ), 'manage_options', 'trekways-import', 'trekways_import_page' );
}
add_action( 'admin_menu', 'trekways_import_menu' );

function trekways_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['tw_imp_save'] ) && check_admin_referer( 'trekways_import_save' ) ) {
		$in = wp_unslash( $_POST );
		update_option( TREKWAYS_IMPORT_OPT, array(
			'db'     => sanitize_text_field( $in['db'] ?? '' ),
			'user'   => sanitize_text_field( $in['user'] ?? '' ),
			'pass'   => (string) ( $in['pass'] ?? '' ),
			'host'   => sanitize_text_field( $in['host'] ?? 'localhost' ),
			'images' => trim( sanitize_text_field( $in['images'] ?? '' ) ),
			'types'  => 'destination' === ( $in['types'] ?? '' ) ? 'destination' : 'trip_type',
			'months' => max( 0, min( 36, absint( $in['months'] ?? 12 ) ) ),
		), false );
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'trekways' ) . '</p></div>';
	}
	$s     = trekways_import_settings();
	$db    = trekways_import_db();
	$count = $db ? array(
		'trips' => (int) $db->get_var( 'SELECT COUNT(*) FROM packages' ),
		'posts' => (int) $db->get_var( 'SELECT COUNT(*) FROM blogs' ),
	) : null;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Import old site', 'trekways' ); ?></h1>
		<p><?php esc_html_e( 'Copies trips and blog posts from the old Trek Ways database into this site. Running it again updates what it imported before; nothing is duplicated.', 'trekways' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'trekways_import_save' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="tw-db"><?php esc_html_e( 'Old database name', 'trekways' ); ?></label></th><td><input id="tw-db" name="db" value="<?php echo esc_attr( $s['db'] ); ?>" class="regular-text"><p class="description"><?php esc_html_e( 'Import the old .sql file into this database first (phpMyAdmin > New > Import).', 'trekways' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Database user / password / host', 'trekways' ); ?></th><td><input name="user" value="<?php echo esc_attr( $s['user'] ); ?>" placeholder="root"> <input type="password" name="pass" value="<?php echo esc_attr( $s['pass'] ); ?>" autocomplete="new-password"> <input name="host" value="<?php echo esc_attr( $s['host'] ); ?>" placeholder="localhost"><p class="description"><?php esc_html_e( 'Pre-filled with this site\'s own database login.', 'trekways' ); ?></p></td></tr>
				<tr><th><label for="tw-img"><?php esc_html_e( 'Old images', 'trekways' ); ?></label></th><td><input id="tw-img" name="images" value="<?php echo esc_attr( $s['images'] ); ?>" class="large-text"><p class="description"><?php esc_html_e( 'Either the old site URL ending in /images/ (downloads each photo), or a folder on this computer containing a copy of the old public_html/images folder, e.g. E:\Xamppp\htdocs\old-images', 'trekways' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Old trip types', 'trekways' ); ?></th><td>
					<label><input type="radio" name="types" value="trip_type" <?php checked( $s['types'], 'trip_type' ); ?>> <?php esc_html_e( 'Trip type category (Trekking in Nepal, Peak Climbing ...)', 'trekways' ); ?></label><br>
					<label><input type="radio" name="types" value="destination" <?php checked( $s['types'], 'destination' ); ?>> <?php esc_html_e( 'Under each country in Destinations (keeps old URLs like /nepal/trekking-in-nepal)', 'trekways' ); ?></label></td></tr>
				<tr><th><label for="tw-months"><?php esc_html_e( 'Departure dates', 'trekways' ); ?></label></th><td><input id="tw-months" type="number" min="0" max="36" name="months" value="<?php echo (int) $s['months']; ?>" style="width:80px"> <?php esc_html_e( 'months ahead (0 = none)', 'trekways' ); ?></td></tr>
			</table>
			<p><button class="button" name="tw_imp_save" value="1"><?php esc_html_e( 'Save settings', 'trekways' ); ?></button></p>
		</form>
		<hr>
		<?php if ( ! $db ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Cannot connect to the old database. Check the name and login, then save.', 'trekways' ); ?></p></div>
		<?php else : ?>
			<p>
				<?php
				/* translators: 1: trips, 2: posts */
				echo esc_html( sprintf( __( 'Found %1$d trips and %2$d blog posts.', 'trekways' ), $count['trips'], $count['posts'] ) );
				?>
			</p>
			<p>
				<label><input type="checkbox" id="tw-do-trips" checked> <?php esc_html_e( 'Trips', 'trekways' ); ?></label>
				<label style="margin-left:14px"><input type="checkbox" id="tw-do-posts" checked> <?php esc_html_e( 'Blog posts', 'trekways' ); ?></label>
				<label style="margin-left:14px"><input type="checkbox" id="tw-do-images" checked> <?php esc_html_e( 'Photos', 'trekways' ); ?></label>
			</p>
			<p><button type="button" class="button button-primary" id="tw-imp-go" data-nonce="<?php echo esc_attr( wp_create_nonce( 'trekways_import_run' ) ); ?>"><?php esc_html_e( 'Start import', 'trekways' ); ?></button> <span id="tw-imp-state"></span></p>
			<progress id="tw-imp-bar" value="0" max="100" style="width:100%;max-width:640px;display:none"></progress>
			<pre id="tw-imp-log" style="max-height:460px;overflow:auto;background:#fff;border:1px solid #dcdcde;padding:10px;white-space:pre-wrap;display:none"></pre>
			<script>
			(function () {
				var go = document.getElementById('tw-imp-go'), log = document.getElementById('tw-imp-log'), bar = document.getElementById('tw-imp-bar'), st = document.getElementById('tw-imp-state');
				function line(t) { log.textContent += t + '\n'; log.scrollTop = log.scrollHeight; }
				function post(data) {
					var f = new FormData(); Object.keys(data).forEach(function (k) { f.append(k, data[k]); });
					return fetch(ajaxurl, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
				}
				go.addEventListener('click', function () {
					var queue = [];
					if (document.getElementById('tw-do-trips').checked) { queue.push('terms', 'trip'); }
					if (document.getElementById('tw-do-posts').checked) { queue.push('post'); }
					if (!queue.length) { return; }
					var images = document.getElementById('tw-do-images').checked ? 1 : 0, nonce = go.dataset.nonce;
					go.disabled = true; log.style.display = bar.style.display = 'block'; log.textContent = '';
					var errors = 0;
					function step(kind, i) {
						post({ action: 'trekways_import_step', nonce: nonce, kind: kind, i: i, images: images }).then(function (r) {
							if (!r || !r.success) { errors++; line('ERROR ' + kind + ' #' + i + ': ' + (r && r.data ? r.data : 'no response')); }
							else { (r.data.log || []).forEach(line); }
							var total = r && r.data && r.data.total ? r.data.total : 1, next = r && r.data && typeof r.data.next !== 'undefined' ? r.data.next : null;
							bar.value = Math.round(((i + 1) / total) * 100); st.textContent = kind + ' ' + Math.min(i + 1, total) + ' / ' + total;
							if (next !== null) { step(kind, next); } else { queue.shift(); if (queue.length) { step(queue[0], 0); } else { st.textContent = 'Done' + (errors ? ', ' + errors + ' errors' : ''); go.disabled = false; } }
						}).catch(function (e) { errors++; line('ERROR ' + kind + ' #' + i + ': ' + e); queue.shift(); if (queue.length) { step(queue[0], 0); } else { go.disabled = false; } });
					}
					step(queue[0], 0);
				});
			}());
			</script>
		<?php endif; ?>
	</div>
	<?php
}

/* ---------------------------------------------------------------
 * AJAX runner: one trip / post per request.
 * ------------------------------------------------------------- */

function trekways_import_step() {
	check_ajax_referer( 'trekways_import_run', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Not allowed' );
	}
	@set_time_limit( 300 ); // phpcs:ignore
	$db = trekways_import_db();
	if ( ! $db ) {
		wp_send_json_error( 'No connection to the old database' );
	}
	$kind = sanitize_key( $_POST['kind'] ?? '' );
	$i    = absint( $_POST['i'] ?? 0 );
	$GLOBALS['trekways_import_images'] = ! empty( $_POST['images'] );
	$log  = array();

	if ( 'terms' === $kind ) {
		$log = trekways_import_terms();
		wp_send_json_success( array( 'log' => $log, 'total' => 1, 'next' => null ) );
	}
	$table = 'trip' === $kind ? 'packages' : 'blogs';
	$ids   = array_map( 'intval', (array) $db->get_col( "SELECT id FROM {$table} ORDER BY id" ) ); // phpcs:ignore -- fixed table names.
	if ( ! isset( $ids[ $i ] ) ) {
		wp_send_json_success( array( 'log' => array(), 'total' => count( $ids ), 'next' => null ) );
	}
	try {
		$log = 'trip' === $kind ? trekways_import_trip( $ids[ $i ] ) : trekways_import_post( $ids[ $i ] );
	} catch ( \Throwable $e ) {
		$log = array( 'ERROR ' . $kind . ' ' . $ids[ $i ] . ': ' . $e->getMessage() );
	}
	wp_send_json_success( array( 'log' => $log, 'total' => count( $ids ), 'next' => isset( $ids[ $i + 1 ] ) ? $i + 1 : null ) );
}
add_action( 'wp_ajax_trekways_import_step', 'trekways_import_step' );

/* ---------------------------------------------------------------
 * Text helpers.
 * ------------------------------------------------------------- */

/** Fix stray Latin-1 bytes and stored "\n" sequences. */
function trekways_imp_utf8( $s ) {
	$s = str_replace( array( '\\r\\n', '\\n', '\\t' ), array( "\n", "\n", ' ' ), (string) $s );
	if ( ! mb_check_encoding( $s, 'UTF-8' ) ) {
		// Keep valid UTF-8 runs, turn stray Latin-1 bytes (old non-breaking spaces) into spaces.
		$s = preg_replace_callback(
			'/((?:[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2})+)|./s',
			function ( $m ) {
				return ( isset( $m[1] ) && '' !== $m[1] ) ? $m[1] : ' ';
			},
			$s
		);
	}
	return str_replace( array( "\xEF\xBF\xBD", "\xC2\xA0" ), ' ', $s );
}

/** Plain text, one line. */
function trekways_imp_text( $html ) {
	$t = html_entity_decode( wp_strip_all_tags( trekways_imp_utf8( $html ) ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s+/u', ' ', trekways_strip_emoji( $t ) ) );
}

/** Rich content for the main editor and blog posts: keeps headings, images, tables. */
function trekways_imp_rich( $html ) {
	$h = trekways_imp_utf8( $html );
	$h = preg_replace( '#</?(span|font|o:p|div|section|article)[^>]*>#i', '', $h );
	$h = preg_replace( '#\s(style|class|dir|align|lang|id|data-[\w-]+|width|height)="[^"]*"#i', '', $h );
	$h = str_replace( '&nbsp;', ' ', $h );
	$h = wp_kses_post( $h );
	$h = preg_replace( '#<p>(\s|<br\s*/?>)*</p>#i', '', $h );
	$h = preg_replace( '#<h1>(.*?)</h1>#is', '<h2>$1</h2>', $h );
	return trim( trekways_strip_emoji( $h ) );
}

/** <li> items, else lines. */
function trekways_imp_lines( $html ) {
	$h = trekways_imp_utf8( $html );
	if ( preg_match_all( '#<li[^>]*>(.*?)</li>#is', $h, $m ) ) {
		$items = $m[1];
	} else {
		$items = preg_split( '#<br\s*/?>|</p>|\n#i', $h );
	}
	$out = array();
	foreach ( $items as $it ) {
		$t = trekways_imp_text( $it );
		if ( '' !== $t ) {
			$out[] = $t;
		}
	}
	return implode( "\n", $out );
}

function trekways_imp_num( $v ) {
	return (int) preg_replace( '/[^\d]/', '', (string) $v );
}

/* ---------------------------------------------------------------
 * Images: find in the old folders, sideload once, reuse after.
 * ------------------------------------------------------------- */

function trekways_imp_image( $file, $dirs, $post_id = 0, $alt = '' ) {
	$file = trim( (string) $file );
	if ( '' === $file || empty( $GLOBALS['trekways_import_images'] ) ) {
		return 0;
	}
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tw_old_file', 'meta_value' => $file ) ); // phpcs:ignore -- one-time tool.
	if ( $found ) {
		return (int) $found[0];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$s   = trekways_import_settings();
	$src = $s['images'];
	$tmp = '';
	foreach ( $dirs as $d ) {
		$rel = trim( $d, '/' ) . '/' . $file;
		if ( preg_match( '#^https?://#i', $src ) ) {
			$url = trailingslashit( $src ) . str_replace( '%2F', '/', rawurlencode( $rel ) );
			$t   = download_url( $url, 60 );
			if ( ! is_wp_error( $t ) && filesize( $t ) > 200 ) {
				$tmp = $t;
				break;
			}
			if ( ! is_wp_error( $t ) ) {
				wp_delete_file( $t );
			}
		} else {
			$path = trailingslashit( str_replace( '\\', '/', $src ) ) . $rel;
			if ( file_exists( $path ) ) {
				$tmp = wp_tempnam( $file );
				copy( $path, $tmp );
				break;
			}
		}
	}
	if ( ! $tmp ) {
		return 0;
	}
	// Tidy file name: "Fri-05-34-46-247671882-ebc trek.webp" -> "ebc-trek.webp".
	$name = preg_replace( '/^([A-Z][a-z]{2}-\d\d-\d\d-\d\d-\d+-)+/', '', $file );
	$name = sanitize_file_name( $name ? $name : $file );
	$id   = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $post_id, $alt ? $alt : null );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_tw_old_file', $file );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return (int) $id;
}

/** Re-host <img> tags inside imported content. */
function trekways_imp_content_images( $html, $post_id ) {
	return preg_replace_callback( '#<img[^>]+src="([^"]+)"[^>]*>#i', function ( $m ) use ( $post_id ) {
		$src  = html_entity_decode( $m[1] );
		$path = wp_parse_url( $src, PHP_URL_PATH );
		if ( ! $path || false === strpos( $path, '/images/' ) ) {
			return $m[0];
		}
		$rel  = rawurldecode( substr( $path, strpos( $path, '/images/' ) + 8 ) );
		$id   = trekways_imp_image( basename( $rel ), array( dirname( $rel ) ), $post_id );
		if ( ! $id ) {
			return $m[0];
		}
		$alt = preg_match( '#alt="([^"]*)"#i', $m[0], $a ) ? $a[1] : '';
		return wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt ) );
	}, $html );
}

/* ---------------------------------------------------------------
 * Terms.
 * ------------------------------------------------------------- */

function trekways_imp_term( $name, $tax, $slug = '', $parent = 0, $desc = '' ) {
	$name = trekways_imp_text( $name );
	if ( '' === $name ) {
		return 0;
	}
	$slug = $slug ? sanitize_title( $slug ) : sanitize_title( $name );
	$t    = get_term_by( 'slug', $slug, $tax );
	if ( ! $t ) {
		$r = wp_insert_term( $name, $tax, array( 'slug' => $slug, 'parent' => $parent, 'description' => $desc ) );
		return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
	}
	if ( $desc && ! $t->description ) {
		wp_update_term( $t->term_id, $tax, array( 'description' => $desc ) );
	}
	return (int) $t->term_id;
}

function trekways_import_terms() {
	$db  = trekways_import_db();
	$s   = trekways_import_settings();
	$log = array();
	$map = array( 'destination' => array(), 'type' => array(), 'region' => array(), 'style' => array() );
	foreach ( $db->get_results( 'SELECT * FROM destinations' ) as $d ) {
		$map['destination'][ $d->id ] = trekways_imp_term( $d->country_name, 'destination', $d->slug, 0, trekways_imp_rich( $d->intro ? $d->intro : $d->description ) );
	}
	foreach ( $db->get_results( 'SELECT * FROM destinationtypes' ) as $d ) {
		if ( 'destination' === $s['types'] ) {
			$map['type'][ $d->id ] = array( 'destination', trekways_imp_term( $d->title, 'destination', $d->slug, (int) ( $map['destination'][ $d->destination_id ] ?? 0 ), trekways_imp_rich( $d->short_description ) ) );
		} else {
			$map['type'][ $d->id ] = array( 'trip_type', trekways_imp_term( $d->title, 'trip_type', $d->slug, 0, trekways_imp_rich( $d->short_description ) ) );
		}
		if ( $d->meta_title || $d->meta_description ) {
			$tid = $map['type'][ $d->id ][1];
			update_term_meta( $tid, 'rank_math_title', trekways_imp_text( $d->meta_title ) );
			update_term_meta( $tid, 'rank_math_description', trekways_imp_text( $d->meta_description ) );
		}
	}
	foreach ( $db->get_results( 'SELECT * FROM regions' ) as $d ) {
		$map['region'][ $d->id ] = trekways_imp_term( $d->name, 'region', $d->slug, 0, trekways_imp_rich( $d->description ) );
	}
	foreach ( $db->get_results( 'SELECT * FROM travelstyles' ) as $d ) {
		$name                    = 'Relegious Tours' === $d->title ? 'Religious Tours' : $d->title;
		$map['style'][ $d->id ]  = trekways_imp_term( $name, 'travel_style', 'relegious-tours' === $d->slug ? 'religious-tours' : $d->slug, 0, trekways_imp_rich( $d->description ) );
	}
	update_option( 'trekways_import_termmap', $map, false );
	$log[] = sprintf( 'Terms: %d destinations, %d trip types, %d regions, %d travel styles', count( $map['destination'] ), count( $map['type'] ), count( $map['region'] ), count( $map['style'] ) );
	return $log;
}

/* ---------------------------------------------------------------
 * Good to know: split the old "note" field into topics.
 * ------------------------------------------------------------- */

function trekways_imp_gtk( $note ) {
	$h = trekways_clean_html( trekways_imp_utf8( $note ) );
	if ( '' === trim( wp_strip_all_tags( $h ) ) ) {
		return array();
	}
	// A heading is a paragraph that starts with a bold run: <p><strong>Title</strong><br> ...
	$parts = preg_split( '#<p>\s*<strong>([^<]{2,90})</strong>\s*(?:<br\s*/?>|</p>)#i', $h, -1, PREG_SPLIT_DELIM_CAPTURE );
	$intro = trim( $parts[0] );
	$secs  = array();
	for ( $i = 1; $i < count( $parts ); $i += 2 ) {
		$t    = trim( trekways_imp_text( $parts[ $i ] ), " :\t" );
		$body = trim( $parts[ $i + 1 ] ?? '' );
		$body = preg_replace( '#^(?!<p>|<ul>|<ol>|<h)#', '<p>', $body );
		$secs[] = array( $t, $body );
	}
	$total = mb_strlen( wp_strip_all_tags( $h ) );
	// Too many tiny chunks (gear lists with bold item names): keep as one topic.
	if ( count( $secs ) < 2 || count( $secs ) > 16 || $total / max( 1, count( $secs ) ) < 90 ) {
		$t = preg_match( '/packing|gear|equipment|what to bring/i', wp_strip_all_tags( $h ) ) && mb_strlen( wp_strip_all_tags( $h ) ) < 4000 ? 'Packing list' : 'Useful information';
		return array( array( 't' => $t, 'h' => $h ) );
	}
	$out  = array();
	$pack = null;
	if ( '' !== trim( wp_strip_all_tags( $intro ) ) ) {
		$out[] = array( 't' => 'Useful information', 'h' => $intro );
	}
	foreach ( $secs as $s ) {
		if ( preg_match( '/packing|gear list|equipment|what to bring/i', $s[0] ) ) {
			$pack = count( $out );
			$out[] = array( 't' => 'Packing list', 'h' => trekways_imp_listify( $s[1] ) );
			continue;
		}
		$is_group = preg_match( '/^(clothes|clothing|extra clothes|tech|electronics|toiletries|personal medication|first aid|medicines?|footwear|other items|accessories|sleeping)/i', $s[0] );
		if ( null === $pack && $is_group ) {
			$pack  = count( $out );
			$out[] = array( 't' => 'Packing list', 'h' => '' );
		}
		if ( null !== $pack && ( $is_group || $pack === count( $out ) - 1 ) ) {
			$out[ $pack ]['h'] .= '<h4>' . esc_html( $s[0] ) . '</h4>' . trekways_imp_listify( $s[1] );
			continue;
		}
		$out[] = array( 't' => $s[0], 'h' => trekways_clean_html( $s[1] ) );
	}
	foreach ( $out as &$o ) {
		$o['h'] = trekways_clean_html( $o['h'] );
	}
	return array_values( array_filter( $out, function ( $o ) {
		return '' !== trim( wp_strip_all_tags( $o['h'] ) );
	} ) );
}

/** Lines separated by <br> inside paragraphs become a bulleted list (packing items). */
function trekways_imp_listify( $html ) {
	if ( false !== stripos( $html, '<li' ) ) {
		return $html;
	}
	$items = array();
	foreach ( preg_split( '#<br\s*/?>|</p>|<p>#i', $html ) as $l ) {
		$t = trekways_imp_text( $l );
		if ( '' !== $t ) {
			$items[] = '<li>' . esc_html( $t ) . '</li>';
		}
	}
	return $items ? '<ul>' . implode( '', $items ) . '</ul>' : '';
}

/* ---------------------------------------------------------------
 * Itinerary title: split "Trek X to Y ( 6 hours walk) 7.4km / 4.6miles".
 * ------------------------------------------------------------- */

function trekways_imp_day_title( $raw ) {
	$t    = trekways_imp_text( $raw );
	$walk = '';
	$dist = '';
	// Altitude in brackets is already stored per day: "(1,300m/4,264ft)".
	$t = preg_replace( '/\(\s*\d[\d,.]*\s*m[a-z]*\s*(?:\/\s*\d[\d,.]*\s*ft)?\s*\)/i', ' ', $t );
	// Duration in brackets: "( 6 hours walk)".
	if ( preg_match( '/\(\s*([^()]*?\b(?:hours?|hrs?|hour\'s|minutes?|mins?)\b[^()]*)\)/i', $t, $m ) ) {
		$walk = trim( $m[1] );
		$t    = str_replace( $m[0], ' ', $t );
	}
	// Distance: "7.4km / 4.6miles".
	if ( preg_match( '#\b(\d[\d.,]*\s*km\s*(?:/\s*\d[\d.,]*\s*miles?)?)#i', $t, $m ) ) {
		$dist = preg_replace( '/\s+/', ' ', trim( $m[1] ) );
		$t    = str_replace( $m[0], ' ', $t );
	}
	// Duration without brackets at the end: ", 8-hour drive" / "30-minute flight and 3 hour's walk".
	if ( ! $walk && preg_match( '/[,.\s]+(\d[\d.:]*(?:\s*-\s*\d[\d.:]*)?[\s-]*(?:hours?|hrs?|hour\'s|minutes?|mins?)\b.*)$/i', $t, $m ) ) {
		$walk = trim( $m[1] );
		$t    = substr( $t, 0, -strlen( $m[0] ) );
	}
	$t = trim( preg_replace( '/\s+/', ' ', $t ), " -:,.|/" );
	return array( $t, trim( $walk, " .,;" ), $dist );
}

/** First metre figure in "(3,440m/11,283ft)". */
function trekways_imp_alt( $v ) {
	$v = trekways_imp_text( $v );
	if ( preg_match( '/(\d[\d,]{2,5})\s*(?:m|mt|mtr|meters?|metres?)\b/i', $v, $m ) || preg_match( '/(\d[\d,]{2,5})/', $v, $m ) ) {
		$n = (int) str_replace( ',', '', $m[1] );
		return ( $n > 50 && $n < 9000 ) ? $n : '';
	}
	return '';
}

/* ---------------------------------------------------------------
 * One trip.
 * ------------------------------------------------------------- */

function trekways_import_trip( $old_id ) {
	$db  = trekways_import_db();
	$s   = trekways_import_settings();
	$p   = $db->get_row( $db->prepare( 'SELECT * FROM packages WHERE id = %d', $old_id ) );
	$log = array();
	if ( ! $p ) {
		return array( "Trip {$old_id}: not found" );
	}
	$existing = get_posts( array( 'post_type' => 'trip', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tw_old_id', 'meta_value' => $old_id ) ); // phpcs:ignore
	$adopted  = false;
	if ( ! $existing ) {
		// A trip made by hand with the same URL is taken over, so the old URL keeps working.
		$same = get_page_by_path( sanitize_title( $p->slug ), OBJECT, 'trip' );
		if ( $same ) {
			$existing = array( $same->ID );
			$adopted  = true;
		}
	}
	$content  = trekways_imp_rich( trim( $p->overview_description . "\n" . $p->overview_description_second ) );
	$data     = array(
		'post_type'    => 'trip',
		'post_title'   => trekways_imp_text( $p->package_name ),
		'post_name'    => sanitize_title( $p->slug ),
		'post_status'  => (int) $p->published ? 'publish' : 'draft',
		'post_content' => $content,
		'post_excerpt' => trekways_imp_text( $p->meta_description ),
	);
	if ( $p->created_at ) {
		$data['post_date'] = $p->created_at;
	}
	if ( $existing ) {
		$data['ID'] = (int) $existing[0];
		$tid        = wp_update_post( wp_slash( $data ), true );
	} else {
		$tid = wp_insert_post( wp_slash( $data ), true );
	}
	if ( is_wp_error( $tid ) ) {
		return array( 'ERROR ' . $p->package_name . ': ' . $tid->get_error_message() );
	}
	update_post_meta( $tid, '_tw_old_id', $old_id );
	$m = function ( $k, $v ) use ( $tid ) {
		trekways_trip_put( $tid, $k, $v );
	};

	// Images in content.
	if ( ! empty( $GLOBALS['trekways_import_images'] ) && false !== stripos( $content, '<img' ) ) {
		wp_update_post( array( 'ID' => $tid, 'post_content' => wp_slash( trekways_imp_content_images( $content, $tid ) ) ) );
	}

	// Facts.
	$price = trekways_imp_num( $p->price );
	$disc  = trekways_imp_num( $p->discount_price );
	if ( $disc && $price && $disc < $price ) {
		$m( '_trip_price', 'USD ' . number_format( $disc ) );
		$m( '_trip_price_was', 'USD ' . number_format( $price ) );
	} else {
		$m( '_trip_price', $price ? 'USD ' . number_format( $price ) : '' );
		$m( '_trip_price_was', '' );
	}
	$days = trekways_imp_num( $p->days_and_nights );
	$m( '_trip_duration', $days ? $days . ( 1 === $days ? ' Day' : ' Days' ) : '' );
	$g = strtolower( (string) $p->grade );
	$m( '_trip_difficulty', false !== strpos( $g, 'chal' ) || false !== strpos( $g, 'chn' ) ? 'Challenging' : ( false !== strpos( $g, 'mod' ) ? 'Moderate' : ( false !== strpos( $g, 'easy' ) ? 'Easy' : ( preg_match( '/stren|hard|diff/', $g ) ? 'Strenuous' : '' ) ) ) );
	$alt = trekways_imp_alt( $p->max_altitude );
	$m( '_trip_altitude', $alt ? number_format( $alt ) . ' m' : '' );
	$grp = trekways_imp_text( $p->group_size );
	$m( '_trip_group_size', $grp && ! preg_match( '/[a-z]/i', $grp ) ? $grp . ' people' : $grp );
	$m( '_trip_season', trekways_imp_text( $p->best_season ) );
	$m( '_trip_accommodation', trekways_imp_text( $p->accommodation ) );
	$m( '_trip_meals', trekways_imp_text( $p->meals_include ) );
	$m( '_trip_transport', trekways_imp_text( $p->transportation ) );
	$ends = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '#\s*/\s*|\s+to\s+#i', trekways_imp_text( $p->start_point ) . '/' . trekways_imp_text( $p->end_point ) ) ) ) ) );
	$m( '_trip_start_end', implode( ' / ', $ends ) );
	$apd = trekways_imp_text( $p->activity_per_day );
	if ( preg_match( '/\d.*(hour|hrs)/i', $apd ) ) {
		$m( '_trip_walking', trim( preg_replace( '/\s*walking$/i', '', $apd ) ) );
		$m( '_trip_activity', trekways_imp_text( $p->nature_of_trek ) );
	} else {
		$m( '_trip_walking', '' );
		$m( '_trip_activity', $apd ? $apd : trekways_imp_text( $p->nature_of_trek ) );
	}
	$dist = trekways_imp_text( $p->distance );
	$m( '_trip_distance', $dist ? preg_replace( '/(\d)\s*km/i', '$1 km', $dist ) : '' );
	$hl = trekways_imp_lines( $p->trip_highlights_description ? $p->trip_highlights_description : $p->overview_highlights );
	$m( '_trip_highlights', $hl );
	$m( '_trip_includes', trekways_imp_lines( $p->includes_description ) );
	$m( '_trip_excludes', trekways_imp_lines( $p->excludes_description ) );
	$m( '_trip_peak_day', '' );
	$m( '_trip_peak_name', '' );

	// Terms.
	$tm = get_option( 'trekways_import_termmap', array() );
	if ( $p->region_id && ! empty( $tm['region'][ $p->region_id ] ) ) {
		wp_set_object_terms( $tid, array( (int) $tm['region'][ $p->region_id ] ), 'region' );
	}
	$dest = array();
	if ( $p->destination_id && ! empty( $tm['destination'][ $p->destination_id ] ) ) {
		$dest[] = (int) $tm['destination'][ $p->destination_id ];
	}
	if ( $p->destinationtype_id && ! empty( $tm['type'][ $p->destinationtype_id ] ) ) {
		list( $ttax, $tterm ) = $tm['type'][ $p->destinationtype_id ];
		$dtype = $db->get_var( $db->prepare( 'SELECT destination_id FROM destinationtypes WHERE id = %d', $p->destinationtype_id ) );
		if ( $dtype && ! empty( $tm['destination'][ $dtype ] ) ) {
			$dest[] = (int) $tm['destination'][ $dtype ];
		}
		if ( 'destination' === $ttax ) {
			$dest[] = (int) $tterm;
		} else {
			wp_set_object_terms( $tid, array( (int) $tterm ), 'trip_type' );
		}
	}
	if ( $dest ) {
		wp_set_object_terms( $tid, array_values( array_unique( $dest ) ), 'destination' );
	}
	$styles = array();
	foreach ( $db->get_col( $db->prepare( 'SELECT travelstyle_id FROM travel_packages WHERE package_id = %d', $old_id ) ) as $sid ) {
		if ( ! empty( $tm['style'][ $sid ] ) ) {
			$styles[] = (int) $tm['style'][ $sid ];
		}
	}
	if ( $styles ) {
		wp_set_object_terms( $tid, array_values( array_unique( $styles ) ), 'travel_style' );
	}

	// Photos.
	$imgs = 0;
	$feat = trekways_imp_image( $p->image, array( 'listing', 'package', 'thumbnail', 'main' ), $tid, $data['post_title'] );
	if ( $feat ) {
		set_post_thumbnail( $tid, $feat );
		$imgs++;
	}
	$gal    = array();
	$banner = trekways_imp_image( $p->banner_image, array( 'main', 'listing', 'package', 'thumbnail' ), $tid, $data['post_title'] );
	if ( $banner ) {
		$gal[] = $banner;
	}
	foreach ( $db->get_results( $db->prepare( 'SELECT sliderimages, alt FROM package_sliders WHERE package_id = %d ORDER BY id', $old_id ) ) as $sl ) {
		$gid = trekways_imp_image( $sl->sliderimages, array( 'package/multiple', 'multiple', 'package' ), $tid, trekways_imp_text( $sl->alt ) );
		if ( $gid && ! in_array( $gid, $gal, true ) ) {
			$gal[] = $gid;
		}
	}
	if ( $gal ) {
		$m( '_trip_gallery', $gal );
		$imgs += count( $gal );
	}
	$map = trekways_imp_image( $p->route_map ? $p->route_map : $p->map_image, array( 'thumbnail', 'main', 'listing', 'package' ), $tid, $data['post_title'] . ' route map' );
	if ( $map ) {
		$m( '_trip_route_map', $map );
		$imgs++;
	}

	// Itinerary.
	$rows = $db->get_results( $db->prepare( 'SELECT * FROM package_itineraries WHERE package_id = %d', $old_id ) );
	usort( $rows, function ( $x, $y ) {
		$a = (int) preg_replace( '/[^\d]/', '', (string) $x->day_num );
		$b = (int) preg_replace( '/[^\d]/', '', (string) $y->day_num );
		return ( $a - $b ) ? $a - $b : ( (int) $x->order_row - (int) $y->order_row ? (int) $x->order_row - (int) $y->order_row : (int) $x->id - (int) $y->id );
	} );
	$days_out = array();
	foreach ( $rows as $r ) {
		list( $title, $walk, $distance ) = trekways_imp_day_title( $r->title );
		$desc  = trekways_clean_html( trekways_imp_utf8( trim( wp_strip_all_tags( (string) $r->description ) ) ? $r->description : $r->short_description ) );
		$pics  = array();
		$files = array_filter( array_merge( array( $r->image ), (array) $db->get_col( $db->prepare( 'SELECT image FROM itinerary_galleries WHERE itinerary_id = %d ORDER BY id', $r->id ) ) ) );
		foreach ( $files as $f ) {
			$pid = trekways_imp_image( $f, array( 'tour', 'package/multiple', 'multiple', 'main', 'thumbnail', 'listing' ), $tid, $title );
			if ( $pid && count( $pics ) < 3 ) {
				$pics[] = array( 'id' => $pid, 'cap' => '' );
			}
		}
		$walk_f = trekways_imp_text( $r->trek_duration );
		$days_out[] = array(
			'title' => $title ? $title : trekways_imp_text( $r->title ),
			'sub'   => trekways_imp_text( $distance ? $distance : ( $r->trek_distance ? $r->trek_distance : $r->flight_hours ) ),
			'desc'  => $desc,
			'alt'   => trekways_imp_alt( $r->altitude ? $r->altitude : $r->highest_altitude ),
			'walk'  => $walk_f ? $walk_f : $walk,
			'meals' => trekways_imp_text( $r->fooding ),
			'stay'  => trekways_imp_text( $r->lodging ),
			'pics'  => $pics,
		);
	}
	$m( '_trip_itinerary', $days_out );

	// FAQ.
	$faq = array();
	foreach ( $db->get_results( $db->prepare( 'SELECT questions, answers FROM package_faqs WHERE package_id = %d AND published = 1 ORDER BY id', $old_id ) ) as $f ) {
		$q = trekways_imp_text( $f->questions );
		$a = trekways_clean_html( trekways_imp_utf8( $f->answers ) );
		if ( $q && trim( wp_strip_all_tags( $a ) ) ) {
			$faq[] = array( 'q' => $q, 'a' => $a );
		}
	}
	$m( '_trip_faq', $faq );

	// Group prices: "1", "2-6", "7-10" ... a single number runs up to the next row.
	$raw = array();
	foreach ( $db->get_results( $db->prepare( 'SELECT no_of_person, price FROM package_discounts WHERE package_id = %d AND published = 1', $old_id ) ) as $d ) {
		$pr = trekways_imp_num( $d->price );
		if ( ! $pr || ! preg_match( '/(\d+)(?:\s*-\s*(\d+))?/', (string) $d->no_of_person, $mm ) ) {
			continue;
		}
		$raw[] = array( (int) $mm[1], isset( $mm[2] ) ? (int) $mm[2] : 0, $pr );
	}
	usort( $raw, function ( $x, $y ) {
		return $x[0] - $y[0];
	} );
	$gmax  = preg_match( '/(\d+)\D*$/', $grp, $gm ) ? (int) $gm[1] : 20;
	$tiers = array();
	foreach ( $raw as $k => $t ) {
		$to = $t[1] ? $t[1] : ( isset( $raw[ $k + 1 ] ) ? $raw[ $k + 1 ][0] - 1 : max( $t[0], $gmax ) );
		$tiers[] = array( 'from' => $t[0], 'to' => max( $t[0], $to ), 'price' => $t[2] );
	}
	$m( '_trip_tiers', $tiers );

	// Fixed departures for the next N months.
	$deps = array();
	if ( (int) $s['months'] > 0 ) {
		$from = current_time( 'Y-m-d' );
		$to   = gmdate( 'Y-m-d', strtotime( $from . ' +' . (int) $s['months'] . ' months' ) );
		$seen = array();
		foreach ( $db->get_results( $db->prepare( 'SELECT start_date, status, price FROM costand_dates WHERE package_id = %d AND published = 1 AND start_date >= %s AND start_date <= %s ORDER BY start_date', $old_id, $from, $to ) ) as $c ) {
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $c->start_date ) || isset( $seen[ $c->start_date ] ) ) {
				continue;
			}
			$seen[ $c->start_date ] = true;
			$sure                   = (bool) preg_match( '/confirm|limited|guarant/i', (string) $c->status );
			$dp                     = trekways_imp_num( $c->price );
			$deps[]                 = array(
				'date'   => $c->start_date,
				'price'  => ( $dp && $dp !== ( $disc && $disc < $price ? $disc : $price ) ) ? $dp : 0,
				'was'    => 0,
				'seats'  => 0,
				'booked' => $sure ? 2 : 0,
				'min'    => 2,
			);
		}
	}
	$m( '_trip_departures', $deps );

	// Good to know.
	$gtk = trekways_imp_gtk( $p->note );
	$has = function ( $re ) use ( $gtk ) {
		foreach ( $gtk as $g ) {
			if ( preg_match( $re, $g['t'] ) ) {
				return true;
			}
		}
		return false;
	};
	if ( trim( wp_strip_all_tags( (string) $p->meal_description ) ) && ! $has( '/meal|food/i' ) ) {
		$gtk[] = array( 't' => 'Meals', 'h' => trekways_clean_html( trekways_imp_utf8( $p->meal_description ) ) );
	}
	if ( trim( wp_strip_all_tags( (string) $p->accomdation_description ) ) && ! $has( '/accommodation|lodg|hotel/i' ) ) {
		$gtk[] = array( 't' => 'Accommodation', 'h' => trekways_clean_html( trekways_imp_utf8( $p->accomdation_description ) ) );
	}
	if ( trim( wp_strip_all_tags( (string) $p->trip_info_description ) ) ) {
		$gtk[] = array( 't' => trekways_imp_text( $p->trip_info_title ) ? trekways_imp_text( $p->trip_info_title ) : 'Trip information', 'h' => trekways_clean_html( trekways_imp_utf8( $p->trip_info_description ) ) );
	}
	if ( trim( wp_strip_all_tags( (string) $p->dateprice_desc ) ) ) {
		$gtk[] = array( 't' => 'Dates and flights', 'h' => trekways_clean_html( trekways_imp_utf8( $p->dateprice_desc ) ) );
	}
	$m( '_trip_gtk', $gtk );

	// Reviews (no emails or phone numbers are read).
	$rv   = array();
	$seen = array();
	$sql  = "SELECT name, country, title, words AS text, image, created_at, NULL AS rating FROM travelersreviews WHERE package_id = %d AND published = 1
		UNION ALL SELECT name, country, title, description AS text, image, created_at, overall_review AS rating FROM package_reviews WHERE package_id = %d AND published = 1";
	foreach ( $db->get_results( $db->prepare( $sql, $old_id, $old_id ) ) as $r ) { // phpcs:ignore -- prepared.
		$text = trekways_imp_text( $r->text );
		$name = trekways_imp_text( $r->name );
		$k    = strtolower( $name . '|' . mb_substr( $text, 0, 40 ) );
		if ( ! $name || ! $text || isset( $seen[ $k ] ) || false !== stripos( $text, 'lorem ipsum' ) ) {
			continue;
		}
		$seen[ $k ] = true;
		$title      = trekways_imp_text( $r->title );
		$rv[]       = array(
			'name'    => $name,
			'country' => trekways_imp_text( $r->country ),
			'month'   => $r->created_at ? substr( $r->created_at, 0, 7 ) : '',
			'photo'   => trekways_imp_image( $r->image, array( 'main', 'listing', 'thumbnail' ), $tid, $name ),
			'title'   => mb_strlen( $title ) > 4 && 0 !== stripos( $text, $title ) ? $title : '',
			'text'    => $text,
			'rating'  => ( (int) $r->rating >= 1 && (int) $r->rating <= 5 ) ? (int) $r->rating : 0,
		);
	}
	$m( '_trip_reviews', $rv );

	// Rank Math.
	$mt = trekways_imp_text( $p->meta_title ? $p->meta_title : $p->page_title );
	$md = trekways_imp_text( $p->meta_description );
	$kw = trim( explode( ',', trekways_imp_text( $p->keyword ) )[0] );
	update_post_meta( $tid, 'rank_math_title', $mt );
	update_post_meta( $tid, 'rank_math_description', $md );
	if ( $kw ) {
		update_post_meta( $tid, 'rank_math_focus_keyword', strtolower( $kw ) );
	}

	$log[] = sprintf(
		'%s %s: %d days, %d FAQ, %d topics, %d reviews, %d price rows, %d dates, %d photos',
		$adopted ? 'Replaced hand-made' : ( $existing ? 'Updated' : 'Created' ),
		$data['post_title'],
		count( $days_out ),
		count( $faq ),
		count( $gtk ),
		count( $rv ),
		count( $tiers ),
		count( $deps ),
		$imgs
	);
	return $log;
}

/* ---------------------------------------------------------------
 * One blog post.
 * ------------------------------------------------------------- */

function trekways_import_post( $old_id ) {
	$db = trekways_import_db();
	$b  = $db->get_row( $db->prepare( 'SELECT * FROM blogs WHERE id = %d', $old_id ) );
	if ( ! $b ) {
		return array( "Post {$old_id}: not found" );
	}
	$existing = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tw_old_blog_id', 'meta_value' => $old_id ) ); // phpcs:ignore
	$parts    = array();
	foreach ( array( $b->mid_description, $b->description ) as $part ) {
		if ( trim( wp_strip_all_tags( (string) $part ) ) ) {
			$parts[] = trekways_imp_rich( $part );
		}
	}
	$data = array(
		'post_type'    => 'post',
		'post_title'   => trekways_imp_text( $b->title ),
		'post_name'    => sanitize_title( $b->slug ),
		'post_status'  => (int) $b->published ? 'publish' : 'draft',
		'post_content' => implode( "\n\n", $parts ),
		'post_excerpt' => trekways_imp_text( $b->short_description ),
	);
	if ( $b->created_at ) {
		$data['post_date'] = $b->created_at;
	}
	if ( $existing ) {
		$data['ID'] = (int) $existing[0];
		$pid        = wp_update_post( wp_slash( $data ), true );
	} else {
		$pid = wp_insert_post( wp_slash( $data ), true );
	}
	if ( is_wp_error( $pid ) ) {
		return array( 'ERROR ' . $b->title . ': ' . $pid->get_error_message() );
	}
	update_post_meta( $pid, '_tw_old_blog_id', $old_id );
	update_post_meta( $pid, '_tw_old_author', trekways_imp_text( $b->author ) );
	if ( ! empty( $GLOBALS['trekways_import_images'] ) ) {
		if ( false !== stripos( $data['post_content'], '<img' ) ) {
			wp_update_post( array( 'ID' => $pid, 'post_content' => wp_slash( trekways_imp_content_images( $data['post_content'], $pid ) ) ) );
		}
		$img = trekways_imp_image( $b->image, array( 'listing', 'main', 'thumbnail' ), $pid, $data['post_title'] );
		if ( ! $img ) {
			$img = trekways_imp_image( $b->banner_image, array( 'main', 'listing', 'thumbnail' ), $pid, $data['post_title'] );
		}
		if ( $img ) {
			set_post_thumbnail( $pid, $img );
		}
	}
	update_post_meta( $pid, 'rank_math_title', trekways_imp_text( $b->meta_title ? $b->meta_title : $b->page_title ) );
	update_post_meta( $pid, 'rank_math_description', trekways_imp_text( $b->meta_description ) );
	$kw = trim( explode( ',', trekways_imp_text( $b->keyword ) )[0] );
	if ( $kw ) {
		update_post_meta( $pid, 'rank_math_focus_keyword', strtolower( $kw ) );
	}
	return array( ( $existing ? 'Updated' : 'Created' ) . ' post: ' . $data['post_title'] );
}