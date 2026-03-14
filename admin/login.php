<?php
session_start();
require_once '../config/db_connect.php';

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && $password === $admin['password']) { // Simplified for demo, use password_verify in production
        $_SESSION['admin_id'] = $admin['id'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>AutoLux Admin - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#12110f] text-white font-sans h-screen flex items-center justify-center">
    <div class="w-full max-w-md p-8 bg-[#1c1c1c] rounded-2xl border border-white/5 shadow-2xl">
        <div class="text-center mb-10">
            <h1 class="text-3xl font-bold text-[#c9a96e]">AutoLux</h1>
            <p class="text-slate-500 text-sm mt-2">Management Portal</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-500 text-xs p-4 rounded-lg mb-6">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-[#c9a96e] mb-2">Username</label>
                <input type="text" name="username" required class="w-full bg-[#12110f] border-0 rounded-xl px-4 py-4 focus:ring-2 focus:ring-[#c9a96e] transition-all"/>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-[#c9a96e] mb-2">Password</label>
                <input type="password" name="password" required class="w-full bg-[#12110f] border-0 rounded-xl px-4 py-4 focus:ring-2 focus:ring-[#c9a96e] transition-all"/>
            </div>
            <button type="submit" class="w-full bg-[#c9a96e] text-[#12110f] py-4 rounded-xl font-black uppercase tracking-widest hover:bg-white transition-all shadow-xl">
                Enter Dashboard
            </button>
        </form>
    </div>
</body>
</html>
