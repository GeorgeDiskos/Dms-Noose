<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

require_once __DIR__ . '/backend/session_guard.php';
// See backend/session_guard.php -- wipes an idle/expired session
// server-side BEFORE the role check below ever reads it, so a stale
// session restored by the browser's own cookie jar can't render this
// admin page.
session_is_expired_and_destroy();

$role = strtolower($_SESSION['role'] ?? 'user');
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $role !== 'admin') {
    header("Location: index.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBER-NET | Admin Portal</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
        }

        .admin-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 30px;
            background: rgba(13, 2, 33, 0.95);
            border: 1px solid #ff3333;
            box-shadow: 0 0 24px rgba(255, 51, 51, 0.25);
            border-radius: 10px;
        }

        .admin-container h2 {
            color: #ff3333;
            text-shadow: 0 0 8px #ff3333;
            margin-bottom: 10px;
            text-align: center;
        }

        .admin-container p {
            text-align: center;
            color: #b7b7d5;
            margin-bottom: 28px;
        }

        .portal-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .portal-card {
            display: block;
            padding: 20px;
            background: rgba(255,255,255,0.04);
            border: 1px solid #16dbf8;
            border-radius: 8px;
            color: #fff;
            text-decoration: none;
            transition: 0.3s ease;
        }

        .portal-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0 16px rgba(22, 219, 248, 0.2);
        }

        .portal-card h3 {
            margin: 0 0 8px;
            color: #16dbf8;
        }

        .portal-card p {
            margin: 0;
            text-align: left;
            color: #d9d9f0;
            font-size: 14px;
        }
    </style>
</head>
<body data-protected="true">
    <div id="global-navbar"></div>

    <div class="admin-container">
        <h2>⚡ Administration Portal</h2>
        <p>Select an area to manage the site.</p>

        <div class="portal-grid">
            <a href="new_playlist.php" class="portal-card">
                <h3>🎵 New Playlist</h3>
                <p>Create a new album or playlist entry.</p>
            </a>

            <a href="manage_playlists.php" class="portal-card">
                <h3>✏️ Edit Playlists</h3>
                <p>Edit or delete existing albums and playlists.</p>
            </a>

            <a href="manage_shop.php" class="portal-card">
                <h3>🛒 Manage Shop</h3>
                <p>Add, edit or remove beats sold in the shop.</p>
            </a>

            <a href="manage_warehouse.php" class="portal-card">
                <h3>📦 Warehouse Stock</h3>
                <p>Track products and stock levels before listing them for sale.</p>
            </a>

            <a href="manage_merch.php" class="portal-card">
                <h3>👕 Manage Merch</h3>
                <p>List warehouse products in the shop, edit price/description.</p>
            </a>

            <a href="manage_bookings.php" class="portal-card">
                <h3>🎙 Manage Bookings</h3>
                <p>Confirm, cancel or delete studio booking requests.</p>
            </a>

            <a href="manage_hero.php" class="portal-card">
                <h3>🖼 Homepage Content</h3>
                <p>Edit the hero split panel and the four feature cards on the homepage.</p>
            </a>

            <a href="index.html" class="portal-card">
                <h3>🏠 Site Home</h3>
                <p>Return to the public site.</p>
            </a>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
</body>
</html>