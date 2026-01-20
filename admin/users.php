<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    // Prevent deleting self or admin
    $check = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $res = $check->get_result();
    if($res->num_rows > 0) {
        $user = $res->fetch_assoc();
        if($user['role'] == 'admin') {
             $error_msg = "Tidak dapat menghapus akun Admin utama.";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                header("Location: users.php?msg=deleted");
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Akun - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --sidebar-width: 260px;
            --bg-color: #f8f9fc;
        }
        
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-color); }
        
        /* Sidebar (Same as Dashboard) */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #ffffff;
            box-shadow: 4px 0 10px rgba(0,0,0,0.03);
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 2rem;
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .nav-list { list-style: none; padding: 0 1rem; margin-top: 1rem; }
        .nav-item { margin-bottom: 0.5rem; }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #6c757d;
            border-radius: 12px;
            transition: all 0.2s;
            font-weight: 500;
            text-decoration: none;
        }
        
        .nav-link i { margin-right: 15px; font-size: 1.2rem; width: 25px; text-align: center; }
        .nav-link:hover, .nav-link.active { background-color: #eff2ff; color: var(--primary-color); }
        .nav-link.text-danger:hover { background-color: #fee2e2; color: #dc3545; }
        
        /* Content */
        .admin-content { margin-left: var(--sidebar-width); padding: 2rem; }
        .table-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); padding: 1.5rem; }
        
         .table-custom thead th { border-top: none; border-bottom: 2px solid #f1f3f5; color: #adb5bd; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; }
        .table-custom tbody td { vertical-align: middle; padding: 1rem 0.75rem; color: #495057; font-weight: 500; border-bottom: 1px solid #f8f9fa; }
        
        .user-avatar { width: 40px; height: 40px; background: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #495057; margin-right: 15px; }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-cube me-2"></i> Kosandeo
        </div>
        <ul class="nav-list">
            <li class="nav-item">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="rooms.php" class="nav-link">
                    <i class="fas fa-door-open"></i> <span>Kamar Kost</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link">
                    <i class="fas fa-receipt"></i> <span>Pesanan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link active">
                    <i class="fas fa-users"></i> <span>Pelanggan</span>
                </a>
            </li>
            
            <li class="nav-item" style="margin-top: auto; padding-top: 2rem;">
                <a href="../logout.php" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold m-0">Kelola Akun</h2>
                <p class="text-muted m-0">Daftar pengguna terdaftar di sistem.</p>
            </div>
        </div>

        <?php if(isset($error_msg)): ?>
            <div class="alert alert-danger rounded-3 border-0 shadow-sm"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>User Profile</th>
                            <th>Role</th>
                            <th>Dibuat Pada</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT * FROM users ORDER BY created_at DESC";
                        $result = $conn->query($sql);

                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                $initial = strtoupper(substr($row['username'], 0, 1));
                                
                                echo "<tr>";
                                echo "<td>
                                        <div class='d-flex align-items-center'>
                                            <div class='user-avatar'>{$initial}</div>
                                            <div>
                                                <div class='fw-bold text-dark'>{$row['username']}</div>
                                                <small class='text-muted'>ID: #{$row['id']}</small>
                                            </div>
                                        </div>
                                      </td>";
                                
                                $roleBadge = ($row['role'] == 'admin') ? 'bg-danger' : 'bg-primary';
                                echo "<td><span class='badge {$roleBadge} rounded-pill px-3'>{$row['role']}</span></td>";
                                
                                echo "<td><span class='text-muted small'><i class='far fa-clock me-1'></i> {$row['created_at']}</span></td>";
                                
                                echo "<td class='text-end'>";
                                if($row['role'] !== 'admin') {
                                    echo "<a href='users.php?action=delete&id={$row['id']}' class='btn btn-sm btn-outline-danger rounded-pill px-3' onclick='return confirm(\"Hapus user ini? Data booking mereka akan jadi yatim piatu.\")'><i class='fas fa-trash me-1'></i> Hapus</a>";
                                } else {
                                    echo "<span class='text-muted small'><i class='fas fa-lock'></i> Locked</span>";
                                }
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center py-5'>Tidak ada data pengguna.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
