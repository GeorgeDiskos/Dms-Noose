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
require_once __DIR__ . '/backend/csrf.php';
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
    <title>CYBER-NET | New Playlist</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
        }

        .page-container {
            max-width: 680px;
            margin: 40px auto;
            padding: 25px;
            background: rgba(13, 2, 33, 0.95);
            border: 1px solid #16dbf8;
            box-shadow: 0 0 24px rgba(22, 219, 248, 0.2);
            border-radius: 10px;
        }

        .page-container h2 {
            color: #16dbf8;
            text-align: center;
            margin-bottom: 8px;
        }

        .page-description {
            text-align: center;
            color: #b7b7d5;
            margin-bottom: 24px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #ff3333;
            text-decoration: none;
            font-weight: bold;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #16dbf8;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 11px;
            background: #0d0221;
            border: 1px solid #16dbf8;
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #ff3333;
            color: #fff;
            border: none;
            font-weight: bold;
            font-size: 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #cc0000;
            box-shadow: 0 0 12px #ff3333;
        }

        .track-entry {
            display: grid;
            grid-template-columns: 2fr 1fr 160px;
            gap: 10px;
            margin-bottom: 10px;
        }

        .track-entry input {
            width: 100%;
        }

        .track-entry input[type="file"] {
            padding: 6px;
            color: #fff;
        }

        .add-track-btn {
            margin-top: 8px;
            background: transparent;
            border: 1px solid #16dbf8;
            color: #16dbf8;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }

        #msg {
            margin-top: 16px;
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body data-protected="true">
    <div id="global-navbar"></div>

    <div class="page-container">
        <a href="admin_dashboard.php" class="back-link">← Back to Admin Portal</a>
        <h2>🎵 Create New Playlist</h2>
        <p class="page-description">Add a new album or playlist entry from a dedicated administration page.</p>

        <form id="createAlbumForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Playlist Title:</label>
                <input type="text" id="title" name="title" required placeholder="e.g. Cyberpunk Hits Vol.1">
            </div>

            <div class="form-group">
                <label for="release_year">Release Year:</label>
                <input type="number" id="release_year" name="release_year" value="2026">
            </div>

            <div class="form-group">
                <label for="cover">Cover Image (Optional):</label>
                <input type="file" id="cover" name="cover" accept="image/*">
            </div>

            <div class="form-group">
                <label>Tracks</label>
                <div id="trackFields">
                    <div class="track-entry">
                        <input type="text" name="tracks[0][title]" placeholder="Track title">
                        <input type="text" name="tracks[0][artist]" placeholder="Artist">
                        <input type="file" name="track_files[0]" accept="audio/*">
                    </div>
                </div>
                <button type="button" class="add-track-btn" id="addTrackBtn">+ Add another track</button>
            </div>

            <button type="submit" class="btn-submit">Create Playlist</button>
        </form>

        <div id="msg"></div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let trackIndex = 1;

        function buildTrackRow(index) {
            return `
                <div class="track-entry">
                    <input type="text" name="tracks[${index}][title]" placeholder="Track title">
                    <input type="text" name="tracks[${index}][artist]" placeholder="Artist">
                    <input type="file" name="track_files[${index}]" accept="audio/*">
                </div>
            `;
        }

        document.getElementById('addTrackBtn').addEventListener('click', function() {
            const container = document.getElementById('trackFields');
            container.insertAdjacentHTML('beforeend', buildTrackRow(trackIndex));
            trackIndex += 1;
        });

        document.getElementById('createAlbumForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const msgDiv = document.getElementById('msg');

            fetch('./backend/create_album.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = data.message;
                    this.reset();
                    document.getElementById('trackFields').innerHTML = buildTrackRow(0);
                    trackIndex = 1;
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message;
                }
            })
            .catch(() => {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'An error occurred while creating the playlist.';
            });
        });
    </script>
</body>
</html>
