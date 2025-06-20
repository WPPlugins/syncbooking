<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
//------------------------------------------------------------------
// Decodifica amenities
$amenities = json_decode($amenities, true);

// Filtra quelli con 'checked' = true
$checkedAmenities = array_filter($amenities, function($amenity) {
    return $amenity['checked'] === true;
});

// Raggruppa per categorie, mantenendo tutto il record
$categories = [];
foreach ($checkedAmenities as $amenity) {
    $categories[$amenity['category']][] = $amenity;
}

// Salva e rimuovi 'With no charge' e 'With additional charge'
$withoutSupplement = $withSupplement = null;
if (isset($categories['With no charge'])) {
    $withoutSupplement = $categories['With no charge'];
    unset($categories['With no charge']);
}
if (isset($categories['With additional charge'])) {
    $withSupplement = $categories['With additional charge'];
    unset($categories['With additional charge']);
}

// Ordina alfabeticamente il resto
ksort($categories);

// Riaggiungi 'With no charge' e 'With additional charge' in fondo
if ($withoutSupplement !== null) {
    $categories['With no charge'] = $withoutSupplement;
}
if ($withSupplement !== null) {
    $categories['With additional charge'] = $withSupplement;
}

//------------------------------------------------------------------
// Decodifica rooms_amenities
$rooms_amenities = json_decode($rooms_amenities, true);

// Filtra quelli con 'checked' = true
$checkedRoomsAmenities = array_filter($rooms_amenities, function($rooms_amenity) {
    return $rooms_amenity['checked'] === true;
});

// Raggruppa per categorie, mantenendo tutto il record
$room_categories = [];
foreach ($checkedRoomsAmenities as $rooms_amenity) {
    $room_categories[$rooms_amenity['category']][] = $rooms_amenity;
}

// Salva e rimuovi 'With no charge' e 'With additional charge'
$roomWithoutSupplement = $roomWithSupplement = null;
if (isset($room_categories['With no charge'])) {
    $roomWithoutSupplement = $room_categories['With no charge'];
    unset($room_categories['With no charge']);
}
if (isset($room_categories['With additional charge'])) {
    $roomWithSupplement = $room_categories['With additional charge'];
    unset($room_categories['With additional charge']);
}

// Ordina alfabeticamente il resto
ksort($room_categories);

// Riaggiungi 'With no charge' e 'With additional charge' in fondo
if ($roomWithoutSupplement !== null) {
    $room_categories['With no charge'] = $roomWithoutSupplement;
}
if ($roomWithSupplement !== null) {
    $room_categories['With additional charge'] = $roomWithSupplement;
}


?>
<!-- POP UP FUNCTIONS -->
<div id="syncbooking-pop-up1" style="display:none;opacity:0" class="syncbooking_pop_up">
    <div class="w-layout-blockcontainer container pop-up-container w-container">
      <div class="pop-up-inner">
        <div class="content-wrap-pop">
          <div class="sticky-block">
            <h2 class="h3-20px align-center"><?php echo esc_url(syncbooking_custom_translate("Amenities & Services"));?><br></h2>
            <div data-w-id="a926a0e0-8974-7468-6b87-268ea49c9686" class="close w-embed"><svg viewbox="0 0 24 24" class="dp1py8nq"><svg viewbox="0 0 24 24" fill="currentColor" stroke="currentColor" class="r5j30rpn">
                  <path d="M.75 23.249l22.5-22.5m0 22.5L.75.749" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" class="srggtnjo"></path>
                </svg></svg></div>
          </div>
          <div class="_16px-text"><?php echo esc_url(syncbooking_custom_translate("Below you will find the amenities available in each accommodation of the property. All amenities are divided by category. If you have any questions, please do not hesitate to contact us."));?></div>
          <div class="pop-up-content-block">
            <?php

            foreach ($room_categories as $category => $values) {

            ?>
              <h3 class="h3-20px"><?php echo esc_html($category); ?><br></h3>
              <?php 
                  foreach ($values as $value) {
                    $name = $value['value'] ?? '';
                    $paid = $value['paid'] ?? 0;
                    $info = $value['info'] ?? '';

                    $text = "";
                        // Testo da mostrare
                        if ($paid == 1) {

                        } else {

                        }

                        // Se c'è info aggiungila
                        if (strlen($info) > 3) {
                          $text .= " (" . htmlspecialchars($info) . ")";
                        }
              ?>
              <div class="pop-row">
                <div class="_16px-text"><?php echo esc_html($name); ?></div>
                <?php if (strlen($text) > 3) { ; ?><div class="text-14px-grey-v2"><?php echo esc_url(syncbooking_custom_translate($text)); ?></div><?php } ; ?>
              </div>
              <?php 
                  }
              ?>
            <?php
            }
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div id="syncbooking-pop-up2" style="display:none;opacity:0" class="syncbooking_pop_up_2">
    <div class="w-layout-blockcontainer container pop-up-container w-container">
      <div class="pop-up-inner">
        <div class="content-wrap-pop">
          <div class="sticky-block">
            <h2 class="h3-20px align-center"><?php echo esc_url(syncbooking_custom_translate("Property Amenities")); ?><br></h2>
            <div id="close-2" data-w-id="62ba75dd-330a-6c78-d5c6-ce6beb196716" class="close_2 w-embed"><svg viewbox="0 0 24 24" class="dp1py8nq"><svg viewbox="0 0 24 24" fill="currentColor" stroke="currentColor" class="r5j30rpn">
                  <path d="M.75 23.249l22.5-22.5m0 22.5L.75.749" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" class="srggtnjo"></path>
                </svg></svg></div>
          </div>
          <div class="_16px-text"><?php echo esc_url(syncbooking_custom_translate("Below you will find the amenities available in the property. All amenities are divided by category. If you have any questions, please do not hesitate to contact us.")); ?></div>
          <div class="pop-up-content-block">
            <?php
            foreach ($categories as $category => $values) {
            ?>
              <h3 class="h3-20px"><?php echo esc_html($category); ?><br></h3>
              <?php 
                  foreach ($values as $value) {
                    $name = $value['value'] ?? '';
                    $paid = $value['paid'] ?? 0;
                    $info = $value['info'] ?? '';

                        // Testo da mostrare
                        if ($paid) {

                        } else {

                        }

                        // Se c'è info aggiungila
                        if (strlen($info) > 3) {
                          $text .= " (" . htmlspecialchars($info) . ")";
                        }
              ?>
              <div class="pop-row">
                <div class="_16px-text"><?php echo esc_html($name); ?></div>
                <div class="text-14px-grey-v2"><?php echo esc_url(syncbooking_custom_translate("$text")); ?></div>
              </div>
              <?php 
                  }
              ?>
            <?php
            }
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>