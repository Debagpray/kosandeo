<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// SCHEMA UPDATE: Filter by user_name
$user_name = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand text-primary fw-bold" href="index.php">Kosandeo</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Beranda</a>
                <a class="nav-link btn btn-outline-danger ms-2" href="logout.php">Keluar</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h2 class="mb-4">Riwayat Pesanan</h2>
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>

        <div class="row">
            <?php
            $stmt = $conn->prepare("SELECT b.*, r.name as room_name, r.price_per_day, r.image_main 
                                    FROM bookings b 
                                    JOIN rooms r ON b.room_id = r.id 
                                    WHERE b.user_name = ? 
                                    ORDER BY b.created_at DESC");
            $stmt->bind_param("s", $user_name);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
            ?>
            <div class="col-md-12 mb-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <img src="public/<?php echo htmlspecialchars($row['image_main']); ?>" class="img-fluid rounded" onerror="this.src='https://via.placeholder.com/150'">
                            </div>
                            <div class="col-md-7">
                                <h5 class="card-title"><?php echo htmlspecialchars($row['room_name']); ?></h5>
                                <p class="mb-1 text-muted"><i class="fas fa-calendar"></i> <?php echo $row['check_in_date']; ?> sampai <?php echo $row['check_out_date']; ?></p>
                                <p class="mb-0"><strong>Status:</strong> 
                                    <?php 
                                    $badge = 'bg-secondary';
                                    $status_text = $row['status'];
                                    
                                    if ($row['status'] == 'Confirmed') {
                                        $badge = 'bg-success';
                                        $status_text = 'Dikonfirmasi';
                                    } elseif ($row['status'] == 'Cancelled') {
                                        $badge = 'bg-danger';
                                        $status_text = 'Dibatalkan';
                                    } elseif ($row['status'] == 'Pending') {
                                        $badge = 'bg-warning text-dark';
                                        $status_text = 'Menunggu Konfirmasi';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge; ?>"><?php echo $status_text; ?></span>
                                </p>
                            </div>
                            <div class="col-md-3 text-end">
                                <?php
                                $d1 = new DateTime($row['check_in_date']);
                                $d2 = new DateTime($row['check_out_date']);
                                $days = $d1->diff($d2)->days;
                                
                                // Use stored total_price if available, otherwise fallback
                                $total = isset($row['total_price']) && $row['total_price'] > 0 ? $row['total_price'] : ($days * $row['price_per_day']);
                                
                                $durationType = isset($row['duration_type']) ? $row['duration_type'] : 'Daily';
                                $durationLabel = 'hari';
                                if ($durationType == 'Monthly') $durationLabel = 'bulan';
                                if ($durationType == 'Yearly') $durationLabel = 'tahun';
                                ?>
                                <h4 class="text-primary">Rp <?php echo number_format($total); ?></h4>
                                <small class="text-muted"><?php echo $durationType; ?> Rate</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                }
            } else {
                echo "<div class='col-12'><div class='alert alert-info'>Anda belum memiliki pesanan.</div></div>";
            }
            ?>
        </div>
    </div>
</body>
</html>
