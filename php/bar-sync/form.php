<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
// Recupera tutte le pagine e filtra quelle con il template 'syncbooking-template.php'
$all_pages = get_pages();
$syncbooking_pages = array();
$syncbooking_link = '#'; // Default fallback

// 1. Prova a recuperare l'ID della Booking Page salvato
$selected_booking_page_id = get_option('syncbooking_booking_page');

// 2. Se esiste l'ID e la pagina è pubblicata, recupera l'URL
if ($selected_booking_page_id && get_post_status($selected_booking_page_id) === 'publish') {
    $booking_page_url = get_permalink($selected_booking_page_id);
} else {
    // 3. Se fallisce, cerca manualmente tra tutte le pagine quella col template 'syncbooking-template.php'
    $booking_page_url = '';
    $all_pages = get_pages();
    
    foreach ($all_pages as $page) {
        $template = get_post_meta($page->ID, '_wp_page_template', true);
        if ($template === 'syncbooking-template.php') {
            $booking_page_url = get_permalink($page->ID);
            break; // Appena la trovi, ti fermi
        }
    }
}

// Se è stata trovata almeno una pagina, ottieni il permalink
if (!empty($syncbooking_pages)) {
    $syncbooking_link = get_permalink($syncbooking_pages[0]->ID);
}


$contact_page_url = get_option('syncbooking_contact_page_url');

if ($contact_page_url) {

} else {
    $contact_page_url = "#";
}

$structure_data = get_option('syncbooking_website_data');
$total_rooms = $structure_data['total_rooms'] ?? "";
$accommodation_type = $structure_data['accommodation_type'] ?? "";

// Mappa singolare/plurale
$map = [
    'houses'   => ['sing' => 'house',   'plur' => 'houses'],
    'rooms'    => ['sing' => 'room',    'plur' => 'rooms'],
    'masserie' => ['sing' => 'masseria','plur' => 'masserie'],
    'suites'   => ['sing' => 'suite',   'plur' => 'suites'],
];

// Default di fallback
$need_str = $accommodation_type;

// Applica logica solo se l'accommodation_type è noto
if (isset($map[$accommodation_type])) {
    if ((int)$total_rooms > 1) {
        $need_str = $map[$accommodation_type]['plur'];
    } else {
        $need_str = $map[$accommodation_type]['sing'];
    }
}

// Prima lettera maiuscola
$need_str = ucfirst($need_str);

?>
   <div class="synkbooking_general">
    <div id="syncbooking_form" class="syncbooking_menu_footer w-node-_2b02a144-a29b-4ff1-0096-58c7c6edaf38-32c5e373 w-form">
      <form id="wf-form-syncbooking_form" name="wf-form-syncbooking_form" data-name="syncbooking_form" method="get" class="syncbooking_form w-node-_2b02a144-a29b-4ff1-0096-58c7c6edaf39-32c5e373" data-wf-page-id="67ed0dca7ac3acbb32c5e373" data-wf-element-id="2b02a144-a29b-4ff1-0096-58c7c6edaf39">
        <div class="syncbooking_fields_standard_1">
          <div class="syncbooking_fieldtitle">Arrival</div>
          <div id="wrap_dates" class="syncbooking_wrap_dates w-node-_018b25c0-f8a0-0985-3ea0-526ae5231a04-32c5e373">
            <div>
              <div id="syncbooking_arrive" class="syncbooking_text">12/04/2025</div><input class="custom-datepicker w-node-_82831996-5ff2-2121-e9d7-21ca8ccfe00d-32c5e373 w-input" maxlength="256" name="syncbooking_arrive" data-name="syncbooking_arrive" placeholder="Example Text" type="text" id="syncbooking_arrive_real_datepicker" required="">
            </div>
          </div>
        </div>
        <div class="syncbooking_fields_standard_1">
          <div class="syncbooking_fieldtitle">Nights</div><select id="syncbooking_nights" name="syncbooking_nights" data-name="syncbooking_nights" required="" class="syncbooking_select w-node-_5105b850-c388-054e-d406-f2ceaf2d9b9c-32c5e373 w-select">
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
            <option value="8">8</option>
            <option value="9">9</option>
            <option value="10">10</option>
            <option value="+10">+10</option>
          </select>
        </div>
        <div class="syncbooking_fields_standard_1" <?php //if (intval($total_rooms) == 1) echo 'style="display:none"'; ?>>
          <div class="syncbooking_fieldtitle"><?php echo esc_html("$need_str"); ?></div><select id="syncbooking_houses" name="syncbooking_houses" data-name="syncbooking_houses" required="" class="syncbooking_select w-node-fb710099-db7c-2639-34c4-66414496ad51-32c5e373 w-select">
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
            <option value="8">8</option>
            <option value="9">9</option>
            <option value="10">10</option>
            <option value="+10">+10</option>
          </select>
        </div>
        <div class="syncbooking_fields_standard_1">
          <div class="syncbooking_fieldtitle">Guests</div><select id="syncbooking_guests" name="syncbooking_guests" data-name="syncbooking_guests" required="" class="syncbooking_select w-node-_5d442d54-18e2-ae43-fd88-d4484719ab41-32c5e373 w-select">
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
            <option value="8">8</option>
            <option value="9">9</option>
            <option value="10">10</option>
            <option value="10+">10+</option>
          </select>
        </div>
        <div class="syncbooking_fields_standard_1">
          <div class="syncbooking_fieldtitle">Kids</div><select id="syncbooking_kids" name="syncbooking_kids" data-name="syncbooking_kids" required="" class="syncbooking_select w-node-_6771126d-816e-014d-1b5d-4b48f2c1f2f8-32c5e373 w-select">
            <option value="0">0</option>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
            <option value="8">8</option>
            <option value="9">9</option>
            <option value="10">10</option>
            <option value="10+">10+</option>
          </select>
        </div>
        <div class="syncbooking_fields_standard_1">
          <div class="syncbooking_fieldtitle"></div>
          <a id="syncbooking_form_button" href="#" class="syncbooking_button w-node-d0d400b3-b888-c85f-75dc-60d8b39199f1-32c5e373 w-button"><strong class="syncbooking_boldtext">Check availability</strong></a>
        </div>
      </form>
      <div class="w-form-done"></div>
      <div class="w-form-fail"></div>
    </div>
    <div id="syncbooking_form_mobile" class="syncbooking_menu_footer_mobile w-node-_1cf1ba9f-2be9-e872-7e74-167a744aa4c6-32c5e373 w-form">
      <form id="wf-form-syncbooking_form_mobile" name="wf-form-syncbooking_form" data-name="syncbooking_form" method="get" class="syncbooking_form_mobile w-node-_1cf1ba9f-2be9-e872-7e74-167a744aa4c7-32c5e373" data-wf-page-id="67ed0dca7ac3acbb32c5e373" data-wf-element-id="1cf1ba9f-2be9-e872-7e74-167a744aa4c7">
        <div id="w-node-_1cf1ba9f-2be9-e872-7e74-167a744aa4dd-32c5e373" class="w-layout-layout syncbooking_quick_stack wf-layout-layout">
          <div class="w-layout-cell syncbooking_cell">
            <a id="syncbooking_form_button_mobile" href="<?php echo esc_html($booking_page_url); ?>" class="syncbooking_book_mobile_big w-node-_1cf1ba9f-2be9-e872-7e74-167a744aa4df-32c5e373 w-button"><strong class="syncbooking_boldtext">Book Now</strong></a>
          </div>
          <div class="w-layout-cell">
            <a id="syncbooking_form_button_contact" href="<?php echo esc_html($contact_page_url); ?>" class="syncbooking_contact_mobile_big w-node-_1cf1ba9f-2be9-e872-7e74-167a744aa4e3-32c5e373 w-button"><strong class="syncbooking_boldtext">Contact Us</strong></a>
          </div>
        </div>
      </form>
      <div class="w-form-done"></div>
      <div class="w-form-fail"></div>
    </div>
  </div>