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
    <title>CYBER-NET | New Merch Item</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=10">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
        }

        .page-container {
            max-width: 680px;
            margin: 40px auto;
            padding: 25px;
            background: rgba(13, 2, 33, 0.95);
            border: 1px solid #16dbf8;
            box-shadow: 0 0 24px rgba(22, 219, 248, 0.2);
            border-radius: 10px;
        }

        .page-container h2 {
            color: #16dbf8;
            text-align: center;
            margin-bottom: 8px;
        }

        .page-description {
            text-align: center;
            color: #b7b7d5;
            margin-bottom: 24px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #ff3333;
            text-decoration: none;
            font-weight: bold;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #16dbf8;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            background: #0d0221;
            border: 1px solid #16dbf8;
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .size-entry {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 10px;
            margin-bottom: 10px;
        }

        .size-entry input {
            width: 100%;
        }

        .add-size-btn {
            margin-top: 4px;
            background: transparent;
            border: 1px solid #16dbf8;
            color: #16dbf8;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }

        .remove-size-btn {
            background: transparent;
            border: 1px solid #ff3333;
            color: #ff3333;
            padding: 0 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .remove-size-btn:hover {
            background: #ff3333;
            color: #fff;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #ff3333;
            color: #fff;
            border: none;
            font-weight: bold;
            font-size: 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #cc0000;
            box-shadow: 0 0 12px #ff3333;
        }

        #msg {
            margin-top: 16px;
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="page-container">
        <a href="admin_dashboard.php" class="back-link">← Back to Admin Portal</a>
        <h2>👕 Add New Merch Item</h2>
        <p class="page-description">List a new apparel or gear item for sale.</p>

        <form id="createMerchForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Item Name:</label>
                <input type="text" id="title" name="title" required placeholder="e.g. Cyber-Net Logo Tee">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category">Category:</label>
                    <input type="text" id="category" name="category" placeholder="e.g. T-Shirt, Hoodie, Cap">
                </div>
                <div class="form-group">
                    <label for="price">Price (€):</label>
                    <input type="number" id="price" name="price" min="0" step="0.01" value="0" required>
                </div>
            </div>

            <div class="form-group">
                <label>Sizes &amp; Stock</label>
                <div id="sizeFields">
                    <div class="size-entry">
                        <input type="text" placeholder="Size (e.g. M)" class="sz-size">
                        <input type="number" placeholder="Stock" min="0" value="0" class="sz-stock">
                        <button type="button" class="remove-size-btn" onclick="removeSizeRow(this)">✕</button>
                    </div>
                </div>
                <button type="button" class="add-size-btn" id="addSizeBtn">+ Add another size</button>
            </div>

            <div class="form-group">
                <label for="description">Description (Optional):</label>
                <textarea id="description" name="description" placeholder="Material, fit, details..."></textarea>
            </div>

            <div class="form-group">
                <label for="image">Product Image:</label>
                <input type="file" id="image" name="image" accept="image/*">
            </div>

            <button type="submit" class="btn-submit">Add to Merch Store</button>
        </form>

        <div id="msg"></div>
    </div>

    <script src="scripts/home.js?v=10"></script>
    <script>
        function buildSizeRow() {
            return `
                <div class="size-entry">
                    <input type="text" placeholder="Size (e.g. M)" class="sz-size">
                    <input type="number" placeholder="Stock" min="0" value="0" class="sz-stock">
                    <button type="button" class="remove-size-btn" onclick="removeSizeRow(this)">✕</button>
                </div>`;
        }

        function removeSizeRow(btn) {
            btn.closest('.size-entry').remove();
        }

        document.getElementById('addSizeBtn').addEventListener('click', () => {
            document.getElementById('sizeFields').insertAdjacentHTML('beforeend', buildSizeRow());
        });

        document.getElementById('createMerchForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const msgDiv = document.getElementById('msg');

            const sizes = [];
            document.querySelectorAll('#sizeFields .size-entry').forEach(row => {
                const size = row.querySelector('.sz-size').value.trim();
                const stock = row.querySelector('.sz-stock').value;
                if (size) sizes.push({ size, stock: parseInt(stock, 10) || 0 });
            });
            formData.append('sizes', JSON.stringify(sizes));

            fetch('./backend/create_merch.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = data.message;
                    this.reset();
                    document.getElementById('sizeFields').innerHTML = buildSizeRow();
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message;
                }
            })
            .catch(() => {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'An error occurred while adding the item.';
            });
        });
    </script>
</body>
</html>
