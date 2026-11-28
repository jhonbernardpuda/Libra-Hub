<?php
// index.php (Login Page)
session_start();
require 'db.php';

// If already logged in, go straight to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 AND deleted_at IS NULL");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Verify the hashed password
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            // Log the activity
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, detail) VALUES (?, 'Login', ?)");
            $logStmt->execute([$user['id'], $user['full_name'] . " signed in."]);

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PLMUN LibSys - Staff Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f5f7fa; 
            height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        .login-card { 
            width: 100%; 
            max-width: 400px; 
            padding: 40px; 
            border-radius: 10px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.05); 
            background: white; 
        }
        /* Custom Pink Button */
        .btn-pink {
            background-color: #E83E8C;
            border-color: #E83E8C;
            color: white;
            font-weight: bold;
        }
        .btn-pink:hover {
            background-color: #D12A75;
            border-color: #D12A75;
            color: white;
        }
    </style>
</head>
<body>

<div class="login-card">
    <!-- Changed text color to pink -->
    <h3 class="text-center fw-bold mb-1" style="color: #E83E8C;">LIBRA-HUB</h3>
    <p class="text-center text-muted mb-4">Staff Sign In</p>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 text-center" style="font-size: 0.9rem;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label text-muted small fw-bold">Username</label>
            <input type="text" class="form-control" name="username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label text-muted small fw-bold">Password</label>
            <input type="password" class="form-control" name="password" required>
        </div>
        <!-- Changed class to btn-pink -->
        <button type="submit" class="btn btn-pink w-100 py-2">Log In</button>
    </form>
</div>

</body>
</html>