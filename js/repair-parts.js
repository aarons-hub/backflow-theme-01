/**
 * Repair parts row: show the parts for the chosen size, and run the arrows.
 *
 * The chosen variation's ID is in a data-variation-id attribute, set by
 * backflow_options_wrapper() and removed when there isn't one.
 */
(function () {
	var section = document.querySelector('[data-backflow-parts]');
	if (!section) {
		return;
	}

	var data = JSON.parse(section.querySelector('.backflow-parts__data').textContent);
	var heading = section.querySelector('.backflow-parts__heading');
	var hint = section.querySelector('.backflow-parts__hint');
	var row = section.querySelector('.backflow-parts__row');
	var list = section.querySelector('.backflow-parts__list');
	var previous = section.querySelector('.is-previous');
	var next = section.querySelector('.is-next');
	var options = document.querySelector('.backflow-options');
	var shownGroup = null;

	function updateArrows() {
		var end = list.scrollWidth - list.clientWidth;
		previous.hidden = list.scrollLeft <= 1;
		next.hidden = list.scrollLeft >= end - 1;
	}

	function show(group, sku, chosen) {
		var template = section.querySelector('template[data-group="' + group + '"]');
		// Nothing chosen yet and no parts for the whole product: say to choose.
		var ask = !template && !chosen;

		heading.textContent = sku && template ? data.forSku.replace('%s', sku) : data.heading;
		hint.hidden = !ask;
		row.hidden = !template;
		section.hidden = !template && !ask;

		// Sizes often share a group: keep the cards and scroll position.
		if (template && group !== shownGroup) {
			list.replaceChildren(template.content.cloneNode(true));
			list.scrollLeft = 0;
			shownGroup = group;
		}
		updateArrows();
	}

	function update() {
		var field = options && options.querySelector('[data-variation-id]');
		var size = field && data.sizes[field.dataset.variationId];
		if (size) {
			show(size.group, size.sku, true);
		} else {
			show(data.group, data.sku, false);
		}
	}

	function scroll(direction) {
		var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		list.scrollBy({
			left: direction * list.clientWidth * 0.9,
			behavior: still ? 'auto' : 'smooth',
		});
	}

	previous.addEventListener('click', function () {
		scroll(-1);
	});
	next.addEventListener('click', function () {
		scroll(1);
	});
	list.addEventListener('scroll', updateArrows, { passive: true });
	window.addEventListener('resize', updateArrows);

	if (options) {
		new MutationObserver(update).observe(options, {
			subtree: true,
			childList: true,
			attributes: true,
			attributeFilter: ['data-variation-id'],
		});
	}
	update();
})();
