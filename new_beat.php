<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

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
    <title>CYBER-NET | New Beat</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=11">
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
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

        .form-group input,
        .form-group select {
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

        #msg {
            margin-top: 16px;
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="page-container">
        <a href="admin_dashboard.php" class="back-link">← Back to Admin Portal</a>
        <h2>🛒 Add New Beat</h2>
        <p class="page-description">List a new beat for sale in the shop.</p>

        <form id="createBeatForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Beat Title:</label>
                <input type="text" id="title" name="title" required placeholder="e.g. Neon Drift">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="producer">Producer:</label>
                    <input type="text" id="producer" name="producer" placeholder="e.g. DJ Nova" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (€):</label>
                    <input type="number" id="price" name="price" min="0" step="0.01" value="0" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="genre">Genre:</label>
                    <input type="text" id="genre" name="genre" placeholder="e.g. Trap" required>
                </div>
                <div class="form-group">
                    <label for="bpm">BPM:</label>
                    <input type="number" id="bpm" name="bpm" min="0" placeholder="e.g. 140" required>
                </div>
            </div>

            <div class="form-group">
                <label for="music_key">Key:</label>
                <select id="music_key" name="music_key" required>
                    <option value="">— Select key —</option>
                    <option value="C Major">C Major</option>
                    <option value="C Minor">C Minor</option>
                    <option value="C# Major">C# Major</option>
                    <option value="C# Minor">C# Minor</option>
                    <option value="Db Major">Db Major</option>
                    <option value="Db Minor">Db Minor</option>
                    <option value="D Major">D Major</option>
                    <option value="D Minor">D Minor</option>
                    <option value="D# Major">D# Major</option>
                    <option value="D# Minor">D# Minor</option>
                    <option value="Eb Major">Eb Major</option>
                    <option value="Eb Minor">Eb Minor</option>
                    <option value="E Major">E Major</option>
                    <option value="E Minor">E Minor</option>
                    <option value="F Major">F Major</option>
                    <option value="F Minor">F Minor</option>
                    <option value="F# Major">F# Major</option>
                    <option value="F# Minor">F# Minor</option>
                    <option value="Gb Major">Gb Major</option>
                    <option value="Gb Minor">Gb Minor</option>
                    <option value="G Major">G Major</option>
                    <option value="G Minor">G Minor</option>
                    <option value="G# Major">G# Major</option>
                    <option value="G# Minor">G# Minor</option>
                    <option value="Ab Major">Ab Major</option>
                    <option value="Ab Minor">Ab Minor</option>
                    <option value="A Major">A Major</option>
                    <option value="A Minor">A Minor</option>
                    <option value="A# Major">A# Major</option>
                    <option value="A# Minor">A# Minor</option>
                    <option value="Bb Major">Bb Major</option>
                    <option value="Bb Minor">Bb Minor</option>
                    <option value="B Major">B Major</option>
                    <option value="B Minor">B Minor</option>
                </select>
            </div>

            <div class="form-group">
                <label for="cover">Cover Image:</label>
                <input type="file" id="cover" name="cover" accept="image/*" required>
            </div>

            <div class="form-group">
                <label for="preview">Preview File (what customers can listen to):</label>
                <input type="file" id="preview" name="preview" accept="audio/*" required>
            </div>

            <div class="form-group">
                <label for="audio">Full Beat File (delivered after purchase):</label>
                <input type="file" id="audio" name="audio" accept="audio/*" required>
            </div>

            <button type="submit" class="btn-submit">Add Beat to Shop</button>
        </form>

        <div id="msg"></div>
    </div>

    <script src="scripts/home.js?v=11"></script>
    <script>
        document.getElementById('createBeatForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const msgDiv = document.getElementById('msg');

            fetch('./backend/create_beat.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = data.message;
                    this.reset();
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message;
                }
            })
            .catch(() => {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'An error occurred while adding the beat.';
            });
        });
    </script>
</body>
</html>
