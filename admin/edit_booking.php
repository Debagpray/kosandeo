<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;
$booking = null;

if ($id) {
    $stmt = $conn->prepare("SELECT b.*, r.name as room_name, r.price_per_day FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
}

if (!$booking) {
    die("Pesanan tidak ditemukan");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $status = $_POST['status'];
    
    // Validate dates
    if (strtotime($check_in) >= strtotime($check_out)) {
        $message = "<div class='alert alert-danger'>Tanggal keluar harus setelah tanggal masuk!</div>";
    } else {
        $stmt = $conn->prepare("UPDATE bookings SET check_in_date = ?, check_out_date = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssi", $check_in, $check_out, $status, $id);
        
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Pesanan berhasil diperbarui!</div>";
            // Refresh data
            $stmt = $conn->prepare("SELECT b.*, r.name as room_name, r.price_per_day FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $booking = $stmt->get_result()->fetch_assoc();
        } else {
            $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Pesanan - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../public/css/style.css">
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
                    <i class="fas fa-bed"></i> <span>Kelola Kamar</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link active">
                    <i class="fas fa-calendar-check"></i> <span>Kelola Pesanan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link">
                    <i class="fas fa-users-cog"></i> <span>Kelola Akun</span>
                </a>
            </li>
            <li class="nav-item" style="margin-top: 2rem;">
                <a href="../logout.php" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt"></i> <span>Keluar</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Content -->
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark">Edit Pesanan #<?php echo $booking['id']; ?></h2>
            <a href="bookings.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i> Kembali</a>
        </div>

        <div class="glass-card">
            <?php echo $message; ?>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded-3">
                        <h5 class="fw-bold mb-3 text-primary">Info Pesanan</h5>
                        <p class="mb-1"><strong>Pengguna:</strong> <?php echo htmlspecialchars($booking['user_name']); ?></p>
                        <p class="mb-1"><strong>Kamar:</strong> <?php echo htmlspecialchars($booking['room_name']); ?></p>
                        <p class="mb-0"><strong>Harga/Hari:</strong> Rp <?php echo number_format($booking['price_per_day']); ?></p>
                    </div>
                </div>
            </div>

            <form method="POST">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tanggal Masuk (Check-in)</label>
                        <input type="date" name="check_in" class="form-control" value="<?php echo $booking['check_in_date']; ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Tanggal Keluar (Check-out)</label>
                        <input type="date" name="check_out" class="form-control" value="<?php echo $booking['check_out_date']; ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Pending" <?php if($booking['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                            <option value="Confirmed" <?php if($booking['status'] == 'Confirmed') echo 'selected'; ?>>Confirmed</option>
                            <option value="Cancelled" <?php if($booking['status'] == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                        </select>
                    </div>
                </div>
                
                <div class="mt-4 d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                    <a href="bookings.php?action=delete&id=<?php echo $booking['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Hapus pesanan ini secara permanen?')"><i class="fas fa-trash me-2"></i> Hapus Pesanan</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
