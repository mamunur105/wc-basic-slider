(function($) {
	'use strict';

	/**
	 * All of the code for your public-facing JavaScript source
	 * should reside in this file.
	 *
	 * Note that this assume you're going to use jQuery, so it prepares
	 * the $ function reference to be used within the scope of this
	 * function.
	 *
	 * From here, you're able to define handlers for when the DOM is
	 * ready:
	 *
	 * $(function() {
	 *
	 * });
	 *
	 * Or when the window is loaded:
	 *
	 * $( window ).load(function() {
	 *
	 * });
	 *
	 * ...and so on.
	 *
	 * Remember that ideally, we should not attach any more than a single DOM-ready or window-load handler
	 * for any particular page. Though other scripts in WordPress core, other plugins, and other themes may
	 * be doing this, we should try to minimize doing that in our own work.
	 */


 	// Check if element exists
	$.fn.elExists = function() {
		return this.length > 0;
	};


	var swiperAnimation = new SwiperAnimation();

	/**
	 * Items per view of a category slider: the desktop value and the per-screen values from its data attributes.
	 * An empty per-screen value keeps the automatic breakpoint passed as fallback.
	 *
	 * @param {Element} el       Slider element.
	 * @param {Object}  fallback Automatic values: { 768, 450, 320 } as functions of the desktop value.
	 * @return {Object} { desktop, 768, 450, 320 } as numbers.
	 */
	function categoryPerView(el, fallback) {
		// Swiper 12 does math with slidesPerView ("5" + 1 would concatenate): use numbers.
		var desktop = Number(el.getAttribute('data-slidesPerView')) || 4;
		var read = function(width) {
			return Number(el.getAttribute('data-perview-' + width)) || fallback[width](desktop);
		};
		return { desktop: desktop, 768: read(768), 450: read(450), 320: read(320) };
	}

	/**
	 * Navigation and pagination options from the slider's own direct child controls. Never global selectors:
	 * Swiper falls back to any matching element on the page, so sliders with different arrow/dot settings (or
	 * different slider types) would drive each other. A missing control disables that module for this slider.
	 *
	 * @param {Element} el Slider element.
	 * @return {Object} { navigation, pagination } Swiper options.
	 */
	function ownControls(el) {
		var child = function(selector) {
			return el.querySelector(':scope > ' + selector);
		};
		var next = child('.swiper-arrow.next');
		var prev = child('.swiper-arrow.prev');
		var dots = child('.swiper-pagination');
		return {
			navigation: next || prev ? { nextEl: next, prevEl: prev } : false,
			pagination: dots ? { el: dots, clickable: true } : false
		};
	}

	function double_row_slider(){
		var $catSLider_2 = $(".category_slider_2");
		if ($catSLider_2.elExists()) {
			// Swiper 12 takes one element per instance (Swiper 6 created one per element of an array).
			$catSLider_2.each(function() {
			var perView = categoryPerView(this, {
				768: function(n) { return n - 1; },
				450: function() { return 2; },
				320: function() { return 2; }
			});
			var controls = ownControls(this);
			new Swiper(this, {
				slidesPerView: perView.desktop,
				// Swiper 7+ replaced slidesPerColumn/slidesPerColumnFill with the Grid module.
				grid: {
					rows: 2,
					fill: 'column'
				},
				spaceBetween: 30,
				pagination: controls.pagination,
				navigation: controls.navigation,
				breakpoints: {
					320: {
						slidesPerView: perView[320]
					},
					450: {
						slidesPerView: perView[450]
					},
					600: {
						slidesPerView: perView[450]
					},
					// Same tablet threshold as the stylesheet and the editor ("768px and wider").
					768: {
						slidesPerView: perView[768]
					},
					992: {
						slidesPerView: perView.desktop
					}
				}

			});
			});

		}
	}
	double_row_slider();

	/**
	 * Fit every double-row slider to two rows of its own slides (sliders on one page can differ).
	 */
	function double_row_height() {
		$('.category_slider_2').each(function() {
			var $slider = $(this);
			var slideHeight = $slider.find('.swiper-slide').outerHeight();
			if (slideHeight) {
				$slider.height(30 + (slideHeight * 2));
			}
		});
	}
	$(window).on('load resize', double_row_height);

	/************************************************************
	Primary Slider Settings
	*************************************************************/

	var $pSlider = $(".primary_slider");
	if ($pSlider.elExists()) {

		var interleaveOffset = 0.5;

		if(navigator.userAgent.toLowerCase().indexOf('firefox') > -1){
			// Firefox-related activities
			var interleaveOffset = 0;
		}

		var swiperOptions = {
			loop: true,
			speed: 1000,
			effect: (navigator.userAgent.toLowerCase().indexOf('firefox') > -1) ? 'fade' : 'slide', // Show fade effect instead of parallax slide in Firefox
			watchSlidesProgress: true,
			mousewheelControl: true,
			keyboardControl: true,
			disableOnInteraction: true,
			autoplay: {
				delay: 7000,
				// Swiper 9+ defaults to false; Swiper 6 stopped autoplay after user interaction.
				disableOnInteraction: true
			},
			// Giving slider a background parallax sliding effect
			on: {
				progress: function() {
					var swiper = this;
					// console.log(swiper.slides.length);
					for (var i = 0; i < swiper.slides.length; i++) {
						var slideProgress = swiper.slides[i].progress;
						var innerOffset = swiper.width * interleaveOffset;
						var innerTranslate = slideProgress * innerOffset;
						swiper.slides[i].querySelector(".slide-inner").style.transform =
							"translate3d(" + innerTranslate + "px, 0, 0)";
					}
				},
				touchStart: function() {
					var swiper = this;
					for (var i = 0; i < swiper.slides.length; i++) {
						swiper.slides[i].style.transition = "";
					}
				},
				// Swiper 6+ (including 12) passes the instance first: (swiper, duration).
				setTransition: function(instance, speed) {
					var swiper = this;
					for (var i = 0; i < swiper.slides.length; i++) {
						swiper.slides[i].style.transition = speed + "ms";
						swiper.slides[i].querySelector(".slide-inner").style.transition =
							speed + "ms";
					}
				},
				init: function () {
					swiperAnimation.init(this).animate();
				},
				slideChange: function () {
					swiperAnimation.init(this).animate();
				}
			}
		};
		$pSlider.each(function() {
			// Shared options plus this slider's own navigation and pagination.
			new Swiper(this, Object.assign({}, swiperOptions, ownControls(this)));
		});
	}

	var $catSLider_1 = $(".category_slider_1");
	if ($catSLider_1.elExists()) {
		$catSLider_1.each(function() {
		var perView = categoryPerView(this, {
			768: function(n) { return n - 1; },
			450: function() { return 2; },
			320: function() { return 1; }
		});
		var controls = ownControls(this);
		new Swiper(this, {
			slidesPerView: perView.desktop,
			spaceBetween: 30,
			navigation: controls.navigation,
			pagination: controls.pagination,
			// Responsive breakpoints
			breakpoints: {
				// when window width is >= 320px
				320: {
					slidesPerView: perView[320],
					spaceBetween: 30
				},
				// when window width is >= 450px
				450: {
					slidesPerView: perView[450],
					spaceBetween: 30
				},
				// when window width is >= 768px
				768: {
					slidesPerView: perView[768],
					spaceBetween: 30
				},

				992: {
					slidesPerView: perView.desktop,
					spaceBetween: 30
				}
			}
		});
		});
	}
	var $related_product = $(".related_product");
	if ($related_product.elExists()) {
		$related_product.each(function() {
		// Each slider reads its own items per view (4 when missing).
		var slidesPerView = Number(this.getAttribute('data-slidesPerView')) || 4;
		var controls = ownControls(this);
		new Swiper(this, {
			slidesPerView: slidesPerView,
			spaceBetween: 30,
			navigation: controls.navigation,
			pagination: controls.pagination,
			// Responsive breakpoints
			breakpoints: {
				// when window width is >= 320px
				320: {
					slidesPerView: 1
				},
				// when window width is >= 480px
				450: {
					slidesPerView: 2
				},
				// when window width is >= 640px
				768: {
					slidesPerView: slidesPerView -1
				},
				991: {
					slidesPerView: slidesPerView
				}
			}
		});
		});
	}

})(jQuery);
