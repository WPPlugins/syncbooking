<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
$gallery_images = array_values(array_filter([$image_1, $image_2, $image_3, $image_4, $image_5]));

$structure_description = $structure_data['description'] ?? $structure_data['short_description'] ?? '';
$structure_email       = $structure_data['email'] ?? $structure_data['email_address'] ?? '';
$structure_phone       = $structure_data['phone'] ?? $structure_data['telephone'] ?? $structure_data['phone_number'] ?? '';
$structure_whatsapp    = $structure_data['whatsapp'] ?? $structure_data['whatsapp_number'] ?? $structure_phone;
$structure_address     = $structure_data['address'] ?? $structure_data['street'] ?? '';
$structure_city        = $structure_data['city'] ?? $structure_data['town'] ?? '';
$structure_zip         = $structure_data['zip'] ?? $structure_data['postal_code'] ?? '';
$structure_country     = $structure_data['country'] ?? '';
$check_in              = $structure_data['check_in'] ?? $structure_data['checkin'] ?? 'After 14:00';
$check_out             = $structure_data['check_out'] ?? $structure_data['checkout'] ?? 'Until 10:00';
$cancellation_policy   = $structure_data['cancellation_policy'] ?? 'Cancellation terms are shown during the booking flow.';
$arrival_info          = $structure_data['arrival_info'] ?? 'Please share your estimated arrival time with the property before check-in.';
$parking_info          = $structure_data['parking'] ?? 'Parking information is available from the property.';
$transfer_info         = $structure_data['transfer'] ?? 'Transfer can be requested directly from the property.';

$address_parts = array_filter(array_map('trim', [$structure_address, $structure_zip . ' ' . $structure_city, $structure_country]));
$full_address = trim(implode("\n", $address_parts));
$map_query = $full_address !== '' ? $full_address : ($structure_name ?: $site_url_page);
$map_embed = $map_query !== '' ? 'https://www.google.com/maps?q=' . rawurlencode($map_query) . '&output=embed' : '';
$map_link = $gmap_link ?: ($map_query !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($map_query) : '');
$phone_href = preg_replace('/[^0-9+]/', '', $structure_phone);
$whatsapp_href = preg_replace('/[^0-9]/', '', $structure_whatsapp);

$site_home_url = $structure_data['website'] ?? home_url('/');
$menu_links = [];
if (!empty($structure_data)) {
    foreach ($structure_data as $key => $menu) {
        if (strpos($key, 'menu') !== false) {
            $menu_item = json_decode($menu, true);
            if (!empty($menu_item['name_text']) && !empty($menu_item['name_link'])) {
                $menu_links[] = [
                    'label' => $menu_item['name_text'],
                    'url'   => $menu_item['name_link'],
                ];
            }
        }
    }
}
if (!empty($manage_page_url)) {
    $menu_links[] = [
        'label' => syncbooking_custom_translate('Manage Booking'),
        'url'   => $manage_page_url,
        'class' => 'sbtw-manage-link',
    ];
}

$amenity_source = json_decode($amenities, true);
if (!is_array($amenity_source)) {
    $amenity_source = json_decode($rooms_amenities, true);
}
$amenity_labels = [];
if (is_array($amenity_source)) {
    foreach ($amenity_source as $amenity) {
        if (is_array($amenity)) {
            $label = $amenity['name'] ?? $amenity['title'] ?? $amenity['label'] ?? reset($amenity);
        } else {
            $label = $amenity;
        }
        $label = trim((string) $label);
        if ($label !== '') {
            $amenity_labels[] = $label;
        }
        if (count($amenity_labels) >= 8) {
            break;
        }
    }
}
?>
<body class="sbtw sbk-page body-contrast-primary" data-page="booking" data-base="../">

  <!-- ===== Header (theme01) ===== -->
  <header id="hdr" class="sbtw-scrolled">
    <a class="sbtw-logo" href="<?php echo esc_url($site_home_url); ?>">
      <?php if (!empty($logo_link)) : ?>
        <img src="<?php echo esc_url($logo_link); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy">
      <?php else : ?>
        <span class="sbtw-logo-text"><?php echo esc_html($structure_name); ?></span>
      <?php endif; ?>
    </a>
    <nav class="sbtw-main">
      <?php foreach ($menu_links as $menu_link) : ?>
        <a href="<?php echo esc_url($menu_link['url']); ?>" class="<?php echo esc_attr($menu_link['class'] ?? ''); ?>"><?php echo esc_html($menu_link['label']); ?></a>
      <?php endforeach; ?>
    </nav>
    <button class="sbtw-burger" id="burger" type="button" aria-label="<?php echo esc_attr(syncbooking_custom_translate('Menu')); ?>"><span></span><span></span><span></span></button>
  </header>
  <div class="sbtw-drawer" id="drawer">
    <button class="sbtw-close" id="closeDrawer" type="button" aria-label="<?php echo esc_attr(syncbooking_custom_translate('Close')); ?>">&times;</button>
    <?php foreach ($menu_links as $menu_link) : ?>
      <a href="<?php echo esc_url($menu_link['url']); ?>"><?php echo esc_html($menu_link['label']); ?></a>
    <?php endforeach; ?>
  </div>

  <!-- ===== Search bar ===== -->
  <div class="bk-search sbk-search">
    <div class="sbtw-wrap sbk-wrap">
      <form class="bk-bar sbk-bar" onsubmit="return false;">
        <div class="bk-cell bk-caret sbk-cell sbk-caret">
          <label><?php echo esc_html(syncbooking_custom_translate('Structure')); ?></label>
          <select id="structure_ID" name="Structure" required>
            <option value="<?php echo esc_attr($structure_id); ?>"><?php echo esc_html($structure_name); ?></option>
          </select>
        </div>

        <div class="bk-cell bk-dates-cell sbk-cell">
          <label><?php echo esc_html(syncbooking_custom_translate('Dates')); ?></label>
          <div id="dates" class="bk-datewrap sbk-datewrap">
            <input id="range_dates" name="Dates" data-name="Dates" type="text" maxlength="256"
                   placeholder="<?php echo esc_attr(syncbooking_custom_translate('Select Dates')); ?>" required>
          </div>
        </div>

        <div class="bk-cell bk-caret sbk-cell sbk-caret" <?php if (intval($total_rooms) === 1) echo 'style="display:none"'; ?>>
          <label><?php echo esc_html(syncbooking_custom_translate('Number of') . ' ' . $need_str); ?></label>
          <select id="house_number" name="house_number" required>
            <?php for ($i = 1; $i <= 10; $i++) echo '<option value="' . $i . '">' . $i . '</option>'; ?>
          </select>
        </div>

        <div class="bk-cell bk-caret sbk-cell sbk-caret">
          <label><?php echo esc_html(syncbooking_custom_translate('Guests')); ?></label>
          <select id="guests_number" name="Guests" required>
            <?php for ($i = 1; $i <= 10; $i++) echo '<option value="' . $i . '">' . $i . '</option>'; ?>
          </select>
        </div>

        <div class="bk-cell bk-search-btn sbk-cell sbk-search-btn">
          <input type="submit" id="search" value="<?php echo esc_attr(syncbooking_custom_translate('Search')); ?>">
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Structure gallery (opens the glightbox gallery) ===== -->
  <?php if (!empty($gallery_images)) : ?>
  <div class="bk-gallery-sec sbk-gallery-sec">
    <div class="sbtw-wrap sbk-wrap">
      <a href="#" class="w-inline-block" style="text-decoration:none;display:block;" onclick="mostra('_structure<?php echo esc_js($structure_id); ?>'); return false;">
        <div class="bk-gallery-grid sbk-gallery">
          <?php foreach ($gallery_images as $img) : ?>
            <span><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy"></span>
          <?php endforeach; ?>
          <span class="bk-gallery-allbtn sbk-gallery-all">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="16" height="16"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <?php echo esc_html(syncbooking_custom_translate('All photos')); ?>
          </span>
        </div>
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- ===== Body: results (remote, injected into #description_box) + sticky support ===== -->
  <div class="bk-page sbk-body">
    <div class="sbtw-wrap sbk-wrap">
      <div class="bk-layout sbk-layout">
        <div class="bk-layout-main sbk-main">
          <section class="bk-section sbk-section">
          <h2 class="bk-h2 sbk-h2"><?php echo esc_html(syncbooking_custom_translate('Select your accommodation')); ?></h2>
          <div id="description_box" class="sbk-results">
            <div class="sbk-results-empty">
              <h3><?php echo esc_html(syncbooking_custom_translate('Select dates and guests')); ?></h3>
              <p><?php echo esc_html(syncbooking_custom_translate('To view available accommodations, please select your Check-In and Check-Out dates, the number of houses required and the number of guests, then click "Search".')); ?></p>
            </div>
          </div>
          </section>
        </div>

        <aside class="bk-layout-side sbk-side">
          <div id="filter_left" class="bk-support sbk-support">
            <span class="sbtw-overline sbk-overline"><?php echo esc_html(syncbooking_custom_translate('Customer Support')); ?></span>
            <div class="bk-support-mgr sbk-support-mgr">
              <div class="bk-support-ava sbk-support-ava"><?php echo esc_html(mb_strtoupper(mb_substr($structure_name !== '' ? $structure_name : 'S', 0, 1))); ?></div>
              <div><b><?php echo esc_html(syncbooking_custom_translate('Manager')); ?></b><small><?php echo esc_html($structure_name); ?></small></div>
            </div>
            <p><?php echo esc_html(syncbooking_custom_translate('For any information regarding the booking, please contact the property directly at the phone number provided. You will receive an email after booking.')); ?></p>
            <?php if (!empty($structure_phone)) : ?>
              <div class="bk-support-contact sbk-support-contact">
                <a class="bk-support-phone sbk-support-phone" href="tel:<?php echo esc_attr($phone_href); ?>">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 4h4l2 5-3 2a12 12 0 005 5l2-3 5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>
                  <?php echo esc_html($structure_phone); ?>
                </a>
                <?php if (!empty($whatsapp_href)) : ?>
                  <a class="bk-support-wa sbk-support-wa" href="https://wa.me/<?php echo esc_attr($whatsapp_href); ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.32 4.97L2 22l5.25-1.38a9.9 9.9 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm0 18.13h-.01a8.2 8.2 0 01-4.18-1.15l-.3-.18-3.11.82.83-3.04-.2-.31a8.2 8.2 0 01-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.42a8.18 8.18 0 012.41 5.82c0 4.54-3.69 8.23-8.23 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.13-.14.17-.25.25-.41.08-.16.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43-.14 0-.31-.01-.47-.01-.16 0-.43.06-.65.31-.22.25-.86.84-.86 2.05 0 1.21.88 2.38 1 2.54.12.16 1.73 2.64 4.19 3.7.59.25 1.04.4 1.4.51.59.19 1.12.16 1.54.1.47-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28z"/></svg>
                  </a>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </aside>
      </div>
    </div>
  </div>

  <!-- ===== Location, comfort and information ===== -->
  <div class="sbk-info">
    <div class="sbtw-wrap sbk-wrap">
      <section class="bk-section sbk-section">
        <h2 class="bk-h2 sbk-h2"><?php echo esc_html(syncbooking_custom_translate('Location & Arrival')); ?></h2>
        <div class="bk-loc sbk-loc">
          <div>
            <?php if (!empty($map_embed)) : ?>
              <iframe class="bk-map sbk-map" src="<?php echo esc_url($map_embed); ?>" title="<?php echo esc_attr($structure_name); ?>" loading="lazy"></iframe>
            <?php endif; ?>
            <div class="bk-addr sbk-addr">
              <b><?php echo esc_html($structure_name); ?></b>
              <?php if (!empty($full_address)) : ?><p><?php echo nl2br(esc_html($full_address)); ?></p><?php endif; ?>
              <?php if (!empty($structure_phone)) : ?><a href="tel:<?php echo esc_attr($phone_href); ?>"><?php echo esc_html($structure_phone); ?></a><?php endif; ?>
              <?php if (!empty($structure_email)) : ?><a href="mailto:<?php echo esc_attr($structure_email); ?>"><?php echo esc_html($structure_email); ?></a><?php endif; ?>
              <?php if (!empty($map_link)) : ?><a href="<?php echo esc_url($map_link); ?>" target="_blank" rel="noopener"><?php echo esc_html(syncbooking_custom_translate('Open directions')); ?></a><?php endif; ?>
            </div>
          </div>
          <div class="bk-dist sbk-dist">
            <div class="bk-dist-item sbk-dist-item"><b><?php echo esc_html(syncbooking_custom_translate('Arrival')); ?></b><p><?php echo esc_html($arrival_info); ?></p></div>
            <div class="bk-dist-item sbk-dist-item"><b><?php echo esc_html(syncbooking_custom_translate('Parking')); ?></b><p><?php echo esc_html($parking_info); ?></p></div>
            <div class="bk-dist-item sbk-dist-item"><b><?php echo esc_html(syncbooking_custom_translate('Transfer')); ?></b><p><?php echo esc_html($transfer_info); ?></p></div>
          </div>
        </div>
      </section>

      <?php if (!empty($amenity_labels)) : ?>
      <section class="bk-section sbk-section">
        <h2 class="bk-h2 sbk-h2"><?php echo esc_html(syncbooking_custom_translate('Comfort')); ?></h2>
        <div class="bk-amen-grid sbk-amen-grid">
          <?php foreach ($amenity_labels as $label) : ?>
            <div class="bk-amen-item sbk-amen-item"><span><?php echo esc_html($label); ?></span></div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <section class="bk-section sbk-section">
        <h2 class="bk-h2 sbk-h2"><?php echo esc_html(syncbooking_custom_translate('Good to know')); ?></h2>
        <p class="bk-lead sbk-lead"><?php echo esc_html($structure_description !== '' ? $structure_description : syncbooking_custom_translate('Useful information for a smooth arrival and a comfortable stay.')); ?></p>
        <div class="bk-gtk sbk-gtk">
          <div>
            <div class="bk-inout sbk-inout">
              <div><b><?php echo esc_html(syncbooking_custom_translate('Check-in')); ?></b><p><?php echo esc_html($check_in); ?></p></div>
              <div><b><?php echo esc_html(syncbooking_custom_translate('Check-out')); ?></b><p><?php echo esc_html($check_out); ?></p></div>
            </div>
            <div class="bk-sub sbk-sub"><?php echo esc_html(syncbooking_custom_translate('At the arrival')); ?></div>
            <p class="bk-txt sbk-txt"><?php echo esc_html($arrival_info); ?></p>
          </div>
          <div class="bk-policy sbk-policy">
            <b><?php echo esc_html(syncbooking_custom_translate('Cancellation policy')); ?></b>
            <p><?php echo esc_html($cancellation_policy); ?></p>
          </div>
        </div>
      </section>

      <section class="bk-section sbk-section">
        <h2 class="bk-h2 sbk-h2"><?php echo esc_html(syncbooking_custom_translate('Services & Offers')); ?></h2>
        <p class="bk-lead sbk-lead"><?php echo esc_html(syncbooking_custom_translate('Contact the property to add extra services or tailor your stay.')); ?></p>
        <div class="bk-offers sbk-offers">
          <div class="bk-offer sbk-offer">
            <?php if (!empty($gallery_images[0])) : ?><img src="<?php echo esc_url($gallery_images[0]); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy"><?php endif; ?>
            <div class="bk-offer-body sbk-offer-body">
              <h3><?php echo esc_html(syncbooking_custom_translate('Direct support')); ?></h3>
              <p><?php echo esc_html(syncbooking_custom_translate('Ask the property for services, arrival details and special requests before booking.')); ?></p>
            </div>
          </div>
          <div class="bk-offer sbk-offer">
            <?php if (!empty($gallery_images[1])) : ?><img src="<?php echo esc_url($gallery_images[1]); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy"><?php endif; ?>
            <div class="bk-offer-body sbk-offer-body">
              <h3><?php echo esc_html(syncbooking_custom_translate('Best conditions')); ?></h3>
              <p><?php echo esc_html(syncbooking_custom_translate('Book directly from the website and complete the reservation through SyncBooking.')); ?></p>
            </div>
          </div>
          <div class="bk-offer sbk-offer">
            <?php if (!empty($gallery_images[2])) : ?><img src="<?php echo esc_url($gallery_images[2]); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy"><?php endif; ?>
            <div class="bk-offer-body sbk-offer-body">
              <h3><?php echo esc_html(syncbooking_custom_translate('Flexible stay')); ?></h3>
              <p><?php echo esc_html(syncbooking_custom_translate('Select dates and guests to view the available accommodations and rates.')); ?></p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>

  <!-- ===== Footer (theme01) ===== -->
  <footer data-screen-label="Footer">
    <div class="sbtw-wrap">
      <div class="sbtw-foot-grid">
        <div class="sbtw-foot-logo">
          <a class="sbtw-logo" href="<?php echo esc_url($site_home_url); ?>">
            <?php if (!empty($logo_link)) : ?><img src="<?php echo esc_url($logo_link); ?>" alt="<?php echo esc_attr($structure_name); ?>" loading="lazy"><?php endif; ?>
          </a>
        </div>
        <div>
          <h4><?php echo esc_html($structure_name); ?></h4>
          <?php if (!empty($full_address)) : ?><p><?php echo nl2br(esc_html($full_address)); ?></p><?php endif; ?>
        </div>
        <div>
          <h4><?php echo esc_html(syncbooking_custom_translate('Contacts')); ?></h4>
          <p>
            <?php if (!empty($structure_phone)) : ?><a href="tel:<?php echo esc_attr($phone_href); ?>"><?php echo esc_html($structure_phone); ?></a><br><?php endif; ?>
            <?php if (!empty($structure_email)) : ?><a href="mailto:<?php echo esc_attr($structure_email); ?>"><?php echo esc_html($structure_email); ?></a><?php endif; ?>
          </p>
        </div>
        <div>
          <h4><?php echo esc_html(syncbooking_custom_translate('Stay in touch')); ?></h4>
          <div class="sbtw-socials">
            <?php if (!empty($whatsapp_href)) : ?><a href="https://wa.me/<?php echo esc_attr($whatsapp_href); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2Zm5.6 14.2c-.2.6-1.2 1.2-1.7 1.2-.4 0-1 .1-3.1-.8-2.6-1.1-4.3-3.8-4.4-4-.1-.2-1-1.4-1-2.6 0-1.2.6-1.8.9-2 .2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.2.1.4.1.5-.1l.7-.9c.2-.2.4-.2.6-.1l1.9.9c.2.1.4.2.4.3.1.2.1.6 0 1Z"/></svg></a><?php endif; ?>
            <?php if (!empty($facebook_link)) : ?><a href="<?php echo esc_url($facebook_link); ?>" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8.5V7c0-.8.2-1.2 1.3-1.2H17V3h-2.5C11.6 3 11 4.7 11 6.7V8.5H9V12h2v9h3v-9h2.4l.4-3.5H14Z"/></svg></a><?php endif; ?>
            <?php if (!empty($instagram_link)) : ?><a href="<?php echo esc_url($instagram_link); ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 1.2 0 1.8.3 2.2.4.6.2 1 .4 1.4.9.5.4.7.8.9 1.4.1.4.4 1 .4 2.2.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c0 1.2-.3 1.8-.4 2.2-.2.6-.4 1-.9 1.4-.4.5-.8.7-1.4.9-.4.1-1 .4-2.2.4-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-1.2 0-1.8-.3-2.2-.4-.6-.2-1-.4-1.4-.9-.5-.4-.7-.8-.9-1.4-.1-.4-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c0-1.2.3-1.8.4-2.2.2-.6.4-1 .9-1.4.4-.5.8-.7 1.4-.9.4-.1 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 3.2A6.6 6.6 0 1 0 18.6 12 6.6 6.6 0 0 0 12 5.4Zm0 10.9A4.3 4.3 0 1 1 16.3 12 4.3 4.3 0 0 1 12 16.3Zm6.8-11.2a1.5 1.5 0 1 1-1.5-1.5 1.5 1.5 0 0 1 1.5 1.5Z"/></svg></a><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="sbtw-legal">
        <span>&copy; <?php echo esc_html(date('Y')); ?> <?php echo esc_html($structure_name); ?></span>
        <span><?php if ( get_option('syncbooking_show_credit', 0) == 1 ) : ?><a href="https://syncbooking.com" target="_blank" rel="noopener">Powered by SyncBooking</a><?php endif; ?></span>
      </div>
    </div>
  </footer>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var drawer = document.getElementById('drawer');
    var burger = document.getElementById('burger');
    var close = document.getElementById('closeDrawer');
    if (!drawer || !burger || !close) return;
    burger.addEventListener('click', function () { drawer.classList.add('sbtw-open'); document.body.classList.add('sbtw-menu-open'); });
    close.addEventListener('click', function () { drawer.classList.remove('sbtw-open'); document.body.classList.remove('sbtw-menu-open'); });
  });
  </script>

  <?php if (function_exists('syncbooking_print_footer_assets')) syncbooking_print_footer_assets(); ?>
</body>
