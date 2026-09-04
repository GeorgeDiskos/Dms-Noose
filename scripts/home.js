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

// ── BACK/FORWARD-CACHE + HISTORY-NAVIGATION GUARD (every page) ───────────
// Closes the "navigate through history and the navbar/page shows stale
// auth state -- logged in, then the login page, then logged out, in any
// order -- because the browser served a frozen bfcache snapshot instead
// of re-running anything" hole. This used to only run on pages marked
// data-protected="true" (profile.html, the admin pages) and only reacted
// to event.persisted -- which stopped a stale ADMIN page from rendering,
// but did nothing for the plain pages (index, shop, merch, ...), where
// the shared navbar (Login/Register vs. username+Log Out) is exactly as
// vulnerable to going stale as any protected content is. Runs on every
// page now, unconditionally, and does the simplest thing that's
// guaranteed correct: force a real reload. That reload re-runs
// EVERYTHING fresh -- this script's own DOMContentLoaded flow
// (check_session.php, renderAuthSection(), renderCart(), ...) on every
// page, AND each protected page's own pre-existing "redirect away if not
// logged in" gate (the admin .php pages' server-side header()+role check,
// profile.html's client-side loadProfileData()) -- so there's no separate
// redirect-vs-reload branch to keep in sync here; whichever page this
// fires on already knows how to handle a fresh, honest load correctly.
//
// Two independent signals, either one triggers it:
//   - event.persisted: this exact pageshow IS a bfcache restore.
//   - performance navigation type === 'back_forward': this navigation
//     was reached via Back/Forward, even if event.persisted itself came
//     back false (older/inconsistent engines) -- so a back/forward hop
//     that happened to skip bfcache but still landed on stale state
//     doesn't slip through this either.
//
// Registered unconditionally, at the top of the file (NOT inside
// DOMContentLoaded), because a bfcache restore does NOT re-run
// DOMContentLoaded handlers -- it replays the page exactly as it was
// frozen, including whichever listeners were already attached before the
// user navigated away. This one has to already be attached before that
// happens, so it can't live anywhere that only runs after the fact.
window.addEventListener('pageshow', function(event) {
    let isBackForwardNav = false;
    if (window.performance && typeof window.performance.getEntriesByType === 'function') {
        // Modern API (Navigation Timing Level 2).
        const navEntries = window.performance.getEntriesByType('navigation');
        isBackForwardNav = navEntries.length > 0 && navEntries[0].type === 'back_forward';
    } else if (window.performance && window.performance.navigation) {
        // Legacy fallback (Navigation Timing Level 1, deprecated) for
        // older engines that never implemented getEntriesByType('navigation').
        isBackForwardNav = window.performance.navigation.type === 2;
    }

    if (!event.persisted && !isBackForwardNav) return; // a normal forward navigation/reload already ran everything fresh

    window.location.reload();
});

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
        if (window.CyberAuth && window.CyberAuth.loggedIn) {
            persistCartToServer(cart);
        }
    }

    // Fire-and-forget: mirrors the current cart to the DB (see
    // backend/save_cart.php) for the logged-in user so it survives a
    // logout (see handleLogout() below, which wipes localStorage on
    // purpose) and shows up again even on a different browser/device --
    // not just whichever browser happened to add the items. localStorage
    // is still what actually drives the UI; this is a best-effort mirror,
    // not something the cart waits on.
    function persistCartToServer(cart) {
        fetch('./backend/save_cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cart })
        }).catch((e) => {
            console.warn('Cart sync to server failed (localStorage still has it; will retry on the next change or next login):', e);
        });
    }

    // Called once per page load, right after CyberAuth resolves to a real
    // logged-in identity (see the check_session.php .then() near the
    // bottom of this file). Reconciles THIS browser's guest cart with
    // whatever's already saved for the account in the DB:
    //   - Nothing in the guest cart -> just pulls the account's saved
    //     cart down into the local cache (covers a fresh device/browser
    //     that has no local cart yet).
    //   - Guest cart has items -> merges them into the account's saved
    //     cart (same qty-summing rule addToCart() already uses for
    //     duplicate ids), saves the merged result back to the DB, seeds
    //     the local cache with it, and clears cyberCart_guest -- so a
    //     guest's in-progress cart is never lost, and never sits around
    //     to leak into whoever uses this browser as a guest next.
    // Safe to call on every page load: once cyberCart_guest is empty
    // (either it always was, or this already merged it away), it's just
    // a cheap "pull the saved cart down" no-op from then on.
    async function mergeCartOnLogin() {
        if (!window.CyberAuth || !window.CyberAuth.loggedIn) return;

        let guestCart = [];
        try {
            guestCart = JSON.parse(localStorage.getItem(`${CART_KEY_PREFIX}_guest`)) || [];
        } catch (e) {
            guestCart = [];
        }

        let dbCart = [];
        try {
            const res = await fetch('./backend/get_cart.php', { cache: 'no-store' });
            const data = await res.json();
            dbCart = data.success ? (data.cart || []) : [];
        } catch (e) {
            console.warn('Could not load the saved account cart -- leaving the local cart as-is:', e);
            return;
        }

        if (guestCart.length > 0) {
            const merged = mergeCartItems(dbCart, guestCart);
            localStorage.setItem(currentCartKey(), JSON.stringify(merged));
            localStorage.removeItem(`${CART_KEY_PREFIX}_guest`);
            persistCartToServer(merged);
        } else {
            localStorage.setItem(currentCartKey(), JSON.stringify(dbCart));
        }

        renderCart();
    }

    // Same qty-summing rule as addToCart(): matching ids add their
    // quantities together instead of duplicating the line item.
    function mergeCartItems(base, incoming) {
        const merged = base.map(item => Object.assign({}, item));
        for (const item of incoming) {
            const existing = merged.find(m => String(m.id) === String(item.id));
            if (existing) {
                existing.qty = (existing.qty || 1) + (item.qty || 1);
            } else {
                merged.push(Object.assign({}, item));
            }
        }
        return merged;
    }

    function addToCart(beat) {
        const cart = getCart();
        const qty = Math.max(1, parseInt(beat.qty, 10) || 1);

        // String()-normalized -- a cart restored from the DB (see
        // mergeCartOnLogin()/get_cart.php) always comes back with string
        // ids (VARCHAR column), even for beats whose id is a plain number
        // everywhere else on the page. A strict === here would treat
        // '4' and 4 as different items and start duplicating rows instead
        // of bumping qty.
        const existing = cart.find(item => String(item.id) === String(beat.id));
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

    // Entry point for "Add to Cart" buttons. Logged-in shoppers get the
    // silent e-commerce-standard flow: the item lands in the cart
    // immediately, just a toast to confirm it happened. A guest gets
    // asked EVERY time -- sign in, register, or continue as guest -- via
    // the same #authGateModal checkout uses (see the AUTH GATE section
    // below); the item itself isn't added until that's resolved one way
    // or another (pendingCartItem holds it in the meantime). Closing the
    // gate without choosing anything leaves the cart untouched.
    function requestAddToCart(beat) {
        if (window.CyberAuth && window.CyberAuth.loggedIn) {
            addToCart(beat);
            showToast(`${beat.title} added to cart`);
            return;
        }
        pendingCartItem = beat;
        openAuthGate('cart');
    }

    // Lightweight, non-blocking "added to cart" confirmation -- built and
    // styled entirely in JS/CSS (see .cart-toast* in homeStyle.css) rather
    // than depending on any markup in header.html, so it works from any
    // page that has loaded this script, the same way window.CyberCart
    // does. Stacks harmlessly if a few fire in quick succession; each one
    // removes itself.
    function showToast(message) {
        let container = document.getElementById('cartToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'cartToastContainer';
            container.className = 'cart-toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = 'cart-toast';
        toast.textContent = message;
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('show'));
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300); // matches the CSS transition duration
        }, 2200);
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
            checkoutBtn.addEventListener('click', handleCheckoutClick);
        }

        renderCart();
    }

    window.CyberCart = { getCart, addToCart, requestAddToCart, removeFromCart, renderCart, openCartPanel, closeCartPanel };

    // ── AUTH GATE (asks a guest shopper to sign in / register / continue
    //    as guest -- both on every "Add to Cart" while logged out, see
    //    requestAddToCart() above, AND at checkout, see
    //    handleCheckoutClick() below. One shared modal, its copy swapped
    //    per context by openAuthGate(context)) ──
    // userId starts null (guest) -- currentCartKey() above reads this to
    // pick the right cart namespace, so it's set for real the moment
    // check_session.php resolves below.
    window.CyberAuth = { loggedIn: false, username: '', role: 'user', userId: null };

    const GUEST_CHECKOUT_KEY = 'guestCheckout';

    // Set by requestAddToCart() right before it opens the gate for an
    // add-to-cart (not a checkout) -- holds the item that's waiting on the
    // sign-in/register/guest decision. Null whenever the gate is open for
    // checkout instead, which is how confirmGuest() below tells the two
    // cases apart.
    let pendingCartItem = null;

    const AUTH_GATE_COPY = {
        checkout: {
            title: 'Ready to check out?',
            subtitle: 'Sign in or create an account to save this order to your profile — or continue as a guest to check out now.',
        },
        cart: {
            title: 'Add this to your cart?',
            subtitle: 'Sign in or create an account to save it to your profile — or continue as a guest to add it now.',
        },
    };

    function openAuthGate(context) {
        const overlay = document.getElementById('authGateOverlay');
        const modal = document.getElementById('authGateModal');
        const title = document.getElementById('authGateTitle');
        const subtitle = document.getElementById('authGateSubtitle');
        const copy = AUTH_GATE_COPY[context] || AUTH_GATE_COPY.checkout;
        if (title) title.textContent = copy.title;
        if (subtitle) subtitle.textContent = copy.subtitle;
        if (overlay) overlay.classList.add('active');
        if (modal) modal.classList.add('active');
    }

    function hideAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const modal = document.getElementById('authGateModal');
        if (overlay) overlay.classList.remove('active');
        if (modal) modal.classList.remove('active');
    }

    // Guest chose to continue without an account. If the gate was opened
    // for an add-to-cart, pendingCartItem holds the item -- add it now and
    // stop there (this does NOT set the "decided for checkout" flag below,
    // since the user asked for the gate to keep asking on every future
    // Add to Cart, not just once). Otherwise this was the checkout gate:
    // remember the decision for the rest of THIS order (sessionStorage --
    // cleared automatically on tab close, and on handleLogout()'s
    // sessionStorage.clear()) and actually proceed with checkout.
    function confirmGuest() {
        hideAuthGate();
        if (pendingCartItem) {
            const item = pendingCartItem;
            pendingCartItem = null;
            addToCart(item);
            showToast(`${item.title} added to cart`);
            return;
        }
        sessionStorage.setItem(GUEST_CHECKOUT_KEY, 'true');
        proceedToCheckout();
    }

    // Closed without choosing anything: nothing proceeds -- the pending
    // cart item (if any) is dropped, the cart itself is untouched, and the
    // shopper just lands back where they were.
    function dismissAuthGate() {
        hideAuthGate();
        pendingCartItem = null;
    }

    function initAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const closeBtn = document.getElementById('authGateClose');
        const guestBtn = document.getElementById('authGateGuestBtn');

        if (overlay) overlay.addEventListener('click', dismissAuthGate);
        if (closeBtn) closeBtn.addEventListener('click', dismissAuthGate);
        if (guestBtn) guestBtn.addEventListener('click', confirmGuest);
    }

    // The actual "go to checkout" action, reached once the shopper is
    // EITHER logged in OR has explicitly chosen guest checkout for this
    // order. No real checkout page exists yet -- this is the same
    // placeholder that used to sit directly on the button's click handler,
    // just now reached only after the login-vs-guest decision is settled.
    function proceedToCheckout() {
        alert('Checkout is not available yet — stay tuned!');
    }

    // Wired to #checkoutBtn (see initCart() below). Single check, right
    // here, instead of one gate per product: already logged in, or
    // already chose guest checkout earlier in this session -> straight
    // through. Otherwise -- ask once.
    function handleCheckoutClick() {
        if (!getCart().length) return; // belt-and-braces; the button is already disabled when the cart is empty
        const alreadyDecided = window.CyberAuth.loggedIn || sessionStorage.getItem(GUEST_CHECKOUT_KEY) === 'true';
        if (alreadyDecided) {
            proceedToCheckout();
        } else {
            openAuthGate('checkout');
        }
    }

    // ── LOGOUT CONFIRM MODAL ──────────────────────────────────────────
    // Every logout trigger on the site (the navbar's Log Out link,
    // profile.html's Log Out button) opens this instead of calling
    // handleLogout() straight away -- actually logging out only happens
    // if the user confirms.
    function openLogoutConfirm() {
        const overlay = document.getElementById('logoutConfirmOverlay');
        const modal = document.getElementById('logoutConfirmModal');
        if (overlay) overlay.classList.add('active');
        if (modal) modal.classList.add('active');
    }

    function closeLogoutConfirm() {
        const overlay = document.getElementById('logoutConfirmOverlay');
        const modal = document.getElementById('logoutConfirmModal');
        if (overlay) overlay.classList.remove('active');
        if (modal) modal.classList.remove('active');
    }

    function initLogoutConfirm() {
        const overlay = document.getElementById('logoutConfirmOverlay');
        const cancelBtn = document.getElementById('logoutConfirmCancelBtn');
        const confirmBtn = document.getElementById('logoutConfirmConfirmBtn');

        // Cancel, or clicking the dark backdrop: close with no side effects
        // at all -- the user stays exactly where they were.
        if (overlay) overlay.addEventListener('click', closeLogoutConfirm);
        if (cancelBtn) cancelBtn.addEventListener('click', closeLogoutConfirm);

        // Confirm: this is the ONLY path that actually calls handleLogout()
        // now (see renderAuthSection()'s #logoutBtn wiring, and
        // profile.html's logout() -- both just open this modal instead).
        if (confirmBtn) confirmBtn.addEventListener('click', () => {
            closeLogoutConfirm();
            handleLogout();
        });

        // Esc closes it, same as the Dev Menu modal pattern elsewhere on
        // the site -- only while it's actually open.
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && overlay && overlay.classList.contains('active')) {
                closeLogoutConfirm();
            }
        });
    }
    window.openLogoutConfirm = openLogoutConfirm;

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

    // Admin pages already render their own server-side
    // <meta name="csrf-token"> (see booking.php, manage_*.php, new_*.php).
    // Every OTHER page -- plain .html included -- doesn't, so this fills
    // the gap using the token check_session.php now hands back on every
    // page load (it's the one endpoint guaranteed to run everywhere).
    // Once this tag exists, the auto-attach fetch() wrapper at the top of
    // this file (which already reads this exact selector) picks it up
    // automatically for any POST from any page, logout included.
    function ensureCsrfMetaTag(token) {
        if (!token) return;
        let meta = document.querySelector('meta[name="csrf-token"]');
        if (!meta) {
            meta = document.createElement('meta');
            meta.setAttribute('name', 'csrf-token');
            document.head.appendChild(meta);
        }
        meta.setAttribute('content', token);
    }

    // Full secure logout: flushes the cart to the DB one last time (belt-
    // and-braces -- every mutation already mirrors there via saveCart()/
    // persistCartToServer(), this just guarantees the very latest state
    // made it even if an earlier fire-and-forget save silently failed),
    // invalidates the session server-side (POST + CSRF, same convention
    // as every other state-changing backend/ endpoint -- see
    // backend/logout.php), then wipes every trace of CLIENT state
    // regardless of whether either request actually succeeded, so a
    // network hiccup can never leave someone stuck looking logged-in in
    // their own browser.
    //
    // localStorage.clear() below wipes the local cyberCart_user_<id>
    // cache too, but that's fine now -- the cart itself lives in the DB
    // (see backend/save_cart.php / get_cart.php), so nothing is actually
    // lost; mergeCartOnLogin() pulls it back down next time this account
    // logs in, even from a different browser. What this deliberately does
    // NOT do is carry any of it into the guest cart: cyberCart_guest gets
    // wiped by the same localStorage.clear() call, so whoever uses this
    // browser as a guest next starts from a genuinely empty cart, not the
    // previous account's.
    async function handleLogout() {
        if (window.CyberAuth && window.CyberAuth.loggedIn) {
            try {
                await fetch('./backend/save_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ cart: getCart() })
                });
            } catch (e) {
                console.warn('Final cart flush before logout failed (earlier per-change saves should already cover most of it):', e);
            }
        }

        try {
            await fetch('./backend/logout.php', { method: 'POST' });
        } catch (e) {
            console.warn('Logout request failed (continuing with client-side cleanup anyway):', e);
        }

        localStorage.clear();
        sessionStorage.clear();
        window.CyberAuth = { loggedIn: false, username: '', role: 'user', userId: null };

        // replace(), not href= -- drops the just-logged-out protected page
        // from the history stack entirely, instead of merely navigating
        // past it, so Back can't land on it even before the bfcache guard
        // above ever gets a chance to run. Lands on logout.html -- a
        // themed confirmation screen with its own links back to Home or
        // Log In.html, rather than silently dropping the shopper back on
        // Home with no acknowledgement that anything happened.
        window.location.replace('logout.html');
    }
    window.handleLogout = handleLogout;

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
                <a href="#" id="logoutBtn" class="nav-btn" style="border: 1px solid #ff3333; color: #ff3333; text-decoration: none; padding: 8px 16px; border-radius: 4px;">
                    Log Out
                </a>
            `;

            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    openLogoutConfirm();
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
                initLogoutConfirm();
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
                    ensureCsrfMetaTag(data.csrf_token);
                    renderAuthSection(
                        data.logged_in === true,
                        data.username || '',
                        data.role || 'user'
                    );
                    // initCart() already rendered once against the guest
                    // cart (the identity wasn't known yet at that point) --
                    // now that CyberAuth.userId is resolved for real,
                    // re-render so a logged-in user immediately sees THEIR
                    // own cart, not the guest one. mergeCartOnLogin() (a
                    // no-op for guests) then reconciles that local cart
                    // with whatever's saved in the DB and re-renders again
                    // once that round-trip settles.
                    renderCart();
                    mergeCartOnLogin();
                });
        })
        .catch(err => {
            console.error('Error in navbar loading:', err);
            renderAuthSection(false);
        });
});