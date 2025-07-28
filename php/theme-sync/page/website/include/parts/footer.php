    <?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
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