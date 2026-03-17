<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$remembered_email = '';

if (isset($_COOKIE['last_email'])) {
    $remembered_email = sanitize($_COOKIE['last_email']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = isset($_POST['remember_me']);

    if (empty($email) || empty($password)) {
        $error = "Email at password ay required!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];

            if ($remember) {
                setcookie('last_email', $email, time() + (86400 * 7), '/');
            } else {
                setcookie('last_email', '', time() - 3600, '/');
            }

            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Mali ang email o password!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Clinic Appointment System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #10B981 0%, #3B82F6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 420px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #1F2937; font-size: 28px; }
        .header p { color: #718096; margin-top: 8px; font-size: 13px; }
        .header .icon { font-size: 55px; margin-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 6px; color: #4a5568; font-weight: 600; font-size: 14px; }
        input[type="email"], input[type="password"] { width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 15px; transition: border-color 0.3s; }
        input:focus { outline: none; border-color: #10B981; }
        .remember-row { display: flex; align-items: center; gap: 8px; margin-bottom: 20px; }
        .remember-row label { margin: 0; font-size: 14px; color: #718096; cursor: pointer; }
        .btn { width: 100%; padding: 14px; background: linear-gradient(135deg, #10B981, #3B82F6); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: opacity 0.3s; }
        .btn:hover { opacity: 0.9; }
        .alert-error { padding: 12px 15px; background: #fed7d7; color: #9b2c2c; border-left: 4px solid #fc8181; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .register-link { text-align: center; margin-top: 20px; color: #718096; font-size: 14px; }
        .register-link a { color: #10B981; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="icon">🏥</div>
            <h1>Welcome Back!</h1>
            <p>Clinic Appointment Management System</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">⚠️ <?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= $remembered_email ?>" placeholder="Enter your email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <div class="remember-row">
                <input type="checkbox" id="remember_me" name="remember_me" <?= $remembered_email ? 'checked' : '' ?>>
                <label for="remember_me">Remember Me (7 days)</label>
            </div>
            <button type="submit" class="btn">🔐 Login</button>
        </form>

        <div class="register-link">
            Wala pang account? <a href="register.php">Register dito</a>
        </div>
    </div>
</body>
</html>