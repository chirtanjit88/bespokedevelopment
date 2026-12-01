/**
 * WooCommerce Catalog Mode & Product Enquiry - Frontend JavaScript
 *
 * Handles popup modal interaction, product & variation context detection,
 * client-side validation, AJAX submissions, and accessibility.
 */

(function ($) {
	'use strict';

	// Cache DOM elements and state
	var $body = $('body');
	var $modalOverlay = $('#wcce-modal-overlay');
	var $modalContainer = $modalOverlay.find('.wcce-modal-container');
	var $modalClose = $('#wcce-modal-close');
	var $modalBackdrop = $modalOverlay.find('.wcce-modal-backdrop');

	// Active product state
	var currentProductState = {
		id: 0,
		title: '',
		url: '',
		sku: '',
		image: '',
		price: '',
		isVariable: false,
		variationId: 0,
		variationDetails: ''
	};

	// Track variable product changes on single product pages
	var singlePageVariation = {
		id: 0,
		details: '',
		isSet: false
	};

	/**
	 * Listen to WooCommerce variable product form events.
	 */
	function initWooCommerceVariationTracking() {
		var $variationForm = $('form.variations_form');
		if (!$variationForm.length) {
			return;
		}

		// When a variation is found/selected
		$variationForm.on('found_variation', function (event, variation) {
			if (variation && variation.variation_id) {
				singlePageVariation.id = variation.variation_id;
				singlePageVariation.isSet = true;

				// Build formatted string of selected attributes
				var attrStrings = [];
				if (variation.attributes) {
					$.each(variation.attributes, function (attrKey, attrVal) {
						var cleanName = attrKey.replace('attribute_pa_', '').replace('attribute_', '');
						cleanName = cleanName.charAt(0).toUpperCase() + cleanName.slice(1);
						if (attrVal) {
							attrStrings.push(cleanName + ': ' + attrVal);
						}
					});
				}
				singlePageVariation.details = attrStrings.join(', ');
			}
		});

		// When variations are reset / cleared
		$variationForm.on('reset_data', function () {
			singlePageVariation.id = 0;
			singlePageVariation.details = '';
			singlePageVariation.isSet = false;
		});
	}

	/**
	 * Open enquiry modal with populated product info.
	 */
	function openModal(productData) {
		currentProductState = $.extend({}, productData);

		// Populate Modal Preview Card
		$('#wcce-modal-product-title').text(currentProductState.title);
		if (currentProductState.image) {
			$('#wcce-modal-product-img').attr('src', currentProductState.image).attr('alt', currentProductState.title);
		}

		var $skuBadge = $('#wcce-modal-product-sku');
		if (currentProductState.sku) {
			$skuBadge.text('SKU: ' + currentProductState.sku).show();
		} else {
			$skuBadge.hide();
		}

		var $varBadge = $('#wcce-modal-variation-badge');
		if (currentProductState.variationDetails) {
			$varBadge.text(currentProductState.variationDetails).show();
		} else {
			$varBadge.hide();
		}

		// Populate Form Hidden & Display Fields
		$('#modal-wcce-product-id').val(currentProductState.id);
		$('#modal-wcce-product-name').val(currentProductState.title);
		$('#modal-wcce-variation-id').val(currentProductState.variationId || 0);
		$('#modal-wcce-variation-details').val(currentProductState.variationDetails || '');

		// Clear previous notices
		$('#wcce-enquiry-form-modal .wcce-form-notice').hide().empty();
		$('#wcce-enquiry-form-modal .wcce-field-error').removeClass('wcce-field-error');

		// Display overlay with animation
		$body.addClass('wcce-modal-open');
		$modalOverlay.css('display', 'flex');
		setTimeout(function () {
			$modalOverlay.addClass('wcce-active');
			// Accessibility: focus on first form field
			$('#modal-wcce-customer-name').trigger('focus');
		}, 10);
	}

	/**
	 * Close enquiry modal dialog.
	 */
	function closeModal() {
		$modalOverlay.removeClass('wcce-active');
		setTimeout(function () {
			$modalOverlay.hide();
			$body.removeClass('wcce-modal-open');
		}, 260);
	}

	/**
	 * Handle Click on "Enquire Now" Buttons.
	 */
	function onEnquireButtonClick(e) {
		e.preventDefault();
		var $btn = $(this);

		var isVariable = $btn.data('is-variable') === 1 || $btn.data('is-variable') === '1';
		var isSingle = $btn.hasClass('wcce-context-single');

		var productData = {
			id: parseInt($btn.data('product-id'), 10) || 0,
			title: $btn.data('product-title') || '',
			url: $btn.data('product-url') || '',
			sku: $btn.data('product-sku') || '',
			image: $btn.data('product-image') || '',
			price: $btn.data('product-price') || '',
			isVariable: isVariable,
			variationId: 0,
			variationDetails: ''
		};

		// If on single variable product, check if variation has been selected
		if (isSingle && isVariable) {
			if (!singlePageVariation.isSet || !singlePageVariation.id) {
				alert(wcce_ajax.i18n.select_variation);
				$('form.variations_form select').first().focus();
				return;
			}
			productData.variationId = singlePageVariation.id;
			productData.variationDetails = singlePageVariation.details;
		}

		// Fallback check if popup modal is disabled
		if (!wcce_ajax.enable_popup) {
			if (wcce_ajax.fallback_url) {
				var targetUrl = wcce_ajax.fallback_url + (wcce_ajax.fallback_url.indexOf('?') > -1 ? '&' : '?') + 'product_id=' + productData.id;
				window.location.href = targetUrl;
				return;
			}
		}

		// Open Modal
		openModal(productData);
	}

	/**
	 * Display inline feedback message inside form.
	 */
	function showFormNotice($form, type, message) {
		var $notice = $form.find('.wcce-form-notice');
		$notice.removeClass('wcce-notice-success wcce-notice-error')
			.addClass('wcce-notice-' + type)
			.html(message)
			.fadeIn(200);
	}

	/**
	 * Handle AJAX form submission.
	 */
	function onFormSubmit(e) {
		e.preventDefault();
		var $form = $(this);
		var $submitBtn = $form.find('.wcce-submit-btn');
		var $btnText = $submitBtn.find('.wcce-submit-btn-text');
		var $spinner = $submitBtn.find('.wcce-submit-spinner');
		var $notice = $form.find('.wcce-form-notice');

		// Reset validation highlights
		$form.find('.wcce-field-error').removeClass('wcce-field-error');
		$notice.hide();

		// Client-side required validation
		var isValid = true;
		var firstInvalidField = null;

		$form.find('[required]').each(function () {
			var $field = $(this);
			if ($field.is(':checkbox')) {
				if (!$field.is(':checked')) {
					isValid = false;
					$field.addClass('wcce-field-error');
					if (!firstInvalidField) {
						firstInvalidField = $field;
					}
				}
			} else {
				if (!$.trim($field.val())) {
					isValid = false;
					$field.addClass('wcce-field-error');
					if (!firstInvalidField) {
						firstInvalidField = $field;
					}
				}
			}
		});

		// Validate email format
		var $emailField = $form.find('input[type="email"]');
		if ($emailField.length && $emailField.val()) {
			var emailVal = $.trim($emailField.val());
			var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			if (!emailRegex.test(emailVal)) {
				isValid = false;
				$emailField.addClass('wcce-field-error');
				if (!firstInvalidField) {
					firstInvalidField = $emailField;
				}
			}
		}

		if (!isValid) {
			showFormNotice($form, 'error', wcce_ajax.i18n.name_required);
			if (firstInvalidField) {
				firstInvalidField.focus();
			}
			return;
		}

		// Disable button and show spinner
		$submitBtn.prop('disabled', true);
		$spinner.show();
		$btnText.text(wcce_ajax.i18n.sending);

		var formData = $form.serialize();

		$.ajax({
			url: wcce_ajax.ajax_url,
			type: 'POST',
			data: formData,
			dataType: 'json'
		})
		.done(function (response) {
			if (response && response.success) {
				showFormNotice($form, 'success', response.data.message || 'Enquiry sent successfully!');
				$form.trigger('reset');

				// If in modal, auto-close after 2.5 seconds or let user close
				if ($form.hasClass('wcce-form-modal')) {
					setTimeout(function () {
						closeModal();
					}, 2500);
				}
			} else {
				var errMsg = (response && response.data && response.data.message) ? response.data.message : wcce_ajax.i18n.network_error;
				showFormNotice($form, 'error', errMsg);
			}
		})
		.fail(function (jqXHR) {
			var errMsg = wcce_ajax.i18n.network_error;
			if (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message) {
				errMsg = jqXHR.responseJSON.data.message;
			}
			showFormNotice($form, 'error', errMsg);
		})
		.always(function () {
			$submitBtn.prop('disabled', false);
			$spinner.hide();
			$btnText.text(wcce_ajax.i18n.submit);
		});
	}

	/**
	 * Setup Keyboard and Focus Accessibility.
	 */
	function setupAccessibility() {
		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' || e.keyCode === 27) {
				if ($modalOverlay.is(':visible')) {
					closeModal();
				}
			}
		});

		// Focus trap inside modal when open
		$modalContainer.on('keydown', function (e) {
			if (e.key === 'Tab' || e.keyCode === 9) {
				var focusableEls = $modalContainer.find('button, [href], input:not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])');
				var firstFocusable = focusableEls.first();
				var lastFocusable = focusableEls.last();

				if (e.shiftKey) {
					if (document.activeElement === firstFocusable[0]) {
						lastFocusable.focus();
						e.preventDefault();
					}
				} else {
					if (document.activeElement === lastFocusable[0]) {
						firstFocusable.focus();
						e.preventDefault();
					}
				}
			}
		});
	}

	/**
	 * Document Ready Initialization.
	 */
	$(document).ready(function () {
		initWooCommerceVariationTracking();
		setupAccessibility();

		// Delegated click on enquiry buttons
		$(document).on('click', '.wcce-enquire-btn', onEnquireButtonClick);

		// Close modal button
		$modalClose.on('click', closeModal);

		// Close clicking on backdrop
		$modalBackdrop.on('click', closeModal);

		// Form submission listeners (modal and inline forms)
		$(document).on('submit', '.wcce-enquiry-form', onFormSubmit);
	});

})(jQuery);
