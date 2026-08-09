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
    <title>CYBER-NET | Warehouse Stock</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .page-container {
            max-width: 1000px;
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

        /* PRODUCT LIST */
        .product-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .product-row {
            background: rgba(13,2,33,0.97);
            border: 1px solid rgba(22,219,248,0.25);
            border-radius: 10px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .product-row:hover {
            border-color: #16dbf8;
            box-shadow: 0 0 16px rgba(22,219,248,0.12);
        }

        .product-row.out-of-stock {
            border-color: #ff3333;
            box-shadow: 0 0 12px rgba(255,51,51,0.2);
        }

        .product-row.out-of-stock:hover {
            border-color: #ff3333;
            box-shadow: 0 0 18px rgba(255,51,51,0.4);
        }

        .product-thumb {
            width: 56px;
            height: 56px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid rgba(22,219,248,0.25);
            flex-shrink: 0;
            background: rgba(255,255,255,0.04);
        }

        .product-row-main {
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 1;
            min-width: 220px;
        }

        .photo-count-badge {
            color: #7d7d9c;
            font-size: 10px;
            margin-top: 4px;
        }

        .form-group input[type="file"] {
            padding: 8px;
            color: #b7b7d5;
            font-size: 13px;
        }

        .photo-hint {
            margin: 6px 0 0;
            font-size: 12px;
            color: #7d7d9c;
        }

        .photo-hint.error {
            color: #ff3333;
        }

        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
            gap: 8px;
            margin-bottom: 10px;
        }

        .image-thumb-wrap {
            position: relative;
            aspect-ratio: 1;
        }

        .image-thumb-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid rgba(22,219,248,0.25);
            transition: opacity 0.2s;
        }

        .image-thumb-wrap.marked-remove img {
            opacity: 0.3;
        }

        .image-thumb-remove {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ff3333;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 11px;
            line-height: 1;
        }

        .image-thumb-wrap.marked-remove .image-thumb-remove {
            background: #16dbf8;
            color: #03001e;
        }

        .product-info h3 {
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0 0 6px;
        }

        .product-info .category {
            color: #c088f1;
            font-size: 11px;
            letter-spacing: 1px;
            margin: 0 0 8px;
        }

        .size-pills {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .size-pill {
            background: rgba(22,219,248,0.08);
            border: 1px solid rgba(22,219,248,0.3);
            color: #16dbf8;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .size-pill.out {
            border-color: rgba(255,51,51,0.4);
            color: #ff3333;
            background: rgba(255,51,51,0.08);
        }

        .product-actions {
            display: flex;
            gap: 10px;
            flex-shrink: 0;
        }

        .btn-edit {
            padding: 9px 16px;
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
            padding: 9px 16px;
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
            max-width: 520px;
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group textarea {
            width: 100%;
            padding: 10px;
            background: #0d0221;
            border: 1px solid rgba(22,219,248,0.4);
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 70px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #16dbf8;
        }

        .sizes-section label {
            color: #c088f1;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 10px;
        }

        .size-row {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 8px;
            margin-bottom: 8px;
            align-items: center;
        }

        .size-row input {
            padding: 8px;
            background: #0d0221;
            border: 1px solid rgba(192,136,241,0.3);
            color: #fff;
            border-radius: 4px;
            font-size: 13px;
            width: 100%;
            box-sizing: border-box;
        }

        .size-row input:focus {
            outline: none;
            border-color: #c088f1;
        }

        .btn-remove-size {
            background: none;
            border: 1px solid #ff3333;
            color: #ff3333;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.2s;
        }

        .btn-remove-size:hover {
            background: #ff3333;
            color: #fff;
        }

        .btn-add-size {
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

        .btn-add-size:hover {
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
            <h2>📦 WAREHOUSE STOCK</h2>
            <a href="new_warehouse.php" class="btn-new">+ NEW PRODUCT</a>
        </div>
        <div id="productList" class="product-list">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <button class="modal-close" id="closeEditModal">&times;</button>
            <h3>✏️ EDIT PRODUCT</h3>

            <input type="hidden" id="editProductId">

            <div class="form-group">
                <label>PRODUCT NAME</label>
                <input type="text" id="editName">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>CATEGORY</label>
                    <input type="text" id="editCategory">
                </div>
                <div class="form-group">
                    <label>PRICE (€)</label>
                    <input type="number" id="editPrice" min="0" step="0.01">
                </div>
            </div>

            <div class="form-group">
                <label>DESCRIPTION</label>
                <textarea id="editDescription" placeholder="Material, fit, details..."></textarea>
            </div>

            <div class="sizes-section">
                <label>SIZES &amp; STOCK</label>
                <div id="editSizeList"></div>
                <button type="button" class="btn-add-size" id="addEditSize">+ Add Size</button>
            </div>

            <div class="form-group">
                <label>PHOTOS (click ✕ to remove, up to 10 total)</label>
                <div class="image-grid" id="editImageGrid"></div>
                <input type="file" id="editImages" accept="image/*" multiple>
                <p class="photo-hint" id="editPhotoHint"></p>
            </div>

            <button class="btn-save" id="saveEditBtn">SAVE CHANGES</button>
            <div id="modalMsg"></div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="modal-overlay" id="deleteModal">
        <div class="confirm-modal">
            <h3>⚠ DELETE PRODUCT</h3>
            <p id="deleteModalText">Are you sure you want to delete this product? This action cannot be undone.</p>
            <div class="confirm-actions">
                <button class="btn-cancel" id="cancelDelete">Cancel</button>
                <button class="btn-confirm-delete" id="confirmDelete">DELETE</button>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        let products = [];
        let deleteTargetId = null;

        // ── LOAD PRODUCTS ───────────────────────────────────────────
        async function loadProducts() {
            const list = document.getElementById('productList');
            try {
                const res = await fetch('./backend/get_warehouse.php', { cache: 'no-store' });
                const data = await res.json();
                products = data.products || [];

                if (!products.length) {
                    list.innerHTML = '<div class="empty-state">No products in the warehouse yet. Add one!</div>';
                    return;
                }

                list.innerHTML = products.map(product => {
                    const sizes = product.sizes || [];
                    const pills = sizes.length
                        ? sizes.map(s => `<span class="size-pill ${Number(s.stock) === 0 ? 'out' : ''}">${esc(s.size)}: ${s.stock}</span>`).join('')
                        : '<span class="size-pill out">No sizes yet</span>';
                    const images = product.images || [];
                    const thumbSrc = images.length
                        ? `uploads/covers/${esc(images[0].image)}`
                        : 'assets/images/default_cover.jpg';
                    const soldOut = sizes.length > 0 && !sizes.some(s => Number(s.stock) > 0);
                    return `
                        <div class="product-row${soldOut ? ' out-of-stock' : ''}">
                            <div class="product-row-main">
                                <img class="product-thumb" src="${thumbSrc}" alt="${esc(product.name)}"
                                     onerror="this.src='assets/images/default_cover.jpg'">
                                <div class="product-info">
                                    <h3>${esc(product.name)}</h3>
                                    <p class="category">${esc(product.category || '—')} &nbsp;•&nbsp; €${Number(product.price || 0).toFixed(2)}</p>
                                    <div class="size-pills">${pills}</div>
                                    <p class="photo-count-badge">${images.length} photo${images.length !== 1 ? 's' : ''}</p>
                                </div>
                            </div>
                            <div class="product-actions">
                                <button class="btn-edit" onclick="openEdit(${product.id})">✏ Edit</button>
                                <button class="btn-delete" onclick="openDelete(${product.id}, '${esc(product.name)}')">✕ Delete</button>
                            </div>
                        </div>`;
                }).join('');
            } catch (e) {
                list.innerHTML = '<div class="empty-state">Error loading warehouse stock.</div>';
            }
        }

        // ── EDIT MODAL ──────────────────────────────────────────────
        const MAX_PHOTOS = 10;
        let removedImageIds = [];

        function openEdit(productId) {
            const product = products.find(p => p.id === productId);
            if (!product) return;

            document.getElementById('editProductId').value = productId;
            document.getElementById('editName').value = product.name;
            document.getElementById('editCategory').value = product.category || '';
            document.getElementById('editPrice').value = product.price || 0;
            document.getElementById('editDescription').value = product.description || '';
            document.getElementById('modalMsg').textContent = '';
            document.getElementById('editImages').value = '';

            const sizeList = document.getElementById('editSizeList');
            const sizes = product.sizes && product.sizes.length ? product.sizes : [{ size: '', stock: 0 }];
            sizeList.innerHTML = sizes.map(s => buildSizeRow(s.size, s.stock)).join('');

            removedImageIds = [];
            renderImageGrid(product.images || []);
            updateEditPhotoHint();

            document.getElementById('editModal').classList.add('active');
        }

        function renderImageGrid(images) {
            const grid = document.getElementById('editImageGrid');
            if (!images.length) {
                grid.innerHTML = '<p class="photo-hint">No photos yet.</p>';
                return;
            }
            grid.innerHTML = images.map(img => `
                <div class="image-thumb-wrap" data-image-id="${img.id}">
                    <img src="uploads/covers/${esc(img.image)}" alt="">
                    <button type="button" class="image-thumb-remove" onclick="toggleRemoveImage(this, ${img.id})">✕</button>
                </div>`).join('');
        }

        function toggleRemoveImage(btn, imageId) {
            const wrap = btn.closest('.image-thumb-wrap');
            const idx = removedImageIds.indexOf(imageId);
            if (idx === -1) {
                removedImageIds.push(imageId);
                wrap.classList.add('marked-remove');
                btn.textContent = '↺';
            } else {
                removedImageIds.splice(idx, 1);
                wrap.classList.remove('marked-remove');
                btn.textContent = '✕';
            }
            updateEditPhotoHint();
        }

        function updateEditPhotoHint() {
            const hint = document.getElementById('editPhotoHint');
            const currentCount = document.querySelectorAll('#editImageGrid .image-thumb-wrap').length - removedImageIds.length;
            const newCount = document.getElementById('editImages').files.length;
            const total = currentCount + newCount;

            if (total > MAX_PHOTOS) {
                hint.textContent = `${total} photos total — max ${MAX_PHOTOS}. Remove some or select fewer.`;
                hint.classList.add('error');
            } else {
                hint.textContent = `${currentCount} kept, ${newCount} new (max ${MAX_PHOTOS} total).`;
                hint.classList.remove('error');
            }
        }

        document.getElementById('editImages').addEventListener('change', updateEditPhotoHint);

        function buildSizeRow(size = '', stock = 0) {
            return `
                <div class="size-row">
                    <input type="text" placeholder="Size (e.g. M)" value="${esc(size)}" class="sz-size">
                    <input type="number" placeholder="Stock" min="0" value="${Number(stock) || 0}" class="sz-stock">
                    <button type="button" class="btn-remove-size" onclick="removeSizeRow(this)">✕</button>
                </div>`;
        }

        function removeSizeRow(btn) {
            btn.closest('.size-row').remove();
        }

        document.getElementById('addEditSize').addEventListener('click', () => {
            document.getElementById('editSizeList').insertAdjacentHTML('beforeend', buildSizeRow());
        });

        document.getElementById('closeEditModal').addEventListener('click', () => {
            document.getElementById('editModal').classList.remove('active');
        });

        // ── SAVE EDIT ───────────────────────────────────────────────
        document.getElementById('saveEditBtn').addEventListener('click', async () => {
            const msgDiv = document.getElementById('modalMsg');
            const productId = document.getElementById('editProductId').value;
            const name = document.getElementById('editName').value.trim();

            if (!name) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Product name is required.';
                return;
            }

            const sizes = [];
            document.querySelectorAll('#editSizeList .size-row').forEach(row => {
                const size = row.querySelector('.sz-size').value.trim();
                const stock = row.querySelector('.sz-stock').value;
                if (size) sizes.push({ size, stock: parseInt(stock, 10) || 0 });
            });

            const currentCount = document.querySelectorAll('#editImageGrid .image-thumb-wrap').length - removedImageIds.length;
            const newFiles = Array.from(document.getElementById('editImages').files);
            if (currentCount + newFiles.length > MAX_PHOTOS) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = `Too many photos — max ${MAX_PHOTOS} total.`;
                return;
            }

            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('name', name);
            formData.append('category', document.getElementById('editCategory').value.trim());
            formData.append('price', document.getElementById('editPrice').value);
            formData.append('description', document.getElementById('editDescription').value.trim());
            formData.append('sizes', JSON.stringify(sizes));
            formData.append('remove_image_ids', JSON.stringify(removedImageIds));
            newFiles.slice(0, MAX_PHOTOS - currentCount).forEach(file => {
                formData.append('images[]', file);
            });

            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = 'Saving...';

            try {
                const res = await fetch('./backend/update_warehouse.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = 'Saved successfully!';
                    setTimeout(() => {
                        document.getElementById('editModal').classList.remove('active');
                        loadProducts();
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
        function openDelete(productId, name) {
            deleteTargetId = productId;
            document.getElementById('deleteModalText').textContent =
                `Delete "${name}"? This will also remove it from the shop if it's currently listed. This action cannot be undone.`;
            document.getElementById('deleteModal').classList.add('active');
        }

        document.getElementById('cancelDelete').addEventListener('click', () => {
            document.getElementById('deleteModal').classList.remove('active');
            deleteTargetId = null;
        });

        document.getElementById('confirmDelete').addEventListener('click', async () => {
            if (!deleteTargetId) return;
            try {
                const res = await fetch('./backend/delete_warehouse.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: deleteTargetId })
                });
                const data = await res.json();
                document.getElementById('deleteModal').classList.remove('active');
                deleteTargetId = null;
                if (data.success) loadProducts();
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

        loadProducts().then(() => {
            const editId = new URLSearchParams(window.location.search).get('edit');
            if (editId) openEdit(Number(editId));
        });
    </script>
</body>
</html>
