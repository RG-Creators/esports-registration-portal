<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Admin email if needed
$adminEmail = htmlspecialchars($_SESSION['admin_email'] ?? '');

// CSRF token for Danger Zone POST
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
        // Determine current page for active link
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
                    <h1 class="text-sm font-medium text-gray-900">Admin Dashboard</h1>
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

            <!-- Dashboard Content -->
            <main class="flex-1 p-4 lg:p-6">
                <!-- Dashboard Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">

                    <!-- Users Management -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_users.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-blue-600">
                                    <i class="ri-user-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">Users Management</h3>
                            <p class="text-xs text-gray-600">Manage user accounts, permissions and profiles</p>
                        </div>
                    </div>

                    <!-- Teams -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_teams.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-green-600">
                                    <i class="ri-team-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">Teams</h3>
                            <p class="text-xs text-gray-600">Organize and manage team structures</p>
                        </div>
                    </div>

                    <!-- Referrals System -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_referrals.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-orange-600">
                                    <i class="ri-share-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">Referrals System</h3>
                            <p class="text-xs text-gray-600">Track and manage referral programs</p>
                        </div>
                    </div>

                    <!-- Tournaments -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_tournaments.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-purple-600">
                                    <i class="ri-trophy-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">Tournaments</h3>
                            <p class="text-xs text-gray-600">Create and manage competitive events</p>
                        </div>
                    </div>

                    <!-- Information Center -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_information.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-teal-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-teal-600">
                                    <i class="ri-information-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">Information Center</h3>
                            <p class="text-xs text-gray-600">Access system information and resources</p>
                        </div>
                    </div>

                    <!-- System Logs -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_logs.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-gray-600">
                                    <i class="ri-file-list-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">System Logs</h3>
                            <p class="text-xs text-gray-600">Monitor system activity and events</p>
                        </div>
                    </div>

                    <!-- Admin Accounts -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover cursor-pointer" data-url="control_admins.php">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-red-600">
                                    <i class="ri-admin-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-gray-900 mb-1">Admin Accounts</h3>
                            <p class="text-xs text-gray-600">Manage administrator access and roles</p>
                        </div>
                    </div>

                    <!-- 🔥 Danger Zone -->
                    <div class="bg-red-50 border border-red-300 rounded-lg shadow-sm p-4 card-hover cursor-pointer" onclick="openDangerModal()">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 bg-red-200 rounded-lg flex items-center justify-center mb-3">
                                <div class="w-6 h-6 flex items-center justify-center text-red-700">
                                    <i class="ri-error-warning-line ri-lg"></i>
                                </div>
                            </div>
                            <h3 class="text-xs font-semibold text-red-700 mb-1">Danger Zone</h3>
                            <p class="text-xs text-red-600 font-medium">Permanently delete ALL data</p>
                        </div>
                    </div>

                </div>
            </main>

            <!-- Footer -->
            <footer class="bg-gray-50 border-t border-gray-200 py-4 px-4 lg:px-6 text-center">
                <p class="text-xs text-gray-500">Developed and designed by RG. All rights reserved.</p>
            </footer>
        </div>
    </div>

    <!-- 🔥 Danger Zone Modal (UI-based, POST with CSRF) -->
    <div id="danger-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
        <div class="absolute inset-0 bg-black bg-opacity-50 backdrop-blur-sm" onclick="closeDangerModal()"></div>

        <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-5 border-t-4 border-red-600">
            <div class="flex items-center mb-3">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-3">
                    <i class="ri-error-warning-line text-red-600 text-xl"></i>
                </div>
                <h3 class="text-sm font-semibold text-gray-900">Danger Zone</h3>
            </div>

            <p class="text-xs text-gray-700 mb-3">
                This action will permanently delete <strong>ALL system data</strong> including:
            </p>

            <ul class="text-xs text-red-600 mb-4 list-disc pl-5">
                <li>Users</li>
                <li>Teams</li>
                <li>Tournaments</li>
                <li>Referrals</li>
                <li>Logs</li>
            </ul>

            <p class="text-xs text-gray-700 mb-4 font-medium">
                This action <span class="text-red-600 font-bold">cannot be undone</span>.
                Please proceed only if you fully understand the impact.
            </p>

            <form method="post" action="truncate_all.php" class="flex justify-end space-x-2">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <button
                    type="button"
                    onclick="closeDangerModal()"
                    class="px-3 py-1.5 rounded-button border border-gray-300 text-[11px] text-gray-700 hover:bg-gray-100"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-button bg-red-600 text-white text-[11px] hover:bg-red-700"
                >
                    Delete Everything
                </button>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Sidebar
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebarClose = document.getElementById('sidebar-close');
        const sidebar = document.getElementById('sidebar');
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

        // Cards redirection
        const cards = document.querySelectorAll('.card-hover');
        cards.forEach(card => {
            const url = card.dataset.url;
            if (!url) return; // Danger card has no data-url; it uses modal

            card.setAttribute('tabindex', '0');
            card.setAttribute('role', 'button');

            card.addEventListener('click', () => {
                if (url) window.location.href = url;
            });

            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    if (url) window.location.href = url;
                }
            });
        });
    });

    function openDangerModal() {
        const modal = document.getElementById('danger-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDangerModal() {
        const modal = document.getElementById('danger-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    </script>
</body>
</html>
