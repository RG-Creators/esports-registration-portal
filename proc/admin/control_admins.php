<?php
session_start();
require '../includes/db_connect.php';
require '../includes/mailer.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid request (CSRF)");
    }

    $admin_id = intval($_POST['admin_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($admin_id > 0 && $action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM admins WHERE id=?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
    } elseif ($action === 'add') {
        $email = $_POST['email'];
        $password = $_POST['password'];
        $name = $_POST['name'];

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO admins (email, password_hash, name) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $hash, $name);
        $stmt->execute();
    }
}

$admins = $conn->query("SELECT * FROM admins ORDER BY created_at DESC");

// Detect active link
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Management</title>

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">

<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
    body, input, button, table, th, td {
        font-family: 'Poppins', sans-serif !important;
    }
</style>

</head>

<body class="bg-gray-100 text-gray-900 text-sm">
<div class="min-h-screen flex">

<!-- Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-40 lg:hidden"></div>

<!-- Sidebar -->
<aside id="sidebar" class="fixed lg:static inset-y-0 left-0 w-64 bg-[#2c3e50] text-white transform -translate-x-full lg:translate-x-0 transition-all duration-300 z-50">

    <div class="h-16 border-b border-gray-600 flex items-center justify-between px-4">
        <span class="font-semibold text-sm">Admin Panel</span>
        <button id="sidebar-close" class="lg:hidden"><i class="ri-close-line"></i></button>
    </div>

    <nav class="mt-4">
        <a href="index.php" class="nav-item <?= ($currentPage=='index.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='index.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-dashboard-line mr-3"></i> Dashboard</a>

        <a href="control_users.php" class="nav-item <?= ($currentPage=='control_users.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_users.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-user-line mr-3"></i> Users Management</a>

        <a href="control_teams.php" class="nav-item <?= ($currentPage=='control_teams.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_teams.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-team-line mr-3"></i> Teams</a>

        <a href="control_referrals.php" class="nav-item <?= ($currentPage=='control_referrals.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_referrals.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-share-line mr-3"></i> Referrals System</a>

        <a href="control_tournaments.php" class="nav-item <?= ($currentPage=='control_tournaments.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_tournaments.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-trophy-line mr-3"></i> Tournaments</a>

        <a href="control_information.php" class="nav-item <?= ($currentPage=='control_information.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_information.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-information-line mr-3"></i> Information Center</a>

        <a href="control_logs.php" class="nav-item <?= ($currentPage=='control_logs.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_logs.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-file-list-line mr-3"></i> System Logs</a>

        <a href="control_admins.php" class="nav-item <?= ($currentPage=='control_admins.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_admins.php')?'text-white':'text-gray-300 hover:text-white' ?>"><i class="ri-admin-line mr-3"></i> Admin Accounts</a>
    </nav>
</aside>

<!-- Main Screen -->
<div class="flex-1 flex flex-col">

    <!-- Header -->
    <header class="h-16 bg-white border-b flex items-center justify-between px-4 lg:px-6">
        <div class="flex items-center">
            <button id="sidebar-toggle" class="lg:hidden mr-3 p-2 rounded-md hover:bg-gray-200">
                <i class="ri-menu-line text-lg"></i>
            </button>
            <h1 class="text-lg font-semibold">Admin Management</h1>
        </div>
        <span class="text-sm text-gray-600">Welcome, Administrator</span>
    </header>

    <!-- Content -->
    <main class="p-6">

        <button onclick="document.getElementById('addAdmin').classList.remove('hidden')"
        class="mb-4 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 font-medium text-sm">
            <i class="ri-add-line"></i> Add Admin
        </button>

        <div class="overflow-x-auto bg-white shadow border rounded-lg">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="py-3 px-4 text-left">ID</th>
                        <th class="py-3 px-4 text-left">Name</th>
                        <th class="py-3 px-4 text-left">Email</th>
                        <th class="py-3 px-4 text-left">Created At</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($a = $admins->fetch_assoc()): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 px-4"><?= $a['id'] ?></td>
                    <td class="py-3 px-4 font-medium"><?= htmlspecialchars($a['name']) ?></td>
                    <td class="py-3 px-4"><?= htmlspecialchars($a['email']) ?></td>

                    <!-- Format Date -->
                    <td class="py-3 px-4">
                        <?= date("F j, Y · h:i A", strtotime($a['created_at'])) ?>
                    </td>

                    <td class="py-3 px-4 text-center">
                        <form method="post" onsubmit="return confirm('Delete this admin?');" class="inline-block">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="text-red-500 hover:text-red-700 text-lg">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center text-xs text-gray-500 border-t bg-gray-50">
        Developed by RG — All Rights Reserved.
    </footer>
</div>
</div>

<!-- Add Admin Modal -->
<div id="addAdmin" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4">
    <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-md text-sm">
        <h2 class="font-semibold text-lg mb-3">Add New Admin</h2>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="add">

            <label class="block text-gray-700 mb-1">Name</label>
            <input name="name" placeholder="Admin Name" required class="w-full border rounded p-2 mb-3">

            <label class="block text-gray-700 mb-1">Email</label>
            <input name="email" type="email" placeholder="example@email.com" required class="w-full border rounded p-2 mb-3">

            <label class="block text-gray-700 mb-1">Password</label>
            <input name="password" type="password" placeholder="********" required class="w-full border rounded p-2 mb-4">

            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('addAdmin').classList.add('hidden')" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Add Admin</button>
            </div>
        </form>
    </div>
</div>


<script>
document.getElementById("sidebar-toggle").onclick = () => {
    document.getElementById("sidebar").classList.remove('-translate-x-full');
    document.getElementById("sidebar-overlay").classList.remove('hidden');
};
document.getElementById("sidebar-overlay").onclick = () => {
    document.getElementById("sidebar").classList.add('-translate-x-full');
    document.getElementById("sidebar-overlay").classList.add('hidden');
};
</script>

</body>
</html>
