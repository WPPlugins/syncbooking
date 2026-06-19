<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
$sbtw_menu = '';
if (!empty($structure_data)) {
    foreach ($structure_data as $key => $menu) {
        if (strpos($key, 'menu') !== false) {
            $mi = json_decode($menu, true);
            if (!empty($mi['name_text']) && !empty($mi['name_link'])) {
                $sbtw_menu .= '<a href="' . esc_url($mi['name_link']) . '">' . esc_html($mi['name_text']) . '</a>';
            }
        }
    }
}
$sbtw_book = !empty($booking_page_url) ? '<a href="' . esc_url($booking_page_url) . '">' . esc_html(syncbooking_custom_translate('Book Now')) . '</a>' : '';
$sbtw_logo = !empty($logo_link)
    ? '<img src="' . esc_url($logo_link) . '" alt="' . esc_attr($structure_name) . '" />'
    : '<span style="color:#fff;font-family:var(--serif);font-size:24px;">' . esc_html($structure_name) . '</span>';
?>
<body class="sbtw sbk-page body-contrast-primary" data-page="manage">

  <!-- ===== Header (theme01, identico al mockup) ===== -->
  <header id="hdr">
    <a class="sbtw-logo" href="<?php echo esc_url($structure_data['website'] ?? '#'); ?>"><?php echo $sbtw_logo; ?></a>
    <nav class="sbtw-main"><?php echo $sbtw_menu . $sbtw_book; ?></nav>
    <button class="sbtw-burger" id="burger" aria-label="Menu"><span></span><span></span><span></span></button>
  </header>
  <div class="sbtw-drawer" id="drawer">
    <button class="sbtw-close" id="closeDrawer" aria-label="Close">&times;</button>
    <?php echo $sbtw_menu . $sbtw_book; ?>
  </div>

  <!-- ===== Manage booking (retrieve reservation by email) ===== -->
  <div class="sbk-retrieve">
    <div class="sbk-wrap">
      <div class="sbk-manage-card">
        <span class="sbk-overline"><?php echo esc_html(syncbooking_custom_translate('Booking details')); ?></span>
        <h2 class="sbk-manage-title"><?php echo esc_html(syncbooking_custom_translate('Request Booking Details')); ?></h2>
        <p class="sbk-manage-lead"><?php echo esc_html(syncbooking_custom_translate("Please enter your email. You will receive an email with all the booking details. If you don't remember the email used for the booking, please contact the property directly.")); ?></p>

        <div id="email_request_details">
          <form id="email-form_details" name="email-form" method="get" onsubmit="return false;">
            <div class="sbk-manage-field">
              <input class="sbk-manage-input" type="email" name="email" data-name="Email" id="email_reset" maxlength="256"
                     placeholder="<?php echo esc_attr(syncbooking_custom_translate('Email')); ?>" required>
              <input type="submit" id="request_email_booking" class="sbk-manage-btn"
                     value="<?php echo esc_attr(syncbooking_custom_translate('REQUEST MY BOOKING')); ?>">
            </div>
          </form>
          <div class="w-form-done sbk-manage-msg sbk-manage-ok">
            <?php echo esc_html(syncbooking_custom_translate('Thank You! You will receive an Email with Booking Details!')); ?>
          </div>
          <div class="w-form-fail sbk-manage-msg sbk-manage-err">
            <?php echo esc_html(syncbooking_custom_translate("Oops! Something went wrong. This email isn't linked to any booking. If you don't remember which email you used, please contact the property directly.")); ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== Footer (theme01, identico al mockup) ===== -->
  <footer>
    <div class="sbtw-wrap">
      <div class="sbtw-foot-grid sbtw-foot-grid--3">
        <div class="sbtw-foot-logo">
          <a class="sbtw-logo" href="<?php echo esc_url($structure_data['website'] ?? '#'); ?>"><?php echo $sbtw_logo; ?></a>
        </div>
        <div>
          <h4><?php echo esc_html($structure_name); ?></h4>
          <p>
            <?php if (!empty($structure_data['website'])) : ?><a href="<?php echo esc_url($structure_data['website']); ?>" target="_blank" rel="noopener"><?php echo esc_html(preg_replace('#^https?://#', '', rtrim($structure_data['website'], '/'))); ?></a><br/><?php endif; ?>
            <?php if (!empty($gmap_link)) : ?><a href="<?php echo esc_url($gmap_link); ?>" target="_blank" rel="noopener"><?php echo esc_html(syncbooking_custom_translate('Get directions')); ?></a><?php endif; ?>
          </p>
        </div>
        <div>
          <h4><?php echo esc_html(syncbooking_custom_translate('Stay in touch')); ?></h4>
          <div class="sbtw-socials">
            <?php if (!empty($facebook_link) && $facebook_link !== '#') : ?><a href="<?php echo esc_url($facebook_link); ?>" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8.5V7c0-.8.2-1.2 1.3-1.2H17V3h-2.5C11.6 3 11 4.7 11 6.7V8.5H9V12h2v9h3v-9h2.4l.4-3.5H14Z"/></svg></a><?php endif; ?>
            <?php if (!empty($instagram_link) && $instagram_link !== '#') : ?><a href="<?php echo esc_url($instagram_link); ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 1.2 0 1.8.3 2.2.4.6.2 1 .4 1.4.9.5.4.7.8.9 1.4.1.4.4 1 .4 2.2.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c0 1.2-.3 1.8-.4 2.2-.2.6-.4 1-.9 1.4-.4.5-.8.7-1.4.9-.4.1-1 .4-2.2.4-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-1.2 0-1.8-.3-2.2-.4-.6-.2-1-.4-1.4-.9-.5-.4-.7-.8-.9-1.4-.1-.4-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c0-1.2.3-1.8.4-2.2.2-.6.4-1 .9-1.4.4-.5.8-.7 1.4-.9.4-.1 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 3.2A6.6 6.6 0 1 0 18.6 12 6.6 6.6 0 0 0 12 5.4Zm0 10.9A4.3 4.3 0 1 1 16.3 12 4.3 4.3 0 0 1 12 16.3Zm6.8-11.2a1.5 1.5 0 1 1-1.5-1.5 1.5 1.5 0 0 1 1.5 1.5Z"/></svg></a><?php endif; ?>
            <?php if (!empty($twitter_link) && $twitter_link !== '#') : ?><a href="<?php echo esc_url($twitter_link); ?>" target="_blank" rel="noopener" aria-label="X"><svg viewBox="0 0 24 24"><path d="M18.9 2H22l-7.5 8.6L23 22h-6.8l-5.3-7-6.1 7H1.5l8-9.2L1 2h7l4.8 6.3L18.9 2Zm-1.2 18h1.9L7.1 4H5.1l12.6 16Z"/></svg></a><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="sbtw-legal">
        <span>&copy; <?php echo date('Y'); ?> <?php echo esc_html($structure_name); ?></span>
        <span><?php if ( get_option('syncbooking_show_credit', 0) == 1 ) : ?><a href="https://syncbooking.com" target="_blank" rel="noopener"><?php echo esc_html(syncbooking_custom_translate('Powered by SyncBooking')); ?></a><?php endif; ?></span>
      </div>
    </div>
  </footer>

  <?php if (function_exists('syncbooking_print_footer_assets')) syncbooking_print_footer_assets(); ?>
</body>
