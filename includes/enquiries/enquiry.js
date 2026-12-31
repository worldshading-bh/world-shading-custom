(() => {
	'use strict';
	const text = window.wscEnquiryText;
	const sessions = new Map();
	function showConfirmation(form, reference, status) {
		const template = form.querySelector('template[data-confirmation]');
		const dialog = template?.content.firstElementChild.cloneNode(true);
		if (!dialog || typeof dialog.showModal !== 'function') return;
		dialog.querySelector('[data-reference]').textContent = reference;
		dialog.querySelector('button').addEventListener('click', () => dialog.close());
		dialog.addEventListener('close', () => {
			dialog.remove();
			status.focus({preventScroll: true});
		}, {once: true});
		document.body.append(dialog);
		dialog.showModal();
	}
	async function prepare(form) {
		if (form.dataset.ready) return;
		form.dataset.ready = '1';
		const button = form.querySelector('[type=submit]');
		const label = button;
		const opener = form.querySelector('[data-open-enquiry]');
		const review = form.querySelector('[data-review]');
		const outerStatus = form.querySelector('[role=status]');
		const resend = form.querySelector('[data-resend]');
		const status = review.querySelector('[role=status]');
		const email = form.elements.email;
		const code = form.elements.code;
		let nonce, account, ticket = '', request, busy = false;
		async function post(step) {
			const body = new FormData(form);
			Object.entries({action: 'wsc_enquiry', product: form.dataset.product, step, nonce, ticket, request})
				.forEach(([key, value]) => body.set(key, value || ''));
			const response = await fetch(form.action, {method: 'POST', credentials: 'same-origin', body});
			const result = await response.json();
			if (!result.success) throw new Error(result.data?.message || text.error);
			return result.data;
		}
		function resetCode() {
			ticket = '';
			code.value = '';
			code.disabled = true;
			form.querySelector('[data-code]').hidden = true;
			resend.hidden = true;
			label.textContent = account ? text.send : text.code;
		}
		async function initialize() {
			if (!sessions.has(form.action)) {
				sessions.set(form.action, post('init').catch(error => {
					sessions.delete(form.action);
					throw error;
				}));
			}
			const data = await sessions.get(form.action);
			nonce = data.nonce;
			account = data.account;
			request = crypto.randomUUID();
			email.disabled = account;
			form.querySelector('[data-email]').hidden = account;
			resetCode();
		}
		async function submit(event) {
			event.preventDefault();
			if (busy || !review.open) return;
			busy = true;
			button.disabled = resend.disabled = true;
			status.textContent = '';
			let done = false;
			try {
				if (!nonce) {
					await initialize();
					if (!form.reportValidity()) return;
				}
				if (!account && !ticket) {
					status.textContent = text.sendingCode;
					const data = await post('code');
					ticket = data.ticket;
					form.querySelector('[data-code]').hidden = false;
					code.disabled = resend.hidden = false;
					label.textContent = text.verify;
					status.textContent = text.sent;
					code.focus();
				} else {
					status.textContent = text.sending;
					const data = await post('submit');
					done = true;
					for (const input of form.elements) input.disabled = true;
					resend.hidden = true;
					review.close();
					outerStatus.textContent = text.saved.replace('%s', data.reference);
					showConfirmation(form, data.reference, outerStatus);
				}
			} catch (error) {
				status.textContent = error.message || text.error;
			} finally {
				busy = false;
				button.disabled = resend.disabled = done;
			}
		}
		opener.addEventListener('click', event => {
			event.stopPropagation();
			for (const field of form.querySelectorAll('select, input[type=radio], input[name=quantity]')) {
				if (!field.reportValidity()) return;
			}
			review.querySelector('[data-preview-quantity]').textContent = form.elements.quantity.value;
			for (const value of review.querySelectorAll('[data-preview-option]')) {
				const controls = form.elements.namedItem('options[' + value.dataset.previewOption + ']');
				const field = controls instanceof RadioNodeList ? Array.from(controls).find(input => input.checked) : controls;
				value.textContent = field.selectedOptions?.[0]?.textContent || field.dataset.optionLabel || field.getAttribute('aria-label') || field.value;
			}
			review.showModal();
		});
		review.querySelector('[data-cancel]').addEventListener('click', () => {
			if (!busy) review.close();
		});
		review.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
		form.addEventListener('submit', submit);
		form.addEventListener('input', event => {
			if (event.target !== code && event.target.name !== 'customer_note' && ticket) {
				resetCode();
				status.textContent = '';
			}
		});
		resend.addEventListener('click', () => {
			resetCode();
			form.requestSubmit();
		});
		// WoodMart delegates cart clicks at document level. This button submits its own form.
		button.addEventListener('click', event => event.stopPropagation());
		if (form.hasAttribute('data-native-enquiry')) {
			const native = window.jQuery(form).prevAll('form.variations_form').first();
			const soldOut = form.querySelector('[data-wsc-sold-out]');
			let current = 0;
			function measureActions() {
				const row = native.find('.woocommerce-variation-add-to-cart').get(0);
				if (!row || form.hidden) return;
				native.removeClass('wsc-show-enquiry');
				
				const buttonWidth = row.querySelector('.single_add_to_cart_button')?.getBoundingClientRect().width;
				native.addClass('wsc-show-enquiry');
				if (buttonWidth) {
					
					form.style.setProperty('--wsc-button-width', buttonWidth + 'px');
				}
			}
			window.addEventListener('resize', measureActions);
			function select(variation) {
				const active = Boolean(variation && (variation.wsc_enquiry || form.hasAttribute('data-whole-variable')));
				native.toggleClass('wsc-show-enquiry', active);
				if (soldOut) soldOut.hidden = !(active && variation.wsc_sold_out === true);
				form.hidden = !active;
				if (!active) { current = 0; return; }
				requestAnimationFrame(measureActions);
				if (current !== variation.variation_id) {
					current = variation.variation_id;
					form.elements.customer_note.value = '';
					outerStatus.textContent = '';
					request = crypto.randomUUID();
					for (const input of form.elements) input.disabled = false;
					email.disabled = !!account;
					resetCode();
					status.textContent = '';
					form.elements.quantity.value = native.find('input.qty').val() || 1;
				}
				for (const picker of native.find('select[name^="attribute_"]')) {
					const field = form.elements.namedItem('options[' + picker.name + ']');
					if (field) field.dataset.optionLabel = picker.selectedOptions[0]?.textContent || '';
					if (field && field.value !== picker.value) {
						field.value = picker.value;
						resetCode();
					}
				}
			}
			// Clear stale status while WooCommerce looks up a new selection over AJAX.
			native.get(0)?.addEventListener('change', event => {
				if (soldOut && event.target.matches('select[name^="attribute_"]')) soldOut.hidden = true;
			}, true);
			native.on('found_variation.wsc', (event, variation) => select(variation));
			native.on('reset_data.wsc hide_variation.wsc', () => select(null));
			native.trigger('check_variations');
		}
		try {
			await initialize();
		} catch {
			outerStatus.textContent = text.error;
		}
		opener.disabled = false;
	}
	function scan() { document.querySelectorAll('.wsc-enquiry:not([data-ready])').forEach(prepare); }
	scan();
	document.addEventListener('DOMContentLoaded', scan);
	if (window.jQuery) window.jQuery(document).on('wdQuickViewOpen woodmart-quick-view-displayed', scan);
})();

