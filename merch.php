<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBER-NET | Merch</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=10">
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
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 28px;
        }

        .merch-card {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.3);
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .merch-card:hover {
            transform: translateY(-4px);
            border-color: #16dbf8;
            box-shadow: 0 0 28px rgba(22,219,248,0.2);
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
            margin: 0 0 10px;
        }

        .merch-description {
            color: #b7b7d5;
            font-size: 12px;
            line-height: 1.5;
            margin: 0 0 14px;
        }

        .btn-add-cart {
            width: 100%;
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

        .btn-add-cart:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .size-select {
            width: 100%;
            padding: 9px;
            margin-bottom: 10px;
            background: #0d0221;
            border: 1px solid rgba(22,219,248,0.4);
            color: #fff;
            border-radius: 4px;
            font-size: 13px;
            box-sizing: border-box;
        }

        .size-select:focus {
            outline: none;
            border-color: #16dbf8;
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

    <script src="scripts/home.js?v=10"></script>
    <script>
        let merchItems = [];

        // Keep the "ADD TO CART" buttons in sync with the shared cart.
        // Items with sizes can be added multiple times (once per size), so
        // only single-variant (one-size) products get the "IN CART" toggle.
        function syncAddToCartButtons() {
            const cart = window.CyberCart.getCart();
            document.querySelectorAll('.btn-add-cart[data-cart-id]').forEach(btn => {
                const inCart = cart.some(item => item.id === btn.dataset.cartId);
                btn.textContent = inCart ? '✓ IN CART' : 'ADD TO CART';
                btn.classList.toggle('added', inCart);
            });
        }

        document.addEventListener('cybercart:update', syncAddToCartButtons);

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

                merchItems = data.items;

                container.innerHTML = merchItems.map(item => {
                    const cover = item.image && item.image !== 'default_cover.jpg'
                        ? `uploads/covers/${escapeHtml(item.image)}`
                        : 'assets/images/default_cover.jpg';

                    const meta = escapeHtml(item.category || '') || '—';

                    const description = item.description
                        ? `<p class="merch-description">${escapeHtml(item.description)}</p>`
                        : '';

                    const sizes = item.sizes || [];
                    const inStockSizes = sizes.filter(s => Number(s.stock) > 0);
                    const hasSizes = sizes.length > 0;
                    const soldOut = hasSizes && inStockSizes.length === 0;

                    const soldOutBadge = soldOut ? '<div class="sold-out-badge">SOLD OUT</div>' : '';

                    const sizeSelect = (hasSizes && !soldOut)
                        ? `<select class="size-select" data-item-id="${item.id}">
                            ${inStockSizes.map(s => `<option value="${escapeHtml(s.size)}">${escapeHtml(s.size)} (${s.stock} left)</option>`).join('')}
                           </select>`
                        : '';

                    // One-size items (no sizes defined) get a stable cart id so
                    // the "IN CART" toggle can track them; sized items don't,
                    // since the same product can be added again in another size.
                    const cartIdAttr = !hasSizes ? ` data-cart-id="merch-${item.id}"` : '';

                    return `
                        <div class="merch-card">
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
                                ${description}
                                ${sizeSelect}
                                <button type="button" class="btn-add-cart" data-item-id="${item.id}"${cartIdAttr} ${soldOut ? 'disabled' : ''}>${soldOut ? 'SOLD OUT' : 'ADD TO CART'}</button>
                            </div>
                        </div>`;
                }).join('');

                bindAddToCart(container);
                syncAddToCartButtons();

            } catch (err) {
                container.innerHTML = '<div class="empty-state">// CONNECTION LOST — UNABLE TO LOAD THE MERCH STORE</div>';
            }
        }

        function bindAddToCart(root) {
            root.querySelectorAll('.btn-add-cart').forEach(btn => {
                if (btn.disabled) return;
                btn.addEventListener('click', () => {
                    const itemId = Number(btn.dataset.itemId);
                    const item = merchItems.find(i => i.id === itemId);
                    if (!item) return;

                    const card = btn.closest('.merch-card');
                    const sizeSelect = card ? card.querySelector('.size-select') : null;
                    const selectedSize = sizeSelect ? sizeSelect.value : '';

                    // Prefix + size-suffix the cart id so merch items never collide
                    // with beat ids, and each size is tracked as its own cart line.
                    const cartId = selectedSize ? `merch-${item.id}-${selectedSize}` : `merch-${item.id}`;
                    const subtitle = [item.category, selectedSize ? `Size ${selectedSize}` : null]
                        .filter(Boolean).join(' • ');

                    window.CyberCart.requestAddToCart({
                        id: cartId,
                        title: item.title,
                        producer: subtitle,
                        price: item.price,
                        cover_image: item.image
                    });
                });
            });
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
</body>
</html>
