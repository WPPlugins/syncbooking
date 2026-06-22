<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
/**
 * Manage booking page — pagina UNICA self-contained (stesso schema della booking).
 * Header/footer dal site.js del tema via window.SBTW_CONFIG. Recupero prenotazione
 * via email (POST a api-send-email), JS inline. Solo testi/dati struttura dinamici.
 */
include syncbooking_PLUGIN_DIR . 'php/theme-sync/functions/common_functions.php';

$sb_css_base = syncbooking_PLUGIN_URL . 'php/theme-sync/css/';
$sb_site_css = (class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.css') : '') ?: ($sb_css_base . 'theme01-site.css');
$sb_site_js  = (class_exists('Syncbooking_Theme_Assets') ? Syncbooking_Theme_Assets::asset_url('assets/site.js')  : '') ?: (syncbooking_PLUGIN_URL . 'php/theme-sync/js/theme01-site.js');

/* ---- SBTW_CONFIG per site.js (header/footer) dai dati struttura (opzioni) ---- */
$nav = [];
foreach (($structure_data ?? []) as $k => $v) {
    if (strpos((string)$k, 'menu') !== false) {
        $mi = json_decode($v, true);
        if (!empty($mi['name_text']) && !empty($mi['name_link'])) {
            $nav[] = ['type' => 'link', 'label' => $mi['name_text'], 'href' => $mi['name_link']];
        }
    }
}
$clean = function ($v) { return ($v === '#' || $v === null) ? '' : $v; };
$sbtw_config = [
    'brand' => ['name' => $structure_name, 'logo' => $logo_link, 'logoFooter' => $logo_link, 'bookingUrl' => $booking_page_url ?: '#'],
    'colors' => syncbooking_color_palette(),
    'nav' => $nav,
    'languages' => [['code' => 'EN', 'name' => 'English', 'href' => '#']],
    'langInlineCount' => 2,
    'footer' => [
        'addressTitle' => $structure_name,
        'addressHref'  => $gmap_link ?: '#',
        'addressLines' => array_values(array_filter([$site_url_page ? preg_replace('#^https?://#', '', rtrim((string)$site_url_page, '/')) : ''])),
        'contactsTitle' => 'Contacts', 'phones' => [], 'email' => '', 'socialTitle' => 'Stay in touch',
        'whatsapp' => '', 'facebook' => $clean($facebook_link), 'instagram' => $clean($instagram_link),
        'legal' => '© ' . date('Y') . ' ' . $structure_name,
        'privacyLabel' => 'Privacy Policy', 'privacyHref' => '#',
        'poweredLabel' => 'Powered by SyncBooking', 'poweredHref' => 'https://syncbooking.com',
    ],
];
$api_retrivedata = $structure_data['api_retrivedata'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1" />
<title><?php echo esc_html('Manage booking – ' . $structure_name); ?></title>
<?php if (!empty($logo_link)) : ?><link rel="icon" href="<?php echo esc_url($logo_link); ?>" /><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="<?php echo esc_url($sb_site_css); ?>" />
<link rel="stylesheet" href="<?php echo esc_url($sb_css_base . 'booking-bk.css'); ?>?v=<?php echo esc_attr(syncbooking_PLUGIN_VERSION); ?>" />
<?php $sb_color_css = function_exists('syncbooking_color_css') ? syncbooking_color_css() : ''; if ($sb_color_css) { echo '<style id="sbk-colors">' . $sb_color_css . '</style>'; } ?>
<style>
.sbk-mng{max-width:640px;margin:0 auto;padding:130px 20px 80px;}
.sbk-mng-card{background:#fff;border:1px solid var(--line);box-shadow:0 24px 60px -34px rgba(45,24,22,.45);padding:clamp(28px,4vw,48px);}
.sbk-mng-card .sbtw-overline{color:var(--rose);}
.sbk-mng-card h1{font-family:var(--serif);font-size:clamp(26px,3vw,34px);color:var(--ink);margin:6px 0 14px;font-weight:500;}
.sbk-mng-card p.lead{color:var(--muted);font-size:15px;line-height:1.7;margin-bottom:26px;}
.sbk-mng-field{display:flex;flex-direction:column;gap:12px;}
.sbk-mng-field input[type=email]{font-family:var(--serif);font-size:18px;color:var(--ink);background:transparent;border:1px solid var(--line);padding:15px 18px;outline:none;width:100%;}
.sbk-mng-field input[type=email]:focus{border-color:var(--header-red);}
.sbk-mng-field input[type=submit]{cursor:pointer;border:0;background:var(--header-red);color:#fff;font-family:var(--sans);font-weight:500;font-size:12px;letter-spacing:.2em;text-transform:uppercase;padding:15px 26px;transition:background .3s;}
.sbk-mng-field input[type=submit]:hover{background:var(--header-red-deep);}
.sbk-mng-msg{display:none;margin-top:18px;padding:14px 18px;font-family:var(--sans);font-size:14px;line-height:1.6;}
.sbk-mng-ok{background:#eef6ee;color:#2f6b32;border:1px solid #cfe6cf;}
.sbk-mng-err{background:#fbeeee;color:#9b3b3b;border:1px solid #efcccc;}
</style>
</head>
<body class="sbtw" data-page="manage">

<div class="sbk-mng">
  <div class="sbk-mng-card">
    <span class="sbtw-overline"><?php echo esc_html(syncbooking_custom_translate('Booking details')); ?></span>
    <h1><?php echo esc_html(syncbooking_custom_translate('Request Booking Details')); ?></h1>
    <p class="lead"><?php echo esc_html(syncbooking_custom_translate("Please enter your email. You will receive an email with all the booking details. If you don't remember the email used for the booking, please contact the property directly.")); ?></p>

    <div id="email_request_details">
      <form id="email-form_details" name="email-form" method="get" onsubmit="return false;">
        <div class="sbk-mng-field">
          <input type="email" name="email" data-name="Email" id="email_reset" maxlength="256"
                 placeholder="<?php echo esc_attr(syncbooking_custom_translate('Email')); ?>" required>
          <input type="submit" id="request_email_booking"
                 value="<?php echo esc_attr(syncbooking_custom_translate('REQUEST MY BOOKING')); ?>">
        </div>
      </form>
      <div class="w-form-done sbk-mng-msg sbk-mng-ok">
        <?php echo esc_html(syncbooking_custom_translate('Thank You! You will receive an Email with Booking Details!')); ?>
      </div>
      <div class="w-form-fail sbk-mng-msg sbk-mng-err">
        <?php echo esc_html(syncbooking_custom_translate("Oops! Something went wrong. This email isn't linked to any booking. If you don't remember which email you used, please contact the property directly.")); ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  var EMAIL = { code: <?php echo wp_json_encode($api_retrivedata); ?>, endpoint: 'https://booking.syncbooking.com/api-send-email/' };
  var btn = document.getElementById('request_email_booking');
  if(!btn) return;
  btn.addEventListener('click', function(e){
    e.preventDefault();
    var f = document.getElementById('email_reset'), email = (f.value||'').trim();
    var ok = document.querySelector('#email_request_details .w-form-done');
    var err = document.querySelector('#email_request_details .w-form-fail');
    if(ok) ok.style.display='none'; if(err) err.style.display='none';
    if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){ if(err) err.style.display='block'; return; }
    fetch(EMAIL.endpoint, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({email:email, code:EMAIL.code}).toString()})
      .then(function(r){ if(r.ok){ if(ok) ok.style.display='block'; } else { if(err) err.style.display='block'; } })
      .catch(function(){ if(err) err.style.display='block'; });
  });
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
