/**
 * Product edit screen: a "Choose file" button beside each document field,
 * which opens the Media Library and fills in the chosen PDF's address.
 *
 * The field can still be typed in, for links to files kept elsewhere.
 * Variations load after the page, so buttons are added again when they do.
 */
jQuery(function ($) {
	var settings = window.backflowDocsAdmin || {};

	function addButtons() {
		$('input[data-backflow-file]').each(function () {
			var $input = $(this);
			if ($input.parent().hasClass('backflow-file-field')) {
				return;
			}
			$input
				.wrap('<span class="backflow-file-field"></span>')
				.after(
					$('<button type="button" class="button backflow-file-field__choose"></button>').text(settings.button || 'Choose file')
				);
		});
	}

	$(document.body).on('click', '.backflow-file-field__choose', function () {
		var $input = $(this).siblings('input');
		var frame = wp.media({
			title: settings.title || 'Choose a PDF',
			library: { type: $input.data('backflow-file') },
			button: { text: settings.select || 'Use this file' },
			multiple: false
		});
		frame.on('select', function () {
			var file = frame.state().get('selection').first().toJSON();
			// "change" lets WooCommerce know the variation needs saving.
			$input.val(file.url).trigger('change');
		});
		frame.open();
	});

	addButtons();
	$('#woocommerce-product-data').on('woocommerce_variations_loaded woocommerce_variations_added', addButtons);
});
