(function () {
    const overlay = document.getElementById('cart-overlay');
    const drawer = document.getElementById('cart-drawer');
    const toggle = document.getElementById('cart-toggle');
    const closeBtn = document.getElementById('cart-close');
    const cartBody = document.getElementById('cart-body');
    const cartCount = document.getElementById('cart-count');
    const cartTotal = document.getElementById('cart-total');
    const currencySymbol = document.body.dataset.currencySymbol || '';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const formatMoney = (value) => `${currencySymbol}${value ?? '0.00'}`;

    const openDrawer = () => {
        drawer?.classList.add('open');
        overlay?.classList.add('open');
    };

    const closeDrawer = () => {
        drawer?.classList.remove('open');
        overlay?.classList.remove('open');
    };

    const request = async (url, options = {}) => {
        const headers = options.headers || {};
        headers['Accept'] = 'application/json';
        headers['X-Requested-With'] = 'XMLHttpRequest';

        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const method = (options.method || 'GET').toUpperCase();

        if (!(options.body instanceof FormData) && method !== 'GET') {
            headers['Content-Type'] = 'application/json';
        } else if (options.body instanceof FormData && csrfToken && !options.body.has('_token')) {
            options.body.append('_token', csrfToken);
        }

        return fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers,
        });
    };

    const renderSummary = (summary) => {
        if (!summary || !cartBody) return;

        const items = summary.items || [];
        if (cartCount) {
            cartCount.textContent = summary.count ?? 0;
        }
        if (cartTotal) {
            cartTotal.textContent = formatMoney(summary.totals?.total);
        }

        if (!items.length) {
            cartBody.innerHTML = '<p class="cart-empty">Your cart is empty.</p>';
            return;
        }

        cartBody.innerHTML = items
            .map(
                (item) => `
                <div class="cart-line" data-line-id="${item.id}">
                    <div class="cart-line__info">
                        <div class="cart-line__title">${item.product_title ?? 'Item'}</div>
                        <div class="cart-line__sku">${item.variant_sku ?? ''}</div>
                    </div>
                    <div class="cart-line__actions">
                        <input type="number" class="cart-qty" min="0" value="${item.quantity}" data-line-id="${item.id}">
                        <span class="cart-line__total">${formatMoney(item.line_total)}</span>
                        <button type="button" class="cart-remove" data-line-id="${item.id}">Remove</button>
                    </div>
                </div>
            `
            )
            .join('');
    };

    const fetchSummary = async () => {
        try {
            const response = await request('/api/cart/summary');
            if (!response.ok) return;
            const data = await response.json();
            renderSummary(data);
        } catch (error) {
            console.error('Unable to load cart summary', error);
        }
    };

    const addToCart = async (form) => {
        const formData = new FormData(form);

        try {
            const response = await request('/api/cart/lines', {
                method: 'POST',
                body: formData,
            });

            if (!response.ok) {
                console.error('Add to cart failed', response.statusText);
                return;
            }

            const data = await response.json();
            renderSummary(data);
            openDrawer();
        } catch (error) {
            console.error('Add to cart error', error);
        }
    };

    const updateQuantity = async (lineId, quantity) => {
        try {
            const response = await request(`/api/cart/lines/${lineId}`, {
                method: 'PATCH',
                body: JSON.stringify({ quantity }),
            });

            if (!response.ok) {
                console.error('Update cart failed', response.statusText);
                return;
            }

            const data = await response.json();
            renderSummary(data);
        } catch (error) {
            console.error('Update cart error', error);
        }
    };

    const removeLine = async (lineId) => {
        try {
            const response = await request(`/api/cart/lines/${lineId}`, {
                method: 'DELETE',
            });

            if (!response.ok) {
                console.error('Remove line failed', response.statusText);
                return;
            }

            const data = await response.json();
            renderSummary(data);
        } catch (error) {
            console.error('Remove line error', error);
        }
    };

    if (toggle) {
        toggle.addEventListener('click', async (event) => {
            event.preventDefault();
            await fetchSummary();
            openDrawer();
        });
    }

    overlay?.addEventListener('click', closeDrawer);
    closeBtn?.addEventListener('click', closeDrawer);

    if (cartBody) {
        cartBody.addEventListener('change', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLInputElement)) return;
            if (!target.classList.contains('cart-qty')) return;

            const lineId = target.dataset.lineId;
            const quantity = Math.max(0, parseInt(target.value, 10) || 0);
            if (lineId) {
                updateQuantity(lineId, quantity);
            }
        });

        cartBody.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) return;
            if (!target.classList.contains('cart-remove')) return;

            const lineId = target.dataset.lineId;
            if (lineId) {
                removeLine(lineId);
            }
        });
    }

    document.querySelectorAll('.add-to-cart-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            addToCart(form);
        });
    });

    // Load summary on page load so the counter stays in sync
    fetchSummary();
})();
