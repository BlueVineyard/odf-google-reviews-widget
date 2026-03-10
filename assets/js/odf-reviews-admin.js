(function ($) {
	'use strict';

	var ajaxUrl = odfReviewsAdmin.ajaxUrl;
	var nonce   = odfReviewsAdmin.nonce;

	// Sync Now.
	$('#odf-sync-btn').on('click', function () {
		var $btn    = $(this);
		var $status = $('#odf-sync-status');

		$btn.prop('disabled', true).text('Syncing…');
		$status.text('');

		$.post(ajaxUrl, {
			action: 'odf_reviews_sync_now',
			nonce:  nonce
		})
		.done(function (res) {
			if (res.success) {
				var data = res.data;
				$status.css('color', '#16a34a').text(
					'Synced! ' + (data.created || 0) + ' created, ' +
					(data.updated || 0) + ' updated.'
				);
			} else {
				$status.css('color', '#dc2626').text('Error: ' + (res.data || 'Unknown error'));
			}
		})
		.fail(function () {
			$status.css('color', '#dc2626').text('Request failed.');
		})
		.always(function () {
			$btn.prop('disabled', false).text('Sync Reviews Now');
		});
	});

	// Disconnect.
	$('#odf-disconnect-btn').on('click', function () {
		if (!confirm('Disconnect from Google? Existing reviews will remain.')) {
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true).text('Disconnecting…');

		$.post(ajaxUrl, {
			action: 'odf_reviews_disconnect',
			nonce:  nonce
		})
		.done(function (res) {
			if (res.success) {
				location.reload();
			} else {
				alert('Error: ' + (res.data || 'Unknown error'));
				$btn.prop('disabled', false).text('Disconnect');
			}
		})
		.fail(function () {
			alert('Request failed.');
			$btn.prop('disabled', false).text('Disconnect');
		});
	});

	// Account change → load locations.
	$('#odf-account-select').on('change', function () {
		var account    = $(this).val();
		var $locSelect = $('#odf-location-select');

		$locSelect.html('<option value="">Loading…</option>');

		if (!account) {
			$locSelect.html('<option value="">— Select Location —</option>');
			return;
		}

		$.post(ajaxUrl, {
			action:  'odf_reviews_get_locations',
			nonce:   nonce,
			account: account
		})
		.done(function (res) {
			$locSelect.html('<option value="">— Select Location —</option>');
			if (res.success && res.data) {
				$.each(res.data, function (i, loc) {
					$locSelect.append(
						$('<option>').val(loc.name).text(loc.title || loc.name)
					);
				});
			} else {
				$locSelect.html('<option value="">No locations found</option>');
			}
		})
		.fail(function () {
			$locSelect.html('<option value="">Failed to load</option>');
		});
	});

	// Save Location.
	$('#odf-save-location-btn').on('click', function () {
		var account  = $('#odf-account-select').val();
		var location = $('#odf-location-select').val();
		var $status  = $('#odf-location-status');
		var $btn     = $(this);

		if (!account || !location) {
			$status.css('color', '#dc2626').text('Select both account and location.');
			return;
		}

		$btn.prop('disabled', true);
		$status.text('Saving…');

		$.post(ajaxUrl, {
			action:   'odf_reviews_save_location',
			nonce:    nonce,
			account:  account,
			location: location
		})
		.done(function (res) {
			if (res.success) {
				$status.css('color', '#16a34a').text('Saved!');
				// Enable sync button.
				$('#odf-sync-btn').prop('disabled', false);
			} else {
				$status.css('color', '#dc2626').text('Error: ' + (res.data || 'Unknown error'));
			}
		})
		.fail(function () {
			$status.css('color', '#dc2626').text('Request failed.');
		})
		.always(function () {
			$btn.prop('disabled', false);
		});
	});

})(jQuery);
