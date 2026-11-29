<?php
session_start();
require '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid request (CSRF)");
    }

    $id = intval($_POST['id']);
    $contact_number      = $_POST['contact_number'] ?? '';
    $contact_email       = $_POST['contact_email'] ?? '';
    $address             = $_POST['address'] ?? '';
    $about               = $_POST['about_tournament'] ?? '';
    $details             = $_POST['tournament_details'] ?? '';
    $prize               = $_POST['prize_pool'] ?? '';
    $fairplay            = $_POST['technical_fair_play'] ?? '';
    $stream              = $_POST['streaming_promotion'] ?? '';
    $privacy             = $_POST['privacy_policy'] ?? '';
    $terms               = $_POST['terms_conditions'] ?? '';

    // Build FAQ JSON from dynamic fields (CRUD: add, edit, delete)
    $faq = [];
    if (!empty($_POST['faq_question']) && is_array($_POST['faq_question'])) {
        foreach ($_POST['faq_question'] as $i => $q) {
            $q = trim($q);
            $a = isset($_POST['faq_answer'][$i]) ? trim($_POST['faq_answer'][$i]) : '';

            // Only save entries where both question and answer are non-empty
            if ($q !== '' && $a !== '') {
                $faq[] = [
                    'question' => $q,
                    'answer'   => $a
                ];
            }
        }
    }

    $faq_json = json_encode($faq, JSON_UNESCAPED_UNICODE);

    // Update information record
    $stmt = $conn->prepare("UPDATE information 
        SET contact_number=?, contact_email=?, address=?, about_tournament=?, 
            tournament_details=?, prize_pool=?, technical_fair_play=?, 
            streaming_promotion=?, faq=?, privacy_policy=?, terms_conditions=?
        WHERE id=?");
    $stmt->bind_param(
        "sssssssssssi",
        $contact_number,
        $contact_email,
        $address,
        $about,
        $details,
        $prize,
        $fairplay,
        $stream,
        $faq_json,
        $privacy,
        $terms,
        $id
    );
    $stmt->execute();

    // Log the update into admin_logs
    $admin_id = intval($_SESSION['admin_id']);
    $action   = 'update_information';
    $metaData = [
        'id'                 => $id,
        'contact_number'     => $contact_number,
        'contact_email'      => $contact_email,
        'address'            => $address,
        'about_tournament'   => $about,
        'tournament_details' => $details,
        'prize_pool'         => $prize,
        'technical_fair_play'=> $fairplay,
        'streaming_promotion'=> $stream,
        'faq_count'          => count($faq),
        'privacy_policy_len' => strlen($privacy),
        'terms_conditions_len' => strlen($terms)
    ];
    $meta = json_encode($metaData, JSON_UNESCAPED_UNICODE);

    $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, meta) VALUES (?, ?, ?)");
    $logStmt->bind_param("iss", $admin_id, $action, $meta);
    $logStmt->execute();
}

// Fetch current information (single row)
$info = $conn->query("SELECT * FROM information LIMIT 1")->fetch_assoc();

// Prepare FAQ list safely
$faq_raw  = $info['faq'] ?? '';
$faq_list = json_decode($faq_raw, true);
if (!is_array($faq_list)) {
    $faq_list = [];
}

// Detect active link
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Information Center</title>

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">

<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
    body, input, button, textarea, table, th, td {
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
            <h1 class="text-lg font-semibold">Tournament Information</h1>
        </div>
        <span class="text-sm text-gray-600">Information Center</span>
    </header>

    <!-- Content -->
    <main class="p-6">

        <!-- Breadcrumb -->
        <nav class="text-xs mb-4 text-gray-600">
            <ol class="flex space-x-2 items-center">
                <li>
                    <a href="index.php" class="hover:text-gray-900 flex items-center">
                        <i class="ri-home-4-line mr-1"></i> Dashboard
                    </a>
                </li>
                <li>/</li>
                <li class="font-semibold text-gray-900">Tournament Information</li>
            </ol>
        </nav>

        <form method="post" class="bg-white p-6 shadow-md rounded-lg space-y-6">

            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="id" value="<?= htmlspecialchars($info['id']) ?>">

            <!-- Contact Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-medium mb-1">Contact Number</label>
                    <input type="text" name="contact_number"
                           value="<?= htmlspecialchars($info['contact_number'] ?? '') ?>"
                           class="w-full border rounded p-3" placeholder="Enter phone number">
                </div>

                <div>
                    <label class="block font-medium mb-1">Contact Email</label>
                    <input type="email" name="contact_email"
                           value="<?= htmlspecialchars($info['contact_email'] ?? '') ?>"
                           class="w-full border rounded p-3" placeholder="example@email.com">
                </div>
            </div>

            <div>
                <label class="block font-medium mb-1">Address</label>
                <input type="text" name="address"
                       value="<?= htmlspecialchars($info['address'] ?? '') ?>"
                       class="w-full border rounded p-3" placeholder="Tournament venue or event address">
            </div>

            <!-- Large Text Sections -->
            <div>
                <label class="block font-medium mb-1">About Tournament</label>
                <textarea name="about_tournament"
                          class="w-full border rounded p-3 h-28"
                          placeholder="Describe the tournament, format, games, etc."><?= htmlspecialchars($info['about_tournament'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block font-medium mb-1">Tournament Details</label>
                <textarea name="tournament_details"
                          class="w-full border rounded p-3 h-28"
                          placeholder="Schedule, rules, match formats, etc."><?= htmlspecialchars($info['tournament_details'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block font-medium mb-1">Prize Pool</label>
                <textarea name="prize_pool"
                          class="w-full border rounded p-3 h-24"
                          placeholder="Breakdown of prize pool, distribution, etc."><?= htmlspecialchars($info['prize_pool'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block font-medium mb-1">Technical Fair Play Rules</label>
                <textarea name="technical_fair_play"
                          class="w-full border rounded p-3 h-24"
                          placeholder="Anti-cheat rules, technical requirements, fair play policies."><?= htmlspecialchars($info['technical_fair_play'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block font-medium mb-1">Streaming & Promotion Rules</label>
                <textarea name="streaming_promotion"
                          class="w-full border rounded p-3 h-24"
                          placeholder="Streaming permissions, content guidelines, branding & promotion rules."><?= htmlspecialchars($info['streaming_promotion'] ?? '') ?></textarea>
            </div>

            <!-- FAQ with CRUD -->
            <div>
                <label class="block font-medium mb-1">FAQ</label>
                <p class="text-xs text-gray-500 mb-2">
                    Add frequently asked questions. Each entry will be saved in JSON format in the <code>faq</code> column.
                </p>

                <div id="faq-container" class="space-y-3">
                    <?php if (!empty($faq_list)): ?>
                        <?php foreach ($faq_list as $item): ?>
                            <div class="faq-item border p-3 rounded relative">
                                <button type="button" class="remove-faq absolute top-2 right-2 text-red-500 text-sm" title="Remove FAQ">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                                <input type="text"
                                       name="faq_question[]"
                                       value="<?= htmlspecialchars($item['question'] ?? '') ?>"
                                       class="w-full border rounded p-2 mb-2 text-sm"
                                       placeholder="Question">
                                <textarea name="faq_answer[]"
                                          class="w-full border rounded p-2 text-sm"
                                          placeholder="Answer"><?= htmlspecialchars($item['answer'] ?? '') ?></textarea>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- If no FAQ yet, show one empty item -->
                        <div class="faq-item border p-3 rounded relative">
                            <button type="button" class="remove-faq absolute top-2 right-2 text-red-500 text-sm" title="Remove FAQ">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                            <input type="text"
                                   name="faq_question[]"
                                   class="w-full border rounded p-2 mb-2 text-sm"
                                   placeholder="Question">
                            <textarea name="faq_answer[]"
                                      class="w-full border rounded p-2 text-sm"
                                      placeholder="Answer"></textarea>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="button" id="addFaq"
                        class="mt-3 bg-blue-600 text-white px-4 py-2 rounded text-xs font-medium hover:bg-blue-700">
                    <i class="ri-add-line mr-1"></i> Add FAQ
                </button>
            </div>

            <div>
                <label class="block font-medium mb-1">Privacy Policy</label>
                <textarea name="privacy_policy"
                          class="w-full border rounded p-3 h-32"
                          placeholder="Privacy policy content for players and users."><?= htmlspecialchars($info['privacy_policy'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block font-medium mb-1">Terms &amp; Conditions</label>
                <textarea name="terms_conditions"
                          class="w-full border rounded p-3 h-32"
                          placeholder="Terms & conditions for participation and platform usage."><?= htmlspecialchars($info['terms_conditions'] ?? '') ?></textarea>
            </div>

            <!-- Submit Button -->
            <div class="text-right">
                <button type="submit"
                        class="px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition">
                    Update Information
                </button>
            </div>

        </form>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center text-xs text-gray-500 border-t bg-gray-50">
        Developed by RG — All Rights Reserved.
    </footer>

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

// Add FAQ item (Create)
document.getElementById("addFaq").onclick = () => {
    const container = document.getElementById("faq-container");
    const div = document.createElement("div");
    div.className = "faq-item border p-3 rounded relative";
    div.innerHTML = `
        <button type="button" class="remove-faq absolute top-2 right-2 text-red-500 text-sm" title="Remove FAQ">
            <i class="ri-delete-bin-line"></i>
        </button>
        <input type="text" name="faq_question[]" class="w-full border rounded p-2 mb-2 text-sm" placeholder="Question">
        <textarea name="faq_answer[]" class="w-full border rounded p-2 text-sm" placeholder="Answer"></textarea>
    `;
    container.appendChild(div);
};

// Delegate remove FAQ (Delete)
document.addEventListener('click', function(e) {
    if (e.target.closest('.remove-faq')) {
        const item = e.target.closest('.faq-item');
        if (item) item.remove();
    }
});
</script>

</body>
</html>
