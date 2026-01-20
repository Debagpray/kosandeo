<?php
require_once 'src/Auth/AuthController.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController($conn);
    $result = $auth->login($_POST['username'], $_POST['password']);
    
    if ($result['status']) {
        if ($result['role'] === 'user') {
            header("Location: index.php");
            exit();
        } else {
             $message = "Please use the Admin Login page.";
             session_destroy();
        }
    } else {
        $message = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kosandeo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="col-md-4">
        <div class="card glass-card p-4">
            <h2 class="text-center mb-4">Login Pengguna</h2>
            <?php if ($message): ?>
                <div class="alert alert-danger"><?php echo $message; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success w-100">Masuk</button>
                <div class="text-center mt-3">
                    <a href="register.php" class="text-decoration-none">Buat Akun Baru</a>
                    <br>
                    <a href="admin_login.php" class="text-decoration-none text-muted small">Login Admin</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
