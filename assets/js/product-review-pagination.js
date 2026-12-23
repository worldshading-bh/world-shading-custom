(function () {
    var busy = false;
    document.addEventListener('click', async function (event) {
        var link = event.target.closest('.elementor-33001 #comments .woocommerce-pagination a');
        if (!link) return;
        var url = new URL(link.href, location.href);
        if (url.origin !== location.origin) return;
        if (wscReviewPages.preview && url.searchParams.get('wsc_layout_preview') !== '33001') return;
        event.stopImmediatePropagation();
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        if (busy) return;
        var content = link.closest('.wd-reviews-content');
        var comments = link.closest('#comments');
        if (!content || !comments) return;
        var page = Number(url.searchParams.get('cpage') || (url.pathname.match(/comment-page-(\d+)/) || [])[1] || 1);
        if (!Number.isInteger(page) || page < 1) return;
        var status = comments.querySelector('.wsc-review-page-status');
        if (!status) {
            status = document.createElement('p');
            status.className = 'wsc-review-page-status screen-reader-text';
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            comments.appendChild(status);
        }
        var request = new URL(wscReviewPages.endpoint);
        request.searchParams.set('action', 'woodmart_filter_review');
        request.searchParams.set('product_id', String(wscReviewPages.productId));
        if (wscReviewPages.preview) request.searchParams.set('wsc_layout_preview', '33001');
        request.searchParams.set('cpage', String(page));
        ['rating', 'order_by', 'only-image'].forEach(function (key) {
            if (url.searchParams.has(key)) request.searchParams.set(key, url.searchParams.get(key));
        });
        content.style.minHeight = Math.ceil(content.getBoundingClientRect().height) + 'px';
        content.setAttribute('aria-busy', 'true');
        content.classList.add('wsc-reviews-loading');
        status.textContent = 'Loading review page ' + page + '.';
        busy = true;
        var controller = new AbortController();
        var timeout = setTimeout(function () { controller.abort(); }, 20000);
        try {
            var response = await fetch(request.href, { credentials: 'same-origin', signal: controller.signal });
            if (!response.ok) throw new Error('Review request failed');
            var data = await response.json();
            if (!data || typeof data.content !== 'string' || !data.content.includes('commentlist')) throw new Error('Invalid review response');
            content.innerHTML = data.content;
            status.textContent = 'Review page ' + page + ' loaded.';
            var current = content.querySelector('.page-numbers.current');
            if (current) {
                current.setAttribute('tabindex', '-1');
                current.focus({ preventScroll: true });
            }
        } catch (error) {
            status.classList.remove('screen-reader-text');
            status.textContent = 'Could not load reviews. Please try again.';
        } finally {
            clearTimeout(timeout);
            content.removeAttribute('aria-busy');
            content.classList.remove('wsc-reviews-loading');
            busy = false;
        }
    }, true);
})();

