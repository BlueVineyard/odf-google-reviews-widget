(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var el = document.querySelector('.odf-reviews__slider');
		if (!el || typeof Swiper === 'undefined') return;

		new Swiper(el, {
			slidesPerView: 'auto',
			spaceBetween: 20,
			speed: 600,
			freeMode: {
				enabled: true,
				momentum: true,
				momentumRatio: 0.8,
			},
			grabCursor: true,
		});
	});
})();
