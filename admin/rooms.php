<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

// Handle Deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM rooms WHERE id = $id");
    header("Location: rooms.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Kamar - Admin</title>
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
        .admin-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }
        
        .table-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            padding: 1.5rem;
        }
        
         .table-custom thead th {
            border-top: none;
            border-bottom: 2px solid #f1f3f5;
            color: #adb5bd;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        
        .table-custom tbody td {
            vertical-align: middle;
            padding: 1rem 0.75rem;
            color: #495057;
            font-weight: 500;
            border-bottom: 1px solid #f8f9fa;
        }

        .btn-action { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; font-size: 0.9rem; }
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
                <a href="rooms.php" class="nav-link active">
                    <i class="fas fa-door-open"></i> <span>Kamar Kost</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link">
                    <i class="fas fa-receipt"></i> <span>Pesanan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link">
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
                <h2 class="fw-bold m-0">Kelola Kamar</h2>
                <p class="text-muted m-0">Tambah, edit, atau hapus unit kamar kost.</p>
            </div>
            <a href="add_room.php" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="fas fa-plus me-2"></i> Tambah Kamar
            </a>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Foto & Nama</th>
                            <th>Harga</th>
                            <th>Lantai</th>
                            <th>Fasilitas</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT * FROM rooms ORDER BY id DESC");
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>
                                        <div class='d-flex align-items-center'>
                                            <img src='../public/{$row['image_main']}' width='60' height='60' class='rounded-3 me-3' style='object-fit:cover' onerror='this.src=\"https://via.placeholder.com/60\"'>
                                            <div>
                                                <div class='fw-bold text-dark'>{$row['name']}</div>
                                                <small class='text-muted'><i class='fas fa-map-marker-alt me-1'></i>{$row['location']}</small>
                                            </div>
                                        </div>
                                      </td>";
                                echo "<td>
                                        <div class='fw-bold text-primary'>Rp " . number_format($row['price_per_day']) . "</div>
                                        <small class='text-muted'>/hari</small>
                                      </td>";
                                echo "<td><span class='badge bg-light text-dark border'>Lantai {$row['floor']}</span></td>";
                                echo "<td><small class='text-muted'>" . substr($row['description'], 0, 50) . "...</small></td>";
                                echo "<td class='text-end'>
                                        <a href='edit_room.php?id={$row['id']}' class='btn btn-action btn-outline-warning me-1'><i class='fas fa-pen'></i></a>
                                        <a href='rooms.php?delete={$row['id']}' class='btn btn-action btn-outline-danger' onclick='return confirm(\"Apakah Anda yakin ingin menghapus kamar ini?\")'><i class='fas fa-trash'></i></a>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-5 text-muted'>
                                    <i class='fas fa-box-open fa-3x mb-3 d-block opacity-25'></i>
                                    Belum ada kamar ditemukan.
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>
