<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'proc/includes/db_connect.php';

$total_referral_amount = 0;

// -------------------------------------------------------
// ✅ Allow page to load even without login
//    Only run database code if session email exists
// -------------------------------------------------------
$isLoggedIn = isset($_SESSION['email']) && !empty($_SESSION['email']);
$userEmail  = $isLoggedIn ? $_SESSION['email'] : '';

if ($isLoggedIn) {

    $user_email = $_SESSION['email'];

    // Step 1: Fetch logged-in user's ID
    $stmt_user = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt_user->bind_param("s", $user_email);
    $stmt_user->execute();
    $res_user = $stmt_user->get_result();
    $user = $res_user->fetch_assoc();
    $stmt_user->close();

    if ($user) {
        $user_id = $user['id'];

        // Step 2: Get referrals for this user
        $stmt_ref = $conn->prepare("
            SELECT referred_user_id, amount 
            FROM referrals 
            WHERE referrer_user_id = ?
        ");
        $stmt_ref->bind_param("i", $user_id);
        $stmt_ref->execute();
        $ref_result = $stmt_ref->get_result();
        $stmt_ref->close();

        // Step 3: Loop referrals
        while ($ref = $ref_result->fetch_assoc()) {
            $referred_user_id = $ref['referred_user_id'];
            $amount = $ref['amount'];

            // Step 4: Fetch referred user email
            $stmt_u = $conn->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
            $stmt_u->bind_param("i", $referred_user_id);
            $stmt_u->execute();
            $user_email_row = $stmt_u->get_result()->fetch_assoc();
            $stmt_u->close();

            if (!$user_email_row) continue;

            $referred_email = $user_email_row['email'];

            // Step 5: Check approval status
            $stmt_team = $conn->prepare("
                SELECT approval 
                FROM teams 
                WHERE session_email = ? 
                LIMIT 1
            ");
            $stmt_team->bind_param("s", $referred_email);
            $stmt_team->execute();
            $team_row = $stmt_team->get_result()->fetch_assoc();
            $stmt_team->close();

            if (!$team_row || $team_row['approval'] != 1) continue;

            // Step 6: Add referral amount
            $total_referral_amount += $amount;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>CyberStorm Tournament - Register Your Team</title>
    <meta name="description" content="Join the ultimate cyberpunk gaming tournament. Register your team and earn rewards through our referral program."/>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- In your <head> -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&display=swap" rel="stylesheet">


    <style>
        /* ------------------------------
           ICON FIX (remove forced icon override)
        ------------------------------ */
        :where([class^="ri-"])::before {
            content: unset; /* Removed forced icon override */
        }

        /* ------------------------------
           GLOBAL FONTS
        ------------------------------ */
        body {
            font-family: 'Poppins', sans-serif;
            scroll-behavior: smooth;
            color-scheme: dark;
        }

        /* ------------------------------
           FADE-IN ANIMATIONS
        ------------------------------ */
        .fade-in {
            opacity: 0;
            transform: translateY(25px);
            transition: opacity 0.7s ease-out, transform 0.7s ease-out;
        }
        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .slide-in {
            opacity: 0;
            transform: translateX(-35px);
            transition: opacity 0.7s ease-out, transform 0.7s ease-out;
        }
        .slide-in.visible {
            opacity: 1;
            transform: translateX(0);
        }

        /* ------------------------------
           HERO TEXT EFFECT (subtle & premium)
        ------------------------------ */
        .hero-text {
            animation: soft-glow 3s ease-in-out infinite alternate;
        }

        @keyframes soft-glow {
            from {
                text-shadow: 0 0 8px rgba(255, 193, 7, 0.25),
                             0 0 14px rgba(255, 193, 7, 0.15);
            }
            to {
                text-shadow: 0 0 14px rgba(255, 193, 7, 0.45),
                             0 0 22px rgba(255, 193, 7, 0.25);
            }
        }

        /* ------------------------------
           BACKGROUND (subtle esports gradient)
        ------------------------------ */
        .cyberpunk-bg {
            background: linear-gradient(
                135deg,
                rgba(255, 193, 7, 0.08) 0%,
                rgba(255, 87, 34, 0.08) 100%
            );
        }

        /* ------------------------------
           GLASS EFFECT (smoother + softer)
        ------------------------------ */
        .glass-effect {
            backdrop-filter: blur(14px);
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 1rem;
        }

        /* ------------------------------
           SOFT BORDER (amber accent)
        ------------------------------ */
        .neon-border {
            border: 1.5px solid rgba(255, 193, 7, 0.35);
            box-shadow:
                0 0 6px rgba(255, 193, 7, 0.25),
                inset 0 0 6px rgba(255, 193, 7, 0.2);
            transition: all 0.3s ease-out;
        }
        .neon-border:hover {
            box-shadow:
                0 0 12px rgba(255, 193, 7, 0.45),
                inset 0 0 10px rgba(255, 193, 7, 0.35);
            transform: scale(1.02);
        }

        /* ------------------------------
           FORM INPUTS (premium + modern)
        ------------------------------ */
        .form-input {
            transition: all 0.25s ease;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #fff;
        }
        .form-input:focus {
            transform: translateY(-2px);
            border-color: rgba(255, 193, 7, 0.65);
            box-shadow: 0 4px 14px rgba(255, 193, 7, 0.25);
            background: rgba(255, 255, 255, 0.14);
        }

        /* ------------------------------------
            DEFAULT (HERO SECTION) - Transparent
        ------------------------------------ */
        #main-header {
            background: transparent;
            backdrop-filter: blur(4px);
        }

        .header-logo-text {
            font-family: 'Algerian', serif;
            color: white;
            transition: color 0.4s ease;
        }

        .header-links a {
            color: white;
            font-weight: 600;
            transition: color 0.4s ease;
        }

        .header-links a:hover {
            color: #FFC107; /* amber hover */
        }

        .header-icons .login-btn {
            background: rgba(255, 193, 7, 0.25);
            color: white;
            transition: all 0.3s ease;
        }

        .header-icons .login-btn:hover {
            background: #FFC107;
            color: black;
        }

        .wallet-box {
            background: rgba(255, 255, 255, 0.12);
            color: white;
            transition: background 0.3s ease;
        }

        .wallet-box i {
            color: #FFC107;
        }

        /* Mobile menu transparent */
        .mobile-menu-bg a {
            color: white;
            padding: 10px;
            display: block;
        }

        /* ------------------------------------
            SCROLLED HEADER - Frosted Dark Cyberpunk
        ------------------------------------ */
        #main-header.scrolled {
            background: rgba(11, 14, 20, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 193, 7, 0.25);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.7);
            transition: all 0.35s ease;
        }

        #main-header.scrolled .header-logo-text {
            color: #ffffff;
            text-shadow: 0 0 12px rgba(255, 193, 7, 0.4);
        }

        #main-header.scrolled .header-links a {
            color: #f1f5f9;
        }

        #main-header.scrolled .header-links a:hover {
            color: #FFC107;
            text-shadow: 0 0 8px rgba(255, 193, 7, 0.5);
        }

        #main-header.scrolled .login-btn {
            background: #FFC107;
            color: #0b0e14;
            font-weight: 700;
            box-shadow: 0 0 14px rgba(255, 193, 7, 0.35);
        }

        #main-header.scrolled .wallet-box {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 193, 7, 0.25);
            color: #ffffff;
        }

        #main-header.scrolled .wallet-box i {
            color: #FFC107;
        }

        #main-header.scrolled .mobile-menu-bg {
            background: rgba(11, 14, 20, 0.98);
        }

        #main-header.scrolled .mobile-menu-bg a {
            color: #f1f5f9;
        }

    
        /* ========================================================
           PREMIUM CYBERPUNK ESPORTS SCROLLBAR
        ======================================================== */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        ::-webkit-scrollbar-track {
            background: #0b0e14;
        }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #FFC107, #FF5722);
            border-radius: 6px;
            border: 2px solid #0b0e14;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #FFE082, #FF7043);
            box-shadow: 0 0 10px rgba(255, 193, 7, 0.6);
        }
        html {
            scrollbar-width: thin;
            scrollbar-color: #FFC107 #0b0e14;
        }

</style>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#8b5cf6'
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
    
</head>
<body class="bg-gray-50 text-gray-900">
<header id="main-header" 
        class="fixed top-0 left-0 w-full z-50 transition-all duration-500 bg-transparent backdrop-blur-sm">
    <!-- Real-Time Scroll Progress Indicator -->
    <div id="scroll-progress" class="absolute bottom-0 left-0 h-[2.5px] w-0 bg-gradient-to-r from-amber-400 via-orange-500 to-red-500 transition-all duration-75 ease-out shadow-[0_0_8px_rgba(255,193,7,0.7)] pointer-events-none"></div>
    
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <!-- LOGO -->
            <div class="flex items-center">
                <span class="text-xl font-bold tracking-wide header-logo-text">
                    SH Esports
                </span>
            </div>

            <!-- DESKTOP NAV -->
            <nav class="hidden md:flex items-center space-x-8 header-links">
                <a href="#home">Home</a>
                <a href="#tournament">Tournament Info</a>
                <a href="#register">Register</a>
                <a href="#about">About</a>
                <a href="#faq">Queries</a>
                <a href="#support">Contact</a>
                <a href="#legal">Rules</a>

                <?php if ($isLoggedIn): ?>
                    <!-- POST-based Logout Form -->
                    <form method="post" action="proc/auth/logout.php" class="inline">
                        <button type="submit" 
                            class="text-red-400 font-semibold hover:text-red-500 transition">
                            Logout
                        </button>
                    </form>
                <?php endif; ?>
            </nav>

            <!-- RIGHT SIDE (Wallet / Login + Menu) -->
            <div class="flex items-center space-x-4 header-icons">

                <?php if ($isLoggedIn): ?>
                    <div class="flex items-center space-x-2 wallet-box px-3 py-2 rounded-lg">
                        <i class="ri-wallet-3-line text-lg"></i>
                        <span class="text-sm font-medium"><?php echo htmlspecialchars($total_referral_amount); ?></span>
                    </div>
                <?php else: ?>
                    <a href="proc/" class="login-btn px-4 py-2 rounded-lg text-sm font-medium">
                        Login
                    </a>
                <?php endif; ?>
                
                <button id="mobile-menu-btn" class="md:hidden w-8 h-8 flex items-center justify-center">
                    <i class="ri-menu-line text-xl"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- MOBILE NAV -->
    <div id="mobile-menu" class="md:hidden hidden mobile-menu-bg border-t">
        <div class="px-4 py-2 space-y-1">
            <a href="#home">Home</a>
            <a href="#tournament">Tournament Info</a>
            <a href="#register">Register</a>
            <a href="#about">About</a>
            <a href="#faq">Queries</a>
            <a href="#support">Contact</a>
            <a href="#legal">Rules</a>

            <?php if ($isLoggedIn): ?>
                <!-- POST-based logout for mobile -->
                <form method="post" action="proc/auth/logout.php">
                    <button type="submit" 
                            class="block w-full text-red-500 font-semibold py-2 text-left">
                        Logout
                    </button>
                </form>
            <?php else: ?>
                <a href="proc/" 
                   class="block w-full text-blue-600 font-semibold py-2">
                   Login
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>


    <!-- HERO SECTION -->
    <section id="home"
        class="relative min-h-screen w-full flex items-center justify-center overflow-hidden hero-bg">

        <!-- OPTIONAL: very soft dark overlay to keep text readable (non-destructive) -->
        <div class="absolute inset-0 bg-black/40"></div>    

        <!-- Content -->
        <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">   
            <div class="grid lg:grid-cols-2 gap-12 items-center">   
                <!-- Text -->
                <div class="space-y-6" style="font-family: 'Poppins', sans-serif;"> 

                    <h1 class="text-4xl md:text-6xl font-bold leading-tight text-white"
                        style="font-family: 'Cinzel Decorative', serif;">
                        Refer and Register Your Team
                        <span class="text-amber-400">to Earn</span>
                    </h1>   

                    <p class="text-lg md:text-xl text-gray-200 leading-relaxed max-w-xl">
                        Join the ultimate gaming tournament and earn incredible rewards through 
                        our exclusive referral program. Register your squad today and enter the 
                        battleground with confidence.
                    </p>    

                    <!-- CTA Buttons -->
                    <div class="flex flex-col sm:flex-row gap-4 mt-6">  

                        <!-- Register Button -->
                        <a href="#register"
                           class="bg-amber-500 text-black px-6 py-3 md:px-8 md:py-4 
                                  rounded-button font-semibold text-base md:text-lg
                                  shadow-md shadow-amber-500/20
                                  hover:bg-amber-400 hover:scale-[1.03]
                                  transition-all duration-200 ease-out
                                  whitespace-nowrap text-center w-auto">
                            Register Team Now
                        </a>    

                        <!-- Learn More Button -->
                        <button onclick="openLearnMore()"
                            class="border-2 border-amber-400 text-white px-6 py-3 md:px-8 md:py-4 
                                   rounded-button font-semibold text-base md:text-lg
                                   hover:bg-amber-400 hover:text-black hover:scale-[1.03]
                                   transition-all duration-200 ease-out
                                   whitespace-nowrap text-center w-auto">
                            Learn More
                        </button>
                    </div>  
                </div>  

                <!-- Right Visual (optional) -->
                <div class="hidden lg:block"></div> 

            </div>
        </div>  

    </section>

    <style>
        /* Default: Desktop & Tablet */
        .hero-bg {
            background-image: url('proc/assets/images/web_hero_enhanced.png');
            background-size: 55%;
            background-position: center;
            background-repeat: no-repeat;
            background-color: #000;

            /* Color grading */
            filter: brightness(1.25) contrast(1.2) saturate(1.3);
        }

        /* Mobile: 75% */
        @media (max-width: 640px) {
            .hero-bg {
                background-size: 100%;
            }
        }

    </style>

    <!-- ========================= MODAL ========================= -->
    <div id="learnMoreModal" 
         class="fixed inset-0 hidden z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-6">   

        <!-- Modal Box -->
        <style>
        /* Hide scrollbar but keep scroll functionality */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none; 
            scrollbar-width: none; 
        }
    </style>    

    <div class="relative w-full max-w-7xl bg-white/10 backdrop-blur-xl rounded-3xl shadow-2xl border border-white/20 animate-fadeIn
                max-h-[90vh] overflow-y-auto no-scrollbar p-8 md:p-12"> 

        <!-- Close Button -->
        <button onclick="closeLearnMore()"
            class="absolute top-4 right-5 text-white text-3xl md:text-4xl font-bold hover:text-white transition-colors duration-300">
            &times;
        </button>   

        <!-- Modal Header -->
        <h2 class="text-3xl md:text-5xl font-extrabold text-center mb-10 md:mb-16 text-white tracking-wide">
            How Referral Works
        </h2>   

        <!-- Steps Container -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-5 md:gap-6">  

            <!-- STEP 1 -->
            <div class="flex flex-col items-center text-center space-y-3 p-4 md:p-5 rounded-2xl bg-white/15 backdrop-blur-md
                        border border-white/20 shadow-md hover:shadow-xl transition-all duration-300">
                <div class="w-12 h-12 md:w-11 md:h-11 flex items-center justify-center rounded-full bg-white/30 text-white font-bold text-lg">
                    1
                </div>
                <h3 class="text-sm md:text-base font-semibold text-white">Create & Verify</h3>
                <p class="text-xs md:text-sm text-white/90 leading-relaxed">
                    Register your team and verify your account to activate your referral code.
                </p>
            </div>  

            <!-- STEP 2 -->
            <div class="flex flex-col items-center text-center space-y-3 p-4 md:p-5 rounded-2xl bg-white/15 backdrop-blur-md
                        border border-white/20 shadow-md hover:shadow-xl transition-all duration-300">
                <div class="w-12 h-12 md:w-11 md:h-11 flex items-center justify-center rounded-full bg-white/30 text-white font-bold text-lg">
                    2
                </div>
                <h3 class="text-sm md:text-base font-semibold text-white">Share Code</h3>
                <p class="text-xs md:text-sm text-white/90 leading-relaxed">
                    Share your referral code with friends or teams to join the event.
                </p>
            </div>  

            <!-- STEP 3 -->
            <div class="flex flex-col items-center text-center space-y-3 p-4 md:p-5 rounded-2xl bg-white/15 backdrop-blur-md
                        border border-white/20 shadow-md hover:shadow-xl transition-all duration-300">
                <div class="w-12 h-12 md:w-11 md:h-11 flex items-center justify-center rounded-full bg-white/30 text-white font-bold text-lg">
                    3
                </div>
                <h3 class="text-sm md:text-base font-semibold text-white">Friend Registers</h3>
                <p class="text-xs md:text-sm text-white/90 leading-relaxed">
                    Once your referred friend registers & pays, the system verifies it automatically.
                </p>
            </div>  

            <!-- STEP 4 -->
            <div class="flex flex-col items-center text-center space-y-3 p-4 md:p-5 rounded-2xl bg-white/15 backdrop-blur-md
                        border border-white/20 shadow-md hover:shadow-xl transition-all duration-300">
                <div class="w-12 h-12 md:w-11 md:h-11 flex items-center justify-center rounded-full bg-white/30 text-white font-bold text-lg">
                    4
                </div>
                <h3 class="text-sm md:text-base font-semibold text-white">Earn Rewards</h3>
                <p class="text-xs md:text-sm text-white/90 leading-relaxed">
                    Your referral reward is credited within <strong>60 minutes</strong> in your web account.
                </p>
            </div>  

            <!-- STEP 5 -->
            <div class="flex flex-col items-center text-center space-y-3 p-4 md:p-5 rounded-2xl bg-white/15 backdrop-blur-md
                        border border-white/20 shadow-md hover:shadow-xl transition-all duration-300">
                <div class="w-12 h-12 md:w-11 md:h-11 flex items-center justify-center rounded-full bg-white/30 text-white font-bold text-lg">
                    5
                </div>
                <h3 class="text-sm md:text-base font-semibold text-white">When In Account</h3>
                <p class="text-xs md:text-sm text-white/90 leading-relaxed">
                    Once the registration is closed, you will get an email from our accounts department.
                </p>
            </div>  

            <!-- STEP 6 (Tournament Completed) -->
            <div class="flex flex-col items-center text-center space-y-3 p-4 md:p-5 rounded-2xl bg-white/15 backdrop-blur-md
                        border border-white/20 shadow-md hover:shadow-xl transition-all duration-300">
                <div class="w-12 h-12 md:w-11 md:h-11 flex items-center justify-center rounded-full bg-white/30 text-white font-bold text-lg">
                    6
                </div>
                <h3 class="text-sm md:text-base font-semibold text-white">Tournament Completed</h3>
                <p class="text-xs md:text-sm text-white/90 leading-relaxed">
                    After the tournament ends successfully and your team has played, the rewarded amount will be released.
                </p>
            </div>  

        </div>  

        <!-- Footer -->
        <div class="mt-12 text-center text-white text-xs md:text-base opacity-90 tracking-wide">
            Invite friends, earn rewards, and grow together. Each referral is verified to ensure fairness and transparency.
        </div>  

    </div>  

</div>


    <!-- ========================= CSS ========================= -->
    <style>
        /* Modal animation */
        @keyframes modal-pop {
            from { opacity: 0; transform: scale(0.9); }
            to   { opacity: 1; transform: scale(1); }
        }
        .animate-modal { animation: modal-pop 0.35s ease-out; }

        /* Step container - Horizontal Desktop */
        .steps-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            position: relative;
        }

        /* Step Card */
        .step-card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 25px 18px;
            width: 22%;
            min-height: 170px;
            text-align: center;
            border-radius: 14px;
            backdrop-filter: blur(6px);
            transition: 0.3s ease;
            position: relative;
        }

        .step-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 0 22px rgba(255,255,255,0.15);
        }

        /* Step Icons */
        .step-icon {
            width: 55px;
            height: 55px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px auto;
            font-size: 26px;
            border: 2px solid transparent;
        }
        .purple { background: #6a00ffa8; border-color: #b187ff; color: white; }
        .blue   { background: #009dffa8; border-color: #78d7ff; color: white; }
        .green  { background: #00ff95a8; border-color: #9affd1; color: white; }
        .red    { background: #ff0044a8; border-color: #ff9aa8; color: white; }

        /* Headings */
        .step-card h3 {
            color: white;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        /* Description */
        .step-card p {
            color: #d6d6d6;
            font-size: 0.85rem;
            line-height: 1.25rem;
        }

        /* Connectors */
        .connector {
            flex-grow: 1;
            height: 3px;
            background: linear-gradient(90deg, #ffcc00, #ffe083);
            border-radius: 2px;
            position: relative;
            overflow: hidden;
            animation: connector-glow 2.5s linear infinite;
        }

        /* Connector animation (crawling effect) */
        @keyframes connector-glow {
            0%   { background-position: 0 0; }
            100% { background-position: 200px 0; }
        }

        /* ============ MOBILE RESPONSIVENESS ============ */
        @media (max-width: 768px) {

            .steps-container {
                flex-direction: column;
            }

            .connector {
                width: 3px;
                height: 40px;
                background: linear-gradient(180deg, #ffcc00, #ffe083);
            }

            .step-card {
                width: 100%;
            }
        }
    </style>

    <!-- JS -->
    <script>
        function openLearnMore() {
            document.getElementById("learnMoreModal").classList.remove("hidden");
        }
        function closeLearnMore() {
            document.getElementById("learnMoreModal").classList.add("hidden");
        }
    </script>

    <!-- FontAwesome CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <section id="tournament" class="py-20 bg-gray-100 relative overflow-hidden">

    <!-- Soft Background Glow -->
    <div class="absolute inset-0 opacity-40 pointer-events-none bg-gradient-to-br from-amber-200 via-white to-blue-100"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">

        <!-- Header -->
        <div class="text-center mb-16 fade-in-middle">
            <h2 class="text-4xl font-extrabold text-gray-900 mb-4 tracking-tight">Tournament Information</h2>
            <p class="text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">
                Everything you need to know about SH Esports' Battle of Underdogs BGMI LAN Tournament
            </p>
        </div>

        <!-- Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

            <!-- About Tournament -->
            <div class="fade-in-middle bg-white/90 border border-gray-200 shadow-lg backdrop-blur-md rounded-2xl p-6 flex flex-col gap-3 min-h-[250px] transform transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:rotate-x-1 hover:rotate-y-1 relative overflow-hidden">
                <div class="w-16 h-16 bg-gradient-to-tr from-yellow-200 to-amber-400 flex items-center justify-center rounded-xl shadow-inner mb-2">
                    <i class="ri-trophy-line text-2xl text-white"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">About Tournament</h3>
                <ul class="text-gray-600 text-sm space-y-1">
                    <li>Official BGMI LAN event to discover emerging esports talent in Maharashtra</li>
                    <li>800 teams competing over a month-long duration in Sangli</li>
                    <li>Professional and competitive battleground experience</li>
                </ul>
            </div>

            <!-- Tournament Details -->
            <div class="fade-in-middle bg-white rounded-2xl shadow-lg p-6 flex flex-col gap-3 min-h-[280px] transform transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:rotate-x-1 hover:rotate-y-1 relative overflow-hidden">
                <div class="w-16 h-16 bg-gradient-to-tr from-red-400 to-pink-400 flex items-center justify-center rounded-xl shadow-inner mb-2">
                    <i class="ri-calendar-line text-2xl text-white"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Tournament Details</h3>
                <ul class="text-gray-700 text-sm space-y-1">
                    <li>Organizer: SH Esports</li>
                    <li>Event Type: LAN Tournament</li>
                    <li>Location: Sangli, Maharashtra</li>
                    <li>Duration: 20th Nov – 20th Dec 2025</li>
                    <li>Teams: 950 squads (16 Per Round)</li>
                    <li>Mode: Squad (TPP)</li>
                </ul>

                <!-- Timeline -->
                <div class="mt-4">
                    <div class="relative flex items-center justify-between">
                        <div class="absolute top-2.5 left-0 right-0 h-1 bg-gradient-to-r from-red-400 via-yellow-400 via-orange-400 to-green-400 rounded-full" style="margin-top:-4px;"></div>
                        <div class="flex justify-between w-full relative z-10 text-xs font-medium text-gray-600">
                            <div class="flex flex-col items-center">
                                <div class="w-4 h-4 bg-red-500 rounded-full border-2 border-white"></div>
                                <span class="mt-1">Grand Finals</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-4 h-4 bg-yellow-400 rounded-full border-2 border-white"></div>
                                <span class="mt-1">Quarter Finals</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-4 h-4 bg-orange-400 rounded-full border-2 border-white"></div>
                                <span class="mt-1">Semi Finals</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-4 h-4 bg-green-500 rounded-full border-2 border-white"></div>
                                <span class="mt-1">Grand Finals</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Specifications -->
            <div class="fade-in-middle bg-white/90 border border-gray-200 shadow-lg backdrop-blur-md rounded-2xl p-6 flex flex-col gap-3 min-h-[250px] transform transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:rotate-x-1 hover:rotate-y-1 relative overflow-hidden">
                <div class="w-16 h-16 bg-gradient-to-tr from-blue-300 to-indigo-400 flex items-center justify-center rounded-xl shadow-inner mb-2">
                    <i class="ri-settings-line text-2xl text-white"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Specifications</h3>
                <ul class="text-gray-600 text-sm space-y-1">
                    <li>Team Size: 4 players per squad</li>
                    <li>Game Mode: TPP Squad</li>
                    <li>Platform: BGMI Official Servers (Mobile)</li>
                    <li>Verification: Player ID checks before matches</li>
                    <li>Multiple rounds per team for fair play</li>
                </ul>
            </div>

            <!-- Prize Pool -->
            <div class="fade-in-middle bg-white/90 border border-gray-200 shadow-lg backdrop-blur-md rounded-2xl p-6 flex flex-col gap-3 min-h-[250px] transform transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:rotate-x-1 hover:rotate-y-1 relative overflow-hidden">
                <div class="w-16 h-16 bg-gradient-to-tr from-green-300 to-emerald-400 flex items-center justify-center rounded-xl shadow-inner mb-2">
                    <i class="ri-money-dollar-circle-line text-2xl text-white"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Prize Pool</h3>
                <ul class="text-gray-600 text-sm space-y-1">
                    <li>Champion: ₹1,50,000</li>
                    <li>Runner Up: ₹80,000</li>
                    <li>3rd Place: ₹70,000</li>
                    <li>4th Place: ₹60,000</li>
                    <li>5th to 10th Place: ₹30,000</li>
                    <li>Final MVP: ₹20,000</li>
                    <li>Best IGL: ₹20,000</li>
                    <li>Best Clutch In Final: ₹20,000</li>
                    <li>Total Pool: ₹6,00,000</li>
                </ul>
            </div>

            <!-- Technical Setup & Fair Play -->
            <div class="fade-in-middle bg-white/90 border border-gray-200 shadow-lg backdrop-blur-md rounded-2xl p-6 flex flex-col gap-3 min-h-[250px] transform transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:rotate-x-1 hover:rotate-y-1 relative overflow-hidden">
                <div class="w-16 h-16 bg-gradient-to-tr from-indigo-300 to-purple-400 flex items-center justify-center rounded-xl shadow-inner mb-2">
                    <i class="ri-shield-line text-2xl text-white"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Technical & Fair Play</h3>
                <ul class="text-gray-600 text-sm space-y-1">
                    <li>Hosted on official BGMI servers</li>
                    <li>High-speed LAN network</li>
                    <li>Real-time monitoring & anti-cheat enforcement</li>
                    <li>No third-party tools or emulators allowed</li>
                    <li>Manual & automated ID verification before matches</li>
                </ul>
            </div>

            <!-- Streaming & Promotion -->
            <div class="fade-in-middle bg-white/90 border border-gray-200 shadow-lg backdrop-blur-md rounded-2xl p-6 flex flex-col gap-3 min-h-[250px] transform transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:rotate-x-1 hover:rotate-y-1 relative overflow-hidden">
                <div class="w-16 h-16 bg-gradient-to-tr from-pink-300 to-rose-400 flex items-center justify-center rounded-xl shadow-inner mb-2">
                    <i class="ri-vidicon-line text-2xl text-white"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Streaming & Promotion</h3>
                <ul class="text-gray-600 text-sm space-y-1">
                    <li>Live broadcast on SH Esports YouTube channel</li>
                    <li>Highlights, match summaries & player interviews</li>
                    <li>Promotion on Instagram, X (Twitter), and Facebook</li>
                </ul>
            </div>

        </div>
    </div>
</section>



<section id="register" class="min-h-screen py-20 bg-gray-900">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Section Title -->
    <div class="text-center mb-12 fade-in">
      <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">Team Registration</h2>
      <p class="text-lg text-gray-300">Register your team and join the competition</p>
    </div>

    <!-- Form Container -->
    <div class="bg-gray-800 rounded-2xl shadow-xl p-8 md:p-12">
      <!-- Step Indicator -->
      <div class="flex justify-between mb-8">
        <div class="step flex-1 text-center">
          <div class="w-8 h-8 mx-auto mb-2 rounded-full flex items-center justify-center bg-purple-600 text-white font-bold" id="step1-indicator">1</div>
          <span class="text-sm text-gray-300">Team Info</span>
        </div>
        <div class="step flex-1 text-center">
          <div class="w-8 h-8 mx-auto mb-2 rounded-full flex items-center justify-center bg-gray-600 text-white font-bold" id="step2-indicator">2</div>
          <span class="text-sm text-gray-300">Players & Terms</span>
        </div>
      </div>

      <form id="registration-form" action="proc/regi.php" method="POST" class="space-y-8" enctype="multipart/form-data">

        <!-- Hidden field for session email -->
        <input type="hidden" name="session_email" value="<?php echo isset($_SESSION['email']) ? $_SESSION['email'] : ''; ?>">

      <!-- Step 1: Team Info -->
      <div class="form-step">
        <div class="grid md:grid-cols-2 gap-6">
        
          <!-- Team Logo -->
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-200 mb-3">Team Logo</label>
            <div onclick="document.getElementById('team-logo').click()" class="border-2 border-dashed border-purple-600 rounded-lg p-8 text-center hover:border-purple-400 transition-colors cursor-pointer">
              <div class="w-12 h-12 flex items-center justify-center mx-auto mb-4 bg-gray-700 rounded-lg">
                <i class="ri-upload-cloud-line text-2xl text-gray-400"></i>
              </div>
              <p class="text-sm text-gray-400 mb-2">Click to upload or drag and drop</p>
              <p class="text-xs text-gray-500">PNG, JPG up to 2MB</p>
              <input type="file" id="team-logo" name="team_logo" class="hidden" accept="image/*" required onchange="previewLogo(event)">
              <img id="logo-preview" class="mx-auto mt-2 w-24 h-24 object-cover rounded-lg hidden" alt="Team Logo Preview">
            </div>
          </div>

          <!-- Contact Number -->
          <div>
            <label class="block text-sm font-medium text-gray-200 mb-3">Contact Number</label>
            <input type="tel" name="contact_number" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="+91 98765 43210" required>
          </div>

          <!-- Contact Email -->
          <div>
            <label class="block text-sm font-medium text-gray-200 mb-3">Contact Email</label>
            <input type="email" name="contact_email" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="team@example.com" required>
          </div>

          <!-- Team Captain -->
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-200 mb-3">Team Captain Real Name</label>
            <input type="text" name="captain_name" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="John Smith" required>
          </div>

          <!-- Referral Code -->
          <?php
            // Fetch referral code from database for logged-in user
            $userReferralCode = "N/A";
            if ($isLoggedIn && !empty($userEmail)) {
                $stmt = $conn->prepare("SELECT referral_code FROM users WHERE email = ? LIMIT 1");
                $stmt->bind_param("s", $userEmail);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            
                if ($res && !empty($res['referral_code'])) {
                    $userReferralCode = htmlspecialchars($res['referral_code']);
                }
            }
            ?>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-200 mb-3">
                    Referral Code (Optional) 
                    <span class="text-purple-400 font-semibold">Your referral code: <?= $userReferralCode ?></span>
                </label>
                <input type="text" name="referral_code" 
                       class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" 
                       placeholder="ABCDEFGH">
            </div>


        </div>
      </div>

      <!-- Step 2: Players & Terms -->
      <div class="form-step hidden">
        <div class="border-t pt-8">
          <h3 class="text-lg font-semibold text-purple-400 mb-6">Player Information</h3>
          <div class="grid md:grid-cols-2 gap-6">

            <!-- Player 1 -->
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 1 Real Name</label>
              <input type="text" name="player1_real" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="Alex Johnson" required>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 1 In-Game Name</label>
              <input type="text" name="player1_ign" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="CyberAlex99" required>
            </div>

            <!-- Player 2 -->
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 2 Real Name</label>
              <input type="text" name="player2_real" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="Sarah Davis" required>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 2 In-Game Name</label>
              <input type="text" name="player2_ign" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="NeonSarah" required>
            </div>

            <!-- Player 3 -->
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 3 Real Name</label>
              <input type="text" name="player3_real" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="Mike Wilson" required>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 3 In-Game Name</label>
              <input type="text" name="player3_ign" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="StormMike" required>
            </div>

            <!-- Player 4 -->
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 4 Real Name</label>
              <input type="text" name="player4_real" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="Emma Brown" required>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-200 mb-3">Player 4 In-Game Name</label>
              <input type="text" name="player4_ign" class="w-full px-4 py-3 border border-purple-600 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent form-input text-sm bg-gray-700 text-white" placeholder="PixelEmma" required>
            </div>

          </div>
        </div>

        <!-- Terms -->
        <div class="flex items-center space-x-3 mt-6">
          <div class="relative">
            <input type="checkbox" id="terms" name="terms" class="sr-only" required>
            <div class="w-5 h-5 border-2 border-purple-600 rounded cursor-pointer flex items-center justify-center transition-all hover:border-purple-400" onclick="toggleCheckbox('terms')">
              <i class="ri-check-line text-xs text-white opacity-0 transition-opacity"></i>
            </div>
          </div>
          <label for="terms" class="text-sm text-gray-300 cursor-pointer">
            I agree to the 
            <span class="text-purple-400 hover:underline cursor-pointer" onclick="openModal('terms-modal')">Terms and Conditions</span> 
            and 
            <span class="text-purple-400 hover:underline cursor-pointer" onclick="openModal('privacy-modal')">Privacy Policy</span>
          </label>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="w-full bg-purple-600 text-white py-4 rounded-xl font-medium hover:bg-purple-500 transition-all transform hover:scale-[1.02] mt-4">
          Register Team
        </button>
      </div>

      <!-- Navigation Buttons -->
      <div class="flex justify-between mt-6">
        <button type="button" id="prevBtn" class="bg-gray-700 text-white py-2 px-6 rounded-xl hover:bg-gray-600 hidden">Previous</button>
        <button type="button" id="nextBtn" class="bg-purple-600 text-white py-2 px-6 rounded-xl hover:bg-purple-500">Next</button>
      </div>

    </form>

<script>
  // Preview uploaded team logo
  function previewLogo(event) {
    const preview = document.getElementById('logo-preview');
    preview.src = URL.createObjectURL(event.target.files[0]);
    preview.classList.remove('hidden');
  }

  // Toggle custom checkbox
  function toggleCheckbox(id) {
    const checkbox = document.getElementById(id);
    checkbox.checked = !checkbox.checked;
    const icon = checkbox.nextElementSibling.querySelector('i');
    if (checkbox.checked) {
      icon.style.opacity = 1;
    } else {
      icon.style.opacity = 0;
    }
  }
</script>

    </div>
  </div>

  <!-- Modals -->
  <div id="terms-modal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="bg-gray-800 text-white rounded-2xl w-full max-w-2xl p-6 relative 
                max-h-[80vh] flex flex-col">

        <!-- Close Button -->
        <button class="absolute top-4 right-4 text-gray-400 hover:text-white text-2xl"
                onclick="closeModal('terms-modal')">&times;</button>

        <!-- Modal Heading -->
        <h3 class="text-xl font-semibold text-purple-400 mb-4 pr-10">
            Terms and Conditions
        </h3>

        <!-- Scrollable Content WITH HIDDEN SCROLLBAR -->
        <div class="scroll-content overflow-y-auto pr-2 space-y-4 text-gray-300 text-sm leading-relaxed"
             style="max-height: calc(80vh - 80px);">

            <h4 class="text-lg font-semibold text-purple-300">
                📜 TOURNAMENT TERMS & CONDITIONS
            </h4>

            <p>1. All participants must agree to and follow every rule and regulation before entering the tournament.</p>

            <p>2. No refunds will be provided under any circumstances, including late entry, technical issues, or disconnections.</p>

            <p>3. Players must join the room at least 5 minutes before match start time. The management is not responsible if another player occupies your slot.</p>

            <p>4. All players below Level 50 must record their entire gameplay POV, with in-game sound and background apps visible at least three times per match. Unedited footage must be submitted when requested.</p>

            <p>5. Teams must provide a screenshot of the match results. Failure to submit results will make you ineligible for prize money.</p>

            <p>6. If killed by a suspected hacker, players must submit convincing evidence including death cam footage. Without proper recording, no action will be taken.</p>

            <p>7. In case of any dispute, the decision of the admin and management will be final and binding.</p>

            <hr class="border-gray-600 my-4">

            <h4 class="text-lg font-semibold text-purple-300">
                📘 RULES & REGULATIONS
            </h4>

            <p><strong>1. Self AED / Self-Revive is strictly prohibited.</strong><br>
                If any team uses it → Team gets 0 points for that match.<br>
                Opponent team killed by them receives 7 bonus points.
            </p>

            <p><strong>2. Emergency Pickup / Emergency Backpack is not allowed.</strong><br>
                Using this feature will result in –10 points in that match.
            </p>

            <p>3. Teaming, hacking, glitch abuse, or use of third-party tools will lead to immediate disqualification.</p>

            <p>4. All four team members must record full uncut gameplay, and recordings must be available if asked by the management.</p>

            <p>5. Any attempt to manipulate points, fake submissions, or misreport results will lead to penalties or removal from the tournament.</p>

            <p>6. Using VPN or high-ping lobbies to gain advantage is prohibited and may result in point deductions or disqualification.</p>

            <p>7. Toxic behaviour, abusive language, or harassment in game chats or lobby is not tolerated and can lead to warnings or a ban.</p>

            <p>8. Players must ensure stable device performance and internet connection.<br>
                The management is not responsible for crashes, lag, or device failures.
            </p>

        </div>
    </div>
</div>

<!-- HIDE SCROLLBAR CSS -->
<style>
    /* Works for Chrome, Edge, Safari */
    .scroll-content::-webkit-scrollbar {
        display: none;
    }

    /* Works for Firefox */
    .scroll-content {
        scrollbar-width: none;
    }
</style>

  <!-- Privacy Modal -->
  <div id="privacy-modal" 
       class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
            
    <div class="bg-gray-800 text-white rounded-2xl w-[600px] h-[500px] p-6 relative overflow-y-scroll no-scrollbar">

        <!-- Close Button -->
        <button class="absolute top-4 right-4 text-gray-400 hover:text-white" 
                onclick="closeModal('privacy-modal')">&times;</button>

        <h3 class="text-xl font-semibold text-purple-400 mb-4">
            Privacy Policy
        </h3>

        <div class="text-gray-300 text-sm space-y-4">

            <hr class="border-gray-600">

            <h4 class="font-semibold text-purple-300">🔒 Privacy Policy for SH Esports</h4>
            <p>Last Updated: 27-11-2025</p>

            <p>At SH Esports, we value your privacy and are committed to protecting your personal information.
            This Privacy Policy explains how we collect, use, store, and safeguard your data when you register, participate, or interact with our tournaments and website.</p>

            <h4 class="font-semibold text-purple-300">1. Information We Collect</h4>

            <p class="font-semibold">a. Personal Details</p>
            <ul class="list-disc ml-5">
                <li>Player name or in-game name</li>
                <li>Email address</li>
                <li>Phone number (if required for communication)</li>
                <li>Age verification (if applicable)</li>
            </ul>

            <p class="font-semibold">b. Gameplay & Tournament Data</p>
            <ul class="list-disc ml-5">
                <li>Gameplay recordings (submitted by you)</li>
                <li>Match stats and screenshots</li>
                <li>Team details and roster</li>
                <li>Reports filed against players</li>
            </ul>

            <p class="font-semibold">c. Technical Information</p>
            <ul class="list-disc ml-5">
                <li>Device details</li>
                <li>Browser type</li>
                <li>IP address</li>
                <li>Cookies and website usage data</li>
            </ul>

            <h4 class="font-semibold text-purple-300">2. How We Use Your Information</h4>
            <ul class="list-disc ml-5">
                <li>To register players and teams for tournaments</li>
                <li>To manage gameplay, scoring, and verification</li>
                <li>To detect cheating, hacking, or rule violations</li>
                <li>To ensure fair gameplay and resolve disputes</li>
                <li>To communicate important updates, match timings, or rule changes</li>
                <li>To improve website performance and user experience</li>
            </ul>
            <p>We will never sell your information to third parties.</p>

            <h4 class="font-semibold text-purple-300">3. Sharing of Information</h4>
            <ul class="list-disc ml-5">
                <li>With tournament staff or admins for verification</li>
                <li>With payment partners to process prize payments</li>
                <li>If required by law enforcement or legal obligations</li>
                <li>With third-party tools used for website analytics (e.g., Google Analytics)</li>
            </ul>
            <p>We do not share or disclose your data for marketing or promotional uses.</p>

            <h4 class="font-semibold text-purple-300">4. Data Security</h4>
            <ul class="list-disc ml-5">
                <li>Secure data storage</li>
                <li>Restricted access for staff</li>
                <li>Encrypted communication (where applicable)</li>
            </ul>
            <p>Despite this, no method of data transfer over the internet is 100% secure.</p>

            <h4 class="font-semibold text-purple-300">5. Player Recordings & Evidence</h4>
            <p>By participating in our tournaments, you agree that:</p>
            <ul class="list-disc ml-5">
                <li>Gameplay recordings may be viewed by admins for verification</li>
                <li>Submitted videos or screenshots may be used for match analysis, cheat detection, or publishing results/highlights (with player name)</li>
            </ul>
            <p>We will not misuse or alter your gameplay footage.</p>

            <h4 class="font-semibold text-purple-300">6. Cookies</h4>
            <p>Our website may use cookies to:</p>
            <ul class="list-disc ml-5">
                <li>Improve loading speed</li>
                <li>Save your preferences</li>
                <li>Provide analytics to improve user experience</li>
            </ul>
            <p>You can disable cookies in your browser settings.</p>

            <h4 class="font-semibold text-purple-300">7. Your Rights</h4>
            <p>You have the right to:</p>
            <ul class="list-disc ml-5">
                <li>Request deletion of your account or data</li>
                <li>Request correction of inaccurate information</li>
                <li>Ask how your data is being used</li>
                <li>Opt out of promotional messages (if any)</li>
            </ul>
            <p>To exercise these rights, contact us at [contact email].</p>

            <h4 class="font-semibold text-purple-300">8. Children's Privacy</h4>
            <p>Our tournaments and website are not intended for children under 13.
            We do not knowingly collect data from minors. If we learn that information from a minor was collected, it will be deleted promptly.</p>

            <h4 class="font-semibold text-purple-300">9. Changes to This Policy</h4>
            <p>We may update this Privacy Policy occasionally. When changes occur, the “Last Updated” date will be modified.</p>

            <!-- <h4 class="font-semibold text-purple-300">10. Contact Information</h4>
            <p>For questions or concerns, contact us:</p>
            <p>📧 Email: [your email]<br>🌐 Website: [your website]</p> -->

        </div>
    </div>
</div>
</section>

<script>
(function() {
  // ---------------------------
  // Multi-step form logic
  // ---------------------------
  const formSteps = document.querySelectorAll('.form-step');
  const nextBtn = document.getElementById('nextBtn');
  const prevBtn = document.getElementById('prevBtn');
  const step1Indicator = document.getElementById('step1-indicator');
  const step2Indicator = document.getElementById('step2-indicator');
  let currentStep = 0;

  function updateStepIndicator() {
    if(currentStep === 0){
      step1Indicator.classList.add('bg-purple-600');
      step1Indicator.classList.remove('bg-gray-600');
      step2Indicator.classList.add('bg-gray-600');
      step2Indicator.classList.remove('bg-purple-600');
    } else {
      step2Indicator.classList.add('bg-purple-600');
      step2Indicator.classList.remove('bg-gray-600');
      step1Indicator.classList.add('bg-gray-600');
      step1Indicator.classList.remove('bg-purple-600');
    }
  }

  function updateButtons() {
    prevBtn.style.display = currentStep === 0 ? 'none' : 'inline-block';
    nextBtn.style.display = currentStep === formSteps.length - 1 ? 'none' : 'inline-block';
  }

  nextBtn.addEventListener('click', () => {
    if (currentStep < formSteps.length - 1) {
      formSteps[currentStep].classList.add('hidden');
      currentStep++;
      formSteps[currentStep].classList.remove('hidden');
      updateButtons();
      updateStepIndicator();
    }
  });

  prevBtn.addEventListener('click', () => {
    if (currentStep > 0) {
      formSteps[currentStep].classList.add('hidden');
      currentStep--;
      formSteps[currentStep].classList.remove('hidden');
      updateButtons();
      updateStepIndicator();
    }
  });

  // Initialize buttons and step indicator on load
  updateButtons();
  updateStepIndicator();

  // ---------------------------
  // Checkbox toggle function
  // ---------------------------
  window.toggleCheckbox = function(id) {
    const checkbox = document.getElementById(id);
    if (checkbox) checkbox.checked = !checkbox.checked;
  }

  // ---------------------------
  // Modal open/close logic
  // ---------------------------
  window.openModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }
  }

  window.closeModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  }

})();
</script>

<!-- Toast container -->
<div id="toast" class="fixed bottom-4 right-4 bg-red-600 text-white px-4 py-3 rounded-lg shadow-lg transform translate-x-full opacity-0 transition-all duration-300 z-50">
  Please accept the Terms and Privacy Policy before submitting!
</div>

<script>
  const form = document.getElementById('registration-form');
  const steps = document.querySelectorAll('.form-step');
  const nextBtn = document.getElementById('nextBtn');
  const prevBtn = document.getElementById('prevBtn');
  const step1Indicator = document.getElementById('step1-indicator');
  const step2Indicator = document.getElementById('step2-indicator');
  let currentStep = 0;

  const toast = document.getElementById('toast');

  function showToast(message) {
    toast.textContent = message;
    toast.classList.remove('translate-x-full', 'opacity-0');
    toast.classList.add('translate-x-0', 'opacity-100');
    setTimeout(() => {
      toast.classList.remove('translate-x-0', 'opacity-100');
      toast.classList.add('translate-x-full', 'opacity-0');
    }, 3000);
  }

  function updateStepIndicator() {
    step1Indicator.classList.toggle('bg-purple-600', currentStep === 0);
    step2Indicator.classList.toggle('bg-purple-600', currentStep === 1);
    step1Indicator.classList.toggle('bg-gray-600', currentStep !== 0);
    step2Indicator.classList.toggle('bg-gray-600', currentStep !== 1);
  }

  nextBtn.addEventListener('click', () => {
    if (currentStep < steps.length - 1) {
      steps[currentStep].classList.add('hidden');
      currentStep++;
      steps[currentStep].classList.remove('hidden');
      updateButtons();
      updateStepIndicator();
    }
  });

  prevBtn.addEventListener('click', () => {
    if (currentStep > 0) {
      steps[currentStep].classList.add('hidden');
      currentStep--;
      steps[currentStep].classList.remove('hidden');
      updateButtons();
      updateStepIndicator();
    }
  });

  function updateButtons() {
    prevBtn.style.display = currentStep === 0 ? 'none' : 'inline-block';
    nextBtn.style.display = currentStep === steps.length - 1 ? 'none' : 'inline-block';
  }

  updateButtons();
  updateStepIndicator();

  function toggleCheckbox(id) {
    document.getElementById(id).checked = !document.getElementById(id).checked;
  }

  function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.getElementById(id).classList.add('flex');
  }
  function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
    document.getElementById(id).classList.remove('flex');
  }

  // Prevent form submission if checkbox not checked
  form.addEventListener('submit', function(e) {
    const termsChecked = document.getElementById('terms').checked;
    if (!termsChecked) {
      e.preventDefault();
      showToast("Please accept the Terms and Privacy Policy before submitting!");
      return false;
    }
  });
</script>



    <!-- About: made wider (max-w-6xl) -->
    <section id="about" class="about-section py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-12">

            <div class="text-center mb-16 fade-in">
                <h2 class="about-title">About Us</h2>
                <p class="about-subtitle">Leading the future of esports tournaments</p>
            </div>

            <div class="about-wrapper">

                <!-- Left Image -->
                <div class="about-image">
                    <img src="proc/assets/images/web_hero_enhanced.png" alt="About SH Esports">
                </div>

                <!-- Right Content -->
                <div class="about-content">
                    <div class="content-box">
                        <p class="about-text">
                            SH Esports is a pioneering esports organization dedicated to discovering and nurturing the next generation
                            of competitive gaming talent in India. With a strong focus on creating professional, fair, and engaging
                            tournaments, we provide players with opportunities to showcase their skills on official platforms and compete
                            at the highest level.

                            Our flagship event, the <strong>Battle of Underdogs BGMI LAN Tournament</strong>, exemplifies our commitment
                            to excellence, featuring 800 squads battling over a month-long, high-stakes competition in Sangli,
                            Maharashtra. With ID verification, anti-cheat enforcement, and official BGMI server standards, players
                            experience a truly competitive battleground.

                            Through advanced LAN setups, high-quality live streaming, and strong social media promotion, SH Esports
                            ensures an immersive experience for both players and viewers. We uphold strict community guidelines,
                            prioritizing integrity, safety, and respect throughout the competition.

                            With massive prize pools, professional production quality, and a passion for elevating the Indian esports
                            scene—SH Esports is committed to shaping the future of gaming, empowering players nationwide, and delivering
                            unforgettable tournament experiences.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

<style>
    /* ======= Premium Fonts ======= */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;700;800&family=Playfair+Display:wght@600;700&display=swap');

/* ======= Section Animation ======= */
.fade-in {
  animation: fadein 1s ease-in-out forwards;
  opacity: 0;
}
@keyframes fadein {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

/* ======= Layout ======= */
.about-wrapper {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 3rem;
  align-items: center;
}

.about-title {
  font-size: 3rem;
  font-family: 'Playfair Display', serif;
  font-weight: 700;
  color: #1a1a1a;
  line-height: 1.1;
}

.about-subtitle {
  font-size: 1.2rem;
  color: #555;
  font-family: 'Inter', sans-serif;
}

/* ======= Image Styling ======= */
.about-image img {
  width: 100%;
  border-radius: 20px;
  box-shadow: 0 10px 35px rgba(0,0,0,0.15);
  object-fit: cover;
  animation: floatImage 6s ease-in-out infinite;
}

/* Floating Image Animation */
@keyframes floatImage {
  0%   { transform: translateY(0); }
  50%  { transform: translateY(-10px); }
  100% { transform: translateY(0); }
}

/* ======= Content Box ======= */
.content-box {
  background: rgba(255, 255, 255, 0.65);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 2rem 2.5rem;
  border: 1px solid rgba(0,0,0,0.05);
  box-shadow: 0 10px 25px rgba(0,0,0,0.08);
  transition: all 0.3s ease;
}

.content-box:hover {
  transform: translateY(-6px);
  box-shadow: 0 12px 35px rgba(0,0,0,0.12);
}

/* ======= Text Styling ======= */
.about-text {
  font-family: 'Inter', sans-serif;
  font-size: 1rem;
  line-height: 1.8;
  color: #444;
}
.about-text strong {
  color: #000;
  font-weight: 700;
}

/* ======= Responsive ======= */
@media (max-width: 900px) {
  .about-wrapper {
    grid-template-columns: 1fr;
    text-align: center;
  }
  .content-box {
    margin-top: 1.5rem;
  }
}

/* ======= Updated Layout to Reduce Scrolling ======= */
.about-wrapper {
  display: grid;
  grid-template-columns: 1fr 1.3fr; /* more width to text */
  gap: 2.5rem;
  align-items: center;
  margin-top: -10px;
}

/* ======= Shorter Image ======= */
.about-image img {
  width: 100%;
  height: 320px;              /* reduced height */
  object-fit: cover;          /* keeps image clean */
  border-radius: 18px;
  box-shadow: 0 8px 28px rgba(0,0,0,0.15);
  animation: floatImage 6s ease-in-out infinite;
}

/* ======= Larger Text Area ======= */
.content-box {
  background: rgba(255, 255, 255, 0.65);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  padding: 2rem 2.2rem;
  border: 1px solid rgba(0,0,0,0.05);
  box-shadow: 0 10px 25px rgba(0,0,0,0.08);
  max-width: 100%;
  height: auto;
  transition: all 0.3s ease;
}

/* ======= More Compact Paragraph ======= */
.about-text {
  font-family: 'Inter', sans-serif;
  font-size: 0.97rem;       /* slightly smaller */
  line-height: 1.65;        /* denser */
  color: #444;
}

/* ======= Desktop Screen Fit Fix ======= */
@media (min-width: 1024px) {
  .about-section {
    padding-top: 4rem;
    padding-bottom: 4rem;
  }
  .about-wrapper {
    grid-template-columns: 0.9fr 1.4fr; /* EVEN MORE space for text */
  }
  .about-image img {
    height: 300px; /* even shorter on large screens */
  }
}

/* ======= Tablet & Mobile (remains perfect) ======= */
@media (max-width: 900px) {
  .about-wrapper {
    grid-template-columns: 1fr;
  }
  .about-image img {
    height: 220px;
  }
  .content-box {
    margin-top: 1rem;
  }
}

.about-image img {
  width: 100%;
  height: 480px;          /* increased height (300px + ~200px) */
  object-fit: contain;    /* shows full image properly */
  background: #000;       /* black background behind transparent areas */
  border-radius: 18px;
  padding: 20px;          /* keeps image nicely spaced inside black bg */
  box-shadow: 0 8px 28px rgba(0,0,0,0.25);
  animation: floatImage 6s ease-in-out infinite;
}

</style>

    <!-- FAQ Section -->
    <section id="faq" class="py-20 bg-gray-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12 fade-in">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">FAQ</h2>
                <p class="text-lg text-gray-600">Frequently asked questions about registration, rules, and the event</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- FAQ 1 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-user-add-line text-blue-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">How do I register my team?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>Go to the Register section, fill in your team details, and submit the form. Login may be required before registering.</p>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-money-dollar-circle-line text-green-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">Is there an entry fee?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>The entry fee is specified in the Tournament Details section. Please check the event page for the latest information.</p>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-share-forward-line text-purple-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">How do referral rewards work?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>Invite friends using your referral code. Rewards are credited when they register and participate in the tournament.</p>
                    </div>
                </div>

                <!-- FAQ 4 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-trophy-line text-yellow-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">What is the prize pool?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>The total prize pool is ₹6,00,000, including rewards for champions, runners-up, MVPs, and special categories.</p>
                    </div>
                </div>

                <!-- FAQ 5 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-map-pin-line text-red-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">Where is the tournament held?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>The tournament is hosted at a professional LAN venue in Sangli, Maharashtra, with high-speed internet and secure facilities.</p>
                    </div>
                </div>

                <!-- FAQ 6 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-shield-line text-teal-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">How is fair play ensured?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>All matches are hosted on official BGMI servers with real-time monitoring, anti-cheat enforcement, and player ID verification.</p>
                    </div>
                </div>

                <!-- FAQ 7 -->
                <div class="bg-white border rounded-2xl p-5 shadow hover:shadow-lg transition">
                    <button class="w-full flex items-center justify-between faq-toggle">
                        <div class="flex items-center gap-3">
                            <i class="ri-vidicon-line text-indigo-500 text-xl"></i>
                            <span class="font-semibold text-gray-800">Will matches be streamed?</span>
                        </div>
                        <i class="ri-arrow-down-s-line text-gray-500 transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden text-gray-600 mt-2 text-sm">
                        <p>Key matches will be streamed live on SH Esports’ official YouTube channel, including highlights and player interviews.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Premium Dark Support Section -->
    <section id="support" class="py-24 bg-gray-900 text-white relative overflow-hidden">
        <!-- Background decorative gradients -->
        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute -top-32 -left-32 w-96 h-96 bg-purple-700 rounded-full opacity-30 blur-3xl"></div>
            <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-blue-500 rounded-full opacity-20 blur-3xl"></div>
        </div>
    
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="text-center mb-16">
                <h2 class="text-4xl md:text-5xl font-extrabold mb-4 text-white">Support & Help</h2>
                <p class="text-lg md:text-xl text-gray-300 max-w-3xl mx-auto leading-relaxed">
                    We’re here to assist you 24/7. Explore our support channels, contact options, and self-help resources to get your issues resolved quickly.
                </p>
            </div>
    
            <!-- Support Grid: Centered and evenly spaced -->
            <div class="flex flex-wrap justify-center gap-8">
                <!-- Email Support -->
                <div class="bg-gray-800 rounded-3xl shadow-2xl p-8 transform hover:scale-105 transition-transform duration-300 relative overflow-hidden group w-80">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-purple-600 opacity-20 rounded-full -mt-16 -mr-16 group-hover:opacity-40 transition-opacity duration-500"></div>
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-purple-600 shadow-lg mb-4 text-white mx-auto group-hover:bg-purple-700 transition-colors duration-300">
                        <i class="ri-mail-line text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-white text-center">Email Support</h3>
                    <p class="text-gray-300 mb-6 text-center">
                        Reach out to us anytime via email. Our support team responds promptly to all queries.
                    </p>
                    <a href="mailto:info@cyberstorm.com" class="block text-center mt-2 px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white font-semibold rounded-lg shadow-lg transition-all duration-300">
                        Send Email
                    </a>
                </div>
    
                <!-- Phone Support -->
                <div class="bg-gray-800 rounded-3xl shadow-2xl p-8 transform hover:scale-105 transition-transform duration-300 relative overflow-hidden group w-80">
                    <div class="absolute bottom-0 left-0 w-32 h-32 bg-green-500 opacity-20 rounded-full -mb-16 -ml-16 group-hover:opacity-40 transition-opacity duration-500"></div>
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-green-500 shadow-lg mb-4 text-white mx-auto group-hover:bg-green-600 transition-colors duration-300">
                        <i class="ri-phone-line text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-white text-center">Phone Support</h3>
                    <p class="text-gray-300 mb-6 text-center">
                        Speak directly with our support agents for instant assistance and guidance on any inquiry.
                    </p>
                    <a href="tel:+919876543210" class="block text-center mt-2 px-6 py-3 bg-green-500 hover:bg-green-600 text-white font-semibold rounded-lg shadow-lg transition-all duration-300">
                        Call Now
                    </a>
                </div>
    
                <!-- Help Center -->
                <div class="bg-gray-800 rounded-3xl shadow-2xl p-8 transform hover:scale-105 transition-transform duration-300 relative overflow-hidden group w-80">
                    <div class="absolute bottom-0 right-0 w-40 h-40 bg-yellow-500 opacity-20 rounded-full -mb-20 -mr-20 group-hover:opacity-40 transition-opacity duration-500"></div>
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-yellow-500 shadow-lg mb-4 text-white mx-auto group-hover:bg-yellow-600 transition-colors duration-300">
                        <i class="ri-book-line text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-white text-center">Help Center</h3>
                    <p class="text-gray-300 mb-6 text-center">
                        Access a library of articles, guides, and FAQs. Self-help resources available 24/7.
                    </p>
                    <a href="#faq" class="block text-center mt-2 px-6 py-3 bg-yellow-500 hover:bg-yellow-600 text-white font-semibold rounded-lg shadow-lg transition-all duration-300">
                        Visit Help Center
                    </a>
                </div>
    
                <!-- Live Chat (Commented) -->
                <!-- <div class="bg-gray-800 rounded-3xl shadow-2xl p-8 transform hover:scale-105 transition-transform duration-300 relative overflow-hidden group w-80">
                    <div class="absolute top-0 left-0 w-32 h-32 bg-blue-500 opacity-20 rounded-full -mt-16 -ml-16 group-hover:opacity-40 transition-opacity duration-500"></div>
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-blue-500 shadow-lg mb-4 text-white mx-auto group-hover:bg-blue-600 transition-colors duration-300">
                        <i class="ri-chat-3-line text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-white text-center">Live Chat</h3>
                    <p class="text-gray-300 mb-6 text-center">
                        Start a real-time conversation with our support team. Quick answers, instant help.
                    </p>
                    <button class="block text-center mt-2 px-6 py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-lg transition-all duration-300">
                        Start Chat
                    </button>
                </div> -->
            </div>
    
            <!-- Extra Contact Info (Commented) -->
            <!-- <div class="mt-16 text-center">
                <h3 class="text-2xl font-bold mb-4 text-white">Other Ways to Reach Us</h3>
                <p class="text-gray-400 mb-2">Social Media: <a href="#" class="text-blue-400 hover:text-blue-500 transition-colors">@CyberStormGaming</a></p>
                <p class="text-gray-400 mb-2">Discord: <a href="#" class="text-indigo-400 hover:text-indigo-500 transition-colors">discord.gg/cyberstorm</a></p>
                <p class="text-gray-400">Telegram: <a href="#" class="text-purple-400 hover:text-purple-500 transition-colors">@CyberStormSupport</a></p>
            </div> -->
        </div>
    </section>

    <!-- Premium Light Legal Section -->
    <section id="legal" class="py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="text-center mb-16">
                <h2 class="text-4xl sm:text-5xl font-extrabold text-gray-900 mb-4">Legal Information</h2>
                <p class="text-gray-600 text-lg sm:text-xl max-w-2xl mx-auto">
                    Important terms and policies you should know before participating in our tournaments
                </p>
            </div>

            <!-- Legal Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Terms & Conditions Card -->
                <div class="bg-white rounded-3xl shadow-2xl p-6 transform hover:scale-102 transition-transform duration-300 max-h-[450px] overflow-hidden">
                    <div class="w-14 h-14 bg-gradient-to-tr from-purple-400 to-indigo-500 rounded-lg flex items-center justify-center mb-4">
                        <i class="ri-file-text-line text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-semibold text-gray-900 mb-3">Terms & Conditions</h3>
                    <p class="text-gray-600 text-sm leading-relaxed mb-4">
                        By participating in our tournaments, you agree to abide by our terms of service, tournament rules, and code of conduct. Please read these carefully before registering.
                    </p>
                    <div class="space-y-1 text-gray-600 text-sm mb-4">
                        <div class="flex items-center">
                            <i class="ri-check-line text-purple-500 mr-2"></i>
                            Fair play and anti-cheat policies
                        </div>
                        <div class="flex items-center">
                            <i class="ri-check-line text-purple-500 mr-2"></i>
                            Tournament conduct guidelines
                        </div>
                        <div class="flex items-center">
                            <i class="ri-check-line text-purple-500 mr-2"></i>
                            Prize distribution rules
                        </div>
                    </div>
                    <button onclick="openModal('terms-modal')" class="bg-gradient-to-r from-purple-500 to-indigo-500 text-white px-6 py-2 rounded-xl font-semibold text-sm shadow-lg hover:opacity-90 transition-opacity duration-300">
                        Read Full Terms
                    </button>
                </div>

                <!-- Privacy Policy Card -->
                <div class="bg-white rounded-3xl shadow-2xl p-6 transform hover:scale-102 transition-transform duration-300 max-h-[450px] overflow-hidden">
                    <div class="w-14 h-14 bg-gradient-to-tr from-green-400 to-teal-500 rounded-lg flex items-center justify-center mb-4">
                        <i class="ri-shield-check-line text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-semibold text-gray-900 mb-3">Privacy Policy</h3>
                    <p class="text-gray-600 text-sm leading-relaxed mb-4">
                        We are committed to protecting your privacy and personal information. Learn how we collect, use, and safeguard your data in accordance with applicable privacy laws.
                    </p>
                    <div class="space-y-1 text-gray-600 text-sm mb-4">
                        <div class="flex items-center">
                            <i class="ri-check-line text-green-500 mr-2"></i>
                            Data collection and usage
                        </div>
                        <div class="flex items-center">
                            <i class="ri-check-line text-green-500 mr-2"></i>
                            Information security measures
                        </div>
                        <div class="flex items-center">
                            <i class="ri-check-line text-green-500 mr-2"></i>
                            Your rights and choices
                        </div>
                    </div>
                    <button onclick="openModal('privacy-modal')" class="bg-gradient-to-r from-green-500 to-teal-500 text-white px-6 py-2 rounded-xl font-semibold text-sm shadow-lg hover:opacity-90 transition-opacity duration-300">
                        View Privacy Policy
                    </button>
                </div>
            </div>
        </div>
    </section>


    <footer id="contact" class="bg-gray-900 text-gray-300 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">

                <!-- Logo & About -->
                <div>
                    <span class="font-['Playfair_Display'] text-2xl text-primary mb-3 block">
                        SH Esports
                    </span>
                    <p class="text-gray-400 text-sm leading-relaxed mb-3">
                        The ultimate destination for competitive gaming and esports tournaments.
                    </p>
                    <div class="flex space-x-3">
                        <a href="#" class="w-9 h-9 flex items-center justify-center bg-gray-800 rounded-lg hover:bg-gray-700 transition-colors text-white">
                            <i class="ri-facebook-fill"></i>
                        </a>
                        <a href="#" class="w-9 h-9 flex items-center justify-center bg-gray-800 rounded-lg hover:bg-gray-700 transition-colors text-white">
                            <i class="ri-twitter-fill"></i>
                        </a>
                        <a href="#" class="w-9 h-9 flex items-center justify-center bg-gray-800 rounded-lg hover:bg-gray-700 transition-colors text-white">
                            <i class="ri-instagram-fill"></i>
                        </a>
                        <a href="#" class="w-9 h-9 flex items-center justify-center bg-gray-800 rounded-lg hover:bg-gray-700 transition-colors text-white">
                            <i class="ri-youtube-fill"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-white text-lg font-semibold mb-3">Quick Links</h3>
                    <ul class="space-y-2">
                        <li><a href="#home" class="hover:text-white text-gray-400 transition-colors text-sm">Home</a></li>
                        <li><a href="#tournament" class="hover:text-white text-gray-400 transition-colors text-sm">Tournament</a></li>
                        <li><a href="#register" class="hover:text-white text-gray-400 transition-colors text-sm">Register</a></li>
                        <li><a href="#about" class="hover:text-white text-gray-400 transition-colors text-sm">About Us</a></li>
                    </ul>
                </div>

                <!-- Support Links -->
                <div>
                    <h3 class="text-white text-lg font-semibold mb-3">Support</h3>
                    <ul class="space-y-2">
                        <li><a href="#support" class="hover:text-white text-gray-400 transition-colors text-sm">Help Center</a></li>
                        <li><a href="#" onclick="openModal('terms-modal')" class="hover:text-white text-gray-400 transition-colors text-sm">Rules & Regulations</a></li>
                        <li><a href="#" onclick="openModal('privacy-modal')" class="hover:text-white text-gray-400 transition-colors text-sm">Privacy Policy</a></li>
                        <li><a href="#" onclick="openModal('terms-modal')" class="hover:text-white text-gray-400 transition-colors text-sm">Terms of Service</a></li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div>
                    <h3 class="text-white text-lg font-semibold mb-3">Contact Info</h3>
                    <div class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <i class="ri-mail-line text-primary text-lg"></i>
                            <span class="text-gray-400 text-sm">info@sh-esports.com</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="ri-phone-line text-primary text-lg"></i>
                            <span class="text-gray-400 text-sm">+91 98765 43210</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="ri-map-pin-line text-primary text-lg"></i>
                            <span class="text-gray-400 text-sm">Mumbai, Maharashtra, India</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Bottom -->
            <div class="border-t border-gray-800 mt-6 pt-4 text-center text-sm space-y-1">
                <p class="text-gray-500">© 2024 SH Esports. All rights reserved.</p>
                <p class="text-gray-400">
                    Designed, Developed & Maintained by 
                    <a href="https://rgcreators.netlify.app" target="_blank" class="text-primary hover:underline">
                        RG
                    </a>
                </p>
            </div>
        </div>
    </footer>


    <!-- SCRIPTS -->
    <script id="mobile-menu-script">
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            
            mobileMenuBtn.addEventListener('click', function() {
                mobileMenu.classList.toggle('hidden');
            });
        });
    </script>

    <script id="scroll-animations-script">
        document.addEventListener('DOMContentLoaded', function() {
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.fade-in, .slide-in').forEach(el => {
                observer.observe(el);
            });
        });
    </script>

<script id="form-validation-script">
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registration-form');

    if (form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            // Reset previous borders
            requiredFields.forEach(field => field.style.borderColor = '#d1d5db');

            // Validate fields
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ef4444';
                }
            });

            // Check Terms checkbox
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                isValid = false;
                alert('Please accept the Terms and Privacy Policy before submitting!');
                return; // Stop execution, browser will handle highlighting
            }

            if (!isValid) {
                alert('Please fill in all required fields.');
                return;
            }

            // If valid, let the form submit normally to regi.php
            // No preventDefault here
        });
    }
});

// Checkbox toggle
function toggleCheckbox(id) {
    const checkbox = document.getElementById(id);
    const checkIcon = checkbox.nextElementSibling.querySelector('i');
    const checkboxContainer = checkbox.nextElementSibling;

    checkbox.checked = !checkbox.checked;

    if (checkbox.checked) {
        checkboxContainer.style.backgroundColor = '#3b82f6';
        checkboxContainer.style.borderColor = '#3b82f6';
        checkIcon.style.opacity = '1';
    } else {
        checkboxContainer.style.backgroundColor = 'transparent';
        checkboxContainer.style.borderColor = '#d1d5db';
        checkIcon.style.opacity = '0';
    }
}
</script>


    <script id="smooth-scroll-script">
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>

    <!-- Authentication click-guard script -->
    <script>
        (function() {
            // Sync with PHP login status
            const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;

            // If not logged in: intercept clicks on interactive elements and redirect to auth/auth/
            if (!isLoggedIn) {
                // For clarity, provide a small helper to determine if an element is interactive
                function isInteractive(el) {
                    if (!el) return false;
                    const tag = el.tagName ? el.tagName.toLowerCase() : '';
                    if (tag === 'a' || tag === 'button' || tag === 'input' || tag === 'select' || tag === 'textarea' || el.getAttribute('role') === 'button') return true;
                    // also consider elements with onclick handlers
                    if (el.onclick) return true;
                    return false;
                }

                document.addEventListener('click', function(e) {
                    // allow clicking the login button itself to proceed normally
                    const loginBtn = document.getElementById('login-btn');
                    if (loginBtn && (e.target === loginBtn || loginBtn.contains(e.target))) {
                        return; // allow natural navigation to auth/auth/
                    }

                    // if clicked element is interactive, redirect to auth
                    const clicked = e.target.closest('a, button, input, select, textarea, [role="button"]');
                    if (clicked && isInteractive(clicked)) {
                        // Allow file inputs to open file picker without redirect (but file input is hidden in markup)
                        // Redirect to login
                        e.preventDefault();
                        e.stopPropagation();
                        window.location.href = 'proc/';
                    }
                }, {capture: true});
            } else {
                // If logged in: prevent access to auth pages via links/buttons
                document.addEventListener('click', function(e) {
                    const clicked = e.target.closest('a, button');
                    if (!clicked) return;
                    const href = clicked.getAttribute ? clicked.getAttribute('href') : null;
                    if (href && href.indexOf('proc/auth') !== -1) {
                        // prevent navigation to auth pages
                        e.preventDefault();
                        e.stopPropagation();
                        // redirect to homepage (already here)
                        window.location.href = 'index.php';
                    }
                }, {capture: true});
            }

            // FAQ accordion behavior (keeps styling unchanged)
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.faq-toggle').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const content = this.parentElement.querySelector('.faq-content');
                        if (!content) return;
                        if (content.classList.contains('hidden')) {
                            content.classList.remove('hidden');
                        } else {
                            content.classList.add('hidden');
                        }
                    });
                });
            });
        })();
    </script>

<script>
(function() {
    const header = document.getElementById("main-header");
    const scrollProgress = document.getElementById("scroll-progress");

    function onScroll() {
        const scrollY = window.scrollY || window.pageYOffset || 0;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const scrollPercent = docHeight > 0 ? (scrollY / docHeight) * 100 : 0;

        // Update real-time progress bar indicator
        if (scrollProgress) {
            scrollProgress.style.width = Math.min(100, Math.max(0, scrollPercent)) + "%";
        }

        // Toggle frosted dark esports header as user scrolls past hero threshold (30px)
        if (header) {
            if (scrollY > 30) {
                header.classList.add("scrolled");
            } else {
                header.classList.remove("scrolled");
            }
        }
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    // Run on initial load in case user refreshed mid-page
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has("scroll")) {
        const sVal = parseInt(urlParams.get("scroll"));
        window.scrollTo(0, sVal);
    }
    onScroll();
})();
</script>



</body>
</html>
