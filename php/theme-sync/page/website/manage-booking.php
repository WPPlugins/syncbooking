<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<body class="body-contrast-primary">
  <div class="page-wrapper">
    <div class="main-wrapper">
      <?php include dirname(__FILE__) . "/include/parts/navbar-wrapper.php"; ?>
        <section id="booking_request" class="section background-secondary">
          <div class="w-layout-blockcontainer container w-container">
            <div class="padding-6">
              <div data-w-id="390b216a-ca27-5618-0e14-d1b252ee577a" class="layout-center">
                <div class="align-center">
                  <div class="caption color-text-h3">Booking details</div>
                  <div class="margin-top-1">
                    <div style="opacity:0;-webkit-transform:translate3d(0, 16px, 0) scale3d(1, 1, 1) rotateX(0) rotateY(0) rotateZ(0) skew(0, 0);-moz-transform:translate3d(0, 16px, 0) scale3d(1, 1, 1) rotateX(0) rotateY(0) rotateZ(0) skew(0, 0);-ms-transform:translate3d(0, 16px, 0) scale3d(1, 1, 1) rotateX(0) rotateY(0) rotateZ(0) skew(0, 0);transform:translate3d(0, 16px, 0) scale3d(1, 1, 1) rotateX(0) rotateY(0) rotateZ(0) skew(0, 0)" class="scroll-into-heading"></div>
                  </div>
                  <div id="email_request_details" class="form-block w-form">
                    <h2 class="dark-h2-for-reset">Request Booking Details</h2>
                    <div class="success-text-message color-text-dark">Please enter your email. You will receive an email with all the booking details. If you don&#x27;t remember the email used for the booking, please contact the property directly.</div>
                    <form id="email-form_details" name="email-form" data-name="Email Form" method="get" data-wf-page-id="67d99e07f04e12f58857a029" data-wf-element-id="390b216a-ca27-5618-0e14-d1b252ee5785">
                      <div class="margin-top-0-5">
                        <div class="priceng-block">
                          <div id="w-node-_390b216a-ca27-5618-0e14-d1b252ee5788-8857a029" class="title-wrapper padding-1"><input class="input-text w-input" maxlength="256" name="email" data-name="Email" placeholder="Email" type="email" id="email_reset" required=""><input type="submit" data-wait="Please wait..." id="request_email_booking" class="button light-page w-button" value="REQUEST MY BOOKING"></div>
                        </div>
                      </div>
                    </form>
                    <div class="success-message w-form-done">
                      <div class="success-text-message color-text-dark">Thank You! You will receive an Email with Booking Details!</div>
                    </div>
                    <div class="error-message w-form-fail">
                      <div class="success-text-message color-text-dark">Oops! Something went wrong. This email isn’t linked to any booking. <br>If you don’t remember which email you used, please contact the property directly.</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
        <section id="footer" class="section">
        <div class="w-layout-blockcontainer container w-container">
          <div class="padding-2">
            <div class="w-layout-grid copyright-grid">
              <div class="w-layout-hflex copyright-wrapper">
                <?php if ( get_option('syncbooking_show_credit', 0) == 1 ) : ?>
                    <div class="paragraph-tertiary color-text-tertiary-dark">
                        ©2025 Powered by <a href="https://syncbooking.com" target="_blank" class="paragraph-tertiary color-text-dark-secondary">Sync Booking</a>
                    </div>
                <?php endif; ?>
              </div>
              <div id="w-node-_47e6cd08-efee-e912-d894-9d9a468cb9ac-468cb99b" class="social-networks-wrapper">
                <a href="#" target="_blank" class="social-network-link w-inline-block"><img id="facebook_link_footer" loading="lazy" alt="Icon" src="<?php echo esc_html($website_plugin_dir);?>/images/Facebook-Dark.svg" class="social-icon w-node-_47e6cd08-efee-e912-d894-9d9a468cb9ae-468cb99b"></a>
                <a href="#" target="_blank" class="social-network-link w-inline-block"><img id="x_link_footer" loading="lazy" alt="Icon" src="<?php echo esc_html($website_plugin_dir);?>/images/X-Dark.svg" class="social-icon w-node-_47e6cd08-efee-e912-d894-9d9a468cb9b0-468cb99b"></a>
                <a id="instagram_link_footer" href="#" target="_blank" class="social-network-link w-node-_47e6cd08-efee-e912-d894-9d9a468cb9b1-468cb99b w-inline-block"><img loading="lazy" src="<?php echo esc_html($website_plugin_dir);?>/images/Instagram-Dark.svg" alt="Icon" class="social-icon"></a>
              </div>
            </div>
          </div>
        </div>
      </section>
      <?php include syncbooking_PLUGIN_DIR . "php/theme-sync/page/website/include/parts/fixed-wrapper.php"; ?>
    </div>
  </div>
  <?php if (function_exists('syncbooking_print_footer_assets')) syncbooking_print_footer_assets(); ?>
</body>