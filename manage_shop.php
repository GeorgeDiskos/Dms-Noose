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
    <title>CYBER-NET | Manage Shop</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .page-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 24px;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .page-header h2 {
            color: #ff3333;
            font-size: 1.6rem;
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(255,51,51,0.4);
            margin: 0;
        }

        .btn-new {
            background: #16dbf8;
            color: #03001e;
            border: none;
            padding: 10px 22px;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 1px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-new:hover {
            background: #0bb8d4;
            box-shadow: 0 0 14px rgba(22,219,248,0.4);
        }

        /* BEAT CARDS */
        .beat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
        }

        .beat-card {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 12px;
            overflow: hidden;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .beat-card:hover {
            border-color: #16dbf8;
            box-shadow: 0 0 20px rgba(22,219,248,0.15);
        }

        .cover-wrapper {
            position: relative;
            height: 180px;
            overflow: hidden;
        }

        .beat-cover {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .cover-overlay {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 50%;
            background: linear-gradient(to top, rgba(3,0,30,1), transparent);
        }

        .price-tag {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(3,0,30,0.85);
            border: 1px solid #16dbf8;
            color: #16dbf8;
            font-weight: 700;
            font-size: 13px;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .card-body {
            padding: 16px;
        }

        .card-title {
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 4px;
        }

        .card-meta {
            color: #c088f1;
            font-size: 11px;
            letter-spacing: 1px;
            margin: 0 0 14px;
        }

        .card-actions {
            display: flex;
            gap: 10px;
        }

        .btn-edit {
            flex: 1;
            padding: 9px;
            background: transparent;
            border: 1px solid #16dbf8;
            color: #16dbf8;
            font-weight: 700;
            font-size: 13px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-edit:hover {
            background: #16dbf8;
            color: #03001e;
        }

        .btn-delete {
            flex: 1;
            padding: 9px;
            background: transparent;
            border: 1px solid #ff3333;
            color: #ff3333;
            font-weight: 700;
            font-size: 13px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-delete:hover {
            background: #ff3333;
            color: #fff;
        }

        .empty-state {
            text-align: center;
            color: #b7b7d5;
            padding: 60px 0;
            grid-column: 1 / -1;
        }

        /* MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: #0a0118;
            border: 1px solid #16dbf8;
            border-radius: 12px;
            padding: 28px;
            width: 100%;
            max-width: 580px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 0 40px rgba(22,219,248,0.2);
            position: relative;
        }

        .modal h3 {
            color: #16dbf8;
            margin: 0 0 20px;
            letter-spacing: 2px;
        }

        .modal-close {
            position: absolute;
            top: 16px; right: 20px;
            background: none;
            border: none;
            color: #ff3333;
            font-size: 22px;
            cursor: pointer;
            line-height: 1;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            color: #16dbf8;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select {
            width: 100%;
            padding: 10px;
            background: #0d0221;
            border: 1px solid rgba(22,219,248,0.4);
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #16dbf8;
        }

        .form-group input[type="file"] {
            color: #b7b7d5;
            font-size: 13px;
        }

        .current-audio {
            color: #7d7d9c;
            font-size: 11px;
            margin-top: 4px;
        }

        .btn-save {
            width: 100%;
            margin-top: 20px;
            padding: 12px;
            background: #16dbf8;
            color: #03001e;
            border: none;
            font-weight: 700;
            font-size: 15px;
            border-radius: 4px;
            cursor: pointer;
            letter-spacing: 1px;
            transition: 0.2s;
        }

        .btn-save:hover {
            background: #0bb8d4;
            box-shadow: 0 0 14px rgba(22,219,248,0.4);
        }

        #modalMsg {
            margin-top: 12px;
            text-align: center;
            font-size: 13px;
            font-weight: 700;
        }

        /* CONFIRM DELETE MODAL */
        .confirm-modal {
            background: #0a0118;
            border: 1px solid #ff3333;
            border-radius: 12px;
            padding: 32px;
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 0 40px rgba(255,51,51,0.2);
        }

        .confirm-modal h3 {
            color: #ff3333;
            margin: 0 0 10px;
        }

        .confirm-modal p {
            color: #b7b7d5;
            margin: 0 0 24px;
            font-size: 14px;
        }

        .confirm-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .btn-cancel {
            padding: 10px 24px;
            background: transparent;
            border: 1px solid #16dbf8;
            color: #16dbf8;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 700;
            transition: 0.2s;
        }

        .btn-cancel:hover { background: #16dbf8; color: #03001e; }

        .btn-confirm-delete {
            padding: 10px 24px;
            background: #ff3333;
            border: none;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 700;
            transition: 0.2s;
        }

        .btn-confirm-delete:hover { background: #cc0000; }
    </style>
</head>
<body data-protected="true">
    <div id="global-navbar"></div>

    <div class="page-container">
        <div class="page-header">
            <h2>🛒 MANAGE SHOP</h2>
            <a href="new_beat.php" class="btn-new">+ NEW BEAT</a>
        </div>
        <div id="beatGrid" class="beat-grid">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <button class="modal-close" id="closeEditModal">&times;</button>
            <h3>✏️ EDIT BEAT</h3>

            <input type="hidden" id="editBeatId">

            <div class="form-group">
                <label>TITLE</label>
                <input type="text" id="editTitle">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>PRODUCER</label>
                    <input type="text" id="editProducer">
                </div>
                <div class="form-group">
                    <label>PRICE (€)</label>
                    <input type="number" id="editPrice" min="0" step="0.01">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>GENRE</label>
                    <select id="editGenre">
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
                    <label>BPM</label>
                    <input type="number" id="editBpm" min="0">
                </div>
            </div>

            <div class="form-group">
                <label>KEY</label>
                <select id="editKey">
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
                <label>COVER IMAGE (αφήστε κενό για να κρατήσετε την υπάρχουσα)</label>
                <input type="file" id="editCover" accept="image/*">
            </div>

            <div class="form-group">
                <label>PREVIEW FILE (αφήστε κενό για να κρατήσετε το υπάρχον)</label>
                <input type="file" id="editPreview" accept="audio/*">
                <div class="current-audio" id="editCurrentPreview"></div>
            </div>

            <div class="form-group">
                <label>FULL BEAT FILE (αφήστε κενό για να κρατήσετε το υπάρχον)</label>
                <input type="file" id="editAudio" accept="audio/*">
                <div class="current-audio" id="editCurrentAudio"></div>
            </div>

            <button class="btn-save" id="saveEditBtn">SAVE CHANGES</button>
            <div id="modalMsg"></div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="modal-overlay" id="deleteModal">
        <div class="confirm-modal">
            <h3>⚠ DELETE BEAT</h3>
            <p id="deleteModalText">Are you sure you want to delete this beat? This action cannot be undone.</p>
            <div class="confirm-actions">
                <button class="btn-cancel" id="cancelDelete">Cancel</button>
                <button class="btn-confirm-delete" id="confirmDelete">DELETE</button>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let beats = [];
        let deleteTargetId = null;

        // ── LOAD BEATS ──────────────────────────────────────────────
        async function loadBeats() {
            const grid = document.getElementById('beatGrid');
            try {
                const res = await fetch('./backend/get_beats.php', { cache: 'no-store' });
                const data = await res.json();
                beats = data.beats || [];

                if (!beats.length) {
                    grid.innerHTML = '<div class="empty-state">No beats yet. Add one!</div>';
                    return;
                }

                grid.innerHTML = beats.map(beat => {
                    const cover = beat.cover_image && beat.cover_image !== 'default_cover.jpg'
                        ? `uploads/covers/${esc(beat.cover_image)}`
                        : 'assets/images/default_cover.jpg';
                    const meta = [beat.producer, beat.genre, beat.bpm ? `${beat.bpm} BPM` : null, beat.music_key]
                        .filter(Boolean).map(esc).join(' • ');
                    return `
                        <div class="beat-card">
                            <div class="cover-wrapper">
                                <img class="beat-cover" src="${cover}" alt="${esc(beat.title)}"
                                     onerror="this.src='assets/images/default_cover.jpg'">
                                <div class="cover-overlay"></div>
                                <div class="price-tag">€${Number(beat.price).toFixed(2)}</div>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">${esc(beat.title)}</h3>
                                <p class="card-meta">${meta || '—'}</p>
                                <div class="card-actions">
                                    <button class="btn-edit" onclick="openEdit(${beat.id})">✏ Edit</button>
                                    <button class="btn-delete" onclick="openDelete(${beat.id}, '${esc(beat.title)}')">✕ Delete</button>
                                </div>
                            </div>
                        </div>`;
                }).join('');
            } catch (e) {
                grid.innerHTML = '<div class="empty-state">Error loading beats.</div>';
            }
        }

        // ── EDIT MODAL ──────────────────────────────────────────────
        function openEdit(beatId) {
            const beat = beats.find(b => b.id === beatId);
            if (!beat) return;

            document.getElementById('editBeatId').value = beatId;
            document.getElementById('editTitle').value = beat.title;
            document.getElementById('editProducer').value = beat.producer || '';
            document.getElementById('editPrice').value = beat.price;
            document.getElementById('editGenre').value = beat.genre || '';
            document.getElementById('editBpm').value = beat.bpm || '';
            document.getElementById('editKey').value = beat.music_key || '';
            document.getElementById('editCover').value = '';
            document.getElementById('editPreview').value = '';
            document.getElementById('editAudio').value = '';
            document.getElementById('editCurrentPreview').textContent = beat.preview_file
                ? `🎧 Current file: ${beat.preview_file}` : 'No preview file uploaded yet.';
            document.getElementById('editCurrentAudio').textContent = beat.audio_file
                ? `🎧 Current file: ${beat.audio_file}` : 'No audio file uploaded yet.';
            document.getElementById('modalMsg').textContent = '';

            document.getElementById('editModal').classList.add('active');
        }

        document.getElementById('closeEditModal').addEventListener('click', () => {
            document.getElementById('editModal').classList.remove('active');
        });

        // ── SAVE EDIT ───────────────────────────────────────────────
        document.getElementById('saveEditBtn').addEventListener('click', async () => {
            const msgDiv = document.getElementById('modalMsg');
            const beatId = document.getElementById('editBeatId').value;
            const title = document.getElementById('editTitle').value.trim();
            const price = document.getElementById('editPrice').value;

            if (!title) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Title is required.';
                return;
            }

            const formData = new FormData();
            formData.append('beat_id', beatId);
            formData.append('title', title);
            formData.append('producer', document.getElementById('editProducer').value.trim());
            formData.append('price', price);
            formData.append('genre', document.getElementById('editGenre').value.trim());
            formData.append('bpm', document.getElementById('editBpm').value);
            formData.append('music_key', document.getElementById('editKey').value);

            const coverFile = document.getElementById('editCover').files[0];
            if (coverFile) formData.append('cover', coverFile);

            const previewFile = document.getElementById('editPreview').files[0];
            if (previewFile) formData.append('preview', previewFile);

            const audioFile = document.getElementById('editAudio').files[0];
            if (audioFile) formData.append('audio', audioFile);

            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = 'Saving...';

            try {
                const res = await fetch('./backend/update_beat.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = 'Saved successfully!';
                    setTimeout(() => {
                        document.getElementById('editModal').classList.remove('active');
                        loadBeats();
                    }, 900);
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message || 'Error saving.';
                }
            } catch (e) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Connection error.';
            }
        });

        // ── DELETE MODAL ────────────────────────────────────────────
        function openDelete(beatId, title) {
            deleteTargetId = beatId;
            document.getElementById('deleteModalText').textContent =
                `Delete "${title}"? This action cannot be undone.`;
            document.getElementById('deleteModal').classList.add('active');
        }

        document.getElementById('cancelDelete').addEventListener('click', () => {
            document.getElementById('deleteModal').classList.remove('active');
            deleteTargetId = null;
        });

        document.getElementById('confirmDelete').addEventListener('click', async () => {
            if (!deleteTargetId) return;
            try {
                const res = await fetch('./backend/delete_beat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ beat_id: deleteTargetId })
                });
                const data = await res.json();
                document.getElementById('deleteModal').classList.remove('active');
                deleteTargetId = null;
                if (data.success) loadBeats();
                else alert('Error: ' + data.message);
            } catch (e) {
                alert('Connection error.');
            }
        });

        // Close modals on overlay click
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });

        function esc(value) {
            return String(value || '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        loadBeats();
    </script>
</body>
</html>
