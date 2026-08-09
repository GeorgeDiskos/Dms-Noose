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
    <title>CYBER-NET | Beat Shop</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .shop-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 24px;
        }

        .shop-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 40px;
        }

        .shop-title {
            color: #16dbf8;
            font-size: 2rem;
            letter-spacing: 3px;
            text-shadow: 0 0 18px rgba(22,219,248,0.5);
            margin: 0 0 8px;
        }

        .shop-subtitle {
            color: #b7b7d5;
            font-size: 14px;
            letter-spacing: 1px;
        }

        /* GRID */
        .beat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 28px;
        }

        .beat-card {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.3);
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .beat-card:hover {
            transform: translateY(-4px);
            border-color: #16dbf8;
            box-shadow: 0 0 28px rgba(22,219,248,0.2);
        }

        .cover-wrapper {
            position: relative;
            width: 100%;
            height: 200px;
            overflow: hidden;
        }

        .beat-cover {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }

        .beat-card:hover .beat-cover {
            transform: scale(1.04);
        }

        .cover-overlay {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 60%;
            background: linear-gradient(to top, rgba(3,0,30,1) 0%, transparent 100%);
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

        .beat-title {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 4px;
        }

        .beat-meta {
            color: #c088f1;
            font-size: 11px;
            letter-spacing: 1px;
            margin: 0 0 14px;
        }

        .preview-hint {
            color: #7d7d9c;
            font-size: 10px;
            letter-spacing: 1px;
            margin: 6px 0 0;
            text-align: right;
        }

        /* CUSTOM PREVIEW PLAYER */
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

        .cp-play:disabled {
            opacity: 0.4;
            cursor: not-allowed;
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

        .btn-add-cart {
            width: 100%;
            margin-top: 14px;
            padding: 11px;
            background: #ff3333;
            color: #fff;
            border: none;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 1px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-add-cart:hover {
            background: #cc0000;
            box-shadow: 0 0 12px rgba(255,51,51,0.5);
        }

        .btn-add-cart.added {
            background: #16dbf8;
            color: #03001e;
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

    <div class="shop-container">
        <div class="shop-header">
            <div>
                <h2 class="shop-title">BEAT SHOP</h2>
                <p class="shop-subtitle">EXCLUSIVE BEATS FROM THE CYBER-NET COLLECTIVE</p>
            </div>
        </div>
        <div id="shopContent" class="beat-grid"></div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let beats = [];

        // Keep the "ADD TO CART" buttons on this page in sync with the
        // shared cart (stored in localStorage, rendered by scripts/home.js)
        function syncAddToCartButtons() {
            const cart = window.CyberCart.getCart();
            document.querySelectorAll('.btn-add-cart').forEach(btn => {
                const id = Number(btn.dataset.id);
                // String()-normalized -- a cart restored from the DB (see
                // mergeCartOnLogin()/get_cart.php in scripts/home.js)
                // always comes back with string ids, even for beats whose
                // id is a plain number everywhere else on this page.
                const inCart = cart.some(item => String(item.id) === String(id));
                btn.textContent = inCart ? '✓ IN CART' : 'ADD TO CART';
                btn.classList.toggle('added', inCart);
            });
        }

        document.addEventListener('cybercart:update', syncAddToCartButtons);

        // ── LOAD SHOP ───────────────────────────────────────────────
        async function loadShop() {
            const container = document.getElementById('shopContent');
            try {
                const response = await fetch('./backend/get_beats.php', { cache: 'no-store' });
                const data = await response.json();

                if (!data.success || !Array.isArray(data.beats) || data.beats.length === 0) {
                    container.innerHTML = '<div class="empty-state">// NO BEATS AVAILABLE YET</div>';
                    return;
                }

                beats = data.beats;

                container.innerHTML = beats.map(beat => {
                    const cover = beat.cover_image && beat.cover_image !== 'default_cover.jpg'
                        ? `uploads/covers/${escapeHtml(beat.cover_image)}`
                        : 'assets/images/default_cover.jpg';

                    const meta = [beat.producer, beat.genre, beat.bpm ? `${beat.bpm} BPM` : null, beat.music_key]
                        .filter(Boolean).map(escapeHtml).join(' • ');

                    // Customers only ever get the preview file streamed — the
                    // full (purchasable) audio_file is never linked here.
                    const previewSrc = beat.preview_file || beat.audio_file;
                    const player = previewSrc
                        ? `<div class="cyber-player" data-beat-id="${beat.id}">
                            <audio preload="metadata">
                                <source src="uploads/tracks/${escapeHtml(previewSrc)}" type="audio/mpeg">
                                <source src="uploads/tracks/${escapeHtml(previewSrc)}" type="audio/wav">
                            </audio>
                            <button type="button" class="cp-play" aria-label="Play preview">▶</button>
                            <span class="cp-time cp-current">0:00</span>
                            <input type="range" class="cp-seek" min="0" max="100" value="0" step="0.1">
                            <span class="cp-time cp-duration">0:00</span>
                           </div>`
                        : '<p class="preview-hint">No preview available</p>';

                    return `
                        <div class="beat-card">
                            <div class="cover-wrapper">
                                <img class="beat-cover" src="${cover}" alt="${escapeHtml(beat.title)}"
                                     onerror="this.src='assets/images/default_cover.jpg'">
                                <div class="cover-overlay"></div>
                                <div class="price-tag">€${Number(beat.price).toFixed(2)}</div>
                            </div>
                            <div class="card-body">
                                <h3 class="beat-title">${escapeHtml(beat.title)}</h3>
                                <p class="beat-meta">${meta || '—'}</p>
                                ${player}
                                <button type="button" class="btn-add-cart" data-id="${beat.id}">ADD TO CART</button>
                            </div>
                        </div>`;
                }).join('');

                initPlayers(container);
                bindAddToCart(container);
                syncAddToCartButtons();

            } catch (err) {
                container.innerHTML = '<div class="empty-state">// CONNECTION LOST — UNABLE TO LOAD THE SHOP</div>';
            }
        }

        function bindAddToCart(root) {
            root.querySelectorAll('.btn-add-cart').forEach(btn => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.dataset.id);
                    const beat = beats.find(b => b.id === id);
                    if (!beat) return;
                    window.CyberCart.requestAddToCart(beat);
                });
            });
        }

        function initPlayers(root) {
            root.querySelectorAll('.cyber-player').forEach(player => {
                const audio = player.querySelector('audio');
                const playBtn = player.querySelector('.cp-play');
                const seek = player.querySelector('.cp-seek');
                const curEl = player.querySelector('.cp-current');
                const durEl = player.querySelector('.cp-duration');

                playBtn.addEventListener('click', () => {
                    if (audio.paused) {
                        document.querySelectorAll('.cyber-player audio').forEach(a => {
                            if (a !== audio) { a.pause(); a.currentTime = 0; }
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

        loadShop();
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
