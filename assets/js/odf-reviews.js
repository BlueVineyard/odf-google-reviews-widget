(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var el = document.querySelector('.odf-reviews__slider');
		if (!el || typeof Swiper === 'undefined') return;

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
