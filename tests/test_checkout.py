"""Smoke tests for the checkout flow: the auth gate is asked once per
order (not once per item), guest checkout is remembered for the rest of
the session, and a logged-in shopper skips the gate entirely."""

from conftest import BASE_URL, login


def add_first_beat_and_open_cart(page):
    page.goto(f"{BASE_URL}/shop.php", wait_until="commit")
    page.wait_for_selector(".btn-add-cart", timeout=15000)
    page.locator(".btn-add-cart").first.click()
    page.wait_for_timeout(200)
    page.click("#cartToggleBtn")
    page.wait_for_timeout(200)


def test_checkout_prompts_guest_once_then_remembers_choice(page, test_beat):
    add_first_beat_and_open_cart(page)

    dialogs = []
    page.on("dialog", lambda d: (dialogs.append(d.message), d.accept()))

    # First click, undecided guest -> gate must appear.
    page.click("#checkoutBtn")
    page.wait_for_timeout(200)
    assert page.is_visible("#authGateModal.active")
    assert dialogs == []  # checkout must NOT have proceeded yet

    # Dismiss without choosing -> nothing happens, cart untouched.
    page.click("#authGateClose")
    page.wait_for_timeout(150)
    assert page.evaluate("sessionStorage.getItem('guestCheckout')") is None
    assert len(page.evaluate("window.CyberCart.getCart()")) == 1

    # Choose "Continue as Guest" -> flag set, checkout proceeds.
    page.click("#checkoutBtn")
    page.wait_for_timeout(200)
    page.click("#authGateGuestBtn")
    page.wait_for_timeout(300)
    assert page.evaluate("sessionStorage.getItem('guestCheckout')") == "true"
    assert len(dialogs) == 1  # the checkout placeholder fired

    # Click checkout AGAIN in the same session -> must go straight through, no gate.
    page.click("#checkoutBtn")
    page.wait_for_timeout(300)
    assert not page.is_visible("#authGateModal.active")
    assert len(dialogs) == 2


def test_checkout_skips_gate_when_logged_in(page, test_user, test_beat):
    username, password = test_user
    login(page, username, password)
    add_first_beat_and_open_cart(page)

    dialogs = []
    page.on("dialog", lambda d: (dialogs.append(d.message), d.accept()))

    page.click("#checkoutBtn")
    page.wait_for_timeout(300)

    assert not page.is_visible("#authGateModal.active")
    assert len(dialogs) == 1
