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
    <title>CYBER-NET | Merch Item</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .item-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 24px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 24px;
            color: #ff3333;
            text-decoration: none;
            font-weight: bold;
        }

        .item-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        @media (max-width: 768px) {
            .item-layout {
                grid-template-columns: 1fr;
            }
        }

        /* GALLERY */
        .gallery-main {
            position: relative;
            width: 100%;
            height: 420px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(22,219,248,0.3);
            background: rgba(255,255,255,0.03);
        }

        .gallery-main.out-of-stock {
            border: 2px solid #ff3333;
            box-shadow: 0 0 20px rgba(255,51,51,0.35);
        }

        .gallery-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .sold-out-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            background: rgba(255,51,51,0.9);
            color: #fff;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: 1px;
            padding: 5px 12px;
            border-radius: 20px;
        }

        .gallery-thumbs {
            display: flex;
            gap: 10px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        .gallery-thumb {
            width: 64px;
            height: 64px;
            border-radius: 8px;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid rgba(22,219,248,0.25);
            transition: border-color 0.2s;
        }

        .gallery-thumb:hover {
            border-color: #16dbf8;
        }

        .gallery-thumb.active {
            border-color: #ff3333;
        }

        /* DETAILS */
        .item-title {
            color: #fff;
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 6px;
        }

        .item-category {
            color: #c088f1;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0 0 18px;
        }

        .item-price {
            color: #16dbf8;
            font-size: 2rem;
            font-weight: 700;
            text-shadow: 0 0 14px rgba(22,219,248,0.4);
            margin: 0 0 20px;
        }

        .item-description {
            color: #b7b7d5;
            font-size: 14px;
            line-height: 1.7;
            margin: 0 0 26px;
            white-space: pre-line;
        }

        .field-group {
            margin-bottom: 18px;
        }

        .field-group label {
            display: block;
            color: #16dbf8;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .size-select,
        .qty-input {
            padding: 11px;
            background: #0d0221;
            border: 1px solid rgba(22,219,248,0.4);
            color: #fff;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .size-select {
            width: 100%;
        }

        .qty-input {
            width: 110px;
        }

        .size-select:focus,
        .qty-input:focus {
            outline: none;
            border-color: #16dbf8;
        }

        .stock-hint {
            margin-top: 8px;
            font-size: 12px;
            color: #7d7d9c;
        }

        .stock-hint.error {
            color: #ff3333;
        }

        .btn-add-cart {
            width: 100%;
            padding: 14px;
            background: #ff3333;
            color: #fff;
            border: none;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 1px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-add-cart:hover {
            background: #cc0000;
            box-shadow: 0 0 14px rgba(255,51,51,0.5);
        }

        .btn-add-cart:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        #addMsg {
            margin-top: 12px;
            text-align: center;
            font-size: 13px;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            color: #b7b7d5;
            padding: 80px 0;
            font-size: 15px;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="item-container">
        <a href="merch.php" class="back-link">← Back to Merch</a>
        <div id="itemContent">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let currentItem = null;

        function getItemId() {
            return new URLSearchParams(window.location.search).get('id');
        }

        async function loadItem() {
            const container = document.getElementById('itemContent');
            const itemId = getItemId();

            if (!itemId) {
                container.innerHTML = '<div class="empty-state">// NO ITEM SPECIFIED</div>';
                return;
            }

            try {
                const response = await fetch('./backend/get_merch.php', { cache: 'no-store' });
                const data = await response.json();
                const item = (data.items || []).find(i => String(i.id) === String(itemId));

                if (!item) {
                    container.innerHTML = '<div class="empty-state">// ITEM NOT FOUND — IT MAY HAVE BEEN UNLISTED</div>';
                    return;
                }

                currentItem = item;
                renderItem(item);
            } catch (err) {
                container.innerHTML = '<div class="empty-state">// CONNECTION LOST — UNABLE TO LOAD THIS ITEM</div>';
            }
        }

        function renderItem(item) {
            const container = document.getElementById('itemContent');

            const images = (item.images || []).length
                ? item.images.map(img => `uploads/covers/${escapeHtml(img.image)}`)
                : [item.image && item.image !== 'default_cover.jpg' ? `uploads/covers/${escapeHtml(item.image)}` : 'assets/images/default_cover.jpg'];

            const sizes = item.sizes || [];
            const hasSizes = sizes.length > 0;
            const inStockSizes = sizes.filter(s => Number(s.stock) > 0);
            const soldOut = hasSizes && inStockSizes.length === 0;

            const thumbs = images.length > 1
                ? `<div class="gallery-thumbs" id="galleryThumbs">
                    ${images.map((src, i) => `<img src="${src}" class="gallery-thumb ${i === 0 ? 'active' : ''}" data-index="${i}" onerror="this.src='assets/images/default_cover.jpg'">`).join('')}
                   </div>`
                : '';

            const sizeSelect = hasSizes
                ? `<div class="field-group">
                    <label>SIZE</label>
                    <select class="size-select" id="sizeSelect" ${soldOut ? 'disabled' : ''}>
                        ${inStockSizes.map(s => `<option value="${escapeHtml(s.size)}">${escapeHtml(s.size)}</option>`).join('')}
                    </select>
                   </div>`
                : '';

            container.innerHTML = `
                <div class="item-layout">
                    <div class="gallery">
                        <div class="gallery-main${soldOut ? ' out-of-stock' : ''}">
                            <img id="galleryMain" src="${images[0]}" alt="${escapeHtml(item.title)}" onerror="this.src='assets/images/default_cover.jpg'">
                            ${soldOut ? '<div class="sold-out-badge">SOLD OUT</div>' : ''}
                        </div>
                        ${thumbs}
                    </div>
                    <div class="item-info">
                        <h1 class="item-title">${escapeHtml(item.title)}</h1>
                        <p class="item-category">${escapeHtml(item.category || 'Uncategorized')}</p>
                        <p class="item-price">€${Number(item.price).toFixed(2)}</p>
                        ${item.description ? `<p class="item-description">${escapeHtml(item.description)}</p>` : ''}

                        ${sizeSelect}

                        <div class="field-group">
                            <label>QUANTITY</label>
                            <input type="number" class="qty-input" id="qtyInput" min="1" value="1" ${soldOut ? 'disabled' : ''}>
                            <p class="stock-hint" id="stockHint"></p>
                        </div>

                        <button type="button" class="btn-add-cart" id="addBtn" ${soldOut ? 'disabled' : ''}>${soldOut ? 'SOLD OUT' : 'ADD TO CART'}</button>
                        <div id="addMsg"></div>
                    </div>
                </div>`;

            bindGallery(images);
            bindQuantity(item);
            bindAddToCart(item);
        }

        function bindGallery(images) {
            const main = document.getElementById('galleryMain');
            document.querySelectorAll('.gallery-thumb').forEach(thumb => {
                thumb.addEventListener('click', () => {
                    main.src = images[Number(thumb.dataset.index)];
                    document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
                    thumb.classList.add('active');
                });
            });
        }

        function currentCartId(item) {
            const sizeSelect = document.getElementById('sizeSelect');
            const size = sizeSelect ? sizeSelect.value : '';
            return size ? `merch-${item.id}-${size}` : `merch-${item.id}`;
        }

        // Stock isn't reserved by carts — it only ever changes in the
        // Warehouse, and (eventually) when a payment actually completes.
        // This always reflects the real warehouse number, regardless of
        // what's sitting in anyone's cart right now.
        function remainingStock(item) {
            const sizes = item.sizes || [];
            if (!sizes.length) return null; // unlimited — no stock tracking for size-less items

            const sizeSelect = document.getElementById('sizeSelect');
            const size = sizeSelect ? sizeSelect.value : '';
            const sizeRow = sizes.find(s => s.size === size);
            return sizeRow ? Number(sizeRow.stock) : 0;
        }

        function updateStockHint(item) {
            const hint = document.getElementById('stockHint');
            const qtyInput = document.getElementById('qtyInput');
            const remaining = remainingStock(item);

            if (remaining === null) {
                hint.textContent = '';
                hint.classList.remove('error');
                qtyInput.removeAttribute('max');
                return;
            }

            qtyInput.max = remaining;
            if (remaining <= 0) {
                hint.textContent = 'No stock available for this size.';
                hint.classList.add('error');
            } else {
                hint.textContent = `${remaining} left in stock.`;
                hint.classList.remove('error');
                if (Number(qtyInput.value) > remaining) qtyInput.value = remaining;
            }
        }

        function bindQuantity(item) {
            updateStockHint(item);

            const sizeSelect = document.getElementById('sizeSelect');
            if (sizeSelect) {
                sizeSelect.addEventListener('change', () => updateStockHint(item));
            }

            document.getElementById('qtyInput').addEventListener('input', () => {
                const msgDiv = document.getElementById('addMsg');
                msgDiv.textContent = '';
            });
        }

        function bindAddToCart(item) {
            document.getElementById('addBtn').addEventListener('click', () => {
                const msgDiv = document.getElementById('addMsg');
                const qtyInput = document.getElementById('qtyInput');
                const qty = parseInt(qtyInput.value, 10) || 0;

                if (qty < 1) {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = 'Enter a quantity of at least 1.';
                    return;
                }

                const remaining = remainingStock(item);
                if (remaining !== null && qty > remaining) {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = remaining > 0
                        ? `Only ${remaining} left in stock for this size.`
                        : `This size is out of stock.`;
                    return;
                }

                const sizeSelect = document.getElementById('sizeSelect');
                const size = sizeSelect ? sizeSelect.value : '';
                const cartId = currentCartId(item);
                const subtitle = [item.category, size ? `Size ${size}` : null].filter(Boolean).join(' • ');

                window.CyberCart.requestAddToCart({
                    id: cartId,
                    title: item.title,
                    producer: subtitle,
                    price: item.price,
                    cover_image: item.image,
                    qty: qty
                });

                // No inline "Added X to your cart" text here anymore --
                // requestAddToCart() above already shows the floating
                // toast (see showToast() in scripts/home.js), so this div
                // is only ever used for the validation errors above (bad
                // quantity / out of stock). Clear it on a successful add
                // so a stale red error from an earlier attempt doesn't
                // linger on screen once the add actually goes through.
                msgDiv.textContent = '';
                updateStockHint(item);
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

        loadItem();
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
