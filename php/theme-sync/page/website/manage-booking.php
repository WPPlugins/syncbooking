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

  <!-- ===== Footer (theme01) ===== -->
  <footer class="sbk-footer">
    <div class="sbk-credit">
      <?php if ( get_option('syncbooking_show_credit', 0) == 1 ) : ?>
        &copy;2025 Powered by <a href="https://syncbooking.com" target="_blank" rel="noopener">Sync Booking</a>
      <?php else : ?>
        <?php echo esc_html($structure_name); ?>
      <?php endif; ?>
    </div>
    <div class="sbk-social">
      <?php if (!empty($facebook_link) && $facebook_link !== '#') : ?><a href="<?php echo esc_url($facebook_link); ?>" target="_blank" rel="noopener" aria-label="Facebook"><img src="<?php echo esc_html($website_plugin_dir); ?>/images/Facebook-Dark.svg" alt="Facebook"></a><?php endif; ?>
      <?php if (!empty($twitter_link) && $twitter_link !== '#') : ?><a href="<?php echo esc_url($twitter_link); ?>" target="_blank" rel="noopener" aria-label="X"><img src="<?php echo esc_html($website_plugin_dir); ?>/images/X-Dark.svg" alt="X"></a><?php endif; ?>
      <?php if (!empty($instagram_link) && $instagram_link !== '#') : ?><a href="<?php echo esc_url($instagram_link); ?>" target="_blank" rel="noopener" aria-label="Instagram"><img src="<?php echo esc_html($website_plugin_dir); ?>/images/Instagram-Dark.svg" alt="Instagram"></a><?php endif; ?>
    </div>
  </footer>

  <?php if (function_exists('syncbooking_print_footer_assets')) syncbooking_print_footer_assets(); ?>
</body>
