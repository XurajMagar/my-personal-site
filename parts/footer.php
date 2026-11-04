<?php
/**
 * Footer part. Included via get_template_part( 'parts/footer' ).
 * Content comes from inc/footer.php (offices, menus, Customizer > Footer).
 *
 * @package TrekWays
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$tw_news_on    = get_theme_mod( 'trekways_footer_news_on', true );
$tw_news_url   = trekways_footer_mod( 'news_action' );
$tw_news_field = trekways_footer_mod( 'news_field' );
$tw_sub_state  = isset( $_GET['tw_sub'] ) ? sanitize_key( wp_unslash( $_GET['tw_sub'] ) ) : ''; // phpcs:ignore -- display only.
$tw_about      = trekways_footer_mod( 'about' );
$tw_pay        = trekways_footer_pay_img();
$tw_copy       = trekways_footer_mod( 'copyright' );
if ( ! $tw_copy ) {
	/* translators: 1: year, 2: site name. */
	$tw_copy = sprintf( __( '(c) %1$s %2$s. All rights reserved.', 'trekways' ), wp_date( 'Y' ), get_bloginfo( 'name' ) );
}
?>
</main><!-- #main -->

<footer class="tw-ft" id="tw-ft">
	<?php trekways_footer_roof(); ?>

	<div class="tw-ft__body">
		<div class="tw-ft__wrap">

			<?php if ( $tw_news_on ) : ?>
			<div class="tw-ft__news">
				<div>
					<h3><?php echo esc_html( trekways_footer_mod( 'news_title' ) ); ?></h3>
					<p><?php echo esc_html( trekways_footer_mod( 'news_text' ) ); ?></p>
				</div>
				<?php if ( $tw_news_url ) : ?>
					<form class="tw-ft__nform" method="post" action="<?php echo esc_url( $tw_news_url ); ?>" target="_blank">
						<label class="screen-reader-text" for="tw-ft-email"><?php esc_html_e( 'Email address', 'trekways' ); ?></label>
						<input id="tw-ft-email" type="email" name="<?php echo esc_attr( $tw_news_field ? $tw_news_field : 'EMAIL' ); ?>" placeholder="<?php esc_attr_e( 'Your email address', 'trekways' ); ?>" autocomplete="email" required>
						<button type="submit"><?php esc_html_e( 'Subscribe', 'trekways' ); ?></button>
						<small><?php echo esc_html( trekways_footer_mod( 'news_note' ) ); ?></small>
					</form>
				<?php else : ?>
					<form class="tw-ft__nform" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="trekways_subscribe">
						<label class="screen-reader-text" for="tw-ft-email"><?php esc_html_e( 'Email address', 'trekways' ); ?></label>
						<input id="tw-ft-email" type="email" name="tw_email" placeholder="<?php esc_attr_e( 'Your email address', 'trekways' ); ?>" autocomplete="email" required>
						<span class="tw-ft__hp" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'trekways' ); ?><input type="text" name="tw_website" tabindex="-1" autocomplete="off"></label></span>
						<button type="submit"><?php esc_html_e( 'Subscribe', 'trekways' ); ?></button>
						<?php if ( 'ok' === $tw_sub_state ) : ?>
							<small class="tw-ft__msg tw-ft__msg--ok" role="status"><?php esc_html_e( 'Thanks, you are on the list.', 'trekways' ); ?></small>
						<?php elseif ( 'bad' === $tw_sub_state ) : ?>
							<small class="tw-ft__msg tw-ft__msg--bad" role="alert"><?php esc_html_e( 'That email address does not look right. Please try again.', 'trekways' ); ?></small>
						<?php else : ?>
							<small><?php echo esc_html( trekways_footer_mod( 'news_note' ) ); ?></small>
						<?php endif; ?>
					</form>
				<?php endif; ?>
			</div>
			<?php endif; ?>

			<div class="tw-ft__main">
				<div class="tw-ft__brand">
					<a class="tw-ft__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<?php
						$tw_logo_id = (int) get_theme_mod( 'custom_logo' );
						if ( $tw_logo_id ) {
							echo wp_get_attachment_image( $tw_logo_id, 'medium', false, array( 'class' => 'tw-ft__logoimg', 'alt' => get_bloginfo( 'name' ), 'loading' => 'lazy' ) );
						} else {
							echo '<b>' . esc_html( get_bloginfo( 'name' ) ) . '</b>';
						}
						?>
					</a>
					<?php if ( $tw_about ) : ?><p class="tw-ft__about"><?php echo esc_html( $tw_about ); ?></p><?php endif; ?>
					<?php trekways_footer_offices(); ?>
				</div>

				<nav class="tw-ft__col" aria-label="<?php echo esc_attr( trekways_footer_mod( 'links_title' ) ); ?>">
					<h4><?php echo esc_html( trekways_footer_mod( 'links_title' ) ); ?></h4>
					<?php trekways_footer_menu( 'footer_links' ); ?>
				</nav>

				<nav class="tw-ft__col" aria-label="<?php echo esc_attr( trekways_footer_mod( 'comp_title' ) ); ?>">
					<h4><?php echo esc_html( trekways_footer_mod( 'comp_title' ) ); ?></h4>
					<?php trekways_footer_menu( 'footer' ); ?>
				</nav>
			</div>

			<?php if ( $tw_pay ) : ?>
			<div class="tw-ft__pay">
				<span><?php echo esc_html( trekways_footer_mod( 'pay_label' ) ); ?></span>
				<?php echo $tw_pay; // phpcs:ignore -- escaped in helper / core. ?>
			</div>
			<?php endif; ?>

			<div class="tw-ft__bar">
				<span><?php echo str_replace( '(c)', '&copy;', esc_html( $tw_copy ) ); // phpcs:ignore -- escaped, then the symbol entity. ?></span>
				<?php trekways_footer_social(); ?>
				<?php if ( has_nav_menu( 'footer_legal' ) ) : ?>
					<nav class="tw-ft__legal" aria-label="<?php esc_attr_e( 'Legal', 'trekways' ); ?>">
						<?php
						wp_nav_menu( array(
							'theme_location' => 'footer_legal',
							'container'      => false,
							'items_wrap'     => '<ul>%3$s</ul>',
							'depth'          => 1,
							'fallback_cb'    => false,
						) );
						?>
					</nav>
				<?php endif; ?>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>