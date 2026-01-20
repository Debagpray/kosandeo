<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard Preview</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --sidebar-width: 260px;
            --bg-color: #f8f9fc;
        }
        
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-color); }
        
        /* Sidebar Styling */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #ffffff;
            box-shadow: 4px 0 10px rgba(0,0,0,0.03);
            z-index: 1000;
            transition: all 0.3s ease;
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
        
        /* Main Content */
        .admin-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }
        
        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            transition: transform 0.2s;
            border: none;
            position: relative;
            overflow: hidden;
            height: 100%;
        }
        .stat-card:hover { transform: translateY(-5px); }
        
        .stat-icon-bg {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 8rem;
            opacity: 0.1;
            transform: rotate(-15deg);
        }
        
        .stat-title { font-size: 0.9rem; color: #6c757d; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 2.5rem; font-weight: 700; color: #212529; margin: 10px 0; }
        
        /* Gradients */
        .bg-gradient-blue { background: linear-gradient(45deg, #4361ee, #4cc9f0); color: white !important; }
        .bg-gradient-green { background: linear-gradient(45deg, #2ec4b6, #cbf3f0); color: white !important; } /* Adjusted green */
        .bg-gradient-orange { background: linear-gradient(45deg, #ff9f1c, #ffbf69); color: white !important; }
        .bg-gradient-purple { background: linear-gradient(45deg, #7209b7, #b5179e); color: white !important; }
        
        .text-white .stat-title, .text-white .stat-value { color: white !important; }
        
        /* Recent Orders Table */
        .table-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            padding: 1.5rem;
            margin-top: 2rem;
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
        
        .user-avatar { width: 40px; height: 40px; background: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #495057; margin-right: 15px; }
        
        .status-badge { padding: 8px 15px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .bg-soft-warning { background-color: #fff3cd; color: #856404; }
        .bg-soft-success { background-color: #d1e7dd; color: #0f5132; }
        
        /* Responsive */
        @media (max-width: 991px) {
            .sidebar { left: -260px; }
            .sidebar.active { left: 0; }
            .admin-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-cube me-2"></i> Kosandeo
        </div>
        <ul class="nav-list">
            <li class="nav-item">
                <a href="index.php" class="nav-link active">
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
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold m-0">Dashboard Overview</h2>
                <p class="text-muted m-0">Selamat datang kembali, Admin!</p>
            </div>
            <div class="d-flex align-items-center">
                 <div class="bg-white p-2 rounded-circle shadow-sm me-3">
                     <i class="fas fa-bell text-primary"></i>
                 </div>
                 <div class="d-flex align-items-center bg-white p-2 px-3 rounded-pill shadow-sm">
                     <div class="user-avatar bg-primary text-white me-2" style="width: 30px; height: 30px; font-size: 0.8rem;">A</div>
                     <span class="fw-bold text-dark small">Admin</span>
                 </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="row g-4">
            <!-- Total Kamar -->
            <div class="col-md-3">
                <div class="stat-card bg-gradient-blue text-white">
                    <i class="fas fa-bed stat-icon-bg"></i>
                    <div class="stat-title">Total Kamar</div>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM rooms");
                    $rooms_count = $result ? $result->fetch_assoc()['count'] : 0;
                    ?>
                    <div class="stat-value"><?php echo $rooms_count; ?></div>
                    <small>Unit Siap Sewa</small>
                </div>
            </div>

            <!-- Pesanan Aktif -->
            <div class="col-md-3">
                <div class="stat-card bg-gradient-purple text-white">
                    <i class="fas fa-check-circle stat-icon-bg"></i>
                    <div class="stat-title">Pesanan Aktif</div>
                    <?php
                    $today = date('Y-m-d');
                    $active_qs = "SELECT COUNT(*) as count FROM bookings WHERE status='Confirmed' AND check_in_date <= '$today' AND check_out_date > '$today'";
                    $result = $conn->query($active_qs);
                    $active_count = $result ? $result->fetch_assoc()['count'] : 0;
                    ?>
                    <div class="stat-value"><?php echo $active_count; ?></div>
                    <small>Penghuni Saat Ini</small>
                </div>
            </div>

            <!-- Pesanan Pending -->
            <div class="col-md-3">
                <div class="stat-card bg-gradient-orange text-white">
                    <i class="fas fa-hourglass-half stat-icon-bg"></i>
                    <div class="stat-title">Menunggu Konfirmasi</div>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status='Pending'");
                    $pending_count = $result ? $result->fetch_assoc()['count'] : 0;
                    ?>
                    <div class="stat-value"><?php echo $pending_count; ?></div>
                    <small>Perlu Tindakan</small>
                </div>
            </div>
            
            <!-- Total Pelanggan -->
            <div class="col-md-3">
                <div class="stat-card bg-white border">
                    <i class="fas fa-users stat-icon-bg text-primary"></i>
                    <div class="stat-title text-muted">Total Pelanggan</div>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'");
                    $users_count = $result ? $result->fetch_assoc()['count'] : 0;
                    ?>
                    <div class="stat-value text-dark"><?php echo $users_count; ?></div>
                    <small class="text-success fw-bold"><i class="fas fa-arrow-up"></i> Terdaftar</small>
                </div>
            </div>
        </div>

        <!-- Recent Booking Table -->
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0">Pesanan Terbaru</h5>
                <a href="bookings.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">Lihat Semua</a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-custom align-middle">
                    <thead>
                        <tr>
                            <th>Tamu</th>
                            <th>Kamar</th>
                            <th>Check-in</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT b.*, r.name as room_name 
                                FROM bookings b 
                                JOIN rooms r ON b.room_id = r.id 
                                ORDER BY b.created_at DESC LIMIT 5";
                        $res = $conn->query($sql);
                        
                        if($res && $res->num_rows > 0) {
                            while($row = $res->fetch_assoc()){
                                // Determine Name Display
                                $displayName = !empty($row['full_name']) ? $row['full_name'] : $row['user_name'];
                                $initial = strtoupper(substr($displayName, 0, 1));
                                
                                // Status Logic
                                $statusBadge = "";
                                if($row['status'] == 'Pending') $statusBadge = "<span class='status-badge bg-soft-warning'>Menunggu</span>";
                                if($row['status'] == 'Confirmed') $statusBadge = "<span class='status-badge bg-soft-success'>Aktif</span>";
                                if($row['status'] == 'Cancelled') $statusBadge = "<span class='status-badge bg-danger text-white'>Batal</span>";

                                echo "<tr>";
                                echo "<td>
                                        <div class='d-flex align-items-center'>
                                            <div class='user-avatar'>{$initial}</div>
                                            <div>
                                                <div class='fw-bold'>{$displayName}</div>
                                                <small class='text-muted'>ID: #{$row['id']}</small>
                                            </div>
                                        </div>
                                      </td>";
                                echo "<td>{$row['room_name']}</td>";
                                echo "<td>" . date('d M Y', strtotime($row['check_in_date'])) . "</td>";
                                echo "<td>{$statusBadge}</td>";
                                echo "<td>";
                                if($row['status'] == 'Pending') {
                                    echo "<a href='bookings.php?action=confirm&id={$row['id']}' class='btn btn-sm btn-primary rounded-pill px-3'> <i class='fas fa-check'></i> Konfirmasi</a>";
                                } else {
                                    echo "<a href='bookings.php' class='btn btn-sm btn-light rounded-pill px-3'>Detail</a>";
                                }
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-4 text-muted'>Belum ada data pesanan.</td></tr>";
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
