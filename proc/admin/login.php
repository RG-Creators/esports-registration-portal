<?php
session_start();
include '../includes/db_connect.php';

/* --------------------------
   SECURITY HEADERS
--------------------------- */
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
header("X-XSS-Protection: 1; mode=block");

/* --------------------------
   CSRF TOKEN GENERATION
--------------------------- */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* --------------------------
   BRUTE FORCE PROTECTION
--------------------------- */
$ip = $_SERVER['REMOTE_ADDR'];
$max_attempts = 5;
$lockout_minutes = 15;

if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = [];
if (!isset($_SESSION['login_attempts'][$ip])) {
    $_SESSION['login_attempts'][$ip] = ['count' => 0, 'last' => 0];
}

$attempts = &$_SESSION['login_attempts'][$ip];

$locked = false;
if ($attempts['count'] >= $max_attempts && (time() - $attempts['last']) < ($lockout_minutes * 60)) {
    $locked = true;
}

$error = "";

/* --------------------------
   LOGIN PROCESS
--------------------------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$locked) {

    // CSRF Validation
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        // Prepared secure admin check
        $stmt = $conn->prepare("SELECT id, password_hash FROM admins WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if (password_verify($password, $row['password_hash'])) {
                // SUCCESS — Reset attempts
                $attempts['count'] = 0;

                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['admin_email'] = $email;

                header("Location: index.php");
                exit();
            }
        }

        // FAILED ATTEMPT
        $attempts['count']++;
        $attempts['last'] = time();
        $error = "Invalid email or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            background: linear-gradient(to bottom right, #0f172a, #1e293b);
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center">

<div class="w-full max-w-md bg-white/10 backdrop-blur-xl shadow-2xl rounded-2xl p-8 border border-white/20">

    <div class="text-center mb-6">
        <h1 class="text-3xl font-bold text-white mb-2">Admin Login</h1>
        <p class="text-slate-300">Access your secure dashboard</p>
    </div>

    <?php if ($locked): ?>
        <div class="bg-red-600 text-white p-3 rounded mb-4 text-center text-sm">
            Too many failed attempts. Try again in <?= $lockout_minutes ?> minutes.
        </div>
    <?php endif; ?>

    <?php if ($error && !$locked): ?>
        <div class="bg-red-500 text-white p-3 rounded mb-4 text-center text-sm">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <label class="block mb-3">
            <span class="text-white">Email</span>
            <input type="email" name="email" required 
                   class="mt-1 w-full px-4 py-3 rounded-lg bg-white/20 text-white placeholder-slate-300 outline-none border border-transparent focus:border-blue-400">
        </label>

        <label class="block mb-6">
            <span class="text-white">Password</span>
            <input type="password" name="password" required 
                   class="mt-1 w-full px-4 py-3 rounded-lg bg-white/20 text-white placeholder-slate-300 outline-none border border-transparent focus:border-blue-400">
        </label>

        <button 
            class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-lg transition">
            Sign In
        </button>

    </form>

    <p class="text-center text-slate-300 text-xs mt-6">
        Protected with CSRF, XSS Shield & Brute Force Lock
    </p>

</div>

</body>
</html>
