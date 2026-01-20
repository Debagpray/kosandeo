<?php
session_start();
require_once 'config/database.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?message=Silakan login terlebih dahulu untuk memesan kamar.");
    exit();
}

$room_id = $_GET['id'] ?? 0;
$room = null;

if ($room_id) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
}

if (!$room) {
    die("<div class='container py-5 text-center'><h3>Kamar tidak ditemukan</h3><a href='index.php' class='btn btn-primary'>Kembali ke Beranda</a></div>");
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $user_name = $_SESSION['username']; 
    $guests = $_POST['guests'] ?? 1;
    $payment_method = $_POST['payment_method'];
    $duration_type = $_POST['duration_type'];
    $payment_proof = null;
    $total_price = $_POST['total_price'] ?? 0;
    
    // Recalculate Logic (Server Side)
    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $diff = $date1->diff($date2);
    $days = $diff->days;
    if ($days <= 0) $days = 1;

    $price = 0;
    if ($duration_type == 'Daily') {
        $price = $room['price_per_day'] * $days;
    } elseif ($duration_type == 'Monthly') {
        $months = $days / 30; // Approx
        $base = ($room['price_per_month'] > 0 ? $room['price_per_month'] : $room['price_per_day'] * 30);
        $price = $months * $base;
    } elseif ($duration_type == 'Yearly') {
        $years = $days / 365; // Approx
        $base = ($room['price_per_year'] > 0 ? $room['price_per_year'] : $room['price_per_day'] * 365);
        $price = $years * $base;
    } else { 
        // Default / Fallback to Daily
        $price = $room['price_per_day'] * $days;
    }
    
    // Handle File Upload
    $upload_error = '';
    if ($payment_method != 'Cash') {
        $file_input_name = ($payment_method == 'Transfer') ? 'payment_proof_transfer' : 'payment_proof_ewallet';
        
        if (!empty($_FILES[$file_input_name]['name'])) {
            $target_dir = "public/uploads/proofs/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            
            $file_extension = strtolower(pathinfo($_FILES[$file_input_name]["name"], PATHINFO_EXTENSION));
            $new_filename = uniqid('proof_') . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES[$file_input_name]["tmp_name"], $target_file)) {
                $payment_proof = "uploads/proofs/" . $new_filename;
            } else {
                $upload_error = "Gagal mengupload bukti pembayaran.";
            }
        }
    }

    if ($upload_error) {
        $message = "<div class='alert alert-danger rounded-3 shadow-sm'>$upload_error</div>";
    } elseif ($check_in >= $check_out) {
        $message = "<div class='alert alert-danger rounded-3 shadow-sm'>Tanggal keluar harus setelah tanggal masuk.</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO bookings (room_id, user_name, full_name, check_in_date, check_out_date, guests, status, payment_method, payment_proof, total_price, duration_type) VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, ?)");
        $stmt->bind_param("issssissds", $room_id, $user_name, $full_name, $check_in, $check_out, $guests, $payment_method, $payment_proof, $price, $duration_type);
        
        if ($stmt->execute()) {
             echo "<script>alert('Booking berhasil! Harap tunggu konfirmasi admin.'); window.location.href='my_bookings.php';</script>";
             exit();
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
    <title>Form Pemesanan - Kosandeo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #f8f9fa;
        }
        body { background-color: #f4f7f6; font-family: 'Poppins', sans-serif; }
        
        .page-header { background: linear-gradient(135deg, #0d6efd, #0b5ed7); color: white; padding: 3rem 0; border-radius: 0 0 50px 50px; margin-bottom: -50px; }
        
        .booking-container { max-width: 1000px; margin: 0 auto; }
        
        .card-custom { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; background: white; }
        
        .form-label { font-weight: 500; color: #555; font-size: 0.9rem; margin-bottom: 0.5rem; }
        .form-control, .form-select { border-radius: 12px; padding: 0.8rem 1rem; border: 1px solid #eee; background-color: #fcfcfc; transition: all 0.3s; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1); background-color: white; }
        
        .room-summary-img { width: 100%; height: 200px; object-fit: cover; border-radius: 15px; }
        
        /* Custom Radio Segment */
        .segment-control { display: flex; background: #f1f3f5; padding: 5px; border-radius: 12px; margin-bottom: 1.5rem; }
        .segment-item { flex: 1; }
        .segment-input { display: none; }
        .segment-label { display: block; text-align: center; padding: 10px; border-radius: 10px; cursor: pointer; font-weight: 500; font-size: 0.9rem; color: #6c757d; transition: all 0.2s; }
        .segment-input:checked + .segment-label { background: white; color: var(--primary-color); box-shadow: 0 2px 8px rgba(0,0,0,0.05); font-weight: 600; }
        
        /* Payment Methods */
        .payment-option { border: 2px solid #eee; border-radius: 12px; padding: 15px; cursor: pointer; transition: all 0.2s; position: relative; }
        .payment-option:hover { border-color: #cbd5e0; background: #f8f9fa; }
        .payment-input { display: none; }
        .payment-input:checked + .payment-option { border-color: var(--primary-color); background-color: #f0f7ff; }
        .payment-input:checked + .payment-option::after { content: '\f00c'; font-family: "Font Awesome 5 Free"; font-weight: 900; position: absolute; top: 10px; right: 10px; color: var(--primary-color); }
        
        .total-price-display { font-size: 1.8rem; font-weight: 700; color: var(--primary-color); }
        
        .btn-submit { padding: 1rem; border-radius: 12px; font-weight: 600; letter-spacing: 0.5px; box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3); transition: transform 0.2s; }
        .btn-submit:hover { transform: translateY(-2px); }
        
        .summary-card { position: sticky; top: 100px; }
    </style>
</head>
<body>

    <div class="page-header text-center">
        <h2>Form Pemesanan</h2>
        <p class="opacity-75">Selesaikan detail pesanan Anda di bawah ini</p>
    </div>

    <div class="booking-container px-3 pb-5" style="margin-top: 20px;">
        <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            
            <!-- Main Form -->
            <div class="col-lg-8">
                <div class="card-custom p-4 p-md-5">
                    <?php echo $message; ?>
                    
                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-user-circle me-2"></i>Informasi Tamu</h5>
                    
                    <div class="mb-4">
                        <label class="form-label">Nama Lengkap (Sesuai KTP)</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['username']); ?>" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Jumlah Tamu</label>
                        <select name="guests" class="form-select">
                            <option value="1">1 Orang</option>
                            <option value="2">2 Orang</option>
                            <option value="3">3 Orang</option>
                        </select>
                    </div>
                    
                    <hr class="my-4 border-light">
                    
                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-calendar-alt me-2"></i>Detail Sewa</h5>
                    
                    <div class="row mb-3">
                         <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label">Check-In</label>
                            <input type="date" name="check_in" id="checkIn" class="form-control" required min="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Check-Out</label>
                            <input type="date" name="check_out" id="checkOut" class="form-control" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" onchange="calculateTotal()">
                        </div>
                    </div>
                    
                    <label class="form-label">Pilih Durasi Pembayaran</label>
                    <div class="segment-control">
                        <div class="segment-item">
                            <input type="radio" name="duration_type" id="dtDaily" value="Daily" checked class="segment-input" onchange="calculateTotal()">
                            <label for="dtDaily" class="segment-label">Harian</label>
                        </div>
                        <div class="segment-item">
                            <input type="radio" name="duration_type" id="dtMonthly" value="Monthly" class="segment-input" onchange="calculateTotal()">
                            <label for="dtMonthly" class="segment-label">Bulanan</label>
                        </div>
                         <div class="segment-item">
                            <input type="radio" name="duration_type" id="dtYearly" value="Yearly" class="segment-input" onchange="calculateTotal()">
                            <label for="dtYearly" class="segment-label">Tahunan</label>
                        </div>
                    </div>
                    
                    <div class="bg-light p-3 rounded-4 mb-4 text-center">
                        <small class="text-muted d-block mb-1">Total Estimasi Biaya</small>
                        <div class="total-price-display" id="totalPriceDisplay">Rp 0</div>
                        <input type="hidden" name="total_price" id="totalPriceInput" value="0">
                        <small class="text-success fw-bold" id="durationText">-</small>
                    </div>

                    <hr class="my-4 border-light">

                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-wallet me-2"></i>Metode Pembayaran</h5>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <input type="radio" name="payment_method" id="pmCash" value="Cash" checked class="payment-input" onchange="togglePayment()">
                            <label for="pmCash" class="payment-option w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center">
                                <i class="fas fa-money-bill-wave fa-2x mb-2 text-success"></i>
                                <span class="fw-bold small">Tunai di Lokasi</span>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <input type="radio" name="payment_method" id="pmTransfer" value="Transfer" class="payment-input" onchange="togglePayment()">
                            <label for="pmTransfer" class="payment-option w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center">
                                <i class="fas fa-university fa-2x mb-2 text-info"></i>
                                <span class="fw-bold small">Transfer Bank</span>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <input type="radio" name="payment_method" id="pmEwallet" value="E-Wallet" class="payment-input" onchange="togglePayment()">
                            <label for="pmEwallet" class="payment-option w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center">
                                <i class="fas fa-qrcode fa-2x mb-2 text-warning"></i>
                                <span class="fw-bold small">QRIS / E-Wallet</span>
                            </label>
                        </div>
                    </div>

                    <!-- Payment Details (Hidden by default) -->
                    <div id="transferInfo" class="alert alert-info border-0 rounded-4" style="display:none;">
                        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle me-1"></i> Rekening Tujuan</h6>
                        <p class="mb-1">BCA: <strong>123 456 7890</strong> (a.n Kosandeo)</p>
                        <p class="mb-3">Mandiri: <strong>098 765 4321</strong> (a.n Kosandeo)</p>
                        <label class="form-label small fw-bold">Upload Bukti Transfer</label>
                        <input type="file" name="payment_proof_transfer" class="form-control">
                    </div>

                    <div id="ewalletInfo" class="alert alert-warning border-0 rounded-4 text-center" style="display:none;">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=082340371303" class="img-fluid border bg-white p-2 mb-3 rounded">
                        <h5 class="fw-bold">0823 4037 1303</h5>
                        <p class="small text-muted mb-3">Scan QR Code di atas menggunakan GoPay, OVO, Dana, atau ShopeePay.</p>
                        <div class="text-start">
                             <label class="form-label small fw-bold">Upload Bukti Pembayaran</label>
                             <input type="file" name="payment_proof_ewallet" class="form-control">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-submit w-100 mt-2">
                        <i class="fas fa-paper-plane me-2"></i> Kirim Pesanan
                    </button>
                    <a href="index.php" class="btn btn-link text-muted w-100 text-decoration-none mt-2">Batal</a>
                </div>
            </div>

            <!-- Sidebar Summary -->
            <div class="col-lg-4">
                <div class="card-custom p-4 summary-card">
                    <h5 class="fw-bold mb-3">Ringkasan Kamar</h5>
                    <img src="public/<?php echo $room['image_main']; ?>" class="room-summary-img mb-3 shadow-sm" onerror="this.src='https://via.placeholder.com/400x250?text=Room+Image'">
                    <h4 class="fw-bold"><?php echo htmlspecialchars($room['name']); ?></h4>
                    <p class="text-muted small mb-3"><i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo htmlspecialchars($room['location']); ?></p>
                    
                    <div class="bg-primary bg-opacity-10 p-3 rounded-3 mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <small>Harga Harian</small>
                            <span class="fw-bold text-primary">Rp <?php echo number_format($room['price_per_day']); ?></span>
                        </div>
                         <div class="d-flex justify-content-between mb-2">
                            <small>Harga Bulanan</small>
                            <span class="fw-bold text-primary">Rp <?php echo number_format(($room['price_per_month'] > 0 ? $room['price_per_month'] : $room['price_per_day']*30)); ?></span>
                        </div>
                         <div class="d-flex justify-content-between mb-2">
                            <small>Harga Tahunan</small>
                            <span class="fw-bold text-primary">Rp <?php echo number_format(($room['price_per_year'] > 0 ? $room['price_per_year'] : $room['price_per_day']*365)); ?></span>
                        </div>
                    </div>
                    
                    <h6 class="fw-bold small mb-2">Fasilitas</h6>
                    <p class="small text-muted mb-0"><?php echo implode(', ', array_slice(explode(',', $room['description']), 0, 5)); ?></p>
                </div>
            </div>

        </div>
        </form>
    </div>
    
    <script>
        // Pricing Data
        const prices = {
            Daily: <?php echo $room['price_per_day']; ?>,
            Monthly: <?php echo $room['price_per_month'] > 0 ? $room['price_per_month'] : $room['price_per_day'] * 30; ?>,
            Yearly: <?php echo $room['price_per_year'] > 0 ? $room['price_per_year'] : $room['price_per_day'] * 365; ?>
        };

        function togglePayment() {
            const method = document.querySelector('input[name="payment_method"]:checked').value;
            document.getElementById('transferInfo').style.display = (method === 'Transfer') ? 'block' : 'none';
            document.getElementById('ewalletInfo').style.display = (method === 'E-Wallet') ? 'block' : 'none';
        }

        function calculateTotal() {
            const checkIn = document.getElementById('checkIn').value;
            const checkOut = document.getElementById('checkOut').value;
            const typeInLine = document.querySelector('input[name="duration_type"]:checked');
            const type = typeInLine ? typeInLine.value : 'Daily';
            
            if (checkIn && checkOut) {
                const d1 = new Date(checkIn);
                const d2 = new Date(checkOut);
                const diffTime = d2 - d1;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (diffDays > 0) {
                    let total = 0;
                    if (type === 'Daily') total = diffDays * prices.Daily;
                    if (type === 'Monthly') total = (diffDays / 30) * prices.Monthly;
                    if (type === 'Yearly') total = (diffDays / 365) * prices.Yearly;
                    
                    document.getElementById('totalPriceDisplay').innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(total));
                    document.getElementById('totalPriceInput').value = Math.round(total);
                    document.getElementById('durationText').innerText = diffDays + ' Hari (' + type + ' Rate)';
                } else {
                    document.getElementById('totalPriceDisplay').innerText = 'Rp 0';
                    document.getElementById('durationText').innerText = 'Tanggal Invalid';
                }
            }
        }
    </script>
</body>
</html>
