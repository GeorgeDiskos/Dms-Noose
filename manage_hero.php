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
    <title>CYBER-NET | Homepage Content</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
        }

        .page-container {
            max-width: 900px;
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

        .panel-editors {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .panel-editor {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(192, 136, 241, 0.4);
            border-radius: 8px;
            padding: 18px;
        }

        .panel-editor h3 {
            color: #c088f1;
            margin: 0 0 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 15px;
        }

        .panel-preview {
            width: 100%;
            height: 140px;
            border-radius: 6px;
            background-size: cover;
            background-position: center;
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(22, 219, 248, 0.25);
            margin-bottom: 14px;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #16dbf8;
            font-weight: bold;
            font-size: 13px;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            background: #0d0221;
            border: 1px solid #16dbf8;
            color: #fff;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .btn-submit {
            width: 100%;
            padding: 11px;
            background: #ff3333;
            color: #fff;
            border: none;
            font-weight: bold;
            font-size: 14px;
            border-radius: 4px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #cc0000;
            box-shadow: 0 0 12px #ff3333;
        }

        .panel-msg {
            margin-top: 10px;
            text-align: center;
            font-weight: bold;
            font-size: 13px;
            min-height: 16px;
        }

        .section-heading {
            color: #16dbf8;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 14px;
            margin: 36px 0 14px;
            padding-top: 20px;
            border-top: 1px solid rgba(22, 219, 248, 0.2);
        }

        .feature-editors {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .feature-editor {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(22, 219, 248, 0.3);
            border-radius: 8px;
            padding: 16px;
        }

        .feature-editor h3 {
            color: #16dbf8;
            margin: 0 0 12px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .feature-actions {
            display: flex;
            gap: 10px;
        }

        .feature-actions .btn-submit {
            flex: 1;
        }

        .btn-delete-feature {
            padding: 11px 14px;
            background: transparent;
            border: 1px solid #ff3333;
            color: #ff3333;
            border-radius: 4px;
            font-weight: bold;
            font-size: 13px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-delete-feature:hover {
            background: #ff3333;
            color: #fff;
        }

        .add-feature-editor {
            margin-top: 20px;
            border-color: rgba(0, 255, 102, 0.4);
        }

        @media (max-width: 700px) {
            .panel-editors {
                grid-template-columns: 1fr;
            }

            .feature-editors {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body data-protected="true">
    <div id="global-navbar"></div>

    <div class="page-container">
        <a href="admin_dashboard.php" class="back-link">← Back to Admin Portal</a>
        <h2>🖼 Homepage Content</h2>
        <p class="page-description">Edit everything shown on the homepage — the split hero panel and the feature cards below it.</p>

        <h3 class="section-heading">Hero Panel</h3>
        <div class="panel-editors">
            <div class="panel-editor">
                <h3>Left Side</h3>
                <form class="panel-form" data-side="left" enctype="multipart/form-data">
                    <div class="panel-preview" id="previewLeft"></div>
                    <div class="form-group">
                        <label for="imageLeft">Photo:</label>
                        <input type="file" id="imageLeft" name="image" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label for="captionLeft">Caption:</label>
                        <input type="text" id="captionLeft" name="caption" maxlength="150" placeholder="e.g. Explore the Sound">
                    </div>
                    <div class="form-group">
                        <label for="descriptionLeft">Hover description (shown when the photo blurs on hover):</label>
                        <input type="text" id="descriptionLeft" name="description" maxlength="300" placeholder="e.g. Browse and buy exclusive beats">
                    </div>
                    <div class="form-group">
                        <label for="linkLeft">Link (where a click goes):</label>
                        <input type="text" id="linkLeft" name="link_url" maxlength="255" placeholder="e.g. shop.php or https://...">
                    </div>
                    <button type="submit" class="btn-submit">Save Left Side</button>
                    <div class="panel-msg" id="msgLeft"></div>
                </form>
            </div>

            <div class="panel-editor">
                <h3>Right Side</h3>
                <form class="panel-form" data-side="right" enctype="multipart/form-data">
                    <div class="panel-preview" id="previewRight"></div>
                    <div class="form-group">
                        <label for="imageRight">Photo:</label>
                        <input type="file" id="imageRight" name="image" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label for="captionRight">Caption:</label>
                        <input type="text" id="captionRight" name="caption" maxlength="150" placeholder="e.g. Feel the Movement">
                    </div>
                    <div class="form-group">
                        <label for="descriptionRight">Hover description (shown when the photo blurs on hover):</label>
                        <input type="text" id="descriptionRight" name="description" maxlength="300" placeholder="e.g. Grab official merch and apparel">
                    </div>
                    <div class="form-group">
                        <label for="linkRight">Link (where a click goes):</label>
                        <input type="text" id="linkRight" name="link_url" maxlength="255" placeholder="e.g. merch.php or https://...">
                    </div>
                    <button type="submit" class="btn-submit">Save Right Side</button>
                    <div class="panel-msg" id="msgRight"></div>
                </form>
            </div>
        </div>

        <h3 class="section-heading">Feature Cards</h3>
        <div class="feature-editors" id="featureEditors"></div>

        <div class="feature-editor add-feature-editor">
            <h3>+ Add New Card</h3>
            <div class="panel-preview" id="newFeatPreview"></div>
            <div class="form-group">
                <label for="newFeatImage">Photo:</label>
                <input type="file" id="newFeatImage" accept="image/*">
            </div>
            <div class="form-group">
                <label for="newFeatTitle">Title (shown without hovering):</label>
                <input type="text" id="newFeatTitle" maxlength="100" placeholder="Card title">
            </div>
            <div class="form-group">
                <label for="newFeatDesc">Hover description (shown when the photo blurs on hover):</label>
                <input type="text" id="newFeatDesc" maxlength="300" placeholder="Short description">
            </div>
            <div class="form-group">
                <label for="newFeatLink">Link (where a click goes):</label>
                <input type="text" id="newFeatLink" maxlength="255" placeholder="e.g. shop.php or https://...">
            </div>
            <button type="button" class="btn-submit" id="addFeatureBtn">+ Add Card</button>
            <div class="panel-msg" id="addFeatureMsg"></div>
        </div>
    </div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        function capitalize(s) {
            return s.charAt(0).toUpperCase() + s.slice(1);
        }

        async function loadPanels() {
            try {
                const res = await fetch('./backend/get_hero.php', { cache: 'no-store' });
                const data = await res.json();
                if (!data.success) return;

                ['left', 'right'].forEach(side => {
                    const panel = data.panels[side];
                    const label = capitalize(side);
                    if (!panel) return;

                    document.getElementById('caption' + label).value = panel.caption || '';
                    document.getElementById('description' + label).value = panel.description || '';
                    document.getElementById('link' + label).value = panel.link_url || '';

                    const preview = document.getElementById('preview' + label);
                    if (panel.image) {
                        preview.style.backgroundImage = `url('uploads/covers/${panel.image}')`;
                    }
                });
            } catch (e) {
                // Leave the forms empty — admin can still fill them in and save.
            }
        }

        function escapeAttr(value) {
            return String(value || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        async function loadFeatures() {
            const container = document.getElementById('featureEditors');
            try {
                const res = await fetch('./backend/get_features.php', { cache: 'no-store' });
                const data = await res.json();
                if (!data.success) return;

                if (!data.cards.length) {
                    container.innerHTML = '<p style="color:#7d7d9c;">No feature cards yet — add one below.</p>';
                    return;
                }

                container.innerHTML = data.cards.map(card => `
                    <div class="feature-editor" data-id="${card.id}">
                        <div class="panel-preview" ${card.image ? `style="background-image:url('uploads/covers/${card.image}')"` : ''}></div>
                        <div class="form-group">
                            <label>Photo:</label>
                            <input type="file" class="feat-image" accept="image/*">
                        </div>
                        <div class="form-group">
                            <label>Title (shown without hovering):</label>
                            <input type="text" class="feat-title" maxlength="100" value="${escapeAttr(card.title)}">
                        </div>
                        <div class="form-group">
                            <label>Hover description (shown when the photo blurs on hover):</label>
                            <input type="text" class="feat-desc" maxlength="300" value="${escapeAttr(card.description)}">
                        </div>
                        <div class="form-group">
                            <label>Link (where a click goes):</label>
                            <input type="text" class="feat-link" maxlength="255" value="${escapeAttr(card.link_url)}" placeholder="e.g. shop.php or https://...">
                        </div>
                        <div class="feature-actions">
                            <button type="button" class="btn-submit btn-save-feature">Save</button>
                            <button type="button" class="btn-delete-feature">🗑 Delete</button>
                        </div>
                        <div class="panel-msg"></div>
                    </div>`).join('');

                container.querySelectorAll('.feat-image').forEach(input => {
                    input.addEventListener('change', function() {
                        if (!this.files[0]) return;
                        const preview = this.closest('.feature-editor').querySelector('.panel-preview');
                        preview.style.backgroundImage = `url('${URL.createObjectURL(this.files[0])}')`;
                    });
                });
            } catch (e) {
                container.innerHTML = '<p style="color:#ff3333;">Could not load feature cards.</p>';
            }
        }

        document.getElementById('featureEditors').addEventListener('click', async function(e) {
            const editor = e.target.closest('.feature-editor');
            if (!editor) return;
            const id = editor.dataset.id;
            const msgDiv = editor.querySelector('.panel-msg');

            if (e.target.classList.contains('btn-save-feature')) {
                const formData = new FormData();
                formData.set('id', id);
                formData.set('title', editor.querySelector('.feat-title').value);
                formData.set('description', editor.querySelector('.feat-desc').value);
                formData.set('link_url', editor.querySelector('.feat-link').value);
                const imageFile = editor.querySelector('.feat-image').files[0];
                if (imageFile) formData.set('image', imageFile);

                msgDiv.style.color = '#16dbf8';
                msgDiv.textContent = 'Saving...';

                try {
                    const res = await fetch('./backend/update_feature.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    if (data.success) {
                        msgDiv.style.color = '#00ff66';
                        msgDiv.textContent = 'Saved!';
                    } else {
                        msgDiv.style.color = '#ff3333';
                        msgDiv.textContent = data.message;
                    }
                } catch (err) {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = 'Connection error.';
                }
            }

            if (e.target.classList.contains('btn-delete-feature')) {
                if (!confirm('Delete this card?')) return;

                try {
                    const res = await fetch('./backend/delete_feature.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: Number(id) })
                    });
                    const data = await res.json();
                    if (data.success) {
                        loadFeatures();
                    } else {
                        alert(data.message);
                    }
                } catch (err) {
                    alert('Connection error.');
                }
            }
        });

        document.getElementById('newFeatImage').addEventListener('change', function() {
            if (!this.files[0]) return;
            document.getElementById('newFeatPreview').style.backgroundImage = `url('${URL.createObjectURL(this.files[0])}')`;
        });

        document.getElementById('addFeatureBtn').addEventListener('click', async function() {
            const title = document.getElementById('newFeatTitle').value;
            const description = document.getElementById('newFeatDesc').value;
            const linkUrl = document.getElementById('newFeatLink').value;
            const imageFile = document.getElementById('newFeatImage').files[0];
            const msgDiv = document.getElementById('addFeatureMsg');

            if (!title.trim()) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Title is required.';
                return;
            }

            const formData = new FormData();
            formData.set('title', title);
            formData.set('description', description);
            formData.set('link_url', linkUrl);
            if (imageFile) formData.set('image', imageFile);

            msgDiv.style.color = '#16dbf8';
            msgDiv.textContent = 'Adding...';

            try {
                const res = await fetch('./backend/create_feature.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    msgDiv.style.color = '#00ff66';
                    msgDiv.textContent = 'Added!';
                    document.getElementById('newFeatTitle').value = '';
                    document.getElementById('newFeatDesc').value = '';
                    document.getElementById('newFeatLink').value = '';
                    document.getElementById('newFeatImage').value = '';
                    document.getElementById('newFeatPreview').style.backgroundImage = '';
                    loadFeatures();
                } else {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = data.message;
                }
            } catch (err) {
                msgDiv.style.color = '#ff3333';
                msgDiv.textContent = 'Connection error.';
            }
        });

        loadFeatures();

        document.querySelectorAll('.panel-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const side = this.dataset.side;
                const label = capitalize(side);
                const msgDiv = document.getElementById('msg' + label);

                const formData = new FormData(this);
                formData.set('side', side);

                msgDiv.style.color = '#16dbf8';
                msgDiv.textContent = 'Saving...';

                try {
                    const res = await fetch('./backend/update_hero.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();

                    if (data.success) {
                        msgDiv.style.color = '#00ff66';
                        msgDiv.textContent = 'Saved!';
                        loadPanels();
                    } else {
                        msgDiv.style.color = '#ff3333';
                        msgDiv.textContent = data.message;
                    }
                } catch (err) {
                    msgDiv.style.color = '#ff3333';
                    msgDiv.textContent = 'Connection error.';
                }
            });
        });

        loadPanels();
    </script>
</body>
</html>
