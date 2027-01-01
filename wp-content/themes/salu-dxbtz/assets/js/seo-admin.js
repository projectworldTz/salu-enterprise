/**
 * SALU DXBTZ admin: live character counters for SEO fields, and the media picker for the
 * social sharing image on pages. Works without the block editor.
 */
(function () {
	'use strict';

	function updateCounter(input) {
		var max = parseInt(input.getAttribute('data-seo-count'), 10);
		var wrap = input.parentNode;
		var counter = wrap ? wrap.querySelector('[data-seo-counter]') : null;
		if (!counter) {
			return;
		}
		var length = input.value.length;
		counter.textContent = String(length);
		counter.style.color = max && length > max ? '#b42318' : '';
	}

	function initCounters() {
		var inputs = document.querySelectorAll('[data-seo-count]');
		Array.prototype.forEach.call(inputs, function (input) {
			updateCounter(input);
			input.addEventListener('input', function () {
				updateCounter(input);
			});
		});
	}

	function initImagePicker() {
		var buttons = document.querySelectorAll('[data-seo-pick]');
		if (!buttons.length || typeof wp === 'undefined' || !wp.media) {
			return;
		}
		Array.prototype.forEach.call(buttons, function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				var box = button.closest('.salu-seo-image');
				var input = box ? box.querySelector('[data-seo-image-input]') : null;
				var preview = box ? box.querySelector('[data-seo-image-preview]') : null;
				var frame = wp.media({
					title: ( window.saluI18n || {} ).chooseSharingImage || 'Choose sharing image',
					button: { text: ( window.saluI18n || {} ).useThisImage || 'Use this image' },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (input) {
						input.value = attachment.id;
					}
					if (preview) {
						preview.innerHTML = '';
						var img = document.createElement('img');
						img.src = (attachment.sizes && attachment.sizes.medium) ? attachment.sizes.medium.url : attachment.url;
						img.alt = '';
						img.style.maxWidth = '240px';
						img.style.height = 'auto';
						preview.appendChild(img);
					}
				});
				frame.open();
			});
		});

		var clears = document.querySelectorAll('[data-seo-clear]');
		Array.prototype.forEach.call(clears, function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				var box = button.closest('.salu-seo-image');
				var input = box ? box.querySelector('[data-seo-image-input]') : null;
				var preview = box ? box.querySelector('[data-seo-image-preview]') : null;
				if (input) {
					input.value = '0';
				}
				if (preview) {
					preview.innerHTML = '';
				}
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initCounters();
		initImagePicker();
	});
}());
