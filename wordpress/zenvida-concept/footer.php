<?php
$zv_col = function ( $loc ) {
	if ( ! has_nav_menu( $loc ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( get_nav_menu_locations()[ $loc ] );
	echo '<div><h2 class="f-title">' . esc_html( $menu ? $menu->name : '' ) . '</h2>';
	wp_nav_menu( array( 'theme_location' => $loc, 'container' => false, 'depth' => 1, 'fallback_cb' => false ) );
	echo '</div>';
};
?>
<footer class="site">
  <div class="wrap">
    <div class="fgrid">
      <div>
        <?php zv_logo( 'ivory' ); ?>
        <p class="about"><?php echo zv_e( zv_opt( 'footer_about' ) ); ?></p>
        <p class="fcontact">
          <a href="<?php echo esc_url( zv_opt( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php echo zv_e( zv_opt( 'address1' ) ); ?>, Madrid</a><br>
          <a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', zv_opt( 'phone' ) ) ); ?>"><?php echo zv_e( zv_opt( 'phone' ) ); ?></a> · <a href="mailto:<?php echo esc_attr( zv_opt( 'email' ) ); ?>"><?php echo zv_e( zv_opt( 'email' ) ); ?></a>
        </p>
      </div>
      <?php $zv_col( 'footer-1' ); $zv_col( 'footer-2' ); $zv_col( 'footer-3' ); ?>
    </div>
    <div class="fbottom">
      <span>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . zv_opt( 'copyright' ) ); ?></span>
      <?php
      // "Cookie settings" reopens the cookie choices (Cookiebot). It shows only when Cookiebot is on the page,
      // and then Cookiebot's own round button is hidden (assets/js/site.js).
      $zv_cookie = '<button type="button" class="cookie-set" data-cookie-settings data-no-translation>' . esc_html( zv__( 'Cookie settings' ) ) . '</button>';
      if ( has_nav_menu( 'legal' ) ) {
      	wp_nav_menu( array( 'theme_location' => 'legal', 'container' => false, 'depth' => 1, 'fallback_cb' => false, 'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s<li data-cookie-wrap hidden>' . $zv_cookie . '</li></ul>' ) );
      } else {
      	echo '<span data-cookie-wrap hidden>' . $zv_cookie . '</span>'; // phpcs:ignore
      }
      ?>
    </div>
  </div>
</footer>
<?php if ( ! is_singular( array( 'ritual', 'zv_event' ) ) && ! zv_is_booking_page() ) : // the booking page has the widget's own bar ?>
<div class="mbar" id="mbar"><?php echo zv_mbar_start(); // phpcs:ignore ?><a class="btn btn-dark" href="<?php echo esc_url( zv_bar_book_url() ); ?>"><?php echo zv_e( zv_opt( 'header_label' ) ); ?></a></div>
<?php endif; ?>
<?php zv_prices_sheet(); ?>
<?php zv_whatsapp_float(); ?>
<div class="toast" id="toast" role="status"></div>
<?php wp_footer(); ?>
</body>
</html>
