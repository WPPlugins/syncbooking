  <div id="syncbooking-pop-up2" style="display:none;opacity:0" class="syncbooking_pop_up_2">
    <div class="w-layout-blockcontainer container pop-up-container w-container">
      <div class="pop-up-inner">
        <div class="content-wrap-pop">
          <div class="sticky-block">
            <h2 class="title_amenities align-center">Property Amenities<br></h2>
            <div id="close-2b" data-w-id="62ba75dd-330a-6c78-d5c6-ce6beb196716" class="close_2 w-embed"><svg viewbox="0 0 24 24" class="dp1py8nq"><svg viewbox="0 0 24 24" fill="currentColor" stroke="currentColor" class="r5j30rpn">
                  <path d="M.75 23.249l22.5-22.5m0 22.5L.75.749" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" class="srggtnjo"></path>
                </svg></svg></div>
          </div>
          <div class="_16px-text">Below you will find the amenities available in the property. All amenities are divided by category. If you have any questions, please do not hesitate to contact us.</div>
          <div class="pop-up-content-block">
            <?php foreach ($byCategory as $category => $items): ?>
              <h3 class="title_amenities"><?php echo esc_html($category); ?><br></h3>
              <?php foreach ($items as $srv): ?>
                <div class="pop-row">
                  <div class="_16px-text"><?php echo esc_html($srv['title']); ?></div>
                  <?php if (!empty($srv['note'])): ?>
                    <div class="text-14px-grey-v2"><?php echo esc_html($srv['note']); ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>