<?php
session_start();
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;
// Use prepared statement for security
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($room['name']); ?> - Detail Kamar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .hero-section { position: relative; height: 500px; background-color: #000; overflow: hidden; }
        .hero-img { width: 100%; height: 100%; object-fit: cover; opacity: 0.9; }
        .hero-overlay { position: absolute; bottom: 0; left: 0; width: 100%; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); padding: 50px 0 20px 0; color: white; }
        
        .gallery-card { border: none; overflow: hidden; border-radius: 12px; transition: transform 0.3s; position: relative; }
        .gallery-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .gallery-img { height: 200px; object-fit: cover; width: 100%; cursor: pointer; }
        .gallery-label { position: absolute; bottom: 10px; left: 10px; background: rgba(0,0,0,0.7); color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }
        
        .price-card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); position: sticky; top: 20px; }
        .feature-icon { width: 40px; height: 40px; background: #e7f1ff; color: #0d6efd; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin-right: 15px; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand text-primary fw-bold" href="index.php"><i class="fas fa-home me-2"></i>Kosandeo</a>
            <div class="ms-auto">
                <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <img src="public/<?php echo htmlspecialchars($room['image_main']); ?>" class="hero-img" alt="Main Room Image" onerror="this.src='https://via.placeholder.com/1200x600'">
        <div class="hero-overlay">
            <div class="container">
                <h1 class="display-4 fw-bold"><?php echo htmlspecialchars($room['name']); ?></h1>
                <p class="lead mb-0"><i class="fas fa-map-marker-alt me-2 text-warning"></i><?php echo htmlspecialchars($room['location']); ?> &bull; Lantai <?php echo $room['floor']; ?></p>
            </div>
        </div>
    </div>

    <div class="container py-5">
        <div class="row">
            <!-- Left Column: Details & Gallery -->
            <div class="col-lg-8">
                <!-- Description -->
                <div class="bg-white p-4 rounded-3 shadow-sm mb-4">
                    <h3 class="fw-bold mb-3">Deskripsi Kamar</h3>
                    <p class="text-secondary" style="line-height: 1.8;"><?php echo nl2br(htmlspecialchars($room['description'])); ?></p>
                    
                    <div class="row mt-4">
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="feature-icon"><i class="fas fa-wifi"></i></div>
                                <div><h6 class="mb-0">Fasilitas</h6><small class="text-muted">Termasuk Listrik & Air</small></div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                                <div><h6 class="mb-0">Keamanan</h6><small class="text-muted">CCTV 24 Jam</small></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gallery Grid -->
                <h4 class="fw-bold mb-3">Galeri Foto</h4>
                <div class="row g-3">
                    <?php 
                    $gallery = [
                        ['field' => 'image_wardrobe', 'label' => 'Lemari Pakaian', 'icon' => 'fa-tshirt'],
                        ['field' => 'image_bed',      'label' => 'Tempat Tidur',   'icon' => 'fa-bed'],
                        ['field' => 'image_kitchen',  'label' => 'Dapur',          'icon' => 'fa-utensils'],
                        ['field' => 'image_bathroom', 'label' => 'Kamar Mandi',    'icon' => 'fa-bath'],
                        ['field' => 'image_other',    'label' => 'Lainnya',        'icon' => 'fa-image']
                    ];
                    
                    foreach($gallery as $item): 
                        if (!empty($room[$item['field']])):
                    ?>
                    <div class="col-md-6">
                        <div class="gallery-card">
                            <img src="public/<?php echo htmlspecialchars($room[$item['field']]); ?>" class="gallery-img" onclick="window.open(this.src, '_blank')">
                            <div class="gallery-label"><i class="fas <?php echo $item['icon']; ?> me-1"></i> <?php echo $item['label']; ?></div>
                        </div>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
            </div>

            <!-- Right Column: Booking Card -->
            <div class="col-lg-4">
                <div class="card price-card">
                    <div class="card-body p-4">
                        <h5 class="text-muted mb-3">Mulai dari</h5>
                        <h2 class="text-primary fw-bold mb-4">Rp <?php echo number_format($room['price_per_day']); ?> <small class="fs-6 text-muted">/ hari</small></h2>
                        
                        <div class="list-group list-group-flush mb-4 small">
                            <?php // Weekly removed ?>
                            
                            <?php if($room['price_per_month'] > 0): ?>
                            <div class="list-group-item d-flex justify-content-between px-0">
                                <span><i class="fas fa-calendar-alt me-2 text-warning"></i>Bulanan</span>
                                <strong>Rp <?php echo number_format($room['price_per_month']); ?></strong>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($room['price_per_year'] > 0): ?>
                            <div class="list-group-item d-flex justify-content-between px-0">
                                <span><i class="fas fa-calendar-check me-2 text-success"></i>Tahunan</span>
                                <strong>Rp <?php echo number_format($room['price_per_year']); ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid">
                            <a href="book_room.php?id=<?php echo $room['id']; ?>" class="btn btn-primary btn-lg" style="border-radius: 50px;">
                                <i class="fas fa-paper-plane me-2"></i> Pesan Sekarang
                            </a>
                            <a href="https://wa.me/6282340371303?text=Halo%20Admin,%20saya%20tertarik%20dengan%20<?php echo urlencode($room['name']); ?>" target="_blank" class="btn btn-outline-success mt-2" style="border-radius: 50px;">
                                <i class="fab fa-whatsapp me-2"></i> Chat Admin
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-4 mt-5">
        <div class="container">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> Kosandeo. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
