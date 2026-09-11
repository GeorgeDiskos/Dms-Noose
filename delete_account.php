<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/backend/config/config.php';

$message = "";
$status = "";

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    try {
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE delete_token = :token");
        $stmt->bindParam(':token', $token);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $deleteStmt = $conn->prepare("DELETE FROM users WHERE id = :id");
            $deleteStmt->bindParam(':id', $user['id']);
            $deleteStmt->execute();
            // cart_items / favorites / studio_bookings all have an
            // ON DELETE CASCADE foreign key on user_id -- no separate
            // cleanup needed for those.

            // If the browser confirming the link is the SAME one still
            // logged in as the account that just got deleted, drop that
            // session too -- otherwise it'd keep looking "logged in" as a
            // user_id that no longer exists until it happened to expire.
            if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$user['id']) {
                $_SESSION = array();
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000,
                        $params['path'], $params['domain'],
                        $params['secure'], $params['httponly']
                    );
                }
                session_destroy();
            }

            $status = "success";
            $message = "Account deleted successfully.";
        } else {
            $status = "error";
            $message = "Invalid or expired deletion link.";
        }
    } catch (PDOException $e) {
        $status = "error";
        $message = "Database Error: " . $e->getMessage();
    }
} else {
    $status = "error";
    $message = "No deletion token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Account</title>
    <link rel="stylesheet" href="./styles/homeStyle.css?v=21">
    <style>
        body {
            display: flex;
            flex-direction: column;
        }

        .content-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .info-box {
            background: rgba(13, 2, 33, 0.75);
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            max-width: 450px;
            width: 100%;
        }
        .success-text { color: #16dbf8; text-shadow: 0 0 10px #16dbf8; }
        .error-text { color: #ff3333; text-shadow: 0 0 10px #ff3333; }
    </style>
</head>
<body>

    <div class="content-wrap">
        <div class="info-box" style="border: 2px solid <?php echo $status === 'error' ? '#ff3333' : '#16dbf8'; ?>; box-shadow: 0 0 25px <?php echo $status === 'error' ? '#ff3333' : '#16dbf8'; ?>;">
            <h2 class="title">Account Deletion</h2>

            <p class="<?php echo $status; ?>-text" style="font-size: 18px; margin-bottom: 25px; font-weight: bold;">
                <?php echo htmlspecialchars($message); ?>
            </p>

            <a href="index.html" class="loginBtn" style="display: block; text-align: center; text-decoration: none;">Return to Main Page</a>
        </div>
    </div>
</body>
</html>
