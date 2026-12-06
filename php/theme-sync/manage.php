<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
/**
 * Manage/Retrieve booking page — pagina UNICA self-contained (stesso schema della booking).
 * Header/footer dal site.js del tema via window.SBTW_CONFIG. Recupero prenotazione
 * via email (POST a api-send-email), JS inline. Solo testi/dati struttura dinamici.
 * Design: replica 1:1 del mockup theme01 retrieve-booking.html (v16.0).
 */
include syncbooking_PLUGIN_DIR . 'php/theme-sync/functions/common_functions.php';

$sb_css_base = syncbooking_PLUGIN_URL . 'php/theme-sync/css/';
$sb_ver      = '?v=' . syncbooking_PLUGIN_VERSION;
$sb_site_css = $sb_css_base . 'syncbooking_site.css' . $sb_ver;
$sb_site_js  = syncbooking_PLUGIN_URL . 'php/theme-sync/js/syncbooking_site.js' . $sb_ver;

/* ---- SBTW_CONFIG per site.js (header/footer/menu): stessa identica fonte e
        stessa logica di booking.php (syncbooking_build_sbtw_config in
        common_functions.php), cosi' le due pagine hanno SEMPRE header/footer
        identici (stesso menu, stessi contatti, stesso brand). ---- */
$sb_page_lang = get_post_meta(get_queried_object_id(), '_syncbooking_lang', true);
if (!$sb_page_lang) { $sb_page_lang = 'en'; }
$api          = syncbooking_booking_api($structure_id, $sb_page_lang);
$st           = $api['structure'] ?? [];
$sbtw_config  = syncbooking_build_sbtw_config($st, $structure_name, $logo_link, $booking_page_url);
$api_retrivedata = $structure_data['api_retrivedata'] ?? '';

/* Numero WhatsApp per la nota sidebar + bottone flottante: stessa fonte del
   resto della config sopra (nessuna chiamata separata). */
$sup_phone = $st['contact']['phone_number'] ?? '';
$sup_wa    = preg_replace('/[^0-9]/', '', $sup_phone);
$structure_disp = $st['name'] ?? $structure_name;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1" />
<title><?php echo esc_html('Retrieve your booking – ' . $structure_disp); ?></title>
<?php $fav = $st['brand']['logo_link'] ?? $logo_link; if (!empty($fav)) : ?><link rel="icon" href="<?php echo esc_url($fav); ?>" /><?php endif; ?>
<?php $sb_fonts = function_exists( 'syncbooking_fonts_style_src' ) ? syncbooking_fonts_style_src() : syncbooking_PLUGIN_URL . 'php/theme-sync/fonts/fonts.css'; ?>
<link href="<?php echo esc_url( $sb_fonts ); ?>" rel="stylesheet" />
<?php
  // Foglio di stile di questa pagina: quello del tema quando il tema SyncBooking e'
  // attivo (cosi' una modifica spinta nel tema arriva anche qui, senza scaricare
  // niente e senza un rilascio del plugin), altrimenti la copia dentro al plugin.
  $sb_page_css = function_exists('syncbooking_booking_css_src') ? syncbooking_booking_css_src() : $sb_site_css;
  ?>
<link rel="stylesheet" href="<?php echo esc_url($sb_page_css); ?>" />
<?php $sb_color_css = function_exists('syncbooking_color_css') ? syncbooking_color_css() : ''; if ($sb_color_css) { echo '<style id="sbk-colors">' . $sb_color_css . '</style>'; } ?>
<style>
  /* ===== Retrieve booking page: replica 1:1 del mockup theme01 retrieve-booking.html. ===== */
  .rb-page{padding-top:74px;min-height:100vh;}
  .rb-body{padding:clamp(20px,2.4vw,32px) 0 clamp(70px,8vw,110px);}
  .rb-grid{display:grid;grid-template-columns:minmax(0,1fr) 380px;gap:clamp(36px,4vw,64px);align-items:start;}
  @media(max-width:880px){.rb-grid{grid-template-columns:1fr;}}

  .rb-card{background:#fff;border:1px solid var(--line);padding:clamp(30px,3.4vw,48px);}
  .rb-card .sbtw-overline{color:var(--rose);display:block;margin-bottom:14px;}
  .rb-card h2{font-family:var(--serif);font-weight:500;font-size:clamp(26px,3vw,36px);color:var(--ink);margin:0 0 12px;}
  .rb-card .rb-lead{color:var(--muted);font-size:15px;line-height:1.75;margin-bottom:30px;text-wrap:pretty;}
  .rb-field{display:flex;flex-direction:column;gap:8px;margin-bottom:22px;}
  .rb-field label{font-family:var(--sans);font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;color:var(--muted);}
  .rb-field input{font-family:var(--serif);font-size:18px;color:var(--ink);background:var(--bg);border:1px solid var(--line);padding:16px 18px;outline:none;transition:border-color .25s;width:100%;}
  .rb-field input:focus{border-color:var(--green);}
  .rb-submit{-webkit-appearance:none;appearance:none;border:0;cursor:pointer;width:100%;background:var(--green);color:#fff;font-family:var(--sans);font-weight:500;font-size:12px;letter-spacing:.22em;text-transform:uppercase;padding:18px 28px;transition:background .3s;display:flex;align-items:center;justify-content:center;gap:10px;}
  .rb-submit:hover{background:var(--green-deep);}
  .rb-hint{font-family:var(--sans);font-size:13px;color:var(--muted);line-height:1.7;margin-top:20px;padding-top:20px;border-top:1px solid var(--line);}

  .rb-result{background:#fff;border:1px solid var(--line);padding:clamp(30px,3.4vw,48px);}
  .rb-check{width:54px;height:54px;border-radius:50%;background:rgba(122,138,90,.14);display:flex;align-items:center;justify-content:center;margin-bottom:22px;}
  .rb-check svg{width:26px;height:26px;stroke:var(--green);}
  .rb-result h2{font-family:var(--serif);font-weight:500;font-size:clamp(24px,2.8vw,32px);color:var(--ink);margin:0 0 12px;}
  .rb-result p{color:var(--muted);font-size:15px;line-height:1.75;}
  .rb-result .rb-email{color:var(--ink);font-weight:500;}
  .rb-again{margin-top:24px;font-family:var(--sans);font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:var(--green);background:none;border:0;cursor:pointer;padding:0;text-decoration:underline;text-underline-offset:4px;}

  .rb-explain{background:#fff;border:1px solid var(--line);padding:30px 28px;}
  .rb-explain .sbtw-overline{display:block;margin-bottom:18px;color:var(--rose);}
  .rb-steps{display:flex;flex-direction:column;gap:22px;}
  .rb-step{display:flex;gap:16px;}
  .rb-step .rb-num{flex:0 0 auto;width:34px;height:34px;border-radius:50%;border:1px solid var(--green);color:var(--green);font-family:var(--serif);font-size:17px;display:flex;align-items:center;justify-content:center;}
  .rb-step b{font-family:var(--sans);font-size:13px;letter-spacing:.04em;color:var(--ink);display:block;margin-bottom:5px;}
  .rb-step p{font-size:13.5px;color:var(--muted);line-height:1.65;}
  .rb-note{margin-top:26px;padding-top:22px;border-top:1px solid var(--line);font-size:12.5px;color:var(--muted);line-height:1.7;}
  .rb-note a{color:var(--green);}
</style>
</head>
<body class="sbtw" data-page="booking">

<div class="rb-page">
  <section class="rb-body">
  <div class="sbtw-wrap">
    <div class="rb-grid">

        <div class="rb-main">
          <!-- form state -->
          <div class="rb-card" id="rbCard">
            <span class="sbtw-overline"><?php echo esc_html(syncbooking_custom_translate('Find my reservation')); ?></span>
            <h2><?php echo esc_html(syncbooking_custom_translate('Enter your booking email')); ?></h2>
            <p class="rb-lead"><?php echo esc_html(syncbooking_custom_translate("Use the same email address you provided during the booking. We'll send a secure link with your reservation details to that address.")); ?></p>
            <form id="rbForm" novalidate>
              <div class="rb-field">
                <label for="rbEmail"><?php echo esc_html(syncbooking_custom_translate('Email address')); ?></label>
                <input type="email" id="rbEmail" name="email" placeholder="name@example.com" autocomplete="email" required />
              </div>
              <button type="submit" class="rb-submit">
                <?php echo esc_html(syncbooking_custom_translate('Retrieve booking')); ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
              </button>
            </form>
            <p class="rb-hint"><?php echo esc_html(syncbooking_custom_translate("Booked through a different property? You can still retrieve any reservation made on a SyncBooking-powered site — just enter the email you used at checkout.")); ?></p>
          </div>

          <!-- confirmation state -->
          <div class="rb-result" id="rbResult" hidden>
            <div class="rb-check"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></div>
            <h2><?php echo esc_html(syncbooking_custom_translate('Check your inbox')); ?></h2>
            <p><?php echo esc_html(syncbooking_custom_translate('If a reservation linked to')); ?> <span class="rb-email" id="rbEmailOut">your email</span> <?php echo esc_html(syncbooking_custom_translate("exists, we've sent a secure link with all the details. The link is valid for 30 minutes.")); ?></p>
            <button type="button" class="rb-again" id="rbAgain"><?php echo esc_html(syncbooking_custom_translate('Use a different email')); ?></button>
          </div>

          <!-- error state (email not linked to any booking) -->
          <div class="rb-result" id="rbError" hidden>
            <p id="rbErrorMsg"><?php echo esc_html(syncbooking_custom_translate("Oops! Something went wrong. This email isn't linked to any booking. If you don't remember which email you used, please contact the property directly.")); ?></p>
            <button type="button" class="rb-again" id="rbAgainErr"><?php echo esc_html(syncbooking_custom_translate('Try again')); ?></button>
          </div>
        </div>

        <!-- explainer sidebar -->
        <aside class="rb-explain">
          <span class="sbtw-overline"><?php echo esc_html(syncbooking_custom_translate('How it works')); ?></span>
          <div class="rb-steps">
            <div class="rb-step">
              <div class="rb-num">1</div>
              <div><b><?php echo esc_html(syncbooking_custom_translate('Enter your email')); ?></b><p><?php echo esc_html(syncbooking_custom_translate("The address used when you completed the booking on the property's website.")); ?></p></div>
            </div>
            <div class="rb-step">
              <div class="rb-num">2</div>
              <div><b><?php echo esc_html(syncbooking_custom_translate('Receive a secure link')); ?></b><p><?php echo esc_html(syncbooking_custom_translate('We email a private link to view your reservation — no password needed.')); ?></p></div>
            </div>
            <div class="rb-step">
              <div class="rb-num">3</div>
              <div><b><?php echo esc_html(syncbooking_custom_translate('Review & manage')); ?></b><p><?php echo esc_html(syncbooking_custom_translate('Open the link to see your dates, accommodation, and payment summary.')); ?></p></div>
            </div>
          </div>
          <?php if (!empty($sup_phone)) : ?>
          <p class="rb-note"><?php echo esc_html(syncbooking_custom_translate("Can't find your reservation? Contact the property directly on")); ?> <a href="https://wa.me/<?php echo esc_attr($sup_wa); ?>?text=Hi" target="_blank" rel="noopener">WhatsApp</a> <?php echo esc_html(syncbooking_custom_translate('or by phone and our team will help you retrieve it.')); ?></p>
          <?php endif; ?>
        </aside>

    </div>
  </div>
  </section>
</div>

<?php if (!empty($sup_phone)) : ?>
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

<script>
(function(){
  var EMAIL = {
    code: <?php echo wp_json_encode($api_retrivedata); ?>,
    endpoint: <?php echo wp_json_encode(syncbooking_api_url('send-email')); ?>,
    /* Three sends an hour to one address, and the endpoint answers HTTP 200
       either way, with the refusal in "error". Read on the status alone, a
       refused send looked exactly like a sent one and the visitor waited for an
       email that never left. */
    testi: {
      generico: <?php echo wp_json_encode(syncbooking_custom_translate("Oops! Something went wrong. This email isn't linked to any booking. If you don't remember which email you used, please contact the property directly.")); ?>,
      troppi:   <?php echo wp_json_encode(syncbooking_custom_translate('You have already asked for this link a few times. Please wait an hour and try again, or contact the property directly.')); ?>
    }
  };
  var form     = document.getElementById('rbForm');
  var card     = document.getElementById('rbCard');
  var result   = document.getElementById('rbResult');
  var errBox   = document.getElementById('rbError');
  var errMsg   = document.getElementById('rbErrorMsg');
  var emailIn  = document.getElementById('rbEmail');
  var emailOut = document.getElementById('rbEmailOut');
  var again    = document.getElementById('rbAgain');
  var againErr = document.getElementById('rbAgainErr');
  if (!form) return;

  function showForm(){
    result.hidden = true;
    errBox.hidden = true;
    card.hidden = false;
    emailIn.value = '';
    emailIn.style.borderColor = '';
    emailIn.focus();
  }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    var email = (emailIn.value || '').trim();
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      emailIn.focus(); emailIn.style.borderColor = '#b4564a'; return;
    }
    fetch(EMAIL.endpoint, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({email:email, code:EMAIL.code}).toString()})
      .then(function(r){
        return r.json().then(function(d){ return { ok: r.ok, dati: d }; },
                            function(){ return { ok: r.ok, dati: null }; });
      })
      .then(function(res){
        card.hidden = true;
        var dati = res.dati;
        var fallito = !res.ok || !dati || dati.error || dati.success === false;
        if (!fallito) {
          emailOut.textContent = email;
          result.hidden = false;
          return;
        }
        var messaggio = EMAIL.testi.generico;
        if (dati && typeof dati.error === 'string' && /too many requests/i.test(dati.error)) {
          messaggio = EMAIL.testi.troppi;
        }
        if (errMsg) { errMsg.textContent = messaggio; }
        errBox.hidden = false;
      })
      .catch(function(){ card.hidden = true; errBox.hidden = false; });
  });
  if (again) again.addEventListener('click', showForm);
  if (againErr) againErr.addEventListener('click', showForm);
})();
</script>

<?php if (!empty($sbtw_config)) : ?>
<script>window.SBTW_CONFIG = <?php echo wp_json_encode($sbtw_config); ?>;</script>
<?php endif; ?>
<script src="<?php echo esc_url($sb_site_js); ?>"></script>
<script>
(function(){
  var home = <?php echo wp_json_encode(home_url('/')); ?>;
  function fix(){ document.querySelectorAll('#hdr .sbtw-logo, footer .sbtw-logo').forEach(function(a){ a.setAttribute('href', home); }); }
  fix(); setTimeout(fix, 60);
})();
</script>
</body>
</html>
