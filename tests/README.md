# Smoke tests

Basic regression coverage for the flows most likely to break silently:
login/logout, cart (silent add-to-cart, guest→account merge, DB
persistence across logout), and checkout (the once-per-order auth gate).

These run against the **real local site** (`http://localhost/Dms-Noose`)
and the **real local database** — there's no separate test environment.
Every test that creates data (users, beats) cleans up after itself via
fixtures in `conftest.py`, so a full run never leaves anything behind in
`dms_db`.

## One-time setup

```
python -m pip install -r tests/requirements.txt
python -m playwright install chromium
```

## Prerequisites to run

- XAMPP Apache + MySQL running, site reachable at `http://localhost/Dms-Noose`.
- At least one product isn't required — the beat/user fixtures create
  and delete their own test data.

## Running

```
python -m pytest tests               # full suite
python -m pytest tests -k cart       # just the cart tests
python -m pytest tests --headed      # watch it click through the site
```

## Adding a new smoke test

Reuse the fixtures in `conftest.py` (`test_user`, `second_test_user`,
`test_beat`, the `login()` helper) rather than hardcoding credentials or
reusing whatever happens to already be in the dev database — that's what
keeps the suite safe to run repeatedly without manual cleanup.
