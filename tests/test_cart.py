"""Smoke tests for the shopping cart: silent add-to-cart, guest-to-account
merge on login, and DB-backed persistence across logout/login."""

from conftest import BASE_URL, login


def add_first_beat_to_cart(page):
    page.goto(f"{BASE_URL}/shop.php", wait_until="commit")
    page.wait_for_selector(".btn-add-cart", timeout=15000)
    page.locator(".btn-add-cart").first.click()
    page.wait_for_timeout(200)


def test_guest_add_to_cart_is_silent(page, test_beat):
    page.goto(f"{BASE_URL}/shop.php", wait_until="commit")
    page.wait_for_selector(".btn-add-cart", timeout=15000)
    page.locator(".btn-add-cart").first.click()
    page.wait_for_timeout(200)

    # The old per-item auth-gate popup must NOT appear on a plain add-to-cart.
    assert not page.is_visible("#authGateModal.active")
    # A toast confirmation should appear instead.
    assert page.is_visible(".cart-toast.show")

    cart = page.evaluate("window.CyberCart.getCart()")
    assert len(cart) == 1


def test_cart_merges_into_account_on_login(page, test_user, test_beat):
    username, password = test_user

    add_first_beat_to_cart(page)
    guest_cart_before = page.evaluate("window.CyberCart.getCart()")
    assert len(guest_cart_before) == 1

    login(page, username, password)
    page.wait_for_timeout(1000)  # mergeCartOnLogin()'s async DB round trip

    merged_cart = page.evaluate("window.CyberCart.getCart()")
    assert len(merged_cart) == 1, "the guest item should have merged into the new account's cart"

    guest_key_after = page.evaluate("localStorage.getItem('cyberCart_guest')")
    assert guest_key_after is None, "cyberCart_guest should be cleared after a successful merge"


def test_cart_persists_across_logout_and_login(page, test_user, test_beat):
    username, password = test_user

    login(page, username, password)
    add_first_beat_to_cart(page)
    cart_before_logout = page.evaluate("window.CyberCart.getCart()")
    assert len(cart_before_logout) == 1

    page.click("#logoutBtn")
    page.wait_for_selector("#logoutConfirmModal.active", timeout=3000)
    page.click("#logoutConfirmConfirmBtn")
    page.wait_for_timeout(600)

    # localStorage.clear() on logout means the guest-facing cart must be empty now.
    assert page.evaluate("window.CyberCart.getCart()") == []

    # Logging back in as the SAME user must bring the cart back from the DB.
    login(page, username, password)
    page.wait_for_timeout(1000)
    cart_after_relogin = page.evaluate("window.CyberCart.getCart()")
    assert len(cart_after_relogin) == 1


def test_different_accounts_do_not_share_carts(page, test_user, second_test_user, test_beat):
    user_a, password_a = test_user
    user_b, password_b = second_test_user

    login(page, user_a, password_a)
    add_first_beat_to_cart(page)
    assert len(page.evaluate("window.CyberCart.getCart()")) == 1

    page.click("#logoutBtn")
    page.wait_for_selector("#logoutConfirmModal.active", timeout=3000)
    page.click("#logoutConfirmConfirmBtn")
    page.wait_for_timeout(600)

    login(page, user_b, password_b)
    page.wait_for_timeout(1000)
    assert page.evaluate("window.CyberCart.getCart()") == [], "a different account must not see user A's cart"
