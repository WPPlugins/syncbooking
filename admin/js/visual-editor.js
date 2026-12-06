/* SyncBooking Hospitality - front-end visual editor (administrators only) */
(function(){
	var config = ( window.sbtVfe && window.sbtVfe.config ) || {};
	var L = ( window.sbtVfe && window.sbtVfe.i18n ) || {};
	var activeField = null;
	var modal = document.createElement('div');
	modal.className = 'sbt-vfe-modal';
	modal.innerHTML = '<div class="sbt-vfe-dialog" role="dialog" aria-modal="true">' +
		'<div class="sbt-vfe-dialog-head"><h3>' + L.edit_content + '</h3><button type="button" class="sbt-vfe-close" aria-label="' + L.close + '">&times;</button></div>' +
		'<p class="sbt-vfe-dialog-hint"></p>' +
		'<div class="sbt-vfe-input"></div>' +
		'<div class="sbt-vfe-actions"><button type="button" class="sbt-vfe-cancel">' + L.cancel + '</button><button type="button" class="sbt-vfe-save">' + L.save + '</button></div>' +
		'</div>';
	document.body.appendChild(modal);

	var FIELD_TITLES = {
		text:         { title: L.edit_heading_or_text, hint: '' },
		richtext:     { title: L.edit_text, hint: L.select_part_of_the_text_and_use_the },
		url:          { title: L.edit_link, hint: '' },
		image:        { title: L.edit_image, hint: L.choose_a_photo_from_your_media_libra },
		video_source: { title: L.edit_video, hint: L.pick_a_source_on_the_left_then_paste },
		gallery:      { title: L.edit_gallery, hint: '' }
	};

	function setDialogHeading(dialogEl, type, multiline){
		var meta = FIELD_TITLES[type] || FIELD_TITLES.text;
		var title = ( 'text' === type && multiline ) ? L.edit_paragraph : ( ( 'text' === type ) ? L.edit_heading : meta.title );
		var h3 = dialogEl.querySelector('h3');
		var hint = dialogEl.querySelector('.sbt-vfe-dialog-hint');
		if (h3) { h3.textContent = title; }
		if (hint) {
			hint.textContent = meta.hint;
			hint.style.display = meta.hint ? '' : 'none';
		}
	}

	// The WP media library modal renders behind our own modal (both are very
	// high z-index, ours wins by source order/value), making it unusable. Hide
	// our modal for as long as a media frame opened from it stays open.
	function yieldModalToMediaFrame(frame, hostModal){
		frame.on('open', function(){ hostModal.classList.add('sbt-vfe-modal-yield'); });
		frame.on('close', function(){ hostModal.classList.remove('sbt-vfe-modal-yield'); });
	}

	function fieldHtml(field){
		if (field.hasAttribute('data-sbt-vfe-value')) {
			return field.getAttribute('data-sbt-vfe-value') || '';
		}
		var clone = field.cloneNode(true);
		var button = clone.querySelector('.sbt-vfe-edit');
		if (button) button.remove();
		var label = clone.querySelector('.sbt-vfe-control-label');
		if (label) label.remove();
		return clone.innerHTML.trim();
	}

	function galleryParentPath(path){
		return /\.\d+$/.test(path || '') ? path.replace(/\.\d+$/, '') : '';
	}

	function galleryPathFromElement(element){
		return element.getAttribute('data-sbt-vfe-gallery-path') || galleryParentPath(element.getAttribute('data-sbt-vfe-path'));
	}

	function closestGalleryUrls(field){
		var scope = field.closest('.sbtw-media-carousel,.media-carousel,.sbtw-mosaic,.mosaic,.sbtw-gallery,.gallery,.sbtw-room-gallery,.room-gallery,.sbtw-house,.house,.sbtw-feature,.feature,.sbtw-page-hero,.page-hero,.sbtw-hero-video,.sbtw-w-flick,.sbtw-hero-slideshow') || document;
		var urls = [];
		scope.querySelectorAll('img').forEach(function(img){
			// data-src fallback: deferred slideshow slides carry no src
			// until hydrated - the manager must still list them.
			var src = img.getAttribute('src') || img.getAttribute('data-src');
			if (src && urls.indexOf(src) === -1) urls.push(src);
		});
		return urls;
	}

	function renderImageInput(wrap, value, galleryPath){
		wrap.innerHTML = '<div class="sbt-vfe-preview"></div><span class="sbt-vfe-label">' + L.image_url + '</span><input type="url"><div class="sbt-vfe-media-actions"><button type="button" class="sbt-vfe-pick-image">' + L.choose_upload_image + '</button></div>';
		wrap.querySelector('input').value = value;
		updateImagePreview(wrap, value);
	}

	var RICHTEXT_CMDS = [
		{ cmd: 'bold', label: '<b>B</b>', title: L.bold },
		{ cmd: 'italic', label: '<i>I</i>', title: L.italic },
		{ cmd: 'underline', label: '<u>U</u>', title: L.underline }
	];

	function renderRichtextInput(wrap, value){
		var toolbarHtml = RICHTEXT_CMDS.map(function(c){
			return '<button type="button" data-cmd="' + c.cmd + '" title="' + c.title + '">' + c.label + '</button>';
		}).join('');
		wrap.innerHTML = '<div class="sbt-vfe-richtext-toolbar">' + toolbarHtml + '</div><div class="sbt-vfe-richtext" contenteditable="true"></div>';
		wrap.querySelector('.sbt-vfe-richtext').innerHTML = value;
		wrap.querySelectorAll('.sbt-vfe-richtext-toolbar button').forEach(function(btn){
			btn.addEventListener('mousedown', function(event){ event.preventDefault(); });
			btn.addEventListener('click', function(){
				wrap.querySelector('.sbt-vfe-richtext').focus();
				document.execCommand(btn.getAttribute('data-cmd'), false, null);
				updateRichtextToolbarState(wrap);
			});
		});
		wrap.querySelector('.sbt-vfe-richtext').addEventListener('keyup', function(){ updateRichtextToolbarState(wrap); });
		wrap.querySelector('.sbt-vfe-richtext').addEventListener('mouseup', function(){ updateRichtextToolbarState(wrap); });
	}

	function updateRichtextToolbarState(wrap){
		RICHTEXT_CMDS.forEach(function(c){
			var btn = wrap.querySelector('.sbt-vfe-richtext-toolbar button[data-cmd="' + c.cmd + '"]');
			if (!btn) return;
			var active = false;
			try { active = document.queryCommandState(c.cmd); } catch (e) {}
			btn.classList.toggle('is-active', active);
		});
	}

	function renderUrlInput(wrap, value){
		var options = '<option value="">' + L.direct_external_link + '</option>';
		Object.keys(config.linkTargets || {}).forEach(function(url){
			options += '<option value="' + url.replace(/"/g, '&quot;') + '"' + (url === value ? ' selected' : '') + '>' + config.linkTargets[url] + ' - ' + url + '</option>';
		});
		var isKnown = !!(config.linkTargets && config.linkTargets[value]);
		wrap.innerHTML = '<span class="sbt-vfe-label">' + L.link_target + '</span><select class="sbt-vfe-url-select">' + options + '</select><input type="url" class="sbt-vfe-url-input" placeholder="https://example.com/page/"><p class="sbt-vfe-url-hint">' + L.choose_a_page_post_above_or_type_a_d + '</p>';
		wrap.querySelector('.sbt-vfe-url-input').value = isKnown ? '' : value;
	}

	function updateImagePreview(wrap, value){
		var preview = wrap.querySelector('.sbt-vfe-preview');
		if (!preview) return;
		preview.innerHTML = value ? '<img alt="" src="' + value.replace(/"/g, '&quot;') + '">' : '<p>' + L.no_image_selected + '</p>';
	}

	var VIDEO_TYPES = [
		{ key: 'mp4', label: 'MP4' },
		{ key: 'youtube', label: 'YouTube' },
		{ key: 'vimeo', label: 'Vimeo' }
	];

	function renderVideoSourceInput(wrap, jsonValue){
		var data = {};
		try { data = JSON.parse(jsonValue) || {}; } catch (e) {}
		var activeType = VIDEO_TYPES.some(function(t){ return t.key === data.type; }) ? data.type : 'mp4';
		var value = data.value || '';
		// Older saves turned the file name "masseria.mp4" into "http://masseria.mp4";
		// show it as the file name again, so saving it back makes the video work.
		var bareName = /^https?:\/\/([A-Za-z0-9][A-Za-z0-9._-]*\.(?:mp4|m4v|webm|ogv|mov))\/?$/i.exec(value);
		if ('mp4' === activeType && bareName) { value = bareName[1]; }

		var typesHtml = VIDEO_TYPES.map(function(t){
			return '<label class="sbt-vfe-video-type-opt"><input type="radio" name="sbtVideoType" value="' + t.key + '"> ' + t.label + '</label>';
		}).join('');

		wrap.innerHTML =
			'<span class="sbt-vfe-label">' + L.video_source + '</span>' +
			'<div class="sbt-vfe-video-types">' + typesHtml + '</div>' +
			'<div class="sbt-vfe-video-panel" data-panel="mp4"><div class="sbt-vfe-preview"></div><input type="url" class="sbt-vfe-video-value" data-for="mp4" placeholder="' + L.video_file_url + '"><div class="sbt-vfe-media-actions"><button type="button" class="sbt-vfe-pick-video">' + L.choose_upload_video + '</button></div></div>' +
			'<div class="sbt-vfe-video-panel" data-panel="youtube"><span class="sbt-vfe-label">' + L.youtube_url_or_video_id + '</span><input type="text" class="sbt-vfe-video-value" data-for="youtube" placeholder="' + L.e_g_s + '"></div>' +
			'<div class="sbt-vfe-video-panel" data-panel="vimeo"><span class="sbt-vfe-label">' + L.vimeo_url_or_video_id + '</span><input type="text" class="sbt-vfe-video-value" data-for="vimeo" placeholder="' + L.e_g_s_2 + '"></div>';

		wrap.querySelector('input[name="sbtVideoType"][value="' + activeType + '"]').checked = true;
		wrap.querySelector('.sbt-vfe-video-value[data-for="' + activeType + '"]').value = value;
		if ('mp4' === activeType) { updateVideoPreview(wrap, value); }
		showVideoSourcePanel(wrap, activeType);
	}

	function showVideoSourcePanel(wrap, type){
		wrap.querySelectorAll('.sbt-vfe-video-panel').forEach(function(panel){
			panel.style.display = ( panel.getAttribute('data-panel') === type ) ? '' : 'none';
		});
	}

	function updateVideoPreview(wrap, value){
		var preview = wrap.querySelector('.sbt-vfe-preview');
		if (!preview) return;
		if (value && !/^(?:https?:)?\/\//i.test(value) && value.indexOf('/') < 0 && config.videoBase) { value = config.videoBase + encodeURIComponent(value); }
		preview.innerHTML = value ? '<video src="' + value.replace(/"/g, '&quot;') + '" controls muted></video>' : '<p>' + L.no_video_selected + '</p>';
	}

	function openVideoFrame(wrap){
		if (!window.wp || !wp.media) return;
		var frame = wp.media({ title: L.select_video, multiple: false, library: { type: 'video' } });
		frame.on('select', function(){
			var item = frame.state().get('selection').first().toJSON();
			var input = wrap.querySelector('.sbt-vfe-video-value[data-for="mp4"]');
			if (input) { input.value = item.url; }
			updateVideoPreview(wrap, item.url);
		});
		yieldModalToMediaFrame(frame, modal);
		frame.open();
	}

	function saveVideoSource(field, videoType, videoValue){
		var basePath = field.getAttribute('data-sbt-vfe-path');
		var typeData = new FormData();
		typeData.append('action', 'sbt_vfe_save');
		typeData.append('nonce', config.nonce);
		typeData.append('post_id', config.postId || 0);
		typeData.append('language', config.language || 'en');
		typeData.append('path', basePath + '_type');
		typeData.append('value', videoType);
		typeData.append('type', 'text');

		fetch(config.ajaxUrl, { method:'POST', credentials:'same-origin', body:typeData })
			.then(function(response){ return response.json(); })
			.then(function(json){
				if (!json || !json.success) throw new Error(json && json.data ? json.data : L.the_change_could_not_be_saved);
				saveVisualField(field, basePath, videoValue, ( 'mp4' === videoType ? 'video' : 'text' ), true);
			})
			.catch(function(error){ alert(error.message); });
	}

	function openImageFrame(wrap){
		if (!window.wp || !wp.media) return;
		var frame = wp.media({ title: L.select_image, multiple: false, library: { type: 'image' } });
		frame.on('select', function(){
			var item = frame.state().get('selection').first().toJSON();
			var input = wrap.querySelector('input');
			input.value = item.url;
			updateImagePreview(wrap, item.url);
		});
		yieldModalToMediaFrame(frame, modal);
		frame.open();
	}

	function addGalleryEditors(){
		document.querySelectorAll('.sbtw-gallery,.gallery,.sbtw-mosaic,.mosaic,.sbtw-media-carousel,.media-carousel,.sbtw-room-gallery,.room-gallery,.sbtw-w-gallery,.sbtw-w-rev-album,.sbtw-w-flick,.sbtw-hero-video[data-heroslide],.sbtw-hero-slideshow').forEach(function(scope){
			if (scope.querySelector('.sbt-vfe-gallery-edit')) return;
			var firstField = scope.querySelector('img[data-sbt-vfe-gallery-item][data-sbt-vfe-gallery-path]');
			if (!firstField) return;
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'sbt-vfe-gallery-edit';
			button.innerHTML = '&#9998; Gallery';
			button.setAttribute('aria-label', L.edit_full_gallery);
			button.addEventListener('click', function(event){
				event.preventDefault();
				event.stopPropagation();
				openGalleryFrame(firstField);
			});
			// The hero slideshow sits under a dark overlay that would cover a
			// button appended here (same stacking-context trap as the hero video
			// control) - place it as a sibling of the hero section instead, styled
			// like the video/image hero controls (bottom-anchored, escapes the trap).
			// Crucially, this scope must NOT get .sbt-vfe-gallery-scope's own
			// position:relative: the site CSS requires this exact element to stay
			// position:absolute (it's what stretches the slideshow to fill the hero)
			// - overriding that collapsed it to 0x0, hiding every slide, for any
			// logged-in editor viewing the page.
			if (scope.matches('.sbtw-hero-video[data-heroslide],.sbtw-hero-slideshow') && scope.parentElement) {
				button.classList.add('sbtw-hero-video-edit');
				scope.parentElement.appendChild(button);
			} else {
				scope.classList.add('sbt-vfe-gallery-scope');
				scope.appendChild(button);
			}
		});
	}

	/**
	 * The lightbox overlay (#lightbox) is a pure viewer: one bare <img>
	 * whose src is swapped in JS, so the pencil controls that exist on the
	 * inline gallery images never exist inside it and nothing there is
	 * editable. This adds an "Edit this photo" button to the lightbox
	 * chrome that maps the photo currently on screen back to its inline
	 * gallery field and clicks THAT field's own pencil - reusing the whole
	 * existing edit/save flow instead of duplicating any of it.
	 */
	function addLightboxEditor(){
		var lightbox = document.getElementById('lightbox');
		if (!lightbox || lightbox.querySelector('.sbt-vfe-lightbox-edit')) return;
		var lightboxImg = lightbox.querySelector('img');
		if (!lightboxImg) return;
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'sbt-vfe-gallery-edit sbt-vfe-lightbox-edit';
		button.innerHTML = '&#9998; Edit this photo';
		button.setAttribute('aria-label', L.edit_this_photo);
		button.addEventListener('click', function(event){
			event.preventDefault();
			event.stopPropagation();
			var current = lightboxImg.getAttribute('src');
			if (!current) return;
			var match = null;
			document.querySelectorAll('img[data-sbt-vfe-path]').forEach(function(img){
				if (match) return;
				if (img.src === lightboxImg.src || img.getAttribute('data-full') === current) match = img;
			});
			lightbox.classList.remove('sbtw-open');
			if (match) {
				// A gallery item: open the manager for ITS OWN gallery (a page
				// can have several - resolving from the matched image itself is
				// what keeps a pool photo from opening the hero gallery).
				if (match.getAttribute('data-sbt-vfe-gallery-path') || match.getAttribute('data-sbt-vfe-gallery-item')) {
					openGalleryFrame(match);
					return;
				}
				// A standalone wrapped image: click its own pencil.
				var wrap = match.closest('.sbt-vfe-image-wrap');
				var pencil = wrap ? wrap.querySelector('.sbt-vfe-edit') : null;
				if (pencil) { pencil.click(); return; }
			}
			// Photo not rendered inline anywhere (album-only source): fall
			// back to the full gallery manager if the page has one.
			var firstField = document.querySelector('img[data-sbt-vfe-gallery-item][data-sbt-vfe-gallery-path]');
			if (firstField) openGalleryFrame(firstField);
		});
		lightbox.appendChild(button);
	}

	/**
	 * Gallery manager: a dedicated panel (not the generic media-library grid) that
	 * shows the CURRENT images in order, lets the user reorder (drag or arrows),
	 * remove any of them, and append new ones via the media library. Save posts
	 * the final ordered URL list through the same 'gallery' save path as before.
	 */
	var galleryState = { field: null, parentPath: '', urls: [] };
	var galleryDragIndex = -1;

	var galleryModal = document.createElement('div');
	galleryModal.className = 'sbt-vfe-modal sbt-vfe-gallery-modal';
	galleryModal.innerHTML = '<div class="sbt-vfe-dialog sbt-vfe-gallery-dialog" role="dialog" aria-modal="true">' +
		'<div class="sbt-vfe-dialog-head"><h3>' + L.edit_gallery + '</h3><button type="button" class="sbt-vfe-close sbt-vfe-gallery-close" aria-label="' + L.close + '">&times;</button></div>' +
		'<p class="sbt-vfe-gallery-hint">' + L.drag_a_photo_or_use_the_arrows_to_re + '</p>' +
		'<div class="sbt-vfe-gallery-list"></div>' +
		'<div class="sbt-vfe-media-actions"><button type="button" class="sbt-vfe-gallery-add">' + L.add_images + '</button><span class="sbt-vfe-gallery-count"></span></div>' +
		'<div class="sbt-vfe-actions"><button type="button" class="sbt-vfe-gallery-cancel">' + L.cancel + '</button><button type="button" class="sbt-vfe-gallery-save">' + L.save_gallery + '</button></div>' +
		'</div>';
	document.body.appendChild(galleryModal);
	var galleryListEl = galleryModal.querySelector('.sbt-vfe-gallery-list');
	var galleryCountEl = galleryModal.querySelector('.sbt-vfe-gallery-count');

	function renderGalleryList(){
		var urls = galleryState.urls;
		galleryCountEl.textContent = urls.length + (urls.length === 1 ? ' ' + L.image : ' ' + L.images);
		if (!urls.length) {
			galleryListEl.innerHTML = '<p class="sbt-vfe-gallery-empty">' + L.no_images_yet_mdash_click_add_images + '</p>';
			return;
		}
		galleryListEl.innerHTML = urls.map(function(url, index){
			return '<div class="sbt-vfe-gallery-item" draggable="true" data-index="' + index + '">' +
				'<span class="sbt-vfe-gallery-drag" title="' + L.drag_to_reorder + '">&#9776;</span>' +
				'<img src="' + url.replace(/"/g, '&quot;') + '" alt="">' +
				'<span class="sbt-vfe-gallery-pos">' + (index + 1) + '</span>' +
				'<span class="sbt-vfe-gallery-item-actions">' +
					'<button type="button" class="sbt-vfe-gallery-up" data-index="' + index + '" aria-label="' + L.move_up + '"' + (index === 0 ? ' disabled' : '') + '>&#8593;</button>' +
					'<button type="button" class="sbt-vfe-gallery-down" data-index="' + index + '" aria-label="' + L.move_down + '"' + (index === urls.length - 1 ? ' disabled' : '') + '>&#8595;</button>' +
					'<button type="button" class="sbt-vfe-gallery-replace" data-index="' + index + '" aria-label="' + L.replace_photo + '" title="' + L.replace_photo + '">&#9998;</button>' +
					'<button type="button" class="sbt-vfe-gallery-remove" data-index="' + index + '" aria-label="' + L.remove + '">&times;</button>' +
				'</span>' +
			'</div>';
		}).join('');
	}

	function galleryMoveItem(from, to){
		if (to < 0 || to >= galleryState.urls.length || from === to) return;
		var moved = galleryState.urls.splice(from, 1)[0];
		galleryState.urls.splice(to, 0, moved);
		renderGalleryList();
	}

	galleryListEl.addEventListener('click', function(event){
		var button = event.target.closest('button[data-index]');
		if (!button) return;
		var index = parseInt(button.getAttribute('data-index'), 10);
		if (button.classList.contains('sbt-vfe-gallery-remove')) {
			galleryState.urls.splice(index, 1);
			renderGalleryList();
		} else if (button.classList.contains('sbt-vfe-gallery-up')) {
			galleryMoveItem(index, index - 1);
		} else if (button.classList.contains('sbt-vfe-gallery-down')) {
			galleryMoveItem(index, index + 1);
		} else if (button.classList.contains('sbt-vfe-gallery-replace')) {
			if (!window.wp || !wp.media) return;
			var frame = wp.media({ title: L.replace_photo, button: { text: L.use_this_photo }, multiple: false, library: { type: 'image' } });
			frame.on('select', function(){
				var item = frame.state().get('selection').first().toJSON();
				if (item.url) {
					galleryState.urls[index] = item.url;
					renderGalleryList();
				}
			});
			yieldModalToMediaFrame(frame, galleryModal);
			frame.open();
		}
	});

	galleryListEl.addEventListener('dragstart', function(event){
		var item = event.target.closest('.sbt-vfe-gallery-item');
		if (!item) return;
		galleryDragIndex = parseInt(item.getAttribute('data-index'), 10);
		item.classList.add('is-dragging');
		event.dataTransfer.effectAllowed = 'move';
	});
	galleryListEl.addEventListener('dragover', function(event){
		if (galleryDragIndex === -1) return;
		event.preventDefault();
	});
	galleryListEl.addEventListener('drop', function(event){
		var item = event.target.closest('.sbt-vfe-gallery-item');
		if (!item || galleryDragIndex === -1) return;
		event.preventDefault();
		galleryMoveItem(galleryDragIndex, parseInt(item.getAttribute('data-index'), 10));
	});
	galleryListEl.addEventListener('dragend', function(){
		galleryDragIndex = -1;
		var dragging = galleryListEl.querySelector('.is-dragging');
		if (dragging) dragging.classList.remove('is-dragging');
	});

	galleryModal.querySelector('.sbt-vfe-gallery-add').addEventListener('click', function(){
		if (!window.wp || !wp.media) return;
		var frame = wp.media({
			title: L.add_images_2,
			button: { text: L.add_to_gallery },
			multiple: true,
			library: { type: 'image' }
		});
		frame.on('select', function(){
			frame.state().get('selection').each(function(attachment){
				var item = attachment.toJSON();
				if (item.url && galleryState.urls.indexOf(item.url) === -1) {
					galleryState.urls.push(item.url);
				}
			});
			renderGalleryList();
		});
		yieldModalToMediaFrame(frame, galleryModal);
		frame.open();
	});

	function closeGalleryModal(){
		galleryModal.classList.remove('is-open');
		galleryState = { field: null, parentPath: '', urls: [] };
	}
	galleryModal.querySelector('.sbt-vfe-gallery-cancel').addEventListener('click', closeGalleryModal);
	galleryModal.querySelector('.sbt-vfe-gallery-close').addEventListener('click', closeGalleryModal);
	galleryModal.addEventListener('click', function(event){ if (event.target === galleryModal) closeGalleryModal(); });

	galleryModal.querySelector('.sbt-vfe-gallery-save').addEventListener('click', function(){
		if (!galleryState.field) return;
		saveVisualField(galleryState.field, galleryState.parentPath, galleryState.urls.join("\n"), 'gallery', true);
		galleryModal.classList.remove('is-open');
	});

	function openGalleryFrame(field){
		var parentPath = galleryPathFromElement(field);
		if (!parentPath) return;
		galleryState = { field: field, parentPath: parentPath, urls: closestGalleryUrls(field).slice() };
		renderGalleryList();
		galleryModal.classList.add('is-open');
	}

	function refreshVisualField(field, value, saveType, reloadAfterSave){
		if (field.classList.contains('sbt-vfe-control')) {
			field.setAttribute('data-sbt-vfe-value', value);
			if (saveType === 'image') {
				var img = field.closest('.sbt-vfe-image-wrap') ? field.closest('.sbt-vfe-image-wrap').querySelector('img') : null;
				if (img) img.setAttribute('src', value);
			}
		} else {
			field.setAttribute('data-sbt-vfe-value', value);
			field.innerHTML = value + '<button type="button" class="sbt-vfe-edit" aria-label="' + L.edit_field + '">&#9998;</button>';
		}
		modal.classList.remove('is-open');
		activeField = null;
		if (reloadAfterSave) {
			window.location.reload();
		}
	}

	function saveVisualField(field, path, value, saveType, reloadAfterSave){
		var data = new FormData();
		data.append('action', 'sbt_vfe_save');
		data.append('nonce', config.nonce);
		data.append('post_id', config.postId || 0);
		data.append('language', config.language || 'en');
		data.append('path', path || field.getAttribute('data-sbt-vfe-path'));
		data.append('value', value);
		data.append('type', saveType || field.getAttribute('data-sbt-vfe-type') || 'text');
		fetch(config.ajaxUrl, { method:'POST', credentials:'same-origin', body:data })
			.then(function(response){ return response.json(); })
			.then(function(json){
				if (!json || !json.success) throw new Error(json && json.data ? json.data : L.the_change_could_not_be_saved);
				refreshVisualField(field, json.data.value, saveType, reloadAfterSave);
			})
			.catch(function(error){ alert(error.message); });
	}

	document.addEventListener('click', function(event){
		var button = event.target.closest('.sbt-vfe-edit');
		if (!button) return;
		event.preventDefault();
		event.stopPropagation();
		activeField = button.closest('.sbt-vfe-field');
		var multiline = activeField.getAttribute('data-sbt-vfe-multiline') === '1';
		var type = activeField.getAttribute('data-sbt-vfe-type') || 'text';
		var wrap = modal.querySelector('.sbt-vfe-input');
		var value = fieldHtml(activeField);
		var parentGallery = type === 'image' ? galleryParentPath(activeField.getAttribute('data-sbt-vfe-path')) : '';
		if (type === 'image') {
			renderImageInput(wrap, value, parentGallery);
		} else if (type === 'video_source') {
			renderVideoSourceInput(wrap, value);
		} else if (type === 'url') {
			renderUrlInput(wrap, value);
		} else if (type === 'richtext') {
			renderRichtextInput(wrap, value);
		} else {
			wrap.innerHTML = multiline ? '<textarea></textarea>' : '<input type="text">';
			wrap.firstElementChild.value = value;
		}
		setDialogHeading(modal.querySelector('.sbt-vfe-dialog'), type, multiline);
		modal.classList.add('is-open');
		(wrap.querySelector('textarea,input,.sbt-vfe-richtext') || wrap.firstElementChild).focus();
	}, true);

	modal.addEventListener('click', function(event){
		if (event.target.closest('.sbt-vfe-pick-image')) {
			event.preventDefault();
			openImageFrame(modal.querySelector('.sbt-vfe-input'));
		} else if (event.target.closest('.sbt-vfe-pick-video')) {
			event.preventDefault();
			openVideoFrame(modal.querySelector('.sbt-vfe-input'));
		}
	});

	modal.addEventListener('change', function(event){
		if (event.target.closest('.sbt-vfe-url-select')) {
			var wrap = modal.querySelector('.sbt-vfe-input');
			var input = wrap.querySelector('.sbt-vfe-url-input');
			if (event.target.value && input) input.value = '';
		} else if (event.target.name === 'sbtVideoType') {
			showVideoSourcePanel(modal.querySelector('.sbt-vfe-input'), event.target.value);
		}
	});

	modal.addEventListener('input', function(event){
		if (!event.target.closest('.sbt-vfe-url-input')) return;
		var select = modal.querySelector('.sbt-vfe-url-select');
		if (select) select.value = '';
	});

	function closeModal(){
		modal.classList.remove('is-open');
		activeField = null;
	}
	modal.querySelector('.sbt-vfe-cancel').addEventListener('click', closeModal);
	modal.querySelector('.sbt-vfe-close').addEventListener('click', closeModal);
	modal.addEventListener('click', function(event){ if (event.target === modal) closeModal(); });

	modal.querySelector('.sbt-vfe-save').addEventListener('click', function(){
		if (!activeField) return;
		var type = activeField.getAttribute('data-sbt-vfe-type') || 'text';
		if (type === 'video_source') {
			var wrap = modal.querySelector('.sbt-vfe-input');
			var checked = wrap.querySelector('input[name="sbtVideoType"]:checked');
			var videoType = checked ? checked.value : 'mp4';
			var valueInput = wrap.querySelector('.sbt-vfe-video-value[data-for="' + videoType + '"]');
			saveVideoSource(activeField, videoType, valueInput ? valueInput.value : '');
			return;
		}
		var value = '';
		if (type === 'url') {
			var selected = modal.querySelector('.sbt-vfe-url-select');
			var direct = modal.querySelector('.sbt-vfe-url-input');
			value = selected && selected.value ? selected.value : (direct ? direct.value : '');
		} else if (type === 'richtext') {
			var richtextEl = modal.querySelector('.sbt-vfe-richtext');
			value = richtextEl ? richtextEl.innerHTML.trim() : '';
		} else {
			var input = modal.querySelector('textarea,input');
			value = input ? input.value : '';
		}
		var reload = activeField.getAttribute('data-sbt-vfe-reload') === '1';
		saveVisualField(activeField, activeField.getAttribute('data-sbt-vfe-path'), value, type, reload);
	});

	document.addEventListener('keydown', function(event){
		if ('Escape' !== event.key) return;
		if (modal.classList.contains('is-open')) closeModal();
		if (galleryModal.classList.contains('is-open')) closeGalleryModal();
	});

	addGalleryEditors();
	// The #lightbox chrome is printed AFTER this script in the page, so at
	// this point getElementById('lightbox') still returns null - defer the
	// lightbox editor hookup until the document has finished parsing.
	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', addLightboxEditor);
	} else {
		addLightboxEditor();
	}

	document.addEventListener('click', function(event){
		var toggleBtn = event.target.closest('.sbt-section-toggle');
		if (!toggleBtn) return;
		event.preventDefault();
		var page = toggleBtn.getAttribute('data-sbt-page');
		var section = toggleBtn.getAttribute('data-sbt-section');
		var data = new FormData();
		if (page) {
			data.append('action', 'sbt_toggle_page_section');
			data.append('nonce', config.pageSectionToggleNonce);
			data.append('page', page);
		} else {
			data.append('action', 'sbt_toggle_home_section');
			data.append('nonce', config.sectionToggleNonce);
		}
		data.append('section', section);
		toggleBtn.disabled = true;
		fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
			.then(function(response){ return response.json(); })
			.then(function(json){
				if (!json || !json.success) throw new Error(json && json.data ? json.data : L.the_change_could_not_be_saved);
				window.location.reload();
			})
			.catch(function(error){ alert(error.message); toggleBtn.disabled = false; });
	});

	document.addEventListener('click', function(event){
		var btnToggle = event.target.closest('.sbt-btn-toggle');
		if (!btnToggle) return;
		event.preventDefault();
		var btnPage = btnToggle.getAttribute('data-sbt-page');
		var buttonKey = btnToggle.getAttribute('data-sbt-btn');
		var data = new FormData();
		if (btnPage) {
			data.append('action', 'sbt_toggle_page_button');
			data.append('nonce', config.pageButtonToggleNonce);
			data.append('page', btnPage);
		} else {
			data.append('action', 'sbt_toggle_home_button');
			data.append('nonce', config.buttonToggleNonce);
		}
		data.append('button', buttonKey);
		btnToggle.disabled = true;
		fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
			.then(function(response){ return response.json(); })
			.then(function(json){
				if (!json || !json.success) throw new Error(json && json.data ? json.data : L.the_change_could_not_be_saved);
				window.location.reload();
			})
			.catch(function(error){ alert(error.message); btnToggle.disabled = false; });
	});
})();
