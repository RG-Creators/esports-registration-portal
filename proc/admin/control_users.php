<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/mailer.php';

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$adminEmail = isset($_SESSION['admin_email']) ? htmlspecialchars($_SESSION['admin_email']) : '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $action           = $_POST['action'] ?? '';
    $user_id          = intval($_POST['user_id'] ?? 0);
    $reason           = trim($_POST['reason'] ?? '');
    $blockType        = $_POST['block_type'] ?? '';
    $selectedDateTime = trim($_POST['selected_datetime'] ?? '');
    $now              = date('Y-m-d H:i:s');
    $datetimeText     = $selectedDateTime !== '' ? $selectedDateTime : $now;

    if ($user_id > 0) {
        switch ($action) {
            case 'block':
                // Ensure we have some reason
                if ($reason === '') {
                    $reason = 'No reason provided';
                }

                // Update ban status
                $stmt = $conn->prepare("UPDATE users SET is_banned = 1 WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();

                // Permanent vs temporary email text
                if ($blockType === 'temporary') {
                    $typeText = 'Temporary security suspension';

                    $body  = "Dear user,\n\n";
                    $body .= "Following a security review, your account has been temporarily suspended as part of our safety and compliance procedures.\n\n";
                    $body .= "Action type: Temporary security suspension\n";
                    $body .= "Effective until: {$datetimeText}\n";
                    $body .= "Reason provided by the administrator: {$reason}\n\n";
                    $body .= "During this period, access to certain or all features of your account may be restricted. Once our security checks are completed or the above time has elapsed, your access may be restored provided there are no further policy concerns.\n\n";
                    $body .= "If you believe this action was taken in error, you may contact our support team with relevant details for review.\n\n";
                    $body .= "Best regards,\n";
                    $body .= "Administration Team";

                    $logText = "Blocked user ID {$user_id} with TEMPORARY ban until {$datetimeText}. Reason: {$reason}";
                } else {
                    // default to permanent
                    $typeText = 'Permanent ban (hard ban)';

                    $body  = "Dear user,\n\n";
                    $body .= "We regret to inform you that, following a detailed review by our specialist team, your account has been permanently banned (hard ban) for non-compliance with our platform policies.\n\n";
                    $body .= "Action type: Permanent ban (hard ban)\n";
                    $body .= "Action time: {$datetimeText}\n";
                    $body .= "Reason provided by the administrator: {$reason}\n\n";
                    $body .= "Our review team may further assess your case; however, access to your account is currently disabled. If you believe this decision was made in error, you may contact our support team with any relevant information for further review.\n\n";
                    $body .= "Best regards,\n";
                    $body .= "Administration Team";

                    $logText = "Blocked user ID {$user_id} with PERMANENT ban at {$datetimeText}. Reason: {$reason}";
                }

                sendMailToUser($user_id, "Account Blocked", $body);
                logAdminAction($_SESSION['admin_id'], $logText);
                break;

            case 'unblock':
                // Update ban status
                $stmt = $conn->prepare("UPDATE users SET is_banned = 0 WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();

                // Formal unblock email – no reason collected
                $body  = "Dear user,\n\n";
                $body .= "After a thorough security review, your account has been successfully unblocked and access has been reinstated.\n\n";
                $body .= "Action time: {$datetimeText}\n\n";
                $body .= "Your account was reviewed by our team and unblocked following a standard security check. Please ensure that all future activity complies with our terms and policies to avoid any further restrictions.\n\n";
                $body .= "If you have any questions or believe there is an outstanding issue, please contact our support team for assistance.\n\n";
                $body .= "Best regards,\n";
                $body .= "Administration Team";

                sendMailToUser($user_id, "Account Unblocked", $body);

                $logText = "Unblocked user ID {$user_id} at {$datetimeText}.";
                logAdminAction($_SESSION['admin_id'], $logText);
                break;

            case 'delete':
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();

                $logText = "Deleted user ID {$user_id}.";
                logAdminAction($_SESSION['admin_id'], $logText);
                break;
        }
    }

    // Redirect to avoid form resubmission
    header("Location: control_users.php");
    exit();
}

// Fetch all users
$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// Prepare users array & counts for UI
$users        = [];
$totalUsers   = 0;
$blockedUsers = 0;

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
    $totalUsers++;
    if (!empty($row['is_banned'])) {
        $blockedUsers++;
    }
}

// Helper functions
function logAdminAction($admin_id, $action) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)");
    $stmt->bind_param("is", $admin_id, $action);
    $stmt->execute();
}

function sendMailToUser($user_id, $subject, $body) {
    global $conn;
    $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res && !empty($res['email'])) {
        sendMail($res['email'], $subject, $body);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management</title>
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
    <?php
    $currentPage = basename($_SERVER['PHP_SELF']);
    ?>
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
                <h1 class="text-sm font-medium text-gray-900">Users Management</h1>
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
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4 gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">Users Management</h2>
                        <p class="text-xs text-gray-500 mt-1">View, block, unblock or delete user accounts.</p>
                    </div>
                    <div class="flex items-center gap-4 text-[11px]">
                        <div>
                            <span class="font-semibold"><?= $totalUsers ?></span> total users
                        </div>
                        <div>
                            <span class="font-semibold"><?= $blockedUsers ?></span> blocked
                        </div>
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
                                placeholder="Search by name or email..."
                            >
                        </div>
                        <div>
                            <select
                                id="status-filter"
                                class="border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                            >
                                <option value="all">All statuses</option>
                                <option value="active">Active</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-[11px] text-gray-500">
                        Showing <span id="visible-count"><?= $totalUsers ?></span> users
                    </div>
                </div>

                <!-- Users Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-xs">
                        <thead class="bg-gray-100 text-gray-700 text-[11px] uppercase tracking-wide">
                        <tr>
                            <th class="py-2 px-3">ID</th>
                            <th class="py-2 px-3">Name</th>
                            <th class="py-2 px-3">Email</th>
                            <th class="py-2 px-3">Phone</th>
                            <th class="py-2 px-3">Verified</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3 text-right">Actions</th>
                        </tr>
                        </thead>
                        <tbody id="users-tbody" class="text-[11px]">
                        <?php foreach ($users as $user): ?>
                            <?php
                            $statusText = !empty($user['is_banned']) ? 'blocked' : 'active';
                            ?>
                            <tr
                                class="border-b hover:bg-gray-50"
                                data-name="<?= htmlspecialchars(strtolower($user['name'] ?? '')) ?>"
                                data-email="<?= htmlspecialchars(strtolower($user['email'] ?? '')) ?>"
                                data-status="<?= $statusText ?>"
                            >
                                <td class="py-2 px-3"><?= htmlspecialchars($user['id']) ?></td>
                                <td class="py-2 px-3"><?= htmlspecialchars($user['name']) ?></td>
                                <td class="py-2 px-3"><?= htmlspecialchars($user['email']) ?></td>
                                <td class="py-2 px-3"><?= htmlspecialchars($user['phone']) ?></td>
                                <td class="py-2 px-3"><?= !empty($user['is_verified']) ? 'Yes' : 'No' ?></td>
                                <td class="py-2 px-3">
                                    <?php if (!empty($user['is_banned'])): ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full bg-red-100 text-red-600 text-[10px] font-medium">
                                            Blocked
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full bg-green-100 text-green-600 text-[10px] font-medium">
                                            Active
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2 px-3 text-right space-x-2 whitespace-nowrap">
                                    <?php if (empty($user['is_banned'])): ?>
                                        <button
                                            type="button"
                                            class="inline-flex items-center text-[11px] text-red-500 hover:text-red-700"
                                            onclick="openBlockModal(<?= (int)$user['id'] ?>)"
                                        >
                                            <i class="ri-forbid-2-line mr-1"></i> Block
                                        </button>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="inline-flex items-center text-[11px] text-green-500 hover:text-green-700"
                                            onclick="openUnblockModal(<?= (int)$user['id'] ?>)"
                                        >
                                            <i class="ri-checkbox-circle-line mr-1"></i> Unblock
                                        </button>
                                    <?php endif; ?>
                                    <form method="post" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="inline-flex items-center text-[11px] text-gray-500 hover:text-gray-700">
                                            <i class="ri-delete-bin-line mr-1"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="7" class="py-4 px-3 text-center text-[11px] text-gray-500">
                                    No users found.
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

<!-- BLOCK Modal -->
<div id="block-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <!-- backdrop -->
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeBlockModal()"></div>
    <!-- modal content -->
    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-900">Block User</h3>
            <button type="button" onclick="closeBlockModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="user_id" id="block-user-id" value="">
            <input type="hidden" name="action" value="block">

            <div class="mb-3">
                <label class="block text-[11px] font-medium text-gray-700 mb-1">Block type</label>
                <div class="flex items-center space-x-4 text-[11px]">
                    <label class="inline-flex items-center space-x-1">
                        <input type="radio" name="block_type" value="permanent" checked class="border-gray-300">
                        <span>Permanent (hard ban)</span>
                    </label>
                    <label class="inline-flex items-center space-x-1">
                        <input type="radio" name="block_type" value="temporary" class="border-gray-300">
                        <span>Temporary</span>
                    </label>
                </div>
                <p class="mt-1 text-[10px] text-gray-500">
                    Permanent bans are hard bans. Temporary bans are security suspensions until a specified time.
                </p>
            </div>

            <div class="mb-3">
                <label for="block-reason" class="block text-[11px] font-medium text-gray-700 mb-1">Reason</label>
                <textarea
                    id="block-reason"
                    name="reason"
                    rows="3"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 text-[11px] focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    placeholder="Enter reason for blocking this account"
                    required
                ></textarea>
            </div>

            <div class="mb-4">
                <label for="block-datetime" class="block text-[11px] font-medium text-gray-700 mb-1">
                    Action Date &amp; Time / Effective Until
                </label>
                <input
                    type="text"
                    id="block-datetime"
                    name="selected_datetime"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 text-[11px] focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    readonly
                >
                <p class="mt-1 text-[10px] text-gray-500">
                    Automatically set to the current date &amp; time. For temporary bans, this value is treated as the effective until time and is included in the email and logs.
                </p>
            </div>

            <div class="flex items-center justify-end space-x-2">
                <button
                    type="button"
                    onclick="closeBlockModal()"
                    class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-button bg-primary text-white text-[11px] hover:opacity-90"
                >
                    Confirm Block
                </button>
            </div>
        </form>
    </div>
</div>

<!-- UNBLOCK Modal -->
<div id="unblock-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <!-- backdrop -->
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeUnblockModal()"></div>
    <!-- modal content -->
    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-900">Unblock User</h3>
            <button type="button" onclick="closeUnblockModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="user_id" id="unblock-user-id" value="">
            <input type="hidden" name="action" value="unblock">

            <p class="text-[11px] text-gray-700 mb-3">
                Are you sure you want to unblock this user? Their account will be restored and they will regain access to the platform.
            </p>

            <div class="mb-4">
                <label for="unblock-datetime" class="block text-[11px] font-medium text-gray-700 mb-1">
                    Action Date &amp; Time
                </label>
                <input
                    type="text"
                    id="unblock-datetime"
                    name="selected_datetime"
                    class="w-full border border-gray-300 rounded-md px-2 py-1 text-[11px] focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                    readonly
                >
                <p class="mt-1 text-[10px] text-gray-500">
                    Automatically set to the current date &amp; time. This value is included in the email and logs.
                </p>
            </div>

            <div class="flex items-center justify-end space-x-2">
                <button
                    type="button"
                    onclick="closeUnblockModal()"
                    class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-button bg-primary text-white text-[11px] hover:opacity-90"
                >
                    Confirm Unblock
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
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

    // Dynamic search + filter
    const searchInput   = document.getElementById('search-input');
    const statusFilter  = document.getElementById('status-filter');
    const tbody         = document.getElementById('users-tbody');
    const visibleCount  = document.getElementById('visible-count');

    function applyFilters() {
        const searchVal = (searchInput.value || '').toLowerCase().trim();
        const statusVal = statusFilter.value;
        const rows      = tbody.querySelectorAll('tr');

        let visible = 0;

        rows.forEach(row => {
            const name   = (row.getAttribute('data-name') || '').toLowerCase();
            const email  = (row.getAttribute('data-email') || '').toLowerCase();
            const status = row.getAttribute('data-status') || '';

            // Match search
            const matchesSearch =
                !searchVal ||
                name.includes(searchVal) ||
                email.includes(searchVal);

            // Match status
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

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', applyFilters);
    }

    // Run once on load
    applyFilters();
});

// Utility to get current datetime string
function getCurrentDateTimeString() {
    const now    = new Date();
    const year   = now.getFullYear();
    const month  = String(now.getMonth() + 1).padStart(2, '0');
    const day    = String(now.getDate()).padStart(2, '0');
    const hours  = String(now.getHours()).padStart(2, '0');
    const minute = String(now.getMinutes()).padStart(2, '0');
    const second = String(now.getSeconds()).padStart(2, '0');
    return `${year}-${month}-${day} ${hours}:${minute}:${second}`;
}

// Block modal logic
function openBlockModal(userId) {
    const modal        = document.getElementById('block-modal');
    const userIdInput  = document.getElementById('block-user-id');
    const reasonInput  = document.getElementById('block-reason');
    const datetimeInput = document.getElementById('block-datetime');

    if (userIdInput) userIdInput.value = userId;
    if (reasonInput) reasonInput.value = '';
    if (datetimeInput) datetimeInput.value = getCurrentDateTimeString();

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeBlockModal() {
    const modal = document.getElementById('block-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Unblock modal logic
function openUnblockModal(userId) {
    const modal         = document.getElementById('unblock-modal');
    const userIdInput   = document.getElementById('unblock-user-id');
    const datetimeInput = document.getElementById('unblock-datetime');

    if (userIdInput) userIdInput.value = userId;
    if (datetimeInput) datetimeInput.value = getCurrentDateTimeString();

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeUnblockModal() {
    const modal = document.getElementById('unblock-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
</body>
</html>
