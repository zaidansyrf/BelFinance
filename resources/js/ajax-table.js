let activeController = null;

function setLoadingState(isLoading) {
    const container = document.getElementById('tableContainer');
    if (!container) return;

    container.style.opacity = isLoading ? '0.5' : '1';
    container.style.pointerEvents = isLoading ? 'none' : 'auto';
}

function syncElementsFromDocument(doc) {
    const targets = document.querySelectorAll('[data-ajax-sync]');
    targets.forEach((el) => {
        const key = el.getAttribute('data-ajax-sync');
        if (!key) return;

        const incoming = doc.querySelector(`[data-ajax-sync="${CSS.escape(key)}"]`);
        if (!incoming) return;

        el.innerHTML = incoming.innerHTML;
        if (el.tagName === 'A' && incoming.hasAttribute('href')) {
            el.setAttribute('href', incoming.getAttribute('href'));
        }
    });

    if (!document.querySelector('#tableContainer[data-ajax-sync]')) {
        const currentContainer = document.getElementById('tableContainer');
        const incomingContainer = doc.getElementById('tableContainer');
        if (currentContainer && incomingContainer) {
            currentContainer.innerHTML = incomingContainer.innerHTML;
        }
    }
}

export function loadAjaxTable(url, pushState = true) {
    const container = document.getElementById('tableContainer');
    if (!container) {
        window.location.href = url;
        return;
    }

    if (activeController) {
        activeController.abort();
    }

    const controller = new AbortController();
    activeController = controller;

    setLoadingState(true);

    fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: controller.signal,
    })
        .then((res) => {
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            return res.text().then((html) => ({ html, finalUrl: res.url || url }));
        })
        .then(({ html, finalUrl }) => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContainer = doc.getElementById('tableContainer');

            if (!newContainer) {
                window.location.href = finalUrl;
                return;
            }

            syncElementsFromDocument(doc);

            if (pushState && finalUrl !== window.location.href) {
                window.history.pushState({}, '', finalUrl);
            }
        })
        .catch((err) => {
            if (err && err.name === 'AbortError') {
                return;
            }
            window.location.href = url;
        })
        .finally(() => {
            if (activeController === controller) {
                activeController = null;
                setLoadingState(false);
            }
        });
}

export function initAjaxTables() {
    if (window.__ajaxTablesInitialized) return;
    window.__ajaxTablesInitialized = true;

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const link = e.target.closest('a');
        if (!link || !link.href || link.target === '_blank') return;

        if (!document.getElementById('tableContainer')) return;

        const isPaginationLink =
            Boolean(link.closest('#tableContainer nav, #tableContainer .pagination')) ||
            (Boolean(link.closest('#tableContainer')) && /[?&]page=/.test(link.href));
        const isAjaxLink = link.hasAttribute('data-ajax-link');

        if (!isPaginationLink && !isAjaxLink) return;

        e.preventDefault();
        loadAjaxTable(link.href, true);
    });

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-ajax-form]');
        if (!form || !document.getElementById('tableContainer')) return;

        e.preventDefault();

        const action = form.getAttribute('action') || window.location.pathname;
        const targetUrl = new URL(action, window.location.origin);
        const params = new URLSearchParams();

        for (const [key, value] of new FormData(form).entries()) {
            if (typeof value === 'string' && value.trim() !== '') {
                params.set(key, value);
            }
        }

        const currentParams = new URLSearchParams(window.location.search);
        if (!params.has('per_page') && currentParams.has('per_page')) {
            params.set('per_page', currentParams.get('per_page'));
        }

        targetUrl.search = params.toString();
        loadAjaxTable(targetUrl.toString(), true);
    });

    document.addEventListener('change', (e) => {
        const select = e.target.closest('select[data-ajax-per-page]');
        if (!select || !document.getElementById('tableContainer')) return;

        const targetUrl = new URL(window.location.href);
        targetUrl.searchParams.set('per_page', select.value);
        targetUrl.searchParams.delete('page');

        loadAjaxTable(targetUrl.toString(), true);
    });

    window.addEventListener('popstate', () => {
        if (document.getElementById('tableContainer')) {
            loadAjaxTable(window.location.href, false);
        }
    });
}
