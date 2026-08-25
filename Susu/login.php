<?php
// login.php - Unified Login Portal for Customers, Agents, and Admins
require_once 'db_connect.php';

$error_msg = '';
$active_role = isset($_GET['role']) ? sanitize_input($_GET['role']) : 'customer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_type = sanitize_input($_POST['login_type']);

    if ($login_type === 'customer') {
        $phone = sanitize_input($_POST['phone']);
        $password = trim($_POST['password']);

        if (empty($phone) || empty($password)) {
            $error_msg = "Please enter both phone number and password.";
        } else {
            $stmt = $conn->prepare("SELECT id, short_id, full_name, phone, password_hash, main_balance FROM customers WHERE phone = ? LIMIT 1");
            $stmt->bind_param("s", $phone);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (verify_user_password($password, $row['password_hash'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['short_id'] = $row['short_id'];
                    $_SESSION['user_name'] = $row['full_name'];
                    $_SESSION['phone'] = $row['phone'];
                    $_SESSION['user_role'] = 'customer';

                    header("Location: customer_dashboard.php");
                    exit;
                } else {
                    $error_msg = "Invalid password. Try 'password123'.";
                }
            } else {
                $error_msg = "No customer account found with that phone number.";
            }
        }
    } else {
        // Agent or Admin Login
        $agent_code = sanitize_input($_POST['agent_code']);
        $password = trim($_POST['password']);

        if (empty($agent_code) || empty($password)) {
            $error_msg = "Please enter agent code and password.";
        } else {
            $stmt = $conn->prepare("SELECT id, agent_code, full_name, phone, area, password_hash, role FROM agents WHERE agent_code = ? LIMIT 1");
            $stmt->bind_param("s", $agent_code);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (verify_user_password($password, $row['password_hash'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['agent_code'] = $row['agent_code'];
                    $_SESSION['user_name'] = $row['full_name'];
                    $_SESSION['user_role'] = $row['role']; // 'agent' or 'admin'

                    if ($row['role'] === 'admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: agent_dashboard.php");
                    }
                    exit;
                } else {
                    $error_msg = "Invalid agent password. Try 'password123'.";
                }
            } else {
                $error_msg = "Invalid Agent Code. Try 'AGT001' or 'ADMIN001'.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SaveSmall Susu System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="navbar">
        <div class="nav-content">
            <a href="index.php" class="brand-logo">
                <div class="brand-icon">💰</div>
                <span>SaveSmall</span>
            </a>
        </div>
    </header>

    <div class="app-container" style="display: flex; align-items: center; justify-content: center; min-height: 80vh;">
        <div class="card" style="width: 100%; max-width: 460px; border-top: 6px solid var(--primary-purple);">

            <div style="text-align: center; margin-bottom: 24px;">
                <h2 style="font-weight: 800; color: var(--primary-purple); font-size: 1.8rem;">Welcome Back</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Select your account type to sign in</p>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div
                    style="background: #e7e6ecff; color: var(--danger-red); padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; font-weight: 700; border-left: 4px solid var(--danger-red);">
                    ⚠️ <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <!-- Role Selector Tabs -->
            <div
                style="display: flex; gap: 8px; margin-bottom: 24px; background: var(--soft-purple); padding: 6px; border-radius: 14px;">
                <button type="button"
                    class="btn btn-sm btn-block <?php echo ($active_role === 'customer') ? 'btn-purple' : 'btn-outline'; ?>"
                    onclick="switchTab('customer')" id="tabCustomer">
                    🙋 Customer
                </button>
                <button type="button"
                    class="btn btn-sm btn-block <?php echo ($active_role !== 'customer') ? 'btn-purple' : 'btn-outline'; ?>"
                    onclick="switchTab('agent')" id="tabAgent">
                    💼 Agent / Admin
                </button>
            </div>

            <!-- Customer Form -->
            <form action="login.php" method="POST" id="formCustomer"
                style="display: <?php echo ($active_role === 'customer') ? 'block' : 'none'; ?>;">
                <input type="hidden" name="login_type" value="customer">

                <div class="form-group">
                    <label class="form-label" for="phone">📱 Phone Number</label>
                    <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 0551234567"
                        required value="0551234567">
                </div>

                <div class="form-group">
                    <label class="form-label" for="cust_password">🔒 Password</label>
                    <input type="password" name="password" id="cust_password" class="form-control"
                        placeholder="Enter your password" required value="password123">
                </div>

                <button type="submit" class="btn btn-purple btn-bounce btn-block" style="margin-top: 10px;">
                    🔓 Sign In as Customer
                </button>
            </form>

            <!-- Agent & Admin Form -->
            <form action="login.php" method="POST" id="formAgent"
                style="display: <?php echo ($active_role !== 'customer') ? 'block' : 'none'; ?>;">
                <input type="hidden" name="login_type" value="agent">

                <div class="form-group">
                    <label class="form-label" for="agent_code">💼 Agent / Admin Code</label>
                    <input type="text" name="agent_code" id="agent_code" class="form-control"
                        placeholder="e.g. AGT001 or ADMIN001" required value="AGT001">
                </div>

                <div class="form-group">
                    <label class="form-label" for="agent_password">🔒 Password</label>
                    <input type="password" name="password" id="agent_password" class="form-control"
                        placeholder="Enter your password" required value="password123">
                </div>

                <button type="submit" class="btn btn-green btn-bounce btn-block" style="margin-top: 10px;">
                    🔑 Sign In to Staff Portal
                </button>
            </form>

            <div style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: var(--text-muted);">
                Need help logging in? Ask your local Susu agent or Admin.
            </div>

        </div>
    </div>

    <script>
        function switchTab(role) {
            const formCust = document.getElementById('formCustomer');
            const formAgt = document.getElementById('formAgent');
            const tabCust = document.getElementById('tabCustomer');
            const tabAgt = document.getElementById('tabAgent');

            if (role === 'customer') {
                formCust.style.display = 'block';
                formAgt.style.display = 'none';
                tabCust.className = 'btn btn-sm btn-block btn-purple';
                tabAgt.className = 'btn btn-sm btn-block btn-outline';
            } else {
                formCust.style.display = 'none';
                formAgt.style.display = 'block';
                tabCust.className = 'btn btn-sm btn-block btn-outline';
                tabAgt.className = 'btn btn-sm btn-block btn-purple';
            }
        }
    </script>
</body>

</html>