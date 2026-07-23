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
    const CART_KEY = 'cyberCart';

    function getCart() {
        try {
            return JSON.parse(localStorage.getItem(CART_KEY)) || [];
        } catch (e) {
            return [];
        }
    }

    function saveCart(cart) {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
        renderCart();
    }

    function addToCart(beat) {
        const cart = getCart();
        if (cart.some(item => item.id === beat.id)) return false;
        cart.push({
            id: beat.id,
            title: beat.title,
            producer: beat.producer,
            price: Number(beat.price),
            cover: beat.cover_image || beat.cover || ''
        });
        saveCart(cart);

        if (!window.CyberAuth.loggedIn && sessionStorage.getItem('cyberGuestPromptShown') !== '1') {
            openAuthGate();
        }

        return true;
    }

    function removeFromCart(id) {
        saveCart(getCart().filter(item => item.id !== id));
    }

    function renderCart() {
        const cart = getCart();

        const badge = document.getElementById('navCartBadge');
        if (badge) badge.textContent = cart.length;

        const itemsDiv = document.getElementById('cartItems');
        if (itemsDiv) {
            if (!cart.length) {
                itemsDiv.innerHTML = '<div class="cart-empty">Your cart is empty.<br>Add some beats to get started.</div>';
            } else {
                itemsDiv.innerHTML = cart.map(item => {
                    const cover = item.cover && item.cover !== 'default_cover.jpg'
                        ? `uploads/covers/${escapeHtml(item.cover)}`
                        : 'assets/images/default_cover.jpg';
                    return `
                        <div class="cart-item">
                            <img src="${cover}" alt="${escapeHtml(item.title)}" onerror="this.src='assets/images/default_cover.jpg'">
                            <div class="cart-item-info">
                                <p class="cart-item-title">${escapeHtml(item.title)}</p>
                                <p class="cart-item-meta">${escapeHtml(item.producer || '')}</p>
                            </div>
                            <span class="cart-item-price">€${item.price.toFixed(2)}</span>
                            <button class="cart-item-remove" data-remove-id="${item.id}">✕</button>
                        </div>`;
                }).join('');
                itemsDiv.querySelectorAll('[data-remove-id]').forEach(btn => {
                    btn.addEventListener('click', () => removeFromCart(Number(btn.dataset.removeId)));
                });
            }
        }

        const totalEl = document.getElementById('cartTotal');
        if (totalEl) {
            const total = cart.reduce((sum, item) => sum + item.price, 0);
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

    window.CyberCart = { getCart, addToCart, removeFromCart, renderCart, openCartPanel, closeCartPanel };

    // ── AUTH GATE (asks guests to sign in / register / continue as guest) ──
    window.CyberAuth = { loggedIn: false, username: '', role: 'user' };

    function openAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const modal = document.getElementById('authGateModal');
        if (overlay) overlay.classList.add('active');
        if (modal) modal.classList.add('active');
    }

    function closeAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const modal = document.getElementById('authGateModal');
        if (overlay) overlay.classList.remove('active');
        if (modal) modal.classList.remove('active');
        sessionStorage.setItem('cyberGuestPromptShown', '1');
    }

    function initAuthGate() {
        const overlay = document.getElementById('authGateOverlay');
        const closeBtn = document.getElementById('authGateClose');
        const guestBtn = document.getElementById('authGateGuestBtn');

        if (overlay) overlay.addEventListener('click', closeAuthGate);
        if (closeBtn) closeBtn.addEventListener('click', closeAuthGate);
        if (guestBtn) guestBtn.addEventListener('click', closeAuthGate);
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
                        role: data.role || 'user'
                    };
                    renderAuthSection(
                        data.logged_in === true,
                        data.username || '',
                        data.role || 'user'
                    );
                });
        })
        .catch(err => {
            console.error('Error in navbar loading:', err);
            renderAuthSection(false);
        });
});