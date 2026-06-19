<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<body class="sbk-page body-contrast-primary">

  <!-- ===== Header (theme01) ===== -->
  <header class="sbk-header">
    <a class="sbk-logo" href="<?php echo esc_url($structure_data['website'] ?? '#'); ?>">
      <?php if (!empty($logo_link)) : ?>
        <img src="<?php echo esc_url($logo_link); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy">
      <?php else : ?>
        <span style="color:var(--sbk-on-brand);font-family:var(--sbk-serif);font-size:22px;"><?php echo esc_html($structure_name); ?></span>
      <?php endif; ?>
    </a>
    <nav class="sbk-nav">
      <?php
      if (!empty($structure_data)) {
          foreach ($structure_data as $key => $menu) {
              if (strpos($key, 'menu') !== false) {
                  $menu_item = json_decode($menu, true);
                  if (!empty($menu_item['name_text']) && !empty($menu_item['name_link'])) {
                      echo '<a href="' . esc_url($menu_item['name_link']) . '">' . esc_html($menu_item['name_text']) . '</a>';
                  }
              }
          }
      }
      if (!empty($booking_page_url)) {
          echo '<a class="sbk-manage" href="' . esc_url($booking_page_url) . '">' . esc_html(syncbooking_custom_translate('Book Now')) . '</a>';
      }
      ?>
    </nav>
  </header>

  <!-- ===== Manage booking (retrieve reservation by email) ===== -->
  <div class="sbk-manage">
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

  <!-- ===== Footer (theme01) ===== -->
  <footer class="sbk-footer">
    <div class="sbk-credit">
      <?php if ( get_option('syncbooking_show_credit', 0) == 1 ) : ?>
        &copy;2025 Powered by <a href="https://syncbooking.com" target="_blank" rel="noopener">Sync Booking</a>
      <?php endif; ?>
    </div>
    <div class="sbk-social">
      <?php if (!empty($facebook_link)) : ?><a href="<?php echo esc_url($facebook_link); ?>" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8.5V7c0-.8.2-1.2 1.3-1.2H17V3h-2.5C11.6 3 11 4.7 11 6.7V8.5H9V12h2v9h3v-9h2.4l.4-3.5H14Z"/></svg></a><?php endif; ?>
      <?php if (!empty($twitter_link)) : ?><a href="<?php echo esc_url($twitter_link); ?>" target="_blank" rel="noopener" aria-label="X"><svg viewBox="0 0 24 24"><path d="M13.9 10.7 20.4 3h-1.5l-5.7 6.6L8.7 3H3.5l6.8 10-6.8 8h1.5l6-7 4.8 7h5.2l-7.1-10.3Zm-2.1 2.4-.7-1L5.6 4.2H8l4.4 6.3.7 1 5.8 8.3h-2.4l-4.7-6.7Z"/></svg></a><?php endif; ?>
      <?php if (!empty($instagram_link)) : ?><a href="<?php echo esc_url($instagram_link); ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 1.2 0 1.8.3 2.2.4.6.2 1 .4 1.4.9.5.4.7.8.9 1.4.1.4.4 1 .4 2.2.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c0 1.2-.3 1.8-.4 2.2-.2.6-.4 1-.9 1.4-.4.5-.8.7-1.4.9-.4.1-1 .4-2.2.4-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-1.2 0-1.8-.3-2.2-.4-.6-.2-1-.4-1.4-.9-.5-.4-.7-.8-.9-1.4-.1-.4-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c0-1.2.3-1.8.4-2.2.2-.6.4-1 .9-1.4.4-.5.8-.7 1.4-.9.4-.1 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 3.2A6.6 6.6 0 1 0 18.6 12 6.6 6.6 0 0 0 12 5.4Zm0 10.9A4.3 4.3 0 1 1 16.3 12 4.3 4.3 0 0 1 12 16.3Zm6.8-11.2a1.5 1.5 0 1 1-1.5-1.5 1.5 1.5 0 0 1 1.5 1.5Z"/></svg></a><?php endif; ?>
    </div>
  </footer>

  <?php if (function_exists('syncbooking_print_footer_assets')) syncbooking_print_footer_assets(); ?>
</body>
