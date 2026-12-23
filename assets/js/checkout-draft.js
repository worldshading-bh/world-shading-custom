(function () {
  'use strict';
  var summary = document.querySelector('.wsc-checkout-draft .wsc-checkout-summary');
  var form = document.querySelector('.wsc-checkout-draft form.checkout');
  if (!summary || !form) return;
  if (document.body.classList.contains('wsc-checkout-preview') && !form.querySelector('[name="wsc_checkout_preview"]')) {
    var flag = document.createElement('input');
    flag.type = 'hidden'; flag.name = 'wsc_checkout_preview'; flag.value = '33098'; form.appendChild(flag);
  }
  var content = document.createElement('div');
  content.id = 'wsc-checkout-summary-content'; content.className = 'wsc-summary-content';
  while (summary.firstChild) content.appendChild(summary.firstChild);
  summary.appendChild(content);
  var toggle = document.createElement('button');
  toggle.type = 'button'; toggle.className = 'wsc-summary-toggle';
  toggle.setAttribute('aria-expanded', 'false');
  toggle.setAttribute('aria-controls', content.id);
  var label = document.createElement('span');
  label.className = 'wsc-summary-label'; label.textContent = 'Show order summary';
  var totalLabel = document.createElement('span');
  totalLabel.className = 'wsc-summary-total';
  toggle.appendChild(label); toggle.appendChild(totalLabel);
  summary.insertBefore(toggle, content);
  summary.classList.add('wsc-summary-ready', 'wsc-summary-collapsed');
  toggle.addEventListener('click', function () {
    var expanded = toggle.getAttribute('aria-expanded') !== 'true';
    toggle.setAttribute('aria-expanded', String(expanded));
    label.textContent = expanded ? 'Hide order summary' : 'Show order summary';
    summary.classList.toggle('wsc-summary-collapsed', !expanded);
  });
  function refresh() {
    var total = summary.querySelector('.order-total .amount');
    totalLabel.textContent = total ? total.textContent.trim() : '';
    // Customers must see selectable delivery rates even on a collapsed mobile summary.
    var shippingRow = summary.querySelector('tr.shipping');
    var shippingMessage = shippingRow && !shippingRow.querySelector('input.shipping_method, select.shipping_method') && shippingRow.querySelector('td') && shippingRow.querySelector('td').textContent.trim();
    if ((shippingMessage || summary.querySelector('input.shipping_method:not([type="hidden"]), select.shipping_method')) && toggle.getAttribute('aria-expanded') !== 'true') toggle.click();
    summary.querySelectorAll('tr.cart_item').forEach(function (row) {
      var quantity = row.querySelector('input.qty');
      var image = row.querySelector('.wd-checkout-prod-img');
      if (!quantity || !image || !quantity.value) return;
      var badge = image.querySelector('.wsc-quantity-badge');
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'wsc-quantity-badge'; badge.setAttribute('role', 'img');
        image.appendChild(badge);
      }
      badge.textContent = quantity.value;
      badge.setAttribute('aria-label', 'Quantity: ' + quantity.value);
      row.classList.add('wsc-item-ready');
    });
    var products = summary.querySelector('.shop_table tbody');
    if (products) {
      products.setAttribute('tabindex', '0');
      products.setAttribute('aria-label', 'Products in your order');
    }
    document.querySelectorAll('.wsc-checkout-draft .shipping_address .form-row').forEach(function (row) {
      var fieldLabel = row.querySelector('label');
      if (fieldLabel && row.querySelector('input.input-text, select, textarea')) {
        row.classList.add('wsc-field'); fieldLabel.classList.remove('screen-reader-text');
      }
    });
  }
  refresh();
  if (window.jQuery) window.jQuery(document.body).on('updated_checkout', refresh);
}());
