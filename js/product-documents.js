/**
 * Product documents: swap in the chosen size's documents, and play repair
 * videos in a pop-up.
 */
(function ($) {
	var box = document.querySelector('[data-backflow-docs]');
	var modal = document.querySelector('.backflow-video-modal');

	// Variable products: show the chosen size's documents, or the product's when none is chosen.
	if (box) {
		var original = box.innerHTML;

		$(document).on('found_variation', '.variations_form', function (event, variation) {
			box.innerHTML = variation.backflow_docs_html || '';
		});

		$(document).on('reset_data', '.variations_form', function () {
			box.innerHTML = original;
		});
	}

	// Video pop-up. Without <dialog> support the link just opens YouTube.
	if (modal && typeof modal.showModal === 'function') {
		var frame = modal.querySelector('.backflow-video-modal__frame');

		document.addEventListener('click', function (event) {
			var link = event.target.closest('a[data-video-id]');
			if (!link) {
				return;
			}
			event.preventDefault();

			var iframe = document.createElement('iframe');
			iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(link.dataset.videoId) + '?autoplay=1&rel=0';
			iframe.title = link.textContent;
			iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			iframe.allowFullscreen = true;

			frame.replaceChildren(iframe);
			modal.showModal();
		});

		// Close on the button or a click on the backdrop; Esc closes it natively.
		modal.addEventListener('click', function (event) {
			if (event.target === modal || event.target.closest('.backflow-video-modal__close')) {
				modal.close();
			}
		});

		// Remove the video so it stops playing.
		modal.addEventListener('close', function () {
			frame.replaceChildren();
		});
	}
})(jQuery);
