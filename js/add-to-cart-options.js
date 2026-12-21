/**
 * "Add to Cart + Options (Beta)" block: when a variation is chosen, show its
 * documents, and its enquiry button if it's Price on application, and point
 * Enquire about this at it. Also runs the "Clear selection" button.
 *
 * The chosen variation's ID is in a data-variation-id attribute, which is
 * removed when there isn't one (see backflow_options_wrapper()).
 */
(function () {
	// "Clear selection": clicking a chosen option unchooses it.
	document.addEventListener('click', function (e) {
		var button = e.target.closest('.backflow-clear-variations');
		if (!button) {
			return;
		}
		button
			.closest('.wp-block-add-to-cart-with-options')
			.querySelectorAll('[role="radio"][aria-checked="true"]')
			.forEach(function (option) {
				option.click();
			});
	});

	var wrapper = document.querySelector('.backflow-options');
	if (!wrapper) {
		return;
	}

	var variations = JSON.parse(wrapper.querySelector('.backflow-options__data').textContent);
	var poa = wrapper.querySelector('.backflow-options__poa');
	var docs = document.querySelector('[data-backflow-docs]');
	var price = document.querySelector('[data-backflow-price]');
	var enquire = document.querySelector('[data-backflow-enquire]');
	var productLink = enquire ? enquire.href : '';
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
		if (enquire) {
			enquire.href = (variation && variation.link) || productLink;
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
