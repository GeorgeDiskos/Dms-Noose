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
    <title>CYBER-NET | Merch</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=12">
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
            text-align: center;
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
        .merch-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 28px;
        }

        .merch-card {
            display: block;
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.3);
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .merch-card:hover {
            transform: translateY(-4px);
            border-color: #16dbf8;
            box-shadow: 0 0 28px rgba(22,219,248,0.2);
        }

        .merch-card.out-of-stock {
            border-color: #ff3333;
            box-shadow: 0 0 14px rgba(255,51,51,0.25);
        }

        .merch-card.out-of-stock:hover {
            border-color: #ff3333;
            box-shadow: 0 0 24px rgba(255,51,51,0.4);
        }

        .cover-wrapper {
            position: relative;
            width: 100%;
            height: 220px;
            overflow: hidden;
        }

        .merch-cover {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }

        .merch-card:hover .merch-cover {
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

        .sold-out-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(255,51,51,0.9);
            color: #fff;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 1px;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .card-body {
            padding: 16px;
        }

        .merch-title {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 4px;
        }

        .merch-meta {
            color: #c088f1;
            font-size: 11px;
            letter-spacing: 1px;
            margin: 0;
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
            <h2 class="shop-title">MERCH</h2>
            <p class="shop-subtitle">CYBER-NET APPAREL &amp; GEAR</p>
        </div>
        <div id="merchContent" class="merch-grid"></div>
    </div>

    <script src="scripts/home.js?v=12"></script>
    <script>
        // ── LOAD MERCH ──────────────────────────────────────────────
        async function loadMerch() {
            const container = document.getElementById('merchContent');
            try {
                const response = await fetch('./backend/get_merch.php', { cache: 'no-store' });
                const data = await response.json();

                if (!data.success || !Array.isArray(data.items) || data.items.length === 0) {
                    container.innerHTML = '<div class="empty-state">// NO MERCH AVAILABLE YET</div>';
                    return;
                }

                container.innerHTML = data.items.map(item => {
                    const cover = item.image && item.image !== 'default_cover.jpg'
                        ? `uploads/covers/${escapeHtml(item.image)}`
                        : 'assets/images/default_cover.jpg';

                    const meta = escapeHtml(item.category || '') || '—';

                    const sizes = item.sizes || [];
                    const hasSizes = sizes.length > 0;
                    const soldOut = hasSizes && !sizes.some(s => Number(s.stock) > 0);
                    const soldOutBadge = soldOut ? '<div class="sold-out-badge">SOLD OUT</div>' : '';

                    return `
                        <a class="merch-card${soldOut ? ' out-of-stock' : ''}" href="merch-item.php?id=${item.id}">
                            <div class="cover-wrapper">
                                <img class="merch-cover" src="${cover}" alt="${escapeHtml(item.title)}"
                                     onerror="this.src='assets/images/default_cover.jpg'">
                                <div class="cover-overlay"></div>
                                <div class="price-tag">€${Number(item.price).toFixed(2)}</div>
                                ${soldOutBadge}
                            </div>
                            <div class="card-body">
                                <h3 class="merch-title">${escapeHtml(item.title)}</h3>
                                <p class="merch-meta">${meta}</p>
                            </div>
                        </a>`;
                }).join('');

            } catch (err) {
                container.innerHTML = '<div class="empty-state">// CONNECTION LOST — UNABLE TO LOAD THE MERCH STORE</div>';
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

        loadMerch();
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
