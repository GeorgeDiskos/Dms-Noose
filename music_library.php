<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBER-NET | Music Library</title>
    <link rel="stylesheet" href="styles/homeStyle.css">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            font-family: Arial, sans-serif;
        }

        .library-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 24px;
        }

        .library-title {
            color: #16dbf8;
            text-align: center;
            margin-bottom: 8px;
        }

        .library-subtitle {
            text-align: center;
            color: #b7b7d5;
            margin-bottom: 28px;
        }

        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .playlist-card {
            background: rgba(13,2,33,0.95);
            border: 1px solid #16dbf8;
            border-radius: 10px;
            padding: 16px;
            box-shadow: 0 0 16px rgba(22, 219, 248, 0.15);
        }

        .playlist-cover {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 12px;
            background: #111;
        }

        .playlist-card h3 {
            color: #ff3333;
            margin: 0 0 6px;
        }

        .playlist-card p {
            color: #cfd5ff;
            margin: 0 0 10px;
        }

        .track-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .track-list li {
            padding: 6px 0;
            border-top: 1px solid rgba(255,255,255,0.08);
            color: #f5f5f5;
        }

        .empty-state {
            text-align: center;
            color: #b7b7d5;
            padding: 30px 0;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="library-container">
        <h2 class="library-title">🎵 Music Library</h2>
        <p class="library-subtitle">Browse playlists created by the admin team.</p>
        <div id="libraryContent" class="playlist-grid"></div>
    </div>

    <script src="scripts/home.js"></script>
    <script>
        async function loadLibrary() {
            const container = document.getElementById('libraryContent');
            try {
                const response = await fetch('./backend/get_library.php');
                const data = await response.json();

                if (!data.success || !Array.isArray(data.albums)) {
                    container.innerHTML = '<div class="empty-state">No playlists available yet.</div>';
                    return;
                }

                if (data.albums.length === 0) {
                    container.innerHTML = '<div class="empty-state">No playlists available yet.</div>';
                    return;
                }

                container.innerHTML = data.albums.map(album => {
                    const cover = album.cover_image ? `uploads/covers/${album.cover_image}` : 'assets/images/default_cover.jpg';
                    const trackMarkup = (album.tracks || []).map(track => {
                        const audioPlayer = track.audio_file
                            ? `<audio controls preload="none" style="width:100%;margin-top:6px;"><source src="uploads/tracks/${escapeHtml(track.audio_file)}" type="audio/mpeg"></audio>`
                            : '';

                        return `<li>${escapeHtml(track.title)}${track.artist ? ' — ' + escapeHtml(track.artist) : ''}${track.duration ? ' · ' + escapeHtml(track.duration) : ''}${audioPlayer}</li>`;
                    }).join('');
                    return `
                        <div class="playlist-card">
                            <img class="playlist-cover" src="${cover}" alt="${escapeHtml(album.title)}">
                            <h3>${escapeHtml(album.title)}</h3>
                            <p>${escapeHtml(album.release_year)}</p>
                            <ul class="track-list">${trackMarkup || '<li>No tracks added yet.</li>'}</ul>
                        </div>
                    `;
                }).join('');
            } catch (err) {
                container.innerHTML = '<div class="empty-state">Unable to load playlists.</div>';
            }
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        loadLibrary();
    </script>
</body>
</html>
