(function($) {
	'use strict';

	$(document).ready(function() {
		// Check if element exists
		$.fn.elExists = function() {
			return this.length > 0;
		};
		/**
		 * Copy a slider shortcode (Clipboard API, with a hidden-textarea fallback) and show the result for two seconds.
		 * Success is shown only when a copy really succeeded; on failure the shortcode is selected for a manual copy.
		 * The original label is stored once, so repeated clicks always restore it.
		 */
		$(document).on('click', '.bsfw-shortcode__copy', function() {
			const button = this;
			const text = button.getAttribute('data-shortcode') || '';
			const label = button.querySelector('.bsfw-shortcode__label');
			const status = button.parentNode.querySelector('[role="status"]');
			if (label && !button.hasAttribute('data-label')) {
				button.setAttribute('data-label', label.textContent);
			}
			const original = button.getAttribute('data-label') || '';
			const show = function(message, state) {
				button.classList.remove('is-copied', 'is-copy-failed');
				button.classList.add(state);
				if (label) {
					label.textContent = message;
				}
				if (status) {
					status.textContent = message;
				}
				window.clearTimeout(button.bsfwTimer);
				button.bsfwTimer = window.setTimeout(function() {
					button.classList.remove(state);
					if (label) {
						label.textContent = original;
					}
					if (status) {
						status.textContent = '';
					}
				}, 2000);
			};
			const done = function() {
				show(button.getAttribute('data-copied') || original, 'is-copied');
			};
			const failed = function() {
				show(button.getAttribute('data-failed') || original, 'is-copy-failed');
				const code = button.parentNode.querySelector('.bsfw-shortcode__code');
				if (code && window.getSelection && document.createRange) {
					const range = document.createRange();
					range.selectNodeContents(code);
					const selection = window.getSelection();
					selection.removeAllRanges();
					selection.addRange(range);
				}
			};
			const fallback = function() {
				const field = document.createElement('textarea');
				let copiedOk = false;
				field.value = text;
				field.setAttribute('readonly', '');
				field.style.position = 'absolute';
				field.style.left = '-9999px';
				document.body.appendChild(field);
				field.select();
				try {
					copiedOk = true === document.execCommand('copy');
				} catch (error) {
					copiedOk = false;
				}
				document.body.removeChild(field);
				if (copiedOk) {
					done();
				} else {
					failed();
				}
			};
			if (navigator.clipboard && window.isSecureContext) {
				// A rejected promise (permission denied, unfocused document) tries the fallback before failing.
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
