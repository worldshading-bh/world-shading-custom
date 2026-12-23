/* Use Fingent's authenticated session endpoint and Mastercard's SDK; preserve its receipt fallback. */
(function ($) {
    'use strict';
    $(function () {
    var form = document.querySelector('form.checkout');
    if (!form) return;
    var ready = document.createElement('input');
    ready.type = 'hidden'; ready.name = 'wsc_mpgs_direct'; ready.value = '1'; form.appendChild(ready);
    var active = false;

    function handoff(event, result) {
        var p = result && result.wsc_mpgs;
        if (!p || !result.redirect || !form.querySelector('input[name="payment_method"][value="mastercard_gateway"]:checked')) return;
        var receiptUrl = result.redirect;
        // Native WooCommerce accepts a same-page redirect hash without treating success as an error.
        result.redirect = '#wsc-mpgs-redirect';
        if (active) return true;
        active = true;
        event.stopImmediatePropagation();
        var finished = false, timeout;
        var status = document.createElement('p');
        status.setAttribute('role', 'status'); status.className = 'woocommerce-info wsc-mpgs-handoff';
        status.textContent = 'Connecting to secure card payment…';
        form.appendChild(status);

        var stage = 'load';
        function fallback(reason) {
            if (finished) return;
            console.warn('WSC MPGS: native fallback at ' + stage, reason && (reason.explanation || reason.cause || reason.message || (reason.error && reason.error.explanation)) || 'timeout');
            finished = true; clearTimeout(timeout);
            window.location.assign(receiptUrl);
        }
        window.wscMpgsError = fallback;
        timeout = setTimeout(fallback, 25000);

        function sdk() {
            if (window.Checkout && typeof window.Checkout.showPaymentPage === 'function') return Promise.resolve();
            return new Promise(function (resolve, reject) {
                var script = document.createElement('script');
                script.src = p.scriptUrl;
                script.setAttribute('data-error', 'wscMpgsError');
                // The SDK's default appends another hash to location.href. Woo's handoff
                // hash would make that an invalid URI, so supply absolute URLs instead.
                script.setAttribute('data-cancel', p.cancelUrl.replace(/&amp;/g, '&'));
                script.setAttribute('data-timeout', window.location.href.split('#')[0]);
                script.onload = resolve; script.onerror = reject;
                document.head.appendChild(script);
            });
        }
        Promise.all([
            sdk(),
            fetch(p.sessionUrl, {method:'POST', credentials:'same-origin', headers:{'X-MG-Order-Token':p.orderToken}})
                .then(function (response) { if (!response.ok) { stage = 'session HTTP ' + response.status; throw new Error('session'); } return response.json(); })
        ]).then(function (parts) {
            if (finished) return;
            var data = parts[1]; stage = 'session response';
            if (!data || !data.session || !data.session.id || !data.successIndicator) throw new Error('session');
            // Same verification cookie and storage cleanup used by Fingent's receipt script.
            document.cookie = 'mgps-woo-hc-ch=' + encodeURIComponent(data.successIndicator) + ';max-age=300;path=/;SameSite=Lax;Secure';
            try {
                if (sessionStorage.getItem('HostedCheckout_merchantState') === null) sessionStorage.removeItem('HostedCheckout_sessionId');
                sessionStorage.removeItem('HostedCheckout_embedContainer');
            } catch (error) { /* Storage restrictions must not stop payment. */ }
            stage = 'SDK configure';
            return Promise.resolve(window.Checkout.configure({session:{id:data.session.id}})).then(function () {
                if (finished) return;
                stage = 'SDK redirect';
                return window.Checkout.showPaymentPage();
            });
            // Leave the bounded fallback active until the browser starts navigating away.
        }).catch(fallback);
        return true;
    }
    function bind() {
        form = document.querySelector('form.checkout');
        if (form) $(form).off('checkout_place_order_success.wscMpgs').on('checkout_place_order_success.wscMpgs', handoff);
    }
    bind();
    $(document.body).on('updated_checkout.wscMpgs', bind);
    });
})(jQuery);
