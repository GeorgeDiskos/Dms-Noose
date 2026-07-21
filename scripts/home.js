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