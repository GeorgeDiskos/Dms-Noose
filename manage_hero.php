<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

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
    <title>CYBER-NET | Homepage Hero</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=14">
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

        @media (max-width: 700px) {
            .panel-editors {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="page-container">
        <a href="admin_dashboard.php" class="back-link">← Back to Admin Portal</a>
        <h2>🖼 Homepage Hero</h2>
        <p class="page-description">Set the photo, caption and click-through link for each side of the homepage's split panel.</p>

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
                        <label for="linkRight">Link (where a click goes):</label>
                        <input type="text" id="linkRight" name="link_url" maxlength="255" placeholder="e.g. merch.php or https://...">
                    </div>
                    <button type="submit" class="btn-submit">Save Right Side</button>
                    <div class="panel-msg" id="msgRight"></div>
                </form>
            </div>
        </div>
    </div>

    <script src="scripts/home.js?v=13"></script>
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
