<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $location = $_POST['location'];
    $description = $_POST['description'];
    
    $price_day = $_POST['price_day'];
    $price_week = $_POST['price_week'];
    $price_month = $_POST['price_month'];
    $price_year = $_POST['price_year'];
    $floor = $_POST['floor'];
    
    // Image Upload Helper
    function uploadImage($file_key) {
        if (!empty($_FILES[$file_key]['name'])) {
            $target_dir = "../public/images/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $image_name = uniqid() . '_' . basename($_FILES[$file_key]['name']);
            move_uploaded_file($_FILES[$file_key]['tmp_name'], $target_dir . $image_name);
            return 'image/' . $image_name; // Store relative path as per schema expectation (or consistent with user request)
            // Note: User schema samples have 'image/4.jpg'. I'll stick to 'public/images' physically but maybe store 'image/...' if that's hardcoded elsewhere.
            // Let's store just the filename for simplicity or 'image/filename' if we want to match their sample DATA exactly.
            // I'll store 'image/filename' to match their 'INSERT' style.
            
            // Correction: I should ensure the folder exists.
        }
        return null;
    }
    
    // Create 'image' folder in public if we want to match their paths, or just map it.
    // The user schema has 'image/4.jpg'.
    // I will upload to `public/image/` and store `image/filename`.
    $target_dir = "../public/image/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    function uploadToPath($file_key, $target_dir) {
        if (!empty($_FILES[$file_key]['name'])) {
            $filename = basename($_FILES[$file_key]['name']);
            move_uploaded_file($_FILES[$file_key]['tmp_name'], $target_dir . $filename);
            return 'image/' . $filename;
        }
        return null;
    }

    $img_main = uploadToPath('image_main', $target_dir);
    $img_wardrobe = uploadToPath('image_wardrobe', $target_dir);
    $img_bed = uploadToPath('image_bed', $target_dir);
    $img_kitchen = uploadToPath('image_kitchen', $target_dir);
    $img_bathroom = uploadToPath('image_bathroom', $target_dir);
    $img_other = uploadToPath('image_other', $target_dir);

    $stmt = $conn->prepare("INSERT INTO rooms (name, location, description, price_per_day, price_per_week, price_per_month, price_per_year, floor, image_main, image_wardrobe, image_bed, image_kitchen, image_bathroom, image_other) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssddddissssss", $name, $location, $description, $price_day, $price_week, $price_month, $price_year, $floor, $img_main, $img_wardrobe, $img_bed, $img_kitchen, $img_bathroom, $img_other);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>Room added successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Room</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5 mb-5">
        <h2>Add New Room</h2>
        <?php echo $message; ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Room Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>

            <h5 class="mt-4">Prices</h5>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Per Day</label>
                    <input type="number" step="0.01" name="price_day" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Per Month</label>
                    <input type="number" step="0.01" name="price_month" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Per Year</label>
                    <input type="number" step="0.01" name="price_year" class="form-control">
                </div>

            <div class="mb-3">
                <label class="form-label">Floor</label>
                <input type="number" name="floor" class="form-control" value="1">
            </div>

            <h5 class="mt-4">Images</h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Foto Utama</label>
                    <input type="file" name="image_main" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Lemari Pakaian</label>
                    <input type="file" name="image_wardrobe" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Tempat Tidur</label>
                    <input type="file" name="image_bed" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Dapur</label>
                    <input type="file" name="image_kitchen" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Kamar Mandi</label>
                    <input type="file" name="image_bathroom" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Lainnya</label>
                    <input type="file" name="image_other" class="form-control">
                </div>
            </div>

            <button type="submit" class="btn btn-primary mt-3">Save Room</button>
            <a href="rooms.php" class="btn btn-secondary mt-3">Back</a>
        </form>
    </div>
</body>
</html>
