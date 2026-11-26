/**
 * Penalis Event WP Admin helpers:
 * - Auto-slug generation on new Series / Edition forms
 * - Confirmation prompts on destructive actions
 * - WordPress Media Library picker for QRIS image in Settings
 */
(function () {
	'use strict';

	function slugify(value) {
		return String(value || '')
			.toLowerCase()
			.trim()
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '')
			.slice(0, 120);
	}

	// Auto-slug on unlocked inputs
	document.querySelectorAll('[data-pe-slug-source]').forEach(function (sourceInput) {
		var targetSelector = sourceInput.getAttribute('data-pe-slug-source');
		var slugInput = targetSelector ? document.querySelector(targetSelector) : null;
		if (!slugInput) {
			return;
		}

		slugInput.addEventListener('input', function () {
			slugInput.setAttribute('data-pe-slug-locked', '1');
		});

		sourceInput.addEventListener('input', function () {
			if (slugInput.getAttribute('data-pe-slug-locked') === '1') {
				return;
			}
			slugInput.value = slugify(sourceInput.value);
		});
	});

	// Confirmation prompts for cancellation forms
	document.querySelectorAll('form[data-pe-confirm]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			var msg = form.getAttribute('data-pe-confirm') || 'Lanjutkan tindakan ini?';
			if (!window.confirm(msg)) {
				event.preventDefault();
			}
		});
	});

	// QRIS Media Library picker on Pengaturan screen
	var pickBtn = document.getElementById('pe-pick-qris-btn');
	var resetBtn = document.getElementById('pe-reset-qris-btn');
	var hiddenId = document.getElementById('pe-qris-attachment-id');
	var previewImg = document.getElementById('pe-qris-preview-img');

	if (pickBtn && hiddenId && previewImg && window.wp && window.wp.media) {
		var frame = null;
		pickBtn.addEventListener('click', function () {
			if (!frame) {
				frame = window.wp.media({
					title: 'Pilih Gambar QRIS Donasi',
					button: { text: 'Gunakan Gambar Ini' },
					library: { type: 'image' },
					multiple: false
				});

				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (attachment && attachment.id) {
						hiddenId.value = String(attachment.id);
						previewImg.src = attachment.url || previewImg.src;
					}
				});
			}
			frame.open();
		});
	}

	if (resetBtn && hiddenId && previewImg) {
		resetBtn.addEventListener('click', function () {
			hiddenId.value = '0';
			var def = previewImg.getAttribute('data-default-src');
			if (def) {
				previewImg.src = def;
			}
		});
	}
})();
