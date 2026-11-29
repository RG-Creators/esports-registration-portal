<?php
session_start();
require '../includes/db_connect.php';
require '../includes/mailer.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle CRUD actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $tournament_id = intval($_POST['tournament_id'] ?? 0);
    $action        = $_POST['action'] ?? '';

    if ($tournament_id > 0) {
        switch ($action) {
            case 'delete':
                $stmt = $conn->prepare("DELETE FROM tournaments WHERE id = ?");
                $stmt->bind_param("i", $tournament_id);
                $stmt->execute();
                logAdmin($_SESSION['admin_id'], "Deleted tournament ID {$tournament_id}");
                break;

            case 'status_upcoming':
            case 'status_live':
            case 'status_completed':
                $status = explode("_", $action)[1]; // upcoming / live / completed
                $stmt = $conn->prepare("UPDATE tournaments SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $status, $tournament_id);
                $stmt->execute();
                logAdmin($_SESSION['admin_id'], "Changed tournament ID {$tournament_id} status to {$status}");
                break;
        }
    } elseif ($action === 'add') {
        $title           = trim($_POST['title'] ?? '');
        $game_name       = trim($_POST['game_name'] ?? '');
        $description     = trim($_POST['description'] ?? '');
        $prize_pool      = trim($_POST['prize_pool'] ?? '');
        $entry_fee       = trim($_POST['entry_fee'] ?? '');
        $tournament_date = trim($_POST['tournament_date'] ?? '');
        $rules           = trim($_POST['rules'] ?? '');
        $contact_email   = trim($_POST['contact_email'] ?? '');
        $contact_phone   = trim($_POST['contact_phone'] ?? '');

        $stmt = $conn->prepare("INSERT INTO tournaments (title, game_name, description, prize_pool, entry_fee, tournament_date, rules, contact_email, contact_phone) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssssss", $title, $game_name, $description, $prize_pool, $entry_fee, $tournament_date, $rules, $contact_email, $contact_phone);
        $stmt->execute();
        logAdmin($_SESSION['admin_id'], "Added new tournament {$title}");
    }

    header("Location: control_tournaments.php");
    exit();
}

// Fetch tournaments
$result = $conn->query("SELECT * FROM tournaments ORDER BY created_at DESC");
$tournaments      = [];
$totalTournaments = 0;
$upcomingCount    = 0;
$liveCount        = 0;
$completedCount   = 0;

while ($row = $result->fetch_assoc()) {
    $tournaments[] = $row;
    $totalTournaments++;
    if ($row['status'] === 'upcoming')  $upcomingCount++;
    if ($row['status'] === 'live')      $liveCount++;
    if ($row['status'] === 'completed') $completedCount++;
}

function logAdmin($admin_id, $action) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)");
    $stmt->bind_param("is", $admin_id, $action);
    $stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tournaments Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3498db',
                        secondary: '#2c3e50'
                    },
                    borderRadius: {
                        'none': '0px',
                        'sm': '4px',
                        DEFAULT: '8px',
                        'md': '12px',
                        'lg': '16px',
                        'xl': '20px',
                        '2xl': '24px',
                        '3xl': '32px',
                        'full': '9999px',
                        'button': '8px'
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        .sidebar-overlay { backdrop-filter: blur(4px); }
        .card-hover { transition: all 0.15s ease; }
        .card-hover:hover { transform: translateY(-2px) scale(1.02); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .nav-item { transition: all 0.2s ease; }
        .nav-item:hover { background-color: #34495e; }
        .nav-item.active { background-color: #34495e; border-left: 3px solid #3498db; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 text-xs">
<div class="min-h-screen flex">
    <!-- Mobile Sidebar Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 sidebar-overlay z-40 lg:hidden hidden"></div>

    <!-- Sidebar -->
    <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
    <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-secondary transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
        <div class="flex items-center justify-between h-16 px-4 border-b border-gray-600">
            <div class="text-white font-semibold text-sm">Admin Panel</div>
            <button id="sidebar-close" class="lg:hidden text-white hover:text-gray-300">
                <div class="w-6 h-6 flex items-center justify-center">
                    <i class="ri-close-line"></i>
                </div>
            </button>
        </div>
        <nav class="mt-4">
            <a href="index.php" class="nav-item <?= ($currentPage=='index.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='index.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-dashboard-line"></i>
                </div>
                Dashboard
            </a>

            <a href="control_users.php" class="nav-item <?= ($currentPage=='control_users.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_users.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-user-line"></i>
                </div>
                Users Management
            </a>

            <a href="control_teams.php" class="nav-item <?= ($currentPage=='control_teams.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_teams.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-team-line"></i>
                </div>
                Teams
            </a>

            <a href="control_referrals.php" class="nav-item <?= ($currentPage=='control_referrals.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_referrals.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-share-line"></i>
                </div>
                Referrals System
            </a>

            <a href="control_tournaments.php" class="nav-item <?= ($currentPage=='control_tournaments.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_tournaments.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-trophy-line"></i>
                </div>
                Tournaments
            </a>

            <a href="control_information.php" class="nav-item <?= ($currentPage=='control_information.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_information.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-information-line"></i>
                </div>
                Information Center
            </a>

            <a href="control_logs.php" class="nav-item <?= ($currentPage=='control_logs.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_logs.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-file-list-line"></i>
                </div>
                System Logs
            </a>

            <a href="control_admins.php" class="nav-item <?= ($currentPage=='control_admins.php')?'active':'' ?> flex items-center px-4 py-3 text-xs font-medium <?= ($currentPage=='control_admins.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <div class="w-5 h-5 flex items-center justify-center mr-3">
                    <i class="ri-admin-line"></i>
                </div>
                Admin Accounts
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-h-screen">
        <!-- Top Header -->
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:px-6">
            <div class="flex items-center">
                <button id="sidebar-toggle" class="lg:hidden mr-3 p-2 rounded-md hover:bg-gray-100">
                    <div class="w-5 h-5 flex items-center justify-center">
                        <i class="ri-menu-line"></i>
                    </div>
                </button>
                <h1 class="text-sm font-medium text-gray-900">Tournaments Management</h1>
            </div>
            <div class="flex items-center space-x-3">
                <span class="text-xs text-gray-600">Welcome, Administrator</span>
                <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center shadow-sm">
                    <div class="w-4 h-4 flex items-center justify-center text-white">
                        <i class="ri-user-fill"></i>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 lg:p-6">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                <!-- Top bar -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">Tournaments</h2>
                        <p class="text-xs text-gray-500 mt-1">Create, manage and monitor all tournaments.</p>
                    </div>
                    <div class="flex items-center gap-4 text-[11px]">
                        <span><strong><?= $totalTournaments ?></strong> total</span>
                        <span><strong><?= $upcomingCount ?></strong> upcoming</span>
                        <span><strong><?= $liveCount ?></strong> live</span>
                        <span><strong><?= $completedCount ?></strong> completed</span>
                        <button
                            type="button"
                            onclick="openAddModal()"
                            class="inline-flex items-center px-3 py-1.5 rounded-button bg-green-600 text-white text-[11px] hover:bg-green-700"
                        >
                            <i class="ri-add-line mr-1"></i> Add Tournament
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4 text-[11px]">
                    <div class="flex items-center gap-2 flex-1">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-2 flex items-center text-gray-400 text-[12px]">
                                <i class="ri-search-line"></i>
                            </span>
                            <input
                                id="search-input"
                                type="text"
                                class="w-full border border-gray-300 rounded-md pl-7 pr-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                                placeholder="Search by title or game..."
                            >
                        </div>
                        <div>
                            <select
                                id="status-filter"
                                class="border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                            >
                                <option value="all">All statuses</option>
                                <option value="upcoming">Upcoming</option>
                                <option value="live">Live</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-[11px] text-gray-500">
                        Showing <span id="visible-count"><?= $totalTournaments ?></span> tournaments
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-xs">
                        <thead class="bg-gray-100 text-gray-700 text-[11px] uppercase tracking-wide">
                        <tr>
                            <th class="py-2 px-3">ID</th>
                            <th class="py-2 px-3">Title</th>
                            <th class="py-2 px-3">Game</th>
                            <th class="py-2 px-3">Date</th>
                            <th class="py-2 px-3">Prize Pool</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3 text-right">Actions</th>
                        </tr>
                        </thead>
                        <tbody id="tournaments-tbody" class="text-[11px]">
                        <?php if (!empty($tournaments)): ?>
                            <?php foreach ($tournaments as $t): ?>
                                <?php
                                    $status = $t['status'] ?? 'upcoming';
                                    $statusLabel = ucfirst($status);
                                    $statusColor = match ($status) {
                                        'live'      => 'bg-blue-100 text-blue-600',
                                        'completed' => 'bg-gray-200 text-gray-700',
                                        'upcoming'  => 'bg-yellow-100 text-yellow-700',
                                        default     => 'bg-gray-100 text-gray-600',
                                    };
                                ?>
                                <tr
                                    class="border-b hover:bg-gray-50"
                                    data-title="<?= htmlspecialchars(strtolower($t['title'] ?? '')) ?>"
                                    data-game="<?= htmlspecialchars(strtolower($t['game_name'] ?? '')) ?>"
                                    data-status="<?= htmlspecialchars($status) ?>"
                                >
                                    <td class="py-2 px-3"><?= (int)$t['id'] ?></td>
                                    <td class="py-2 px-3"><?= htmlspecialchars($t['title']) ?></td>
                                    <td class="py-2 px-3"><?= htmlspecialchars($t['game_name']) ?></td>
                                    <td class="py-2 px-3"><?= htmlspecialchars($t['tournament_date']) ?></td>
                                    <td class="py-2 px-3"><?= htmlspecialchars($t['prize_pool']) ?></td>
                                    <td class="py-2 px-3">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full <?= $statusColor ?> text-[10px] font-medium">
                                            <?= $statusLabel ?>
                                        </span>
                                    </td>
                                    <td class="py-2 px-3 text-right space-x-2 whitespace-nowrap">
                                        <!-- Status buttons open confirm modal -->
                                        <div class="inline-flex items-center space-x-1">
                                            <?php if ($status !== 'upcoming'): ?>
                                                <button
                                                    type="button"
                                                    class="px-2 py-1 border border-gray-200 rounded-button text-[10px] hover:bg-gray-100"
                                                    onclick="openStatusModal(<?= (int)$t['id'] ?>, 'status_upcoming', 'upcoming')"
                                                >
                                                    Set Upcoming
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($status !== 'live'): ?>
                                                <button
                                                    type="button"
                                                    class="px-2 py-1 border border-gray-200 rounded-button text-[10px] hover:bg-gray-100"
                                                    onclick="openStatusModal(<?= (int)$t['id'] ?>, 'status_live', 'live')"
                                                >
                                                    Set Live
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($status !== 'completed'): ?>
                                                <button
                                                    type="button"
                                                    class="px-2 py-1 border border-gray-200 rounded-button text-[10px] hover:bg-gray-100"
                                                    onclick="openStatusModal(<?= (int)$t['id'] ?>, 'status_completed', 'completed')"
                                                >
                                                    Set Completed
                                                </button>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Delete -->
                                        <button
                                            type="button"
                                            class="inline-flex items-center text-[11px] text-gray-500 hover:text-gray-700 ml-2"
                                            onclick="openDeleteModal(<?= (int)$t['id'] ?>)"
                                        >
                                            <i class="ri-delete-bin-line mr-1"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-4 px-3 text-center text-[11px] text-gray-500">
                                    No tournaments found.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-50 border-t border-gray-200 py-4 px-4 lg:px-6 text-center">
            <p class="text-xs text-gray-500">Developed and designed by RG. All rights reserved.</p>
        </footer>
    </div>
</div>

<!-- Add Tournament Modal -->
<div id="add-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeAddModal()"></div>
    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-lg mx-4 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-900">Add Tournament</h3>
            <button type="button" onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="post" class="space-y-2 text-[11px]">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="add">

            <div>
                <label class="block mb-1 font-medium" for="title">Title</label>
                <input
                    type="text"
                    name="title"
                    id="title"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    required
                >
            </div>

            <div>
                <label class="block mb-1 font-medium" for="game_name">Game Name</label>
                <input
                    type="text"
                    name="game_name"
                    id="game_name"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    required
                >
            </div>

            <div>
                <label class="block mb-1 font-medium" for="description">Description</label>
                <textarea
                    name="description"
                    id="description"
                    rows="3"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    required
                ></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                <div>
                    <label class="block mb-1 font-medium" for="prize_pool">Prize Pool</label>
                    <input
                        type="text"
                        name="prize_pool"
                        id="prize_pool"
                        class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    >
                </div>
                <div>
                    <label class="block mb-1 font-medium" for="entry_fee">Entry Fee</label>
                    <input
                        type="text"
                        name="entry_fee"
                        id="entry_fee"
                        class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    >
                </div>
            </div>

            <div>
                <label class="block mb-1 font-medium" for="tournament_date">Tournament Date &amp; Time</label>
                <input
                    type="datetime-local"
                    name="tournament_date"
                    id="tournament_date"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    required
                >
            </div>

            <div>
                <label class="block mb-1 font-medium" for="rules">Rules</label>
                <textarea
                    name="rules"
                    id="rules"
                    rows="3"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                ></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                <div>
                    <label class="block mb-1 font-medium" for="contact_email">Contact Email</label>
                    <input
                        type="email"
                        name="contact_email"
                        id="contact_email"
                        class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    >
                </div>
                <div>
                    <label class="block mb-1 font-medium" for="contact_phone">Contact Phone</label>
                    <input
                        type="text"
                        name="contact_phone"
                        id="contact_phone"
                        class="w-full border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    >
                </div>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button
                    type="button"
                    onclick="closeAddModal()"
                    class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-button bg-primary text-white text-[11px] hover:opacity-90"
                >
                    Add Tournament
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Status Confirm Modal -->
<div id="status-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeStatusModal()"></div>
    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-900">Change Tournament Status</h3>
            <button type="button" onclick="closeStatusModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="tournament_id" id="status-tournament-id" value="">
            <input type="hidden" name="action" id="status-action" value="">
            <p id="status-message" class="text-[11px] text-gray-700 mb-4"></p>
            <div class="flex items-center justify-end space-x-2">
                <button
                    type="button"
                    onclick="closeStatusModal()"
                    class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-button bg-primary text-white text-[11px] hover:opacity-90"
                >
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeDeleteModal()"></div>
    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-900">Delete Tournament</h3>
            <button type="button" onclick="closeDeleteModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="tournament_id" id="delete-tournament-id" value="">
            <input type="hidden" name="action" value="delete">
            <p class="text-[11px] text-gray-700 mb-4">
                Are you sure you want to delete this tournament? This action cannot be undone.
            </p>
            <div class="flex items-center justify-end space-x-2">
                <button
                    type="button"
                    onclick="closeDeleteModal()"
                    class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-button bg-red-600 text-white text-[11px] hover:bg-red-700"
                >
                    Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Sidebar
    const sidebarToggle  = document.getElementById('sidebar-toggle');
    const sidebarClose   = document.getElementById('sidebar-close');
    const sidebar        = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebarOverlay.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };
    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    if (sidebarToggle) sidebarToggle.addEventListener('click', openSidebar);
    if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) closeSidebar();
    });

    // Dynamic search & filter
    const searchInput  = document.getElementById('search-input');
    const statusFilter = document.getElementById('status-filter');
    const tbody        = document.getElementById('tournaments-tbody');
    const visibleCount = document.getElementById('visible-count');

    function applyFilters() {
        const searchVal = (searchInput.value || '').toLowerCase().trim();
        const statusVal = statusFilter.value;
        const rows      = tbody ? tbody.querySelectorAll('tr') : [];

        let visible = 0;

        rows.forEach(row => {
            const title  = (row.getAttribute('data-title') || '').toLowerCase();
            const game   = (row.getAttribute('data-game') || '').toLowerCase();
            const status = row.getAttribute('data-status') || '';

            const matchesSearch =
                !searchVal ||
                title.includes(searchVal) ||
                game.includes(searchVal);

            const matchesStatus =
                statusVal === 'all' ||
                statusVal === status;

            if (matchesSearch && matchesStatus) {
                row.classList.remove('hidden');
                visible++;
            } else {
                row.classList.add('hidden');
            }
        });

        if (visibleCount) {
            visibleCount.textContent = visible;
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);

    applyFilters();
});

// Add modal
function openAddModal() {
    const modal = document.getElementById('add-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeAddModal() {
    const modal = document.getElementById('add-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Status modal
function openStatusModal(tournamentId, action, statusKey) {
    const modal        = document.getElementById('status-modal');
    const idInput      = document.getElementById('status-tournament-id');
    const actionInput  = document.getElementById('status-action');
    const messageEl    = document.getElementById('status-message');

    if (idInput) idInput.value = tournamentId;
    if (actionInput) actionInput.value = action;

    let statusLabel = 'this status';
    if (statusKey === 'upcoming') statusLabel = 'upcoming';
    if (statusKey === 'live') statusLabel = 'live';
    if (statusKey === 'completed') statusLabel = 'completed';

    // You chose wording A:
    // "Are you sure you want to mark this tournament as completed?"
    const msg = `Are you sure you want to mark this tournament as ${statusLabel}?`;
    if (messageEl) messageEl.textContent = msg;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeStatusModal() {
    const modal = document.getElementById('status-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Delete modal
function openDeleteModal(tournamentId) {
    const modal   = document.getElementById('delete-modal');
    const idInput = document.getElementById('delete-tournament-id');
    if (idInput) idInput.value = tournamentId;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeDeleteModal() {
    const modal = document.getElementById('delete-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
</body>
</html>
