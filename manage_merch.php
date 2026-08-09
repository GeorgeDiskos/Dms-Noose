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
    <title>CYBER-NET | Manage Merch</title>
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
            margin-bottom: 20px;
        }

        .page-header h2 {
            color: #ff3333;
            font-size: 1.6rem;
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(255,51,51,0.4);
            margin: 0;
        }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 36px 0 18px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .section-heading h3 {
            color: #16dbf8;
            font-size: 1.1rem;
            letter-spacing: 1.5px;
            margin: 0;
        }

        .section-heading p {
            color: #7d7d9c;
            font-size: 12px;
            margin: 0;
        }

        /* PRODUCT PICKER GRID (available in warehouse) */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 14px;
        }

        .product-pick-card {
            position: relative;
            background: rgba(255,255,255,0.03);
            border: 2px solid rgba(22,219,248,0.25);
            border-radius: 10px;
            overflow: hidden;
            cursor: pointer;
            transition: border-color 0.2s, box-shadow 0.2s, transform 0.2s;
        }

        .product-pick-card:hover {
            border-color: #16dbf8;
            transform: translateY(-2px);
            box-shadow: 0 0 16px rgba(22,219,248,0.15);
        }

        .product-pick-card.out-of-stock,
        .merch-card.out-of-stock {
            border-color: #ff3333;
            box-shadow: 0 0 14px rgba(255,51,51,0.25);
        }

        .product-pick-card.out-of-stock:hover {
            border-color: #ff3333;
            box-shadow: 0 0 20px rgba(255,51,51,0.4);
        }

        .product-pick-thumb {
            width: 100%;
            height: 110px;
            object-fit: cover;
            display: block;
            background: rgba(255,255,255,0.05);
        }

        .product-pick-body {
            padding: 10px 12px;
        }

        .product-pick-name {
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            margin: 0 0 3px;
        }

        .product-pick-category {
            font-size: 10px;
            color: #c088f1;
            letter-spacing: 1px;
            margin: 0 0 6px;
        }

        .product-pick-stock {
            font-size: 10px;
            color: #7d7d9c;
        }

        .product-pick-add {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #16dbf8;
            color: #03001e;
            font-size: 15px;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* MERCH CARDS (already listed) */
        .merch-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
        }

        .merch-card {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 12px;
            overflow: hidden;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .merch-card:hover {
            border-color: #16dbf8;
            box-shadow: 0 0 20px rgba(22,219,248,0.15);
        }

        .merch-card.out-of-stock:hover {
            border-color: #ff3333;
            box-shadow: 0 0 20px rgba(255,51,51,0.4);
        }

        .cover-wrapper {
            position: relative;
            height: 180px;
            overflow: hidden;
        }

        .merch-cover {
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
            text-decoration: none;
            text-align: center;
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
            padding: 40px 0;
            grid-column: 1 / -1;
        }

        .empty-state a {
            color: #16dbf8;
            font-weight: bold;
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

        #quickAddMsg {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            margin: 4px 0 0;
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
            <h2>👕 MANAGE MERCH</h2>
        </div>

        <div class="section-heading">
            <h3>📦 AVAILABLE IN WAREHOUSE</h3>
            <p>Click a product to add it to the shop instantly</p>
        </div>
        <div id="availableGrid" class="product-grid">
            <div class="empty-state">Loading...</div>
        </div>
        <div id="quickAddMsg"></div>

        <div class="section-heading">
            <h3>🛒 LISTED IN SHOP</h3>
        </div>
        <div id="merchGrid" class="merch-grid">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <!-- UNLIST CONFIRM MODAL -->
    <div class="modal-overlay" id="deleteModal">
        <div class="confirm-modal">
            <h3>↩ UNLIST ITEM</h3>
            <p id="deleteModalText">Remove this item from the shop? It'll go back to "Available in Warehouse" — stock, sizes and photos stay untouched in the warehouse.</p>
            <div class="confirm-actions">
                <button class="btn-cancel" id="cancelDelete">Cancel</button>
                <button class="btn-confirm-delete" id="confirmDelete">UNLIST</button>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let items = [];
        let warehouseProducts = [];
        let deleteTargetId = null;

        // ── LOAD BOTH GRIDS ─────────────────────────────────────────
        async function loadAll() {
            let warehouseData = { products: [] };
            let merchData = { items: [] };

            try {
                const [warehouseRes, merchRes] = await Promise.all([
                    fetch('./backend/get_warehouse.php', { cache: 'no-store' }),
                    fetch('./backend/get_merch.php', { cache: 'no-store' })
                ]);
                warehouseData = await warehouseRes.json();
                merchData = await merchRes.json();
            } catch (e) {
                document.getElementById('availableGrid').innerHTML = '<div class="empty-state">Error loading warehouse products.</div>';
                document.getElementById('merchGrid').innerHTML = '<div class="empty-state">Error loading merch.</div>';
                return;
            }

            items = merchData.items || [];
            const listedIds = new Set(items.map(i => i.product_id));
            warehouseProducts = (warehouseData.products || []).filter(p => !listedIds.has(p.id));

            renderAvailable();
            renderListed();
        }

        // ── AVAILABLE (WAREHOUSE) GRID ──────────────────────────────
        function renderAvailable() {
            const grid = document.getElementById('availableGrid');

            if (!warehouseProducts.length) {
                grid.innerHTML = '<div class="empty-state">Nothing available — every warehouse product is already listed. <a href="new_warehouse.php">Add a new product</a>.</div>';
                return;
            }

            grid.innerHTML = warehouseProducts.map(p => {
                const images = p.images || [];
                const thumb = images.length
                    ? `uploads/covers/${esc(images[0].image)}`
                    : 'assets/images/default_cover.jpg';
                const sizes = p.sizes || [];
                const stockText = sizes.length
                    ? sizes.map(s => `${s.size}:${s.stock}`).join(' ')
                    : 'No sizes yet';
                const soldOut = sizes.length > 0 && !sizes.some(s => Number(s.stock) > 0);
                return `
                    <div class="product-pick-card${soldOut ? ' out-of-stock' : ''}" onclick="quickAdd(${p.id})">
                        <div class="product-pick-add">+</div>
                        <img class="product-pick-thumb" src="${thumb}" alt="${esc(p.name)}"
                             onerror="this.src='assets/images/default_cover.jpg'">
                        <div class="product-pick-body">
                            <p class="product-pick-name">${esc(p.name)}</p>
                            <p class="product-pick-category">${esc(p.category || 'Uncategorized')} &nbsp;•&nbsp; €${Number(p.price || 0).toFixed(2)}</p>
                            <p class="product-pick-stock">${esc(stockText)}</p>
                        </div>
                    </div>`;
            }).join('');
        }

        // ── QUICK ADD (one click, no form) ──────────────────────────
        // Lists the product as-is with price 0 and its first warehouse photo
        // (if any) — adjust price/description/image afterwards via "Edit"
        // in the "Listed in Shop" section below. Product details themselves
        // (name/category/sizes/photos) stay warehouse-only.
        async function quickAdd(productId) {
            const product = warehouseProducts.find(p => p.id === productId);
            if (!product) return;

            const msgDiv = document.getElementById('quickAddMsg');
            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = `Adding "${product.name}"...`;

            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('price', product.price || 0);
            formData.append('description', '');
            const firstImage = (product.images || [])[0];
            if (firstImage) formData.append('image_filename', firstImage.image);

            try {
                const res = await fetch('./backend/create_merch.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = `"${product.name}" added to the shop.`;
                    loadAll();
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message || 'Error adding item.';
                }
            } catch (e) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Connection error.';
            }
        }

        // ── LISTED (SHOP) GRID ──────────────────────────────────────
        function renderListed() {
            const grid = document.getElementById('merchGrid');

            if (!items.length) {
                grid.innerHTML = '<div class="empty-state">No merch listed yet. Pick something from the warehouse above.</div>';
                return;
            }

            grid.innerHTML = items.map(item => {
                const cover = item.image && item.image !== 'default_cover.jpg'
                    ? `uploads/covers/${esc(item.image)}`
                    : 'assets/images/default_cover.jpg';
                const sizes = item.sizes || [];
                const sizeSummary = sizes.map(s => `${s.size}:${s.stock}`).join(' ');
                const meta = [item.category, sizeSummary].filter(Boolean).map(esc).join(' • ');
                const soldOut = sizes.length > 0 && !sizes.some(s => Number(s.stock) > 0);
                return `
                    <div class="merch-card${soldOut ? ' out-of-stock' : ''}">
                        <div class="cover-wrapper">
                            <img class="merch-cover" src="${cover}" alt="${esc(item.title)}"
                                 onerror="this.src='assets/images/default_cover.jpg'">
                            <div class="cover-overlay"></div>
                            <div class="price-tag">€${Number(item.price).toFixed(2)}</div>
                        </div>
                        <div class="card-body">
                            <h3 class="card-title">${esc(item.title)}</h3>
                            <p class="card-meta">${meta || '—'}</p>
                            <div class="card-actions">
                                <a href="manage_warehouse.php?edit=${item.product_id}" class="btn-edit">✏ Edit</a>
                                <button class="btn-delete" onclick="openDelete(${item.id}, '${esc(item.title)}')">↩ Unlist</button>
                            </div>
                        </div>
                    </div>`;
            }).join('');
        }

        // ── UNLIST MODAL ────────────────────────────────────────────
        function openDelete(itemId, title) {
            deleteTargetId = itemId;
            document.getElementById('deleteModalText').textContent =
                `Remove "${title}" from the shop? It'll go back to "Available in Warehouse" — stock, sizes and photos stay untouched in the warehouse.`;
            document.getElementById('deleteModal').classList.add('active');
        }

        document.getElementById('cancelDelete').addEventListener('click', () => {
            document.getElementById('deleteModal').classList.remove('active');
            deleteTargetId = null;
        });

        document.getElementById('confirmDelete').addEventListener('click', async () => {
            if (!deleteTargetId) return;
            try {
                const res = await fetch('./backend/delete_merch.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ item_id: deleteTargetId })
                });
                const data = await res.json();
                document.getElementById('deleteModal').classList.remove('active');
                deleteTargetId = null;
                if (data.success) loadAll();
                else alert('Error: ' + data.message);
            } catch (e) {
                alert('Connection error.');
            }
        });

        // Close modals on overlay click
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('active');
        });

        function esc(value) {
            return String(value || '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        loadAll();
    </script>
</body>
</html>
