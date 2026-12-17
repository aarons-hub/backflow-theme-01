/**
 * Variable products: show the chosen variation's SKU.
 *
 * found_variation fires each time a full combination (e.g. Size + Flange) is
 * picked, with that variation's data; reset_data fires when it's cleared.
 */
jQuery(function ($) {
	var $form = $('.variations_form');
	var $wrap = $('.variation-sku');

	if (!$form.length || !$wrap.length) {
		return;
	}

	$form.on('found_variation', function (event, variation) {
		$wrap.find('.sku').text(variation.sku || '');
		$wrap.prop('hidden', !variation.sku);
	}).on('reset_data', function () {
		$wrap.prop('hidden', true).find('.sku').text('');
	});
});
