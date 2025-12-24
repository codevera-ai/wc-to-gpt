/**
 * WC to GPT Admin JavaScript
 */

(function($) {
	'use strict';

	/**
	 * Copy to clipboard functionality.
	 */
	function initCopyToClipboard() {
		$('.wctogpt-copy-url').on('click', function(e) {
			e.preventDefault();

			var $button = $(this);
			var $input = $($button.data('clipboard-target'));
			var originalText = $button.text();

			$input.select();

			try {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText($input.val()).then(function() {
						$button.text(wctogptAdmin.strings.copied);
						setTimeout(function() {
							$button.text(originalText);
						}, 2000);
					}).catch(function() {
						fallbackCopy($input, $button, originalText);
					});
				} else {
					fallbackCopy($input, $button, originalText);
				}
			} catch (err) {
				$button.text(wctogptAdmin.strings.copyFailed);
				setTimeout(function() {
					$button.text(originalText);
				}, 2000);
			}
		});
	}

	/**
	 * Fallback copy method.
	 */
	function fallbackCopy($input, $button, originalText) {
		$input[0].select();
		$input[0].setSelectionRange(0, 99999);

		try {
			document.execCommand('copy');
			$button.text(wctogptAdmin.strings.copied);
		} catch (err) {
			$button.text(wctogptAdmin.strings.copyFailed);
		}

		setTimeout(function() {
			$button.text(originalText);
		}, 2000);
	}

	/**
	 * Manual feed regeneration.
	 */
	function initRegenerate() {
		$('#wctogpt-regenerate').on('click', function(e) {
			e.preventDefault();

			var $button = $(this);
			var $message = $('#wctogpt-regenerate-message');

			if ($button.prop('disabled')) {
				return;
			}

			$button.prop('disabled', true).addClass('is-busy').text(wctogptAdmin.strings.regenerating);
			$message.removeClass('wctogpt-message--success wctogpt-message--error').text('');

			$.ajax({
				url: wctogptAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'wctogpt_regenerate_feed',
					nonce: wctogptAdmin.regenerateNonce
				},
				success: function(response) {
					if (response.success) {
						$message.addClass('wctogpt-message--success').text(response.data.message);
						$('#wctogpt-product-count').text(response.data.product_count);
						$('#wctogpt-last-generated').text(response.data.last_generated);
						$('#wctogpt-file-size').text(response.data.file_size);
					} else {
						$message.addClass('wctogpt-message--error').text(response.data.message || wctogptAdmin.strings.error);
					}
				},
				error: function() {
					$message.addClass('wctogpt-message--error').text(wctogptAdmin.strings.error);
				},
				complete: function() {
					$button.prop('disabled', false).removeClass('is-busy').text(wctogptAdmin.strings.regenerate);
				}
			});
		});
	}

	/**
	 * Character counter for custom description.
	 */
	function initCharCounter() {
		var $textarea = $('#wctogpt_custom_description');
		var $counter = $('.wctogpt-char-counter');
		var maxLength = 5000;

		if (!$textarea.length || !$counter.length) {
			return;
		}

		function updateCounter() {
			var length = $textarea.val().length;
			$counter.text(length + '/' + maxLength);

			if (length > maxLength) {
				$counter.addClass('over-limit');
			} else {
				$counter.removeClass('over-limit');
			}
		}

		$textarea.on('input', updateCounter);
		updateCounter();
	}

	/**
	 * Category picker functionality.
	 */
	function initCategoryPicker() {
		var $picker = $('.wctogpt-category-picker');

		if (!$picker.length) {
			return;
		}

		var $search = $('#wctogpt-category-search');
		var $body = $picker.find('.wctogpt-category-picker-body');
		var $items = $body.find('.wctogpt-category-item');
		var $checkboxes = $body.find('input[type="checkbox"]');
		var $countDisplay = $picker.find('.wctogpt-category-selected-count');
		var $noResults = $picker.find('.wctogpt-category-no-results');

		// Update selected count display.
		function updateSelectedCount() {
			var count = $body.find('input[type="checkbox"]:checked').length;
			if (count > 0) {
				$countDisplay.text(count + ' selected');
			} else {
				$countDisplay.text(wctogptAdmin.strings.allCategories || 'All categories');
			}
		}

		// Search functionality.
		$search.on('input', function() {
			var query = $(this).val().toLowerCase().trim();

			if (query === '') {
				$items.show().removeClass('wctogpt-search-match wctogpt-search-parent');
				$noResults.hide();
				return;
			}

			var matchCount = 0;

			$items.each(function() {
				var $item = $(this);
				var name = $item.data('name') || '';
				var matches = name.indexOf(query) !== -1;

				if (matches) {
					$item.show().addClass('wctogpt-search-match');
					// Show all parent items.
					$item.parents('.wctogpt-category-item').show().addClass('wctogpt-search-parent');
					// Show all child items.
					$item.find('.wctogpt-category-item').show();
					matchCount++;
				} else {
					$item.removeClass('wctogpt-search-match wctogpt-search-parent');
					// Only hide if not a parent of a match.
					if (!$item.find('.wctogpt-search-match').length) {
						$item.hide();
					}
				}
			});

			if (matchCount === 0) {
				$noResults.show();
			} else {
				$noResults.hide();
			}
		});

		// Select all.
		$picker.on('click', '.wctogpt-select-all', function(e) {
			e.preventDefault();
			$body.find('input[type="checkbox"]').prop('checked', true);
			updateSelectedCount();
		});

		// Deselect all.
		$picker.on('click', '.wctogpt-deselect-all', function(e) {
			e.preventDefault();
			$body.find('input[type="checkbox"]').prop('checked', false);
			updateSelectedCount();
		});

		// Expand all.
		$picker.on('click', '.wctogpt-expand-all', function(e) {
			e.preventDefault();
			$body.find('.wctogpt-category-list').addClass('wctogpt-expanded');
		});

		// Collapse all.
		$picker.on('click', '.wctogpt-collapse-all', function(e) {
			e.preventDefault();
			$body.find('.wctogpt-category-list').not('.wctogpt-category-list:first').removeClass('wctogpt-expanded');
		});

		// Toggle child categories on parent click.
		$body.on('click', '.wctogpt-category-item > .wctogpt-category-label', function(e) {
			// If clicking on the checkbox itself, let it handle normally.
			if ($(e.target).is('input')) {
				return;
			}

			var $item = $(this).closest('.wctogpt-category-item');
			var $childList = $item.children('.wctogpt-category-list');

			// If has children, toggle expand and prevent checkbox toggle.
			if ($childList.length) {
				e.preventDefault();
				$childList.toggleClass('wctogpt-expanded');
			}
		});

		// Update count when checkbox changes.
		$checkboxes.on('change', function() {
			updateSelectedCount();
		});

		// Initial count.
		updateSelectedCount();

		// Expand parents of checked items.
		$checkboxes.filter(':checked').each(function() {
			$(this).parents('.wctogpt-category-list').addClass('wctogpt-expanded');
		});
	}

	/**
	 * Initialise on document ready.
	 */
	$(document).ready(function() {
		if (typeof wctogptAdmin !== 'undefined') {
			initCopyToClipboard();
			initRegenerate();
			initCategoryPicker();
		}
		initCharCounter();
	});

})(jQuery);
