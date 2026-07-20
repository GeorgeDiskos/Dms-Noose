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

    function renderAuthSection(loggedIn, username = '') {
        const authSection = document.getElementById('authSection');
        if (!authSection) {
            return;
        }

        if (loggedIn) {
            authSection.innerHTML = `
                <a href="profile.html" class="user-welcome" style="color: #16dbf8; margin-right: 15px; font-weight: bold; text-decoration: none; cursor: pointer;">
                    👤 ${escapeHtml(username)}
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
                    renderAuthSection(data.logged_in === true, data.username || '');
                });
        })
        .catch(err => {
            console.error('Error in navbar loading:', err);
            renderAuthSection(false);
        });
});