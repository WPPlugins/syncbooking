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

/* combinazioni (non permutazioni) di $k elementi da $items: es. [A,B],[A,C],[B,C] ma mai [C,B] */
if (!function_exists('syncbooking_combinations')) {
    function syncbooking_combinations(array $items, $k) {
        $n = count($items);
        if ($k <= 0 || $k > $n) return [];
        $out = [];
        $idx = range(0, $k - 1);
        while (true) {
            $combo = [];
            foreach ($idx as $i) $combo[] = $items[$i];
            $out[] = $combo;
            $i = $k - 1;
            while ($i >= 0 && $idx[$i] === $n - $k + $i) $i--;
            if ($i < 0) break;
            $idx[$i]++;
            for ($j = $i + 1; $j < $k; $j++) $idx[$j] = $idx[$j - 1] + 1;
        }
        return $out;
    }
}

/* ---- Asset chrome serviti LOCALI dal plugin (nuovo design: syncbooking_site.*) ---- */
$sb_css_base = syncbooking_PLUGIN_URL . 'php/theme-sync/css/';
$sb_ver      = '?v=' . syncbooking_PLUGIN_VERSION;
$sb_site_css = $sb_css_base . 'syncbooking_site.css' . $sb_ver;
$sb_site_js  = syncbooking_PLUGIN_URL . 'php/theme-sync/js/syncbooking_site.js' . $sb_ver;

/* ---- Galleria struttura: definita dopo aver letto $st (vedi sotto) ---- */

/* ====================================================================
 *  API esterna: ritorna SOLO JSON, qui lo renderizziamo in HTML.
 *  syncbooking_booking_api() vive in common_functions.php (condivisa con
 *  manage.php, cosi' header/footer restano sempre identici tra le due pagine).
 * ==================================================================== */
$sb_page_lang = get_post_meta(get_queried_object_id(), '_syncbooking_lang', true);
if (!$sb_page_lang) { $sb_page_lang = 'en'; }
$api    = syncbooking_booking_api($structure_id, $sb_page_lang);
$st     = $api['structure']           ?? [];
$pd     = $api['page_data']           ?? [];
$av     = $api['availability']        ?? [];
$dict   = $api['services_dictionary'] ?? [];
/* Le copie piu' piccole di ogni foto, quando l'API le manda: finche' non le manda
   e' un array vuoto e le immagini escono come sempre, puntando all'originale. */
$sb_images = $api['images'] ?? [];
/* Quanto misurano davvero i riquadri, letti dal CSS: la galleria e' una griglia
   2fr 1fr 1fr alta 430px dentro un wrap di min(1240px,90vw), le schede 1.15fr:1fr,
   e sotto i 900px va tutto a colonna singola. */
$sb_sizes_grande  = '(max-width:900px) 100vw, min(612px, 45vw)';
$sb_sizes_tessera = '(max-width:900px) 100vw, min(306px, 23vw)';
$sb_sizes_scheda  = '(max-width:900px) 90vw, min(663px, 48vw)';
/* Dentro le offerte Split, ogni tratta ha una miniatura che il CSS fissa a 64x52. */
$sb_sizes_mini    = '64px';
$rooms  = $av['available_rooms']      ?? [];

/* arrivo/partenza richiesti in timestamp (stessa conversione di syncbooking_booking_api),
   servono sia per il fallback "For these dates we have only these options" sia per
   syncbooking_all_split_combos() (Split Booking multipli), quando non c'e' una stanza
   singola che copre l'intero periodo richiesto. */
$sb_req_to_ts = function ($d) {
    $p = explode('/', trim((string) $d));
    if (count($p) !== 3) return 0;
    $y = (int) $p[2]; if ($y < 100) $y += 2000;
    return gmmktime(0, 0, 0, (int) $p[1], (int) $p[0], $y);
};
$sb_req_arrive = isset($_GET['syncbooking_arrive']) ? $sb_req_to_ts(wp_unslash($_GET['syncbooking_arrive'])) : 0;
$sb_req_depart = isset($_GET['syncbooking_depart']) ? $sb_req_to_ts(wp_unslash($_GET['syncbooking_depart'])) : 0;

/* ---- Galleria struttura dal JSON live dell'api-search. Nessun fallback su dati
   salvati/sincronizzati altrove: se vuota, la sezione galleria non compare. ---- */
$sb_gallery = (!empty($st['general_gallery']) && is_array($st['general_gallery']))
    ? array_values($st['general_gallery'])
    : [];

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
/* descrizione completa per ogni stanza (usata dal bottone "Show more" delle card);
   include anche le stanze dei segmenti di un eventuale split_offer, che possono
   riferirsi a finestre di date diverse e quindi non comparire in $rooms. */
$sb_desc_rooms = $rooms;
foreach ((($av['split_offer']['segments'] ?? null) ?: []) as $sb_seg) {
    if (!empty($sb_seg['room'])) { $sb_desc_rooms[] = $sb_seg['room']; }
}
foreach ($sb_desc_rooms as $rm) {
    $rm_id = $rm['room_id'] ?? '';
    if ($rm_id === '') continue;
    $modal_data['desc' . $rm_id] = [
        'sub'   => 'Accommodation',
        'title' => $rm['title'] ?? '',
        'html'  => '<p>' . nl2br(esc_html($rm['description'] ?? '')) . '</p>',
    ];
}

$structure_disp = $st['name'] ?? $structure_name;
$loc = $pd['location_arrival'] ?? [];
$sur = $pd['surroundings'] ?? [];
$gtk = $pd['good_to_know'] ?? [];
$sup_phone = $st['contact']['phone_number'] ?? '';
$sup_wa    = preg_replace('/[^0-9]/', '', $sup_phone);

/* ---- Config per site.js: header/footer/menu dinamici dal JSON struttura.
        site.js legge window.SBTW_CONFIG PRIMA di costruire la chrome.
        Logica condivisa con manage.php (syncbooking_build_sbtw_config in
        common_functions.php) cosi' le due pagine hanno SEMPRE header/footer
        identici. ---- */
$sbtw_config = syncbooking_build_sbtw_config($st, $structure_name, $logo_link, $booking_page_url);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1" />
<title><?php echo esc_html('Booking – ' . $structure_disp); ?></title>
<?php $fav = $st['brand']['logo_link'] ?? $logo_link; if (!empty($fav)) : ?><link rel="icon" href="<?php echo esc_url($fav); ?>" /><?php endif; ?>
<?php
  /* Le foto vivono su un altro dominio: senza questo, la prima aspetta DNS e TLS
     verso un server mai contattato prima, mentre la pagina e' gia' disegnata. */
  $sb_prima_foto = '';
  if ( ! empty( $sb_gallery ) && is_array( $sb_gallery ) ) { $sb_prima_foto = (string) reset( $sb_gallery ); }
  $sb_host_foto = $sb_prima_foto ? wp_parse_url( $sb_prima_foto, PHP_URL_HOST ) : '';
  if ( $sb_host_foto && $sb_host_foto !== wp_parse_url( home_url(), PHP_URL_HOST ) ) : ?>
<link rel="preconnect" href="<?php echo esc_url( 'https://' . $sb_host_foto ); ?>" crossorigin />
<?php endif; ?>
<?php $sb_fonts = function_exists( 'syncbooking_fonts_style_src' ) ? syncbooking_fonts_style_src() : syncbooking_PLUGIN_URL . 'php/theme-sync/fonts/fonts.css'; ?>
<link href="<?php echo esc_url( $sb_fonts ); ?>" rel="stylesheet" />
<?php
  // Foglio di stile di questa pagina: quello del tema quando il tema SyncBooking e'
  // attivo (cosi' una modifica spinta nel tema arriva anche qui, senza scaricare
  // niente e senza un rilascio del plugin), altrimenti la copia dentro al plugin.
  $sb_page_css = function_exists('syncbooking_booking_css_src') ? syncbooking_booking_css_src() : $sb_site_css;
  ?>
<link rel="stylesheet" href="<?php echo esc_url($sb_page_css); ?>" />
<?php $sb_color_css = function_exists('syncbooking_color_css') ? syncbooking_color_css() : ''; if ($sb_color_css) : ?>
<style id="sbk-colors"><?php echo $sb_color_css; ?></style>
<?php endif; ?>
</head>
<body class="sbtw" data-page="booking">
<script>
/* Gemella di syncbooking_img() per le schede costruite dopo la ricerca.
   SBIMG e' la mappa "images" che arriva con la risposta: finche' l'API non la
   manda resta vuota e le immagini escono come oggi, sull'originale. */
(function(){
  window.SBIMG = window.SBIMG || {};
  function e(v){ return String(v == null ? '' : v).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
  window.sbImg = function(url, sizes, opts){
    url = url || ''; opts = opts || {};
    if (!url) { return ''; }
    var voce = (window.SBIMG && window.SBIMG[url]) || {};
    var webp = voce.webp || {}, orig = voce.orig || {};
    var set = [];
    Object.keys(webp).forEach(function(w){ if (webp[w]) { set.push(e(webp[w]) + ' ' + parseInt(w, 10) + 'w'); } });
    var src = webp['800'] || webp['1600'] || url;
    var a = 'data-lightbox data-full="' + e(url) + '" src="' + e(src) + '"';
    if (set.length) { a += ' srcset="' + set.join(', ') + '" sizes="' + e(sizes) + '"'; }
    if (orig.w && orig.h) { a += ' width="' + parseInt(orig.w, 10) + '" height="' + parseInt(orig.h, 10) + '"'; }
    a += ' alt="' + e(opts.alt || '') + '" loading="lazy" decoding="async"';
    return '<img ' + a + ' />';
  };
  window.SB_SIZES = {
    scheda: <?php echo wp_json_encode( $sb_sizes_scheda ); ?>,
    mini:   <?php echo wp_json_encode( $sb_sizes_mini ); ?>
  };
})();
</script>

<!-- ===== FIXED SEARCH BAR ===== -->
<div class="bk-search" id="bk-search-bar">
  <div class="sbtw-wrap">
    <?php
      $sel_houses  = intval($_GET['syncbooking_houses'] ?? $_GET['house_number'] ?? 0);
      $sel_guests  = intval($_GET['syncbooking_guests'] ?? $_GET['Guests'] ?? 0);
      $disp_houses = $sel_houses > 0 ? $sel_houses : 1;
      $disp_guests = $sel_guests > 0 ? $sel_guests : 1;
    ?>
    <form class="bk-bar" method="get" action="<?php echo esc_url($booking_page_url); ?>">
      <div class="bk-cell bk-has-ico bk-select-cell">
        <label>Structure</label>
        <button type="button" class="bk-dates-display" id="bkStructBtn"><span class="bk-cell-value" id="bkStructureText"><?php echo esc_html($structure_disp); ?></span></button>
        <input type="hidden" id="bkStructureVal" value="<?php echo esc_attr($structure_disp); ?>" />
        <svg class="bk-ico" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7m0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"/></svg>
        <div class="bk-struct-pop" id="bkStructPop" hidden>
          <button type="button" class="bk-struct-opt is-active" data-value="<?php echo esc_attr($structure_disp); ?>"><?php echo esc_html($structure_disp); ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></button>
        </div>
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
      <div class="bk-cell bk-has-ico bk-guests-cell">
        <label>Guests</label>
        <button type="button" class="bk-dates-display" id="bkGuestsBtn"><span id="bkGuestsText"><?php echo esc_html($disp_guests); ?> adults &bull; <?php echo esc_html($disp_houses); ?> room/s</span></button>
        <input type="hidden" name="syncbooking_guests" id="bkAdultsVal" value="<?php echo esc_attr($disp_guests); ?>" />
        <input type="hidden" name="syncbooking_houses" id="bkRoomsVal" value="<?php echo esc_attr($disp_houses); ?>" />
        <svg class="bk-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/></svg>
        <div class="bk-guests-pop" id="bkGuestsPop" hidden>
          <div class="bk-guests-cols">
            <div class="bk-guests-field">
              <label for="bkAdultsSel">Adults</label>
              <select id="bkAdultsSel"><?php for ($i = 1; $i <= 10; $i++) echo '<option' . ($disp_guests === $i ? ' selected' : '') . '>' . $i . '</option>'; ?></select>
            </div>
            <div class="bk-guests-field">
              <label for="bkRoomsSel">Rooms</label>
              <select id="bkRoomsSel"><?php for ($i = 1; $i <= max(1, intval($total_rooms)); $i++) echo '<option' . ($disp_houses === $i ? ' selected' : '') . '>' . $i . '</option>'; ?></select>
            </div>
          </div>
          <div class="bk-guests-foot">
            <button type="button" class="bk-dates-done" id="bkGuestsDone">Apply</button>
          </div>
        </div>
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
      <a <?php echo $i === 0 ? 'data-lightbox-group ' : ''; ?>href="#"><?php
        echo syncbooking_img( $img, $sb_images, $i === 0 ? $sb_sizes_grande : $sb_sizes_tessera,
            array( 'alt' => $structure_disp, 'prima' => ( 0 === $i ) ) );
      ?></a>
      <?php endforeach; ?>
      <?php /* Oltre le prime 5: nel mosaico desktop restano nascoste (solo per "All Photos"),
         ma su mobile diventano slide scorrevoli nella stessa striscia, cosi' si raggiungono
         tutte le foto anche li' dove il bottone "All Photos" e' nascosto. */ ?>
      <?php foreach (array_slice($sb_gallery, 5) as $img) : ?>
      <a class="bk-gallery-more" href="#"><?php
        echo syncbooking_img( $img, $sb_images, $sb_sizes_tessera, array( 'alt' => $structure_disp ) );
      ?></a>
      <?php endforeach; ?>
      <button class="bk-gallery-allbtn" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>All photos</button>
    </div>
  </div>
</div>
<style>
/* Foto oltre le prime 5 della gallery struttura: nel mosaico desktop restano nascoste
   (raggiungibili solo da "All Photos"). Sotto i 900px il tema trasforma il mosaico in una
   striscia scorrevole ma nasconde anche il bottone "All Photos" - senza questa regola le
   foto oltre la 5a sarebbero irraggiungibili su mobile. Qui le rendiamo slide scorrevoli
   come le prime 5, stessa dimensione, cosi' si scorrono tutte le foto anche li'.
   Selettore rinforzato (.bk-gallery-grid a.bk-gallery-more) perche' altrimenti la regola
   del tema ".bk-gallery-grid a{display:block;...}" vince per specificita' e le foto extra
   restano visibili anche sul mosaico desktop, rompendo il layout. */
.bk-gallery-grid a.bk-gallery-more{display:none;}
@media(max-width:900px){
  .bk-gallery-grid a.bk-gallery-more{display:block;flex:0 0 100%;width:100%;height:62vw;max-height:340px;scroll-snap-align:center;}
}
</style>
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
          <?php if (!$has_search) : ?>
          <div>
            <p class="bk-lead">Set your search above to see the available accommodations. To view the available units, please enter your stay dates, the number of guests and the number of units, then click Search.</p>
            <button type="button" class="sbtw-btn" id="bkGoToSearch">Search now</button>
          </div>
          <script>
          (function(){
            var btn = document.getElementById('bkGoToSearch');
            if (!btn) return;
            btn.addEventListener('click', function(){
              var bar = document.getElementById('bk-search-bar');
              if (bar) bar.scrollIntoView({ behavior: 'smooth', block: 'start' });
              var datesBtn = document.getElementById('bkDatesBtn');
              if (datesBtn) setTimeout(function(){ datesBtn.click(); }, 350);
            });
          })();
          </script>
          <?php else : ?>
          <?php
            /* raggruppa le case disponibili in tutte le combinazioni uniche da $sb_k unita'
               (mai la stessa coppia in ordine invertito), poi:
               1) scarta le combinazioni la cui capienza totale non basta per gli ospiti richiesti ($disp_guests)
               2) ordina per capienza totale crescente cosi' le combinazioni "leggere" escono per prime
               limite di sicurezza: con troppe case disponibili il numero di combinazioni esploderebbe
               (n su k), quindi oltre una certa soglia si torna al taglio a blocchi consecutivi.
               se il numero di case scelto ($req_houses) non basta a coprire gli ospiti (es. 5 persone,
               1 stanza), si prova automaticamente con 1 casa in piu', poi 2 in piu', ecc. finche' non
               si trova una combinazione valida (o si esauriscono le case disponibili) */
            $sb_n = count($rooms);
            $sb_groups = [];
            for ($sb_k = max(1, $req_houses); $sb_k <= $sb_n && empty($sb_groups); $sb_k++) {
                $sb_n_combos = 1; for ($i = 0; $i < $sb_k; $i++) { $sb_n_combos = $sb_n_combos * ($sb_n - $i) / ($i + 1); }
                if ($sb_k === 1 || $sb_n_combos <= 500) {
                    $sb_combos = syncbooking_combinations($rooms, $sb_k);
                } else {
                    $sb_rooms_sorted = $rooms;
                    usort($sb_rooms_sorted, function ($a, $b) { return (int) ($a['people'] ?? 0) <=> (int) ($b['people'] ?? 0); });
                    $sb_combos = array_filter(array_chunk($sb_rooms_sorted, $sb_k), function ($c) use ($sb_k) { return count($c) === $sb_k; });
                }
                $sb_by_people = [];
                foreach ($sb_combos as $combo) {
                    $combo_people = array_sum(array_map(function ($gr) { return (int) ($gr['people'] ?? 0); }, $combo));
                    if ($combo_people < $disp_guests) continue;
                    $sb_by_people[$combo_people][] = $combo;
                }
                ksort($sb_by_people, SORT_NUMERIC);
                /* stanze singole (1 casa): tutte. Combinazioni multi-casa: al massimo 2 per ogni
                   fascia di capienza totale (es. max 2 tra tutte le "2+2", max 2 tra tutte le "3+4") */
                foreach ($sb_by_people as $combos_same_people) {
                    $sb_pick = ($sb_k === 1) ? $combos_same_people : array_slice($combos_same_people, 0, 2);
                    foreach ($sb_pick as $combo) $sb_groups[] = $combo;
                }
            }
            /* nessuna combinazione, di nessuna dimensione, copre gli ospiti richiesti: mostra comunque
               le stanze disponibili (capienza minore), ordinate dalla piu' capiente, con un avviso */
            $sb_no_capacity_match = empty($sb_groups) && !empty($rooms);
            if ($sb_no_capacity_match) {
                $sb_fallback = $rooms;
                usort($sb_fallback, function ($a, $b) { return (int) ($b['people'] ?? 0) <=> (int) ($a['people'] ?? 0); });
                $sb_groups = array_map(function ($r) { return [$r]; }, $sb_fallback);
            }
          ?>
          <?php if ($sb_no_capacity_match) :
            $sb_cap_options = [];
            foreach ($sb_fallback as $sb_r) {
                $sb_p = (int) ($sb_r['people'] ?? 0);
                if ($sb_p > 0 && !in_array($sb_p, $sb_cap_options, true)) $sb_cap_options[] = $sb_p;
            }
            rsort($sb_cap_options);
            $sb_link_args = [
                'syncbooking_arrive' => $_GET['syncbooking_arrive'] ?? '',
                'syncbooking_depart' => $_GET['syncbooking_depart'] ?? '',
                'syncbooking_houses' => 1,
            ];
          ?>
          <p class="bk-lead">We don't have accommodation for <?php echo (int) $disp_guests; ?> guests in <?php echo (int) max(1, $req_houses); ?> room<?php echo max(1, $req_houses) > 1 ? 's' : ''; ?>. Here are the available options with lower capacity:</p>
          <ul class="bk-cap-options">
            <?php foreach ($sb_cap_options as $sb_cap) :
                $sb_link = add_query_arg(array_merge($sb_link_args, ['syncbooking_guests' => $sb_cap]), $booking_page_url);
            ?>
            <li><a href="<?php echo esc_url($sb_link); ?>"><b><?php echo (int) $sb_cap; ?> adults in 1 room</b></a></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?php if (!empty($sb_groups)) : foreach ($sb_groups as $grp) :
            $is_combo = count($grp) > 1;
            $r        = $grp[0];
            $r_svgs   = array_slice($r['services'] ?? [], 0, 5);
            $r_photos = (!empty($r['photos']) && is_array($r['photos'])) ? $r['photos'] : array_values(array_filter([$r['first_photo'] ?? '']));
            $sp       = $r['select_payload'] ?? [];
            if ($is_combo) {
                /* prezzo mostrato per la combo: totale di tutte le case + media del prezzo/notte (non solo la prima stanza) */
                $combo_total  = 0.0; $combo_pnight_sum = 0.0; $combo_ids = [];
                foreach ($grp as $gr) {
                    $combo_total      += (float) ($gr['price']['total'] ?? 0);
                    $combo_pnight_sum += (float) ($gr['price']['per_night'] ?? 0);
                    $combo_ids[] = $gr['select_payload']['room_id'] ?? $gr['room_id'] ?? '';
                }
                $r_ptot = number_format($combo_total, 0, ',', '.') . '€';
                $r_pnig = number_format($combo_pnight_sum / count($grp), 2, ',', '.') . '€/night (avg)';
            } else {
                $r_ptot = ($r['price']['total_formatted'] ?? '') . '€';
                $r_pnig = number_format((float) ($r['price']['per_night'] ?? 0), 2, ',', '.') . '€/night';
            }
          ?>
          <div class="bk-room">
        <div class="bk-room-media">
          <?php if ($is_combo) : ?><span class="bk-room-badge"><?php echo count($grp); ?> Rooms</span><?php endif; ?>
          <?php echo syncbooking_img( $r_photos[0] ?? '', $sb_images, $sb_sizes_scheda, array( 'alt' => $r['title'] ?? '' ) ); ?>
          <?php foreach (array_slice($r_photos, 1) as $ph) : ?><img data-lightbox data-full="<?php echo esc_url($ph); ?>" alt="" style="display:none" /><?php endforeach; ?>
          <button class="bk-room-allphotos" type="button">All Photos</button>
        </div>
        <div class="bk-room-body">
          <h3 style="font-size:24px;color:var(--ink);"><?php echo $is_combo ? esc_html(count($grp) . ' Houses') : esc_html($r['title'] ?? ''); ?></h3>
          <div class="bk-stars"><?php echo str_repeat($sb_star, 5); ?></div>
          <p class="bk-room-desc"><?php echo nl2br(esc_html($r['description'] ?? '')); ?></p>
          <button type="button" class="bk-showmore" data-modal="<?php echo esc_attr('desc' . ($r['room_id'] ?? '')); ?>">Show more</button>
          <div class="bk-amen-row">
            <?php foreach ($r_svgs as $sid) echo $svc_svg($sid); ?>
            <span class="bk-showall" data-modal="comfort">Show all Services</span>
          </div>
          <div class="bk-room-pay">
            <div class="bk-pay-top">
              <div class="bk-pay-label"><span class="bk-radio"></span><?php echo $is_combo ? 'Accommodation for ' . count($grp) . ' units' : 'Accommodation'; ?></div>
              <div class="bk-price"><b><?php echo esc_html($r_ptot); ?></b><small><?php echo esc_html($r_pnig); ?></small></div>
            </div>
            <?php if (!$is_combo) : ?>
            <a class="bk-select-btn" href="#" data-room-id="<?php echo esc_attr($sp['room_id'] ?? $r['room_id'] ?? ''); ?>" data-price="<?php echo esc_attr($sp['price'] ?? ($r['price']['total'] ?? '')); ?>" data-pay="<?php echo esc_attr($sp['payment_inadvance_percent'] ?? 100); ?>">Select offer</a>
            <p class="bk-pay-note"><?php echo esc_html($r['stay']['room_info'] ?? ''); ?></p>
            <?php endif; ?>
          </div>
        </div>
          <?php if ($is_combo) : ?>
          <div class="bk-room-included">
            <div class="bk-included-title">This offer includes <?php echo count($grp); ?> rooms</div>
            <div class="bk-included-grid">
              <?php foreach ($grp as $gi => $gr) :
                $gr_photos = (!empty($gr['photos']) && is_array($gr['photos'])) ? $gr['photos'] : array_values(array_filter([$gr['first_photo'] ?? '']));
              ?>
              <div class="bk-included-room">
                <img src="<?php echo esc_url($gr_photos[0] ?? ''); ?>" alt="<?php echo esc_attr($gr['title'] ?? ''); ?>" />
                <div><b>Room <?php echo (int) $gi + 1; ?> &middot; <?php echo esc_html($gr['title'] ?? ''); ?></b><p><?php echo esc_html($gr['people'] ?? ''); ?> guests</p></div>
                <div class="bk-included-price"><b><?php echo esc_html(($gr['price']['total_formatted'] ?? '') . '€'); ?></b><small><?php echo esc_html(number_format((float)($gr['price']['per_night'] ?? 0), 2, ',', '.') . '€/night'); ?></small></div>
              </div>
              <?php endforeach; ?>
            </div>
            <a class="bk-select-btn" href="#" data-room-id="<?php echo esc_attr(implode(',', $combo_ids)); ?>" data-price="<?php echo esc_attr($combo_total); ?>" data-pay="<?php echo esc_attr($sp['payment_inadvance_percent'] ?? 100); ?>">Select offer</a>
            <p class="bk-pay-note"><?php echo esc_html($r['stay']['room_info'] ?? ''); ?></p>
          </div>
          <?php endif; ?>
          </div>
          <?php endforeach; elseif (!$has_search) : ?>
          <p class="bk-lead">Please select your dates above to see the available units.</p>
          <?php else : ?>
          <?php
            // Lista delle finestre di date REALMENTE libere vicino a quelle richieste - calcolata
            // PRIMA di stampare il messaggio, cosi' "For these dates we have only these options:"
            // finisce sulla STESSA riga/paragrafo di "No accommodation available", non a capo.
            // PRIMA dell'eventuale offerta Split Booking (le due cose si sommano: la lista mostra
            // tutte le alternative singole, lo split sotto e' l'opzione "un click" quando disponibile).
            $sb_nearby = (function_exists('syncbooking_nearby_availability_windows') && $sb_req_arrive && $sb_req_depart)
                ? syncbooking_nearby_availability_windows($structure_id, $sb_req_arrive, $sb_req_depart)
                : [];
          ?>
          <p class="co-subtitle co-subtitle-accommodation">No accommodation available for the selected dates.<?php echo !empty($sb_nearby) ? ' For these dates we have only these options:<br>' : ''; ?></p>
          <?php if (!empty($sb_nearby)) : ?>
          <ul class="bk-cap-options">
            <?php
              $sb_count = count($sb_nearby);
              foreach ($sb_nearby as $sb_i => $sb_win) {
                  // Rilancia la ricerca su queste date esatte (1 casa, stessi ospiti richiesti):
                  // la pagina rifa' il suo normale matching (stanza singola / combo / avviso capienza).
                  $sb_win_link = add_query_arg([
                      'syncbooking_arrive' => $sb_win['arrive_param'] ?? '',
                      'syncbooking_depart' => $sb_win['depart_param'] ?? '',
                      'syncbooking_houses' => 1,
                      'syncbooking_guests' => $disp_guests,
                  ], $booking_page_url);
                  $sb_opts = implode(', ', array_map(function ($sb_opt) {
                      return esc_html($sb_opt['title']) . ' (' . (int) $sb_opt['people'] . ' adults)';
                  }, $sb_win['options']));
                  $sb_line = '<a href="' . esc_url($sb_win_link) . '">' . esc_html($sb_win['from_display']) . ' to ' . esc_html($sb_win['to_display']) . ' we have ' . $sb_opts . '</a>';
                  if ($sb_i === $sb_count - 1) { $sb_line .= '.'; }
                  echo '<li>' . $sb_line . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni pezzo gia' esc_html/esc_url/esc_attr sopra
              }
            ?>
          </ul>
          <?php endif; ?>
          <?php
            /* Combinazioni Split Booking multiple: a differenza del singolo split_offer
               dell'api-search (una sola proposta), qui si esplorano TUTTI i punti di taglio
               possibili e tutte le stanze REALMENTE libere su entrambi i lati con capienza
               sufficiente per $disp_guests, ordinate per prezzo totale crescente. Niente split
               se sono state chieste 2+ case (sequenza 1 stanza alla volta, mai simultanee). */
            $sb_splits = (function_exists('syncbooking_all_split_combos') && $req_houses <= 1 && $sb_req_arrive && $sb_req_depart)
                ? syncbooking_all_split_combos($structure_id, $sb_req_arrive, $sb_req_depart, $disp_guests)
                : [];
          ?>
          <?php foreach ($sb_splits as $so_idx => $so) :
            $so_segments = is_array($so['segments'] ?? null) ? $so['segments'] : [];
            $so_sp = $so['select_payload'] ?? [];
            $so_photos = (!empty($so_segments[0]['room']['photos']) && is_array($so_segments[0]['room']['photos']))
                ? $so_segments[0]['room']['photos']
                : array_values(array_filter([$so['first_photo'] ?? '']));
            $so_ptot = ($so['price']['total_formatted'] ?? '') . '€';
            $so_pnig = number_format((float) ($so['price']['per_night'] ?? 0), 2, ',', '.') . '€/night';
            // "All Photos" sulla card: foto di TUTTE le stanze in questo split, non solo la prima.
            $so_all_photos = [];
            foreach ($so_segments as $so_seg_p) {
                $so_seg_room_p = $so_seg_p['room'] ?? [];
                $so_seg_photos_p = (!empty($so_seg_room_p['photos']) && is_array($so_seg_room_p['photos'])) ? $so_seg_room_p['photos'] : array_values(array_filter([$so_seg_room_p['first_photo'] ?? '']));
                foreach ($so_seg_photos_p as $so_ph) { if ($so_ph !== '') $so_all_photos[] = $so_ph; }
            }
            if (!$so_all_photos) { $so_all_photos = $so_photos; }
            $so_room_titles = array_map(function ($so_seg_t) { return $so_seg_t['room']['title'] ?? ''; }, $so_segments);
            $so_room_titles = array_values(array_filter($so_room_titles, function ($so_t) { return $so_t !== ''; }));
            // "Show more" di OGNI card Split Booking: chiave unica per indice, il testo e'
            // la spiegazione di QUESTA specifica combinazione (perche' e' spezzata cosi').
            $so_modal_key = 'descSplitBooking' . (int) $so_idx;
            $modal_data[$so_modal_key] = [
                'sub'   => 'Accommodation',
                'title' => 'Split Booking',
                'html'  => '<p>' . nl2br(esc_html($so['description'] ?? '')) . '</p>',
            ];
          ?>
          <div class="bk-room">
            <div class="bk-room-media">
              <span class="bk-room-badge">Split Booking</span>
              <?php echo syncbooking_img( $so_all_photos[0] ?? '', $sb_images, $sb_sizes_scheda, array( 'alt' => $so['title'] ?? 'Split Booking' ) ); ?>
              <?php foreach (array_slice($so_all_photos, 1) as $so_ph) : ?><img data-lightbox data-full="<?php echo esc_url($so_ph); ?>" alt="" style="display:none" /><?php endforeach; ?>
              <button class="bk-room-allphotos" type="button">All Photos</button>
            </div>
            <div class="bk-room-body">
              <h3 style="font-size:24px;color:var(--ink);"><b>Split Booking</b>: <?php echo esc_html(implode(' + ', $so_room_titles)); ?></h3>
              <div class="bk-stars"><?php echo str_repeat($sb_star, 5); ?></div>
              <p class="bk-room-desc"><?php echo nl2br(esc_html($so['description'] ?? '')); ?></p>
              <button type="button" class="bk-showmore" data-modal="<?php echo esc_attr($so_modal_key); ?>">Show more</button>
              <div class="bk-room-pay">
                <div class="bk-pay-top">
                  <div class="bk-pay-label"><span class="bk-radio"></span>Accommodation for <?php echo (int) count($so_segments); ?> consecutive stays</div>
                  <div class="bk-price"><b><?php echo esc_html($so_ptot); ?></b><small><?php echo esc_html($so_pnig); ?></small></div>
                </div>
              </div>
            </div>
            <div class="bk-room-included">
              <div class="bk-included-title">This offer includes <?php echo (int) count($so_segments); ?> stays</div>
              <div class="bk-included-grid">
                <?php foreach ($so_segments as $so_gi => $so_seg) :
                  $so_room = $so_seg['room'] ?? [];
                  $so_seg_photos = (!empty($so_room['photos']) && is_array($so_room['photos'])) ? $so_room['photos'] : array_values(array_filter([$so_room['first_photo'] ?? '']));
                  $so_seg_ptot = ($so_seg['price']['total_formatted'] ?? '') . '€';
                  $so_seg_nights = (int) ($so_seg['nights'] ?? 0);
                ?>
                <div class="bk-included-room">
                  <?php echo syncbooking_img( $so_seg_photos[0] ?? '', $sb_images, $sb_sizes_mini, array( 'alt' => $so_room['title'] ?? '' ) ); ?>
                  <?php foreach (array_slice($so_seg_photos, 1) as $so_seg_ph) : ?><img data-lightbox data-full="<?php echo esc_url($so_seg_ph); ?>" alt="" style="display:none" /><?php endforeach; ?>
                  <div><b>Stay <?php echo (int) $so_gi + 1; ?> &middot; <?php echo esc_html($so_room['title'] ?? ''); ?></b><p><?php echo esc_html($so_seg['from_display'] ?? ''); ?> &rarr; <?php echo esc_html($so_seg['to_display'] ?? ''); ?> &middot; <?php echo $so_seg_nights; ?> night<?php echo $so_seg_nights === 1 ? '' : 's'; ?> &middot; <?php echo esc_html($so_room['people'] ?? ''); ?> guests</p></div>
                  <div class="bk-included-price"><b><?php echo esc_html($so_seg_ptot); ?></b></div>
                </div>
                <?php endforeach; ?>
              </div>
              <a class="bk-select-btn" href="#" data-room-id="<?php echo esc_attr($so_sp['room_id'] ?? ''); ?>" data-price="<?php echo esc_attr($so_sp['price'] ?? ($so['price']['total'] ?? '')); ?>" data-pay="<?php echo esc_attr($so_sp['payment_inadvance_percent'] ?? 100); ?>" data-split-ts="<?php echo esc_attr($so_sp['split_yes_timestamp'] ?? ''); ?>">Select offer</a>
              <p class="bk-pay-note"><?php echo esc_html($so['description'] ?? ''); ?></p>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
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
          <?php if (!empty($of['image'])) : ?><img src="<?php echo esc_url($of['image']); ?>" alt="<?php echo esc_attr($of['title'] ?? ''); ?>" /><?php endif; ?>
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
if ($bk_struct !== '' && function_exists('syncbooking_fetch_availability')) {
    $y0 = (int) current_time('Y'); $m0 = (int) current_time('n');
    for ($i = 0; $i < 3; $i++) {
        $mm = $m0 + $i; $yy = $y0; while ($mm > 12) { $mm -= 12; $yy++; }
        $md = syncbooking_fetch_availability($bk_struct, $yy, $mm);
        if ( isset($md['unavailable_days']) && is_array($md['unavailable_days']) ) { $bk_full = array_merge($bk_full, array_map('strval', $md['unavailable_days'])); }
    }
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
    else if(same(d,startD)){ endD=new Date(d.getTime()+864e5); }
    else if(d<startD){ startD=d; endD=null; }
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
  dBtn.addEventListener('click', function(e){ e.stopPropagation(); var h=dPop.hidden; dPop.hidden=!h; if(h){ gPop.hidden=true; sPop.hidden=true; view=new Date((startD||today).getFullYear(),(startD||today).getMonth(),1); render(); } });
  dPop.addEventListener('click', function(e){ e.stopPropagation(); });
  dDone.addEventListener('click', apply);
  document.addEventListener('click', function(){ dPop.hidden=true; });
  render();

  /* ===== combined Guests/Rooms popover ===== */
  var gBtn = document.getElementById('bkGuestsBtn');
  var gPop = document.getElementById('bkGuestsPop');
  var gDone = document.getElementById('bkGuestsDone');
  var gText = document.getElementById('bkGuestsText');
  var gAdultsSel = document.getElementById('bkAdultsSel');
  var gRoomsSel = document.getElementById('bkRoomsSel');
  var gAdultsVal = document.getElementById('bkAdultsVal');
  var gRoomsVal = document.getElementById('bkRoomsVal');
  function guestsSummary(){
    var a = gAdultsSel.value, r = gRoomsSel.value;
    gText.textContent = a+' adults • '+r+' room/s';
    gAdultsVal.value = a; gRoomsVal.value = r;
  }
  function applyGuests(){ guestsSummary(); gPop.hidden = true; }
  gAdultsSel.addEventListener('change', guestsSummary);
  gRoomsSel.addEventListener('change', guestsSummary);
  gBtn.addEventListener('click', function(e){ e.stopPropagation(); var h=gPop.hidden; gPop.hidden=!h; if(h){ dPop.hidden=true; sPop.hidden=true; } });
  gPop.addEventListener('click', function(e){ e.stopPropagation(); });
  gDone.addEventListener('click', applyGuests);
  document.addEventListener('click', function(){ gPop.hidden = true; });

  /* ===== Structure popover (restyling; una sola struttura per ora) ===== */
  var sBtn = document.getElementById('bkStructBtn');
  var sPop = document.getElementById('bkStructPop');
  var structText = document.getElementById('bkStructureText');
  var structVal = document.getElementById('bkStructureVal');
  sBtn.addEventListener('click', function(e){ e.stopPropagation(); var h=sPop.hidden; sPop.hidden=!h; if(h){ dPop.hidden=true; gPop.hidden=true; } });
  sPop.addEventListener('click', function(e){ e.stopPropagation(); });
  sPop.querySelectorAll('.bk-struct-opt').forEach(function(opt){
    opt.addEventListener('click', function(){
      sPop.querySelectorAll('.bk-struct-opt').forEach(function(o){ o.classList.remove('is-active'); });
      opt.classList.add('is-active');
      structText.textContent = opt.getAttribute('data-value');
      structVal.value = opt.getAttribute('data-value');
      sPop.hidden = true;
    });
  });
  document.addEventListener('click', function(){ sPop.hidden = true; });

  /* ===== whole-cell click targets (Structure / Dates / Guests) ===== */
  document.querySelectorAll('.bk-bar .bk-cell').forEach(function(cell){
    if(cell.classList.contains('bk-search-btn')) return;
    cell.addEventListener('click', function(e){
      if(e.target.closest('.bk-dates-pop') || e.target.closest('.bk-guests-pop') || e.target.closest('.bk-struct-pop')) return;
      e.stopPropagation();
      if(cell.classList.contains('bk-dates-cell')){
        if(e.target !== dBtn && !dBtn.contains(e.target)) dBtn.click();
      } else if(cell.classList.contains('bk-guests-cell')){
        if(e.target !== gBtn && !gBtn.contains(e.target)) gBtn.click();
      } else if(cell.classList.contains('bk-select-cell')){
        if(e.target !== sBtn && !sBtn.contains(e.target)) sBtn.click();
      }
    });
  });

  /* ===== ricerca AJAX (aggiorna solo le stanze, niente reload pagina) ===== */
  var bkForm  = document.querySelector('.bk-bar');
  var bkRooms = document.getElementById('bk-rooms');
  var ACCOMMODATION = <?php echo wp_json_encode((string) $structure_id); ?>;
  var NEARBY_URL = <?php echo wp_json_encode(admin_url('admin-ajax.php?action=syncbooking_nearby')); ?>;
  var STAR = '<svg viewBox="0 0 24 24"><path d="M12 2l2.9 6.3 6.9.7-5.1 4.6 1.4 6.8L12 17.8 5.9 20.4l1.4-6.8L2.2 9l6.9-.7z"/></svg>';
  function esc(s){ var d=document.createElement('div'); d.textContent=(s==null?'':String(s)); return d.innerHTML; }
  function tsUTC(s){ var p=(s||'').split('/'); if(p.length!==3) return 0; var y=+p[2]; if(y<100) y+=2000; return Math.floor(Date.UTC(y,(+p[1])-1,+p[0])/1000); }
  function money(n){ n=parseFloat(n)||0; return n.toFixed(2).replace('.',','); }
  /* combinazioni (non permutazioni) di k elementi da items: mai la stessa coppia in ordine invertito */
  function combinations(items,k){
    var n=items.length; if(k<=0||k>n) return [];
    var idx=[]; for(var x=0;x<k;x++) idx.push(x);
    var out=[];
    while(true){
      out.push(idx.map(function(i){ return items[i]; }));
      var i=k-1;
      while(i>=0 && idx[i]===n-k+i) i--;
      if(i<0) break;
      idx[i]++;
      for(var j=i+1;j<k;j++) idx[j]=idx[j-1]+1;
    }
    return out;
  }
  /* ===== "No accommodation available" (AJAX re-search): Split Booking offer, o
     fallback "For these dates we have only these options" - mirror del ramo PHP
     iniziale (vedi booking.php), stessa fonte dati (api-search split_offer / ajax
     syncbooking_nearby), cosi' la ricerca senza reload pagina mostra le stesse cose. ===== */
  function splitSegmentHtml(seg, idx){
    var room = seg.room || {};
    var photos = (room.photos && room.photos.length) ? room.photos : (room.first_photo ? [room.first_photo] : []);
    var ptot = ((seg.price && seg.price.total_formatted) || '') + '€';
    var nights = seg.nights || 0;
    var media = window.sbImg(photos[0]||'', window.SB_SIZES.mini, {alt: room.title})+
      photos.slice(1).map(function(p){ return '<img data-lightbox data-full="'+esc(p)+'" alt="" style="display:none" />'; }).join('');
    return '<div class="bk-included-room">'+
      media+
      '<div><b>Stay '+(idx+1)+' &middot; '+esc(room.title)+'</b><p>'+esc(seg.from_display)+' &rarr; '+esc(seg.to_display)+' &middot; '+nights+' night'+(nights===1?'':'s')+' &middot; '+esc(room.people||'')+' guests</p></div>'+
      '<div class="bk-included-price"><b>'+esc(ptot)+'</b></div>'+
    '</div>';
  }
  function renderSplitOffer(so, idx){
    /* Chiave modale unica per card: renderSplitOffer viene chiamata piu' volte quando ci
       sono piu' combinazioni Split Booking, e ognuna deve aprire il proprio "Show more". */
    var modalKey = 'descSplitBooking' + (idx!=null ? idx : '');
    var segs = so.segments || [];
    var sp = so.select_payload || {};
    var photos = (segs[0] && segs[0].room && segs[0].room.photos && segs[0].room.photos.length) ? segs[0].room.photos : (so.first_photo ? [so.first_photo] : []);
    /* "All Photos" sulla card principale: foto di TUTTE le stanze in split, non solo la prima. */
    var allPhotos = [];
    segs.forEach(function(s){
      var rp = (s.room && s.room.photos && s.room.photos.length) ? s.room.photos : (s.room && s.room.first_photo ? [s.room.first_photo] : []);
      rp.forEach(function(p){ if(p) allPhotos.push(p); });
    });
    if(!allPhotos.length) allPhotos = photos;
    /* descrizione completa per il bottone "Show more": registra anche le stanze dei
       segmenti (potrebbero non essere nell'elenco av corrente, riferendosi a finestre
       di date diverse). */
    segs.forEach(function(s){
      var r = s.room; if(!r || !r.room_id) return;
      MODALS['desc'+r.room_id] = { sub:'Accommodation', title:r.title, html:'<p>'+esc(r.description).replace(/\n/g,'<br>')+'</p>' };
    });
    /* "Show more" della card: il testo completo e' quello dell'offerta split stessa
       (spiega il perche' dello split), non la descrizione di una singola stanza. */
    MODALS[modalKey] = { sub:'Accommodation', title:'Split Booking', html:'<p>'+esc(so.description||'').replace(/\n/g,'<br>')+'</p>' };
    var ptot = ((so.price && so.price.total_formatted) || '') + '€';
    var pnig = money(so.price && so.price.per_night) + '€/night';
    var media = window.sbImg(allPhotos[0]||'', window.SB_SIZES.scheda, {alt: so.title||'Split Booking'})+
      allPhotos.slice(1).map(function(p){ return '<img data-lightbox data-full="'+esc(p)+'" alt="" style="display:none" />'; }).join('');
    return '<div class="bk-room">'+
      '<div class="bk-room-media"><span class="bk-room-badge">Split Booking</span>'+
        media+
        '<button class="bk-room-allphotos" type="button">All Photos</button></div>'+
      '<div class="bk-room-body">'+
        '<h3 style="font-size:24px;color:var(--ink);"><b>Split Booking</b>: '+esc(segs.map(function(s){ return (s.room && s.room.title) || ''; }).filter(Boolean).join(' + '))+'</h3>'+
        '<div class="bk-stars">'+STAR+STAR+STAR+STAR+STAR+'</div>'+
        '<p class="bk-room-desc">'+esc(so.description||'').replace(/\n/g,'<br>')+'</p>'+
        '<button type="button" class="bk-showmore" data-modal="'+esc(modalKey)+'">Show more</button>'+
        '<div class="bk-room-pay"><div class="bk-pay-top">'+
          '<div class="bk-pay-label"><span class="bk-radio"></span>Accommodation for '+segs.length+' consecutive stays</div>'+
          '<div class="bk-price"><b>'+esc(ptot)+'</b><small>'+esc(pnig)+'</small></div>'+
        '</div></div>'+
      '</div>'+
      '<div class="bk-room-included"><div class="bk-included-title">This offer includes '+segs.length+' stays</div>'+
        '<div class="bk-included-grid">'+segs.map(splitSegmentHtml).join('')+'</div>'+
        '<a class="bk-select-btn" href="#" data-room-id="'+esc(sp.room_id||'')+'" data-price="'+esc(sp.price!=null?sp.price:(so.price&&so.price.total))+'" data-pay="'+esc(sp.payment_inadvance_percent!=null?sp.payment_inadvance_percent:100)+'" data-split-ts="'+esc(sp.split_yes_timestamp||'')+'">Select offer</a>'+
        '<p class="bk-pay-note">'+esc(so.description||'')+'</p>'+
      '</div>'+
    '</div>';
  }
  function renderNoAvailability(availability, reqGuests){
    var reqHouses = (availability && availability.requested_houses) || 1;
    /* Combinazioni Split Booking multiple (server-side, via NEARBY_URL con houses/guests):
       a differenza del singolo split_offer grezzo dell'api-search, qui arrivano gia' TUTTE
       le combinazioni valide (capienza e case gia' filtrate lato server) - vedi ramo PHP. */
    function renderSplits(splits){
      return (splits || []).map(renderSplitOffer).join('');
    }
    /* Il messaggio (con l'eventuale lista "For these dates...") va renderizzato in UN SOLO
       colpo insieme agli Split Booking, non prima: aspettiamo la fetch di NEARBY_URL prima
       di scrivere qualunque cosa, cosi' non compare "No accommodation available" da solo
       per poi essere riscritto con la lista qualche secondo dopo. */
    function finish(windows, splits){
      var lead = 'No accommodation available for the selected dates.';
      var listHtml = '';
      if(windows && windows.length){
        lead += ' For these dates we have only these options:<br>';
        var items = windows.map(function(w, i){
          var opts = (w.options||[]).map(function(o){ return esc(o.title)+' ('+(o.people||0)+' adults)'; }).join(', ');
          /* Rilancia la ricerca su queste date esatte (1 casa, stessi ospiti richiesti). */
          var link = window.location.pathname+'?syncbooking_arrive='+encodeURIComponent(w.arrive_param||'')
            +'&syncbooking_depart='+encodeURIComponent(w.depart_param||'')
            +'&syncbooking_houses=1&syncbooking_guests='+encodeURIComponent(reqGuests||1);
          var line = '<a href="'+esc(link)+'">'+esc(w.from_display)+' to '+esc(w.to_display)+' we have '+opts+'</a>';
          if(i === windows.length-1) line += '.';
          return '<li>'+line+'</li>';
        });
        listHtml = '<ul class="bk-cap-options">' + items.join('') + '</ul>';
      }
      bkRooms.innerHTML = '<p class="co-subtitle co-subtitle-accommodation">'+lead+'</p>' + listHtml + renderSplits(splits);
    }
    var arr = tsUTC(dArrive.value), dep = tsUTC(dDepart.value);
    if(!arr || !dep){ finish([], []); return; }
    fetch(NEARBY_URL + '&arrival=' + arr + '&departure=' + dep + '&guests=' + encodeURIComponent(reqGuests||1) + '&houses=' + encodeURIComponent(reqHouses||1))
      .then(function(r){ return r.json(); })
      .then(function(res){ finish((res && res.windows) || [], (res && res.splits) || []); })
      .catch(function(){ finish([], []); });
  }
  function renderRooms(data){
    /* Le copie piccole arrivano con la risposta: da qui le vede anche sbImg(). */
    window.SBIMG = (data && data.images) || {};
    var av = data && data.availability ? (data.availability.available_rooms||[]) : [];
    var reqHouses = (data && data.availability && data.availability.requested_houses) || 1;
    var reqGuests = (data && data.request && data.request.guests) || 1;
    var dict = (data && data.services_dictionary) || {};
    var pg = document.getElementById('bk-page'); if(pg) pg.setAttribute('data-empty', av.length ? '0' : '1');
    var tt = document.getElementById('bk-rooms-title'); if(tt) tt.textContent = av.length ? 'Select your accommodation' : 'No accommodation available';
    if(!av.length){ renderNoAvailability(data && data.availability, reqGuests); return; }
    av.forEach(function(r){ if(!r.room_id) return; MODALS['desc'+r.room_id] = { sub:'Accommodation', title:r.title, html:'<p>'+esc(r.description).replace(/\n/g,'<br>')+'</p>' }; });
    /* tutte le combinazioni uniche da n case (mai la stessa coppia invertita); oltre la soglia di sicurezza
       (troppe case -> combinazioni troppe) si torna al taglio a blocchi consecutivi per capienza crescente.
       se il numero di case scelto non basta per gli ospiti (es. 5 persone, 1 stanza), si prova con 1 casa
       in piu', poi 2 in piu', ecc. finche' non si trova una combinazione valida */
    var groups=[];
    for(var n=Math.max(1,reqHouses); n<=av.length && !groups.length; n++){
      var nCombos=1; for(var ci=0;ci<n;ci++) nCombos=nCombos*(av.length-ci)/(ci+1);
      var combos;
      if(n===1 || nCombos<=500){ combos=combinations(av,n); }
      else {
        var avSorted=av.slice().sort(function(a,b){ return (a.people||0)-(b.people||0); });
        combos=[]; for(var i=0;i+n<=avSorted.length;i+=n) combos.push(avSorted.slice(i,i+n));
      }
      var byPeople={};
      combos.forEach(function(c){
        var people=c.reduce(function(s,gr){ return s+(gr.people||0); },0);
        if(people<reqGuests) return;
        (byPeople[people]=byPeople[people]||[]).push(c);
      });
      /* stanze singole (1 casa): tutte. Multi-casa: al massimo 2 per fascia di capienza totale */
      groups=Object.keys(byPeople).map(Number).sort(function(a,b){ return a-b; })
        .reduce(function(acc,people){ return acc.concat(n===1 ? byPeople[people] : byPeople[people].slice(0,2)); }, []);
    }
    /* nessuna combinazione, di nessuna dimensione, copre gli ospiti richiesti: mostra comunque
       le stanze disponibili (capienza minore), ordinate dalla piu' capiente, con un avviso */
    var noticeHtml='';
    if(!groups.length){
      if(!av.length){ bkRooms.innerHTML='<p class="bk-lead">No accommodation available for the selected dates.</p>'; return; }
      groups=av.slice().sort(function(a,b){ return (b.people||0)-(a.people||0); }).map(function(r){ return [r]; });
      var capOptions=[]; av.forEach(function(r){ var p=r.people||0; if(p>0 && capOptions.indexOf(p)<0) capOptions.push(p); });
      capOptions.sort(function(a,b){ return b-a; });
      var base=window.location.pathname+'?syncbooking_arrive='+encodeURIComponent(dArrive.value)+'&syncbooking_depart='+encodeURIComponent(dDepart.value)+'&syncbooking_houses=1';
      var links=capOptions.map(function(cap){ return '<li><a href="'+base+'&syncbooking_guests='+cap+'"><b>'+cap+' adults in 1 room</b></a></li>'; }).join('');
      noticeHtml='<p class="bk-lead">We don\'t have accommodation for '+reqGuests+' guests in '+Math.max(1,reqHouses)+' room'+(Math.max(1,reqHouses)>1?'s':'')+'. Here are the available options with lower capacity:</p><ul class="bk-cap-options">'+links+'</ul>';
    }
    bkRooms.innerHTML = noticeHtml + groups.map(function(grp){
      var r=grp[0], isCombo=grp.length>1;
      var svcs=(r.services||[]).slice(0,5).map(function(id){ return (dict[id]&&dict[id].svg)||''; }).join('');
      var photos=(r.photos&&r.photos.length)?r.photos:(r.first_photo?[r.first_photo]:[]);
      var sp=r.select_payload||{};
      var comboTotal=0, comboPnightSum=0, comboIds=[];
      if(isCombo){
        grp.forEach(function(gr){
          comboTotal+=parseFloat(gr.price&&gr.price.total)||0;
          comboPnightSum+=parseFloat(gr.price&&gr.price.per_night)||0;
          comboIds.push((gr.select_payload&&gr.select_payload.room_id)||gr.room_id||'');
        });
      }
      /* prezzo mostrato: per la combo e' il totale di tutte le case + la media del prezzo/notte, non solo la prima stanza */
      var ptot=isCombo?(Math.round(comboTotal)+'€'):(((r.price&&r.price.total_formatted)||'')+'€');
      var pnig=isCombo?(money(comboPnightSum/grp.length)+'€/night (avg)'):(money(r.price&&r.price.per_night)+'€/night');
      var media=window.sbImg(photos[0]||'', window.SB_SIZES.scheda, {alt: r.title})+photos.slice(1).map(function(p){return '<img data-lightbox data-full="'+esc(p)+'" alt="" style="display:none" />';}).join('');
      var badge=isCombo?'<span class="bk-room-badge">'+grp.length+' Rooms</span>':'';
      var title=isCombo?(grp.length+' Houses'):r.title;
      var payLabel=isCombo?('Accommodation for '+grp.length+' units'):'Accommodation';
      var mainPay=isCombo?'':(
        '<a class="bk-select-btn" href="#" data-room-id="'+esc(sp.room_id||r.room_id||'')+'" data-price="'+esc(sp.price!=null?sp.price:(r.price&&r.price.total))+'" data-pay="'+esc(sp.payment_inadvance_percent!=null?sp.payment_inadvance_percent:100)+'">Select offer</a>'+
        '<p class="bk-pay-note">'+esc(r.stay&&r.stay.room_info)+'</p>'
      );
      var included='';
      if(isCombo){
        var rows=grp.map(function(gr,gi){
          var grPhotos=(gr.photos&&gr.photos.length)?gr.photos:(gr.first_photo?[gr.first_photo]:[]);
          var grPtot=((gr.price&&gr.price.total_formatted)||'')+'€', grPnig=money(gr.price&&gr.price.per_night)+'€/night';
          return '<div class="bk-included-room">'+
            '<img src="'+esc(grPhotos[0]||'')+'" alt="'+esc(gr.title)+'" />'+
            '<div><b>Room '+(gi+1)+' &middot; '+esc(gr.title)+'</b><p>'+esc(gr.people||'')+' guests</p></div>'+
            '<div class="bk-included-price"><b>'+esc(grPtot)+'</b><small>'+esc(grPnig)+'</small></div>'+
          '</div>';
        }).join('');
        included='<div class="bk-room-included"><div class="bk-included-title">This offer includes '+grp.length+' rooms</div>'+
          '<div class="bk-included-grid">'+rows+'</div>'+
          '<a class="bk-select-btn" href="#" data-room-id="'+esc(comboIds.join(','))+'" data-price="'+esc(comboTotal)+'" data-pay="'+esc(sp.payment_inadvance_percent!=null?sp.payment_inadvance_percent:100)+'">Select offer</a>'+
          '<p class="bk-pay-note">'+esc(r.stay&&r.stay.room_info)+'</p>'+
        '</div>';
      }
      return '<div class="bk-room">'+
        '<div class="bk-room-media">'+badge+media+'<button class="bk-room-allphotos" type="button">All Photos</button></div>'+
        '<div class="bk-room-body">'+
          '<h3 style="font-size:24px;color:var(--ink);">'+esc(title)+'</h3>'+
          '<div class="bk-stars">'+STAR+STAR+STAR+STAR+STAR+'</div>'+
          '<p class="bk-room-desc">'+esc(r.description).replace(/\n/g,'<br>')+'</p>'+
          '<button type="button" class="bk-showmore" data-modal="'+esc('desc'+(r.room_id||''))+'">Show more</button>'+
          '<div class="bk-amen-row">'+svcs+'<span class="bk-showall" data-modal="comfort">Show all Services</span></div>'+
          '<div class="bk-room-pay"><div class="bk-pay-top"><div class="bk-pay-label"><span class="bk-radio"></span>'+esc(payLabel)+'</div>'+
            '<div class="bk-price"><b>'+esc(ptot)+'</b><small>'+esc(pnig)+'</small></div></div>'+
            mainPay+
          '</div>'+
        '</div>'+
        included+
      '</div>';
    }).join('');
  }
  function doSearch(e){
    if(e) e.preventDefault();
    apply();   /* commit eventuale selezione date non ancora confermata con "Apply" */
    var arrive=dArrive.value, depart=dDepart.value;
    var houses=(bkForm.querySelector('[name=syncbooking_houses]')||{}).value||1;
    var guests=(bkForm.querySelector('[name=syncbooking_guests]')||{}).value||1;
    var arr=tsUTC(arrive), dep=tsUTC(depart);
    if(!arr||!dep){ bkForm.submit(); return; }   /* senza date valide: submit normale */
    bkRooms.style.opacity='0.45';
    fetch(<?php echo wp_json_encode( syncbooking_api_url( 'search' ) ); ?>, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:new URLSearchParams({arrival:arr, departure:dep, accommodation:ACCOMMODATION, houses:houses, guests:guests}).toString()})
      .then(function(r){ return r.json(); })
      .then(function(data){
        renderRooms(data);
        bkRooms.style.opacity='';
        /* URL pulita: solo i 4 parametri canonici, niente residui di query string precedenti */
        try{ var u=new URL(window.location.href.split('?')[0]);
          u.searchParams.set('syncbooking_arrive',arrive); u.searchParams.set('syncbooking_depart',depart);
          u.searchParams.set('syncbooking_houses',houses); u.searchParams.set('syncbooking_guests',guests);
          history.pushState({},'',u.toString()); }catch(_){}
        var sec=bkRooms.closest('.bk-section'); if(sec) sec.scrollIntoView({behavior:'smooth',block:'start'});
      })
      .catch(function(){ bkForm.submit(); });   /* errore: fallback al reload */
  }
  if(bkForm && bkRooms){ bkForm.addEventListener('submit', doSearch); }

  /* ===== "Select offer" -> redirect al checkout (cart) su booking.syncbooking.com ===== */
  var CHECKOUT = { pid: <?php echo wp_json_encode((string) $wp_pid); ?> };
  document.addEventListener('click', function(e){
    var btn = e.target.closest('.bk-select-btn');
    if(!btn) return; e.preventDefault();
    var roomId  = btn.getAttribute('data-room-id');
    var price   = Math.round((parseFloat(btn.getAttribute('data-price')) || 0) * 100) / 100;
    var pay     = parseFloat(btn.getAttribute('data-pay')) || 100;
    var splitTs = btn.getAttribute('data-split-ts'); /* Split Booking: notte di confine tra i 2 soggiorni */
    var arr = tsUTC(dArrive.value), dep = tsUTC(dDepart.value);
    if(!arr || !dep){ var dc=document.getElementById('bkDatesBtn'); if(dc) dc.click(); return; }
    if(!roomId || price <= 0) return;
    var topay = Math.round(price * pay / 100 * 100) / 100;
    window.location.href = 'https://booking.syncbooking.com/cart/?add-to-cart=' + encodeURIComponent(CHECKOUT.pid)
      + '&arrive=' + arr + '&departure=' + dep + '&room_id=' + encodeURIComponent(roomId)
      + '&totalreal=' + price + '&totaltopay=' + topay
      + (splitTs ? '&split_yes_timestamp=' + encodeURIComponent(splitTs) : '');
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

<?php if (!empty($sup_wa)) : ?>
<!-- ============ WhatsApp floating button ============ -->
<style>
  .wa-float{position:fixed;right:24px;bottom:24px;z-index:2147483200;width:48px;height:48px;border-radius:50%;background:#25d366;display:flex;align-items:center;justify-content:center;box-shadow:0 10px 30px -8px rgba(37,211,102,.6);transition:transform .25s,box-shadow .25s;}
  .wa-float:hover{transform:scale(1.07);box-shadow:0 14px 36px -8px rgba(37,211,102,.75);}
  .wa-float svg{width:27px;height:27px;fill:#fff;}
  @media(max-width:768px){.wa-float{width:44px;height:44px;right:16px;bottom:16px;}.wa-float svg{width:24px;height:24px;}}
</style>
<a class="wa-float" href="https://wa.me/<?php echo esc_attr($sup_wa); ?>?text=Hi" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 0 1 8.413 3.488 11.824 11.824 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.518 5.26l-.999 3.648 3.78-.945-.011.738zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
</a>
<?php endif; ?>
</body>
</html>
