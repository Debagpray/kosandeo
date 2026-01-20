<?php
require_once 'src/Auth/AuthController.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController($conn);
    $result = $auth->login($_POST['username'], $_POST['password']);
    
    if ($result['status']) {
        if ($result['role'] === 'admin') {
            header("Location: admin/index.php");
            exit();
        } else {
            $message = "Access Denied: You are not an Admin.";
            session_destroy(); // Logout immediately if not admin
        }
    } else {
        $message = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Kosandeo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
    <style>
        body { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); } /* Distinct Dark Blue theme for Admin */
        .admin-card { background: rgba(255, 255, 255, 0.95); border-top: 5px solid #0d6efd; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="col-md-4">
        <div class="card admin-card shadow-lg p-4">
            <h2 class="text-center mb-4 fw-bold text-primary">Login Admin</h2>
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
                <button type="submit" class="btn btn-primary w-100">Masuk ke Dashboard</button>
                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none text-muted small">Bukan admin? Login Pengguna di sini</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
