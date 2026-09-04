"""Smoke tests for login / logout."""

from conftest import BASE_URL, login


def test_valid_login_succeeds(page, test_user):
    username, password = test_user
    login(page, username, password)

    auth = page.evaluate("window.CyberAuth")
    assert auth["loggedIn"] is True
    assert auth["username"] == username


def test_invalid_password_shows_error(page, test_user):
    username, _ = test_user
    page.goto(f"{BASE_URL}/Log In.html")
    page.wait_for_timeout(400)  # past login-efects.js's delayed anti-autofill form reset -- see conftest.login()
    page.fill("#username", username)
    page.fill("#password", "definitely-the-wrong-password")
    page.click("#loginForm button[type=submit], #loginForm button")
    page.wait_for_timeout(500)

    # Must NOT navigate away to index.html on a failed login. (Checking
    # for absence of index.html rather than presence of "Log In.html" --
    # the space in that filename comes back URL-encoded as "Log%20In.html".)
    assert "index.html" not in page.url
    message = page.inner_text("#globalMessage")
    assert message.strip() != ""


def test_navbar_reflects_logged_in_state(page, test_user):
    username, password = test_user
    login(page, username, password)

    assert page.is_visible("#logoutBtn")
    assert not page.is_visible("a.login-nav-btn")


def test_logout_confirm_modal_cancel_keeps_session(page, test_user):
    username, password = test_user
    login(page, username, password)

    page.click("#logoutBtn")
    page.wait_for_selector("#logoutConfirmModal.active", timeout=3000)
    page.click("#logoutConfirmCancelBtn")
    page.wait_for_timeout(200)

    assert page.evaluate("window.CyberAuth.loggedIn") is True
    assert not page.is_visible("#logoutConfirmModal.active")


def test_logout_confirmed_clears_session(page, test_user):
    username, password = test_user
    login(page, username, password)

    page.click("#logoutBtn")
    page.wait_for_selector("#logoutConfirmModal.active", timeout=3000)
    page.click("#logoutConfirmConfirmBtn")
    page.wait_for_timeout(800)

    # Lands on the themed logout.html confirmation screen (not index.html --
    # see handleLogout() in scripts/home.js), which doesn't load home.js
    # itself, so window.CyberAuth isn't checkable here; the server-side
    # session state is the authoritative check instead.
    assert page.url.rstrip("/").endswith("logout.html")

    check = page.evaluate(
        "fetch('./backend/check_session.php', {cache:'no-store'}).then(r => r.json())"
    )
    assert check["logged_in"] is False
