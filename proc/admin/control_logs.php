<?php
session_start();
require '../includes/db_connect.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all logs once
$logs = $conn->query("SELECT al.*, a.name as admin_name FROM admin_logs al LEFT JOIN admins a ON al.admin_id=a.id ORDER BY al.created_at DESC");
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Logs</title>

<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">

<style>
    * { font-family: 'Poppins', sans-serif; }
    .nav-item { transition: all .2s ease; }
    .nav-item:hover { background:#34495e; }
    .nav-item.active { background:#34495e; border-left:3px solid #3498db; }
    .page-btn { cursor:pointer; }
    .page-btn.disabled { opacity:0.4; cursor:default; }
</style>
</head>

<body class="bg-gray-50 text-gray-900 text-xs">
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
            <a href="index.php" class="nav-item <?= ($currentPage=='index.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='index.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-dashboard-line mr-3"></i> Dashboard
            </a>

            <a href="control_users.php" class="nav-item <?= ($currentPage=='control_users.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_users.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-user-line mr-3"></i> Users Management
            </a>

            <a href="control_teams.php" class="nav-item <?= ($currentPage=='control_teams.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_teams.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-team-line mr-3"></i> Teams
            </a>

            <a href="control_referrals.php" class="nav-item <?= ($currentPage=='control_referrals.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_referrals.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-share-line mr-3"></i> Referrals System
            </a>

            <a href="control_tournaments.php" class="nav-item <?= ($currentPage=='control_tournaments.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_tournaments.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-trophy-line mr-3"></i> Tournaments
            </a>

            <a href="control_information.php" class="nav-item <?= ($currentPage=='control_information.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_information.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-information-line mr-3"></i> Information Center
            </a>

            <a href="control_logs.php" class="nav-item <?= ($currentPage=='control_logs.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_logs.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-file-list-line mr-3"></i> System Logs
            </a>

            <a href="control_admins.php" class="nav-item <?= ($currentPage=='control_admins.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_admins.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-admin-line mr-3"></i> Admin Accounts
            </a>
        </nav>
    </aside>

    <!-- MAIN -->
    <div class="flex-1 flex flex-col">

        <!-- Header -->
        <header class="bg-white border-b h-16 flex items-center justify-between px-4 lg:px-6">
            <div class="flex items-center">
                <button id="sidebar-toggle" class="lg:hidden mr-3 p-2 rounded hover:bg-gray-100">
                    <i class="ri-menu-line"></i>
                </button>
                <h1 class="text-sm font-semibold">System Logs</h1>
            </div>
            <span class="text-xs text-gray-600">Welcome, Administrator</span>
        </header>

        <!-- CONTENT -->
        <main class="p-5 space-y-4">

            <!-- Search + Filter -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <input id="searchInput" type="text" placeholder="Search logs..." 
                       class="w-full md:w-1/3 border rounded p-2 shadow-sm">

                <select id="adminFilter" class="border rounded p-2 shadow-sm w-full md:w-48">
                    <option value="">All Admins</option>
                    <?php
                    $admins = $conn->query("SELECT DISTINCT a.name FROM admin_logs al LEFT JOIN admins a ON al.admin_id=a.id ORDER BY a.name ASC");
                    while($a=$admins->fetch_assoc()):
                        if(!$a['name']) continue;
                    ?>
                    <option><?= htmlspecialchars($a['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto bg-white shadow rounded-lg">
                <table class="min-w-full text-xs">
                    <thead class="bg-gray-800 text-white">
                        <tr>
                            <th class="py-3 px-4 text-left">ID</th>
                            <th class="py-3 px-4 text-left">Admin</th>
                            <th class="py-3 px-4 text-left">Action</th>
                            <th class="py-3 px-4 text-left">Time</th>
                        </tr>
                    </thead>
                    <tbody id="logTable">
                    <?php while($l=$logs->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="py-3 px-4"><?= $l['id'] ?></td>
                            <td class="py-3 px-4 font-medium"><?= htmlspecialchars($l['admin_name'] ?? 'System') ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($l['action']) ?></td>
                            <td class="py-3 px-4" data-raw="<?= htmlspecialchars($l['created_at']) ?>">
                                <?= date("F j, Y • h:i A", strtotime($l['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div id="paginationWrapper" class="flex justify-between items-center mt-2 hidden">
                <div class="text-[10px] text-gray-500" id="paginationInfo"></div>
                <div class="flex items-center gap-1 text-[11px]" id="paginationControls">
                    <!-- Buttons will be injected by JS -->
                </div>
            </div>

        </main>

        <!-- Footer -->
        <footer class="bg-gray-50 border-t py-4 text-center text-xs text-gray-500">
            Developed by RG — All rights reserved.
        </footer>

    </div>
</div>

<script>
const PAGE_SIZE = 8;
let allRows = [];
let filteredRows = [];
let currentPage = 1;

document.addEventListener('DOMContentLoaded', () => {
    const sidebarToggle = document.getElementById("sidebar-toggle");
    const sidebarClose = document.getElementById("sidebar-close");
    const sidebar = document.getElementById("sidebar");
    const sidebarOverlay = document.getElementById("sidebar-overlay");

    if (sidebarToggle) {
        sidebarToggle.addEventListener("click", () => {
            sidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.remove('hidden');
        });
    }
    if (sidebarClose) {
        sidebarClose.addEventListener("click", () => {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener("click", () => {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });
    }

    const tbody = document.getElementById('logTable');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    allRows = rows;
    filteredRows = [...allRows];

    // Initial render
    renderTable();

    // Search + filter events
    document.getElementById('searchInput').addEventListener('input', applyFilters);
    document.getElementById('adminFilter').addEventListener('change', applyFilters);
});

function applyFilters() {
    const searchVal = document.getElementById('searchInput').value.toLowerCase();
    const adminVal = document.getElementById('adminFilter').value.toLowerCase();

    filteredRows = allRows.filter(row => {
        const text = row.textContent.toLowerCase();
        const admin = row.children[1]?.textContent.toLowerCase() || '';

        if (adminVal && !admin.includes(adminVal)) return false;
        if (searchVal && !text.includes(searchVal)) return false;

        return true;
    });

    currentPage = 1;
    renderTable();
}

function renderTable() {
    const tbody = document.getElementById('logTable');
    tbody.innerHTML = '';

    const total = filteredRows.length;
    const paginationWrapper = document.getElementById('paginationWrapper');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationControls = document.getElementById('paginationControls');

    if (total === 0) {
        paginationWrapper.classList.add('hidden');
        tbody.innerHTML = '<tr><td colspan="4" class="py-4 px-4 text-center text-gray-500 text-xs">No logs found.</td></tr>';
        return;
    }

    // If results <= PAGE_SIZE, show all without pagination
    if (total <= PAGE_SIZE) {
        paginationWrapper.classList.add('hidden');
        filteredRows.forEach(row => tbody.appendChild(row));
        return;
    }

    // Pagination active
    paginationWrapper.classList.remove('hidden');

    const totalPages = Math.ceil(total / PAGE_SIZE);
    if (currentPage > totalPages) currentPage = totalPages;

    const startIdx = (currentPage - 1) * PAGE_SIZE;
    const endIdx = Math.min(startIdx + PAGE_SIZE, total);

    const pageRows = filteredRows.slice(startIdx, endIdx);
    pageRows.forEach(row => tbody.appendChild(row));

    // Info text
    paginationInfo.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} logs (Page ${currentPage} of ${totalPages})`;

    // Build controls
    paginationControls.innerHTML = '';

    const prevBtn = document.createElement('button');
    prevBtn.textContent = 'Prev';
    prevBtn.className = 'page-btn px-2 py-1 border rounded ' + (currentPage === 1 ? 'disabled opacity-50 cursor-default' : 'hover:bg-gray-100');
    if (currentPage > 1) {
        prevBtn.onclick = () => { currentPage--; renderTable(); };
    }
    paginationControls.appendChild(prevBtn);

    // Page numbers (simple: show all, can optimize later if needed)
    for (let i = 1; i <= totalPages; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        btn.className = 'page-btn px-2 py-1 border rounded ' + (i === currentPage ? 'bg-blue-600 text-white' : 'hover:bg-gray-100');
        btn.onclick = () => { currentPage = i; renderTable(); };
        paginationControls.appendChild(btn);
    }

    const nextBtn = document.createElement('button');
    nextBtn.textContent = 'Next';
    nextBtn.className = 'page-btn px-2 py-1 border rounded ' + (currentPage === totalPages ? 'disabled opacity-50 cursor-default' : 'hover:bg-gray-100');
    if (currentPage < totalPages) {
        nextBtn.onclick = () => { currentPage++; renderTable(); };
    }
    paginationControls.appendChild(nextBtn);
}
</script>

</body>
</html>
