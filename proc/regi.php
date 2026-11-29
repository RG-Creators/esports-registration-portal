<?php
session_start();
include 'includes/db_connect.php';

/*
|--------------------------------------------------------------------------
| Modern Full-Screen Message Page
|--------------------------------------------------------------------------
| $type = success | error | warning
| $redirect = URL for auto redirect (3 seconds) — optional
|--------------------------------------------------------------------------
*/
function showModernPage($title, $message, $type = "error", $redirect = null) {

    $illustrations = [
        "success" => "https://cdn-icons-png.flaticon.com/512/845/845646.png",
        "error"   => "https://cdn-icons-png.flaticon.com/512/463/463612.png",
        "warning" => "https://cdn-icons-png.flaticon.com/512/595/595067.png",
    ];
    
    $img = $illustrations[$type] ?? $illustrations["error"];
    $color = $type === "success" ? "green" : ($type === "warning" ? "yellow" : "red");

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <script src="https://cdn.tailwindcss.com"></script>
        <title><?php echo $title; ?></title>

        <style>
            .fade-in {
                animation: fadeIn 0.7s ease-in-out;
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(15px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>
    </head>

    <body class="bg-gray-900 min-h-screen flex items-center justify-center p-5">
        <div class="bg-gray-800 max-w-md w-full rounded-xl p-8 shadow-2xl text-center text-white fade-in">
            <!-- <img src="<?php echo $img; ?>" class="w-40 mx-auto mb-6 animate-pulse" /> -->

            <h1 class="text-3xl font-bold mb-3 text-<?php echo $color; ?>-400">
                <?php echo $title; ?>
            </h1>

            <p class="text-gray-300 mb-6 leading-relaxed">
                <?php echo $message; ?>
            </p>

            <?php if ($redirect): ?>
                <p class="text-gray-400 text-sm mb-4 animate-pulse">
                    Redirecting in 3 seconds...
                </p>
                <script>
                    setTimeout(() => {
                        window.location.href = "<?php echo $redirect; ?>";
                    }, 3000);
                </script>
            <?php endif; ?>

            <a href="../index.php"
               class="inline-block mt-3 bg-gray-700 hover:bg-gray-600 px-6 py-3 rounded-lg font-semibold transition">
                Go Back
            </a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/*
|--------------------------------------------------------------------------
| AUTH CHECK
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['email'])) {
    showModernPage("Unauthorized", "Please login first.", "error");
}

$session_email = $_SESSION['email'];

/*
|--------------------------------------------------------------------------
| ONLY POST REQUESTS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showModernPage("Invalid Request", "Only POST requests are allowed.", "error");
}

/*
|--------------------------------------------------------------------------
| CHECK IF TEAM ALREADY REGISTERED
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("SELECT id, approval, txn_id FROM teams WHERE session_email = ?");
$stmt->bind_param("s", $session_email);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($data) {
    if ($data['approval'] == 0 && empty($data['txn_id'])) {
        $_SESSION['team_id'] = $data['id'];
        $_SESSION['can_pay'] = true;

        showModernPage(
            "Continue Payment",
            "Your team is already registered. Please complete your payment.",
            "success",
            "../payment.php"
        );
    }

    showModernPage("Duplicate Registration", "A team is already registered using this email.", "warning");
}

/*
|--------------------------------------------------------------------------
| COLLECT FORM DATA
|--------------------------------------------------------------------------
*/
$team_logo      = $_FILES['team_logo'] ?? null;
$contact_number = $_POST['contact_number'] ?? '';
$contact_email  = $_POST['contact_email'] ?? '';
$team_captain   = $_POST['captain_name'] ?? '';
$referral_code  = trim($_POST['referral_code'] ?? '');

$players = [
    ['real' => $_POST['player1_real'], 'ign' => $_POST['player1_ign']],
    ['real' => $_POST['player2_real'], 'ign' => $_POST['player2_ign']],
    ['real' => $_POST['player3_real'], 'ign' => $_POST['player3_ign']],
    ['real' => $_POST['player4_real'], 'ign' => $_POST['player4_ign']],
];

/*
|--------------------------------------------------------------------------
| REFERRAL VALIDATION
|--------------------------------------------------------------------------
*/
$ref_user = null;

if ($referral_code !== "") {
    $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = ?");
    $stmt->bind_param("s", $referral_code);
    $stmt->execute();
    $ref_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$ref_user) {
        showModernPage("Invalid Referral Code", "No user found with this referral code.", "warning");
    }
}

/*
|--------------------------------------------------------------------------
| LOGO UPLOAD VALIDATION
|--------------------------------------------------------------------------
*/
$logo_path = "";

if ($team_logo && !empty($team_logo['name'])) {

    if ($team_logo['size'] > 1024 * 1024) {
        showModernPage("Image Too Large", "Logo must be below 1 MB.", "error");
    }

    $ext = strtolower(pathinfo($team_logo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif'])) {
        showModernPage("Invalid File Type", "Only JPG, PNG, GIF allowed.", "error");
    }

    $new_name = uniqid("team_") . "." . $ext;
    $folder = "uploads/logos/";
    if (!is_dir($folder)) mkdir($folder, 0755, true);

    $target = $folder . $new_name;

    if (!move_uploaded_file($team_logo['tmp_name'], $target)) {
        showModernPage("Upload Failed", "Could not upload team logo.", "error");
    }

    $logo_path = $target;
}

/*
|--------------------------------------------------------------------------
| INSERT TEAM INTO DATABASE
|--------------------------------------------------------------------------
*/
$amount   = 1600;
$approval = 0;
$txn_id   = '';

$stmt = $conn->prepare("
    INSERT INTO teams (
        session_email, contact_email, contact_number, team_captain, referral_code, logo_path,
        player1_real, player1_ign, player2_real, player2_ign,
        player3_real, player3_ign, player4_real, player4_ign,
        amount, approval, txn_id
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "ssssssssssssssiis",
    $session_email,
    $contact_email,
    $contact_number,
    $team_captain,
    $referral_code,
    $logo_path,
    $players[0]['real'], $players[0]['ign'],
    $players[1]['real'], $players[1]['ign'],
    $players[2]['real'], $players[2]['ign'],
    $players[3]['real'], $players[3]['ign'],
    $amount,
    $approval,
    $txn_id
);

if (!$stmt->execute()) {
    showModernPage("Database Error", $stmt->error, "error");
}

$team_id = $stmt->insert_id;
$stmt->close();

$_SESSION['team_id'] = $team_id;
$_SESSION['can_pay'] = true;

/*
|--------------------------------------------------------------------------
| HANDLE REFERRAL INSERT (ONLY IF VALID)
|--------------------------------------------------------------------------
*/
if ($ref_user) {

    $referrer_id = $ref_user['id'];

    // Get current user ID
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $session_email);
    $stmt->execute();
    $current_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($referrer_id == $current_user['id']) {
        showModernPage("Invalid Referral", "You cannot refer yourself.", "warning");
    }

    // Prevent duplicate referral records
    $stmt = $conn->prepare("SELECT id FROM referrals WHERE referrer_user_id = ? AND referred_user_id = ?");
    $stmt->bind_param("ii", $referrer_id, $current_user['id']);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows;
    $stmt->close();

    if ($exists == 0) {
        $stmt = $conn->prepare("
            INSERT INTO referrals (referrer_user_id, referred_user_id, amount, status, created_at)
            VALUES (?, ?, 200, 0, NOW())
        ");
        $stmt->bind_param("ii", $referrer_id, $current_user['id']);
        $stmt->execute();
        $stmt->close();
    }
}

$conn->close();

/*
|--------------------------------------------------------------------------
| SUCCESS PAGE (AUTO REDIRECT TO PAYMENT)
|--------------------------------------------------------------------------
*/
showModernPage(
    "Registration Successful",
    "Your team was registered successfully! Redirecting to payment...",
    "success",
    "../payment.php"
);
?>
