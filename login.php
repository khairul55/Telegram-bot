<?php
session_start();
require_once __DIR__ . '/../functions.php';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $stored = getSetting('admin_password');
    if ($password === $stored) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid password!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
        }
        .login-box {
            background: white; border-radius: 16px; padding: 40px;
            width: 90%; max-width: 400px; box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }
        .login-box h1 { text-align: center; margin-bottom: 8px; font-size: 24px; }
        .login-box p { text-align: center; color: #64748b; margin-bottom: 25px; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 14px; }
        .form-group input {
            width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0;
            border-radius: 10px; font-size: 15px; transition: 0.2s;
        }
        .form-group input:focus { border-color: #6366f1; outline: none; }
        .btn-login {
            width: 100%; padding: 12px; background: #6366f1; color: white;
            border: none; border-radius: 10px; font-size: 16px; font-weight: 600;
            cursor: pointer; transition: 0.2s;
        }
        .btn-login:hover { background: #4f46e5; }
        .error { background: #fecaca; color: #dc2626; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; text-align: center; }
    </style>
</head>
<body>
<div class="login-box">
    <h1>🤖 Admin Panel</h1>
    <p>Earning Bot Management</p>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter admin password" required autofocus>
        </div>
        <button type="submit" class="btn-login">Login</button>
    </form>
</div>
</body>
</html>
