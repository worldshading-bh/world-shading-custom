(function () {
    'use strict';
    function setup() {
        document.querySelectorAll('header.whb-header_471971 .whb-general-header .wd-search-cat').forEach(function (chooser) {
            var panel = chooser.querySelector('.wd-dropdown-search-cat');
            if (!panel || panel.querySelector('.ws-category-filter')) return;
            var rows = Array.from(panel.querySelectorAll('li.cat-item'));
            var ownLink = function (row) { return Array.from(row.children).find(function (child) { return child.matches('a[data-val]'); }); };
            var normalize = function (text) { return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim(); };
            var box = document.createElement('div');
            box.className = 'ws-category-filter';
            var input = document.createElement('input');
            input.type = 'search';
            input.placeholder = 'Find a category';
            input.setAttribute('aria-label', 'Find a category');
            input.autocomplete = 'off';
            var status = document.createElement('div');
            status.className = 'ws-category-filter-status';
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            box.append(input, status);
            panel.prepend(box);
            input.addEventListener('input', function () {
                var query = normalize(input.value), count = 0;
                function visit(row, ancestorMatches) {
                    var link = ownLink(row);
                    var matches = !!query && !!link && normalize(link.textContent).includes(query);
                    if (matches) count++;
                    var descendantMatches = false;
                    Array.from(row.children).filter(function (child) { return child.matches('ul'); }).forEach(function (list) {
                        Array.from(list.children).filter(function (child) { return child.matches('li.cat-item'); }).forEach(function (child) {
                            if (visit(child, ancestorMatches || matches)) descendantMatches = true;
                        });
                    });
                    var show = !query || ancestorMatches || matches || descendantMatches;
                    row.hidden = !show;
                    return show;
                }
                rows.filter(function (row) { return !row.parentElement.closest('li.cat-item'); }).forEach(function (row) { visit(row, false); });
                status.textContent = query ? (count ? count + (count === 1 ? ' category' : ' categories') : 'No matching categories') : '';
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    event.stopPropagation();
                    var query = normalize(input.value);
                    var match = rows.find(function (row) { var a = ownLink(row); return query && !row.hidden && a && normalize(a.textContent) === query; });
                    var matches = rows.filter(function (row) { return !row.hidden; });
                    if (!match && query && matches.length === 1) match = matches[0];
                    if (match) ownLink(match).click();
                }
            });
            panel.addEventListener('click', function (event) {
                var link = event.target.closest('a[data-val]');
                if (!link || link.dataset.val === '0') return;
                var url = new URL(link.href, location.href);
                if (url.origin !== location.origin) return;
                event.stopImmediatePropagation();
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                location.assign(url.href);
            }, true);
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup, { once: true });
    else setup();
})();
