<?php
session_start();
require '../includes/db_connect.php';
require '../includes/mailer.php';

// If you use Dompdf via Composer, make sure this path is correct
// composer require dompdf/dompdf
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Helper functions
function sendMailToTeam($team_id, $subject, $body)
{
    global $conn;
    $stmt = $conn->prepare("SELECT contact_email FROM teams WHERE id = ?");
    $stmt->bind_param("i", $team_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res && !empty($res['contact_email'])) {
        // sendMail is expected from includes/mailer.php
        sendMail($res['contact_email'], $subject, $body);
    }
}

function logAdminAction($admin_id, $action)
{
    global $conn;
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)");
    $stmt->bind_param("is", $admin_id, $action);
    $stmt->execute();
}

/* ---------------------- PDF EXPORT (INLINE PREVIEW) ---------------------- */
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    // Fetch up to 1000 teams (you can adjust or remove limit)
    $teams_stmt = $conn->prepare("SELECT id, contact_email, session_email, contact_number, team_captain, referral_code, logo_path, player1_real, player1_ign, player2_real, player2_ign, player3_real, player3_ign, player4_real, player4_ign, amount, approval, txn_id, created_at FROM teams ORDER BY created_at DESC LIMIT 1000");
    $teams_stmt->execute();
    $res = $teams_stmt->get_result();

    // Build HTML for PDF
    $html = '
    <html>
    <head>
        <meta charset="utf-8">
        <style>
            body {
                font-family: DejaVu Sans, Arial, sans-serif;
                font-size: 11px;
                color: #111827;
            }
            h1 {
                text-align: center;
                font-size: 18px;
                margin-bottom: 6px;
            }
            .subtitle {
                text-align: center;
                font-size: 11px;
                color: #6b7280;
                margin-bottom: 16px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 12px;
            }
            th, td {
                border: 1px solid #d1d5db;
                padding: 4px 6px;
                vertical-align: top;
            }
            th {
                background: #f3f4f6;
                font-weight: 600;
                font-size: 10px;
                text-transform: uppercase;
            }
            .status-approved {
                color: #16a34a;
                font-weight: 600;
            }
            .status-pending {
                color: #eab308;
                font-weight: 600;
            }
            .status-disapproved {
                color: #dc2626;
                font-weight: 600;
            }
            .small {
                font-size: 10px;
            }
        </style>
    </head>
    <body>
        <h1>Teams List</h1>
        <div class="subtitle">Full Teams Report (Latest 1000 records)</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Captain</th>
                    <th>Emails</th>
                    <th>Phone</th>
                    <th>Players</th>
                    <th>Amount / Txn</th>
                    <th>Status</th>
                    <th>Referral / Created</th>
                </tr>
            </thead>
            <tbody>
    ';

    while ($team = $res->fetch_assoc()) {
        $status = (int) $team['approval'];
        if ($status === 1) {
            $statusLabel = 'Approved';
            $statusClass = 'status-approved';
        } elseif ($status === -1) {
            $statusLabel = 'Disapproved';
            $statusClass = 'status-disapproved';
        } else {
            $statusLabel = 'Pending';
            $statusClass = 'status-pending';
        }

        $players = [];
        $players[] = 'P1: ' . htmlspecialchars($team['player1_real']) . ' (' . htmlspecialchars($team['player1_ign']) . ')';
        $players[] = 'P2: ' . htmlspecialchars($team['player2_real']) . ' (' . htmlspecialchars($team['player2_ign']) . ')';
        $players[] = 'P3: ' . htmlspecialchars($team['player3_real']) . ' (' . htmlspecialchars($team['player3_ign']) . ')';
        $players[] = 'P4: ' . htmlspecialchars($team['player4_real']) . ' (' . htmlspecialchars($team['player4_ign']) . ')';

        $html .= '<tr>
            <td class="small">' . (int) $team['id'] . '</td>
            <td class="small">' . htmlspecialchars($team['team_captain']) . '</td>
            <td class="small">
                Contact: ' . htmlspecialchars($team['contact_email']) . '<br>
                Session: ' . htmlspecialchars($team['session_email']) . '
            </td>
            <td class="small">' . htmlspecialchars($team['contact_number']) . '</td>
            <td class="small">' . implode('<br>', $players) . '</td>
            <td class="small">
                Amount: ' . htmlspecialchars($team['amount']) . '<br>
                Txn: ' . htmlspecialchars($team['txn_id']) . '
            </td>
            <td class="small ' . $statusClass . '">' . $statusLabel . '</td>
            <td class="small">
                Referral: ' . htmlspecialchars($team['referral_code']) . '<br>
                Created: ' . htmlspecialchars($team['created_at']) . '
            </td>
        </tr>';
    }

    $html .= '
            </tbody>
        </table>
    </body>
    </html>
    ';

    // Configure Dompdf
    $options = new Options();
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    // Inline preview in browser (no forced download)
    $dompdf->stream('teams_list.pdf', ['Attachment' => false]);
    exit();
}

/* ---------------------- POST HANDLING (APPROVE / DISAPPROVE / RESET) ---------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        die('Invalid CSRF token');
    }

    $action  = $_POST['action'] ?? '';
    $team_id = intval($_POST['team_id'] ?? 0);

    if ($team_id > 0) {
        // Fetch team (prepared)
        $stmt = $conn->prepare("SELECT * FROM teams WHERE id = ?");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        $team = $stmt->get_result()->fetch_assoc();

        if (!$team) {
            die('Team not found');
        }

        $flash = null;
        $conn->begin_transaction();
        try {
            if ($action === 'approve') {
                $u = $conn->prepare("UPDATE teams SET approval = 1 WHERE id = ?");
                $u->bind_param("i", $team_id);
                $u->execute();

                // Professional approval email
                $captainName   = htmlspecialchars($team['team_captain']);
                $contactNumber = htmlspecialchars($team['contact_number']);
                $subject = "Your Team Registration Has Been Approved";

                $body = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <title>Team Approved</title>
                </head>
                <body style="margin:0;padding:0;background:#0f172a;font-family:Arial,Helvetica,sans-serif;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="background:#0f172a;padding:24px 0;">
                        <tr>
                            <td align="center">
                                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#020617;border-radius:12px;overflow:hidden;border:1px solid #1f2937;">
                                    <tr>
                                        <td style="padding:18px 24px;border-bottom:1px solid #1f2937;background:#020617;">
                                            <h1 style="margin:0;font-size:18px;color:#e5e7eb;">Team Registration Approved</h1>
                                            <p style="margin:4px 0 0;font-size:12px;color:#9ca3af;">You are now officially confirmed for the event.</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:20px 24px 10px;">
                                            <p style="margin:0 0 10px;font-size:13px;color:#e5e7eb;">Hi ' . $captainName . ',</p>
                                            <p style="margin:0 0 10px;font-size:13px;color:#d1d5db;line-height:1.6;">
                                                We are pleased to inform you that your payment has been successfully verified and your team registration has been <strong style="color:#22c55e;">approved</strong>.
                                            </p>
                                            <table cellpadding="0" cellspacing="0" style="width:100%;margin:10px 0 12px;font-size:12px;color:#d1d5db;">
                                                <tr>
                                                    <td style="padding:6px 0;width:120px;color:#9ca3af;">Team Captain</td>
                                                    <td style="padding:6px 0;">' . $captainName . '</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding:6px 0;width:120px;color:#9ca3af;">Registered Email</td>
                                                    <td style="padding:6px 0;">' . htmlspecialchars($team['contact_email']) . '</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding:6px 0;width:120px;color:#9ca3af;">Contact Number</td>
                                                    <td style="padding:6px 0;">' . ($contactNumber ?: 'Not provided') . '</td>
                                                </tr>
                                            </table>

                                            <div style="margin:12px 0 14px;padding:10px 12px;border-radius:8px;background:#022c22;border:1px solid #14532d;">
                                                <p style="margin:0;font-size:12px;color:#bbf7d0;line-height:1.5;">
                                                    <strong style="color:#22c55e;">Next steps:</strong><br>
                                                    • Ensure all team members are aware of the match schedule and rules.<br>
                                                    • Join the official communication channel, if shared by the organizers.<br>
                                                    • Be online and ready at least 15 minutes before your scheduled match time.
                                                </p>
                                            </div>

                                            <p style="margin:0 0 10px;font-size:12px;color:#9ca3af;line-height:1.6;">
                                                <strong>Important:</strong> Participation is subject to compliance with all event rules and fair-play guidelines.
                                                Any violation may lead to disqualification without refund.
                                            </p>

                                            <p style="margin:18px 0 4px;font-size:12px;color:#e5e7eb;">Best regards,</p>
                                            <p style="margin:0 0 4px;font-size:12px;color:#d1d5db;"><strong>Event Management Team</strong></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:10px 24px 14px;border-top:1px solid #1f2937;background:#020617;">
                                            <p style="margin:0;font-size:10px;color:#6b7280;line-height:1.5;">
                                                This is an automated notification regarding your tournament registration.
                                                If you have any questions, please reach out to the official support channel shared by the organizers.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
                ';

                sendMailToTeam($team_id, $subject, $body);

                // Update referrals where referred_user_id matches contact_email
                if (!empty($team['contact_email'])) {
                    $r = $conn->prepare("UPDATE referrals SET status = 'credited' WHERE referred_user_id = ?");
                    $r->bind_param("s", $team['contact_email']);
                    $r->execute();
                }

                logAdminAction($_SESSION['admin_id'], "Approved team ID $team_id");

                $flash = [
                    'type'    => 'success',
                    'title'   => 'Team Approved',
                    'message' => 'Approval email has been sent to ' . $team['contact_email']
                ];

            } elseif ($action === 'disapprove') {
                $u = $conn->prepare("UPDATE teams SET approval = -1 WHERE id = ?");
                $u->bind_param("i", $team_id);
                $u->execute();

                $captainName   = htmlspecialchars($team['team_captain']);
                $contactNumber = !empty($team['contact_number']) ? htmlspecialchars($team['contact_number']) : 'N/A';

                $subject = "Issue With Your Payment Verification";

                $body = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <title>Payment Verification Issue</title>
                </head>
                <body style="margin:0;padding:0;background:#0b1120;font-family:Arial,Helvetica,sans-serif;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="background:#0b1120;padding:24px 0;">
                        <tr>
                            <td align="center">
                                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#020617;border-radius:12px;overflow:hidden;border:1px solid #1f2937;">
                                    <tr>
                                        <td style="padding:18px 24px;border-bottom:1px solid #1f2937;background:#020617;">
                                            <h1 style="margin:0;font-size:18px;color:#fee2e2;">Action Required: Payment Could Not Be Verified</h1>
                                            <p style="margin:4px 0 0;font-size:12px;color:#fecaca;">We could not verify your payment details.</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:20px 24px 10px;">
                                            <p style="margin:0 0 10px;font-size:13px;color:#e5e7eb;">Hi ' . $captainName . ',</p>
                                            <p style="margin:0 0 10px;font-size:13px;color:#e5e7eb;line-height:1.6;">
                                                We attempted to verify your payment for the tournament registration, but unfortunately, the verification <strong style="color:#f97373;">could not be completed</strong>
                                                due to an issue with the UTR/transaction details provided.
                                            </p>

                                            <div style="margin:12px 0 14px;padding:10px 12px;border-radius:8px;background:#450a0a;border:1px solid #7f1d1d;">
                                                <p style="margin:0;font-size:12px;color:#fecaca;line-height:1.6;">
                                                    <strong>To resolve this, please:</strong><br>
                                                    • Re-check your payment details and confirm the transaction status in your bank or payment app.<br>
                                                    • Keep a screenshot or reference ID of the successful transaction ready.<br>
                                                    • Contact our support team using the details below and share the correct UTR / transaction reference.
                                                </p>
                                            </div>

                                            <table cellpadding="0" cellspacing="0" style="width:100%;margin:10px 0 12px;font-size:12px;color:#e5e7eb;">
                                                <tr>
                                                    <td style="padding:6px 0;width:140px;color:#9ca3af;">Registered Email</td>
                                                    <td style="padding:6px 0;">' . htmlspecialchars($team['contact_email']) . '</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding:6px 0;width:140px;color:#9ca3af;">Contact Number</td>
                                                    <td style="padding:6px 0;">' . $contactNumber . '</td>
                                                </tr>
                                            </table>

                                            <p style="margin:0 0 10px;font-size:12px;color:#fca5a5;line-height:1.6;">
                                                <strong>Note:</strong> Until the payment is successfully verified, your team will not be treated as confirmed for the tournament.
                                                Incomplete or invalid information may lead to cancellation of the registration without refund, as per the event terms and conditions.
                                            </p>

                                            <p style="margin:18px 0 4px;font-size:12px;color:#e5e7eb;">Best regards,</p>
                                            <p style="margin:0 0 4px;font-size:12px;color:#d1d5db;"><strong>Event Management Team</strong></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:10px 24px 14px;border-top:1px solid #1f2937;background:#020617;">
                                            <p style="margin:0;font-size:10px;color:#6b7280;line-height:1.5;">
                                                This is an automated notification about your payment verification status.
                                                If you have already resolved this, you may safely ignore any previous messages.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
                ';

                sendMailToTeam($team_id, $subject, $body);

                logAdminAction($_SESSION['admin_id'], "Disapproved team ID $team_id");

                $flash = [
                    'type'    => 'error',
                    'title'   => 'Payment Not Verified',
                    'message' => 'A follow-up email has been sent to ' . $team['contact_email']
                ];

            } elseif ($action === 'remove') {
                $u = $conn->prepare("UPDATE teams SET approval = 0 WHERE id = ?");
                $u->bind_param("i", $team_id);
                $u->execute();

                logAdminAction($_SESSION['admin_id'], "Reset approval for team ID $team_id to Pending (0)");

                $flash = [
                    'type'    => 'info',
                    'title'   => 'Status Reset',
                    'message' => 'Approval has been reset to pending for ' . $team['contact_email']
                ];
            } else {
                throw new Exception("Unknown action");
            }

            $conn->commit();

            if ($flash) {
                $_SESSION['flash'] = $flash;
            }

            header("Location: " . $_SERVER['PHP_SELF']);
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['flash'] = [
                'type'    => 'error',
                'title'   => 'Database Error',
                'message' => $e->getMessage()
            ];
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

/* ---------------------- FETCH TEAMS FOR PAGE ---------------------- */
$teams_stmt = $conn->prepare("SELECT id, contact_email, session_email, contact_number, team_captain, referral_code, logo_path, player1_real, player1_ign, player2_real, player2_ign, player3_real, player3_ign, player4_real, player4_ign, amount, approval, txn_id, created_at FROM teams ORDER BY created_at DESC LIMIT 1000");
$teams_stmt->execute();
$result = $teams_stmt->get_result();

$teams           = [];
$totalTeams      = 0;
$approvedCount   = 0;
$pendingCount    = 0;
$disapprovedCount = 0;

while ($row = $result->fetch_assoc()) {
    $teams[] = $row;
    $totalTeams++;
    if ((int)$row['approval'] === 1) {
        $approvedCount++;
    } elseif ((int)$row['approval'] === -1) {
        $disapprovedCount++;
    } else {
        $pendingCount++;
    }
}

// Grab any flash for toast and then clear
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teams Management — Admin</title>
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
        .toast {
            min-width: 240px;
            max-width: 360px;
            padding: 10px 14px;
            border-radius: 12px;
            box-shadow: 0 6px 24px rgba(15,23,42,0.45);
            color: #ffffff;
            font-size: 11px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .toast-success { background: linear-gradient(90deg,#22c55e,#16a34a); }
        .toast-error { background: linear-gradient(90deg,#f97373,#dc2626); }
        .toast-info { background: linear-gradient(90deg,#3b82f6,#1d4ed8); }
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
                <h1 class="text-sm font-medium text-gray-900">Teams Management</h1>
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

        <!-- Page Content (MIDDLE PART CHANGED) -->
        <main class="flex-1 p-4 lg:p-6">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 card-hover">
                <!-- Top bar -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">Teams</h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Review team registrations, approve or disapprove payments, reset statuses and export a detailed list as PDF.
                        </p>
                    </div>
                    <div class="flex flex-col md:flex-row md:items-center gap-2 text-[11px]">
                        <div class="flex items-center flex-wrap gap-3">
                            <span><strong><?= $totalTeams ?></strong> total</span>
                            <span class="text-green-600"><strong><?= $approvedCount ?></strong> approved</span>
                            <span class="text-yellow-600"><strong><?= $pendingCount ?></strong> pending</span>
                            <span class="text-red-600"><strong><?= $disapprovedCount ?></strong> disapproved</span>
                        </div>
                        <button
                            type="button"
                            onclick="window.open('?export=pdf', '_blank');"
                            class="inline-flex items-center px-3 py-1.5 rounded-button bg-primary text-white text-[11px] hover:opacity-90 mt-1 md:mt-0"
                        >
                            <i class="ri-file-download-line mr-1"></i> Export as PDF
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
                                placeholder="Search by ID, captain, email, phone, txn, player..."
                            >
                        </div>
                        <div>
                            <select
                                id="status-filter"
                                class="border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary"
                            >
                                <option value="all">All statuses</option>
                                <option value="0">Pending</option>
                                <option value="1">Approved</option>
                                <option value="-1">Disapproved</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-[11px] text-gray-500">
                        Showing <span id="visible-count"><?= $totalTeams ?></span> teams
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-xs">
                        <thead class="bg-gray-100 text-gray-700 text-[11px] uppercase tracking-wide">
                        <tr>
                            <th class="py-2 px-3">ID</th>
                            <th class="py-2 px-3">Captain / Email</th>
                            <th class="py-2 px-3">Phone</th>
                            <th class="py-2 px-3">Players</th>
                            <th class="py-2 px-3">Amount / Txn</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3 text-right">Actions</th>
                        </tr>
                        </thead>
                        <tbody id="teams-tbody" class="text-[11px]">
                        <?php if (!empty($teams)): ?>
                            <?php foreach ($teams as $team): ?>
                                <?php
                                    $approval = (int)$team['approval'];
                                    if ($approval === 1) {
                                        $statusLabel = 'Approved';
                                        $statusColor = 'bg-green-100 text-green-700';
                                    } elseif ($approval === -1) {
                                        $statusLabel = 'Disapproved';
                                        $statusColor = 'bg-red-100 text-red-700';
                                    } else {
                                        $statusLabel = 'Pending';
                                        $statusColor = 'bg-yellow-100 text-yellow-700';
                                    }

                                    $searchBlob = strtolower(
                                        ($team['id'] ?? '') . ' ' .
                                        ($team['team_captain'] ?? '') . ' ' .
                                        ($team['contact_email'] ?? '') . ' ' .
                                        ($team['contact_number'] ?? '') . ' ' .
                                        ($team['txn_id'] ?? '') . ' ' .
                                        ($team['player1_real'] ?? '') . ' ' . ($team['player1_ign'] ?? '') . ' ' .
                                        ($team['player2_real'] ?? '') . ' ' . ($team['player2_ign'] ?? '') . ' ' .
                                        ($team['player3_real'] ?? '') . ' ' . ($team['player3_ign'] ?? '') . ' ' .
                                        ($team['player4_real'] ?? '') . ' ' . ($team['player4_ign'] ?? '')
                                    );
                                ?>
                                <tr
                                    class="border-b hover:bg-gray-50 cursor-pointer"
                                    data-blob="<?= htmlspecialchars($searchBlob) ?>"
                                    data-status="<?= htmlspecialchars((string)$approval) ?>"
                                    onclick="toggleDetailRow(<?= (int)$team['id'] ?>, event)"
                                >
                                    <td class="py-2 px-3 align-top">
                                        <div class="font-medium text-gray-900"><?= (int)$team['id'] ?></div>
                                        <div class="text-[10px] text-gray-500"><?= htmlspecialchars($team['created_at']) ?></div>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($team['team_captain']) ?></div>
                                        <div class="text-[10px] text-gray-500"><?= htmlspecialchars($team['contact_email']) ?></div>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <div class="text-[11px] text-gray-800"><?= htmlspecialchars($team['contact_number']) ?></div>
                                        <div class="text-[10px] text-gray-500">
                                            Session: <?= htmlspecialchars($team['session_email'] ?? '') ?>
                                        </div>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <div class="text-[10px]">
                                            <div>P1: <?= htmlspecialchars($team['player1_real']) ?> (<?= htmlspecialchars($team['player1_ign']) ?>)</div>
                                            <div>P2: <?= htmlspecialchars($team['player2_real']) ?> (<?= htmlspecialchars($team['player2_ign']) ?>)</div>
                                            <div>P3: <?= htmlspecialchars($team['player3_real']) ?> (<?= htmlspecialchars($team['player3_ign']) ?>)</div>
                                            <div>P4: <?= htmlspecialchars($team['player4_real']) ?> (<?= htmlspecialchars($team['player4_ign']) ?>)</div>
                                        </div>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <div class="text-[11px] text-gray-900">₹ <?= htmlspecialchars($team['amount']) ?></div>
                                        <div class="text-[10px] text-gray-500"><?= htmlspecialchars($team['txn_id']) ?></div>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full <?= $statusColor ?> text-[10px] font-medium">
                                            <?= $statusLabel ?>
                                        </span>
                                        <div class="text-[10px] text-gray-500 mt-1">
                                            Ref: <?= htmlspecialchars($team['referral_code'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td class="py-2 px-3 align-top text-right whitespace-nowrap" onclick="event.stopPropagation();">
                                        <div class="inline-flex flex-wrap justify-end gap-1">
                                            <?php if ($approval !== 1): ?>
                                                <button
                                                    type="button"
                                                    class="px-2 py-1 border border-gray-200 rounded-button text-[10px] hover:bg-gray-100"
                                                    onclick="openActionModal(<?= (int)$team['id'] ?>, 'approve')"
                                                >
                                                    <i class="ri-check-line mr-1"></i> Approve
                                                </button>
                                            <?php else: ?>
                                                <button
                                                    type="button"
                                                    class="px-2 py-1 border border-gray-200 rounded-button text-[10px] hover:bg-gray-100"
                                                    onclick="openActionModal(<?= (int)$team['id'] ?>, 'disapprove')"
                                                >
                                                    <i class="ri-close-line mr-1"></i> Disapprove
                                                </button>
                                            <?php endif; ?>
                                            <button
                                                type="button"
                                                class="px-2 py-1 border border-gray-200 rounded-button text-[10px] hover:bg-gray-100"
                                                onclick="openActionModal(<?= (int)$team['id'] ?>, 'remove')"
                                            >
                                                <i class="ri-refresh-line mr-1"></i> Reset
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <!-- Detail row -->
                                <tr id="detail-row-<?= (int)$team['id'] ?>" class="hidden bg-gray-50">
                                    <td colspan="7" class="py-3 px-3">
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-[11px]">
                                            <div class="space-y-2">
                                                <?php
                                                    $logoPath = '../' . ($team['logo_path'] ?: 'uploads/logos/team_6925a3a3610bc.png');
                                                    $logoEsc  = htmlspecialchars($logoPath);
                                                ?>
                                                <img
                                                    src="<?= $logoEsc ?>"
                                                    alt="Team Logo"
                                                    class="w-24 h-24 object-contain rounded-md border border-gray-200 bg-white"
                                                    onerror="this.src='../uploads/logos/team_6925a3a3610bc.png'"
                                                >
                                                <div class="text-[10px] text-gray-600">
                                                    <div><span class="font-medium text-gray-800">Referral Code:</span> <?= htmlspecialchars($team['referral_code']) ?></div>
                                                    <div><span class="font-medium text-gray-800">Created:</span> <?= htmlspecialchars($team['created_at']) ?></div>
                                                </div>
                                            </div>
                                            <div class="space-y-2 text-[11px]">
                                                <div>
                                                    <div class="text-[10px] text-gray-500">Contact Email</div>
                                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($team['contact_email']) ?></div>
                                                </div>
                                                <div>
                                                    <div class="text-[10px] text-gray-500">Session Email</div>
                                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($team['session_email'] ?? '') ?></div>
                                                </div>
                                                <div>
                                                    <div class="text-[10px] text-gray-500">Phone</div>
                                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($team['contact_number']) ?></div>
                                                </div>
                                                <div>
                                                    <div class="text-[10px] text-gray-500">Txn ID</div>
                                                    <div class="font-medium text-gray-900 break-all"><?= htmlspecialchars($team['txn_id']) ?></div>
                                                </div>
                                            </div>
                                            <div class="space-y-2 text-[11px]">
                                                <div class="text-[10px] text-gray-500 mb-1">Players</div>
                                                <div><span class="font-medium">Player 1:</span> <?= htmlspecialchars($team['player1_real']) ?> (<?= htmlspecialchars($team['player1_ign']) ?>)</div>
                                                <div><span class="font-medium">Player 2:</span> <?= htmlspecialchars($team['player2_real']) ?> (<?= htmlspecialchars($team['player2_ign']) ?>)</div>
                                                <div><span class="font-medium">Player 3:</span> <?= htmlspecialchars($team['player3_real']) ?> (<?= htmlspecialchars($team['player3_ign']) ?>)</div>
                                                <div><span class="font-medium">Player 4:</span> <?= htmlspecialchars($team['player4_real']) ?> (<?= htmlspecialchars($team['player4_ign']) ?>)</div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-4 px-3 text-center text-[11px] text-gray-500">
                                    No teams found.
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

<!-- Action Confirm Modal -->
<div id="action-modal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <div class="absolute inset-0 bg-black bg-opacity-50" onclick="closeActionModal()"></div>
    <div class="relative bg-white rounded-lg shadow-lg w-full max-w-md mx-4 p-4">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-900" id="action-modal-title">Confirm Action</h3>
            <button type="button" onclick="closeActionModal()" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="team_id" id="action-team-id" value="">
            <input type="hidden" name="action" id="action-name" value="">
            <p id="action-message" class="text-[11px] text-gray-700 mb-4"></p>
            <div class="flex items-center justify-end space-x-2">
                <button
                    type="button"
                    onclick="closeActionModal()"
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

<!-- Toast Container -->
<div id="toast-container" class="fixed bottom-4 right-4 z-50 space-y-2"></div>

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

    // Search & filter
    const searchInput  = document.getElementById('search-input');
    const statusFilter = document.getElementById('status-filter');
    const tbody        = document.getElementById('teams-tbody');
    const visibleCount = document.getElementById('visible-count');

    function applyFilters() {
        const searchVal = (searchInput.value || '').toLowerCase().trim();
        const statusVal = statusFilter.value;
        const rows      = tbody ? tbody.querySelectorAll('tr') : [];

        let visible = 0;

        // Only apply to summary rows (skip detail rows)
        rows.forEach(row => {
            if (!row.hasAttribute('data-blob')) return;

            const blob   = (row.getAttribute('data-blob') || '').toLowerCase();
            const status = row.getAttribute('data-status') || '';

            const matchesSearch =
                !searchVal ||
                blob.includes(searchVal);

            const matchesStatus =
                statusVal === 'all' ||
                statusVal === status;

            const id = row.id ? row.id.replace('row-', '') : row.getAttribute('data-id');
            const detailRow = document.getElementById('detail-row-' + id);

            if (matchesSearch && matchesStatus) {
                row.classList.remove('hidden');
                visible++;
                if (detailRow && !detailRow.classList.contains('hidden')) {
                    detailRow.classList.remove('hidden');
                }
            } else {
                row.classList.add('hidden');
                if (detailRow) detailRow.classList.add('hidden');
            }
        });

        if (visibleCount) {
            visibleCount.textContent = visible;
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);

    applyFilters();

    // Flash toast from PHP (if any)
    <?php if (!empty($flash)): ?>
    showToast(<?= json_encode($flash['type']) ?>, <?= json_encode($flash['title']) ?>, <?= json_encode($flash['message']) ?>);
    <?php endif; ?>
});

/* ---------------------- DETAIL ROW TOGGLE ---------------------- */
function toggleDetailRow(id, event) {
    // If click originated from button area, ignore (handled separately)
    if (event && (event.target.closest('button') || event.target.closest('a') || event.target.closest('input'))) {
        return;
    }
    const row = document.getElementById('detail-row-' + id);
    if (!row) return;
    row.classList.toggle('hidden');
}

/* ---------------------- ACTION MODAL ---------------------- */
function openActionModal(teamId, actionKey) {
    const modal   = document.getElementById('action-modal');
    const idInput = document.getElementById('action-team-id');
    const actInput= document.getElementById('action-name');
    const msgEl   = document.getElementById('action-message');
    const titleEl = document.getElementById('action-modal-title');

    if (!modal) return;

    if (idInput)  idInput.value  = teamId;
    if (actInput) actInput.value = actionKey;

    let title = 'Confirm Action';
    let msg   = 'Are you sure you want to proceed with this action for this team?';

    if (actionKey === 'approve') {
        title = 'Approve Team Registration';
        msg   = 'Are you sure you want to approve this team\'s payment and mark the registration as confirmed? An approval email will be sent automatically.';
    } else if (actionKey === 'disapprove') {
        title = 'Disapprove Team Registration';
        msg   = 'Are you sure you want to mark this payment as not verified? A follow-up email will be sent asking the captain to resolve the issue.';
    } else if (actionKey === 'remove') {
        title = 'Reset Approval Status';
        msg   = 'Are you sure you want to reset this team status back to Pending? No email will be sent for this action.';
    }

    if (titleEl) titleEl.textContent = title;
    if (msgEl)   msgEl.textContent   = msg;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeActionModal() {
    const modal = document.getElementById('action-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

/* ---------------------- TOAST SYSTEM ---------------------- */
function showToast(type, title, message) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    let cls = 'toast-info';
    if (type === 'success') cls = 'toast-success';
    else if (type === 'error') cls = 'toast-error';

    const toast = document.createElement('div');
    toast.className = 'toast ' + cls;
    toast.innerHTML = `
        <div class="mt-0.5">
            <div class="font-semibold mb-1 text-[11px]">${title}</div>
            <div class="text-[10px] leading-snug">${message}</div>
        </div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(4px)';
        setTimeout(() => toast.remove(), 300);
    }, 2800);
}
</script>
</body>
</html>
