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
      if (!empty($manage_page_url)) {
          echo '<a class="sbk-manage" href="' . esc_url($manage_page_url) . '">' . esc_html(syncbooking_custom_translate('Manage Booking')) . '</a>';
      }
      ?>
    </nav>
  </header>

  <!-- ===== Search bar ===== -->
  <div class="sbk-search">
    <div class="sbk-wrap">
      <form class="sbk-bar" onsubmit="return false;">
        <div class="sbk-cell sbk-caret">
          <span class="sbk-label"><?php echo esc_html(syncbooking_custom_translate('Structure')); ?></span>
          <select id="structure_ID" name="Structure" required>
            <option value="<?php echo esc_attr($structure_id); ?>"><?php echo esc_html($structure_name); ?></option>
          </select>
        </div>

        <div class="sbk-cell">
          <span class="sbk-label"><?php echo esc_html(syncbooking_custom_translate('Dates')); ?></span>
          <div id="dates" class="sbk-datewrap">
            <input id="range_dates" name="Dates" data-name="Dates" type="text" maxlength="256"
                   placeholder="<?php echo esc_attr(syncbooking_custom_translate('Select Dates')); ?>" required>
          </div>
        </div>

        <div class="sbk-cell sbk-caret" <?php if (intval($total_rooms) === 1) echo 'style="display:none"'; ?>>
          <span class="sbk-label"><?php echo esc_html(syncbooking_custom_translate('Number of') . ' ' . $need_str); ?></span>
          <select id="house_number" name="house_number" required>
            <?php for ($i = 1; $i <= 10; $i++) echo '<option value="' . $i . '">' . $i . '</option>'; ?>
          </select>
        </div>

        <div class="sbk-cell sbk-caret">
          <span class="sbk-label"><?php echo esc_html(syncbooking_custom_translate('Guests')); ?></span>
          <select id="guests_number" name="Guests" required>
            <?php for ($i = 1; $i <= 10; $i++) echo '<option value="' . $i . '">' . $i . '</option>'; ?>
          </select>
        </div>

        <div class="sbk-cell sbk-search-btn">
          <input type="submit" id="search" value="<?php echo esc_attr(syncbooking_custom_translate('Search')); ?>">
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Structure gallery (opens the glightbox gallery) ===== -->
  <?php if (!empty($image_1)) : ?>
  <div class="sbk-gallery-sec">
    <div class="sbk-wrap">
      <a href="#" class="w-inline-block" style="text-decoration:none;display:block;" onclick="mostra('_structure<?php echo esc_js($structure_id); ?>'); return false;">
        <div class="sbk-gallery">
          <?php foreach (array_filter([$image_1, $image_2, $image_3, $image_4, $image_5]) as $img) : ?>
            <span><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy"></span>
          <?php endforeach; ?>
          <span class="sbk-gallery-all">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="16" height="16"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <?php echo esc_html(syncbooking_custom_translate('All photos')); ?>
          </span>
        </div>
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- ===== Body: results (remote, injected into #description_box) + sticky support ===== -->
  <div class="sbk-body">
    <div class="sbk-wrap">
      <div class="sbk-layout">
        <div class="sbk-main">
          <h2 class="sbk-h2"><?php echo esc_html(syncbooking_custom_translate('Select your accommodation')); ?></h2>
          <div id="description_box" class="sbk-results">
            <div class="sbk-results-empty">
              <h3><?php echo esc_html(syncbooking_custom_translate('Select dates and guests')); ?></h3>
              <p><?php echo esc_html(syncbooking_custom_translate('To view available accommodations, please select your Check-In and Check-Out dates, the number of houses required and the number of guests, then click "Search".')); ?></p>
            </div>
          </div>
        </div>

        <aside class="sbk-side">
          <div id="filter_left" class="sbk-support">
            <span class="sbk-overline"><?php echo esc_html(syncbooking_custom_translate('Customer Support')); ?></span>
            <div class="sbk-support-mgr">
              <div class="sbk-support-ava"><?php echo esc_html(mb_strtoupper(mb_substr($structure_name !== '' ? $structure_name : 'S', 0, 1))); ?></div>
              <div><b><?php echo esc_html(syncbooking_custom_translate('Manager')); ?></b><small><?php echo esc_html($structure_name); ?></small></div>
            </div>
            <p><?php echo esc_html(syncbooking_custom_translate('For any information regarding the booking, please contact the property directly at the phone number provided. You will receive an email after booking.')); ?></p>
          </div>
        </aside>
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
