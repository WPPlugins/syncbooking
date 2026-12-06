/* SyncBooking Hospitality - page fields in the editor (media, galleries, links) */
(function($){
	var L = ( window.sbtAdminEditor && window.sbtAdminEditor.i18n ) || {};
	function syncGallery($control){
		var urls = [];
		$control.find('.sbt-gallery-item').each(function(){
			urls.push($(this).data('url'));
		});
		$control.find('.sbt-gallery-value').val(urls.join("\n"));
		$control.find('.sbt-gallery-empty').toggle(urls.length === 0);
	}

	function renderGalleryItem(url){
		return $('<div class="sbt-gallery-item" />')
			.attr('data-url', url)
			.append($('<button type="button" class="button-link-delete sbt-gallery-remove">x</button>'))
			.append($('<img alt="">').attr('src', url));
	}

	$(function(){
		$('.sbt-gallery-list').sortable({
			update: function(){ syncGallery($(this).closest('.sbt-gallery-control')); }
		});

		$(document).on('mouseenter focusin click', '.sbt-preview-section', function(){
			$('.sbt-preview-section').removeClass('is-active');
			$(this).addClass('is-active');
		});

		$(document).on('click', '.sbt-media-pick', function(e){
			e.preventDefault();
			var $control = $(this).closest('.sbt-media-control');
			var frame = wp.media({ title: L.select_image, multiple: false, library: { type: 'image' } });
			frame.on('select', function(){
				var item = frame.state().get('selection').first().toJSON();
				var url = item.url;
				$control.find('.sbt-media-value').val(url);
				$control.find('.sbt-media-preview').html($('<img alt="">').attr('src', url));
				$control.find('.sbt-media-hint').text(L.image_selected);
				$control.find('.sbt-media-pick').text(L.replace_image);
			});
			frame.open();
		});

		$(document).on('click', '.sbt-media-clear', function(e){
			e.preventDefault();
			var $control = $(this).closest('.sbt-media-control');
			$control.find('.sbt-media-value').val('');
			$control.find('.sbt-media-preview').empty();
			$control.find('.sbt-media-hint').text(L.no_image_selected);
			$control.find('.sbt-media-pick').text(L.choose_image);
		});

		$(document).on('click', '.sbt-gallery-pick', function(e){
			e.preventDefault();
			var $control = $(this).closest('.sbt-gallery-control');
			var frame = wp.media({ title: L.select_images, multiple: true, library: { type: 'image' } });
			frame.on('select', function(){
				frame.state().get('selection').each(function(attachment){
					var item = attachment.toJSON();
					$control.find('.sbt-gallery-list').append(renderGalleryItem(item.url));
				});
				syncGallery($control);
			});
			frame.open();
		});

		$(document).on('click', '.sbt-gallery-remove', function(e){
			e.preventDefault();
			var $control = $(this).closest('.sbt-gallery-control');
			$(this).closest('.sbt-gallery-item').remove();
			syncGallery($control);
		});

		$(document).on('change', '.sbt-link-select', function(){
			var $control = $(this).closest('.sbt-link-control');
			var value = $(this).val();
			if (value) {
				$control.find('.sbt-link-direct').val('');
				$control.find('.sbt-link-value').val(value);
			} else {
				$control.find('.sbt-link-value').val($control.find('.sbt-link-direct').val());
			}
		});

		$(document).on('input', '.sbt-link-direct', function(){
			var $control = $(this).closest('.sbt-link-control');
			$control.find('.sbt-link-select').val('');
			$control.find('.sbt-link-value').val($(this).val());
		});

	});
})(jQuery);
