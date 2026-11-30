(function () {
    'use strict';

    const form = document.getElementById('adminAutoSearchForm');
    const resultsContainer = document.getElementById('adminSearchResults');
    if (!form || !resultsContainer) {
        return;
    }

    const isAutoSearchField = function (field) {
        return field.classList.contains('admin-auto-search');
    };

    const buildUrl = function () {
        const url = new URL(form.action);
        const params = new URLSearchParams();

        for (let i = 0; i < form.elements.length; i++) {
            const field = form.elements[i];
            if (!isAutoSearchField(field)) {
                continue;
            }
            if (field.type === 'select-one') {
                if (field.value !== '') {
                    params.append(field.name, field.value);
                }
            } else if (field.type === 'text' || field.type === 'search') {
                if (field.value !== '') {
                    params.append(field.name, field.value);
                }
            }
        }

        url.search = params.toString();
        return url.toString();
    };

    let controller = null;
    let debounceTimer = null;

    const fetchResults = function (url, pushState = true) {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: controller.signal
        })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('検索結果の取得に失敗しました。');
            }
            return response.text();
        })
        .then(function (html) {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newResults = doc.getElementById('adminSearchResults');

            if (newResults) {
                resultsContainer.innerHTML = newResults.innerHTML;
            }

            if (pushState) {
                history.pushState(null, '', url);
            }
        })
        .catch(function (error) {
            if (error.name === 'AbortError') {
                return;
            }
            console.error('検索エラー:', error);
        })
        .finally(function () {
            controller = null;
        });
    };

    const fields = form.elements;
    for (let i = 0; i < fields.length; i++) {
        const field = fields[i];
        if (!isAutoSearchField(field)) {
            continue;
        }

        if (field.type === 'select-one') {
            field.addEventListener('change', function () {
                if (debounceTimer !== null) {
                    clearTimeout(debounceTimer);
                    debounceTimer = null;
                }
                const url = buildUrl();
                fetchResults(url);
            });
        } else if (field.type === 'text' || field.type === 'search') {
            field.addEventListener('input', function () {
                if (debounceTimer !== null) {
                    clearTimeout(debounceTimer);
                }
                debounceTimer = setTimeout(function () {
                    const url = buildUrl();
                    fetchResults(url);
                }, 300);
            });
        }
    }

    const resetButtons = form.querySelectorAll('button[type="button"].admin-auto-search-reset');
    for (let i = 0; i < resetButtons.length; i++) {
        resetButtons[i].addEventListener('click', function (event) {
            event.preventDefault();
            if (debounceTimer !== null) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            form.reset();
            const url = buildUrl();
            fetchResults(url);
        });
    }

    resultsContainer.addEventListener('click', function (event) {
        const link = event.target.closest('a');
        if (!link) {
            return;
        }

        const href = link.getAttribute('href');
        if (!href) {
            return;
        }

        event.preventDefault();

        if (debounceTimer !== null) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }

        fetchResults(href);
    });

    window.addEventListener('popstate', function () {
        const url = window.location.href;
        fetchResults(url, false);
    });
})();
