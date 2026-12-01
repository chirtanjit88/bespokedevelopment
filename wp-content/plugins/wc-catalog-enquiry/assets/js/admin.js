/**
 * WooCommerce Catalog Mode & Product Enquiry - Admin JavaScript
 */

(function ($) {
	'use strict';

	$(document).ready(function () {
		// Initialize WordPress Color Pickers
		if ($.fn.wpColorPicker) {
			$('.wcce-color-picker').wpColorPicker();
		}

		// Admin Modal Handling for Enquiry Details
		var $modalOverlay = $('#wcce-admin-modal-overlay');
		var $modalContent = $('#wcce-admin-modal-content');
		var $modalClose = $('#wcce-admin-modal-close');

		function closeAdminModal() {
			$modalOverlay.hide();
		}

		$modalClose.on('click', closeAdminModal);
		$modalOverlay.find('.wcce-admin-modal-backdrop').on('click', closeAdminModal);

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' || e.keyCode === 27) {
				closeAdminModal();
			}
		});

		// Click "View" on an Enquiry Row
		$(document).on('click', '.wcce-btn-view', function (e) {
			e.preventDefault();
			var rawData = $(this).attr('data-enquiry');
			if (!rawData) {
				return;
			}

			try {
				var item = JSON.parse(rawData);
				buildModalContent(item);
				$modalOverlay.css('display', 'flex');
			} catch (err) {
				console.error('Failed to parse enquiry data:', err);
			}
		});

		function buildModalContent(item) {
			var html = '';

			html += '<div class="wcce-modal-detail-row">';
			html += '<div class="wcce-modal-detail-label">Enquiry ID:</div>';
			html += '<div class="wcce-modal-detail-value"><strong>#' + item.id + '</strong> (' + item.created_at + ')</div>';
			html += '</div>';

			html += '<div class="wcce-modal-detail-row">';
			html += '<div class="wcce-modal-detail-label">Customer Name:</div>';
			html += '<div class="wcce-modal-detail-value"><strong>' + escapeHtml(item.customer_name) + '</strong></div>';
			html += '</div>';

			html += '<div class="wcce-modal-detail-row">';
			html += '<div class="wcce-modal-detail-label">Customer Email:</div>';
			html += '<div class="wcce-modal-detail-value"><a href="mailto:' + escapeHtml(item.customer_email) + '">' + escapeHtml(item.customer_email) + '</a></div>';
			html += '</div>';

			html += '<div class="wcce-modal-detail-row">';
			html += '<div class="wcce-modal-detail-label">Phone Number:</div>';
			html += '<div class="wcce-modal-detail-value"><a href="tel:' + escapeHtml(item.customer_phone) + '">' + escapeHtml(item.customer_phone || 'N/A') + '</a></div>';
			html += '</div>';

			if (item.customer_address) {
				html += '<div class="wcce-modal-detail-row">';
				html += '<div class="wcce-modal-detail-label">Address / Location:</div>';
				html += '<div class="wcce-modal-detail-value">' + escapeHtml(item.customer_address).replace(/\n/g, '<br>') + '</div>';
				html += '</div>';
			}

			html += '<div class="wcce-modal-detail-row">';
			html += '<div class="wcce-modal-detail-label">Product Name:</div>';
			html += '<div class="wcce-modal-detail-value">';
			html += '<a href="' + escapeHtml(item.product_url) + '" target="_blank"><strong>' + escapeHtml(item.product_name) + '</strong></a> (#' + item.product_id + ')';
			html += '</div>';
			html += '</div>';

			if (item.variation_details) {
				html += '<div class="wcce-modal-detail-row">';
				html += '<div class="wcce-modal-detail-label">Variation Details:</div>';
				html += '<div class="wcce-modal-detail-value"><span class="wcce-variation-badge">' + escapeHtml(item.variation_details) + '</span></div>';
				html += '</div>';
			}

			html += '<div class="wcce-modal-detail-row">';
			html += '<div class="wcce-modal-detail-label">IP Address:</div>';
			html += '<div class="wcce-modal-detail-value">' + escapeHtml(item.ip_address || 'Unknown') + '</div>';
			html += '</div>';

			html += '<div style="margin-top: 14px;"><strong>Customer Message:</strong></div>';
			html += '<div class="wcce-modal-message-box">' + escapeHtml(item.message).replace(/\n/g, '<br>') + '</div>';

			// Status update action bar
			html += '<div class="wcce-modal-status-bar">';
			html += '<label for="wcce-modal-status-select" style="font-weight: 600;">Update Status:</label>';
			html += '<select id="wcce-modal-status-select">';
			var statuses = {
				'new': 'New',
				'in_progress': 'In Progress',
				'responded': 'Responded',
				'closed': 'Closed'
			};
			$.each(statuses, function (k, v) {
				var sel = (k === item.status) ? ' selected' : '';
				html += '<option value="' + k + '"' + sel + '>' + v + '</option>';
			});
			html += '</select>';
			html += '<button type="button" class="button button-primary" id="wcce-btn-save-status" data-id="' + item.id + '">Save Status</button>';
			html += '<span id="wcce-status-ajax-msg" style="margin-left: 10px; font-weight: 600;"></span>';
			html += '</div>';

			$modalContent.html(html);
		}

		// Save status via AJAX
		$(document).on('click', '#wcce-btn-save-status', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var id = $btn.data('id');
			var newStatus = $('#wcce-modal-status-select').val();
			var $msg = $('#wcce-status-ajax-msg');

			$btn.prop('disabled', true);
			$msg.text('Saving...').css('color', '#64748b');

			$.post(wcce_admin_vars.ajax_url, {
				action: 'wcce_update_enquiry_status',
				nonce: wcce_admin_vars.nonce,
				id: id,
				status: newStatus
			}, function (res) {
				if (res && res.success) {
					$msg.text(wcce_admin_vars.i18n.saved).css('color', '#16a34a');
					setTimeout(function () {
						window.location.reload();
					}, 800);
				} else {
					$msg.text(wcce_admin_vars.i18n.error).css('color', '#dc2626');
					$btn.prop('disabled', false);
				}
			}).fail(function () {
				$msg.text(wcce_admin_vars.i18n.error).css('color', '#dc2626');
				$btn.prop('disabled', false);
			});
		});

		function escapeHtml(text) {
			if (!text) return '';
			return String(text)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;')
				.replace(/'/g, '&#039;');
		}
	});

})(jQuery);
