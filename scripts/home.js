// Auto-attach the CSRF token (from <meta name="csrf-token">, when present)
// to every non-GET fetch() call on the page. Runs before DOMContentLoaded
// so it's already active by the time page-specific inline scripts fire.
(function() {
    const originalFetch = window.fetch.bind(window);
    window.fetch = function(input, init) {
        init = init || {};
        const method = (init.method || 'GET').toUpperCase();
        if (method !== 'GET' && method !== 'HEAD') {
            const meta = document.querySelector('meta[name="csrf-token"]');
            if (meta && meta.content) {
                const headers = new Headers(init.headers || {});
                headers.set('X-CSRF-Token', meta.content);
                init = Object.assign({}, init, { headers });
            }
        }
        return originalFetch(input, init);
    };
})();

document.addEventListener('DOMContentLoaded', function() {
    const navbarContainer = document.getElementById('global-navbar');

    if (!navbarContainer) {
        return;
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // ── GLOBAL CART (persisted via localStorage, available on every page) ──
    // Namespaced per identity (guest vs. each logged-in user id) so carts
    // never bleed across a login/logout boundary: a guest's cart stays
    // parked under cyberCart_guest when they log in (it doesn't silently
    // become part of their account's cart), and logging out switches back
    // to cyberCart_guest instead of leaving the previous user's items
    // sitting there for whoever uses the browser next. Each logged-in
    // user's own cart still persists across their own future logins,
    // since it lives at its own cyberCart_user_<id> key.
    const CART_KEY_PREFIX = 'cyberCart';

    function currentCartKey() {
        if (window.CyberAuth && window.CyberAuth.loggedIn && window.CyberAuth.userId) {
            return `${CART_KEY_PREFIX}_user_${window.CyberAuth.userId}`;
        }
        return `${CART_KEY_PREFIX}_guest`;
    }

    function getCart() {
        try {
            return JSON.parse(localStorage.getItem(currentCartKey())) || [];
        } catch (e) {
            return [];
        }
    }

    function saveCart(cart) {
        localStorage.setItem(currentCartKey(), JSON.stringify(cart));
        renderCart();
    }

    function addToCart(beat) {
        const cart = getCart();
        const qty = Math.max(1, parseInt(beat.qty, 10) || 1);

        const existing = cart.find(item => item.id === beat.id);
        if (existing) {
            existing.qty = (existing.qty || 1) + qty;
        } else {
            cart.push({
                id: beat.id,
                title: beat.title,
                producer: beat.producer,
                price: Number(beat.price),
                cover: beat.cover_image || beat.cover || '',
                qty: qty
            });
        }
        saveCart(cart);
        return true;
    }

    // Entry point for "Add to Cart" buttons. Logged-in users get added
    // straight away; guests must resolve the auth gate first (sign in,
    // register, or explicitly continue as guest) before the item lands
    // in the cart.
    function requestAddToCart(beat) {
        if (window.CyberAuth.loggedIn) {
            addToCart(beat);
            return;
        }
        setPendingBeat(beat);
        openAuthGate();
    }

    function removeFromCart(id) {
        saveCart(getCart().filter(item => String(item.id) !== String(id)));
    }

    function renderCart() {
        const cart = getCart();

        const badge = document.getElementById('navCartBadge');
        if (badge) badge.textContent = cart.reduce((sum, item) => sum + (item.qty || 1), 0);

        const itemsDiv = document.getElementById('cartItems');
        if (itemsDiv) {
            if (!cart.length) {
                itemsDiv.innerHTML = '<div class="cart-empty">Your cart is empty.<br>Add some beats to get started.</div>';
            } else {
                itemsDiv.innerHTML = cart.map(item => {
                    const cover = item.cover && item.cover !== 'default_cover.jpg'
                        ? `uploads/covers/${escapeHtml(item.cover)}`
                        : 'assets/images/default_cover.jpg';
                    const qty = item.qty || 1;
                    return `
                        <div class="cart-item">
                            <img src="${cover}" alt="${escapeHtml(item.title)}" onerror="this.src='assets/images/default_cover.jpg'">
                            <div class="cart-item-info">
                                <p class="cart-item-title">${escapeHtml(item.title)}</p>
                                <p class="cart-item-meta">${escapeHtml(item.producer || '')}${qty > 1 ? ` &nbsp;•&nbsp; ×${qty}` : ''}</p>
                            </div>
                            <span class="cart-item-price">€${(item.price * qty).toFixed(2)}</span>
                            <button class="cart-item-remove" data-remove-id="${item.id}">✕</button>
                        </div>`;
                }).join('');
                itemsDiv.querySelectorAll('[data-remove-id]').forEach(btn => {
                    btn.addEventListener('click', () => removeFromCart(btn.dataset.removeId));
                });
            }
        }

        const totalEl = document.getElementById('cartTotal');
        if (totalEl) {
            const total = cart.reduce((sum, item) => sum + item.price * (item.qty || 1), 0);
            totalEl.textContent = `€${total.toFixed(2)}`;
        }

        const checkoutBtn = document.getElementById('checkoutBtn');
        if (checkoutBtn) checkoutBtn.disabled = cart.length === 0;

        document.dispatchEvent(new CustomEvent('cybercart:update', { detail: { cart } }));
    }

    function openCartPanel() {
        const panel = document.getElementById('cartPanel');
        const overlay = document.getElementById('cartOverlay');
        if (panel) panel.classList.add('active');
        if (overlay) overlay.classList.add('active');
    }

    function closeCartPanel() {
        const panel = document.getElementById('cartPanel');
        const overlay = document.getElementById('cartOverlay');
        if (panel) panel.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
    }

    function initCart() {
        const toggleBtn = document.getElementById('cartToggleBtn');
        const closeBtn = document.getElementById('closeCartBtn');
        const overlay = document.getElementById('cartOverlay');
        const checkoutBtn = document.getElementById('checkoutBtn');

        if (toggleBtn) toggleBtn.addEventListener('click', openCartPanel);
        if (closeBtn) closeBtn.addEventListener('click', closeCartPanel);
        if (overlay) overlay.addEventListener('click', closeCartPanel);
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', () => {
                alert('Checkout is not available yet — stay tuned!');
            });
        }

        renderCart();
    }

    window.CyberCart = { getCart, addToCart, requestAddToCart, removeFromCart, renderCart, openCartPanel, closeCartPanel };

    // ── AUTH GATE (asks guests to sign in / register / continue as guest) ──
    // userId starts null (guest) -- currentCartKey() above reads this to
    // pick the right cart namespace, so it's set for real the moment
    // check_session.php resolves below.
    window.CyberAuth = { loggedIn: false, username: '', role: 'user', userId: null };

    const PENDING_BEAT_KEY = 'cyberPendingBeat';

    function setPendingBeat(beat) {
        sessionStorage.setItem(PENDING_BEAT_KEY, JSON.stringify(beat));
    }

    function getPendingBeat() {
        try {
            return JSON.parse(sessionStorage.getItem(PENDING_BEAT_KEY));
        } catch (e) {
            return null;
        }
    }

    function clearPendingBeat() {
        sessionStorage.removeItem(PENDING_BEAT_KEY);
    }

    // If the user just logged in (any account — new or existing) and there
    // was a beat waiting on an add-to-cart attempt, finish the job now.
    function resolvePendingBeatIfLoggedIn() {
        if (!window.CyberAuth.loggedIn) return;
        const pending = getPendingBeat();
        if (pending) {
            addToCart(pending);
            clearPendingBeat();
        }
    }

    function openAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const modal = document.getElementById('authGateModal');
        if (overlay) overlay.classList.add('active');
        if (modal) modal.classList.add('active');
    }

    function hideAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const modal = document.getElementById('authGateModal');
        if (overlay) overlay.classList.remove('active');
        if (modal) modal.classList.remove('active');
    }

    // Guest chose to continue without an account: add the beat that was
    // waiting and close the modal.
    function confirmGuestCheckout() {
        const pending = getPendingBeat();
        if (pending) {
            addToCart(pending);
            clearPendingBeat();
        }
        hideAuthGate();
    }

    // Closed without choosing anything: drop the pending beat so the exact
    // same gate shows again next time "Add to Cart" is clicked.
    function dismissAuthGate() {
        clearPendingBeat();
        hideAuthGate();
    }

    function initAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const closeBtn = document.getElementById('authGateClose');
        const guestBtn = document.getElementById('authGateGuestBtn');

        if (overlay) overlay.addEventListener('click', dismissAuthGate);
        if (closeBtn) closeBtn.addEventListener('click', dismissAuthGate);
        if (guestBtn) guestBtn.addEventListener('click', confirmGuestCheckout);
    }

    // Συνάρτηση για τα Dropdowns (Βασισμένη στη λογική του βίντεο)
    function initDropdowns() {
        const dropdowns = document.querySelectorAll('.dropdown');

        dropdowns.forEach(dropdown => {
            const select = dropdown.querySelector('.select');
            const caret = dropdown.querySelector('.caret');
            const menu = dropdown.querySelector('.menu');

            if (!select || !caret || !menu) return;

            // Toggle click event
            select.addEventListener('click', (e) => {
                e.stopPropagation(); // Εμποδίζει το κλείσιμο αμέσως
                select.classList.toggle('select-clicked');
                caret.classList.toggle('caret-rotate');
                menu.classList.toggle('menu-open');
            });
        });

        // Κλείσιμο του dropdown αν ο χρήστης κάνει κλικ οπουδήποτε αλλού στην οθόνη
        document.addEventListener('click', () => {
            dropdowns.forEach(dropdown => {
                const select = dropdown.querySelector('.select');
                const caret = dropdown.querySelector('.caret');
                const menu = dropdown.querySelector('.menu');

                if (select && caret && menu) {
                    select.classList.remove('select-clicked');
                    caret.classList.remove('caret-rotate');
                    menu.classList.remove('menu-open');
                }
            });
        });
    }

    // Σημειώνει ως "active" το nav-link που αντιστοιχεί στην τρέχουσα σελίδα
    function initActiveNavLink() {
        const navLinks = navbarContainer.querySelectorAll('.nav-link');
        if (!navLinks.length) return;

        let currentPage = window.location.pathname.split('/').pop();
        if (currentPage === '') currentPage = 'index.html';

        navLinks.forEach(link => {
            const pagesAttr = link.getAttribute('data-pages');
            if (pagesAttr) {
                const pages = pagesAttr.split(',').map(p => p.trim());
                link.classList.toggle('active', pages.includes(currentPage));
                return;
            }
            const linkPage = (link.getAttribute('href') || '').split('/').pop();
            link.classList.toggle('active', linkPage === currentPage);
        });
    }

    // ── GLOBAL NAV SEARCH (playlists, beats, merch — live dropdown) ──
    function initSearch() {
        const input = document.getElementById('navSearchInput');
        const resultsBox = document.getElementById('navSearchResults');
        if (!input || !resultsBox) return;

        let debounceTimer = null;
        let latestQuery = '';

        function showBox() {
            resultsBox.classList.add('active');
        }

        function hideBox() {
            resultsBox.classList.remove('active');
        }

        function renderResults(items) {
            if (!items.length) {
                resultsBox.innerHTML = '<div class="nav-search-empty">No matches found.</div>';
                showBox();
                return;
            }

            resultsBox.innerHTML = items.map(item => {
                const img = item.image && item.image !== 'default_cover.jpg'
                    ? `uploads/covers/${escapeHtml(item.image)}`
                    : 'assets/images/default_cover.jpg';
                return `
                    <a class="nav-search-item" href="${item.url}">
                        <img class="nav-search-thumb" src="${img}" alt="" onerror="this.src='assets/images/default_cover.jpg'">
                        <div class="nav-search-info">
                            <div class="nav-search-title">${escapeHtml(item.title)}</div>
                            <div class="nav-search-subtitle">${escapeHtml(item.subtitle || '')}</div>
                        </div>
                        <span class="nav-search-badge ${item.type}">${escapeHtml(item.type)}</span>
                    </a>`;
            }).join('');
            showBox();
        }

        async function runSearch(query) {
            latestQuery = query;
            resultsBox.innerHTML = '<div class="nav-search-loading">Searching…</div>';
            showBox();

            try {
                const res = await fetch(`./backend/search.php?q=${encodeURIComponent(query)}`, { cache: 'no-store' });
                const data = await res.json();
                if (query !== latestQuery) return; // a newer keystroke has since fired a fresher request
                renderResults(data.results || []);
            } catch (e) {
                if (query !== latestQuery) return;
                resultsBox.innerHTML = '<div class="nav-search-empty">Search unavailable.</div>';
                showBox();
            }
        }

        input.addEventListener('input', () => {
            const query = input.value.trim();
            clearTimeout(debounceTimer);

            if (query.length < 2) {
                latestQuery = '';
                hideBox();
                resultsBox.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => runSearch(query), 250);
        });

        input.addEventListener('focus', () => {
            if (resultsBox.innerHTML.trim() && input.value.trim().length >= 2) showBox();
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#navSearch')) hideBox();
        });
    }

    function renderAuthSection(loggedIn, username = '', role = 'user') {
        const authSection = document.getElementById('authSection');
        if (!authSection) {
            return;
        }

        const navLinks = navbarContainer.querySelector('.nav-links');
        if (navLinks) {
            const adminLink = navLinks.querySelector('#adminDashboardLink');
            const normalizedRole = String(role || 'user').toLowerCase();
            const isAdmin = loggedIn && normalizedRole.includes('admin');

            if (isAdmin) {
                if (!adminLink) {
                    const dashboardLink = document.createElement('a');
                    dashboardLink.id = 'adminDashboardLink';
                    dashboardLink.href = 'admin_dashboard.php';
                    dashboardLink.className = 'nav-link';
                    dashboardLink.style.color = '#ff3333';
                    dashboardLink.style.fontWeight = 'bold';
                    dashboardLink.textContent = 'Option Panel';
                    navLinks.appendChild(dashboardLink);
                }
            } else if (adminLink) {
                adminLink.remove();
            }
        }

        initActiveNavLink();

        if (loggedIn) {
            const prefix = (role === 'admin') ? '[ADMIN] ' : '👤 ';
            const userColor = (role === 'admin') ? '#ff3333' : '#16dbf8';

            authSection.innerHTML = `
                <a href="profile.html" class="user-welcome" style="color: ${userColor}; margin-right: 15px; font-weight: bold; text-decoration: none; cursor: pointer;">
                    ${prefix}${escapeHtml(username)}
                </a>
                <a href="./backend/logout.php" id="logoutBtn" class="nav-btn" style="border: 1px solid #ff3333; color: #ff3333; text-decoration: none; padding: 8px 16px; border-radius: 4px;">
                    Log Out
                </a>
            `;

            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = './backend/logout.php';
                });
            }
        } else {
            authSection.innerHTML = `
                <a href="Log In.html" class="nav-btn login-nav-btn">Log In</a>
                <a href="Register.html" class="nav-btn register-nav-btn">Register</a>
            `;
        }
    }

    function loadHeader() {
        return fetch('./includes/header.html', { cache: 'no-store' })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Header not found');
                }
                return response.text();
            })
            .then(html => {
                navbarContainer.innerHTML = html;

                // Ενεργοποιούμε τα dropdowns αμέσως μόλις μπει το HTML
                initDropdowns();
                initCart();
                initAuthGate();
                initActiveNavLink();
                initSearch();
            });
    }

    loadHeader()
        .then(() => {
            return fetch('./backend/check_session.php', { cache: 'no-store' })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Session check failed');
                    }
                    return response.json();
                })
                .then(data => {
                    window.CyberAuth = {
                        loggedIn: data.logged_in === true,
                        username: data.username || '',
                        role: data.role || 'user',
                        userId: data.user_id || null
                    };
                    renderAuthSection(
                        data.logged_in === true,
                        data.username || '',
                        data.role || 'user'
                    );
                    resolvePendingBeatIfLoggedIn();
                    // initCart() already rendered once against the guest
                    // cart (the identity wasn't known yet at that point) --
                    // now that CyberAuth.userId is resolved for real,
                    // re-render so a logged-in user immediately sees THEIR
                    // own cart, not the guest one.
                    renderCart();
                });
        })
        .catch(err => {
            console.error('Error in navbar loading:', err);
            renderAuthSection(false);
        });
});