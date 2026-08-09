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
    <title>CYBER-NET | Manage Playlists</title>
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

        /* PLAYLIST CARDS */
        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
        }

        .playlist-card {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 12px;
            overflow: hidden;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .playlist-card:hover {
            border-color: #16dbf8;
            box-shadow: 0 0 20px rgba(22,219,248,0.15);
        }

        .cover-wrapper {
            position: relative;
            height: 180px;
            overflow: hidden;
        }

        .playlist-cover {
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

        .card-year {
            color: #16dbf8;
            font-size: 11px;
            letter-spacing: 2px;
            margin: 0 0 12px;
        }

        .track-count {
            color: #b7b7d5;
            font-size: 12px;
            margin-bottom: 14px;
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
        .form-group input[type="number"] {
            width: 100%;
            padding: 10px;
            background: #0d0221;
            border: 1px solid rgba(22,219,248,0.4);
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #16dbf8;
        }

        .form-group input[type="file"] {
            color: #b7b7d5;
            font-size: 13px;
        }

        /* TRACKS IN MODAL */
        .tracks-section label {
            color: #c088f1;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 10px;
        }

        .track-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 8px;
            margin-bottom: 4px;
            align-items: center;
        }

        .track-row input[type="text"] {
            padding: 8px;
            background: #0d0221;
            border: 1px solid rgba(192,136,241,0.3);
            color: #fff;
            border-radius: 4px;
            font-size: 13px;
            width: 100%;
            box-sizing: border-box;
        }

        .track-row input[type="text"]:focus {
            outline: none;
            border-color: #c088f1;
        }

        .track-row input[type="file"] {
            color: #b7b7d5;
            font-size: 12px;
            width: 100%;
        }

        .tr-current-audio {
            grid-column: 1 / -1;
            color: #7d7d9c;
            font-size: 11px;
            margin: -2px 0 10px 2px;
        }

        .btn-remove-track {
            background: none;
            border: 1px solid #ff3333;
            color: #ff3333;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.2s;
            white-space: nowrap;
        }

        .btn-remove-track:hover {
            background: #ff3333;
            color: #fff;
        }

        .btn-add-track {
            background: transparent;
            border: 1px solid #c088f1;
            color: #c088f1;
            padding: 7px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            margin-top: 4px;
            transition: 0.2s;
        }

        .btn-add-track:hover {
            background: #c088f1;
            color: #03001e;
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
            <h2>⚡ MANAGE PLAYLISTS</h2>
            <a href="new_playlist.php" class="btn-new">+ NEW PLAYLIST</a>
        </div>
        <div id="playlistGrid" class="playlist-grid">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <button class="modal-close" id="closeEditModal">&times;</button>
            <h3>✏️ EDIT PLAYLIST</h3>

            <input type="hidden" id="editAlbumId">

            <div class="form-group">
                <label>TITLE</label>
                <input type="text" id="editTitle">
            </div>
            <div class="form-group">
                <label>RELEASE YEAR</label>
                <input type="number" id="editYear">
            </div>
            <div class="form-group">
                <label>COVER IMAGE (αφήστε κενό για να κρατήσετε την υπάρχουσα)</label>
                <input type="file" id="editCover" accept="image/*">
            </div>

            <div class="tracks-section">
                <label>TRACKS</label>
                <div id="editTrackList"></div>
                <button class="btn-add-track" id="addEditTrack">+ Add Track</button>
            </div>

            <button class="btn-save" id="saveEditBtn">SAVE CHANGES</button>
            <div id="modalMsg"></div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="modal-overlay" id="deleteModal">
        <div class="confirm-modal">
            <h3>⚠ DELETE PLAYLIST</h3>
            <p id="deleteModalText">Are you sure you want to delete this playlist? This action cannot be undone.</p>
            <div class="confirm-actions">
                <button class="btn-cancel" id="cancelDelete">Cancel</button>
                <button class="btn-confirm-delete" id="confirmDelete">DELETE</button>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let albums = [];
        let deleteTargetId = null;

        // ── LOAD PLAYLISTS ──────────────────────────────────────────
        async function loadPlaylists() {
            const grid = document.getElementById('playlistGrid');
            try {
                const res = await fetch('./backend/get_library.php', { cache: 'no-store' });
                const data = await res.json();
                albums = data.albums || [];

                if (!albums.length) {
                    grid.innerHTML = '<div class="empty-state">No playlists yet. Create one!</div>';
                    return;
                }

                grid.innerHTML = albums.map(album => {
                    const cover = album.cover_image && album.cover_image !== 'default_cover.jpg'
                        ? `uploads/covers/${esc(album.cover_image)}`
                        : 'assets/images/default_cover.jpg';
                    const trackCount = (album.tracks || []).length;
                    return `
                        <div class="playlist-card">
                            <div class="cover-wrapper">
                                <img class="playlist-cover" src="${cover}" alt="${esc(album.title)}"
                                     onerror="this.src='assets/images/default_cover.jpg'">
                                <div class="cover-overlay"></div>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title">${esc(album.title)}</h3>
                                <p class="card-year">${esc(String(album.release_year))}</p>
                                <p class="track-count">${trackCount} track${trackCount !== 1 ? 's' : ''}</p>
                                <div class="card-actions">
                                    <button class="btn-edit" onclick="openEdit(${album.id})">✏ Edit</button>
                                    <button class="btn-delete" onclick="openDelete(${album.id}, '${esc(album.title)}')">✕ Delete</button>
                                </div>
                            </div>
                        </div>`;
                }).join('');
            } catch (e) {
                grid.innerHTML = '<div class="empty-state">Error loading playlists.</div>';
            }
        }

        // ── EDIT MODAL ──────────────────────────────────────────────
        function openEdit(albumId) {
            const album = albums.find(a => a.id === albumId);
            if (!album) return;

            document.getElementById('editAlbumId').value = albumId;
            document.getElementById('editTitle').value = album.title;
            document.getElementById('editYear').value = album.release_year;
            document.getElementById('editCover').value = '';
            document.getElementById('modalMsg').textContent = '';

            // Build track rows
            const trackList = document.getElementById('editTrackList');
            trackList.innerHTML = (album.tracks || []).map((t, i) => buildTrackRow(i, t.title, t.artist, t.audio_file)).join('');

            document.getElementById('editModal').classList.add('active');
        }

        function buildTrackRow(index, title = '', artist = '', audioFile = '') {
            return `
                <div class="track-row" data-index="${index}" data-audio="${esc(audioFile)}">
                    <input type="text" placeholder="Track title" value="${esc(title)}" class="tr-title">
                    <input type="text" placeholder="Artist" value="${esc(artist)}" class="tr-artist">
                    <input type="file" accept="audio/*" class="tr-audio" title="Upload / replace track audio file">
                    <button class="btn-remove-track" onclick="removeTrackRow(this)">✕</button>
                </div>
                ${audioFile ? `<div class="tr-current-audio">🎧 Current file: ${esc(audioFile)}</div>` : ''}`;
        }

        function removeTrackRow(btn) {
            btn.closest('.track-row').remove();
        }

        document.getElementById('addEditTrack').addEventListener('click', () => {
            const trackList = document.getElementById('editTrackList');
            const index = trackList.querySelectorAll('.track-row').length;
            trackList.insertAdjacentHTML('beforeend', buildTrackRow(index));
        });

        document.getElementById('closeEditModal').addEventListener('click', () => {
            document.getElementById('editModal').classList.remove('active');
        });

        // ── SAVE EDIT ───────────────────────────────────────────────
        document.getElementById('saveEditBtn').addEventListener('click', async () => {
            const msgDiv = document.getElementById('modalMsg');
            const albumId = document.getElementById('editAlbumId').value;
            const title = document.getElementById('editTitle').value.trim();
            const year = document.getElementById('editYear').value;
            const coverFile = document.getElementById('editCover').files[0];

            if (!title) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Title is required.';
                return;
            }

            const formData = new FormData();
            formData.append('album_id', albumId);
            formData.append('title', title);
            formData.append('release_year', year);
            if (coverFile) formData.append('cover', coverFile);

            // Collect tracks + any newly uploaded track audio files
            const rows = document.getElementById('editTrackList').querySelectorAll('.track-row');
            const tracks = [];
            let fileIndex = 0;
            rows.forEach(row => {
                const t = row.querySelector('.tr-title').value.trim();
                const a = row.querySelector('.tr-artist').value.trim();
                if (!t) return;
                const existingAudio = row.dataset.audio || '';
                const audioInput = row.querySelector('.tr-audio');
                const audioFile = audioInput && audioInput.files[0];
                tracks.push({ title: t, artist: a, audio_file: existingAudio });
                if (audioFile) formData.append(`track_files[${fileIndex}]`, audioFile);
                fileIndex++;
            });
            formData.append('tracks', JSON.stringify(tracks));

            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = 'Saving...';

            try {
                const res = await fetch('./backend/update_album.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = 'Saved successfully!';
                    setTimeout(() => {
                        document.getElementById('editModal').classList.remove('active');
                        loadPlaylists();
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
        function openDelete(albumId, title) {
            deleteTargetId = albumId;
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
                const res = await fetch('./backend/delete_album.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ album_id: deleteTargetId })
                });
                const data = await res.json();
                document.getElementById('deleteModal').classList.remove('active');
                deleteTargetId = null;
                if (data.success) loadPlaylists();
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

        loadPlaylists();
    </script>
</body>
</html>