<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db_connect.php';

$success_msg = "";
$error_msg = "";

$id = $_GET['id'] ?? null;
if (!$id) { header("Location: manage_cars.php"); exit; }

// Fetch Car Data
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$id]);
$car = $stmt->fetch();

if (!$car) { header("Location: manage_cars.php"); exit; }

// Update Car Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_car'])) {
    try {
        $brand = $_POST['brand'];
        $model = $_POST['model'];
        $price = $_POST['price'];
        $seats = $_POST['seats'];
        $transmission = $_POST['transmission'];
        $fuel = $_POST['fuel_type'];
        $status = $_POST['status'];
        
        $image_path = $car['image_path']; // Keep existing by default

        // Check for new URL
        if (!empty($_POST['image_url'])) {
            $image_path = $_POST['image_url'];
        }

        // Check for new local file upload
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/cars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Delete old local file if it exists
            if (strpos($car['image_path'], 'uploads/cars/') !== false) {
                $old_file = '../' . $car['image_path'];
                if (file_exists($old_file)) unlink($old_file);
            }

            $file_ext = pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('car_', true) . '.' . $file_ext;
            $target_file = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
                $image_path = 'uploads/cars/' . $new_filename;
            }
        }

        $stmt = $pdo->prepare("UPDATE cars SET brand=?, model=?, price_per_day=?, seats=?, transmission=?, fuel_type=?, image_path=?, status=? WHERE id=?");
        $stmt->execute([$brand, $model, $price, $seats, $transmission, $fuel, $image_path, $status, $id]);
        
        $_SESSION['success'] = "Vehicle updated successfully!";
        header("Location: manage_cars.php");
        exit;
    } catch (Exception $e) {
        $error_msg = "Error updating vehicle: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Edit Vehicle | AutoLux Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
</head>
<body class="bg-[#12110f] text-slate-100 font-sans">
    <div class="flex h-screen">
        <aside class="w-64 border-r border-white/5 bg-[#1c1c1c] p-6 space-y-8">
            <h1 class="text-2xl font-bold text-[#c9a96e]">AutoLux</h1>
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:text-white transition-colors">
                    <span class="material-symbols-outlined">dashboard</span>
                    Overview
                </a>
                <a href="manage_cars.php" class="flex items-center gap-3 px-4 py-3 bg-[#c9a96e] text-[#12110f] rounded-xl font-bold">
                    <span class="material-symbols-outlined">directions_car</span>
                    Fleet Management
                </a>
            </nav>
        </aside>

        <main class="flex-1 overflow-y-auto p-10">
            <div class="max-w-4xl mx-auto">
                <a href="manage_cars.php" class="flex items-center gap-2 text-slate-500 hover:text-white transition-colors mb-6 text-sm font-bold">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Back to Fleet
                </a>
                
                <h2 class="text-3xl font-bold mb-10">Edit Vehicle</h2>

                <?php if ($error_msg): ?>
                    <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-4 rounded-xl mb-6 flex items-center gap-3 text-sm">
                        <span class="material-symbols-outlined">error</span>
                        <?= $error_msg ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-10">
                    <input type="hidden" name="update_car" value="1">
                    
                    <div class="space-y-6">
                        <div class="bg-[#1c1c1c] p-8 rounded-2xl border border-white/5 space-y-4">
                            <h3 class="font-bold text-slate-400 text-xs uppercase tracking-widest mb-4">Core Specifications</h3>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Brand</label>
                                <input type="text" name="brand" value="<?= htmlspecialchars($car['brand']) ?>" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Model</label>
                                <input type="text" name="model" value="<?= htmlspecialchars($car['model']) ?>" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Price/Day ($)</label>
                                    <input type="number" name="price" value="<?= htmlspecialchars($car['price_per_day']) ?>" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Seats</label>
                                    <input type="number" name="seats" value="<?= htmlspecialchars($car['seats']) ?>" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                                </div>
                            </div>
                        </div>

                        <div class="bg-[#1c1c1c] p-8 rounded-2xl border border-white/5 space-y-4">
                            <h3 class="font-bold text-slate-400 text-xs uppercase tracking-widest mb-4">Technical Details</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Transmission</label>
                                    <select name="transmission" class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100">
                                        <option <?= $car['transmission'] == 'Auto' ? 'selected' : '' ?>>Auto</option>
                                        <option <?= $car['transmission'] == 'Manual' ? 'selected' : '' ?>>Manual</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Status</label>
                                    <select name="status" class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100">
                                        <option value="available" <?= $car['status'] == 'available' ? 'selected' : '' ?>>Available</option>
                                        <option value="reserved" <?= $car['status'] == 'reserved' ? 'selected' : '' ?>>Reserved</option>
                                        <option value="maintenance" <?= $car['status'] == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Fuel Type</label>
                                <input type="text" name="fuel_type" value="<?= htmlspecialchars($car['fuel_type']) ?>" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="bg-[#1c1c1c] p-8 rounded-2xl border border-white/5 space-y-6">
                            <h3 class="font-bold text-slate-400 text-xs uppercase tracking-widest">Visuals</h3>
                            
                            <div class="aspect-video w-full bg-[#12110f] rounded-xl overflow-hidden shadow-2xl border border-white/5">
                                <?php 
                                    $img_src = (strpos($car['image_path'], 'http') === 0) ? $car['image_path'] : '../' . $car['image_path'];
                                ?>
                                <img src="<?= htmlspecialchars($img_src) ?>" id="preview" class="w-full h-full object-cover"/>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Update URL</label>
                                    <input type="text" name="image_url" placeholder="New Image URL" class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                                </div>
                                <div class="text-center text-[10px] text-slate-600 font-bold uppercase tracking-widest">OR</div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase mb-2">Upload New Photo</label>
                                    <input type="file" name="image_file" class="w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:uppercase file:bg-[#c9a96e]/10 file:text-[#c9a96e] hover:file:bg-[#c9a96e]/20 cursor-pointer"/>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-[#c9a96e] text-[#12110f] py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-white transition-all shadow-2xl flex items-center justify-center gap-3">
                            <span class="material-symbols-outlined">save</span>
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
