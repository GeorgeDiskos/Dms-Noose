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
    <title>CYBER-NET | New Beat</title>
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
<body data-protected="true">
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
                    <select id="genre" name="genre" required>
                        <option value="">— Select genre —</option>
                        <option value="8Bit Chiptune">8Bit Chiptune</option>
                        <option value="Acid">Acid</option>
                        <option value="Acoustic">Acoustic</option>
                        <option value="Afrobeat">Afrobeat</option>
                        <option value="Ambient">Ambient</option>
                        <option value="Big Room">Big Room</option>
                        <option value="Blues">Blues</option>
                        <option value="Boom Bap">Boom Bap</option>
                        <option value="Breakbeat">Breakbeat</option>
                        <option value="Chill Out">Chill Out</option>
                        <option value="Cinematic">Cinematic</option>
                        <option value="Classical">Classical</option>
                        <option value="Comedy">Comedy</option>
                        <option value="Country">Country</option>
                        <option value="Crunk">Crunk</option>
                        <option value="Dance">Dance</option>
                        <option value="Dancehall">Dancehall</option>
                        <option value="Deep House">Deep House</option>
                        <option value="Dirty">Dirty</option>
                        <option value="Disco">Disco</option>
                        <option value="Drum And Bass">Drum And Bass</option>
                        <option value="Dub">Dub</option>
                        <option value="Dubstep">Dubstep</option>
                        <option value="EDM">EDM</option>
                        <option value="Electro">Electro</option>
                        <option value="Electronic">Electronic</option>
                        <option value="Ethnic">Ethnic</option>
                        <option value="Folk">Folk</option>
                        <option value="Funk">Funk</option>
                        <option value="Fusion">Fusion</option>
                        <option value="Garage">Garage</option>
                        <option value="Glitch">Glitch</option>
                        <option value="Grime">Grime</option>
                        <option value="Grunge">Grunge</option>
                        <option value="Hardcore">Hardcore</option>
                        <option value="Hardstyle">Hardstyle</option>
                        <option value="Heavy Metal">Heavy Metal</option>
                        <option value="Hip Hop">Hip Hop</option>
                        <option value="House">House</option>
                        <option value="Indie">Indie</option>
                        <option value="Industrial">Industrial</option>
                        <option value="Jazz">Jazz</option>
                        <option value="Jungle">Jungle</option>
                        <option value="Latin">Latin</option>
                        <option value="Lo-Fi">Lo-Fi</option>
                        <option value="Math Rock">Math Rock</option>
                        <option value="Moombahton">Moombahton</option>
                        <option value="Orchestral">Orchestral</option>
                        <option value="Phonk">Phonk</option>
                        <option value="Pop">Pop</option>
                        <option value="Psychedelic">Psychedelic</option>
                        <option value="Punk">Punk</option>
                        <option value="Rap">Rap</option>
                        <option value="Rave">Rave</option>
                        <option value="Reggae">Reggae</option>
                        <option value="Reggaeton">Reggaeton</option>
                        <option value="Religious">Religious</option>
                        <option value="RnB">RnB</option>
                        <option value="Rock">Rock</option>
                        <option value="Samba">Samba</option>
                        <option value="Ska">Ska</option>
                        <option value="Soul">Soul</option>
                        <option value="Spoken Word">Spoken Word</option>
                        <option value="Techno">Techno</option>
                        <option value="Trance">Trance</option>
                        <option value="Trap">Trap</option>
                        <option value="Trip Hop">Trip Hop</option>
                        <option value="UK Drill">UK Drill</option>
                        <option value="Vaporwave">Vaporwave</option>
                        <option value="Weird">Weird</option>
                    </select>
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

    <script src="scripts/home.js?v=21"></script>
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
