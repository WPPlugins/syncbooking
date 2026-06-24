<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
/**
 * Booking page — replica 1:1 del mockup theme01 plugin-booking.html (v6.0).
 * Pagina UNICA self-contained. L'header/footer/lightbox/totop e le interazioni
 * sono iniettati da site.js (l'originale del tema). I contenuti arrivano dall'API
 * esterna in JSON (nessun HTML dall'API) e vengono renderizzati QUI in PHP.
 * Solo testi/URL foto sono dinamici.
 */
include syncbooking_PLUGIN_DIR . 'php/theme-sync/functions/common_functions.php';

/* ---- URL asset scaricati (site.css / site.js) con fallback al bundle ---- */
$sb_css_base = syncbooking_PLUGIN_URL . 'php/theme-sync/css/';
$sb_site_css = (class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.css') : '') ?: ($sb_css_base . 'theme01-site.css');
$sb_site_js  = (class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.js')  : '') ?: (syncbooking_PLUGIN_URL . 'php/theme-sync/js/theme01-site.js');

/* ---- Galleria struttura: definita dopo aver letto $st (vedi sotto) ---- */

/* ====================================================================
 *  API esterna: ritorna SOLO JSON, qui lo renderizziamo in HTML.
 *  Params: arrival/departure = timestamp UTC (mezzanotte), accommodation = id.
 * ==================================================================== */
if (!function_exists('syncbooking_booking_api')) {
    function syncbooking_booking_api($structure_id, $lang = 'en') {
        $to_ts = function ($d) {
            $p = explode('/', trim((string)$d));
            if (count($p) !== 3) return 0;
            $y = (int)$p[2]; if ($y < 100) $y += 2000;
            return gmmktime(0, 0, 0, (int)$p[1], (int)$p[0], $y);
        };
        $arr = isset($_GET['syncbooking_arrive']) ? $to_ts(wp_unslash($_GET['syncbooking_arrive'])) : strtotime('today midnight');
        $dep = isset($_GET['syncbooking_depart']) ? $to_ts(wp_unslash($_GET['syncbooking_depart'])) : strtotime('tomorrow midnight');
        if (!$arr || !$dep) return null;
        $resp = wp_remote_post('https://booking.syncbooking.com/api-search', [
            'timeout' => 20,
            'body'    => [
                'arrival'       => $arr,
                'departure'     => $dep,
                'accommodation' => $structure_id,
                'lang'          => $lang,
                'houses'        => intval($_GET['syncbooking_houses'] ?? $_GET['house_number'] ?? 1),
                'guests'        => intval($_GET['syncbooking_guests'] ?? $_GET['Guests'] ?? 1),
            ],
        ]);
        if (is_wp_error($resp)) return null;
        $j = json_decode(wp_remote_retrieve_body($resp), true);
        return is_array($j) ? $j : null;
    }
}
$sb_page_lang = get_post_meta(get_queried_object_id(), '_syncbooking_lang', true);
if (!$sb_page_lang) { $sb_page_lang = 'en'; }
$api   = syncbooking_booking_api($structure_id, $sb_page_lang);
$st    = $api['structure']           ?? [];
$pd    = $api['page_data']           ?? [];
$av    = $api['availability']        ?? [];
$dict  = $api['services_dictionary'] ?? [];
$rooms = $av['available_rooms']      ?? [];

/* ---- Galleria struttura dal JSON (fallback: opzioni) ---- */
$sb_gallery = (!empty($st['general_gallery']) && is_array($st['general_gallery']))
    ? array_values($st['general_gallery'])
    : array_values(array_filter([$image_1, $image_2, $image_3, $image_4, $image_5]));

/* ---- Dati checkout (dal JSON) ---- */
$wp_pid     = $api['checkout']['wp_product_id'] ?? 25;
$req_houses = intval($av['requested_houses'] ?? 1);

/* helper icona servizio dal dizionario */
$svc_svg = function ($id) use ($dict) { return $dict[$id]['svg']   ?? ''; };
$svc_ttl = function ($id) use ($dict) { return $dict[$id]['title'] ?? ''; };

/* stella SVG (identica al mockup) */
$sb_star = '<svg viewBox="0 0 24 24"><path d="M12 2l2.9 6.3 6.9.7-5.1 4.6 1.4 6.8L12 17.8 5.9 20.4l1.4-6.8L2.2 9l6.9-.7z"/></svg>';

/* mappa regole "good to know" (codici -> testo) */
$rule_map = [
    'companion_recommended' => 'Companion recommended.',
    'no_companion_needed'   => 'No companion needed.',
    'pets_not_welcome'      => 'Pets not welcome.',
    'pets_welcome'          => 'Pets welcome.',
    'no_smoking_inside'     => 'No smoking inside.',
    'smoking_allowed'       => 'Smoking allowed.',
    'refund_180d'           => 'Free cancellation up to 180 days before arrival.',
];
$rule = function ($k) use ($rule_map) { return $rule_map[$k] ?? ucfirst(str_replace('_', ' ', (string)$k)) . '.'; };

/* dati per la modale (offerte + comfort), costruiti dal JSON */
$modal_data = [];
$offers = $pd['services_offers']['items'] ?? [];
foreach ($offers as $of) {
    $modal_data['offer' . ($of['number'] ?? $of['key'] ?? '')] = [
        'sub'   => $pd['services_offers']['title'] ?? 'Offer',
        'title' => $of['title'] ?? '',
        'img'   => $of['image'] ?? '',
        'html'  => '<p>' . esc_html($of['full_text'] ?? ($of['text'] ?? '')) . '</p>',
        'price' => 'On request', 'note' => '',
    ];
}
$inc = $pd['accommodation_include'] ?? [];
$comfort_html = '';
foreach (($inc['service_ids'] ?? []) as $sid) {
    $t = $svc_ttl($sid); if ($t) $comfort_html .= '<span>' . esc_html($t) . '</span>';
}
$modal_data['comfort'] = [
    'sub' => $inc['title'] ?? 'Accommodation',
    'title' => $inc['button_label'] ?? 'All comfort of the accommodation',
    'html' => '<div class="bk-modal-cols"><div class="bk-modal-cat">' . $comfort_html . '</div></div>',
];

$structure_disp = $st['name'] ?? $structure_name;
$loc = $pd['location_arrival'] ?? [];
$sur = $pd['surroundings'] ?? [];
$gtk = $pd['good_to_know'] ?? [];
$sup_phone = $st['contact']['phone_number'] ?? '';
$sup_wa    = preg_replace('/[^0-9]/', '', $sup_phone);

/* ---- Config per site.js: header/footer/menu/footer dinamici dal JSON struttura.
        site.js legge window.SBTW_CONFIG PRIMA di costruire la chrome. ---- */
/* Solo EN per ora (multilingua disattivata su richiesta) */
$sb_langs_cfg = array( array('code' => 'EN', 'name' => 'English', 'href' => '#') );

$sbtw_config = null;
if (!empty($st)) {
    $addr  = $st['address'] ?? [];
    $brand = $st['brand'] ?? [];
    $nav = [];
    foreach (($st['menu'] ?? []) as $m) {
        if (!empty($m['name_text']) && !empty($m['name_link'])) {
            $nav[] = ['type' => 'link', 'label' => $m['name_text'], 'href' => $m['name_link']];
        }
    }
    $phones = [];
    if (!empty($st['contact']['phone_number'])) {
        $phones[] = ['label' => 'T. ' . $st['contact']['phone_number'], 'tel' => $st['contact']['phone_number']];
    }
    $clean = function ($v) { return ($v === '#' || $v === null) ? '' : $v; };
    $sbtw_config = [
        'brand' => [
            'name'       => $st['name'] ?? $structure_name,
            'logo'       => $brand['logo_link'] ?? $logo_link,
            'logoFooter' => $brand['logo_link'] ?? $logo_link,
            'bookingUrl' => $booking_page_url ?: ($st['website'] ?? '#'),
        ],
        /* colori: niente più dall'API. Usa la palette del tema (site.css) o quella
           scelta in admin (Site Colors). Vuoto = default del modello tema. */
        'colors' => syncbooking_color_palette(),
        'nav' => $nav,
        'languages' => $sb_langs_cfg,
        'langInlineCount' => 2,
        'footer' => [
            'addressTitle' => $st['name'] ?? '',
            'addressHref'  => $addr['gmap_link'] ?? '#',
            'addressLines' => array_values(array_filter([
                $addr['address'] ?? '',
                trim(($addr['zip_code'] ?? '') . ' ' . ($addr['city'] ?? '')),
                $addr['country'] ?? '',
            ])),
            'contactsTitle' => 'Contacts',
            'phones'        => $phones,
            'email'         => $st['contact']['email'] ?? '',
            'socialTitle'   => 'Stay in touch',
            'whatsapp'      => $sup_wa ? ('https://wa.me/' . $sup_wa) : '',
            'facebook'      => $clean($st['social']['facebook_link'] ?? ''),
            'instagram'     => $clean($st['social']['instagram_link'] ?? ''),
            'legal'         => '© ' . date('Y') . ' ' . ($st['name'] ?? ''),
            'privacyLabel'  => 'Privacy Policy', 'privacyHref' => '#',
            'poweredLabel'  => 'Powered by SyncBooking', 'poweredHref' => 'https://syncbooking.com',
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1" />
<title><?php echo esc_html('Booking – ' . $structure_disp); ?></title>
<?php $fav = $st['brand']['logo_link'] ?? $logo_link; if (!empty($fav)) : ?><link rel="icon" href="<?php echo esc_url($fav); ?>" /><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="<?php echo esc_url($sb_site_css); ?>" />
<link rel="stylesheet" href="<?php echo esc_url($sb_css_base . 'booking-bk.css'); ?>?v=<?php echo esc_attr(syncbooking_PLUGIN_VERSION); ?>" />
<?php $sb_color_css = function_exists('syncbooking_color_css') ? syncbooking_color_css() : ''; if ($sb_color_css) : ?>
<style id="sbk-colors"><?php echo $sb_color_css; ?></style>
<?php endif; ?>
</head>
<body class="sbtw" data-page="booking">

<!-- ===== FIXED SEARCH BAR ===== -->
<div class="bk-search">
  <div class="sbtw-wrap">
    <form class="bk-bar" method="get" action="<?php echo esc_url($booking_page_url); ?>">
      <div class="bk-cell bk-has-ico">
        <label>Structure</label>
        <select name="Structure"><option><?php echo esc_html($structure_disp); ?></option></select>
        <svg class="bk-ico" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7m0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"/></svg>
      </div>
      <div class="bk-cell bk-has-ico bk-dates-cell">
        <label>Dates</label>
        <button type="button" class="bk-dates-display" id="bkDatesBtn"><span id="bkDatesText">Select your dates</span></button>
        <input type="hidden" name="syncbooking_arrive" id="bkArrive" value="<?php echo esc_attr($_GET['syncbooking_arrive'] ?? ''); ?>" />
        <input type="hidden" name="syncbooking_depart" id="bkDepart" value="<?php echo esc_attr($_GET['syncbooking_depart'] ?? ''); ?>" />
        <svg class="bk-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M3 9h18M8 2.5v4M16 2.5v4"/></svg>
        <div class="bk-dates-pop" id="bkDatesPop" hidden>
          <div class="bk-cal-head">
            <button type="button" class="bk-cal-nav" id="bkCalPrev" aria-label="Previous month">&#8249;</button>
            <div class="bk-cal-months" id="bkCalMonths"></div>
            <button type="button" class="bk-cal-nav" id="bkCalNext" aria-label="Next month">&#8250;</button>
          </div>
          <div class="bk-cal-grids" id="bkCalGrids"></div>
          <div class="bk-cal-foot">
            <span class="bk-cal-summary" id="bkCalSummary">Select your dates</span>
            <button type="button" class="bk-dates-done" id="bkDatesDone">Apply</button>
          </div>
        </div>
      </div>
      <div class="bk-cell bk-has-ico">
        <label>Number of <?php echo esc_html($need_str); ?></label>
        <?php $sel_houses = intval($_GET['syncbooking_houses'] ?? $_GET['house_number'] ?? 0); ?>
        <select name="house_number"><?php for ($i = 1; $i <= max(1, intval($total_rooms)); $i++) echo '<option' . ($sel_houses === $i ? ' selected' : '') . '>' . $i . '</option>'; ?></select>
        <svg class="bk-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 11l9-7 9 7M5 10v9h14v-9M10 19v-5h4v5"/></svg>
      </div>
      <div class="bk-cell bk-has-ico">
        <label>Guests</label>
        <?php $sel_guests = intval($_GET['syncbooking_guests'] ?? $_GET['Guests'] ?? 0); ?>
        <select name="Guests"><?php for ($i = 1; $i <= 10; $i++) echo '<option' . ($sel_guests === $i ? ' selected' : '') . '>' . $i . '</option>'; ?></select>
        <svg class="bk-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/></svg>
      </div>
      <div class="bk-cell bk-search-btn"><button type="submit">Search &#8594;</button></div>
    </form>
  </div>
</div>

<!-- ===== STRUCTURE GALLERY ===== -->
<?php if (!empty($sb_gallery)) : ?>
<div class="bk-gallery-sec">
  <div class="sbtw-wrap">
    <div class="bk-gallery-grid">
      <?php foreach (array_slice($sb_gallery, 0, 5) as $i => $img) : ?>
      <a <?php echo $i === 0 ? 'data-lightbox-group ' : ''; ?>href="#"><img data-lightbox data-full="<?php echo esc_url($img); ?>" src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($structure_disp); ?>" /></a>
      <?php endforeach; ?>
      <?php foreach (array_slice($sb_gallery, 5) as $img) : ?><img data-lightbox data-full="<?php echo esc_url($img); ?>" alt="" style="display:none" /><?php endforeach; ?>
      <button class="bk-gallery-allbtn" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>All photos</button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php $has_search = !empty($_GET['syncbooking_arrive']); $bk_empty = ( ! $has_search || empty($rooms) ); ?>
<div class="bk-page" id="bk-page" data-empty="<?php echo $bk_empty ? '1' : '0'; ?>" data-presearch="<?php echo $has_search ? '0' : '1'; ?>">
  <div class="sbtw-wrap">
    <div class="bk-layout">
      <div class="bk-layout-main">

    <!-- ===== SELECT ACCOMMODATION ===== -->
    <section class="bk-section">
          <h2 class="bk-h2" id="bk-rooms-title"><?php echo ! $has_search ? 'Choose your dates' : ( empty($rooms) ? 'No accommodation available' : 'Select your accommodation' ); ?></h2>
          <div id="bk-rooms">
          <?php if (!empty($rooms)) : foreach ($rooms as $r) :
            $r_svgs   = array_slice($r['services'] ?? [], 0, 5);
            $r_ptot   = ($r['price']['total_formatted'] ?? '') . '€';
            $r_pnig   = number_format((float)($r['price']['per_night'] ?? 0), 2, ',', '.') . '€/night';
            $r_photos = (!empty($r['photos']) && is_array($r['photos'])) ? $r['photos'] : array_values(array_filter([$r['first_photo'] ?? '']));
            $sp       = $r['select_payload'] ?? [];
          ?>
          <div class="bk-room">
        <div class="bk-room-media">
          <img data-lightbox data-full="<?php echo esc_url($r_photos[0] ?? ''); ?>" src="<?php echo esc_url($r_photos[0] ?? ''); ?>" alt="<?php echo esc_attr($r['title'] ?? ''); ?>" />
          <?php foreach (array_slice($r_photos, 1) as $ph) : ?><img data-lightbox data-full="<?php echo esc_url($ph); ?>" alt="" style="display:none" /><?php endforeach; ?>
          <button class="bk-room-allphotos" type="button">All Photos</button>
        </div>
        <div class="bk-room-body">
          <h3 style="font-size:24px;color:var(--ink);"><?php echo esc_html($r['title'] ?? ''); ?></h3>
          <div class="bk-stars"><?php echo str_repeat($sb_star, 5); ?></div>
          <p class="bk-room-desc"><?php echo nl2br(esc_html($r['description'] ?? '')); ?></p>
          <div class="bk-amen-row">
            <?php foreach ($r_svgs as $sid) echo $svc_svg($sid); ?>
            <span class="bk-showall" data-modal="comfort">Show all Services</span>
          </div>
          <div class="bk-room-pay">
            <div class="bk-pay-top">
              <div class="bk-pay-label"><span class="bk-radio"></span>Accommodation</div>
              <div class="bk-price"><b><?php echo esc_html($r_ptot); ?></b><small><?php echo esc_html($r_pnig); ?></small></div>
            </div>
            <a class="bk-select-btn" href="#" data-room-id="<?php echo esc_attr($sp['room_id'] ?? $r['room_id'] ?? ''); ?>" data-price="<?php echo esc_attr($sp['price'] ?? ($r['price']['total'] ?? '')); ?>" data-pay="<?php echo esc_attr($sp['payment_inadvance_percent'] ?? 100); ?>">Select offer</a>
            <p class="bk-pay-note"><?php echo esc_html($r['stay']['room_info'] ?? ''); ?></p>
          </div>
        </div>
          </div>
          <?php endforeach; else : ?>
          <p class="bk-lead"><?php echo ! $has_search ? 'Please select your dates above to see the available units.' : 'No accommodation available for the selected dates.'; ?></p>
          <?php endif; ?>
          </div>
    </section>

    <div id="bk-extra">
    <!-- ===== ALL ACCOMMODATION INCLUDE ===== -->
    <?php if (!empty($inc['service_ids'])) : ?>
    <section class="bk-section">
      <h2 class="bk-h2"><?php echo esc_html($inc['title'] ?? 'All accommodation include'); ?></h2>
      <div class="bk-amen-grid">
        <?php foreach (array_slice($inc['service_ids'], 0, intval($inc['max_items'] ?? 12)) as $sid) : ?>
        <div class="bk-amen-item"><?php echo $svc_svg($sid); ?><span><?php echo esc_html($svc_ttl($sid)); ?></span></div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="sbtw-btn sbtw-btn--ghost" data-modal="comfort" style="border-color:var(--header-red);color:var(--header-red);background:none;cursor:pointer;"><?php echo esc_html($inc['button_label'] ?? 'All comfort of the accommodation'); ?></button>
    </section>
    <?php endif; ?>

    <!-- ===== LOCATION & ARRIVAL ===== -->
    <?php if (!empty($loc)) : $tr = $loc['transport'] ?? []; ?>
    <section class="bk-section">
      <h2 class="bk-h2"><?php echo esc_html($loc['title'] ?? 'Location & Arrival'); ?></h2>
      <div class="bk-loc">
        <div>
          <?php echo wp_kses($loc['map_embed'] ?? '', ['iframe' => ['src'=>1,'width'=>1,'height'=>1,'style'=>1,'class'=>1,'allowfullscreen'=>1,'loading'=>1,'referrerpolicy'=>1,'title'=>1]]); ?>
          <div class="bk-addr">
            <b><?php echo esc_html($loc['name'] ?? $structure_disp); ?></b>
            <p><?php echo implode('<br/>', array_map('esc_html', $loc['address_lines'] ?? [])); ?></p>
            <?php if (!empty($loc['phone_number'])) : ?><a href="tel:<?php echo esc_attr($loc['phone_number']); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 4h4l2 5-3 2a12 12 0 005 5l2-3 5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg><?php echo esc_html($loc['phone_number']); ?></a><?php endif; ?>
            <?php if (!empty($loc['email_to_show'])) : ?><a href="mailto:<?php echo esc_attr($loc['email_to_show']); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg><?php echo esc_html($loc['email_to_show']); ?></a><?php endif; ?>
          </div>
        </div>
        <div class="bk-dist">
          <?php
          $train_svg  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 21V5a2 2 0 012-2h9a2 2 0 012 2v16M4 21h16M9 9h4M9 13h4"/></svg>';
          $plane_svg  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16l-9-3V5a1.5 1.5 0 00-3 0v8l-6 2v2l6-1.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L12 19v-3.5l9 2z"/></svg>';
          $info_svg   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>';
          $park_svg   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M9 16V8h4a2.5 2.5 0 010 5H9"/></svg>';
          $car_svg    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 17h12M4 17a2 2 0 01-2-2v-1a3 3 0 013-3l1.8-3.6A1.5 1.5 0 017 6.5h7a1.5 1.5 0 011.3.8L18 11h2a3 3 0 013 3v1a2 2 0 01-2 2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>';
          $dist_item = function ($svg, $b, $p) {
              if ($b === '' && $p === '') return;
              echo '<div class="bk-dist-item">' . $svg . '<div><b>' . esc_html($b) . '</b><p>' . esc_html($p) . '</p></div></div>';
          };
          foreach ([['first_train', $train_svg], ['first_airport', $plane_svg], ['second_airport', $plane_svg], ['third_airport', $plane_svg]] as $t) {
              $node = $tr[$t[0]] ?? null;
              if (is_array($node) && !empty($node['visible']) && !empty($node['name'])) $dist_item($t[1], $node['name'], $node['distance'] ?? '');
          }
          if (!empty($loc['how_to_reach_us'])) $dist_item($info_svg, 'How to reach us', $loc['how_to_reach_us']);
          if (!empty($loc['parking']))         $dist_item($park_svg, 'Parking', $loc['parking']);
          if (!empty($loc['transfer']))        $dist_item($car_svg, 'Transfer', $loc['transfer']);
          ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ===== SURROUNDINGS / HOST ===== -->
    <?php if (!empty($sur)) : ?>
    <section class="bk-section">
      <h2 class="bk-h2"><?php echo esc_html($sur['title'] ?? 'Surroundings'); ?></h2>
      <div class="bk-host">
        <div class="bk-host-card">
          <?php if (!empty($sur['manager_photo'])) : ?><img src="<?php echo esc_url($sur['manager_photo']); ?>" alt="<?php echo esc_attr($sur['manager_name'] ?? 'Host'); ?>" /><?php endif; ?>
          <div>
            <p><?php echo esc_html($sur['manager_tip'] ?? ''); ?></p>
            <div class="bk-host-name"><?php echo esc_html($sur['manager_name'] ?? ''); ?></div>
            <div class="bk-host-sugg">
              <b>Suggestion</b>
              <p style="color:var(--muted);font-size:14.5px;line-height:1.7;"><?php echo esc_html($sur['manager_suggestion'] ?? ''); ?></p>
            </div>
          </div>
        </div>
        <?php if (!empty($sur['nearby'])) : ?>
        <div class="bk-nearby">
          <b>Nearby</b>
          <?php foreach ($sur['nearby'] as $nb) : ?>
          <div class="bk-time"><span><?php echo esc_html($nb['name'] ?? ''); ?></span><span><?php echo esc_html($nb['distance_raw'] ?? ($nb['distance'] ?? '')); ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- ===== GOOD TO KNOW ===== -->
    <?php if (!empty($gtk)) : $ar = $gtk['arrival'] ?? []; $ru = $gtk['rules'] ?? []; ?>
    <section class="bk-section">
      <h2 class="bk-h2"><?php echo esc_html($gtk['title'] ?? 'Good to know'); ?></h2>
      <?php if (!empty($gtk['intro'])) : ?><p class="bk-lead"><?php echo esc_html($gtk['intro']); ?></p><?php endif; ?>
      <div class="bk-gtk">
        <div>
          <div class="bk-inout">
            <div><b>Check-in</b><p><?php echo esc_html($gtk['checkin']['label'] ?? ''); ?></p></div>
            <div><b>Check-out</b><p><?php echo esc_html($gtk['checkout']['label'] ?? ''); ?></p></div>
          </div>
          <?php if (!empty($ar['reception_description'])) : ?><div class="bk-sub">At the arrival</div><p class="bk-txt"><?php echo esc_html($ar['reception_description']); ?></p><?php endif; ?>
          <?php if (!empty($ar['checkin_outside_opening'])) : ?><div class="bk-sub">Arrival outside opening hours</div><p class="bk-txt"><?php echo esc_html($ar['checkin_outside_opening']); ?></p><?php endif; ?>
        </div>
        <div>
          <?php if (!empty($ru['accessibility'])) : ?><div class="bk-mini"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="5" r="2.5"/><path d="M9 8v6h4a3 3 0 013 3v4M9 12a5 5 0 105 5"/></svg><div><b>Accessibility</b><p><?php echo esc_html($rule($ru['accessibility'])); ?></p></div></div><?php endif; ?>
          <?php if (!empty($ru['pets'])) : ?><div class="bk-mini"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M5 19C10 6 11 5 13 5v3l5 2.5v.5a3 3 0 01-3 3h-1.5v7"/></svg><div><b>Pets</b><p><?php echo esc_html($rule($ru['pets'])); ?></p></div></div><?php endif; ?>
          <?php if (!empty($ru['smoking'])) : ?><div class="bk-mini"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 16h14m0 0l5-5M2 16v4h14v-4M19 5l2 2"/></svg><div><b>Smoking</b><p><?php echo esc_html($rule($ru['smoking'])); ?></p></div></div><?php endif; ?>
          <?php if (!empty($ru['cancellation_policy'])) : ?><div class="bk-policy"><b>Cancellation policy</b><p><?php echo esc_html($rule($ru['cancellation_policy'])); ?></p></div><?php endif; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ===== SERVICES & OFFERS ===== -->
    <?php if (!empty($offers)) : ?>
    <section class="bk-section">
      <h2 class="bk-h2"><?php echo esc_html($pd['services_offers']['title'] ?? 'Services & Offers'); ?></h2>
      <?php if (!empty($pd['services_offers']['subtitle'])) : ?><p class="bk-lead"><?php echo esc_html($pd['services_offers']['subtitle']); ?></p><?php endif; ?>
      <div class="bk-offers">
        <?php foreach ($offers as $of) : ?>
        <div class="bk-offer">
          <?php if (!empty($of['image'])) : ?><img data-lightbox src="<?php echo esc_url($of['image']); ?>" alt="<?php echo esc_attr($of['title'] ?? ''); ?>" /><?php endif; ?>
          <div class="bk-offer-body">
            <h3><?php echo esc_html($of['title'] ?? ''); ?></h3>
            <p><?php echo esc_html($of['text'] ?? ''); ?></p>
            <button type="button" class="bk-offer-link" data-modal="offer<?php echo esc_attr($of['number'] ?? $of['key'] ?? ''); ?>">Show details</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

      </div><!-- /bk-extra -->
      </div><!-- /bk-layout-main -->

      <aside class="bk-layout-side" id="bk-side">
        <div class="bk-support">
          <span class="sbtw-overline">Customer Support</span>
          <div class="bk-support-mgr">
            <div class="bk-support-ava"><?php echo esc_html(function_exists('mb_substr') ? mb_substr($structure_disp, 0, 1) : substr($structure_disp, 0, 1)); ?></div>
            <div><b>Manager</b><small><?php echo esc_html($structure_disp); ?></small></div>
          </div>
          <p>"For any information regarding the booking, please contact the property directly at the phone number provided. You will receive an email after booking."</p>
          <div class="bk-support-contact">
            <?php if (!empty($sup_phone)) : ?>
            <a class="bk-support-phone" href="tel:<?php echo esc_attr($sup_phone); ?>">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 4h4l2 5-3 2a12 12 0 005 5l2-3 5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>
              <?php echo esc_html($sup_phone); ?>
            </a>
            <a class="bk-support-wa" href="https://wa.me/<?php echo esc_attr($sup_wa); ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
              <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.32 4.97L2 22l5.25-1.38a9.9 9.9 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm0 18.13h-.01a8.2 8.2 0 01-4.18-1.15l-.3-.18-3.11.82.83-3.04-.2-.31a8.2 8.2 0 01-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.42a8.18 8.18 0 012.41 5.82c0 4.54-3.69 8.23-8.23 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.13-.14.17-.25.25-.41.08-.16.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43-.14 0-.31-.01-.47-.01-.16 0-.43.06-.65.31-.22.25-.86.84-.86 2.05 0 1.21.88 2.38 1 2.54.12.16 1.73 2.64 4.19 3.7.59.25 1.04.4 1.4.51.59.19 1.12.16 1.54.1.47-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28z"/></svg>
            </a>
            <?php endif; ?>
          </div>
        </div>
      </aside>
    </div><!-- /bk-layout -->

  </div>
</div>
<style>#bk-page[data-empty="1"] #bk-extra,#bk-page[data-empty="1"] #bk-side{display:none!important;}#bk-page[data-empty="1"] .bk-layout{grid-template-columns:1fr!important;}</style>

<!-- ===== MODAL ===== -->
<div class="bk-modal" id="bk-modal" hidden>
  <div class="bk-modal-overlay" data-close></div>
  <div class="bk-modal-panel">
    <button class="bk-modal-close" type="button" data-close aria-label="Close">&times;</button>
    <div class="bk-modal-content"></div>
  </div>
</div>

<?php
/* Giorni pieni (sold-out) per il calendario interno: precarico mese corrente + 2 successivi (cache transient). */
$bk_struct = isset($structure_id) ? (string) $structure_id : '';
$bk_full   = array();
if ($bk_struct !== '' && function_exists('syncbooking_unavailable_days')) {
    $y0 = (int) current_time('Y'); $m0 = (int) current_time('n');
    for ($i = 0; $i < 3; $i++) { $mm = $m0 + $i; $yy = $y0; while ($mm > 12) { $mm -= 12; $yy++; } $bk_full = array_merge($bk_full, syncbooking_unavailable_days($bk_struct, $yy, $mm)); }
}
?>
<script>
window.BK_FULL_DAYS = <?php echo wp_json_encode(array_values(array_unique($bk_full))); ?>;
window.BK_AVAIL_URL = <?php echo wp_json_encode(admin_url('admin-ajax.php?action=syncbooking_avail')); ?>;
</script>
<style>
.bk-cal-day.is-full{position:relative;color:#c9b4ae;cursor:not-allowed;text-decoration:line-through;text-decoration-color:var(--green,#8a463f);text-decoration-thickness:1.5px;}
.bk-cal-day.is-full::after{content:"";position:absolute;left:14%;right:14%;top:50%;height:1.5px;background:var(--green,#8a463f);opacity:.55;transform:rotate(-12deg);pointer-events:none;}
.bk-cal-day.is-full:hover{background:transparent;}
</style>

<script>
(function(){
  var MODALS = <?php echo wp_json_encode($modal_data); ?>;
  var root = document.getElementById('bk-modal');
  var content = root.querySelector('.bk-modal-content');
  function open(key){
    var m = MODALS[key]; if(!m) return;
    var html = '';
    if(m.img) html += '<img class="bk-modal-img" src="'+m.img+'" alt="'+(m.title||'')+'" />';
    html += '<div class="bk-modal-body">';
    if(m.sub) html += '<div class="bk-modal-sub">'+m.sub+'</div>';
    html += '<h3>'+(m.title||'')+'</h3>'+(m.html||'');
    if(m.price){
      html += '<div class="bk-modal-foot"><div class="bk-price"><b>'+m.price+'</b><small>'+(m.note||'')+'</small></div></div>';
    }
    html += '</div>';
    content.innerHTML = html;
    root.hidden = false;
    document.body.classList.add('bk-modal-open');
    root.querySelector('.bk-modal-panel').scrollTop = 0;
  }
  function close(){ root.hidden = true; document.body.classList.remove('bk-modal-open'); }
  document.addEventListener('click', function(e){
    var trig = e.target.closest('[data-modal]');
    if(trig){ e.preventDefault(); open(trig.getAttribute('data-modal')); return; }
    if(e.target.closest('[data-close]')) close();
  });
  document.addEventListener('keydown', function(e){ if(e.key==='Escape' && !root.hidden) close(); });

  /* ===== date range calendar picker ===== */
  var dBtn = document.getElementById('bkDatesBtn');
  var dPop = document.getElementById('bkDatesPop');
  var dDone = document.getElementById('bkDatesDone');
  var dText = document.getElementById('bkDatesText');
  var dArrive = document.getElementById('bkArrive');
  var dDepart = document.getElementById('bkDepart');
  var calGrids = document.getElementById('bkCalGrids');
  var calMonths = document.getElementById('bkCalMonths');
  var calSummary = document.getElementById('bkCalSummary');
  var MON = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  var DOW = ['Mo','Tu','We','Th','Fr','Sa','Su'];
  var today = new Date(); today.setHours(0,0,0,0);
  var view = new Date(today.getFullYear(), today.getMonth(), 1);
  var startD = null, endD = null;
  (function initFromInputs(){
    function parse(v){ var p=(v||'').split('/'); if(p.length!==3) return null; var y=+p[2]; if(y<100)y+=2000; return new Date(y,(+p[1])-1,+p[0]); }
    startD = parse(dArrive.value); endD = parse(dDepart.value);
    if(startD&&endD){ dText.innerHTML = fmt(startD)+' → '+fmt(endD); view=new Date(startD.getFullYear(),startD.getMonth(),1); }
  })();
  function iso(d){ return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2); }
  function fmt(d){ return ('0'+d.getDate()).slice(-2)+'/'+('0'+(d.getMonth()+1)).slice(-2)+'/'+String(d.getFullYear()).slice(2); }
  function same(a,b){ return a&&b&&a.getTime()===b.getTime(); }
  function monthsToShow(){ return window.matchMedia('(max-width:900px)').matches ? 1 : 2; }
  /* ===== sold-out / full days (preloaded server-side + proxy for navigation) ===== */
  var fullSet={}, monthState={};
  (function(){ var pre=window.BK_FULL_DAYS; if(pre&&pre.length) for(var i=0;i<pre.length;i++){ var v=String(pre[i]); if(/^\d{4}-\d{2}-\d{2}/.test(v)) fullSet[v.slice(0,10)]=true; } })();
  function ensureMonth(base){
    var au=window.BK_AVAIL_URL; if(!au) return;
    var y=base.getFullYear(), m=base.getMonth(), key=y+'-'+m;
    if(monthState[key]) return; monthState[key]='loading';
    fetch(au+(au.indexOf('?')>=0?'&':'?')+'year='+y+'&month='+(m+1),{credentials:'same-origin'})
      .then(function(r){ return r.ok?r.json():null; })
      .then(function(data){ monthState[key]='done'; var u=(data&&data.unavailable_days)||[], ch=false;
        for(var i=0;i<u.length;i++){ var s=String(u[i]); if(/^\d{4}-\d{2}-\d{2}/.test(s)&&!fullSet[s.slice(0,10)]){ fullSet[s.slice(0,10)]=true; ch=true; } }
        if(ch) render(); })
      .catch(function(){ monthState[key]='error'; });
  }
  function buildMonth(base){
    var y=base.getFullYear(), m=base.getMonth();
    var first=new Date(y,m,1), lead=(first.getDay()+6)%7, days=new Date(y,m+1,0).getDate();
    var html='<div class="bk-cal-grid">';
    for(var i=0;i<7;i++) html+='<div class="bk-cal-dow">'+DOW[i]+'</div>';
    for(var e=0;e<lead;e++) html+='<button type="button" class="bk-cal-day is-empty" disabled></button>';
    for(var d=1;d<=days;d++){
      var cur=new Date(y,m,d), isoCur=iso(cur), cls='bk-cal-day', full=!!fullSet[isoCur], dis=(cur<today)||full;
      if(full) cls+=' is-full';
      if(startD&&endD&&cur>startD&&cur<endD) cls+=' in-range';
      if(same(cur,startD)) cls+=' range-start';
      if(same(cur,endD)) cls+=' range-end';
      html+='<button type="button" class="'+cls+'"'+(dis?' disabled':'')+' data-d="'+isoCur+'">'+d+'</button>';
    }
    return html+'</div>';
  }
  function render(){
    var n=monthsToShow(), gh='', mh='';
    for(var i=0;i<n;i++){ var b=new Date(view.getFullYear(),view.getMonth()+i,1); ensureMonth(b); gh+=buildMonth(b); mh+='<span>'+MON[b.getMonth()]+' '+b.getFullYear()+'</span>'; }
    calGrids.innerHTML=gh; calMonths.innerHTML=mh;
    calSummary.textContent = startD&&endD ? (fmt(startD)+' → '+fmt(endD)+'  ('+Math.round((endD-startD)/864e5)+' nights)') : (startD?'Select check-out':'Select your dates');
  }
  function pick(d){
    if(!startD || (startD&&endD)){ startD=d; endD=null; }
    else if(d<startD){ startD=d; }
    else if(same(d,startD)){ endD=new Date(d.getTime()+864e5); }
    else { endD=d; }
    render();
  }
  function apply(){
    if(!startD) return;
    if(!endD) endD=new Date(startD.getTime()+864e5);
    dText.innerHTML=fmt(startD)+' → '+fmt(endD);
    dArrive.value=fmt(startD); dDepart.value=fmt(endD);
    dPop.hidden=true;
  }
  calGrids.addEventListener('click', function(e){ var b=e.target.closest('.bk-cal-day[data-d]'); if(!b||b.disabled) return; var p=b.getAttribute('data-d').split('-'); pick(new Date(+p[0],+p[1]-1,+p[2])); });
  document.getElementById('bkCalPrev').addEventListener('click', function(){ view=new Date(view.getFullYear(),view.getMonth()-1,1); render(); });
  document.getElementById('bkCalNext').addEventListener('click', function(){ view=new Date(view.getFullYear(),view.getMonth()+1,1); render(); });
  dBtn.addEventListener('click', function(e){ e.stopPropagation(); var h=dPop.hidden; dPop.hidden=!h; if(h){ view=new Date((startD||today).getFullYear(),(startD||today).getMonth(),1); render(); } });
  dPop.addEventListener('click', function(e){ e.stopPropagation(); });
  dDone.addEventListener('click', apply);
  document.addEventListener('click', function(){ dPop.hidden=true; });
  render();

  /* ===== ricerca AJAX (aggiorna solo le stanze, niente reload pagina) ===== */
  var bkForm  = document.querySelector('.bk-bar');
  var bkRooms = document.getElementById('bk-rooms');
  var ACCOMMODATION = <?php echo wp_json_encode((string) $structure_id); ?>;
  var STAR = '<svg viewBox="0 0 24 24"><path d="M12 2l2.9 6.3 6.9.7-5.1 4.6 1.4 6.8L12 17.8 5.9 20.4l1.4-6.8L2.2 9l6.9-.7z"/></svg>';
  function esc(s){ var d=document.createElement('div'); d.textContent=(s==null?'':String(s)); return d.innerHTML; }
  function tsUTC(s){ var p=(s||'').split('/'); if(p.length!==3) return 0; var y=+p[2]; if(y<100) y+=2000; return Math.floor(Date.UTC(y,(+p[1])-1,+p[0])/1000); }
  function money(n){ n=parseFloat(n)||0; return n.toFixed(2).replace('.',','); }
  function renderRooms(data){
    var av = data && data.availability ? (data.availability.available_rooms||[]) : [];
    var dict = (data && data.services_dictionary) || {};
    var pg = document.getElementById('bk-page'); if(pg) pg.setAttribute('data-empty', av.length ? '0' : '1');
    var tt = document.getElementById('bk-rooms-title'); if(tt) tt.textContent = av.length ? 'Select your accommodation' : 'No accommodation available';
    if(!av.length){ bkRooms.innerHTML='<p class="bk-lead">No accommodation available for the selected dates.</p>'; return; }
    bkRooms.innerHTML = av.map(function(r){
      var svcs=(r.services||[]).slice(0,5).map(function(id){ return (dict[id]&&dict[id].svg)||''; }).join('');
      var ptot=((r.price&&r.price.total_formatted)||'')+'€';
      var pnig=money(r.price&&r.price.per_night)+'€/night';
      var photos=(r.photos&&r.photos.length)?r.photos:(r.first_photo?[r.first_photo]:[]);
      var sp=r.select_payload||{};
      var media='<img data-lightbox data-full="'+esc(photos[0]||'')+'" src="'+esc(photos[0]||'')+'" alt="'+esc(r.title)+'" />'+photos.slice(1).map(function(p){return '<img data-lightbox data-full="'+esc(p)+'" alt="" style="display:none" />';}).join('');
      return '<div class="bk-room">'+
        '<div class="bk-room-media">'+media+'<button class="bk-room-allphotos" type="button">All Photos</button></div>'+
        '<div class="bk-room-body">'+
          '<h3 style="font-size:24px;color:var(--ink);">'+esc(r.title)+'</h3>'+
          '<div class="bk-stars">'+STAR+STAR+STAR+STAR+STAR+'</div>'+
          '<p class="bk-room-desc">'+esc(r.description).replace(/\n/g,'<br>')+'</p>'+
          '<div class="bk-amen-row">'+svcs+'<span class="bk-showall" data-modal="comfort">Show all Services</span></div>'+
          '<div class="bk-room-pay"><div class="bk-pay-top"><div class="bk-pay-label"><span class="bk-radio"></span>Accommodation</div>'+
            '<div class="bk-price"><b>'+esc(ptot)+'</b><small>'+esc(pnig)+'</small></div></div>'+
            '<a class="bk-select-btn" href="#" data-room-id="'+esc(sp.room_id||r.room_id||'')+'" data-price="'+esc(sp.price!=null?sp.price:(r.price&&r.price.total))+'" data-pay="'+esc(sp.payment_inadvance_percent!=null?sp.payment_inadvance_percent:100)+'">Select offer</a>'+
            '<p class="bk-pay-note">'+esc(r.stay&&r.stay.room_info)+'</p>'+
          '</div>'+
        '</div>'+
      '</div>';
    }).join('');
  }
  function doSearch(e){
    if(e) e.preventDefault();
    var arrive=dArrive.value, depart=dDepart.value;
    var houses=(bkForm.querySelector('[name=house_number]')||{}).value||1;
    var guests=(bkForm.querySelector('[name=Guests]')||{}).value||1;
    var arr=tsUTC(arrive), dep=tsUTC(depart);
    if(!arr||!dep){ bkForm.submit(); return; }   /* senza date valide: submit normale */
    bkRooms.style.opacity='0.45';
    fetch('https://booking.syncbooking.com/api-search', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:new URLSearchParams({arrival:arr, departure:dep, accommodation:ACCOMMODATION, houses:houses, guests:guests}).toString()})
      .then(function(r){ return r.json(); })
      .then(function(data){
        renderRooms(data);
        bkRooms.style.opacity='';
        try{ var u=new URL(window.location.href);
          u.searchParams.set('syncbooking_arrive',arrive); u.searchParams.set('syncbooking_depart',depart);
          u.searchParams.set('syncbooking_houses',houses); u.searchParams.set('syncbooking_guests',guests);
          history.pushState({},'',u.toString()); }catch(_){}
        var sec=bkRooms.closest('.bk-section'); if(sec) sec.scrollIntoView({behavior:'smooth',block:'start'});
      })
      .catch(function(){ bkForm.submit(); });   /* errore: fallback al reload */
  }
  if(bkForm && bkRooms){ bkForm.addEventListener('submit', doSearch); }

  /* ===== "All Photos" / "All photos" -> apre il lightbox del tema sulla prima foto del gruppo ===== */
  document.addEventListener('click', function(e){
    var b = e.target.closest('.bk-room-allphotos, .bk-gallery-allbtn');
    if(!b) return; e.preventDefault();
    var scope = b.closest('.bk-room-media') || b.closest('.bk-gallery-grid');
    var img = scope ? scope.querySelector('img[data-lightbox]') : null;
    if(img) img.click();   /* il click e' agganciato da site.js (lightbox globale) */
  });

  /* ===== "Select offer" -> redirect al checkout (cart) su booking.syncbooking.com ===== */
  var CHECKOUT = { pid: <?php echo wp_json_encode((string) $wp_pid); ?> };
  document.addEventListener('click', function(e){
    var btn = e.target.closest('.bk-select-btn');
    if(!btn) return; e.preventDefault();
    var roomId = btn.getAttribute('data-room-id');
    var price  = Math.round(parseFloat(btn.getAttribute('data-price')) || 0);
    var pay    = parseFloat(btn.getAttribute('data-pay')) || 100;
    var arr = tsUTC(dArrive.value), dep = tsUTC(dDepart.value);
    if(!arr || !dep){ var dc=document.getElementById('bkDatesBtn'); if(dc) dc.click(); return; }
    if(!roomId || price <= 0) return;
    var topay = Math.round(price * pay / 100);
    window.location.href = 'https://booking.syncbooking.com/cart/?add-to-cart=' + encodeURIComponent(CHECKOUT.pid)
      + '&arrive=' + arr + '&departure=' + dep + '&room_id=' + encodeURIComponent(roomId)
      + '&totalreal=' + price + '&totaltopay=' + topay;
  });
})();
</script>

<?php if (!empty($sbtw_config)) : ?>
<script>window.SBTW_CONFIG = <?php echo wp_json_encode($sbtw_config); ?>;</script>
<?php endif; ?>
<script src="<?php echo esc_url($sb_site_js); ?>"></script>
<script>
/* il logo (header/footer) deve puntare alla home del sito, non a search-and-book/home.html */
(function(){
  var home = <?php echo wp_json_encode(home_url('/')); ?>;
  function fix(){ document.querySelectorAll('#hdr .sbtw-logo, footer .sbtw-logo').forEach(function(a){ a.setAttribute('href', home); }); }
  fix(); setTimeout(fix, 60);
})();
</script>
</body>
</html>
