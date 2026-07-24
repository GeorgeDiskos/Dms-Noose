<?php
session_start();
$role = strtolower($_SESSION['role'] ?? 'user');
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $role !== 'admin') {
    header("Location: index.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBER-NET | Manage Merch</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=10">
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

        /* MERCH CARDS */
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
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

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #16dbf8;
        }

        .form-group input[type="file"] {
            color: #b7b7d5;
            font-size: 13px;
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
<body>
    <div id="global-navbar"></div>

    <div class="page-container">
        <div class="page-header">
            <h2>👕 MANAGE MERCH</h2>
            <a href="new_merch.php" class="btn-new">+ NEW ITEM</a>
        </div>
        <div id="merchGrid" class="merch-grid">
            <div class="empty-state">Loading...</div>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <button class="modal-close" id="closeEditModal">&times;</button>
            <h3>✏️ EDIT ITEM</h3>

            <input type="hidden" id="editItemId">

            <div class="form-group">
                <label>ITEM NAME</label>
                <input type="text" id="editTitle">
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

            <div class="sizes-section">
                <label>SIZES &amp; STOCK</label>
                <div id="editSizeList"></div>
                <button type="button" class="btn-add-size" id="addEditSize">+ Add Size</button>
            </div>

            <div class="form-group">
                <label>DESCRIPTION</label>
                <textarea id="editDescription"></textarea>
            </div>

            <div class="form-group">
                <label>PRODUCT IMAGE (αφήστε κενό για να κρατήσετε την υπάρχουσα)</label>
                <input type="file" id="editImage" accept="image/*">
            </div>

            <button class="btn-save" id="saveEditBtn">SAVE CHANGES</button>
            <div id="modalMsg"></div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="modal-overlay" id="deleteModal">
        <div class="confirm-modal">
            <h3>⚠ DELETE ITEM</h3>
            <p id="deleteModalText">Are you sure you want to delete this item? This action cannot be undone.</p>
            <div class="confirm-actions">
                <button class="btn-cancel" id="cancelDelete">Cancel</button>
                <button class="btn-confirm-delete" id="confirmDelete">DELETE</button>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=10"></script>
    <script>
        let items = [];
        let deleteTargetId = null;

        // ── LOAD MERCH ──────────────────────────────────────────────
        async function loadMerch() {
            const grid = document.getElementById('merchGrid');
            try {
                const res = await fetch('./backend/get_merch.php', { cache: 'no-store' });
                const data = await res.json();
                items = data.items || [];

                if (!items.length) {
                    grid.innerHTML = '<div class="empty-state">No merch yet. Add one!</div>';
                    return;
                }

                grid.innerHTML = items.map(item => {
                    const cover = item.image && item.image !== 'default_cover.jpg'
                        ? `uploads/covers/${esc(item.image)}`
                        : 'assets/images/default_cover.jpg';
                    const sizeSummary = (item.sizes || []).map(s => `${s.size}:${s.stock}`).join(' ');
                    const meta = [item.category, sizeSummary].filter(Boolean).map(esc).join(' • ');
                    return `
                        <div class="merch-card">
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
                                    <button class="btn-edit" onclick="openEdit(${item.id})">✏ Edit</button>
                                    <button class="btn-delete" onclick="openDelete(${item.id}, '${esc(item.title)}')">✕ Delete</button>
                                </div>
                            </div>
                        </div>`;
                }).join('');
            } catch (e) {
                grid.innerHTML = '<div class="empty-state">Error loading merch.</div>';
            }
        }

        // ── EDIT MODAL ──────────────────────────────────────────────
        function openEdit(itemId) {
            const item = items.find(i => i.id === itemId);
            if (!item) return;

            document.getElementById('editItemId').value = itemId;
            document.getElementById('editTitle').value = item.title;
            document.getElementById('editCategory').value = item.category || '';
            document.getElementById('editPrice').value = item.price;
            document.getElementById('editDescription').value = item.description || '';
            document.getElementById('editImage').value = '';
            document.getElementById('modalMsg').textContent = '';

            const sizeList = document.getElementById('editSizeList');
            const sizes = item.sizes && item.sizes.length ? item.sizes : [{ size: '', stock: 0 }];
            sizeList.innerHTML = sizes.map(s => buildSizeRow(s.size, s.stock)).join('');

            document.getElementById('editModal').classList.add('active');
        }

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
            const itemId = document.getElementById('editItemId').value;
            const title = document.getElementById('editTitle').value.trim();
            const price = document.getElementById('editPrice').value;

            if (!title) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Title is required.';
                return;
            }

            const formData = new FormData();
            formData.append('item_id', itemId);
            formData.append('title', title);
            formData.append('category', document.getElementById('editCategory').value.trim());
            formData.append('price', price);
            formData.append('description', document.getElementById('editDescription').value.trim());

            const sizes = [];
            document.querySelectorAll('#editSizeList .size-row').forEach(row => {
                const size = row.querySelector('.sz-size').value.trim();
                const stock = row.querySelector('.sz-stock').value;
                if (size) sizes.push({ size, stock: parseInt(stock, 10) || 0 });
            });
            formData.append('sizes', JSON.stringify(sizes));

            const imageFile = document.getElementById('editImage').files[0];
            if (imageFile) formData.append('image', imageFile);

            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = 'Saving...';

            try {
                const res = await fetch('./backend/update_merch.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = 'Saved successfully!';
                    setTimeout(() => {
                        document.getElementById('editModal').classList.remove('active');
                        loadMerch();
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
        function openDelete(itemId, title) {
            deleteTargetId = itemId;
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
                const res = await fetch('./backend/delete_merch.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ item_id: deleteTargetId })
                });
                const data = await res.json();
                document.getElementById('deleteModal').classList.remove('active');
                deleteTargetId = null;
                if (data.success) loadMerch();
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

        loadMerch();
    </script>
</body>
</html>
