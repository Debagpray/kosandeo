<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

// Handle Actions (Confirm/Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    if ($action == 'confirm') {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } elseif ($action == 'delete') {
         $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
         $stmt->bind_param("i", $id);
         $stmt->execute();
    }
    
    header("Location: bookings.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pesanan - Admin</title>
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
        
        .user-avatar { width: 35px; height: 35px; background: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #495057; margin-right: 10px; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .bg-soft-warning { background-color: #fff3cd; color: #856404; }
        .bg-soft-success { background-color: #d1e7dd; color: #0f5132; }
        .bg-soft-danger { background-color: #f8d7da; color: #721c24; }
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
                <a href="bookings.php" class="nav-link active">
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
                <h2 class="fw-bold m-0">Kelola Pesanan</h2>
                <p class="text-muted m-0">Pantau dan kelola booking masuk.</p>
            </div>
            <!-- Search wrapper could go here -->
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>ID & Tamu</th>
                            <th>Kamar</th>
                            <th>Tanggal</th>
                            <th>Pembayaran</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT b.*, r.name as room_name 
                                FROM bookings b 
                                JOIN rooms r ON b.room_id = r.id 
                                ORDER BY b.created_at DESC";
                        $result = $conn->query($sql);
                        
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                
                                // Name Logic
                                $displayName = !empty($row['full_name']) ? $row['full_name'] : $row['user_name'];
                                $initial = strtoupper(substr($displayName, 0, 1));
                                
                                // Status
                                $statusBadge = "";
                                if($row['status'] == 'Pending') $statusBadge = "<span class='status-badge bg-soft-warning'>Menunggu</span>";
                                if($row['status'] == 'Confirmed') $statusBadge = "<span class='status-badge bg-soft-success'>Dikonfirmasi</span>";
                                if($row['status'] == 'Cancelled') $statusBadge = "<span class='status-badge bg-soft-danger'>Batal</span>";

                                // Payment
                                $proofLink = "";
                                if (!empty($row['payment_proof'])) {
                                    $proofLink = "<br><a href='../public/{$row['payment_proof']}' target='_blank' class='text-primary small'><i class='fas fa-paperclip'></i> Bukti</a>";
                                }

                                echo "<tr>";
                                echo "<td>
                                        <div class='d-flex align-items-center'>
                                            <div class='text-muted small me-2'>#{$row['id']}</div>
                                            <div>
                                                <div class='fw-bold'>{$displayName}</div>
                                                <small class='text-muted'>{$row['user_name']}</small>
                                            </div>
                                        </div>
                                      </td>";
                                echo "<td>{$row['room_name']}</td>";
                                echo "<td>
                                        <div class='small text-muted'>In: " . date('d/m/y', strtotime($row['check_in_date'])) . "</div>
                                        <div class='small text-muted'>Out: " . date('d/m/y', strtotime($row['check_out_date'])) . "</div>
                                      </td>";
                                echo "<td>
                                        <span class='badge bg-light text-dark border'>{$row['payment_method']}</span>
                                        {$proofLink}
                                      </td>";
                                echo "<td>
                                        <strong>Rp " . number_format($row['total_price']) . "</strong><br>
                                        <small class='text-muted'>{$row['duration_type']}</small>
                                      </td>";
                                echo "<td>{$statusBadge}</td>";
                                echo "<td>
                                        <div class='dropdown'>
                                            <button class='btn btn-light btn-sm' type='button' data-bs-toggle='dropdown'><i class='fas fa-ellipsis-v'></i></button>
                                            <ul class='dropdown-menu dropdown-menu-end border-0 shadow'>
                                                <li><a class='dropdown-item' href='edit_booking.php?id={$row['id']}'><i class='fas fa-edit me-2 text-warning'></i> Edit</a></li>
                                                <li><a class='dropdown-item' href='bookings.php?action=confirm&id={$row['id']}'><i class='fas fa-check me-2 text-success'></i> Konfirmasi</a></li>
                                                <li><hr class='dropdown-divider'></li>
                                                <li><a class='dropdown-item text-danger' href='bookings.php?action=delete&id={$row['id']}' onclick='return confirm(\"Hapus pesanan ini?\")'><i class='fas fa-trash me-2'></i> Hapus</a></li>
                                            </ul>
                                        </div>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-5'>Tidak ada pesanan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
