<?php
// index.php - SaveSmall Landing & Navigation Hub
require_once 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaveSmall - Micro-Savings Susu System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="navbar">
        <div class="nav-content">
            <a href="index.php" class="brand-logo">
                <div class="brand-icon">💰</div>
                <span>Mini Susu</span>
            </a>
            <div class="nav-user">
                <a href="login.php" class="btn btn-purple btn-sm">Login Portal</a>
            </div>
        </div>
    </header>

    <div class="app-container">
        <!-- Hero Section -->
        <div class="card"
            style="background: linear-gradient(135deg, var(--primary-purple) 0%, #eeeaeaff 100%); color: white; padding: 40px 30px; text-align: center; margin-top: 20px;">
            <div style="font-size: 3.5rem; margin-bottom: 10px;">🇬🇭 🪙</div>
            <h1 style="font-size: 2.5rem; font-weight: 800; margin-bottom: 12px;">Save Small Small, Grow Big!</h1>
            <p style="font-size: 1.25rem; max-width: 650px; margin: 0 auto 24px auto; opacity: 0.95;">
                Ghana's friendliest digital Susu system for market traders, micro-entrepreneurs, and smart savers.
            </p>
            <div style="display: flex; gap: 16px; justify-content: center; flex-wrap: wrap;">
                <!-- <a href="login.php?role=customer" class="btn btn-yellow btn-bounce"
                    style="font-size: 1.2rem; padding: 16px 32px;">
                    📱 Customer Login
                </a> -->
                <!-- <a href="login.php?role=agent" class="btn btn-green btn-bounce"
                    style="font-size: 1.2rem; padding: 16px 32px;">
                    💼 Susu Agent Portal
                </a> -->
            </div>
        </div>

        <!-- Role Selection Cards Grid -->
        <h2 style="margin: 32px 0 16px 0; font-weight: 800; color: var(--primary-purple); text-align: center;">Choose
            Your Portal</h2>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <!-- Customer Card -->
            <div class="card card-hover" style="border-top: 2px solid #050301ff; text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 10px;">🙋‍♂️</div>
                <h3 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 8px;">Customer Portal</h3>
                <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 1rem;">
                    Check your main balance, deposit with Mobile Money, set locked targets, and initiate secure OTP
                    withdrawals.
                </p>
                <a href="login.php?role=customer" class="btn btn-peach btn-block">Customer Login</a>
            </div>

            <!-- Agent Card -->
            <div class="card card-hover" style="border-top: 2px solid #050301ff; text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 10px;">💼</div>
                <h3 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 8px;">Susu Field Agent</h3>
                <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 1rem;">
                    Register new market customers with picture & Ghana Card, live search client accounts, and accept
                    daily cash deposits.
                </p>
                <a href="login.php?role=agent" class="btn btn-green btn-block">Agent Login</a>
            </div>

            <!-- Admin Card -->
            <div class="card card-hover" style="border-top: 2px solid #050301ff; text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 10px;">🛡️</div>
                <h3 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 8px;">Admin Dashboard</h3>
                <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 1rem;">
                    Monitor system liquidity, add new agents, manage locked customer target accounts, and view 3D client
                    profile cards.
                </p>
                <a href="login.php?role=admin" class="btn btn-purple btn-block">Admin Portal</a>
            </div>
        </div>

        <!-- Quick Demo Credentials Box -->
        <!-- <div class="card"
            style="background: var(--yellow-soft); border: 2px dashed var(--yellow-main); margin-top: 30px;">
            <h3 style="font-weight: 800; color: #541fb7ff; margin-bottom: 10px;">🔑 Quick Demo Credentials (Pre-seeded):
            </h3>
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; font-size: 0.95rem;">
                <div>
                    <strong>💼 Agent:</strong> Code: <code>AGT001</code> | Password: <code>password123</code>
                </div>
                <div>
                    <strong>🙋 Customer:</strong> Phone: <code>0551234567</code> | Password: <code>password123</code>
                </div>
                <div>
                    <strong>🛡️ Admin:</strong> Code: <code>ADMIN001</code> | Password: <code>password123</code>
                </div>
            </div>
        </div> -->
    </div>
</body>

</html>