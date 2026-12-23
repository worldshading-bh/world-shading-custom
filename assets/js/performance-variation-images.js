/* Reuse EWWW's verified alternatives before WooCommerce renders AJAX variations. */
(function ($) {
    'use strict';
    $.ajaxPrefilter(function (options) {
        if (typeof options.url !== 'string' || !/[?&]wc-ajax=get_variation(?:&|$)/.test(options.url)) {
            return;
        }
        var previous = options.dataFilter;
        options.dataFilter = function (raw, type) {
            if (typeof previous === 'function') {
                raw = previous.call(this, raw, type);
            }
            var variation;
            try { variation = JSON.parse(raw); } catch (error) { return raw; }
            if (!variation || !variation.image || typeof variation.image.src !== 'string') {
                return raw;
            }
            var image = variation.image;
            image.sizes = '(max-width: 767px) 100vw, (max-width: 1024px) 60vw, 40vw';
            if (window.ewww_webp_supported === true) {
                ['src', 'srcset', 'full_src', 'gallery_thumbnail_src', 'thumb_src'].forEach(function (key) {
                    if (typeof image[key + '_webp'] === 'string' && image[key + '_webp']) {
                        image[key] = image[key + '_webp'];
                    }
                });
            }
            return JSON.stringify(variation);
        };
    });
}(jQuery));
