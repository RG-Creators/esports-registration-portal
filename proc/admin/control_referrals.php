<?php
session_start();
require '../includes/db_connect.php';
require '../includes/mailer.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Helpers
function logAdminAction($admin_id, $action) {
    global $conn;
    // Style A logging: simple action text, meta can be NULL
    $meta = null;
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, meta) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $admin_id, $action, $meta);
    $stmt->execute();
}

/**
 * Send esports-style credit email to REFERRER
 * Contains: amount, referred user, UTR, mode, datetime, optional note
 */
function sendCreditMailToReferrer($referral_id, $utr, $payer_name, $mode, $payment_datetime, $note) {
    global $conn;

    $stmt = $conn->prepare("
        SELECT 
            r.amount,
            u1.name  AS referrer_name,
            u1.email AS referrer_email,
            u2.name  AS referred_name
        FROM referrals r
        JOIN users u1 ON r.referrer_user_id = u1.id
        JOIN users u2 ON r.referred_user_id = u2.id
        WHERE r.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $referral_id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$data || empty($data['referrer_email'])) {
        return;
    }

    $referrer_name  = $data['referrer_name'];
    $referrer_email = $data['referrer_email'];
    $referred_name  = $data['referred_name'];
    $amount         = (float)$data['amount'];

    // Format amount & datetime
    $amountText = number_format($amount, 2);
    $modeText   = $mode ?: 'Not specified';
    $utrText    = $utr ?: 'Not provided';
    $payerNameText = $payer_name ?: $referrer_name;

    if (empty($payment_datetime)) {
        $payment_datetime = date('Y-m-d H:i:s');
    } else {
        // Convert HTML datetime-local (2025-11-27T12:30) → readable (2025-11-27 12:30)
        $payment_datetime = str_replace('T', ' ', $payment_datetime);
    }

    $noteBlock = '';
    if (!empty($note)) {
        $noteBlock = "\n\nNote from our finance team:\n" . $note;
    }

    $subject = "Referral Reward Credited - SH Esports";

    $body = "Hey {$referrer_name}!\n\n"
        . "Your referral payout has landed! 💸🔥\n\n"
        . "Thanks for supporting and growing the SH Esports community. "
        . "Here are the details of your recent referral reward:\n\n"
        . "- Referrer Name: {$payerNameText}\n"
        . "- Referred Player: {$referred_name}\n"
        . "- Reward Amount: ₹{$amountText}\n"
        . "- Payment Mode: {$modeText}\n"
        . "- UTR / Reference ID: {$utrText}\n"
        . "- Processed At: {$payment_datetime}\n"
        . "{$noteBlock}\n\n"
        . "If you have any questions or notice anything unusual, just reply to this email and our support team will help you out.\n\n"
        . "GG and thanks for being a key part of the arena! 🏆\n"
        . "Team SH Esports";

    sendMail($referrer_email, $subject, nl2br($body));
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $action = $_POST['action'] ?? '';
    $referral_id = intval($_POST['referral_id'] ?? 0);

    if ($referral_id > 0) {
        switch ($action) {
            case 'mark_credited':
                // Get payout info from modal (not saved, only used in email)
                $utr             = trim($_POST['utr'] ?? '');
                $payer_name      = trim($_POST['payer_name'] ?? '');
                $payment_mode    = trim($_POST['payment_mode'] ?? '');
                $payment_datetime= trim($_POST['payment_datetime'] ?? '');
                $note            = trim($_POST['note'] ?? '');

                // Update status
                $stmt = $conn->prepare("UPDATE referrals SET status='credited' WHERE id=?");
                $stmt->bind_param("i", $referral_id);
                $stmt->execute();
                $stmt->close();

                // Send mail to REFERRER
                sendCreditMailToReferrer($referral_id, $utr, $payer_name, $payment_mode, $payment_datetime, $note);

                // Log
                logAdminAction($_SESSION['admin_id'], "Marked referral ID $referral_id as credited");
                break;

            case 'mark_pending':
                $stmt = $conn->prepare("UPDATE referrals SET status='pending' WHERE id=?");
                $stmt->bind_param("i", $referral_id);
                $stmt->execute();
                $stmt->close();

                logAdminAction($_SESSION['admin_id'], "Marked referral ID $referral_id as pending");
                break;

            case 'delete':
                $stmt = $conn->prepare("DELETE FROM referrals WHERE id=?");
                $stmt->bind_param("i", $referral_id);
                $stmt->execute();
                $stmt->close();

                logAdminAction($_SESSION['admin_id'], "Deleted referral ID $referral_id");
                break;
        }
    }
}

/**
 * GROUPED SUMMARY
 * For each referrer:
 *  - Approved referrals via teams.approval = 1 using teams.session_email = users.email
 *  - SUM of amounts for those approved referrals
 *  - Show ALL referrers that have referrals (even if approved = 0)
 */
$groupQuery = "
    SELECT 
        u1.name AS referrer_name,
        COUNT(CASE WHEN t.approval = 1 THEN r.id END)        AS approved_referrals,
        COALESCE(SUM(CASE WHEN t.approval = 1 THEN r.amount ELSE 0 END), 0) AS total_amount
    FROM referrals r
    JOIN users u1 ON r.referrer_user_id = u1.id          -- referrer
    JOIN users u2 ON r.referred_user_id = u2.id          -- referred user
    LEFT JOIN teams t 
        ON t.session_email = u2.email AND t.approval = 1 -- approval logic
    GROUP BY r.referrer_user_id
    ORDER BY total_amount DESC, approved_referrals DESC
";
$groupResult = $conn->query($groupQuery);

// Fetch all referrals with user info (for detailed table)
$query = "SELECT r.*, 
                 u1.name AS referrer_name, 
                 u2.name AS referred_name 
          FROM referrals r
          JOIN users u1 ON r.referrer_user_id = u1.id
          JOIN users u2 ON r.referred_user_id = u2.id
          ORDER BY r.created_at DESC";
$result = $conn->query($query);

// Detect active link
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Referrals Management</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body, input, button, table, th, td, textarea, select {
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
            <button id="sidebar-close" class="lg:hidden">
                <i class="ri-close-line"></i>
            </button>
        </div>

        <nav class="mt-4">
            <a href="index.php"
               class="nav-item <?= ($currentPage=='index.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='index.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-dashboard-line mr-3"></i> Dashboard
            </a>

            <a href="control_users.php"
               class="nav-item <?= ($currentPage=='control_users.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_users.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-user-line mr-3"></i> Users Management
            </a>

            <a href="control_teams.php"
               class="nav-item <?= ($currentPage=='control_teams.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_teams.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-team-line mr-3"></i> Teams
            </a>

            <a href="control_referrals.php"
               class="nav-item <?= ($currentPage=='control_referrals.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_referrals.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-share-line mr-3"></i> Referrals System
            </a>

            <a href="control_tournaments.php"
               class="nav-item <?= ($currentPage=='control_tournaments.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_tournaments.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-trophy-line mr-3"></i> Tournaments
            </a>

            <a href="control_information.php"
               class="nav-item <?= ($currentPage=='control_information.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_information.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-information-line mr-3"></i> Information Center
            </a>

            <a href="control_logs.php"
               class="nav-item <?= ($currentPage=='control_logs.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_logs.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-file-list-line mr-3"></i> System Logs
            </a>

            <a href="control_admins.php"
               class="nav-item <?= ($currentPage=='control_admins.php')?'active':'' ?> flex items-center px-4 py-3 text-xs <?= ($currentPage=='control_admins.php')?'text-white':'text-gray-300 hover:text-white' ?>">
                <i class="ri-admin-line mr-3"></i> Admin Accounts
            </a>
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
                <h1 class="text-lg font-semibold">Referrals Management</h1>
            </div>
            <span class="text-sm text-gray-600">Referrals System</span>
        </header>

        <!-- Content -->
        <main class="p-6">

            <!-- Breadcrumb -->
            <nav class="text-xs mb-4 text-gray-600" aria-label="Breadcrumb">
                <ol class="flex space-x-2 items-center">
                    <li>
                        <a href="index.php" class="hover:text-gray-900 flex items-center">
                            <i class="ri-home-4-line mr-1"></i> Dashboard
                        </a>
                    </li>
                    <li>/</li>
                    <li class="text-gray-900 font-semibold">Referrals</li>
                </ol>
            </nav>

            <!-- Summary: Grouped by Referrer -->
            <div class="bg-white shadow border rounded-lg mb-6">
                <div class="flex items-center justify-between px-4 py-3 border-b">
                    <h2 class="text-sm font-semibold flex items-center gap-2">
                        <i class="ri-bar-chart-2-line"></i>
                        Approved Referral Summary (via Teams Approval)
                    </h2>
                    <span class="text-[11px] text-gray-500">
                        Based on teams.session_email + approval = 1
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-green-700 text-white">
                            <tr>
                                <th class="py-3 px-4 text-left">Referrer</th>
                                <th class="py-3 px-4 text-left">Approved Referrals</th>
                                <th class="py-3 px-4 text-left">Total Approved Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($groupResult && $groupResult->num_rows > 0): ?>
                            <?php while ($row = $groupResult->fetch_assoc()): ?>
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 px-4 font-medium">
                                        <?= htmlspecialchars($row['referrer_name']) ?>
                                    </td>
                                    <td class="py-2 px-4">
                                        <?= (int)$row['approved_referrals'] ?>
                                    </td>
                                    <td class="py-2 px-4">
                                        <?= number_format((float)$row['total_amount'], 2) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td class="py-3 px-4 text-center text-gray-500" colspan="3">
                                    No referral data available.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Search + Filter Controls -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-3">
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-600">Search:</label>
                    <input id="searchInput"
                           type="text"
                           placeholder="Search referrer, referred, amount, status..."
                           class="border rounded px-3 py-2 text-xs sm:text-sm w-full sm:w-72">
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-600">Status:</label>
                    <select id="statusFilter" class="border rounded px-3 py-2 text-xs sm:text-sm">
                        <option value="pending" selected>Pending / Empty</option>
                        <option value="credited">Credited</option>
                        <option value="all">All</option>
                    </select>
                </div>
            </div>

            <!-- Detailed Referrals Table -->
            <div class="overflow-x-auto bg-white shadow border rounded-lg">
                <table class="min-w-full text-sm" id="referralsTable">
                    <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="py-3 px-4 text-left">ID</th>
                        <th class="py-3 px-4 text-left">Referrer</th>
                        <th class="py-3 px-4 text-left">Referred</th>
                        <th class="py-3 px-4 text-left">Amount</th>
                        <th class="py-3 px-4 text-left">Status</th>
                        <th class="py-3 px-4 text-center">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($ref = $result->fetch_assoc()): ?>
                            <?php
                                $rawStatus = $ref['status'];
                                $displayStatus = $rawStatus ?: 'pending';
                                $normalizedStatus = strtolower($displayStatus);
                            ?>
                            <tr class="border-b hover:bg-gray-50"
                                data-referrer="<?= htmlspecialchars(strtolower($ref['referrer_name'])) ?>"
                                data-referred="<?= htmlspecialchars(strtolower($ref['referred_name'])) ?>"
                                data-amount="<?= htmlspecialchars($ref['amount']) ?>"
                                data-status="<?= $normalizedStatus ?>">
                                <td class="py-2 px-4"><?= htmlspecialchars($ref['id']) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars($ref['referrer_name']) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars($ref['referred_name']) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars($ref['amount']) ?></td>
                                <td class="py-2 px-4">
                                    <?php
                                        $badgeClass = $normalizedStatus === 'credited'
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-yellow-100 text-yellow-700';
                                    ?>
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?= $badgeClass ?>">
                                        <?= htmlspecialchars($displayStatus) ?>
                                    </span>
                                </td>
                                <td class="py-2 px-4 text-center space-x-2">
                                    <?php if ($normalizedStatus !== 'credited'): ?>
                                        <!-- Credit button triggers modal -->
                                        <button type="button"
                                                class="open-credit-modal inline-flex items-center text-green-600 hover:text-green-800 gap-1 text-xs sm:text-sm"
                                                data-referral-id="<?= $ref['id'] ?>"
                                                data-referrer-name="<?= htmlspecialchars($ref['referrer_name']) ?>">
                                            <i class="fas fa-check-circle"></i>
                                            <span class="hidden sm:inline">Credit</span>
                                        </button>
                                    <?php else: ?>
                                        <form method="post" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="referral_id" value="<?= $ref['id'] ?>">
                                            <input type="hidden" name="action" value="mark_pending">
                                            <button type="submit"
                                                    class="inline-flex items-center text-yellow-500 hover:text-yellow-700 gap-1 text-xs sm:text-sm">
                                                <i class="fas fa-undo"></i>
                                                <span class="hidden sm:inline">Revert</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="post" class="inline" onsubmit="return confirm('Are you sure?');">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="referral_id" value="<?= $ref['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit"
                                                class="inline-flex items-center text-gray-500 hover:text-red-600 gap-1 text-xs sm:text-sm">
                                            <i class="fas fa-trash"></i>
                                            <span class="hidden sm:inline">Delete</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td class="py-3 px-4 text-center text-gray-500" colspan="6">
                                No referrals found.
                            </td>
                        </tr>
                    <?php endif; ?>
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

<!-- Credit Modal -->
<div id="creditModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md text-sm">
        <div class="flex items-center justify-between border-b px-4 py-3">
            <h2 class="font-semibold text-base">Confirm Referral Credit</h2>
            <button type="button" id="creditModalClose" class="text-gray-500 hover:text-gray-700">
                <i class="ri-close-line text-lg"></i>
            </button>
        </div>
        <form method="post" class="p-4 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="mark_credited">
            <input type="hidden" name="referral_id" id="creditReferralId">

            <div>
                <label class="block text-xs font-medium mb-1">Referrer Name</label>
                <input type="text" id="creditReferrerName" name="payer_name"
                       class="w-full border rounded px-3 py-2 text-xs sm:text-sm"
                       placeholder="Name of the person receiving payout">
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">UTR / Reference ID</label>
                <input type="text" name="utr"
                       class="w-full border rounded px-3 py-2 text-xs sm:text-sm"
                       placeholder="Enter payment UTR / reference ID">
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Payment Mode</label>
                <select name="payment_mode"
                        class="w-full border rounded px-3 py-2 text-xs sm:text-sm">
                    <option value="UPI">UPI</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Wallet">Wallet</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Payment Date & Time</label>
                <input type="datetime-local" name="payment_datetime" id="paymentDatetime"
                       class="w-full border rounded px-3 py-2 text-xs sm:text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Note (optional)</label>
                <textarea name="note"
                          class="w-full border rounded px-3 py-2 text-xs sm:text-sm"
                          placeholder="Any extra info you want to include in the email (optional)"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button"
                        id="creditModalCancel"
                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded text-xs sm:text-sm hover:bg-gray-300">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-green-600 text-white rounded text-xs sm:text-sm hover:bg-green-700">
                    Confirm & Send Email
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Sidebar toggles
document.getElementById("sidebar-toggle").onclick = () => {
    document.getElementById("sidebar").classList.remove('-translate-x-full');
    document.getElementById("sidebar-overlay").classList.remove('hidden');
};
document.getElementById("sidebar-overlay").onclick = () => {
    document.getElementById("sidebar").classList.add('-translate-x-full');
    document.getElementById("sidebar-overlay").classList.add('hidden');
};
const sidebarClose = document.getElementById("sidebar-close");
if (sidebarClose) {
    sidebarClose.onclick = () => {
        document.getElementById("sidebar").classList.add('-translate-x-full');
        document.getElementById("sidebar-overlay").classList.add('hidden');
    };
}

// Modal logic
const creditModal      = document.getElementById('creditModal');
const creditReferralId = document.getElementById('creditReferralId');
const creditReferrerName = document.getElementById('creditReferrerName');
const creditModalClose = document.getElementById('creditModalClose');
const creditModalCancel= document.getElementById('creditModalCancel');

function openCreditModal(referralId, referrerName) {
    creditReferralId.value   = referralId;
    creditReferrerName.value = referrerName || '';
    // Set default datetime-local to now
    const dtInput = document.getElementById('paymentDatetime');
    if (dtInput) {
        const now = new Date();
        const pad = n => n.toString().padStart(2, '0');
        const local = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
        dtInput.value = local;
    }

    creditModal.classList.remove('hidden');
}

function closeCreditModal() {
    creditModal.classList.add('hidden');
}

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.open-credit-modal');
    if (btn) {
        const referralId   = btn.getAttribute('data-referral-id');
        const referrerName = btn.getAttribute('data-referrer-name');
        openCreditModal(referralId, referrerName);
    }
});

if (creditModalClose) creditModalClose.onclick = closeCreditModal;
if (creditModalCancel) creditModalCancel.onclick = closeCreditModal;

// Close modal on outside click
creditModal.addEventListener('click', function(e) {
    if (e.target === creditModal) {
        closeCreditModal();
    }
});

// Dynamic search + filter
const searchInput   = document.getElementById('searchInput');
const statusFilter  = document.getElementById('statusFilter');
const referralsTable= document.getElementById('referralsTable');

function applyFilters() {
    const searchVal = (searchInput.value || '').toLowerCase();
    const statusVal = (statusFilter.value || 'pending').toLowerCase();

    const rows = referralsTable.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const referrer = (row.getAttribute('data-referrer') || '').toLowerCase();
        const referred = (row.getAttribute('data-referred') || '').toLowerCase();
        const amount   = (row.getAttribute('data-amount') || '').toLowerCase();
        const status   = (row.getAttribute('data-status') || '').toLowerCase();

        let matchesSearch = true;
        if (searchVal) {
            const combined = referrer + ' ' + referred + ' ' + amount + ' ' + status;
            matchesSearch = combined.indexOf(searchVal) !== -1;
        }

        let matchesStatus = true;
        if (statusVal !== 'all') {
            if (statusVal === 'pending') {
                // treat empty/null as pending
                matchesStatus = (status === 'pending' || status === '' || status === 'null');
            } else {
                matchesStatus = (status === statusVal);
            }
        }

        if (matchesSearch && matchesStatus) {
            row.classList.remove('hidden');
        } else {
            row.classList.add('hidden');
        }
    });
}

if (searchInput)  searchInput.addEventListener('input', applyFilters);
if (statusFilter) statusFilter.addEventListener('change', applyFilters);

// Initial filter: show only pending/null/empty
document.addEventListener('DOMContentLoaded', applyFilters);
</script>

</body>
</html>
