<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../config/db_connect.php';

// Stats
$total_cars = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$revenue = $pdo->query("SELECT SUM(total_price) FROM bookings WHERE status != 'cancelled'")->fetchColumn() ?: 0;

// Recent Bookings
$recent_bookings = $pdo->query("SELECT b.*, c.brand, c.model FROM bookings b JOIN cars c ON b.car_id = c.id ORDER BY b.created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Dashboard | AutoLux Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
</head>
<body class="bg-[#12110f] text-slate-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="w-64 border-r border-white/5 bg-[#1c1c1c] p-6 space-y-8">
            <h1 class="text-2xl font-bold text-[#c9a96e]">AutoLux</h1>
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-[#c9a96e] text-[#12110f] rounded-xl font-bold">
                    <span class="material-symbols-outlined">dashboard</span>
                    Overview
                </a>
                <a href="manage_cars.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:text-white transition-colors">
                    <span class="material-symbols-outlined">directions_car</span>
                    Fleet Management
                </a>
                <a href="logout.php" class="flex items-center gap-3 px-4 py-3 text-red-400 mt-20">
                    <span class="material-symbols-outlined">logout</span>
                    Logout
                </a>
            </nav>
        </aside>

        <!-- Main -->
        <main class="flex-1 overflow-y-auto p-10">
            <header class="flex justify-between items-center mb-10">
                <h2 class="text-3xl font-bold">Dashboard Overview</h2>
            </header>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-[#1c1c1c] p-8 rounded-2xl border border-white/5">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-2">Total Revenue</p>
                    <p class="text-4xl font-black text-[#c9a96e]">$<?= number_format($revenue) ?></p>
                </div>
                <div class="bg-[#1c1c1c] p-8 rounded-2xl border border-white/5">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-2">Total Fleet</p>
                    <p class="text-4xl font-black text-white"><?= $total_cars ?></p>
                </div>
                <div class="bg-[#1c1c1c] p-8 rounded-2xl border border-white/5">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-2">Bookings</p>
                    <p class="text-4xl font-black text-white"><?= $total_bookings ?></p>
                </div>
            </div>

            <div class="bg-[#1c1c1c] rounded-2xl border border-white/5 overflow-hidden">
                <div class="p-6 border-b border-white/5 flex justify-between items-center">
                    <h3 class="font-bold">Recent Bookings</h3>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-white/5 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Vehicle</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Amount</th>
                            <th class="px-6 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($recent_bookings as $b): ?>
                        <tr class="text-sm">
                            <td class="px-6 py-4 font-medium"><?= htmlspecialchars($b['customer_name']) ?></td>
                            <td class="px-6 py-4 text-slate-400"><?= htmlspecialchars($b['brand'] . ' ' . $b['model']) ?></td>
                            <td class="px-6 py-4 text-slate-400"><?= date('M d, Y', strtotime($b['pickup_date'])) ?></td>
                            <td class="px-6 py-4 font-bold text-[#c9a96e]">$<?= number_format($b['total_price']) ?></td>
                            <td class="px-6 py-4">
                                <span class="bg-blue-500/10 text-blue-500 text-[10px] font-bold px-2 py-1 rounded uppercase"><?= $b['status'] ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
