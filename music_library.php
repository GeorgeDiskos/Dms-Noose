<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBER-NET | Music Library</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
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
        .cyber-player {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(22,219,248,0.06);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 20px;
            padding: 6px 12px;
        }

        .cp-play {
            flex-shrink: 0;
            width: 26px;
            height: 26px;
            border: none;
            border-radius: 50%;
            background: #16dbf8;
            color: #03001e;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.2s;
        }

        .cp-play:hover {
            box-shadow: 0 0 10px rgba(22,219,248,0.7);
        }

        .cp-time {
            flex-shrink: 0;
            color: #b7b7d5;
            font-size: 11px;
            min-width: 32px;
            text-align: center;
        }

        .cp-seek {
            flex: 1;
            appearance: none;
            -webkit-appearance: none;
            height: 4px;
            border-radius: 4px;
            background: rgba(22,219,248,0.2);
            outline: none;
            cursor: pointer;
        }

        .cp-seek::-webkit-slider-runnable-track {
            height: 4px;
            border-radius: 4px;
            background: transparent;
        }

        .cp-seek::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 12px;
            height: 12px;
            margin-top: -4px;
            border-radius: 50%;
            background: #16dbf8;
            box-shadow: 0 0 8px rgba(22,219,248,0.8);
            cursor: pointer;
        }

        .cp-seek::-moz-range-track {
            height: 4px;
            border-radius: 4px;
            background: rgba(22,219,248,0.2);
        }

        .cp-seek::-moz-range-thumb {
            width: 12px;
            height: 12px;
            border: none;
            border-radius: 50%;
            background: #16dbf8;
            box-shadow: 0 0 8px rgba(22,219,248,0.8);
            cursor: pointer;
        }

        .cp-mute {
            flex-shrink: 0;
            background: none;
            border: none;
            color: #c088f1;
            font-size: 13px;
            cursor: pointer;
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

    <script src="scripts/home.js?v=21"></script>
    <script>
        async function loadLibrary() {
            const container = document.getElementById('libraryContent');
            try {
                const response = await fetch('./backend/get_library.php', { cache: 'no-store' });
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
                            ? `<div class="cyber-player">
                                <audio preload="metadata">
                                    <source src="uploads/tracks/${escapeHtml(track.audio_file)}" type="audio/mpeg">
                                    <source src="uploads/tracks/${escapeHtml(track.audio_file)}" type="audio/wav">
                                </audio>
                                <button type="button" class="cp-play" aria-label="Play">▶</button>
                                <span class="cp-time cp-current">0:00</span>
                                <input type="range" class="cp-seek" min="0" max="100" value="0" step="0.1">
                                <span class="cp-time cp-duration">0:00</span>
                                <button type="button" class="cp-mute" aria-label="Mute">🔊</button>
                               </div>`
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

                initPlayers(container);

            } catch (err) {
                container.innerHTML = '<div class="empty-state">// CONNECTION LOST — UNABLE TO LOAD TRANSMISSIONS</div>';
            }
        }

        function initPlayers(root) {
            root.querySelectorAll('.cyber-player').forEach(player => {
                const audio = player.querySelector('audio');
                const playBtn = player.querySelector('.cp-play');
                const seek = player.querySelector('.cp-seek');
                const curEl = player.querySelector('.cp-current');
                const durEl = player.querySelector('.cp-duration');
                const muteBtn = player.querySelector('.cp-mute');

                playBtn.addEventListener('click', () => {
                    if (audio.paused) {
                        document.querySelectorAll('.cyber-player audio').forEach(a => {
                            if (a !== audio) a.pause();
                        });
                        audio.play();
                    } else {
                        audio.pause();
                    }
                });

                audio.addEventListener('play', () => { playBtn.textContent = '⏸'; });
                audio.addEventListener('pause', () => { playBtn.textContent = '▶'; });
                audio.addEventListener('ended', () => {
                    playBtn.textContent = '▶';
                    seek.value = 0;
                    seek.style.background = 'rgba(22,219,248,0.2)';
                });

                audio.addEventListener('loadedmetadata', () => {
                    durEl.textContent = formatTime(audio.duration);
                });

                audio.addEventListener('timeupdate', () => {
                    curEl.textContent = formatTime(audio.currentTime);
                    if (audio.duration) {
                        const pct = (audio.currentTime / audio.duration) * 100;
                        seek.value = pct;
                        seek.style.background = `linear-gradient(to right, #16dbf8 ${pct}%, rgba(22,219,248,0.2) ${pct}%)`;
                    }
                });

                seek.addEventListener('input', () => {
                    if (audio.duration) {
                        audio.currentTime = (seek.value / 100) * audio.duration;
                    }
                });

                muteBtn.addEventListener('click', () => {
                    audio.muted = !audio.muted;
                    muteBtn.textContent = audio.muted ? '🔇' : '🔊';
                });
            });
        }

        function formatTime(seconds) {
            if (!isFinite(seconds) || seconds < 0) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60).toString().padStart(2, '0');
            return `${m}:${s}`;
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

    <div id="site-footer"></div>
    <script>
        fetch('./includes/footer.html', { cache: 'no-store' })
            .then(response => response.text())
            .then(html => {
                document.getElementById('site-footer').innerHTML = html;
            });
    </script>
</body>
</html>