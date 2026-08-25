<?php
// agent_dashboard.php - Susu Agent Terminal & Cash Deposit Portal
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'admin')) {
    header("Location: login.php");
    exit;
}

$agent_id = $_SESSION['user_id'];
$agent_name = $_SESSION['user_name'];
$agent_code = $_SESSION['agent_code'];

$deposit_success = '';
$error_msg = '';

// Handle Deposit Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_deposit') {
    $cust_id = intval($_POST['customer_id']);
    $amount = floatval($_POST['deposit_amount']);

    if ($cust_id <= 0 || $amount <= 0) {
        $error_msg = "Please select a valid customer and enter a deposit amount greater than GH₵0.00.";
    } else {
        // Fetch current customer balance
        $stmt_cust = $conn->prepare("SELECT id, full_name, short_id, main_balance FROM customers WHERE id = ? LIMIT 1");
        $stmt_cust->bind_param("i", $cust_id);
        $stmt_cust->execute();
        $res_cust = $stmt_cust->get_result();

        if ($cust_row = $res_cust->fetch_assoc()) {
            $old_balance = floatval($cust_row['main_balance']);
            $new_balance = $old_balance + $amount;

            // Start transaction
            $conn->begin_transaction();
            try {
                // Update customer balance
                $upd_stmt = $conn->prepare("UPDATE customers SET main_balance = ? WHERE id = ?");
                $upd_stmt->bind_param("di", $new_balance, $cust_id);
                $upd_stmt->execute();

                // Record transaction
                $tx_stmt = $conn->prepare("INSERT INTO transactions (customer_id, agent_id, type, amount, old_balance, new_balance, method, status) VALUES (?, ?, 'deposit', ?, ?, ?, 'Agent Cash', 'completed')");
                $tx_stmt->bind_param("iiddd", $cust_id, $agent_id, $amount, $old_balance, $new_balance);
                $tx_stmt->execute();

                $conn->commit();
                $deposit_success = "🎉 Successfully deposited GH₵ " . number_format($amount, 2) . " for " . htmlspecialchars($cust_row['full_name']) . " (ID: " . $cust_row['short_id'] . ")! New Balance: GH₵ " . number_format($new_balance, 2);
            } catch (Exception $e) {
                $conn->rollback();
                $error_msg = "Deposit transaction failed: " . $e->getMessage();
            }
        } else {
            $error_msg = "Customer not found.";
        }
    }
}

// Fetch Agent's Today Stats
$today_str = date('Y-m-d');
$stmt_stats = $conn->prepare("SELECT COUNT(*) AS total_count, SUM(amount) AS total_sum FROM transactions WHERE agent_id = ? AND type = 'deposit' AND DATE(created_at) = ?");
$stmt_stats->bind_param("is", $agent_id, $today_str);
$stmt_stats->execute();
$stats_res = $stmt_stats->get_result()->fetch_assoc();
$today_count = $stats_res['total_count'] ?? 0;
$today_sum = $stats_res['total_sum'] ?? 0.00;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Dashboard - SaveSmall Susu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-content">
            <a href="agent_dashboard.php" class="brand-logo">
                <div class="brand-icon">💼</div>
                <span>SaveSmall Agent</span>
            </a>
            <div class="nav-user">
                <span class="user-badge">💼 Code: <?php echo htmlspecialchars($agent_code); ?></span>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <div class="app-container">
        
        <!-- Welcome & Quick Stats -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h1 style="font-size: 1.8rem; font-weight: 800; color: var(--primary-purple);">Akwaaba, <?php echo htmlspecialchars($agent_name); ?>! 👋</h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Field Susu Collection Terminal</p>
            </div>
            <a href="add_customer.php" class="btn btn-green btn-bounce">
                ➕ Add New Customer
            </a>
        </div>

        <!-- Today's Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card stat-peach">
                <span class="stat-title">Today's Total Deposits Collected</span>
                <span class="stat-value" style="color: var(--green-dark);">GH₵ <?php echo number_format($today_sum, 2); ?></span>
            </div>
            <div class="stat-card stat-yellow">
                <span class="stat-title">Deposits Processed Today</span>
                <span class="stat-value"><?php echo $today_count; ?> Customers</span>
            </div>
        </div>

        <?php if (!empty($deposit_success)): ?>
            <div class="card" style="background: #E6FAF5; border: 2px solid var(--green-main); color: var(--green-dark); font-weight: 700; font-size: 1.15rem; text-align: center; animation: bounce 1s ease;">
                <?php echo $deposit_success; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="card" style="background: #FFEAEA; border: 2px solid var(--danger-red); color: var(--danger-red); font-weight: 700;">
                ⚠️ <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- SECTION 1: Customer Live Search -->
        <div id="searchSection">
            <div class="card" style="border-top: 6px solid var(--primary-purple);">
                <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 12px; color: var(--primary-purple);">
                    🔍 Step 1: Find Customer for Deposit
                </h2>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" id="customerSearchInput" class="form-control big-search-box" 
                           placeholder="Type customer Phone OR Name OR Ghana Card OR 4-digit ID..." autofocus>
                </div>
                <small style="color: var(--text-muted); display: block; font-size: 0.9rem;">
                    💡 Search works instantly as you type. Tap any card result to select customer.
                </small>
            </div>

            <!-- Dynamic Search Results Render Box -->
            <div id="searchResultsContainer" style="margin-top: 20px;">
                <div class="card" style="text-align: center; padding: 40px 20px;">
                    <div style="font-size: 3rem; margin-bottom: 10px;">📱 🪪</div>
                    <p style="color: var(--text-muted); font-size: 1.1rem; font-weight: 600;">
                        Start typing above to search for market clients...
                    </p>
                </div>
            </div>
        </div>

        <!-- SECTION 2: Selected Customer Deposit Form (Hidden by default, shown on select) -->
        <div id="depositFormCard" class="card" style="display: none; border-top: 6px solid var(--green-main); background: #FFFFFF;">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid var(--soft-purple); padding-bottom: 12px;">
                <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--green-dark);">
                    💰 Step 2: Confirm Deposit Amount
                </h2>
                <button type="button" class="btn btn-outline btn-sm" onclick="cancelDepositSelection()">
                    ✖️ Cancel / Change Customer
                </button>
            </div>

            <!-- Selected Customer Profile Card -->
            <div style="display: flex; align-items: center; gap: 16px; background: var(--peach-light); padding: 16px; border-radius: 14px; margin-bottom: 20px;">
                <img id="selectedCustAvatar" src="uploads/default_avatar.svg" alt="Customer Avatar" style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 3px solid var(--peach-main);">
                <div>
                    <h3 id="selectedCustName" style="font-weight: 800; color: var(--text-dark); font-size: 1.3rem;">-</h3>
                    <div style="font-size: 0.95rem; color: var(--text-muted);">
                        Customer ID: <strong id="selectedCustShortId" style="color: var(--primary-purple);">-</strong>
                    </div>
                    <div style="font-size: 1.1rem; font-weight: 800; color: var(--green-dark); margin-top: 4px;">
                        Current Balance: GH₵ <span id="selectedCustBalance">0.00</span>
                    </div>
                </div>
            </div>

            <form action="agent_dashboard.php" method="POST">
                <input type="hidden" name="action" value="confirm_deposit">
                <input type="hidden" name="customer_id" id="selectedCustId" value="">

                <label class="form-label" style="font-size: 1.15rem;">⚡ Quick Preset Deposit Buttons (GH₵):</label>
                <div class="quick-preset-grid">
                    <button type="button" class="preset-btn js-preset-btn" data-amount="5">GH₵ 5</button>
                    <button type="button" class="preset-btn js-preset-btn" data-amount="10">GH₵ 10</button>
                    <button type="button" class="preset-btn js-preset-btn" data-amount="20">GH₵ 20</button>
                    <button type="button" class="preset-btn js-preset-btn" data-amount="50">GH₵ 50</button>
                </div>

                <div class="form-group" style="margin-top: 16px;">
                    <label class="form-label" for="depositAmount">💵 Or Enter Custom Amount (GH₵)</label>
                    <input type="number" step="0.50" min="1" name="deposit_amount" id="depositAmount" 
                           class="form-control js-deposit-input" placeholder="e.g. 15.00" required 
                           style="font-size: 1.5rem; font-weight: 800; color: var(--green-dark);">
                </div>

                <button type="submit" class="btn btn-green btn-bounce btn-confirm btn-block" style="font-size: 1.3rem; padding: 18px;">
                    ✅ Confirm Cash Deposit Now
                </button>
            </form>
        </div>

    </div>

    <script src="script.js"></script>
</body>
</html>
