jQuery(function ($) {
    var wasPickup = false;
    var separateAddress = false;

    function refresh() {
        var form = document.querySelector('form.checkout');
        if (!form) return;
        var checkbox = form.querySelector('[name="ship_to_different_address"]');
        if (!checkbox) return;
        var methods = Array.from(form.querySelectorAll('select.shipping_method, input.shipping_method:checked, input.shipping_method[type="hidden"]'));
        var pickup = methods.length > 0 && methods.every(function (method) {
            return /^local_pickup:\d+$/.test(method.value);
        });
        var heading = form.querySelector('.wsc-delivery-heading');
        if (heading) heading.textContent = pickup ? 'Billing details' : 'Delivery';
        var toggle = checkbox.closest('#ship-to-different-address') || checkbox.closest('label');
        if (toggle) $(toggle).toggle(!pickup);
        if (pickup === wasPickup) return;
        wasPickup = pickup;
        if (pickup) separateAddress = checkbox.checked;
        var checked = !pickup && separateAddress;
        if (checkbox.checked !== checked) {
            $(checkbox).prop('checked', checked).trigger('change');
        }
    }
    $(document.body).on('updated_checkout', refresh).on('change', '.shipping_method', refresh);
    refresh();
});
