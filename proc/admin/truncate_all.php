<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$adminId    = (int)($_SESSION['admin_id'] ?? 0);
$adminEmail = htmlspecialchars($_SESSION['admin_email'] ?? '');

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$statusType    = null; // 'success' | 'error'
$statusMessage = null;

// Helper: log admin action
function logAdminAction($admin_id, $action, $meta = null) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, meta) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $admin_id, $action, $meta);
    $stmt->execute();
}

// Handle POST (truncate)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        $statusType    = 'error';
        $statusMessage = 'Invalid security token. Please reload the page and try again.';
    } else {
        $selected = $_POST['tables'] ?? [];
        if (!is_array($selected)) {
            $selected = [];
        }

        $selected = array_map('strval', $selected);

        $truncateTournaments = in_array('tournaments', $selected, true);
        $truncateTeams       = in_array('teams', $selected, true);
        $truncateReferrals   = in_array('referrals', $selected, true);
        $truncateAdminLogs   = in_array('admin_logs', $selected, true);

        // Rule:
        // If ANY of teams / referrals / admin_logs is selected,
        // then ALL THREE are considered selected.
        if ($truncateTeams || $truncateReferrals || $truncateAdminLogs) {
            $truncateTeams     = true;
            $truncateReferrals = true;
            $truncateAdminLogs = true;
        }

        if (!$truncateTournaments && !$truncateTeams && !$truncateReferrals && !$truncateAdminLogs) {
            $statusType    = 'error';
            $statusMessage = 'Please select at least one table to truncate.';
        } else {
            $conn->begin_transaction();
            try {
                $truncated = [];

                // TRUNCATE (not DROP) — preserves structure, clears data
                if ($truncateTournaments) {
                    $conn->query("TRUNCATE TABLE tournaments");
                    $truncated[] = 'tournaments';
                }
                if ($truncateTeams) {
                    $conn->query("TRUNCATE TABLE teams");
                    $truncated[] = 'teams';
                }
                if ($truncateReferrals) {
                    $conn->query("TRUNCATE TABLE referrals");
                    $truncated[] = 'referrals';
                }
                if ($truncateAdminLogs) {
                    $conn->query("TRUNCATE TABLE admin_logs");
                    $truncated[] = 'admin_logs';
                }

                $conn->commit();

                $meta = json_encode([
                    'truncated_tables' => $truncated,
                    'ip'               => $_SERVER['REMOTE_ADDR'] ?? null,
                    'time'             => date('c'),
                ]);

                // This log goes into admin_logs (table may have just been truncated; this becomes 1st new row)
                logAdminAction($adminId, 'Truncated tables: ' . implode(', ', $truncated), $meta);

                $statusType    = 'success';
                $statusMessage = 'Successfully truncated: ' . implode(', ', $truncated);
            } catch (Throwable $e) {
                $conn->rollback();
                $statusType    = 'error';
                $statusMessage = 'Error while truncating tables: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Danger Zone — Truncate Data</title>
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
            <h1 class="text-sm font-medium text-gray-900">Danger Zone — Truncate Data</h1>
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
            <div class="max-w-2xl mx-auto">
                <!-- Status Alert -->
                <?php if ($statusType && $statusMessage): ?>
                    <div class="mb-4">
                        <?php if ($statusType === 'success'): ?>
                            <div class="rounded-md bg-green-50 border border-green-200 px-3 py-2 text-[11px] text-green-800 flex items-start">
                                <i class="ri-check-line mr-2 mt-0.5 text-green-600 text-sm"></i>
                                <div>
                                    <div class="font-semibold mb-0.5">Operation Successful</div>
                                    <div><?= htmlspecialchars($statusMessage) ?></div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="rounded-md bg-red-50 border border-red-200 px-3 py-2 text-[11px] text-red-800 flex items-start">
                                <i class="ri-error-warning-line mr-2 mt-0.5 text-red-600 text-sm"></i>
                                <div>
                                    <div class="font-semibold mb-0.5">Operation Failed</div>
                                    <div><?= htmlspecialchars($statusMessage) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Danger Card -->
                <div class="bg-white rounded-lg shadow-sm border border-red-200 p-4">
                    <div class="flex items-center mb-3">
                        <div class="w-9 h-9 bg-red-100 rounded-full flex items-center justify-center mr-3">
                            <i class="ri-error-warning-line text-red-600 text-base"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-semibold text-red-700">Danger Zone — Permanent Data Truncation</h2>
                            <p class="text-[11px] text-gray-600 mt-0.5">
                                This will delete all rows from selected tables. Table structure remains, but data is gone forever.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-md bg-red-50 border border-red-200 px-3 py-2 mb-4 text-[11px] text-red-800">
                        <p class="font-medium mb-1">Important notes:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            <li>All records in selected tables will be permanently removed.</li>
                            <li>Auto-increment counters will be reset to 1.</li>
                            <li>No backup is created by this action.</li>
                        </ul>
                    </div>

                    <form method="post" id="truncate-form" class="space-y-3">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                        <div class="space-y-2">
                            <p class="text-[11px] font-semibold text-gray-800">Select tables to truncate</p>

                            <div class="flex flex-col space-y-2 text-[11px]">
                                <!-- tournaments: independent -->
                                <label class="inline-flex items-start space-x-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="tables[]"
                                        value="tournaments"
                                        id="cb_tournaments"
                                        class="mt-0.5 h-3.5 w-3.5 rounded border-gray-300 text-red-600 focus:ring-red-500"
                                    >
                                    <div>
                                        <span class="font-medium text-gray-800">Tournaments</span>
                                        <p class="text-[10px] text-gray-500">
                                            Truncate all tournament definitions, schedules, and metadata.
                                        </p>
                                    </div>
                                </label>

                                <!-- teams -->
                                <label class="inline-flex items-start space-x-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="tables[]"
                                        value="teams"
                                        id="cb_teams"
                                        class="mt-0.5 h-3.5 w-3.5 rounded border-gray-300 text-red-600 focus:ring-red-500"
                                    >
                                    <div>
                                        <span class="font-medium text-gray-800">Teams</span>
                                        <p class="text-[10px] text-gray-500">
                                            Truncate all team registrations, rosters, and payment status records.
                                        </p>
                                    </div>
                                </label>

                                <!-- referrals -->
                                <label class="inline-flex items-start space-x-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="tables[]"
                                        value="referrals"
                                        id="cb_referrals"
                                        class="mt-0.5 h-3.5 w-3.5 rounded border-gray-300 text-red-600 focus:ring-red-500"
                                    >
                                    <div>
                                        <span class="font-medium text-gray-800">Referrals</span>
                                        <p class="text-[10px] text-gray-500">
                                            Truncate all referral tracking, credits, and referral history.
                                        </p>
                                    </div>
                                </label>

                                <!-- admin_logs -->
                                <label class="inline-flex items-start space-x-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="tables[]"
                                        value="admin_logs"
                                        id="cb_admin_logs"
                                        class="mt-0.5 h-3.5 w-3.5 rounded border-gray-300 text-red-600 focus:ring-red-500"
                                    >
                                    <div>
                                        <span class="font-medium text-gray-800">Admin Logs</span>
                                        <p class="text-[10px] text-gray-500">
                                            Truncate all historical admin actions and audit logs.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            <p class="text-[10px] text-gray-500 mt-1">
                                <span class="font-semibold text-red-700">Rule:</span>
                                If you select <strong>Teams</strong>, <strong>Referrals</strong>, or <strong>Admin Logs</strong>,
                                the system will automatically truncate <strong>all three</strong> together.
                                <span class="font-medium">Tournaments are always independent.</span>
                            </p>

                            <p id="selection-error" class="text-[10px] text-red-600 mt-1 hidden">
                                Please select at least one table to truncate.
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <a href="index.php" class="inline-flex items-center text-[11px] text-gray-500 hover:text-gray-700">
                                <i class="ri-arrow-left-line mr-1"></i> Back to Dashboard
                            </a>
                            <button
                                type="button"
                                class="inline-flex items-center px-3 py-1.5 rounded-button bg-red-600 text-white text-[11px] hover:bg-red-700"
                                onclick="openTruncateModal();"
                            >
                                <i class="ri-delete-bin-5-line mr-1"></i>
                                Truncate Selected Tables
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-50 border-t border-gray-200 py-4 px-4 lg:px-6 text-center">
            <p class="text-xs text-gray-500">Developed and designed by RG. All rights reserved.</p>
        </footer>
    </div>
</div>

<!-- UI Confirmation Modal -->
<div id="truncate-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <div class="absolute inset-0 bg-black bg-opacity-50 backdrop-blur-sm" onclick="closeTruncateModal()"></div>

    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-5 border-t-4 border-red-600">
        <div class="flex items-center mb-3">
            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-3">
                <i class="ri-error-warning-line text-red-600 text-xl"></i>
            </div>
            <h3 class="text-sm font-semibold text-gray-900">Confirm Data Truncation</h3>
        </div>
        <p class="text-[11px] text-gray-700 mb-2">
            You are about to permanently truncate the following tables:
        </p>
        <ul id="truncate-list" class="text-[11px] text-red-700 mb-3 list-disc pl-5">
            <!-- Filled dynamically by JS -->
        </ul>
        <p class="text-[11px] text-gray-700 mb-4">
            This action will remove <strong>all rows</strong> from these tables. The table structure will remain, but the data
            cannot be recovered from this panel.
        </p>
        <div class="flex justify-end space-x-2">
            <button
                type="button"
                onclick="closeTruncateModal()"
                class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
            >
                Cancel
            </button>
            <button
                type="button"
                onclick="confirmTruncate()"
                class="px-3 py-1.5 rounded-button bg-red-600 text-white text-[11px] hover:bg-red-700"
            >
                Confirm & Truncate
            </button>
        </div>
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

    // Group checkbox logic
    const cbTeams     = document.getElementById('cb_teams');
    const cbReferrals = document.getElementById('cb_referrals');
    const cbLogs      = document.getElementById('cb_admin_logs');

    function syncCoreGroup() {
        const anyChecked = (cbTeams && cbTeams.checked) ||
                           (cbReferrals && cbReferrals.checked) ||
                           (cbLogs && cbLogs.checked);

        if (cbTeams)     cbTeams.checked     = anyChecked;
        if (cbReferrals) cbReferrals.checked = anyChecked;
        if (cbLogs)      cbLogs.checked      = anyChecked;
    }

    if (cbTeams)     cbTeams.addEventListener('change', syncCoreGroup);
    if (cbReferrals) cbReferrals.addEventListener('change', syncCoreGroup);
    if (cbLogs)      cbLogs.addEventListener('change', syncCoreGroup);
});

// Open confirmation modal
function openTruncateModal() {
    const cbTournaments = document.getElementById('cb_tournaments');
    const cbTeams       = document.getElementById('cb_teams');
    const cbReferrals   = document.getElementById('cb_referrals');
    const cbLogs        = document.getElementById('cb_admin_logs');
    const errorEl       = document.getElementById('selection-error');
    const listEl        = document.getElementById('truncate-list');

    if (errorEl) {
        errorEl.classList.add('hidden');
        errorEl.textContent = '';
    }

    let truncateTournaments = cbTournaments && cbTournaments.checked;
    let truncateTeams       = cbTeams && cbTeams.checked;
    let truncateReferrals   = cbReferrals && cbReferrals.checked;
    let truncateLogs        = cbLogs && cbLogs.checked;

    // Apply same rule on frontend:
    // If ANY of teams/referrals/admin_logs is checked, all three are considered selected.
    if (truncateTeams || truncateReferrals || truncateLogs) {
        truncateTeams     = true;
        truncateReferrals = true;
        truncateLogs      = true;
        if (cbTeams)     cbTeams.checked     = true;
        if (cbReferrals) cbReferrals.checked = true;
        if (cbLogs)      cbLogs.checked      = true;
    }

    if (!truncateTournaments && !truncateTeams && !truncateReferrals && !truncateLogs) {
        if (errorEl) {
            errorEl.textContent = 'Please select at least one table to truncate.';
            errorEl.classList.remove('hidden');
        }
        return;
    }

    // Build list to show in modal
    const labels = [];
    if (truncateTournaments) labels.push('tournaments');
    if (truncateTeams)       labels.push('teams');
    if (truncateReferrals)   labels.push('referrals');
    if (truncateLogs)        labels.push('admin_logs');

    if (listEl) {
        listEl.innerHTML = '';
        labels.forEach(name => {
            const li = document.createElement('li');
            li.textContent = name;
            listEl.appendChild(li);
        });
    }

    const modal = document.getElementById('truncate-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeTruncateModal() {
    const modal = document.getElementById('truncate-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function confirmTruncate() {
    const form = document.getElementById('truncate-form');
    if (form) form.submit();
}
</script>
</body>
</html>
