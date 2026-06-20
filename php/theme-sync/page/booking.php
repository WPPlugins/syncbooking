<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
/**
 * Booking page — replica 1:1 del mockup theme01 plugin-booking.html (v6.0).
 * Pagina UNICA self-contained: solo testi/URL sono dinamici, il resto è identico al mockup.
 * Le stanze arrivano dall'API esterna in formato JSON e vengono renderizzate QUI in PHP
 * (nessun HTML ricevuto dall'API).
 */
include syncbooking_PLUGIN_DIR . 'php/theme-sync/page/common_functions.php';

/* ---- URL asset scaricati (site.css / site.js) con fallback al bundle ---- */
$sb_site_css = class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.css') : '';
$sb_site_js  = class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.js')  : '';
if (!$sb_site_css) { $sb_site_css = syncbooking_PLUGIN_URL . 'php/theme-sync/css/theme01-site.css'; }

/* ---- Galleria struttura (fallback: vuoto) ---- */
$sb_gallery = array_values(array_filter([$image_1, $image_2, $image_3, $image_4, $image_5]));

/* ====================================================================
 *  STANZE DAL JSON DELL'API
 *  L'API esterna ritorna SOLO JSON. Forma attesa di ogni stanza:
 *  {
 *    "name": "Luxury House for 2 people",
 *    "description": "…",
 *    "stars": 5,
 *    "image": "https://…/room.jpg",
 *    "services_svg": ["<svg…>", …],   // markup icone (svg) dei servizi
 *    "price_total": "160€",
 *    "price_night": "160,00€/night",
 *    "pay_note": "From 19/06 to 20/06",
 *    "select_url": "https://…/checkout"  // dove punta "Select offer"
 *  }
 *  syncbooking_booking_fetch_rooms() interroga l'API con i parametri di ricerca
 *  (GET) e ritorna l'array decodificato. Se non disponibile ritorna [].
 * ==================================================================== */
if (!function_exists('syncbooking_booking_fetch_rooms')) {
    function syncbooking_booking_fetch_rooms($structure_id) {
        $arrive = isset($_GET['syncbooking_arrive']) ? sanitize_text_field(wp_unslash($_GET['syncbooking_arrive'])) : '';
        $depart = isset($_GET['syncbooking_depart']) ? sanitize_text_field(wp_unslash($_GET['syncbooking_depart'])) : '';
        $guests = isset($_GET['Guests'])             ? intval($_GET['Guests'])        : 0;
        $houses = isset($_GET['house_number'])       ? intval($_GET['house_number'])  : 0;
        if (!$arrive || !$depart) return [];

        $resp = wp_remote_post('https://booking.syncbooking.com/api-search', [
            'timeout' => 20,
            'body'    => [
                'structure_id' => $structure_id,
                'arrive'       => $arrive,
                'depart'       => $depart,
                'guests'       => $guests,
                'houses'       => $houses,
                'format'       => 'json',
            ],
        ]);
        if (is_wp_error($resp)) return [];
        $data = json_decode(wp_remote_retrieve_body($resp), true);
        if (!is_array($data)) return [];
        // accetta sia [ {...} ] sia { "rooms": [ {...} ] }
        if (isset($data['rooms']) && is_array($data['rooms'])) $data = $data['rooms'];
        return $data;
    }
}
$sb_rooms = syncbooking_booking_fetch_rooms($structure_id);

/* stella SVG (identica al mockup) */
$sb_star = '<svg viewBox="0 0 24 24"><path d="M12 2l2.9 6.3 6.9.7-5.1 4.6 1.4 6.8L12 17.8 5.9 20.4l1.4-6.8L2.2 9l6.9-.7z"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1" />
<title><?php echo esc_html('Booking – ' . $structure_name); ?></title>
<?php if (!empty($logo_link)) : ?><link rel="icon" href="<?php echo esc_url($logo_link); ?>" /><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="<?php echo esc_url($sb_site_css); ?>" />
</head>
<body class="sbtw" data-page="booking">

<!-- ===== FIXED SEARCH BAR ===== -->
<div class="bk-search">
  <div class="sbtw-wrap">
    <form class="bk-bar" method="get" action="<?php echo esc_url($booking_page_url); ?>">
      <div class="bk-cell bk-has-ico">
        <label>Structure</label>
        <select name="Structure"><option><?php echo esc_html($structure_name); ?></option></select>
        <svg class="bk-ico" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7m0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"/></svg>
      </div>
      <div class="bk-cell bk-has-ico bk-dates-cell">
        <label>Dates</label>
        <button type="button" class="bk-dates-display" id="bkDatesBtn"><span id="bkDatesText">19/06/26 &#8594; 20/06/26</span></button>
        <input type="hidden" name="syncbooking_arrive" id="bkArrive" value="19/06/26" />
        <input type="hidden" name="syncbooking_depart" id="bkDepart" value="20/06/26" />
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
        <select name="house_number"><?php for ($i = 1; $i <= max(1, intval($total_rooms)); $i++) echo '<option>' . $i . '</option>'; ?></select>
        <svg class="bk-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 11l9-7 9 7M5 10v9h14v-9M10 19v-5h4v5"/></svg>
      </div>
      <div class="bk-cell bk-has-ico">
        <label>Guests</label>
        <select name="Guests"><?php for ($i = 1; $i <= 10; $i++) echo '<option>' . $i . '</option>'; ?></select>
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
      <?php foreach ($sb_gallery as $i => $img) : ?>
      <a <?php echo $i === 0 ? 'data-lightbox-group ' : ''; ?>href="#"><img data-lightbox src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($structure_name); ?>" /></a>
      <?php endforeach; ?>
      <button class="bk-gallery-allbtn" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>All photos</button>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="bk-page">
  <div class="sbtw-wrap">
    <div class="bk-layout">
      <div class="bk-layout-main">

    <!-- ===== SELECT ACCOMMODATION (stanze dal JSON) ===== -->
    <section class="bk-section">
          <h2 class="bk-h2">Select your accommodation</h2>
          <?php if (!empty($sb_rooms)) : foreach ($sb_rooms as $room) :
            $r_name  = $room['name']        ?? '';
            $r_desc  = $room['description'] ?? '';
            $r_img   = $room['image']       ?? '';
            $r_stars = intval($room['stars'] ?? 5);
            $r_ptot  = $room['price_total'] ?? '';
            $r_pnig  = $room['price_night'] ?? '';
            $r_note  = $room['pay_note']    ?? '';
            $r_url   = $room['select_url']  ?? '#';
            $r_svgs  = (isset($room['services_svg']) && is_array($room['services_svg'])) ? $room['services_svg'] : [];
          ?>
          <div class="bk-room">
        <div class="bk-room-media">
          <img data-lightbox src="<?php echo esc_url($r_img); ?>" alt="<?php echo esc_attr($r_name); ?>" />
          <button class="bk-room-allphotos" type="button">All Photos</button>
        </div>
        <div class="bk-room-body">
          <h3 style="font-size:24px;color:var(--ink);"><?php echo esc_html($r_name); ?></h3>
          <div class="bk-stars"><?php for ($s = 0; $s < $r_stars; $s++) echo $sb_star; ?></div>
          <p class="bk-room-desc"><?php echo esc_html($r_desc); ?></p>
          <div class="bk-amen-row">
            <?php foreach (array_slice($r_svgs, 0, 5) as $svg) echo wp_kses($svg, ['svg'=>['viewbox'=>1,'fill'=>1,'stroke'=>1,'stroke-width'=>1],'path'=>['d'=>1],'rect'=>['x'=>1,'y'=>1,'width'=>1,'height'=>1,'rx'=>1],'circle'=>['cx'=>1,'cy'=>1,'r'=>1]]); ?>
            <span class="bk-showall" data-modal="comfort">Show all Services</span>
          </div>
          <div class="bk-room-pay">
            <div class="bk-pay-top">
              <div class="bk-pay-label"><span class="bk-radio"></span>Accommodation</div>
              <div class="bk-price"><b><?php echo esc_html($r_ptot); ?></b><small><?php echo esc_html($r_pnig); ?></small></div>
            </div>
            <a class="bk-select-btn" href="<?php echo esc_url($r_url); ?>">Select offer</a>
            <p class="bk-pay-note"><?php echo esc_html($r_note); ?></p>
          </div>
        </div>
          </div>
          <?php endforeach; else : ?>
          <p class="bk-lead">Select your dates and guests, then click Search to see available accommodation.</p>
          <?php endif; ?>
    </section>

    <!-- ===== ALL ACCOMMODATION INCLUDE ===== -->
    <section class="bk-section">
      <h2 class="bk-h2">All accommodation include</h2>
      <div class="bk-amen-grid">
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 8h18M3 12h18M6 16h5"/></svg><span>Air conditioning</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 11h18l-1 5a3 3 0 01-3 2H7a3 3 0 01-3-2z"/><circle cx="17" cy="6" r="2"/></svg><span>Baby bath</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="7" r="3"/><path d="M4 21v-2a5 5 0 015-5M15 11l5-5M20 6v4M20 6h-4"/></svg><span>Babysitter recommendations</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="14" width="16" height="6" rx="1"/><path d="M8 14v-3M16 14v-3M6 6c0-1 1-2 2-2"/></svg><span>Baking sheet</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 12a8 8 0 0016 0M12 12V3M9 21h6"/></svg><span>Barbecue utensils</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 12V6a2 2 0 014 0M3 12h18v2a5 5 0 01-5 5H8a5 5 0 01-5-5z"/></svg><span>Bath</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 12a8 8 0 0016 0M12 12V3M9 21h6"/></svg><span>BBQ grill</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 18l6-12 4 8M13 14l3-6 5 10"/></svg><span>Beach essentials</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 11h18"/></svg><span>Bed linen</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 4h8v11a3 3 0 01-6 0zM6 21h12"/></svg><span>Bidet</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M9 17h6l-3-7h4"/></svg><span>Bikes</span></div>
        <div class="bk-amen-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 3h8l-1 9H9zM10 12v6M14 12v6M8 21h8"/></svg><span>Blender</span></div>
      </div>
      <button type="button" class="sbtw-btn sbtw-btn--ghost" data-modal="comfort" style="border-color:var(--header-red);color:var(--header-red);background:none;cursor:pointer;">All comfort of the accommodation</button>
    </section>

    <!-- ===== LOCATION & ARRIVAL ===== -->
    <section class="bk-section">
      <h2 class="bk-h2">Location &amp; Arrival</h2>
      <div class="bk-loc">
        <div>
          <iframe class="bk-map" src="<?php echo esc_url(!empty($gmap_link) ? $gmap_link : 'https://www.google.com/maps?q=40.9697989,17.1125656&z=15&hl=en&output=embed'); ?>" title="Map" loading="lazy"></iframe>
          <div class="bk-addr">
            <b><?php echo esc_html($structure_name); ?></b>
            <p>Viale Orlando 1<br/>70014 Conversano<br/>Italy</p>
            <a href="tel:+393382507545"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 4h4l2 5-3 2a12 12 0 005 5l2-3 5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>+39 338 250 7545</a>
            <a href="mailto:villarosasuites@gmail.com"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>villarosasuites@gmail.com</a>
          </div>
        </div>
        <div class="bk-dist">
          <div class="bk-dist-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 21V5a2 2 0 012-2h9a2 2 0 012 2v16M4 21h16M9 9h4M9 13h4"/></svg><div><b>Conversano (BA)</b><p>2 minutes by foot</p></div></div>
          <div class="bk-dist-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16l-9-3V5a1.5 1.5 0 00-3 0v8l-6 2v2l6-1.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L12 19v-3.5l9 2z"/></svg><div><b>Bari Airport (BRI)</b><p>30 minutes by car</p></div></div>
          <div class="bk-dist-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16l-9-3V5a1.5 1.5 0 00-3 0v8l-6 2v2l6-1.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L12 19v-3.5l9 2z"/></svg><div><b>Brindisi Salento Airport (BDS)</b><p>40 minutes by car</p></div></div>
          <div class="bk-dist-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg><div><b>How to reach us</b><p>We recommend reaching Bari or Brindisi airport and renting a car to reach us.</p></div></div>
          <div class="bk-dist-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M9 16V8h4a2.5 2.5 0 010 5H9"/></svg><div><b>Parking</b><p>Free/paid public parking on the streets surrounding the resort.</p></div></div>
          <div class="bk-dist-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 17h12M4 17a2 2 0 01-2-2v-1a3 3 0 013-3l1.8-3.6A1.5 1.5 0 017 6.5h7a1.5 1.5 0 011.3.8L18 11h2a3 3 0 013 3v1a2 2 0 01-2 2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg><div><b>Transfer</b><p>Transfer bookable on request.</p></div></div>
        </div>
      </div>
    </section>

    <!-- ===== SURROUNDINGS / HOST ===== -->
    <section class="bk-section">
      <h2 class="bk-h2">Surroundings</h2>
      <div class="bk-host">
        <div class="bk-host-card">
          <img src="<?php echo esc_url($sb_gallery[0] ?? ''); ?>" alt="Host" />
          <div>
            <p><?php echo esc_html($structure_name); ?> is the ideal starting point for exploring the area.</p>
            <div class="bk-host-name">Host</div>
            <div class="bk-host-sugg">
              <b>Suggestion</b>
              <p style="color:var(--muted);font-size:14.5px;line-height:1.7;">Immerse yourself in the serene elegance of <?php echo esc_html($structure_name); ?>, where historic charm meets modern comfort.</p>
            </div>
          </div>
        </div>
        <div class="bk-nearby">
          <b>Nearby</b>
          <div class="bk-time"><span>City Center</span><span>1 minute by foot</span></div>
          <div class="bk-time"><span>Restaurants</span><span>2 minutes by foot</span></div>
          <div class="bk-time"><span>Bar</span><span>2 minutes by foot</span></div>
          <div class="bk-time"><span>Parkings</span><span>2 minutes by foot</span></div>
          <div class="bk-time"><span>Supermarket</span><span>5 minutes by car</span></div>
          <div class="bk-time"><span>Castle / Museum</span><span>2 minutes by foot</span></div>
        </div>
      </div>
    </section>

    <!-- ===== GOOD TO KNOW ===== -->
    <section class="bk-section">
      <h2 class="bk-h2">Good to know</h2>
      <p class="bk-lead">Holidays mean time to relax. So, make them as comfortable as possible for you.</p>
      <div class="bk-gtk">
        <div>
          <div class="bk-inout">
            <div><b>Check-in</b><p>After 14:15</p></div>
            <div><b>Check-out</b><p>Until 10:00</p></div>
          </div>
          <div class="bk-sub">At the arrival</div>
          <p class="bk-txt">Check-ins are done in person. We kindly ask guests to inform us of their estimated arrival time at least 2 hours in advance, and again 30 minutes before arrival.</p>
          <div class="bk-sub">Arrival outside opening hours</div>
          <p class="bk-txt">There is always someone to welcome you. If you arrive when reception is closed, you can contact us on WhatsApp.</p>
        </div>
        <div>
          <div class="bk-mini"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="5" r="2.5"/><path d="M9 8v6h4a3 3 0 013 3v4M9 12a5 5 0 105 5"/></svg><div><b>Accessibility</b><p>Companion recommended.</p></div></div>
          <div class="bk-mini"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M5 19C10 6 11 5 13 5v3l5 2.5v.5a3 3 0 01-3 3h-1.5v7"/></svg><div><b>Pets</b><p>Pets not welcome.</p></div></div>
          <div class="bk-mini"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 16h14m0 0l5-5M2 16v4h14v-4M19 5l2 2"/></svg><div><b>Smoking</b><p>No smoking inside.</p></div></div>
          <div class="bk-policy">
            <b>Cancellation policy</b>
            <p>Free cancellation up to 180 days before arrival.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== SERVICES & OFFERS ===== -->
    <section class="bk-section">
      <h2 class="bk-h2">Services &amp; Offers</h2>
      <p class="bk-lead">Special offers to make your stay even more comfortable.</p>
      <div class="bk-offers">
        <div class="bk-offer">
          <img data-lightbox src="<?php echo esc_url($sb_gallery[1] ?? ($sb_gallery[0] ?? '')); ?>" alt="Chef in Villa" />
          <div class="bk-offer-body">
            <h3>Chef in Villa</h3>
            <p>We bring authentic local flavors directly to your table with our private chef experience.</p>
            <button type="button" class="bk-offer-link" data-modal="chef">Show details</button>
          </div>
        </div>
        <div class="bk-offer">
          <img data-lightbox src="<?php echo esc_url($sb_gallery[2] ?? ($sb_gallery[0] ?? '')); ?>" alt="Boat Tour" />
          <div class="bk-offer-body">
            <h3>Boat Tour</h3>
            <p>Immerse yourself in local tradition with a guided boat tour along the coast.</p>
            <button type="button" class="bk-offer-link" data-modal="boat1">Show details</button>
          </div>
        </div>
        <div class="bk-offer">
          <img data-lightbox src="<?php echo esc_url($sb_gallery[3] ?? ($sb_gallery[0] ?? '')); ?>" alt="Boat Tour" />
          <div class="bk-offer-body">
            <h3>Boat Tour</h3>
            <p>Enrich your stay with an unforgettable boat tour and its sea caves.</p>
            <button type="button" class="bk-offer-link" data-modal="boat2">Show details</button>
          </div>
        </div>
      </div>
    </section>

      </div><!-- /bk-layout-main -->

      <aside class="bk-layout-side">
        <div class="bk-support">
          <span class="sbtw-overline">Customer Support</span>
          <div class="bk-support-mgr">
            <div class="bk-support-ava">M</div>
            <div><b>Manager</b><small><?php echo esc_html($structure_name); ?></small></div>
          </div>
          <p>"For any information regarding the booking, please contact the property directly at the phone number provided. You will receive an email after booking."</p>
          <div class="bk-support-contact">
            <a class="bk-support-phone" href="tel:+3455277538">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 4h4l2 5-3 2a12 12 0 005 5l2-3 5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>
              +34 552 77538
            </a>
            <a class="bk-support-wa" href="https://wa.me/3455277538" target="_blank" rel="noopener" aria-label="WhatsApp">
              <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.32 4.97L2 22l5.25-1.38a9.9 9.9 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm0 18.13h-.01a8.2 8.2 0 01-4.18-1.15l-.3-.18-3.11.82.83-3.04-.2-.31a8.2 8.2 0 01-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.42a8.18 8.18 0 012.41 5.82c0 4.54-3.69 8.23-8.23 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.13-.14.17-.25.25-.41.08-.16.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43-.14 0-.31-.01-.47-.01-.16 0-.43.06-.65.31-.22.25-.86.84-.86 2.05 0 1.21.88 2.38 1 2.54.12.16 1.73 2.64 4.19 3.7.59.25 1.04.4 1.4.51.59.19 1.12.16 1.54.1.47-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28z"/></svg>
            </a>
          </div>
        </div>
      </aside>
    </div><!-- /bk-layout -->

  </div>
</div>

<!-- ===== MODAL ===== -->
<div class="bk-modal" id="bk-modal" hidden>
  <div class="bk-modal-overlay" data-close></div>
  <div class="bk-modal-panel">
    <button class="bk-modal-close" type="button" data-close aria-label="Close">&times;</button>
    <div class="bk-modal-content"></div>
  </div>
</div>

<script>
(function(){
  var MODALS = {
    chef: {
      sub:'Gastronomy', title:'Chef in Villa',
      html:'<p>Savour the authentic flavours of the region without leaving the property. Our private chef designs a seasonal menu around local produce and cooks it for you in the comfort of your accommodation.</p>',
      price:'On request', note:'per experience'
    },
    boat1: {
      sub:'Experience', title:'Boat Tour',
      html:'<p>Discover the coastline on a guided boat tour, with stops at hidden coves and sea caves, and time to swim in crystal-clear water.</p>',
      price:'On request', note:'per group'
    },
    boat2: {
      sub:'Experience', title:'Boat Tour',
      html:'<p>Sail along the dramatic cliffs and explore the famous sea caves, with an optional sunset departure for a truly unforgettable evening.</p>',
      price:'On request', note:'per group'
    },
    comfort: {
      sub:'Accommodation', title:'All comfort of the accommodation',
      html:'<p>Every accommodation is fully independent and equipped with all the comfort you need for a relaxing stay.</p>'
    }
  };
  var root = document.getElementById('bk-modal');
  var content = root.querySelector('.bk-modal-content');
  function open(key){
    var m = MODALS[key]; if(!m) return;
    var html = '';
    if(m.img) html += '<img class="bk-modal-img" src="'+m.img+'" alt="'+m.title+'" />';
    html += '<div class="bk-modal-body">';
    if(m.sub) html += '<div class="bk-modal-sub">'+m.sub+'</div>';
    html += '<h3>'+m.title+'</h3>'+m.html;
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
  function iso(d){ return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2); }
  function fmt(d){ return ('0'+d.getDate()).slice(-2)+'/'+('0'+(d.getMonth()+1)).slice(-2)+'/'+String(d.getFullYear()).slice(2); }
  function same(a,b){ return a&&b&&a.getTime()===b.getTime(); }
  function monthsToShow(){ return window.matchMedia('(max-width:900px)').matches ? 1 : 2; }
  function buildMonth(base){
    var y=base.getFullYear(), m=base.getMonth();
    var first=new Date(y,m,1), lead=(first.getDay()+6)%7, days=new Date(y,m+1,0).getDate();
    var html='<div class="bk-cal-grid">';
    for(var i=0;i<7;i++) html+='<div class="bk-cal-dow">'+DOW[i]+'</div>';
    for(var e=0;e<lead;e++) html+='<button type="button" class="bk-cal-day is-empty" disabled></button>';
    for(var d=1;d<=days;d++){
      var cur=new Date(y,m,d), cls='bk-cal-day', dis=cur<today;
      if(startD&&endD&&cur>startD&&cur<endD) cls+=' in-range';
      if(same(cur,startD)) cls+=' range-start';
      if(same(cur,endD)) cls+=' range-end';
      html+='<button type="button" class="'+cls+'"'+(dis?' disabled':'')+' data-d="'+iso(cur)+'">'+d+'</button>';
    }
    return html+'</div>';
  }
  function render(){
    var n=monthsToShow(), gh='', mh='';
    for(var i=0;i<n;i++){ var b=new Date(view.getFullYear(),view.getMonth()+i,1); gh+=buildMonth(b); mh+='<span>'+MON[b.getMonth()]+' '+b.getFullYear()+'</span>'; }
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
})();
</script>

<?php if (!empty($sb_site_js)) : ?><script src="<?php echo esc_url($sb_site_js); ?>"></script><?php endif; ?>
</body>
</html>
