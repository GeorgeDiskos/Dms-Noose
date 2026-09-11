<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/backend/config/config.php';

$tokenValid = false;
$token = $_GET['token'] ?? '';

if ($token !== '') {
    try {
        $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = :token");
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        $tokenValid = (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $tokenValid = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Rajdhani:wght@500;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: #050505;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #ffffff;
            padding: 20px;
            font-family: 'Rajdhani', sans-serif;
        }

        .title {
            font-family: 'Orbitron', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #16dbf8;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-shadow: 0 0 5px rgba(22, 219, 248, 0.5);
            margin-bottom: 23px;
            text-align: center;
        }

        .box {
            background: rgba(13, 2, 33, 0.75);
            padding: 40px;
            border-radius: 12px;
            border: 2px solid #16dbf8;
            box-shadow: 0 0 25px #16dbf8, inset 0 0 15px rgba(22, 219, 248, 0.1);
            backdrop-filter: blur(8px);
            width: 100%;
            max-width: 400px;
        }

        .box.error-box {
            border-color: #ff3333;
            box-shadow: 0 0 25px #ff3333, inset 0 0 15px rgba(255, 51, 51, 0.1);
            text-align: center;
        }

        .error-text {
            color: #ff3333;
            text-shadow: 0 0 10px rgba(255, 51, 51, 0.5);
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-family: 'Orbitron', sans-serif;
            font-size: 12px;
            font-weight: 700;
            color: #16dbf8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            margin-top: 18px;
            text-shadow: 0 0 5px rgba(22, 219, 248, 0.5);
        }

        input {
            width: 100%;
            background-color: #0a0015;
            border: 1px solid #c088f1;
            padding: 12px;
            border-radius: 4px;
            color: #fff;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 500;
            letter-spacing: 1px;
            outline: none;
            transition: all 0.3s ease;
        }

        input:focus {
            border-color: #16dbf8;
            box-shadow: 0 0 12px #16dbf8, inset 0 0 4px #16dbf8;
            background-color: #0d0221;
        }

        p.field-error {
            font-size: 13px;
            margin-top: 5px;
            font-weight: 700;
            color: #ff3333;
            text-shadow: 0 0 5px rgba(255, 51, 51, 0.5);
            min-height: 16px;
        }

        button {
            width: 100%;
            padding: 14px;
            background-color: transparent;
            border: 2px solid #c088f1;
            color: #c088f1;
            font-family: 'Orbitron', sans-serif;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 24px;
            box-shadow: 0 0 8px rgba(192, 136, 241, 0.3);
            transition: all 0.3s ease;
        }

        button:hover {
            background-color: #c088f1;
            color: #03001e;
            box-shadow: 0 0 25px #c088f1, 0 0 5px #c088f1;
            transform: translateY(-2px);
        }

        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        #formStatus {
            margin-top: 16px;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            min-height: 18px;
            color: #ff3333;
            text-shadow: 0 0 5px rgba(255, 51, 51, 0.5);
        }

        a.link-btn {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #16dbf8;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>

    <?php if (!$tokenValid): ?>
        <div class="box error-box">
            <h1 class="title">Reset Password</h1>
            <p class="error-text">Invalid or expired reset link.</p>
            <a href="index.html" class="link-btn">Return to Main Page</a>
        </div>
    <?php else: ?>
        <h1 class="title">Set a New Password</h1>
        <form id="resetPasswordForm" autocomplete="off">
            <input type="hidden" id="token" value="<?php echo htmlspecialchars($token); ?>">

            <label for="password">New Password:</label>
            <input type="password" id="password" autocomplete="new-password" required>
            <p id="passwordError" class="field-error"></p>

            <label for="confirmPassword">Confirm New Password:</label>
            <input type="password" id="confirmPassword" autocomplete="new-password" required>
            <p id="confirmPasswordError" class="field-error"></p>

            <button type="submit" id="changePasswordBtn">Change Password</button>
            <p id="formStatus"></p>
        </form>
    <?php endif; ?>

    <script>
        const form = document.getElementById('resetPasswordForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const token = document.getElementById('token').value;
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                const passwordError = document.getElementById('passwordError');
                const confirmPasswordError = document.getElementById('confirmPasswordError');
                const formStatus = document.getElementById('formStatus');
                const submitBtn = document.getElementById('changePasswordBtn');

                passwordError.textContent = '';
                confirmPasswordError.textContent = '';
                formStatus.textContent = '';

                // Same rules as Register.html (scripts/register.js), so the
                // password requirements read the same everywhere on the site.
                if (password.length < 8) {
                    passwordError.textContent = 'Password must have more than 8 characters';
                    return;
                }
                if (!/[A-ZΑ-Ω]/.test(password)) {
                    passwordError.textContent = 'Password must contain at least 1 capital character.';
                    return;
                }
                if (!/[0-9]/.test(password)) {
                    passwordError.textContent = 'Password must contain at least 1 number.';
                    return;
                }
                const symbolMatches = password.match(/[-!#$%&()\[\]]/g) || [];
                if (symbolMatches.length < 2) {
                    passwordError.textContent = 'Password must contain at least 2 of the following symbols: -!#$%&()[]';
                    return;
                }
                if (password !== confirmPassword) {
                    confirmPasswordError.textContent = 'Passwords do not match';
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.textContent = 'Changing...';

                fetch('./backend/complete_password_reset.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token, password, confirmPassword })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            window.location.href = 'password_changed.php';
                        } else {
                            formStatus.textContent = data.message;
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Change Password';
                        }
                    })
                    .catch(() => {
                        formStatus.textContent = 'A network error occurred. Please try again.';
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Change Password';
                    });
            });
        }
    </script>
</body>
</html>
