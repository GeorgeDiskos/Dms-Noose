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
            min-height: 100vh;
        }

        .library-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 24px;
        }

        .library-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .library-title {
            color: #16dbf8;
            font-size: 2rem;
            letter-spacing: 3px;
            text-shadow: 0 0 18px rgba(22,219,248,0.5);
            margin-bottom: 8px;
        }

        .library-subtitle {
            color: #b7b7d5;
            font-size: 14px;
            letter-spacing: 1px;
        }

        /* GRID */
        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 28px;
        }

        /* CARD */
        .playlist-card {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.3);
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .playlist-card:hover {
            transform: translateY(-4px);
            border-color: #16dbf8;
            box-shadow: 0 0 28px rgba(22,219,248,0.2);
        }

        /* COVER */
        .cover-wrapper {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
        }

        .playlist-cover {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }

        .playlist-card:hover .playlist-cover {
            transform: scale(1.04);
        }

        .cover-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 60%;
            background: linear-gradient(to top, rgba(3,0,30,1) 0%, transparent 100%);
        }

        /* CARD BODY */
        .card-body {
            padding: 16px;
        }

        .playlist-title {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 4px;
        }

        .playlist-year {
            color: #16dbf8;
            font-size: 12px;
            letter-spacing: 2px;
            margin: 0 0 14px;
        }

        /* TRACK LIST */
        .track-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .track-item {
            border-top: 1px solid rgba(22,219,248,0.1);
            padding-top: 8px;
        }

        .track-info {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 6px;
        }

        .track-name {
            color: #e0e0ff;
            font-size: 13px;
            font-weight: 600;
        }

        .track-artist {
            color: #c088f1;
            font-size: 11px;
            letter-spacing: 1px;
        }

        .track-duration {
            color: #16dbf8;
            font-size: 11px;
        }

        /* CUSTOM AUDIO PLAYER */
        .cyber-audio {
            width: 100%;
            height: 32px;
            appearance: none;
            -webkit-appearance: none;
            background: transparent;
            outline: none;
            border: none;
        }

        /* Override browser default audio player */
        audio::-webkit-media-controls-panel {
            background: rgba(22,219,248,0.06);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 6px;
        }

        audio::-webkit-media-controls-play-button {
            background-color: #16dbf8;
            border-radius: 50%;
            filter: invert(0);
        }

        audio::-webkit-media-controls-current-time-display,
        audio::-webkit-media-controls-time-remaining-display {
            color: #16dbf8;
        }

        audio::-webkit-media-controls-timeline {
            background-color: rgba(22,219,248,0.2);
            border-radius: 4px;
            height: 3px;
        }

        audio::-webkit-media-controls-volume-slider {
            background-color: rgba(192,136,241,0.3);
            border-radius: 4px;
        }

        .empty-state {
            text-align: center;
            color: #b7b7d5;
            padding: 60px 0;
            grid-column: 1 / -1;
            font-size: 15px;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="library-container">
        <div class="library-header">
            <h2 class="library-title">MUSIC LIBRARY</h2>
            <p class="library-subtitle">TRANSMISSIONS FROM THE NETWORK</p>
        </div>
        <div id="libraryContent" class="playlist-grid"></div>
    </div>

    <script src="scripts/home.js"></script>
    <script>
        async function loadLibrary() {
            const container = document.getElementById('libraryContent');
            try {
                const response = await fetch('./backend/get_library.php');
                const data = await response.json();

                if (!data.success || !Array.isArray(data.albums) || data.albums.length === 0) {
                    container.innerHTML = '<div class="empty-state">// NO TRANSMISSIONS FOUND</div>';
                    return;
                }

                container.innerHTML = data.albums.map(album => {
                    const cover = album.cover_image && album.cover_image !== 'default_cover.jpg'
                        ? `uploads/covers/${escapeHtml(album.cover_image)}`
                        : 'assets/images/default_cover.jpg';

                    const trackMarkup = (album.tracks || []).map(track => {
                        const audioPlayer = track.audio_file
                            ? `<audio class="cyber-audio" controls preload="none">
                                <source src="uploads/tracks/${escapeHtml(track.audio_file)}" type="audio/mpeg">
                                <source src="uploads/tracks/${escapeHtml(track.audio_file)}" type="audio/wav">
                               </audio>`
                            : '';

                        const duration = track.duration
                            ? `<span class="track-duration">${escapeHtml(track.duration)}</span>`
                            : '';

                        return `
                            <li class="track-item">
                                <div class="track-info">
                                    <span class="track-name">${escapeHtml(track.title)}</span>
                                    ${track.artist ? `<span class="track-artist">${escapeHtml(track.artist)}</span>` : ''}
                                    ${duration}
                                </div>
                                ${audioPlayer}
                            </li>`;
                    }).join('');

                    return `
                        <div class="playlist-card">
                            <div class="cover-wrapper">
                                <img class="playlist-cover" src="${cover}" alt="${escapeHtml(album.title)}"
                                     onerror="this.src='assets/images/default_cover.jpg'">
                                <div class="cover-overlay"></div>
                            </div>
                            <div class="card-body">
                                <h3 class="playlist-title">${escapeHtml(album.title)}</h3>
                                <p class="playlist-year">${escapeHtml(String(album.release_year))}</p>
                                <ul class="track-list">
                                    ${trackMarkup || '<li class="track-item"><span class="track-name">No tracks yet.</span></li>'}
                                </ul>
                            </div>
                        </div>`;
                }).join('');

            } catch (err) {
                container.innerHTML = '<div class="empty-state">// CONNECTION LOST — UNABLE TO LOAD TRANSMISSIONS</div>';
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