/* ==========================================================================
   Msaada - volunteer.js
   Two small extras for the volunteer pages:
     1. Live search: the list of opportunities updates while you type or click a filter.
     2. Character counters under the long text boxes.
   Everything still works without JavaScript: the search is a normal form (GET) and the
   server sends back a whole page. This file only makes it quicker.
   @author King Kwabenna
   ========================================================================== */
(function () {
    'use strict';

    // ---------- 1. Live search ----------
    var form = document.querySelector('[data-live-search]');
    var results = document.querySelector('[data-live-results]');

    if (form && results && window.fetch && window.URLSearchParams && window.AbortController) {
        var timer = null;
        var controller = null;

        // Read every control of the form into a query string, leaving out the empty ones.
        function readForm() {
            var params = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                if (value !== '') {
                    params.append(key, value);
                }
            });
            if (params.get('sort') === 'newest') {
                params.delete('sort');   // newest first is the default, so keep the address short
            }
            return params;
        }

        // Make the form controls show the values of a query string (used by the page links).
        function fillForm(params) {
            form.elements['keywords'].value = params.get('keywords') || '';
            form.elements['place'].value = params.get('place') || '';
            var commitment = params.get('commitment') || '';
            Array.prototype.forEach.call(form.querySelectorAll('input[name="commitment"]'), function (radio) {
                radio.checked = (radio.value === commitment);
            });
            if (form.elements['skills']) {
                form.elements['skills'].checked = params.get('skills') === '1';
            }
            form.elements['sort'].value = params.get('sort') || 'newest';
        }

        // Ask the server for just the list (?partial=1) and swap it into the page.
        function load(params) {
            if (controller) {
                controller.abort();   // a newer search replaces the one still running
            }
            var mine = new AbortController();
            controller = mine;

            var query = params.toString();
            var partial = new URLSearchParams(query);
            partial.set('partial', '1');

            results.setAttribute('aria-busy', 'true');
            results.classList.add('isloading');

            fetch(form.getAttribute('action') + '?' + partial.toString(), {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' },
                signal: mine.signal
            })
                .then(function (response) {
                    if (response.status === 401) {          // logged out in the meantime
                        window.location.href = '../index.php';
                        return null;
                    }
                    if (!response.ok) {
                        throw new Error('The server answered with ' + response.status);
                    }
                    return response.text();
                })
                .then(function (html) {
                    if (html === null) {
                        return;
                    }
                    results.innerHTML = html;
                    // Keep the address bar in step, so refreshing or sharing the page gives the same list.
                    window.history.replaceState(null, '', query ? '?' + query : window.location.pathname);
                })
                .catch(function (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }
                    // Something went wrong: fall back to an ordinary page load.
                    window.location.href = form.getAttribute('action') + (query ? '?' + query : '');
                })
                .then(function () {
                    if (mine === controller) {
                        results.removeAttribute('aria-busy');
                        results.classList.remove('isloading');
                    }
                });
        }

        // Typing waits a moment (so we do not search on every key). Clicking a chip searches at once.
        form.addEventListener('input', function (event) {
            var typing = event.target.type === 'text';
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                load(readForm());
            }, typing ? 250 : 0);
        });

        // The Search button (and Enter) searches at once, without reloading the page.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            window.clearTimeout(timer);
            load(readForm());
        });

        // The page links and "Clear filters" under the list.
        results.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('[data-live-link]') : null;
            if (!link) {
                return;
            }
            event.preventDefault();
            var href = link.getAttribute('href');
            var params = new URLSearchParams(href.indexOf('?') === -1 ? '' : href.slice(href.indexOf('?') + 1));
            fillForm(params);
            load(params);
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    // ---------- 2. Character counters ----------
    // A textarea with data-count="1000" gets a small "123 / 1000" line underneath.
    Array.prototype.forEach.call(document.querySelectorAll('textarea[data-count]'), function (box) {
        var max = parseInt(box.getAttribute('data-count'), 10);
        var note = document.createElement('p');
        note.className = 'formhint charcount';
        note.setAttribute('aria-hidden', 'true');
        box.parentNode.appendChild(note);

        function update() {
            note.textContent = box.value.length + ' / ' + max;
        }
        box.addEventListener('input', update);
        update();
    });
})();
