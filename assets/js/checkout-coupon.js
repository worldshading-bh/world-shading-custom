/* Presentation adapter: WooCommerce still validates and applies every coupon. */
(function () {
  'use strict';
  if (!window.jQuery) return;
  window.jQuery(function ($) {
    var summary = document.querySelector('.wsc-checkout-draft .wsc-checkout-summary');
    var nativeForm = document.querySelector('.wsc-checkout-draft form.checkout_coupon');
    var nativeInput = nativeForm && nativeForm.querySelector('[name="coupon_code"]');
    var widget = nativeForm && nativeForm.closest('.elementor-widget');
    if (!summary || !nativeInput || !widget) return;

    var row = document.createElement('tr');
    row.className = 'wsc-summary-coupon';
    var cell = document.createElement('td'); cell.colSpan = 2;
    cell.innerHTML = '<div class="wsc-coupon-controls"><label class="screen-reader-text" for="wsc-discount-code">Discount code</label><input id="wsc-discount-code" type="text" autocomplete="off" placeholder="Discount code" aria-describedby="wsc-coupon-feedback"><button type="button">Apply</button></div><div id="wsc-coupon-feedback" class="wsc-coupon-feedback" role="status" aria-live="polite"></div>';
    row.appendChild(cell);
    var input = row.querySelector('input');
    var button = row.querySelector('button');
    var feedback = row.querySelector('.wsc-coupon-feedback');

    function place() {
      var footer = summary.querySelector('.shop_table tfoot');
      if (!footer) return;
      footer.insertBefore(row, footer.firstChild);
      widget.classList.add('wsc-native-coupon');
      document.body.classList.add('wsc-coupon-ready');
    }
    function apply() {
      if (button.disabled) return;
      if (!input.value.trim()) {
        feedback.textContent = 'Please enter a discount code.';
        input.setAttribute('aria-invalid', 'true'); input.focus(); return;
      }
      feedback.textContent = '';
      input.removeAttribute('aria-invalid');
      nativeInput.value = input.value.trim();
      $(nativeInput).trigger('input');
      button.disabled = true; button.textContent = 'Applying…';
      row.setAttribute('aria-busy', 'true');
      // The native handler supplies the nonce, request, validation and totals refresh.
      $(nativeForm).trigger('submit');
    }
    button.addEventListener('click', apply);
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') { event.preventDefault(); event.stopPropagation(); apply(); }
    });
    input.addEventListener('input', function () {
      input.removeAttribute('aria-invalid'); feedback.textContent = '';
    });
    // Native coupon versions render notices either beside the form or inside it.
    new MutationObserver(function () {
      var messages = widget.querySelectorAll('.woocommerce-error, .woocommerce-message, .coupon-error-notice, .checkout-inline-error-message, .is-error, .is-success');
      var summaryToggle = summary.querySelector('.wsc-summary-toggle');
      if (messages.length && summaryToggle && summaryToggle.getAttribute('aria-expanded') !== 'true') summaryToggle.click();
      messages.forEach(function (message) {
        if (message.parentElement && message.parentElement.closest('.woocommerce-error, .woocommerce-message, .is-error, .is-success')) return;
        feedback.appendChild(message);
        if (message.matches('.woocommerce-error, .coupon-error-notice, .checkout-inline-error-message, .is-error')) input.setAttribute('aria-invalid', 'true');
      });
    }).observe(widget, {childList: true, subtree: true});
    $(document).on('ajaxComplete.wscCoupon', function (event, xhr, settings) {
      if (!settings || !/[?&](?:wc-ajax|wc_ajax)=apply_coupon(?:&|$)/.test(settings.url || '')) return;
      button.disabled = false; button.textContent = 'Apply'; row.removeAttribute('aria-busy');
      if (xhr.status < 200 || xhr.status >= 400) {
        $(nativeForm).removeClass('processing').unblock();
        feedback.textContent = 'The code could not be checked. Please try again.';
      }
    });
    $(document.body).on('updated_checkout.wscCoupon', place);
    place();
  });
}());
