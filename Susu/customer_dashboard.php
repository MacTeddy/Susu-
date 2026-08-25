<?php
// customer_dashboard.php - Customer Self-Service Dashboard
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'customer') {
    header("Location: login.php?role=customer");
    exit;
}

$cust_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Handle Self MoMo Deposit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'momo_deposit') {
    $amount = floatval($_POST['momo_amount']);
    $momo_provider = sanitize_input($_POST['momo_provider']);

    if ($amount <= 0) {
        $error_msg = "Please enter a valid deposit amount.";
    } else {
        // Fetch balance
        $stmt = $conn->prepare("SELECT main_balance FROM customers WHERE id = ?");
        $stmt->bind_param("i", $cust_id);
        $stmt->execute();
        $old_bal = floatval($stmt->get_result()->fetch_assoc()['main_balance']);
        $new_bal = $old_bal + $amount;

        $conn->begin_transaction();
        try {
            $upd = $conn->prepare("UPDATE customers SET main_balance = ? WHERE id = ?");
            $upd->bind_param("di", $new_bal, $cust_id);
            $upd->execute();

            $tx_method = "MoMo (" . $momo_provider . ")";
            $tx = $conn->prepare("INSERT INTO transactions (customer_id, agent_id, type, amount, old_balance, new_balance, method, status) VALUES (?, NULL, 'deposit', ?, ?, ?, ?, 'completed')");
            $tx->bind_param("iddds", $cust_id, $amount, $old_bal, $new_bal, $tx_method);
            $tx->execute();

            $conn->commit();
            $success_msg = "📱 MoMo Deposit of GH₵ " . number_format($amount, 2) . " successful via " . htmlspecialchars($momo_provider) . "!";
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Deposit error: " . $e->getMessage();
        }
    }
}

// Handle OTP Verified Withdrawal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_withdrawal') {
    $withdraw_amount = floatval($_POST['withdraw_amount']);

    if ($withdraw_amount <= 0) {
        $error_msg = "Invalid withdrawal amount.";
    } else {
        $stmt = $conn->prepare("SELECT main_balance FROM customers WHERE id = ?");
        $stmt->bind_param("i", $cust_id);
        $stmt->execute();
        $old_bal = floatval($stmt->get_result()->fetch_assoc()['main_balance']);

        if ($withdraw_amount > $old_bal) {
            $error_msg = "Insufficient main balance for withdrawal of GH₵ " . number_format($withdraw_amount, 2);
        } else {
            $new_bal = $old_bal - $withdraw_amount;

            $conn->begin_transaction();
            try {
                $upd = $conn->prepare("UPDATE customers SET main_balance = ? WHERE id = ?");
                $upd->bind_param("di", $new_bal, $cust_id);
                $upd->execute();

                $tx = $conn->prepare("INSERT INTO transactions (customer_id, agent_id, type, amount, old_balance, new_balance, method, status) VALUES (?, NULL, 'withdrawal', ?, ?, ?, 'MoMo Cashout', 'completed')");
                $tx->bind_param("iddd", $cust_id, $withdraw_amount, $old_bal, $new_bal);
                $tx->execute();

                $conn->commit();
                $success_msg = "💸 Withdrawal of GH₵ " . number_format($withdraw_amount, 2) . " processed successfully after OTP verification!";
            } catch (Exception $e) {
                $conn->rollback();
                $error_msg = "Withdrawal failed: " . $e->getMessage();
            }
        }
    }
}

// Handle Create Target
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_target') {
    $target_title = sanitize_input($_POST['target_title']);
    $target_amount = floatval($_POST['target_amount']);
    $deadline = sanitize_input($_POST['deadline']);
    $is_locked = isset($_POST['is_locked']) ? 1 : 0;

    if (empty($target_title) || $target_amount <= 0 || empty($deadline)) {
        $error_msg = "Please provide target title, valid target amount, and target deadline date.";
    } else {
        $stmt_tgt = $conn->prepare("INSERT INTO targets (customer_id, title, target_amount, saved_amount, is_locked, deadline, status) VALUES (?, ?, ?, 0.00, ?, ?, 'active')");
        $stmt_tgt->bind_param("isdis", $cust_id, $target_title, $target_amount, $is_locked, $deadline);
        if ($stmt_tgt->execute()) {
            $success_msg = "🎯 Savings Target '" . htmlspecialchars($target_title) . "' created successfully!" . ($is_locked ? " (LOCKED)" : "");
        } else {
            $error_msg = "Error creating target: " . $conn->error;
        }
    }
}

// Handle Add Funds to Target from Main Balance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_to_target') {
    $target_id = intval($_POST['target_id']);
    $save_amt = floatval($_POST['save_amount']);

    if ($target_id <= 0 || $save_amt <= 0) {
        $error_msg = "Invalid target or savings amount.";
    } else {
        // Fetch customer balance
        $stmt_bal = $conn->prepare("SELECT main_balance FROM customers WHERE id = ?");
        $stmt_bal->bind_param("i", $cust_id);
        $stmt_bal->execute();
        $cust_bal = floatval($stmt_bal->get_result()->fetch_assoc()['main_balance']);

        if ($save_amt > $cust_bal) {
            $error_msg = "Insufficient main balance to transfer to savings target.";
        } else {
            // Fetch target
            $stmt_t = $conn->prepare("SELECT title, saved_amount FROM targets WHERE id = ? AND customer_id = ? LIMIT 1");
            $stmt_t->bind_param("ii", $target_id, $cust_id);
            $stmt_t->execute();
            $target_row = $stmt_t->get_result()->fetch_assoc();

            if ($target_row) {
                $new_main_bal = $cust_bal - $save_amt;
                $new_saved_amt = floatval($target_row['saved_amount']) + $save_amt;

                $conn->begin_transaction();
                try {
                    // Deduct from main balance
                    $upd_mb = $conn->prepare("UPDATE customers SET main_balance = ? WHERE id = ?");
                    $upd_mb->bind_param("di", $new_main_bal, $cust_id);
                    $upd_mb->execute();

                    // Increase target saved_amount
                    $upd_t = $conn->prepare("UPDATE targets SET saved_amount = ? WHERE id = ?");
                    $upd_t->bind_param("di", $new_saved_amt, $target_id);
                    $upd_t->execute();

                    $conn->commit();
                    $success_msg = "🎯 Saved GH₵ " . number_format($save_amt, 2) . " into target '" . htmlspecialchars($target_row['title']) . "'!";
                } catch (Exception $e) {
                    $conn->rollback();
                    $error_msg = "Error moving funds: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch Customer Profile
$stmt_profile = $conn->prepare("SELECT * FROM customers WHERE id = ? LIMIT 1");
$stmt_profile->bind_param("i", $cust_id);
$stmt_profile->execute();
$customer = $stmt_profile->get_result()->fetch_assoc();

// Fetch Recent Transactions
$stmt_txs = $conn->prepare("SELECT * FROM transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 10");
$stmt_txs->bind_param("i", $cust_id);
$stmt_txs->execute();
$tx_result = $stmt_txs->get_result();

// Fetch Customer Targets
$stmt_tgts = $conn->prepare("SELECT * FROM targets WHERE customer_id = ? ORDER BY id DESC");
$stmt_tgts->bind_param("i", $cust_id);
$stmt_tgts->execute();
$targets_result = $stmt_tgts->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - SaveSmall Susu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-content">
            <a href="customer_dashboard.php" class="brand-logo">
                <div class="brand-icon">💰</div>
                <span>SaveSmall</span>
            </a>
            <div class="nav-user">
                <span class="user-badge">🙋‍♂️ ID: <?php echo htmlspecialchars($customer['short_id']); ?></span>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <div class="app-container">
        
        <input type="hidden" id="userCurrentBalance" value="<?php echo $customer['main_balance']; ?>">

        <!-- Header Greeting -->
        <div style="margin-bottom: 20px;">
            <h1 style="font-size: 1.8rem; font-weight: 800; color: var(--primary-purple);">
                Akwaaba, <?php echo htmlspecialchars($customer['full_name']); ?>! 👋
            </h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">
                Phone: <?php echo htmlspecialchars($customer['phone']); ?> | Ghana Card: <?php echo htmlspecialchars($customer['ghana_card']); ?>
            </p>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="card" style="background: #E6FAF5; border: 2px solid var(--green-main); color: var(--green-dark); font-weight: 700; font-size: 1.1rem; text-align: center;">
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="card" style="background: #FFEAEA; border: 2px solid var(--danger-red); color: var(--danger-red); font-weight: 700;">
                ⚠️ <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- Big Balance Card -->
        <div class="balance-card">
            <div class="balance-label">Main Wallet Balance</div>
            <div class="balance-amount">GH₵ <?php echo number_format($customer['main_balance'], 2); ?></div>
            
            <div class="balance-actions">
                <button type="button" class="btn btn-yellow btn-bounce" onclick="openMoMoModal()">
                    📲 Deposit (MoMo)
                </button>
                <button type="button" class="btn btn-green btn-bounce" onclick="openWithdrawalModal()">
                    💸 Withdraw (OTP)
                </button>
            </div>
        </div>

        <!-- 3D Profile Card Flip Trigger -->
        <div class="flip-card-container">
            <div class="flip-card">
                <div class="flip-card-inner">
                    <!-- FRONT SIDE -->
                    <div class="flip-card-front">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="badge badge-deposit">Customer Profile (Front)</span>
                            <button type="button" class="btn btn-outline btn-sm js-flip-trigger">🔄 Flip Card</button>
                        </div>
                        <div style="text-align: center; margin: 12px 0;">
                            <img src="<?php echo htmlspecialchars($customer['picture_path']); ?>" alt="Customer Photo" class="customer-avatar-lg">
                            <h3 style="font-size: 1.4rem; font-weight: 800; color: var(--primary-purple); margin-top: 4px;">
                                <?php echo htmlspecialchars($customer['full_name']); ?>
                            </h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem;">📱 Phone: <?php echo htmlspecialchars($customer['phone']); ?></p>
                        </div>
                        <p style="font-size: 0.85rem; color: var(--text-light); text-align: center;">Tap 'Flip Card' to view verified Ghana Card ID details</p>
                    </div>

                    <!-- BACK SIDE -->
                    <div class="flip-card-back">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="badge badge-locked">Official Passbook (Back)</span>
                            <button type="button" class="btn btn-outline btn-sm js-flip-trigger" style="background: white; color: var(--text-dark);">🔄 Flip Front</button>
                        </div>
                        <div style="margin: 20px 0;">
                            <p style="font-size: 0.95rem; font-weight: 700;">🪪 Ghana Card Number:</p>
                            <p style="font-size: 1.2rem; font-weight: 800; letter-spacing: 1px; margin-bottom: 12px;"><?php echo htmlspecialchars($customer['ghana_card']); ?></p>
                            
                            <p style="font-size: 0.95rem; font-weight: 700;">🆔 4-Digit Susu ID:</p>
                            <p style="font-size: 1.4rem; font-weight: 800; color: var(--primary-purple); margin-bottom: 12px;"><?php echo htmlspecialchars($customer['short_id']); ?></p>

                            <p style="font-size: 0.95rem; font-weight: 700;">💰 Total Available Balance:</p>
                            <p style="font-size: 1.6rem; font-weight: 800; color: var(--green-dark);">GH₵ <?php echo number_format($customer['main_balance'], 2); ?></p>
                        </div>
                        <small style="text-align: center; opacity: 0.8;">SaveSmall Official Susu Passbook</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: My Savings Targets -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin: 30px 0 16px 0;">
            <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--primary-purple);">🎯 My Savings Targets</h2>
            <button type="button" class="btn btn-purple btn-sm" onclick="document.getElementById('targetModal').classList.add('active')">
                ➕ New Target
            </button>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; margin-bottom: 30px;">
            <?php if ($targets_result->num_rows > 0): ?>
                <?php while ($target = $targets_result->fetch_assoc()): ?>
                    <?php 
                        $pct = ($target['target_amount'] > 0) ? min(100, round(($target['saved_amount'] / $target['target_amount']) * 100)) : 0;
                    ?>
                    <div class="card" style="border-top: 5px solid <?php echo ($target['is_locked']) ? 'var(--yellow-main)' : 'var(--green-main)'; ?>;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                            <h3 style="font-weight: 800; font-size: 1.2rem;"><?php echo htmlspecialchars($target['title']); ?></h3>
                            <?php if ($target['is_locked']): ?>
                                <span class="badge badge-locked">🔒 LOCKED</span>
                            <?php else: ?>
                                <span class="badge badge-deposit">🔓 FLEXIBLE</span>
                            <?php endif; ?>
                        </div>

                        <div style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 10px;">
                            Deadline: <strong><?php echo htmlspecialchars($target['deadline']); ?></strong>
                        </div>

                        <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 1.05rem;">
                            <span>Saved: <strong style="color: var(--green-dark);">GH₵ <?php echo number_format($target['saved_amount'], 2); ?></strong></span>
                            <span>Target: <strong>GH₵ <?php echo number_format($target['target_amount'], 2); ?></strong></span>
                        </div>

                        <!-- Progress bar -->
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: <?php echo $pct; ?>%;"></div>
                        </div>
                        <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-align: right;">
                            <?php echo $pct; ?>% Completed
                        </div>

                        <!-- Save to Target Form -->
                        <form action="customer_dashboard.php" method="POST" style="margin-top: 14px; display: flex; gap: 8px;">
                            <input type="hidden" name="action" value="save_to_target">
                            <input type="hidden" name="target_id" value="<?php echo $target['id']; ?>">
                            <input type="number" step="1" min="1" name="save_amount" class="form-control" placeholder="GH₵ amount" required style="padding: 10px 14px; font-size: 1rem;">
                            <button type="submit" class="btn btn-green btn-sm btn-bounce" style="white-space: nowrap;">
                                ➕ Save
                            </button>
                        </form>

                        <?php if ($target['is_locked']): ?>
                            <small style="color: #D69E2E; font-size: 0.8rem; display: block; margin-top: 8px;">
                                🔒 Locked Target: Funds cannot be withdrawn until deadline or Admin emergency unlock.
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 24px; color: var(--text-muted);">
                    No savings targets set yet. Tap "+ New Target" to start saving for a goal!
                </div>
            <?php endif; ?>
        </div>

        <!-- Section: Recent Transactions -->
        <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--primary-purple); margin-bottom: 14px;">
            📜 Recent Transactions History
        </h2>

        <div class="card">
            <?php if ($tx_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Amount (GH₵)</th>
                                <th>New Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($tx = $tx_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-size: 0.9rem; font-weight: 600; color: var(--text-muted);">
                                        <?php echo date('M d, Y - h:i A', strtotime($tx['created_at'])); ?>
                                    </td>
                                    <td>
                                        <?php if ($tx['type'] === 'deposit'): ?>
                                            <span class="badge badge-deposit">Deposit</span>
                                        <?php else: ?>
                                            <span class="badge badge-withdrawal">Withdrawal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: 600;"><?php echo htmlspecialchars($tx['method']); ?></td>
                                    <td style="font-weight: 800; color: <?php echo ($tx['type'] === 'deposit') ? 'var(--green-dark)' : 'var(--danger-red)'; ?>;">
                                        <?php echo ($tx['type'] === 'deposit' ? '+' : '-') . ' GH₵ ' . number_format($tx['amount'], 2); ?>
                                    </td>
                                    <td style="font-weight: 700;">GH₵ <?php echo number_format($tx['new_balance'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted); padding: 20px;">No transactions recorded yet.</p>
            <?php endif; ?>
        </div>

    </div>

    <!-- MODAL 1: Self MoMo Deposit -->
    <div id="momoModal" class="modal-overlay">
        <div class="modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="font-weight: 800; color: var(--primary-purple); font-size: 1.3rem;">📲 Mobile Money Deposit</h3>
                <button type="button" class="btn btn-outline btn-sm" onclick="closeMoMoModal()">✖️</button>
            </div>
            
            <form action="customer_dashboard.php" method="POST">
                <input type="hidden" name="action" value="momo_deposit">
                
                <div class="form-group">
                    <label class="form-label">Select Mobile Money Provider</label>
                    <select name="momo_provider" class="form-control" required>
                        <option value="MTN Mobile Money">🟡 MTN Mobile Money</option>
                        <option value="Vodafone Cash">🔴 Vodafone Cash</option>
                        <option value="AirtelTigo Money">🔵 AirtelTigo Money</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">💵 Deposit Amount (GH₵)</label>
                    <input type="number" step="1" min="1" name="momo_amount" class="form-control" placeholder="e.g. 20.00" required style="font-size: 1.4rem; font-weight: 800;">
                </div>

                <button type="submit" class="btn btn-yellow btn-bounce btn-block" style="font-size: 1.2rem;">
                    ⚡ Pay & Top-Up Wallet
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL 2: OTP Withdrawal Simulation -->
    <div id="withdrawalModal" class="modal-overlay">
        <div class="modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="font-weight: 800; color: var(--danger-red); font-size: 1.3rem;">💸 MoMo Cashout Withdrawal</h3>
                <button type="button" class="btn btn-outline btn-sm" onclick="closeWithdrawalModal()">✖️</button>
            </div>

            <!-- STEP 1: Enter Amount -->
            <div id="withdrawStep1">
                <div class="form-group">
                    <label class="form-label">Enter Amount to Withdraw (GH₵)</label>
                    <input type="number" step="1" min="1" id="withdrawalAmountInput" class="form-control" placeholder="e.g. 50.00" style="font-size: 1.4rem; font-weight: 800;">
                </div>
                <button type="button" class="btn btn-purple btn-bounce btn-block" onclick="generateWithdrawalOTP()">
                    📲 Request OTP via SMS
                </button>
            </div>

            <!-- STEP 2: Verify OTP (Shown after OTP generated) -->
            <div id="withdrawStep2" style="display: none;">
                <!-- Simulated SMS Box -->
                <div id="otpDisplayBox" class="otp-demo-toast"></div>

                <form action="customer_dashboard.php" method="POST" id="withdrawalFormSubmit">
                    <input type="hidden" name="action" value="verify_withdrawal">
                    <input type="hidden" name="withdraw_amount" id="withdrawalFormAmount" value="">
                    
                    <div class="form-group">
                        <label class="form-label">🔑 Enter 6-Digit SMS Verification OTP</label>
                        <input type="text" id="enteredOtpInput" class="form-control" placeholder="Enter code shown above" maxlength="6" style="font-size: 1.6rem; font-weight: 800; letter-spacing: 4px; text-align: center;" required>
                    </div>

                    <button type="button" class="btn btn-green btn-bounce btn-block" onclick="verifyOTPAndSubmit()" style="font-size: 1.2rem;">
                        ✅ Verify OTP & Confirm Withdrawal
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: Create Target -->
    <div id="targetModal" class="modal-overlay">
        <div class="modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="font-weight: 800; color: var(--primary-purple); font-size: 1.3rem;">🎯 Create Savings Target</h3>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('targetModal').classList.remove('active')">✖️</button>
            </div>

            <form action="customer_dashboard.php" method="POST">
                <input type="hidden" name="action" value="create_target">

                <div class="form-group">
                    <label class="form-label">Target Title / Purpose</label>
                    <input type="text" name="target_title" class="form-control" placeholder="e.g. Christmas Store Stock" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Target Goal Amount (GH₵)</label>
                    <input type="number" step="1" min="10" name="target_amount" class="form-control" placeholder="e.g. 1000.00" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Target Deadline Date</label>
                    <input type="date" name="deadline" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+3 months')); ?>">
                </div>

                <div class="form-group" style="background: var(--yellow-soft); padding: 14px; border-radius: 12px; border: 1px solid var(--yellow-main);">
                    <label style="display: flex; align-items: center; gap: 10px; font-weight: 700; cursor: pointer;">
                        <input type="checkbox" name="is_locked" value="1" style="width: 22px; height: 22px;">
                        <span>🔒 LOCK Target Account?</span>
                    </label>
                    <small style="color: var(--text-muted); display: block; margin-top: 6px;">
                        If checked, you cannot withdraw from this target until deadline. Only Admin can perform emergency unlocks!
                    </small>
                </div>

                <button type="submit" class="btn btn-purple btn-bounce btn-block" style="font-size: 1.15rem;">
                    🎯 Create Savings Target Now
                </button>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        // Sync withdrawal amount when step 1 triggers
        const origGenerateOTP = window.generateWithdrawalOTP;
        window.generateWithdrawalOTP = function() {
            const amt = document.getElementById('withdrawalAmountInput').value;
            document.getElementById('withdrawalFormAmount').value = amt;
            origGenerateOTP();
        };
    </script>
</body>
</html>
