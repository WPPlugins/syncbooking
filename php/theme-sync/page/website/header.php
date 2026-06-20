<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?php echo esc_html(!empty($structure_name) ? $structure_name . ' — Booking' : 'Booking'); ?></title>
  <meta content="Booking direct at the best price on the Web. Complete the booking direct from the Website of the Host." name="description">
  <meta content="<?php echo esc_attr(!empty($structure_name) ? $structure_name : 'Booking'); ?>" property="og:title">
  <meta content="Booking direct at the best price on the Web. Complete the booking direct from the Website of the Host." property="og:description">
  <?php if (!empty($logo_link)) : ?><meta content="<?php echo esc_url($logo_link); ?>" property="og:image"><?php endif; ?>
  <meta property="og:type" content="website">
  <meta content="summary_large_image" name="twitter:card">
  <meta content="width=device-width, initial-scale=1" name="viewport">
  <?php if (!empty($logo_link)) : ?><link href="<?php echo esc_url($logo_link); ?>" rel="shortcut icon"><?php endif; ?>
  <?php if (function_exists('syncbooking_print_head_assets')) syncbooking_print_head_assets(); ?>
</head>