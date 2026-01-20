<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;
$room = null;
if ($id) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
}

if (!$room) {
    die("Kamar tidak ditemukan");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $price_day = $_POST['price_per_day'];
    $price_month = $_POST['price_per_month'] ?? 0;
    $price_year = $_POST['price_per_year'] ?? 0;
    $floor = $_POST['floor'];
    $location = $_POST['location'];
    $description = $_POST['description'];
    
    // Update basic info
    $sql = "UPDATE rooms SET name=?, price_per_day=?, price_per_month=?, price_per_year=?, floor=?, location=?, description=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siiiissi", $name, $price_day, $price_month, $price_year, $floor, $location, $description, $id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>Data kamar berhasil diperbarui!</div>";
        
        // Handle Image Uploads
        // Handle Image Uploads
        $image_fields = ['image_main', 'image_wardrobe', 'image_bed', 'image_kitchen', 'image_bathroom', 'image_other'];
        foreach ($image_fields as $field) {
            if (!empty($_FILES[$field]["name"])) {
                $target_dir = "../public/image/";
                // Create dir if not exists (though it should)
                if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
                
                $file_extension = strtolower(pathinfo($_FILES[$field]["name"], PATHINFO_EXTENSION));
                $new_filename = uniqid() . '.' . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES[$field]["tmp_name"], $target_file)) {
                    // Update DB with relative path "image/filename" as per schema
                    $db_path = "image/" . $new_filename;
                    $upd = $conn->prepare("UPDATE rooms SET $field = ? WHERE id = ?");
                    $upd->bind_param("si", $db_path, $id);
                    $upd->execute();
                }
            }
        }
        
        // Refresh room data
        $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $room = $stmt->get_result()->fetch_assoc();
        
    } else {
        $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Kamar</title>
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
                <a href="rooms.php" class="nav-link active">
                    <i class="fas fa-bed"></i> <span>Kelola Kamar</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link">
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
            <h2 class="fw-bold text-dark">Edit Kamar</h2>
            <a href="rooms.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i> Kembali</a>
        </div>

        <div class="glass-card">
            <?php echo $message; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Kamar</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($room['name']); ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Lantai</label>
                        <input type="number" name="floor" class="form-control" value="<?php echo htmlspecialchars($room['floor']); ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($room['location']); ?>" required>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Harga per Hari (Rp)</label>
                        <input type="number" name="price_per_day" class="form-control" value="<?php echo htmlspecialchars($room['price_per_day']); ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Harga per Bulan (Rp)</label>
                        <input type="number" name="price_per_month" class="form-control" value="<?php echo htmlspecialchars($room['price_per_month']); ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Harga per Tahun (Rp)</label>
                        <input type="number" name="price_per_year" class="form-control" value="<?php echo htmlspecialchars($room['price_per_year']); ?>">
                    </div>
                    
                    <div class="col-12 mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($room['description']); ?></textarea>
                    </div>
                    
                    <div class="col-12"><hr class="my-4"><h5>Foto Kamar</h5></div>
                    
                    <?php 
                    $image_labels = [
                        'image_main' => 'Foto Utama',
                        'image_wardrobe' => 'Lemari Pakaian',
                        'image_bed' => 'Tempat Tidur',
                        'image_kitchen' => 'Dapur',
                        'image_bathroom' => 'Kamar Mandi',
                        'image_other' => 'Lainnya'
                    ];
                    foreach ($image_labels as $field => $label): 
                    ?>
                    <div class="col-md-4 mb-3">
                        <label class="form-label"><?php echo $label; ?></label>
                        <div class="d-flex align-items-center">
                            <img src="../public/<?php echo htmlspecialchars($room[$field] ?? ''); ?>" width="60" height="60" class="rounded me-2 object-fit-cover bg-light" onerror="this.style.display='none'">
                            <input type="file" name="<?php echo $field; ?>" class="form-control form-control-sm">
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                </div>
                
                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary btn-lg px-5"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
