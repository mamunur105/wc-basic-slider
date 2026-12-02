(function($) {
	'use strict';

	$(document).ready(function() {
		// Check if element exists
		$.fn.elExists = function() {
			return this.length > 0;
		};
		/**
		 * Copy a slider shortcode (Clipboard API, with a hidden-textarea fallback) and confirm it for two seconds.
		 */
		$(document).on('click', '.bsfw-shortcode__copy', function() {
			const button = this;
			const text = button.getAttribute('data-shortcode') || '';
			const label = button.querySelector('.bsfw-shortcode__label');
			const status = button.parentNode.querySelector('[role="status"]');
			const copied = button.getAttribute('data-copied') || '';
			const done = function() {
				const original = label ? label.textContent : '';
				button.classList.add('is-copied');
				if (label) {
					label.textContent = copied;
				}
				if (status) {
					status.textContent = copied;
				}
				window.clearTimeout(button.bsfwTimer);
				button.bsfwTimer = window.setTimeout(function() {
					button.classList.remove('is-copied');
					if (label) {
						label.textContent = original;
					}
					if (status) {
						status.textContent = '';
					}
				}, 2000);
			};
			const fallback = function() {
				const field = document.createElement('textarea');
				field.value = text;
				field.setAttribute('readonly', '');
				field.style.position = 'absolute';
				field.style.left = '-9999px';
				document.body.appendChild(field);
				field.select();
				document.execCommand('copy');
				document.body.removeChild(field);
				done();
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(done, fallback);
			} else {
				fallback();
			}
		});

		/**
		 * Admin code for dismissing notifications.
		 *
		 */
		$('.bsfw-notice').on('click', '.notice-dismiss, .bsfw-notice-action', function() {
			let $this = $(this);
			let admin_ajax = bsfw_script.admin_ajax;
			let parents = $this.parents('.bsfw-notice');
			let dismiss_type = $this.data('dismiss');
			let notice_type = parents.data('notice');
			if (!dismiss_type) {
				dismiss_type = '';
			}
			var data = {
				action: 'bsfw_rate_the_plugin',
				dismiss_type: dismiss_type,
				notice_type: notice_type,
				ajx_nonce: bsfw_script.ajx_nonce
			};
			// console.log( data );
			jQuery.ajax({
				type: 'POST',
				url: admin_ajax,
				data: data,
				success: function(response) {
					if (response) {
						$this.parents('.bsfw-notice').remove();
					}
				}
			});
		});

	});




})(jQuery);
