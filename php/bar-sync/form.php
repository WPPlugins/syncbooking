<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
/**
 * SyncBooking · Booking Bar markup (theme01 design).
 * Functional contract preserved: the form submits (GET) to the booking page
 * URL with syncbooking_arrive (d/m/y) + syncbooking_nights + syncbooking_houses
 * + syncbooking_guests + syncbooking_kids. Dates/nights/selects are handled by
 * php/bar-sync/js/bar.js.
 */

// --- Booking page URL (server side, used for the mobile "Book Now" link) ---
$selected_booking_page_id = get_option('syncbooking_booking_page');
if ($selected_booking_page_id && get_post_status($selected_booking_page_id) === 'publish') {
    $booking_page_url = get_permalink($selected_booking_page_id);
} else {
    $booking_page_url = '';
    foreach (get_pages() as $page) {
        if (get_post_meta($page->ID, '_wp_page_template', true) === 'syncbooking-template.php') {
            $booking_page_url = get_permalink($page->ID);
            break;
        }
    }
}
if (empty($booking_page_url)) {
    $booking_page_url = '#';
}

// --- Contact page URL (mobile "Contact us" link) ---
$contact_page_url = get_option('syncbooking_contact_page_url');
if (!$contact_page_url) {
    $contact_page_url = '#';
}

// --- Accommodation label (House / Room / Masseria / Suite, sing/plur) ---
$structure_data     = get_option('syncbooking_website_data');
$total_rooms        = $structure_data['total_rooms'] ?? '';
$accommodation_type = $structure_data['accommodation_type'] ?? '';
$map = [
    'houses'   => ['sing' => 'house',    'plur' => 'houses'],
    'rooms'    => ['sing' => 'room',     'plur' => 'rooms'],
    'masserie' => ['sing' => 'masseria', 'plur' => 'masserie'],
    'suites'   => ['sing' => 'suite',    'plur' => 'suites'],
];
$need_str = $accommodation_type;
if (isset($map[$accommodation_type])) {
    $need_str = ((int)$total_rooms > 1) ? $map[$accommodation_type]['plur'] : $map[$accommodation_type]['sing'];
}
$need_str = ucfirst($need_str !== '' ? $need_str : 'Houses');
// Etichetta automatica: deriva dal tipo struttura (accommodation_type) fornito dal backend SyncBooking.

// Stile barra: 1 = completa (ricerca), 2 = semplice (Prenota ora / Contattaci). Stessi colori della palette.
$bar_variant = get_option('syncbooking_bar_variant', '1');
$bar_class   = ($bar_variant === '2') ? 'sb-bookbar sb-simple' : 'sb-bookbar';
?>
<div class="<?php echo esc_attr($bar_class); ?>">
  <form class="sb-bar" id="syncbooking_bar_form" method="get" action="#">
    <div class="sb-field sb-dates-field">
      <div class="sb-title"><?php echo esc_html__('Arrival', 'syncbooking'); ?> &#8594; <?php echo esc_html__('Departure', 'syncbooking'); ?></div>
      <div class="sb-control">
        <button type="button" class="sb-dates-display" id="sbDatesBtn"><span id="sbDatesText">&mdash;</span></button>
        <input type="hidden" name="syncbooking_arrive" id="sbArrive" value="" />
        <input type="hidden" name="syncbooking_depart" id="sbDepart" value="" />
        <input type="hidden" name="syncbooking_nights" id="sbNights" value="1" />
        <div class="sb-dates-pop" id="sbDatesPop" hidden>
          <div class="sb-cal-head">
            <button type="button" class="sb-cal-nav" id="sbCalPrev" aria-label="<?php echo esc_attr__('Previous month', 'syncbooking'); ?>">&#8249;</button>
            <div class="sb-cal-months" id="sbCalMonths"></div>
            <button type="button" class="sb-cal-nav" id="sbCalNext" aria-label="<?php echo esc_attr__('Next month', 'syncbooking'); ?>">&#8250;</button>
          </div>
          <div class="sb-cal-grids" id="sbCalGrids"></div>
          <div class="sb-cal-foot">
            <span class="sb-cal-summary" id="sbCalSummary"><?php echo esc_html__('Select your dates', 'syncbooking'); ?></span>
            <button type="button" class="sb-dates-done" id="sbDatesDone"><?php echo esc_html__('Apply', 'syncbooking'); ?></button>
          </div>
        </div>
      </div>
    </div>

    <div class="sb-field">
      <div class="sb-title"><?php echo esc_html($need_str); ?></div>
      <div class="sb-control sb-has-caret">
        <select name="syncbooking_houses" id="syncbooking_houses" required>
          <?php for ($i = 1; $i <= 10; $i++) : ?><option value="<?php echo $i; ?>"><?php echo $i; ?></option><?php endfor; ?>
        </select>
      </div>
    </div>

    <div class="sb-field">
      <div class="sb-title"><?php echo esc_html__('Guests', 'syncbooking'); ?></div>
      <div class="sb-control sb-has-caret">
        <select name="syncbooking_guests" id="syncbooking_guests" required>
          <?php for ($i = 1; $i <= 10; $i++) : ?><option value="<?php echo $i; ?>"><?php echo $i; ?></option><?php endfor; ?>
        </select>
      </div>
    </div>

    <div class="sb-field">
      <div class="sb-title"><?php echo esc_html__('Kids', 'syncbooking'); ?></div>
      <div class="sb-control sb-has-caret">
        <select name="syncbooking_kids" id="syncbooking_kids" required>
          <?php for ($i = 0; $i <= 10; $i++) : ?><option value="<?php echo $i; ?>"><?php echo $i; ?></option><?php endfor; ?>
        </select>
      </div>
    </div>

    <div class="sb-field sb-submit">
      <button type="submit"><?php echo esc_html__('Check availability', 'syncbooking'); ?></button>
    </div>
  </form>

  <div class="sb-mobile">
    <a class="sb-book" id="syncbooking_form_button_mobile" href="<?php echo esc_url($booking_page_url); ?>"><?php echo esc_html__('Book Now', 'syncbooking'); ?></a>
    <a class="sb-contact" id="syncbooking_form_button_contact" href="<?php echo esc_url($contact_page_url); ?>"><?php echo esc_html__('Contact Us', 'syncbooking'); ?></a>
  </div>
</div>
