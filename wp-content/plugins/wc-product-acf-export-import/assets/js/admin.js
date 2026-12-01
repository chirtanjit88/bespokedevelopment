/**
 * WooCommerce Product ACF Export & Import Admin JavaScript
 */

(function($) {
	'use strict';

	$(document).ready(function() {

		// ----------------------------------------------------
		// 1. EXPORT TAB INTERACTIONS
		// ----------------------------------------------------

		// Select All Columns
		$('.wcpaei-btn-select-all').on('click', function(e) {
			e.preventDefault();
			$('.wcpaei-checkbox-item input[type="checkbox"]').prop('checked', true);
			$('.wcpaei-toggle-subgroup').prop('checked', true);
		});

		// Deselect All Columns
		$('.wcpaei-btn-deselect-all').on('click', function(e) {
			e.preventDefault();
			$('.wcpaei-checkbox-item input[type="checkbox"]').prop('checked', false);
			$('.wcpaei-toggle-subgroup').prop('checked', false);
		});

		// Subgroup Toggle
		$('.wcpaei-toggle-subgroup').on('change', function() {
			var isChecked = $(this).is(':checked');
			$(this).closest('.wcpaei-group-box').find('.wcpaei-checkbox-item input[type="checkbox"]').prop('checked', isChecked);
		});

		// ----------------------------------------------------
		// 2. IMPORT WIZARD STATE & DATA
		// ----------------------------------------------------

		var importState = {
			fileToken: '',
			totalRows: 0,
			headers: [],
			previewRows: [],
			mapping: {},
			coreOptions: [],
			acfOptions: [],
			processedRows: 0,
			createdCount: 0,
			updatedCount: 0,
			skippedCount: 0,
			errorCount: 0,
			isCancelled: false,
			batchSize: 10
		};

		// Drag & Drop File Zone
		var $dropzone = $('#wcpaei-dropzone');
		var $fileInput = $('#wcpaei_csv_file');

		$dropzone.on('dragover dragenter', function(e) {
			e.preventDefault();
			e.stopPropagation();
			$(this).addClass('dragover');
		});

		$dropzone.on('dragleave drop', function(e) {
			e.preventDefault();
			e.stopPropagation();
			$(this).removeClass('dragover');
		});

		$dropzone.on('drop', function(e) {
			var files = e.originalEvent.dataTransfer.files;
			if (files.length > 0) {
				$fileInput[0].files = files;
				updateSelectedFilename(files[0].name);
			}
		});

		$fileInput.on('change', function() {
			if (this.files.length > 0) {
				updateSelectedFilename(this.files[0].name);
			}
		});

		function updateSelectedFilename(name) {
			$('#wcpaei-selected-filename').html('<span class="dashicons dashicons-media-spreadsheet"></span> ' + escapeHtml(name));
		}

		// Step 1 -> Upload & Inspect CSV
		$('#wcpaei-btn-start-upload').on('click', function(e) {
			e.preventDefault();

			var file = $fileInput[0].files[0];
			if (!file) {
				alert(wcpaei_vars.i18n.select_file);
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true).text(wcpaei_vars.i18n.uploading);

			var formData = new FormData();
			formData.append('action', 'wcpaei_upload_preview');
			formData.append('nonce', wcpaei_vars.nonce);
			formData.append('file', file);
			formData.append('delimiter', $('#wcpaei_import_delimiter').val());

			$.ajax({
				url: wcpaei_vars.ajax_url,
				type: 'POST',
				data: formData,
				contentType: false,
				processData: false,
				success: function(response) {
					$btn.prop('disabled', false).text('Continue to Column Mapping →');
					if (response.success) {
						importState.fileToken    = response.data.file_token;
						importState.totalRows    = response.data.total_rows;
						importState.headers      = response.data.headers;
						importState.previewRows  = response.data.preview_rows;
						importState.mapping      = response.data.mapping;
						importState.coreOptions  = response.data.core_options;
						importState.acfOptions   = response.data.acf_options;

						renderMappingTable();
						showStep('mapping');
					} else {
						alert(response.data.message || wcpaei_vars.i18n.error_occurred);
					}
				},
				error: function(xhr, status, error) {
					$btn.prop('disabled', false).text('Continue to Column Mapping →');
					alert(wcpaei_vars.i18n.error_occurred + ' (' + error + ')');
				}
			});
		});

		// Back to upload
		$('#wcpaei-btn-back-upload').on('click', function(e) {
			e.preventDefault();
			showStep('upload');
		});

		// Render Mapping Table
		function renderMappingTable() {
			$('#wcpaei-mapped-total-rows').text(importState.totalRows);
			$('#wcpaei-mapped-total-cols').text(importState.headers.length);

			var $tbody = $('#wcpaei-mapping-tbody').empty();

			$.each(importState.headers, function(idx, headerName) {
				var sampleVal = '';
				if (importState.previewRows.length > 0 && importState.previewRows[0][idx] !== undefined) {
					sampleVal = importState.previewRows[0][idx];
				}

				var suggested = importState.mapping[idx] || { type: 'ignore', target: '' };
				var selectedVal = '';
				if (suggested.type === 'core') {
					selectedVal = 'core:' + suggested.target;
				} else if (suggested.type === 'acf') {
					selectedVal = 'acf:' + suggested.target;
				}

				var selectHtml = '<select name="wcpaei_col_map_' + idx + '" class="wcpaei-col-select" data-col-idx="' + idx + '">';
				selectHtml += '<option value="">' + escapeHtml(wcpaei_vars.i18n.do_not_import) + '</option>';

				// Core Fields Group
				selectHtml += '<optgroup label="WooCommerce Core Fields">';
				$.each(importState.coreOptions, function(_, opt) {
					var sel = (opt.value === selectedVal) ? ' selected' : '';
					selectHtml += '<option value="' + escapeHtml(opt.value) + '"' + sel + '>' + escapeHtml(opt.label) + '</option>';
				});
				selectHtml += '</optgroup>';

				// ACF Fields Group
				if (importState.acfOptions.length > 0) {
					selectHtml += '<optgroup label="Associated ACF Fields">';
					$.each(importState.acfOptions, function(_, opt) {
						var sel = (opt.value === selectedVal) ? ' selected' : '';
						selectHtml += '<option value="' + escapeHtml(opt.value) + '"' + sel + '>' + escapeHtml(opt.label) + '</option>';
					});
					selectHtml += '</optgroup>';
				}

				selectHtml += '</select>';

				var rowHtml = '<tr>' +
					'<td><strong>' + escapeHtml(headerName) + '</strong></td>' +
					'<td>' + selectHtml + '</td>' +
					'<td><span class="wcpaei-mapping-preview" title="' + escapeHtml(sampleVal) + '">' + escapeHtml(sampleVal || '(empty)') + '</span></td>' +
					'</tr>';

				$tbody.append(rowHtml);
			});
		}

		// Step 2 -> Start Import Execution
		$('#wcpaei-btn-start-import').on('click', function(e) {
			e.preventDefault();

			// Gather mapping
			var finalMapping = {};
			var hasAnyMapped = false;
			$('.wcpaei-col-select').each(function() {
				var idx = $(this).data('col-idx');
				var val = $(this).val();
				finalMapping[idx] = val;
				if (val && val !== '') {
					hasAnyMapped = true;
				}
			});

			if (!hasAnyMapped) {
				alert(wcpaei_vars.i18n.no_fields_mapped);
				return;
			}

			importState.mapping       = finalMapping;
			importState.processedRows = 0;
			importState.createdCount  = 0;
			importState.updatedCount  = 0;
			importState.skippedCount  = 0;
			importState.errorCount    = 0;
			importState.isCancelled   = false;
			importState.batchSize     = parseInt($('#wcpaei_batch_size').val(), 10) || 10;

			// Reset UI
			$('#wcpaei-stat-processed').text('0');
			$('#wcpaei-stat-created').text('0');
			$('#wcpaei-stat-updated').text('0');
			$('#wcpaei-stat-skipped').text('0');
			$('#wcpaei-stat-errors').text('0');
			$('#wcpaei-log-console').empty();
			updateProgressBar(0);

			showStep('progress');
			addLogEntry('info', 'Started import: ' + importState.totalRows + ' rows to process in batches of ' + importState.batchSize + '...');

			processBatchChunk(0);
		});

		// Recursive batch execution
		function processBatchChunk(offset) {
			if (importState.isCancelled) {
				addLogEntry('warning', wcpaei_vars.i18n.import_stopped);
				cleanupTempFile();
				return;
			}

			$.ajax({
				url: wcpaei_vars.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'wcpaei_process_batch',
					nonce: wcpaei_vars.nonce,
					file_token: importState.fileToken,
					offset: offset,
					batch_size: importState.batchSize,
					mapping: importState.mapping,
					match_by: $('#wcpaei_match_by').val(),
					update_action: $('#wcpaei_update_action').val(),
					download_images: $('#wcpaei_download_images').is(':checked') ? 1 : 0,
					delimiter: $('#wcpaei_import_delimiter').val()
				},
				success: function(response) {
					if (!response.success) {
						addLogEntry('error', response.data.message || wcpaei_vars.i18n.error_occurred);
						return;
					}

					var data = response.data;
					importState.processedRows += data.processed;
					importState.createdCount  += data.created;
					importState.updatedCount  += data.updated;
					importState.skippedCount  += data.skipped;
					importState.errorCount    += data.errors;

					$('#wcpaei-stat-processed').text(importState.processedRows);
					$('#wcpaei-stat-created').text(importState.createdCount);
					$('#wcpaei-stat-updated').text(importState.updatedCount);
					$('#wcpaei-stat-skipped').text(importState.skippedCount);
					$('#wcpaei-stat-errors').text(importState.errorCount);

					// Calculate percentage
					var percent = importState.totalRows > 0 ? Math.min(100, Math.round((importState.processedRows / importState.totalRows) * 100)) : 100;
					updateProgressBar(percent);

					// Render log entries
					if (data.logs && data.logs.length > 0) {
						$.each(data.logs, function(_, item) {
							addLogEntry(item.status, item.message);
						});
					}

					// Check finish
					if (data.is_finished || data.processed === 0 || importState.processedRows >= importState.totalRows) {
						updateProgressBar(100);
						finishImport();
					} else {
						// Continue next batch
						processBatchChunk(data.next_offset);
					}
				},
				error: function(xhr, status, error) {
					addLogEntry('error', wcpaei_vars.i18n.error_occurred + ' (' + error + ')');
				}
			});
		}

		// Update Progress Bar
		function updateProgressBar(percent) {
			$('#wcpaei-progress-bar').css('width', percent + '%');
			$('#wcpaei-progress-percent').text(percent + '%');
		}

		// Add entry to Live Log Console
		function addLogEntry(status, message) {
			var $console = $('#wcpaei-log-console');
			var now = new Date();
			var timeStr = padZero(now.getHours()) + ':' + padZero(now.getMinutes()) + ':' + padZero(now.getSeconds());

			var tagClass = 'wcpaei-log-tag-' + (status || 'info');
			var tagLabel = (status || 'INFO').toUpperCase();

			var entryHtml = '<div class="wcpaei-log-entry">' +
				'<span style="color:#858585;">[' + timeStr + ']</span> ' +
				'<span class="wcpaei-log-tag ' + tagClass + '">' + tagLabel + '</span> ' +
				escapeHtml(message) +
				'</div>';

			$console.append(entryHtml);
			$console.scrollTop($console[0].scrollHeight);
		}

		// Clear log console button
		$('#wcpaei-btn-clear-log').on('click', function() {
			$('#wcpaei-log-console').empty();
		});

		// Cancel Import
		$('#wcpaei-btn-cancel-import').on('click', function() {
			if (confirm(wcpaei_vars.i18n.confirm_cancel)) {
				importState.isCancelled = true;
				$(this).prop('disabled', true).text('Cancelling...');
			}
		});

		// Finish Import
		function finishImport() {
			addLogEntry('created', wcpaei_vars.i18n.import_completed);
			cleanupTempFile();

			setTimeout(function() {
				var summary = 'Processed <strong>' + importState.processedRows + '</strong> product rows: ' +
					'<strong>' + importState.createdCount + '</strong> created, ' +
					'<strong>' + importState.updatedCount + '</strong> updated, ' +
					'<strong>' + importState.skippedCount + '</strong> skipped, ' +
					'<strong>' + importState.errorCount + '</strong> errors.';

				$('#wcpaei-finished-summary').html(summary);
				showStep('finished');
			}, 800);
		}

		// Cleanup Temp File via AJAX
		function cleanupTempFile() {
			if (!importState.fileToken) {
				return;
			}
			$.post(wcpaei_vars.ajax_url, {
				action: 'wcpaei_cleanup_temp',
				nonce: wcpaei_vars.nonce,
				file_token: importState.fileToken
			});
		}

		// Import Another File
		$('#wcpaei-btn-import-another').on('click', function(e) {
			e.preventDefault();
			$fileInput.val('');
			$('#wcpaei-selected-filename').empty();
			showStep('upload');
		});

		// Helper: Switch Wizard Step
		function showStep(stepName) {
			$('.wcpaei-wizard-step').hide();
			$('#wcpaei-step-' + stepName).fadeIn(200);
		}

		// Helper: Escape HTML
		function escapeHtml(text) {
			if (!text) return '';
			return $('<div>').text(text).html();
		}

		// Helper: Pad Number
		function padZero(num) {
			return (num < 10 ? '0' : '') + num;
		}

	});

})(jQuery);

