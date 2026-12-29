(function () {
    'use strict';

    // Waiting time after the last key press before a request is sent
    var DEBOUNCE_MS = 200;

    function initField(root) {
        // Prevent double-initialization
        if (root.dataset.autocompleteInitialized === 'true') { return; }

        var input = root.querySelector('.ss-autocomplete-field__input');
        var list = root.querySelector('.ss-autocomplete-field__list');
        var endpoint = root.dataset.endpoint || '';

        if (!input || !list || !endpoint) {
            return;
        }

        root.dataset.autocompleteInitialized = 'true';

        var minChars = parseInt(root.dataset.minChars || '2', 10);
        var activeIndex = -1;
        var timer = null;
        var pending = null;

        // Stops the waiting and the running request, so that an outdated answer is never shown
        function cancelRequest() {
            window.clearTimeout(timer);

            if (pending) {
                pending.abort();
                pending = null;
            }
        }

        function hideList() {
            cancelRequest();
            list.hidden = true;
            list.innerHTML = '';
            activeIndex = -1;
        }

        function selectValue(value) {
            input.value = value;
            hideList();
            // Tell the CMS and other scripts about the new value
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function render(items) {
            if (!items.length) {
                hideList();
                return;
            }

            list.innerHTML = '';
            items.forEach(function (value) {
                var li = document.createElement('li');
                li.className = 'ss-autocomplete-field__item';
                li.textContent = value;
                li.addEventListener('click', function () { selectValue(value); });
                list.appendChild(li);
            });
            list.hidden = false;
            activeIndex = -1;
        }

        function updateActiveItem(items) {
            items.forEach(function (item, index) {
                item.classList.toggle('is-active', index === activeIndex);
            });
            items[activeIndex].scrollIntoView({ block: 'nearest' });
        }

        function requestSuggestions(query) {
            var controller = new AbortController();
            var url = new URL(endpoint, document.baseURI);

            pending = controller;
            url.searchParams.set('q', query);

            fetch(url, { credentials: 'same-origin', signal: controller.signal })
                .then(function (response) {
                    if (!response.ok) { throw new Error('HTTP ' + response.status); }
                    return response.json();
                })
                .then(function (payload) {
                    if (pending !== controller) { return; }
                    pending = null;
                    render(Array.isArray(payload.results) ? payload.results : []);
                })
                .catch(function (error) {
                    if (pending !== controller) { return; }
                    hideList();
                    console.warn('Autocomplete request failed:', error);
                });
        }

        input.addEventListener('input', function () {
            var query = input.value.trim();

            cancelRequest();

            if (query.length < minChars) {
                hideList();
                return;
            }

            timer = window.setTimeout(function () { requestSuggestions(query); }, DEBOUNCE_MS);
        });

        input.addEventListener('keydown', function (event) {
            var items = list.querySelectorAll('.ss-autocomplete-field__item');

            if (!items.length || list.hidden) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeIndex = (activeIndex + 1) % items.length;
                updateActiveItem(items);
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeIndex = activeIndex <= 0 ? items.length - 1 : activeIndex - 1;
                updateActiveItem(items);
            }

            if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                selectValue(items[activeIndex].textContent || '');
            }

            if (event.key === 'Escape') {
                hideList();
            }
        });

        // Keep the focus in the input while the list is clicked or scrolled
        list.addEventListener('mousedown', function (event) { event.preventDefault(); });
        input.addEventListener('blur', hideList);
    }

    // Initialize via jQuery Entwine so AJAX-loaded CMS forms are covered.
    // Falls back to DOMContentLoaded when jQuery/Entwine is not yet available.
    function initAll() {
        document.querySelectorAll('.ss-autocomplete-field').forEach(initField);
    }

    if (typeof jQuery !== 'undefined' && typeof jQuery.entwine !== 'undefined') {
        jQuery.entwine('ss', function ($) {
            $('.ss-autocomplete-field').entwine({
                onmatch: function () {
                    initField(this[0]);
                    this._super();
                }
            });
        });
    } else {
        // Fallback: plain DOMContentLoaded (non-CMS use)
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            initAll();
        }
    }
})();
