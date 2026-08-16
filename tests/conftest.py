"""
Shared fixtures for the Dms-Noose smoke test suite.

These tests hit the REAL local site (BASE_URL below) and the REAL local
database -- there's no separate test environment. Every fixture that
creates data (users, beats) cleans up after itself, so running the suite
never leaves test accounts/products behind in dms_db.

Run with:  python -m pytest tests -v
(see tests/README.md for the one-time setup and more run options)
"""

import subprocess
import time
import pytest

BASE_URL = "http://localhost/Dms-Noose"
PHP_EXE = r"D:\Xaamp\php\php.exe"
CONFIG_PATH = "d:/Xaamp/htdocs/Dms-Noose/backend/config/config.php"
DEFAULT_PASSWORD = "TestPass123!"


def _run_php(code: str) -> str:
    """Runs a snippet of PHP against the real app config/DB connection --
    same pattern used by hand, over and over, throughout the session this
    suite replaces. Raises if the snippet errors, so a fixture failure is
    loud instead of silently leaving stale test data behind."""
    result = subprocess.run(
        [PHP_EXE, "-r", code],
        capture_output=True, text=True, timeout=30,
    )
    if result.returncode != 0:
        raise RuntimeError(f"PHP helper failed:\nSTDOUT: {result.stdout}\nSTDERR: {result.stderr}")
    return result.stdout.strip()


def _unique_name(prefix: str) -> str:
    return f"{prefix}_{int(time.time() * 1000)}"


@pytest.fixture(scope="session")
def base_url():
    return BASE_URL


def create_user(username: str, password: str = DEFAULT_PASSWORD, role: str = "user") -> int:
    """Creates (or replaces) a real, active user row directly in the DB --
    bypasses the email-activation step in newUser.php on purpose, since
    that requires a live Mailtrap inbox to click through."""
    code = f'''
require "{CONFIG_PATH}";
$hash = password_hash("{password}", PASSWORD_BCRYPT);
$conn->prepare("DELETE FROM users WHERE username = :u")->execute([":u" => "{username}"]);
$stmt = $conn->prepare("INSERT INTO users (username, email, password, role, is_active) VALUES (:u, :e, :p, :r, 1)");
$stmt->execute([":u" => "{username}", ":e" => "{username}@example.com", ":p" => $hash, ":r" => "{role}"]);
echo $conn->lastInsertId();
'''
    return int(_run_php(code))


def delete_user(username: str) -> None:
    code = f'''
require "{CONFIG_PATH}";
$conn->prepare("DELETE FROM users WHERE username = :u")->execute([":u" => "{username}"]);
'''
    _run_php(code)


@pytest.fixture
def test_user():
    """A fresh, disposable regular-user account. Yields (username, password)."""
    username = _unique_name("pytest_user")
    create_user(username, DEFAULT_PASSWORD, role="user")
    yield username, DEFAULT_PASSWORD
    delete_user(username)


@pytest.fixture
def second_test_user():
    """A second, independent disposable account -- for tests that need to
    prove one user's data does NOT leak into another's (e.g. cart
    isolation)."""
    username = _unique_name("pytest_user2")
    create_user(username, DEFAULT_PASSWORD, role="user")
    yield username, DEFAULT_PASSWORD
    delete_user(username)


def create_beat(title: str, price: float = 9.99) -> int:
    code = f'''
require "{CONFIG_PATH}";
$stmt = $conn->prepare(
    "INSERT INTO beats (title, producer, genre, bpm, price, cover_image, music_key)
     VALUES (:title, 'pytest', 'test', 120, :price, 'default_cover.jpg', 'C Major')"
);
$stmt->execute([":title" => "{title}", ":price" => {price}]);
echo $conn->lastInsertId();
'''
    return int(_run_php(code))


def delete_beat(beat_id: int) -> None:
    code = f'''
require "{CONFIG_PATH}";
$conn->prepare("DELETE FROM beats WHERE id = :id")->execute([":id" => {beat_id}]);
'''
    _run_php(code)


@pytest.fixture
def test_beat():
    """A fresh, disposable beat product to add to cart in tests, so the
    suite never depends on whatever happens to already be in the shop.
    Yields the beat's id."""
    title = _unique_name("Pytest Beat")
    beat_id = create_beat(title)
    yield beat_id
    delete_beat(beat_id)


def login(page, username: str, password: str):
    """Drives the real Log In.html form -- exercises the actual login
    endpoint/flow, not a shortcut, so these tests catch real regressions
    in it. Leaves `page` on index.html, logged in."""
    page.goto(f"{BASE_URL}/Log In.html")
    # scripts/login-efects.js deliberately wipes the form 150ms after
    # DOMContentLoaded/pageshow (an anti-autofill measure -- see that
    # file). A fast fill()+click() can land inside that window and get
    # cleared out from under it, so wait past it before touching the form.
    page.wait_for_timeout(400)
    page.fill("#username", username)
    page.fill("#password", password)
    page.click("#loginForm button[type=submit], #loginForm button")
    page.wait_for_url("**/index.html", timeout=10000)
    page.wait_for_timeout(300)  # let check_session.php's post-login CyberAuth resolve
