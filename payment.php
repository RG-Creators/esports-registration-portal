<?php
session_start();
include 'proc/includes/db_connect.php';

if (!isset($_SESSION['can_pay']) || $_SESSION['can_pay'] !== true) {
    header("Location: index.php");
    exit;
}

$user_email = $_SESSION['email'];

// Fetch team for this session_email
$stmt = $conn->prepare("SELECT id, txn_id, amount, logo_path, approval FROM teams WHERE session_email = ? LIMIT 1");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$team = $result->fetch_assoc();

if (!$team) {
    die("No registration found. Please register your team first.");
}

$txn_id = $team['txn_id'];
$approval = $team['approval'];

// Determine if payment form should be shown
$show_form = (is_null($txn_id) || $txn_id === "" || $txn_id === "0") && $approval == 0;

$amount = $team['amount'] ?? 1600;
$qr_image = 'scanner.jpg'; // default QR placeholder

$show_toast = false;
$toast_message = "";
$toast_color = "bg-green-500";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['txn_id']) && $show_form) {
    $txn_input = trim($_POST['txn_id']);
    if (!empty($txn_input)) {
        $stmt = $conn->prepare("UPDATE teams SET txn_id = ? WHERE session_email = ?");
        $stmt->bind_param("ss", $txn_input, $user_email);
        if ($stmt->execute()) {
            $toast_message = "Payment submitted! Your payment will be verified within 30 minutes.";
            $show_toast = true;
        } else {
            $toast_message = "Database error. Please try again.";
            $toast_color = "bg-red-500";
            $show_toast = true;
        }
    }
} elseif (!$show_form) {
    // Show status toast
    if ($approval == 1) {
        $toast_message = "Payment verified! Wait for details. You will receive an email.";
        $toast_color = "bg-green-500";
    } else {
        $toast_message = "Payment already submitted. Waiting for verification.";
        $toast_color = "bg-yellow-500";
    }
    $show_toast = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Page</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 flex items-center justify-center min-h-screen relative">

<!-- Toast -->
<?php if($show_toast): ?>
<div id="toast" class="<?php echo $toast_color; ?> text-white px-6 py-4 rounded-xl shadow-lg transform translate-x-full transition-all duration-300 z-50 fixed top-5 right-5">
    <?php echo htmlspecialchars($toast_message); ?>
</div>
<?php endif; ?>

<div class="bg-gray-800/80 backdrop-blur-lg rounded-3xl shadow-2xl p-8 w-full max-w-4xl grid md:grid-cols-2 gap-8">

    <!-- QR and Payment Info -->
    <div class="flex flex-col items-center justify-center space-y-6">
        <img src="<?php echo htmlspecialchars($qr_image); ?>" alt="QR Code" class="w-64 h-64 object-contain rounded-xl shadow-lg">
        <div class="text-center space-y-2">
            <h2 class="text-2xl font-bold text-white">Amount: ₹<?php echo htmlspecialchars($amount); ?></h2>
            <p class="text-gray-300 text-sm">
                <?php if(!$show_form): ?>
                    <?php echo $approval == 1 ? "Payment verified, wait for details. You will receive an email." : "Payment already submitted. Waiting for verification."; ?>
                <?php else: ?>
                    Note: Please make the payment using the above QR and enter the Transaction/UTR ID below.
                <?php endif; ?>
            </p>
            <button onclick="openTerms()" class="text-purple-400 hover:underline text-sm">Terms & Conditions</button>
        </div>
    </div>

    <!-- TXN Input and Submit -->
    <?php if($show_form): ?>
    <div class="flex flex-col justify-center items-center space-y-6">
        <h2 class="text-xl font-semibold text-white mb-4">Enter Transaction / UTR ID</h2>
        <form method="POST" class="w-full flex flex-col space-y-4">
            <input type="text" name="txn_id" placeholder="Enter TXN/UTR number" required
                   class="w-full px-4 py-3 rounded-xl border border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-400 bg-gray-700 text-white">
            <button type="submit" class="w-full bg-purple-600 hover:bg-purple-500 py-3 rounded-xl text-white font-semibold">
                Submit Payment
            </button>
        </form>
        <a href="index.php" class="mt-4 text-gray-300 hover:text-white underline">Home</a>
    </div>
    <?php endif; ?>

</div>

<!-- Terms & Conditions Modal -->
<div id="terms-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-gray-800 text-white p-6 rounded-2xl max-w-3xl w-full relative">
        <button onclick="closeTerms()" class="absolute top-4 right-4 text-gray-400 hover:text-white text-xl">&times;</button>
        <h3 class="text-2xl font-bold mb-4">Terms & Conditions</h3>
        <p class="text-gray-300 text-sm space-y-2">
            1. Payment verification will take up to 30 minutes.<br>
            2. All payments must be completed via the QR provided.<br>
            3. Only registered users can make payments.<br>
            4. By submitting TXN, you agree to the tournament rules.<br>
            5. Organizer reserves the right to reject invalid payments.<br>
        </p>
    </div>
</div>

<script>
    function openTerms() {
        document.getElementById('terms-modal').classList.remove('hidden');
        document.getElementById('terms-modal').classList.add('flex');
    }
    function closeTerms() {
        document.getElementById('terms-modal').classList.remove('flex');
        document.getElementById('terms-modal').classList.add('hidden');
    }

    // Toast logic
    <?php if ($show_toast): ?>
        const toast = document.getElementById('toast');
        toast.classList.remove('translate-x-full');
        setTimeout(() => { toast.classList.add('translate-x-full'); }, 3000);
        setTimeout(() => { window.location.href = 'index.php'; }, 3200);
    <?php endif; ?>
</script>

</body>
</html>
