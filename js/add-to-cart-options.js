/**
 * "Add to Cart + Options (Beta)" block: when a variation is chosen, show its
 * documents, and its enquiry button if it's Price on application.
 *
 * The chosen variation's ID is in a data-variation-id attribute, which is
 * removed when there isn't one (see backflow_options_wrapper()).
 */
(function () {
	var wrapper = document.querySelector('.backflow-options');
	if (!wrapper) {
		return;
	}

	var variations = JSON.parse(wrapper.querySelector('.backflow-options__data').textContent);
	var poa = wrapper.querySelector('.backflow-options__poa');
	var docs = document.querySelector('[data-backflow-docs]');
	var price = document.querySelector('[data-backflow-price]');
	var productDocs = docs ? docs.innerHTML : '';
	var current = '';

	function update() {
		var field = wrapper.querySelector('[data-variation-id]');
		var id = field ? field.dataset.variationId : '';
		if (id === current) {
			return;
		}
		current = id;

		var variation = variations[id];
		var enquiry = variation && variation.enquiry;

		if (docs) {
			docs.innerHTML = variation ? variation.docs : productDocs;
		}
		if (price) {
			price.innerHTML = (variation && variation.price) || '';
		}
		if (enquiry) {
			poa.querySelector('a').href = enquiry;
		}
		poa.hidden = !enquiry;
		wrapper.classList.toggle('is-poa', !!enquiry);
	}

	new MutationObserver(update).observe(wrapper, {
		subtree: true,
		childList: true,
		attributes: true,
		attributeFilter: ['data-variation-id'],
	});
	update();
})();
