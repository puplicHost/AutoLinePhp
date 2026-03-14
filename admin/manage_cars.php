<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
require_once '../config/db_connect.php';

$success_msg = "";
$error_msg = "";

// Delete Car Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    try {
        $id = $_POST['delete_id'];
        // Get image path to delete file if it's local
        $stmt = $pdo->prepare("SELECT image_path FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        $car = $stmt->fetch();
        
        if ($car && strpos($car['image_path'], 'uploads/cars/') !== false) {
            $full_path = '../' . $car['image_path'];
            if (file_exists($full_path)) {
                unlink($full_path);
            }
        }

        $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Vehicle removed from fleet.";
        header("Location: manage_cars.php");
        exit;
    } catch (Exception $e) {
        $error_msg = "Error deleting vehicle: " . $e->getMessage();
    }
}

// Add Car Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_car'])) {
    try {
        $brand = $_POST['brand'];
        $model = $_POST['model'];
        $price = $_POST['price'];
        $seats = $_POST['seats'];
        $transmission = $_POST['transmission'];
        $fuel = $_POST['fuel_type'];
        
        $image_path = $_POST['image_url']; // Default to URL if provided

        // Check for local file upload
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/cars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_ext = pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('car_', true) . '.' . $file_ext;
            $target_file = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
                $image_path = 'uploads/cars/' . $new_filename;
            } else {
                throw new Exception("Failed to upload image.");
            }
        }

        if (empty($image_path)) {
            throw new Exception("Please provide an image URL or upload a file.");
        }

        $stmt = $pdo->prepare("INSERT INTO cars (brand, model, price_per_day, seats, transmission, fuel_type, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$brand, $model, $price, $seats, $transmission, $fuel, $image_path]);
        
        $_SESSION['success'] = "Vehicle added successfully!";
        header("Location: manage_cars.php");
        exit;
    } catch (PDOException $e) {
        $error_msg = "Database Error: " . $e->getMessage();
    } catch (Exception $e) {
        $error_msg = "Error: " . $e->getMessage();
    }
}

if (isset($_SESSION['success'])) {
    $success_msg = $_SESSION['success'];
    unset($_SESSION['success']);
}

$cars = $pdo->query("SELECT * FROM cars ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Manage Fleet | AutoLux Admin</title>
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
            <div class="flex justify-between items-center mb-10">
                <h2 class="text-3xl font-bold">Manage Fleet</h2>
            </div>

            <?php if ($success_msg): ?>
                <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-500 p-4 rounded-xl mb-6 flex items-center gap-3">
                    <span class="material-symbols-outlined">check_circle</span>
                    <?= $success_msg ?>
                </div>
            <?php endif; ?>

            <?php if ($error_msg): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 p-4 rounded-xl mb-6 flex items-center gap-3">
                    <span class="material-symbols-outlined">error</span>
                    <?= $error_msg ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
                <!-- Add Car Form -->
                <div class="lg:col-span-1 bg-[#1c1c1c] p-8 rounded-2xl border border-white/5 h-fit">
                    <h3 class="font-bold mb-6 text-slate-100 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#c9a96e]">add_circle</span>
                        Add New Vehicle
                    </h3>
                    <form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="add_car" value="1">
                        <input type="text" name="brand" placeholder="Brand (e.g. BMW)" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                        <input type="text" name="model" placeholder="Model (e.g. M8 Comp)" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                        <input type="number" name="price" placeholder="Price Per Day ($)" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                        <div class="grid grid-cols-2 gap-4">
                            <input type="number" name="seats" placeholder="Seats" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                            <select name="transmission" class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100">
                                <option>Auto</option>
                                <option>Manual</option>
                            </select>
                        </div>
                        <input type="text" name="fuel_type" placeholder="Fuel Type (e.g. Hybrid)" required class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                        
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Image Source</label>
                            <input type="text" name="image_url" placeholder="Paste Image URL" class="w-full bg-[#12110f] border-0 rounded-lg px-4 py-3 focus:ring-1 focus:ring-[#c9a96e] text-sm text-slate-100"/>
                            <div class="text-center text-[10px] text-slate-600 font-bold">OR</div>
                            <input type="file" name="image_file" class="w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:uppercase file:bg-[#c9a96e]/10 file:text-[#c9a96e] hover:file:bg-[#c9a96e]/20 cursor-pointer"/>
                        </div>

                        <button type="submit" class="w-full bg-[#c9a96e] text-[#12110f] py-4 rounded-lg font-black text-[10px] uppercase tracking-widest hover:bg-white transition-all shadow-lg flex items-center justify-center gap-2 mt-4">
                            <span class="material-symbols-outlined text-sm">directions_car</span>
                            Add Vehicle
                        </button>
                    </form>
                </div>

                <!-- Car List -->
                <div class="lg:col-span-2 space-y-4">
                    <?php if (empty($cars)): ?>
                        <div class="bg-[#1c1c1c] p-10 rounded-2xl border border-white/5 text-center text-slate-500">
                            <span class="material-symbols-outlined text-4xl mb-2">airport_shuttle</span>
                            <p>No vehicles in fleet yet.</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php foreach ($cars as $car): ?>
                    <div class="bg-[#1c1c1c] p-6 rounded-2xl border border-white/5 flex items-center justify-between group hover:border-[#c9a96e]/20 transition-all">
                        <div class="flex items-center gap-6">
                            <?php 
                                $img_src = (strpos($car['image_path'], 'http') === 0) ? $car['image_path'] : '../' . $car['image_path'];
                            ?>
                            <img src="<?= htmlspecialchars($img_src) ?>" class="w-24 h-16 object-cover rounded-lg shadow-2xl"/>
                            <div>
                                <h4 class="font-bold text-slate-100"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></h4>
                                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">$<?= number_format($car['price_per_day']) ?> / day &bull; <?= $car['transmission'] ?> &bull; <?= $car['seats'] ?> Seats</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[9px] font-black uppercase py-1 px-3 rounded bg-emerald-500/10 text-emerald-500 mr-4"><?= $car['status'] ?></span>
                            
                            <a href="edit_car.php?id=<?= $car['id'] ?>" class="p-2 text-slate-400 hover:text-[#c9a96e] hover:bg-[#c9a96e]/10 rounded-lg transition-all" title="Edit Vehicle">
                                <span class="material-symbols-outlined">edit</span>
                            </a>
                            
                            <form method="POST" onsubmit="return confirm('Remove this vehicle from fleet?');" class="inline">
                                <input type="hidden" name="delete_id" value="<?= $car['id'] ?>">
                                <button type="submit" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-500/10 rounded-lg transition-all" title="Delete Vehicle">
                                    <span class="material-symbols-outlined">delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
