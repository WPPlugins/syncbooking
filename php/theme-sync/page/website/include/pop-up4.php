<?php
// ===============================
// Costruzione links di condivisione
// ===============================
// Titolo pagina
$page_title = wp_get_document_title();
if (!$page_title) {
    $page_title = get_bloginfo('name');
}

// URL corrente
$current_url = (is_ssl() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// Testo per share
$share_text = "Hi, here the booking link:";

// Encoding
$enc_url   = rawurlencode($current_url);
$enc_title = rawurlencode($page_title);
$enc_text  = rawurlencode($share_text);

// Links
$share_link_direct   = $current_url; // Copy link
$share_link_email    = 'mailto:?subject=' . rawurlencode("Booking link") . '&body=' . rawurlencode($share_text . " " . $current_url);

$share_link_whatsapp = 'https://wa.me/?text=' . rawurlencode($share_text . " " . $current_url);

// Telgram
$share_link_telegram = 'https://t.me/share/url?url=' . $enc_url;

// Facebook
$share_link_facebook = 'https://www.facebook.com/sharer/sharer.php?u=' . $enc_url;
?>

  <div id="syncbooking-pop-up-share" style="display:none;opacity:0" class="syncbooking_pop_up_share">
    <div class="w-layout-blockcontainer container pop-up-container w-container">
      <div class="pop-up-inner">
        <div class="content-wrap-pop">
          <div data-w-id="f12d742d-ff2a-0eae-00b4-e1dbd34388b8" class="sticky-block">
            <h2 class="title_amenities align-center">Share<br></h2>
            <div data-w-id="f12d742d-ff2a-0eae-00b4-e1dbd34388bc" class="close w-embed"><svg viewbox="0 0 24 24" class="dp1py8nq"><svg viewbox="0 0 24 24" fill="currentColor" stroke="currentColor" class="r5j30rpn">
                  <path d="M.75 23.249l22.5-22.5m0 22.5L.75.749" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" class="srggtnjo"></path>
                </svg></svg></div>
          </div>
          <div class="_16px-text">Easily share your booking link with friends or family so everyone can stay updated and plan the perfect stay together.</div>
          <h3 class="title_amenities">Share Link<br></h3>
          <div class="pop-up-share">
            <div class="pop-row-share">
              <a id="copy_link" href="<?php echo $share_link_direct; ?>" class="sharetext">Copy the Link</a>
              <a id="copy_email" href="<?php echo $share_link_email; ?>" class="sharetext w-node-_961e9939-0698-1b31-3845-3d841dc12c45-d8c9dc7f">Email</a>
            </div>
            <div class="pop-row-share">
              <a id="copy_whatsapp" href="<?php echo $share_link_whatsapp; ?>" target="_blank" class="sharetext">WhatsAPP</a>
              <a id="copy_telegram" href="<?php echo $share_link_telegram; ?>" target="_blank" class="sharetext w-node-_586eee8b-4f39-6cd7-d95d-772c8c53319d-d8c9dc7f">Telegram</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
