<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
// Voci di menu della struttura (le stesse impostate dall'utente nell'admin)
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
$sbtw_manage = !empty($manage_page_url) ? '<a href="' . esc_url($manage_page_url) . '">' . esc_html(syncbooking_custom_translate('Manage Booking')) . '</a>' : '';
$sbtw_logo = !empty($logo_link)
    ? '<img src="' . esc_url($logo_link) . '" alt="' . esc_attr($structure_name) . '" />'
    : '<span style="color:#fff;font-family:var(--serif);font-size:24px;">' . esc_html($structure_name) . '</span>';
?>
<body class="sbtw sbk-page body-contrast-primary" data-page="booking">

  <!-- ===== Header (theme01, identico al mockup) ===== -->
  <header id="hdr">
    <a class="sbtw-logo" href="<?php echo esc_url($structure_data['website'] ?? '#'); ?>"><?php echo $sbtw_logo; ?></a>
    <nav class="sbtw-main"><?php echo $sbtw_menu . $sbtw_manage; ?></nav>
    <button class="sbtw-burger" id="burger" aria-label="Menu"><span></span><span></span><span></span></button>
  </header>
  <div class="sbtw-drawer" id="drawer">
    <button class="sbtw-close" id="closeDrawer" aria-label="Close">&times;</button>
    <?php echo $sbtw_menu . $sbtw_manage; ?>
  </div>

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

  <!-- ===== Body: everything after the gallery is injected here by the api-search
            backend (heading, room cards, info sections, support). The plugin only
            provides the container + an initial empty state. ===== -->
  <div class="sbk-body">
    <div class="sbk-wrap">
      <div id="description_box" class="sbk-results">
        <div class="sbk-results-empty">
          <h3><?php echo esc_html(syncbooking_custom_translate('Select dates and guests')); ?></h3>
          <p><?php echo esc_html(syncbooking_custom_translate('To view available accommodations, please select your Check-In and Check-Out dates, the number of houses required and the number of guests, then click "Search".')); ?></p>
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
        <div class="sbtw-reveal">
          <h4><?php echo esc_html($structure_name); ?></h4>
          <p>
            <?php if (!empty($structure_data['website'])) : ?><a href="<?php echo esc_url($structure_data['website']); ?>" target="_blank" rel="noopener"><?php echo esc_html(preg_replace('#^https?://#', '', rtrim($structure_data['website'], '/'))); ?></a><br/><?php endif; ?>
            <?php if (!empty($gmap_link)) : ?><a href="<?php echo esc_url($gmap_link); ?>" target="_blank" rel="noopener"><?php echo esc_html(syncbooking_custom_translate('Get directions')); ?></a><?php endif; ?>
          </p>
        </div>
        <div class="sbtw-reveal">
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
