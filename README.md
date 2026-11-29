# 🎮 SH Esports — Tournament Operations & Squad Registration Engine

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777bb4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

An enterprise-ready competitive esports tournament platform and squad registration management suite. Built with Core PHP 8.2+, MySQL, and responsive Tailwind CSS glassmorphic UI. Engineered for high-stakes LAN tournaments, competitive gaming communities, automated referral reward tracking, and multi-bracket administrative moderation.

---

## 📸 Platform Showcase & UI Highlights

<div align="center">
  <img src="showcase-assets/01_hero_cyberstorm.png" alt="SH Esports Hero Banner" width="100%" />
</div>

<br/>

<div align="center">
  <table>
    <tr>
      <td width="50%">
        <img src="showcase-assets/02_frosted_header_scrolled.png" alt="Dynamic Frosted Header & Scroll Progress" width="100%" />
        <p align="center"><b>Dynamic Frosted Header with Real-Time Scroll Telemetry</b></p>
      </td>
      <td width="50%">
        <img src="showcase-assets/04_team_registration.png" alt="Squad Registration Flow" width="100%" />
        <p align="center"><b>Two-Step Squad Registration & Logo Upload</b></p>
      </td>
    </tr>
    <tr>
      <td width="50%">
        <img src="showcase-assets/05_referral_rewards_modal.png" alt="Referral Rewards System" width="100%" />
        <p align="center"><b>Multi-Tier Referral Verification Engine</b></p>
      </td>
      <td width="50%">
        <img src="showcase-assets/06_admin_security_console.png" alt="Admin Control Console" width="100%" />
        <p align="center"><b>Hardened Admin Control & Audit Center</b></p>
      </td>
    </tr>
  </table>
</div>

---

## 🏗️ System Architecture & Workflow Pipeline

```
+--------------------------------------------------------------------------+
|                             PUBLIC STOREFRONT                            |
|  - Dynamic Frosted Glass Header (Real-Time Scroll Progress Indicator)   |
|  - Cyberpunk Amber/Gold Custom Scrollbar Engine                          |
|  - Interactive Rules, Tournament Intel & Prize Breakdown                 |
+--------------------------------------------------------------------------+
                                     |
                                     v
+--------------------------------------------------------------------------+
|                       SQUAD REGISTRATION ENGINE                          |
|  - Two-Step Team Profile Creation (Captains, Phone, Email, Roster)       |
|  - Cryptographic Team Logo Validation & Storage (`proc/uploads/logos`)   |
|  - Referral Code Association & Reward Pre-Allocation                     |
+--------------------------------------------------------------------------+
                                     |
                                     v
+--------------------------------------------------------------------------+
|                   AUTOMATED REFERRAL & WALLET LEDGER                     |
|  - User Referral Code Dispatch & Attribution Tracking                    |
|  - Anti-Fraud Verification Engine (60-Minute Credit Settlement)          |
|  - Direct Dynamic Balance Querying (`referrals` table)                   |
+--------------------------------------------------------------------------+
                                     |
                                     v
+--------------------------------------------------------------------------+
|                     ADMINISTRATIVE OPERATIONS SUITE                      |
|  - CSRF Token Validation & IP-Based Brute Force Lockout Guard            |
|  - Real-Time Team Approval & Bracket Allocation Engine                   |
|  - System Audit Telemetry (`admin_logs`, `information`, `tournaments`)   |
+--------------------------------------------------------------------------+
```

---

## ⚡ Core Capabilities

1. **Dynamic Frosted Header & Scroll Telemetry**:
   - Features a responsive header that morphs from transparent at the top into a frosted dark glass bar with subtle gold neon borders when scrolling.
   - Built-in real-time progress indicator dynamically tracks scroll depth across the entire page.
2. **Custom Cyberpunk Scrollbar**:
   - Complete custom styling across WebKit and Firefox browsers featuring deep dark tracks and vibrant amber-to-orange gradient thumbs.
3. **Multi-Stage Squad Registration**:
   - Streamlined registration pipeline collecting squad roster, contact verification, team captain data, and custom logo uploads.
4. **Referral Reward Architecture**:
   - Integrated affiliate tracking where players share personalized referral codes to earn verified reward balances credited to their accounts.
5. **Security & Data Isolation**:
   - Database queries utilize prepared statements to prevent injection.
   - Administrative portal includes cryptographic CSRF protection and rate-limiting lockout against brute force attempts.

---

## 🛠️ Tech Stack

- **Backend**: Core PHP 8.2+ (Parameterized MySQLi, Session Middlewares, CSRF Protection)
- **Frontend**: Tailwind CSS 3.4, Vanilla JavaScript, Remix Icons, FontAwesome 6, Poppins Typography
- **Database**: MySQL 8.0+ / MariaDB (Relational schema with normalized foreign keys)

---

## 🚀 Quick Setup & Installation

1. **Clone the Repository**:
   ```bash
   git clone https://github.com/RG-Creators/sh-esports-tournament-platform.git
   cd sh-esports-tournament-platform
   ```

2. **Database Configuration**:
   - Create a MySQL database named `registration_db`:
     ```sql
     CREATE DATABASE registration_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     ```
   - Import the schema dump:
     ```bash
     mysql -u root -p registration_db < includes/registration_db.sql
     ```

3. **Configure Database Connection**:
   - Update `proc/includes/db_connect.php` with your database credentials.

4. **Launch Local Server**:
   ```bash
   php -S localhost:8000
   ```
   - Main Tournament Portal: `http://localhost:8000/dashboard.php`
   - Admin Login Console: `http://localhost:8000/proc/admin/login.php`

---

## 📄 License

This project is licensed under the MIT License.
