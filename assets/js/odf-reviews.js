(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var el = document.querySelector('.odf-reviews__slider');
		if (!el || typeof Swiper === 'undefined') return;

		// Read more toggles.
		document.querySelectorAll('.odf-reviews__read-more').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var blockquote = btn.closest('.odf-reviews__text');
				var truncated = blockquote.querySelector('.odf-reviews__text-truncated');
				var full = blockquote.querySelector('.odf-reviews__text-full');
				var isExpanded = full.style.display !== 'none';

				truncated.style.display = isExpanded ? '' : 'none';
				full.style.display = isExpanded ? 'none' : '';
				btn.textContent = isExpanded ? 'Read more' : 'Read less';
			});
		});

		new Swiper(el, {
			slidesPerView: 'auto',
			spaceBetween: 12,
			speed: 600,
			loop: true,
			centeredSlides: false,
			freeMode: {
				enabled: true,
				momentum: true,
				momentumRatio: 0.8,
			},
			grabCursor: true,
			breakpoints: {
				769: {
					spaceBetween: 16,
					centeredSlides: true,
				},
				1025: {
					spaceBetween: 20,
					centeredSlides: true,
				},
			},
		});
	});
})();
