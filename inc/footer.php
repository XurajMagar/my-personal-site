<?php
/**
 * Footer: offices (contact cards), menus, newsletter, payment image.
 *
 * - Offices: admin list "Offices". Each office becomes one contact card.
 *   Add a new agent or office and it appears in the footer automatically.
 * - Newsletter: stored as private "Subscribers" by default; or posts straight
 *   to Mailchimp / Brevo when a form URL is set in the Customizer.
 *
 * @package TrekWays
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------
 * Post types: offices and subscribers (both admin-only).
 * ------------------------------------------------------------- */

function trekways_footer_post_types() {
	register_post_type( 'tw_office', array(
		'labels' => array(
			'name'               => __( 'Offices', 'trekways' ),
			'singular_name'      => __( 'Office', 'trekways' ),
			'menu_name'          => __( 'Offices', 'trekways' ),
			'all_items'          => __( 'All Offices', 'trekways' ),
			'add_new'            => __( 'Add Office', 'trekways' ),
			'add_new_item'       => __( 'Add Office or Agent', 'trekways' ),
			'edit_item'          => __( 'Edit Office', 'trekways' ),
			'not_found'          => __( 'No offices yet.', 'trekways' ),
			'not_found_in_trash' => __( 'No offices in Trash.', 'trekways' ),
			'featured_image'     => __( 'Flag or icon', 'trekways' ),
			'set_featured_image' => __( 'Set flag image', 'trekways' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'exclude_from_search' => true,
		'rewrite'             => false,
		'menu_icon'           => 'dashicons-location',
		'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
	) );

	register_post_type( 'tw_subscriber', array(
		'labels' => array(
			'name'          => __( 'Subscribers', 'trekways' ),
			'singular_name' => __( 'Subscriber', 'trekways' ),
			'menu_name'     => __( 'Subscribers', 'trekways' ),
			'not_found'     => __( 'No subscribers yet.', 'trekways' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'exclude_from_search' => true,
		'rewrite'             => false,
		'menu_icon'           => 'dashicons-email-alt',
		'supports'            => array( 'title' ),
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
	) );
}
add_action( 'init', 'trekways_footer_post_types' );

function trekways_office_title_placeholder( $text, $post ) {
	return ( $post && 'tw_office' === $post->post_type ) ? __( 'Card heading, e.g. Nepal Contact', 'trekways' ) : $text;
}
add_filter( 'enter_title_here', 'trekways_office_title_placeholder', 10, 2 );

/* Office fields. */
function trekways_office_fields() {
	return array(
		'_office_address' => __( 'Address', 'trekways' ),
		'_office_phone'   => __( 'Phone (as shown, e.g. +977 9841666232)', 'trekways' ),
		'_office_email'   => __( 'Email', 'trekways' ),
		'_office_flag'    => __( 'Flag', 'trekways' ),
	);
}

function trekways_office_flags() {
	return array(
		''   => __( 'None (or use the Flag image box)', 'trekways' ),
		'np' => __( 'Nepal', 'trekways' ),
		'us' => __( 'USA', 'trekways' ),
	);
}

function trekways_office_meta_box() {
	add_meta_box( 'trekways_office_fields', __( 'Contact details', 'trekways' ), 'trekways_office_meta_box_render', 'tw_office', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'trekways_office_meta_box' );

function trekways_office_meta_box_render( $post ) {
	wp_nonce_field( 'trekways_save_office', 'trekways_office_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( trekways_office_fields() as $key => $label ) {
		$val = get_post_meta( $post->ID, $key, true );
		echo '<tr><th scope="row"><label for="tw' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( '_office_flag' === $key ) {
			echo '<select id="tw' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( trekways_office_flags() as $code => $name ) {
				echo '<option value="' . esc_attr( $code ) . '"' . selected( $val, $code, false ) . '>' . esc_html( $name ) . '</option>';
			}
			echo '</select><p class="description">' . esc_html__( 'For other countries, upload a small flag in the "Flag or icon" box instead.', 'trekways' ) . '</p>';
		} else {
			$type = '_office_email' === $key ? 'email' : ( '_office_phone' === $key ? 'tel' : 'text' );
			echo '<input type="' . esc_attr( $type ) . '" id="tw' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" class="regular-text">';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table><p class="description">' . esc_html__( 'Empty fields are simply left out of the card. Order the cards with "Order" in Page Attributes (lower first).', 'trekways' ) . '</p>';
}

function trekways_office_meta_save( $post_id ) {
	if ( ! isset( $_POST['trekways_office_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['trekways_office_nonce'] ), 'trekways_save_office' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array_keys( trekways_office_fields() ) as $key ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ $key ] );
		if ( '_office_email' === $key ) {
			$val = sanitize_email( $raw );
		} elseif ( '_office_flag' === $key ) {
			$val = array_key_exists( $raw, trekways_office_flags() ) ? $raw : '';
		} else {
			$val = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, $key, $val );
	}
}
add_action( 'save_post_tw_office', 'trekways_office_meta_save' );

/**
 * Create the two current offices once, so the footer is never empty after install.
 */
function trekways_office_seed() {
	if ( get_option( 'trekways_offices_seeded' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	update_option( 'trekways_offices_seeded', 1, false );
	$existing = get_posts( array( 'post_type' => 'tw_office', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $existing ) {
		return;
	}
	$seed = array(
		array( 'Nepal Contact', 'Thamel, Kathmandu, Nepal', '+977 9841666232', 'info@trekwaysnepal.com', 'np' ),
		array( 'USA Contact', 'Stillwater, MN 55082', '+1-651-703-8181', 'stevenayers10@gmail.com', 'us' ),
	);
	foreach ( $seed as $i => $o ) {
		$id = wp_insert_post( array( 'post_type' => 'tw_office', 'post_status' => 'publish', 'post_title' => $o[0], 'menu_order' => $i ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_office_address', $o[1] );
			update_post_meta( $id, '_office_phone', $o[2] );
			update_post_meta( $id, '_office_email', $o[3] );
			update_post_meta( $id, '_office_flag', $o[4] );
		}
	}
}
add_action( 'admin_init', 'trekways_office_seed' );

/* Subscribers list: show date and source page. */
function trekways_subscriber_columns( $cols ) {
	return array(
		'cb'        => $cols['cb'],
		'title'     => __( 'Email', 'trekways' ),
		'tw_source' => __( 'Signed up on', 'trekways' ),
		'date'      => $cols['date'],
	);
}
add_filter( 'manage_tw_subscriber_posts_columns', 'trekways_subscriber_columns' );

function trekways_subscriber_column_value( $col, $post_id ) {
	if ( 'tw_source' === $col ) {
		echo esc_html( get_post_meta( $post_id, '_sub_source', true ) );
	}
}
add_action( 'manage_tw_subscriber_posts_custom_column', 'trekways_subscriber_column_value', 10, 2 );

/* ---------------------------------------------------------------
 * Menus.
 * ------------------------------------------------------------- */

function trekways_footer_menus() {
	register_nav_menus( array(
		'footer_links' => __( 'Footer - Useful Links', 'trekways' ),
		'footer_legal' => __( 'Footer - Bottom bar (legal)', 'trekways' ),
	) );
}
add_action( 'after_setup_theme', 'trekways_footer_menus', 20 );

/* ---------------------------------------------------------------
 * Customizer.
 * ------------------------------------------------------------- */

function trekways_footer_defaults() {
	return array(
		'about'       => 'A licensed trekking company in Thamel, Kathmandu. Small groups, local guides and honest pricing across Nepal, Bhutan, Tibet and India.',
		'news_on'     => true,
		'news_title'  => 'Trail notes from Kathmandu',
		'news_text'   => 'Season updates, new departures and permit changes. One email a month, no spam.',
		'news_note'   => 'Unsubscribe any time. We never share your email.',
		'news_action' => '',
		'news_field'  => 'EMAIL',
		'links_title' => 'Useful Links',
		'comp_title'  => 'Company',
		'pay_label'   => 'We accept',
		'pay_img'     => 0,
		'copyright'   => '',
	);
}

function trekways_footer_mod( $key ) {
	$d = trekways_footer_defaults();
	return get_theme_mod( 'trekways_footer_' . $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

function trekways_footer_customizer( $wp_customize ) {
	$d = trekways_footer_defaults();
	$wp_customize->add_section( 'trekways_footer', array(
		'title'       => __( 'Footer', 'trekways' ),
		'priority'    => 39,
		'description' => __( 'Contact cards are managed under Offices. Link columns are menus: "Footer menu" (Company), "Footer - Useful Links" and "Footer - Bottom bar".', 'trekways' ),
	) );

	$wp_customize->add_setting( 'trekways_footer_news_on', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control( 'trekways_footer_news_on_ctrl', array(
		'label' => __( 'Show newsletter signup', 'trekways' ), 'section' => 'trekways_footer',
		'settings' => 'trekways_footer_news_on', 'type' => 'checkbox',
	) );

	$fields = array(
		'about'       => array( __( 'Text under the logo', 'trekways' ), 'textarea', 'sanitize_textarea_field' ),
		'news_title'  => array( __( 'Newsletter title', 'trekways' ), 'text', 'sanitize_text_field' ),
		'news_text'   => array( __( 'Newsletter text', 'trekways' ), 'text', 'sanitize_text_field' ),
		'news_note'   => array( __( 'Small note under the form', 'trekways' ), 'text', 'sanitize_text_field' ),
		'news_action' => array( __( 'Mailchimp / Brevo form URL (optional). Empty: subscribers are saved under Subscribers in this site.', 'trekways' ), 'url', 'esc_url_raw' ),
		'news_field'  => array( __( 'Email field name for that service (Mailchimp and Brevo: EMAIL)', 'trekways' ), 'text', 'sanitize_text_field' ),
		'links_title' => array( __( 'Useful Links heading', 'trekways' ), 'text', 'sanitize_text_field' ),
		'comp_title'  => array( __( 'Company heading', 'trekways' ), 'text', 'sanitize_text_field' ),
		'pay_label'   => array( __( 'Payment label', 'trekways' ), 'text', 'sanitize_text_field' ),
		'copyright'   => array( __( 'Copyright line (empty: "(c) year Site name. All rights reserved.")', 'trekways' ), 'text', 'sanitize_text_field' ),
	);
	foreach ( $fields as $key => $f ) {
		$wp_customize->add_setting( 'trekways_footer_' . $key, array( 'default' => $d[ $key ], 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( 'trekways_footer_' . $key . '_ctrl', array(
			'label' => $f[0], 'section' => 'trekways_footer',
			'settings' => 'trekways_footer_' . $key, 'type' => $f[1],
		) );
	}

	$wp_customize->add_setting( 'trekways_footer_pay_img', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'trekways_footer_pay_img_ctrl', array(
		'label'       => __( 'Payment logos image', 'trekways' ),
		'description' => __( 'Use the official acceptance image from your payment provider. Empty: uses the header payment badge.', 'trekways' ),
		'section'     => 'trekways_footer',
		'settings'    => 'trekways_footer_pay_img',
		'mime_type'   => 'image',
	) ) );
}
add_action( 'customize_register', 'trekways_footer_customizer' );

/* ---------------------------------------------------------------
 * Newsletter: built-in storage (used when no service URL is set).
 * No nonce on purpose: the homepage is page-cached (LiteSpeed), and a
 * cached nonce expires. A honeypot and a per-IP limit stop most bots.
 * ------------------------------------------------------------- */

function trekways_footer_subscribe() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'tw_sub', strtok( $back, '#' ) );
	$go   = function ( $state ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'tw_sub', $state, $back ) . '#tw-ft' );
		exit;
	};

	if ( ! empty( $_POST['tw_website'] ) ) { // phpcs:ignore -- honeypot.
		$go( 'ok' );
	}
	$email = isset( $_POST['tw_email'] ) ? sanitize_email( wp_unslash( $_POST['tw_email'] ) ) : ''; // phpcs:ignore -- public form, see note above.
	if ( ! is_email( $email ) ) {
		$go( 'bad' );
	}

	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limit = 'tw_sub_' . md5( $ip );
	$tries = (int) get_transient( $limit );
	if ( $tries >= 5 ) {
		$go( 'ok' );
	}
	set_transient( $limit, $tries + 1, HOUR_IN_SECONDS );

	$email = strtolower( $email );
	$dupe  = get_posts( array(
		'post_type'   => 'tw_subscriber',
		'post_status' => 'private',
		'title'       => $email,
		'numberposts' => 1,
		'fields'      => 'ids',
	) );
	if ( ! $dupe ) {
		$id = wp_insert_post( array( 'post_type' => 'tw_subscriber', 'post_status' => 'private', 'post_title' => $email ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_sub_source', esc_url_raw( $back ) );
		}
	}
	$go( 'ok' );
}
add_action( 'admin_post_trekways_subscribe', 'trekways_footer_subscribe' );
add_action( 'admin_post_nopriv_trekways_subscribe', 'trekways_footer_subscribe' );

/* ---------------------------------------------------------------
 * Render helpers used by parts/footer.php.
 * ------------------------------------------------------------- */

function trekways_footer_icon( $name ) {
	$icons = array(
		'pin'   => '<path d="M8 15s5-4.6 5-8.5A5 5 0 0 0 3 6.5C3 10.4 8 15 8 15Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="8" cy="6.5" r="1.8" fill="currentColor"/>',
		'phone' => '<path d="M3.5 1.8h2.6l1.2 3.1-1.6 1.1a8 8 0 0 0 4.3 4.3l1.1-1.6 3.1 1.2v2.6c0 .9-.8 1.6-1.7 1.5A12.6 12.6 0 0 1 2 3.5c-.1-.9.6-1.7 1.5-1.7Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
		'mail'  => '<rect x="1.5" y="3" width="13" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M2 4l6 5 6-5" fill="none" stroke="currentColor" stroke-width="1.5"/>',
	);
	return '<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">' . $icons[ $name ] . '</svg>';
}

/**
 * Office cards.
 */
function trekways_footer_offices() {
	$offices = get_posts( array(
		'post_type'   => 'tw_office',
		'post_status' => 'publish',
		'numberposts' => 12,
		'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
	) );
	if ( ! $offices ) {
		return;
	}
	echo '<div class="tw-ft__contacts">';
	foreach ( $offices as $o ) {
		$addr  = get_post_meta( $o->ID, '_office_address', true );
		$phone = get_post_meta( $o->ID, '_office_phone', true );
		$email = get_post_meta( $o->ID, '_office_email', true );
		$flag  = get_post_meta( $o->ID, '_office_flag', true );
		$img   = '';
		if ( has_post_thumbnail( $o ) ) {
			$img = get_the_post_thumbnail( $o, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) );
		} elseif ( $flag && file_exists( TREKWAYS_DIR . '/images/flags/' . $flag . '.svg' ) ) {
			$img = '<img src="' . esc_url( TREKWAYS_URI . '/images/flags/' . $flag . '.svg' ) . '" alt="" width="22" height="16" loading="lazy">';
		}
		echo '<div class="tw-ft__office"><h4>' . $img . esc_html( get_the_title( $o ) ) . '</h4><ul>'; // phpcs:ignore -- $img escaped above or core-escaped.
		if ( $addr ) {
			echo '<li>' . trekways_footer_icon( 'pin' ) . '<span><span class="screen-reader-text">' . esc_html__( 'Address:', 'trekways' ) . ' </span>' . esc_html( $addr ) . '</span></li>'; // phpcs:ignore -- static SVG.
		}
		if ( $phone ) {
			$tel = preg_replace( '/[^\d+]/', '', $phone );
			echo '<li>' . trekways_footer_icon( 'phone' ) . '<a href="' . esc_url( 'tel:' . $tel ) . '"><span class="screen-reader-text">' . esc_html__( 'Phone:', 'trekways' ) . ' </span>' . esc_html( $phone ) . '</a></li>'; // phpcs:ignore -- static SVG.
		}
		if ( $email ) {
			echo '<li>' . trekways_footer_icon( 'mail' ) . '<a href="' . esc_url( 'mailto:' . antispambot( $email ) ) . '"><span class="screen-reader-text">' . esc_html__( 'Email:', 'trekways' ) . ' </span>' . esc_html( antispambot( $email ) ) . '</a></li>'; // phpcs:ignore -- static SVG.
		}
		echo '</ul></div>';
	}
	echo '</div>';
}

/**
 * A menu location as a plain list, or a hint for admins when it is empty.
 */
function trekways_footer_menu( $location ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => '',
			'items_wrap'     => '<ul>%3$s</ul>',
			'depth'          => 1,
			'fallback_cb'    => false,
		) );
	} elseif ( current_user_can( 'edit_theme_options' ) ) {
		echo '<p class="tw-ft__hint">' . esc_html__( 'Assign a menu to this location under Appearance > Menus.', 'trekways' ) . '</p>';
	}
}

/**
 * Payment image: footer setting, else the header payment badge.
 */
function trekways_footer_pay_img() {
	$id = (int) trekways_footer_mod( 'pay_img' );
	if ( $id ) {
		return wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'tw-ft__payimg', 'loading' => 'lazy', 'alt' => __( 'Accepted payment methods', 'trekways' ) ) );
	}
	$url = get_theme_mod( 'trekways_pay_1', '' );
	return $url ? '<img class="tw-ft__payimg" src="' . esc_url( $url ) . '" alt="' . esc_attr__( 'Accepted payment methods', 'trekways' ) . '" loading="lazy">' : '';
}

/**
 * The temple roof (static SVG).
 */
function trekways_footer_roof() {
	?>
	<div class="tw-ft__roof" aria-hidden="true">
		<div class="tw-ft__tiers">
			<svg viewBox="0 0 1000 300" focusable="false">
				<defs>
					<linearGradient id="ftTile" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3E2378"/><stop offset="1" stop-color="#1E0F42"/></linearGradient>
					<linearGradient id="ftGold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#F6D27A"/><stop offset="1" stop-color="#B9822A"/></linearGradient>
					<pattern id="ftRibs" width="14" height="300" patternUnits="userSpaceOnUse"><rect width="14" height="300" fill="url(#ftTile)"/><rect x="12" width="2" height="300" fill="rgba(185,166,245,.18)"/></pattern>
				</defs>
				<g fill="url(#ftGold)">
					<path d="M500 2 L506 22 L494 22Z"/>
					<ellipse cx="500" cy="30" rx="11" ry="8"/>
					<ellipse cx="500" cy="46" rx="15" ry="9"/>
					<ellipse cx="500" cy="63" rx="19" ry="10"/>
					<path d="M474 74 H526 L520 86 H480Z"/>
				</g>
				<path d="M480 86 C 440 104, 360 124, 292 150 C 284 152, 276 150, 270 146 L 262 158 L 738 158 L 730 146 C 724 150, 716 152, 708 150 C 640 124, 560 104, 520 86 Z" fill="url(#ftRibs)"/>
				<path d="M262 158 C 276 150, 286 152, 292 150 C 360 124, 440 104, 480 86 M738 158 C 724 150, 714 152, 708 150 C 640 124, 560 104, 520 86" fill="none" stroke="url(#ftGold)" stroke-width="3"/>
				<path d="M258 160 H742" stroke="url(#ftGold)" stroke-width="5" stroke-linecap="round"/>
				<g fill="url(#ftGold)">
					<circle cx="300" cy="170" r="3.4"/><circle cx="340" cy="170" r="3.4"/><circle cx="380" cy="170" r="3.4"/><circle cx="420" cy="170" r="3.4"/><circle cx="460" cy="170" r="3.4"/><circle cx="500" cy="170" r="3.4"/><circle cx="540" cy="170" r="3.4"/><circle cx="580" cy="170" r="3.4"/><circle cx="620" cy="170" r="3.4"/><circle cx="660" cy="170" r="3.4"/><circle cx="700" cy="170" r="3.4"/>
				</g>
				<rect x="330" y="162" width="340" height="44" fill="#2a1460"/>
				<g stroke="url(#ftGold)" stroke-width="2.4" stroke-linecap="round" opacity=".9">
					<path d="M345 168 L372 204"/><path d="M398 168 L414 204"/><path d="M450 168 L458 204"/><path d="M500 168 L500 204"/><path d="M550 168 L542 204"/><path d="M602 168 L586 204"/><path d="M655 168 L628 204"/>
				</g>
				<path d="M330 206 H670" stroke="#B9822A" stroke-width="2"/>
				<path d="M320 206 C 250 224, 150 248, 60 272 C 48 274, 34 270, 24 262 L 14 280 L 986 280 L 976 262 C 966 270, 952 274, 940 272 C 850 248, 750 224, 680 206 Z" fill="url(#ftRibs)"/>
				<path d="M14 280 C 30 268, 46 274, 60 272 C 150 248, 250 224, 320 206 M986 280 C 970 268, 954 274, 940 272 C 850 248, 750 224, 680 206" fill="none" stroke="url(#ftGold)" stroke-width="3"/>
				<path d="M10 282 H990" stroke="url(#ftGold)" stroke-width="5" stroke-linecap="round"/>
				<rect x="200" y="284" width="600" height="16" fill="#2a1460"/>
				<g stroke="url(#ftGold)" stroke-width="2" opacity=".85"><path d="M230 286 L238 300"/><path d="M300 286 L304 300"/><path d="M370 286 L372 300"/><path d="M440 286 L440 300"/><path d="M500 286 V300"/><path d="M560 286 L560 300"/><path d="M630 286 L628 300"/><path d="M700 286 L696 300"/><path d="M770 286 L762 300"/></g>
			</svg>
		</div>
		<div class="tw-ft__eave">
			<svg viewBox="0 0 1000 100" preserveAspectRatio="none" focusable="false">
				<defs><linearGradient id="ftEave" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3E2378"/><stop offset="1" stop-color="#170B35"/></linearGradient></defs>
				<path d="M0 18 C 6 30, 14 40, 30 42 C 200 48, 360 28, 500 26 C 640 28, 800 48, 970 42 C 986 40, 994 30, 1000 18 L 1000 100 L 0 100 Z" fill="url(#ftEave)"/>
				<path d="M0 18 C 6 30, 14 40, 30 42 C 200 48, 360 28, 500 26 C 640 28, 800 48, 970 42 C 986 40, 994 30, 1000 18" fill="none" stroke="#E9B44C" stroke-width="3" vector-effect="non-scaling-stroke"/>
				<path d="M0 100 H1000" stroke="#E9B44C" stroke-width="4" vector-effect="non-scaling-stroke"/>
			</svg>
		</div>
		<div class="tw-ft__bells"></div>
	</div>
	<?php
}
/* ---------------------------------------------------------------
 * Social links (bottom bar, middle). Icons come from Font Awesome,
 * which the theme already loads. Only networks with a URL are shown.
 * ------------------------------------------------------------- */

/**
 * Networks: key => array( label, Font Awesome class ).
 *
 * @return array
 */
function trekways_footer_networks() {
	return array(
		'facebook'    => array( 'Facebook', 'fa-facebook-f' ),
		'instagram'   => array( 'Instagram', 'fa-instagram' ),
		'youtube'     => array( 'YouTube', 'fa-youtube' ),
		'tiktok'      => array( 'TikTok', 'fa-tiktok' ),
		'x'           => array( 'X', 'fa-x-twitter' ),
		'linkedin'    => array( 'LinkedIn', 'fa-linkedin-in' ),
		'pinterest'   => array( 'Pinterest', 'fa-pinterest-p' ),
		'whatsapp'    => array( 'WhatsApp', 'fa-whatsapp' ),
		'tripadvisor' => array( 'Tripadvisor', 'fa-tripadvisor' ),
	);
}

/**
 * WhatsApp accepts a full link or just the number (digits become a wa.me link).
 */
function trekways_footer_sanitize_whatsapp( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	$digits = preg_replace( '/[^\d]/', '', $v );
	if ( preg_match( '/^[\d\s+\-()]+$/', $v ) && strlen( $digits ) >= 7 ) {
		return 'https://wa.me/' . $digits;
	}
	return esc_url_raw( $v );
}

function trekways_footer_social_customizer( $wp_customize ) {
	foreach ( trekways_footer_networks() as $key => $n ) {
		$wp_customize->add_setting( 'trekways_social_' . $key, array(
			'default'           => '',
			'sanitize_callback' => 'whatsapp' === $key ? 'trekways_footer_sanitize_whatsapp' : 'esc_url_raw',
		) );
		$wp_customize->add_control( 'trekways_social_' . $key . '_ctrl', array(
			/* translators: %s: network name. */
			'label'       => sprintf( __( '%s link', 'trekways' ), $n[0] ),
			'description' => 'whatsapp' === $key ? __( 'A wa.me link, or just the number with country code.', 'trekways' ) : '',
			'section'     => 'trekways_footer',
			'settings'    => 'trekways_social_' . $key,
			'type'        => 'whatsapp' === $key ? 'text' : 'url',
		) );
	}
}
add_action( 'customize_register', 'trekways_footer_social_customizer', 20 );

/**
 * Social buttons, or nothing when no link is set.
 */
function trekways_footer_social() {
	$items = '';
	foreach ( trekways_footer_networks() as $key => $n ) {
		$url = get_theme_mod( 'trekways_social_' . $key, '' );
		if ( ! $url ) {
			continue;
		}
		$items .= '<li><a class="tw-soc tw-soc--' . esc_attr( $key ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener me" aria-label="' . esc_attr( $n[0] ) . '"><i class="fa-brands ' . esc_attr( $n[1] ) . '" aria-hidden="true"></i></a></li>';
	}
	if ( $items ) {
		echo '<ul class="tw-ft__social" aria-label="' . esc_attr__( 'Follow us', 'trekways' ) . '">' . $items . '</ul>'; // phpcs:ignore -- escaped above.
	}
}