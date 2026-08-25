<?php
// admin_dashboard.php - SaveSmall Executive Administrator Control Panel
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php?role=admin");
    exit;
}

$admin_name = $_SESSION['user_name'];
$msg = '';
$msg_type = '';

// Action: Create New Agent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_agent') {
    $agent_code = sanitize_input($_POST['agent_code']);
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $area = sanitize_input($_POST['area']);
    $password = trim($_POST['password']);

    if (empty($agent_code) || empty($full_name) || empty($phone) || empty($area) || empty($password)) {
        $msg = "Please fill in all agent creation fields.";
        $msg_type = "danger";
    } else {
        // Check uniqueness of agent_code
        $chk_stmt = $conn->prepare("SELECT id FROM agents WHERE agent_code = ? LIMIT 1");
        $chk_stmt->bind_param("s", $agent_code);
        $chk_stmt->execute();
        if ($chk_stmt->get_result()->num_rows > 0) {
            $msg = "Agent code '{$agent_code}' already exists! Please use a unique agent code.";
            $msg_type = "danger";
        } else {
            $pass_hash = password_hash($password, PASSWORD_DEFAULT);
            $ins_agent = $conn->prepare("INSERT INTO agents (agent_code, full_name, phone, area, password_hash, role) VALUES (?, ?, ?, ?, ?, 'agent')");
            $ins_agent->bind_param("sssss", $agent_code, $full_name, $phone, $area, $pass_hash);
            if ($ins_agent->execute()) {
                $msg = "🎉 New Susu Field Agent '{$full_name}' (Code: {$agent_code}) created successfully!";
                $msg_type = "success";
            } else {
                $msg = "Failed to create agent: " . $conn->error;
                $msg_type = "danger";
            }
        }
    }
}

// Action: Admin Emergency Unlock Target
if (isset($_GET['action']) && $_GET['action'] === 'unlock_target') {
    $target_id = intval($_GET['target_id']);
    if ($target_id > 0) {
        $unlock_stmt = $conn->prepare("UPDATE targets SET is_locked = 0 WHERE id = ?");
        $unlock_stmt->bind_param("i", $target_id);
        if ($unlock_stmt->execute()) {
            $msg = "🔓 Target ID #{$target_id} unlocked successfully for customer emergency access!";
            $msg_type = "success";
        }
    }
}

// Calculate Admin Metric Indicators
$total_customers = $conn->query("SELECT COUNT(*) AS total FROM customers")->fetch_assoc()['total'] ?? 0;
$total_balance = $conn->query("SELECT SUM(main_balance) AS total FROM customers")->fetch_assoc()['total'] ?? 0.00;

$today_date = date('Y-m-d');
$stmt_dep_today = $conn->prepare("SELECT SUM(amount) AS total FROM transactions WHERE type = 'deposit' AND DATE(created_at) = ?");
$stmt_dep_today->bind_param("s", $today_date);
$stmt_dep_today->execute();
$deposits_today = $stmt_dep_today->get_result()->fetch_assoc()['total'] ?? 0.00;

$total_agents = $conn->query("SELECT COUNT(*) AS total FROM agents WHERE role = 'agent'")->fetch_assoc()['total'] ?? 0;
$total_locked_funds = $conn->query("SELECT SUM(saved_amount) AS total FROM targets WHERE is_locked = 1")->fetch_assoc()['total'] ?? 0.00;

// Fetch Customers List
$search_q = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
if (!empty($search_q)) {
    $term = "%" . $search_q . "%";
    $cust_stmt = $conn->prepare("SELECT * FROM customers WHERE full_name LIKE ? OR phone LIKE ? OR ghana_card LIKE ? OR short_id LIKE ? ORDER BY id DESC");
    $cust_stmt->bind_param("ssss", $term, $term, $term, $term);
    $cust_stmt->execute();
    $customers_res = $cust_stmt->get_result();
} else {
    $customers_res = $conn->query("SELECT * FROM customers ORDER BY id DESC");
}

// Fetch Agents List
$agents_res = $conn->query("SELECT * FROM agents WHERE role = 'agent' ORDER BY id DESC");

// Fetch Locked Targets List
$locked_targets_res = $conn->query("SELECT t.*, c.full_name, c.phone, c.short_id FROM targets t JOIN customers c ON t.customer_id = c.id WHERE t.is_locked = 1 ORDER BY t.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SaveSmall Susu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-content">
            <a href="admin_dashboard.php" class="brand-logo">
                <div class="brand-icon">🛡️</div>
                <span>SaveSmall Admin</span>
            </a>
            <div class="nav-user">
                <span class="user-badge">👑 Chief Admin: <?php echo htmlspecialchars($admin_name); ?></span>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <div class="app-container">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h1 style="font-size: 1.8rem; font-weight: 800; color: var(--primary-purple);">
                    System Administrator Dashboard 🛡️
                </h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Overall Liquidity & Management Overview</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="add_customer.php" class="btn btn-green btn-bounce btn-sm">➕ Register Customer</a>
                <button type="button" class="btn btn-yellow btn-bounce btn-sm" onclick="document.getElementById('agentModal').classList.add('active')">
                    ➕ Add Agent
                </button>
            </div>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="card" style="background: <?php echo ($msg_type === 'success') ? '#E6FAF5' : '#FFEAEA'; ?>; color: <?php echo ($msg_type === 'success') ? 'var(--green-dark)' : 'var(--danger-red)'; ?>; font-weight: 700;">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <!-- 5 Key General Dashboard Metric Cards -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
            <div class="stat-card">
                <span class="stat-title">Total Customers</span>
                <span class="stat-value"><?php echo number_format($total_customers); ?></span>
            </div>

            <div class="stat-card stat-green">
                <span class="stat-title">Total Client Balance</span>
                <span class="stat-value" style="color: var(--green-dark);">GH₵ <?php echo number_format($total_balance, 2); ?></span>
            </div>

            <div class="stat-card stat-peach">
                <span class="stat-title">Total Deposits Today</span>
                <span class="stat-value">GH₵ <?php echo number_format($deposits_today, 2); ?></span>
            </div>

            <div class="stat-card stat-yellow">
                <span class="stat-title">Total Field Agents</span>
                <span class="stat-value"><?php echo number_format($total_agents); ?></span>
            </div>

            <div class="stat-card" style="border-left-color: var(--yellow-main);">
                <span class="stat-title">Total Locked Funds</span>
                <span class="stat-value" style="color: #D69E2E;">GH₵ <?php echo number_format($total_locked_funds, 2); ?></span>
            </div>
        </div>

        <!-- Section 1: Customer Passbooks & Profiles -->
        <div class="card" style="margin-top: 24px; border-top: 6px solid var(--primary-purple);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px;">
                <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--primary-purple);">
                    👥 View Customers & Profile Cards
                </h2>
                <form action="admin_dashboard.php" method="GET" style="display: flex; gap: 8px;">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, phone, ID..." value="<?php echo htmlspecialchars($search_q); ?>" style="padding: 8px 14px; font-size: 0.95rem;">
                    <button type="submit" class="btn btn-purple btn-sm">Search</button>
                    <?php if (!empty($search_q)): ?>
                        <a href="admin_dashboard.php" class="btn btn-outline btn-sm">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ($customers_res->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>4-Digit ID</th>
                                <th>Full Name</th>
                                <th>Phone</th>
                                <th>Ghana Card</th>
                                <th>Balance (GH₵)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($c = $customers_res->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <img src="<?php echo htmlspecialchars($c['picture_path']); ?>" alt="Avatar" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-purple);">
                                    </td>
                                    <td><strong style="color: var(--primary-purple);"><?php echo htmlspecialchars($c['short_id']); ?></strong></td>
                                    <td style="font-weight: 700;"><?php echo htmlspecialchars($c['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['phone']); ?></td>
                                    <td style="font-size: 0.9rem; color: var(--text-muted);"><?php echo htmlspecialchars($c['ghana_card']); ?></td>
                                    <td style="font-weight: 800; color: var(--green-dark);">GH₵ <?php echo number_format($c['main_balance'], 2); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-yellow btn-sm" onclick="showCustomerFlipModal('<?php echo htmlspecialchars(addslashes($c['full_name'])); ?>', '<?php echo htmlspecialchars($c['short_id']); ?>', '<?php echo htmlspecialchars($c['phone']); ?>', '<?php echo htmlspecialchars($c['ghana_card']); ?>', '<?php echo number_format($c['main_balance'], 2); ?>', '<?php echo htmlspecialchars($c['picture_path']); ?>')">
                                            🔄 3D Card View
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted); padding: 20px;">No customers found matching criteria.</p>
            <?php endif; ?>
        </div>

        <!-- Section 2: Manage Locked Targets (Admin Unlock Feature) -->
        <div class="card" style="border-top: 6px solid var(--yellow-main); margin-top: 24px;">
            <h2 style="font-size: 1.4rem; font-weight: 800; color: #B7791F; margin-bottom: 14px;">
                🔒 Manage Locked Customer Savings Targets
            </h2>
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 16px;">
                As Administrator, you have authorization to unlock locked savings accounts for emergency customer access.
            </p>

            <?php if ($locked_targets_res->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Target Title</th>
                                <th>Customer Name</th>
                                <th>Phone</th>
                                <th>Saved / Goal</th>
                                <th>Deadline</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($lt = $locked_targets_res->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 700; color: var(--primary-purple);"><?php echo htmlspecialchars($lt['title']); ?></td>
                                    <td><?php echo htmlspecialchars($lt['full_name']); ?> (ID: <?php echo htmlspecialchars($lt['short_id']); ?>)</td>
                                    <td><?php echo htmlspecialchars($lt['phone']); ?></td>
                                    <td style="font-weight: 800;">
                                        GH₵ <?php echo number_format($lt['saved_amount'], 2); ?> / GH₵ <?php echo number_format($lt['target_amount'], 2); ?>
                                    </td>
                                    <td style="font-size: 0.9rem;"><?php echo htmlspecialchars($lt['deadline']); ?></td>
                                    <td>
                                        <a href="admin_dashboard.php?action=unlock_target&target_id=<?php echo $lt['id']; ?>" class="btn btn-green btn-sm" onclick="return confirm('Are you sure you want to perform Emergency UNLOCK on this target?')">
                                            🔓 UNLOCK TARGET
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted); padding: 20px;">No locked targets currently active.</p>
            <?php endif; ?>
        </div>

        <!-- Section 3: Registered Susu Field Agents -->
        <div class="card" style="border-top: 6px solid var(--green-main); margin-top: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--green-dark);">
                    💼 Registered Field Agents
                </h2>
                <button type="button" class="btn btn-green btn-sm" onclick="document.getElementById('agentModal').classList.add('active')">
                    ➕ Create New Agent
                </button>
            </div>

            <?php if ($agents_res->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Agent Code</th>
                                <th>Full Name</th>
                                <th>Phone</th>
                                <th>Assigned Area</th>
                                <th>Date Added</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($ag = $agents_res->fetch_assoc()): ?>
                                <tr>
                                    <td><strong style="color: var(--primary-purple);"><?php echo htmlspecialchars($ag['agent_code']); ?></strong></td>
                                    <td style="font-weight: 700;"><?php echo htmlspecialchars($ag['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($ag['phone']); ?></td>
                                    <td>📍 <?php echo htmlspecialchars($ag['area']); ?></td>
                                    <td style="font-size: 0.9rem; color: var(--text-muted);"><?php echo date('M d, Y', strtotime($ag['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted); padding: 20px;">No field agents registered yet.</p>
            <?php endif; ?>
        </div>

    </div>

    <!-- MODAL 1: Add New Agent -->
    <div id="agentModal" class="modal-overlay">
        <div class="modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="font-weight: 800; color: var(--primary-purple); font-size: 1.3rem;">💼 Create New Susu Field Agent</h3>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('agentModal').classList.remove('active')">✖️</button>
            </div>

            <form action="admin_dashboard.php" method="POST">
                <input type="hidden" name="action" value="add_agent">

                <div class="form-group">
                    <label class="form-label">Agent Code (Unique)</label>
                    <input type="text" name="agent_code" class="form-control" placeholder="e.g. AGT003" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" placeholder="e.g. Kwame Mensah" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone" class="form-control" placeholder="e.g. 0241234567" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Assigned Market / Area</label>
                    <input type="text" name="area" class="form-control" placeholder="e.g. Kaneshie Market" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Login Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Default password e.g. password123" required value="password123">
                </div>

                <button type="submit" class="btn btn-purple btn-bounce btn-block" style="font-size: 1.15rem;">
                    ✅ Create Agent Account Now
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Interactive 3D Flip Profile Card Modal -->
    <div id="cardFlipModal" class="modal-overlay">
        <div class="modal-box" style="background: transparent; box-shadow: none; max-width: 440px; padding: 0;">
            <div style="text-align: right; margin-bottom: 8px;">
                <button type="button" class="btn btn-outline btn-sm" style="background: white;" onclick="document.getElementById('cardFlipModal').classList.remove('active')">✖️ Close Modal</button>
            </div>
            <div class="flip-card-container">
                <div class="flip-card" id="adminModalFlipCard">
                    <div class="flip-card-inner">
                        <!-- FRONT -->
                        <div class="flip-card-front">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="badge badge-deposit">Customer Front</span>
                                <button type="button" class="btn btn-outline btn-sm js-flip-trigger">🔄 Flip Back</button>
                            </div>
                            <div style="text-align: center; margin: 12px 0;">
                                <img id="modalCustPic" src="uploads/default_avatar.svg" alt="Avatar" class="customer-avatar-lg">
                                <h3 id="modalCustName" style="font-size: 1.4rem; font-weight: 800; color: var(--primary-purple);">-</h3>
                                <p id="modalCustPhone" style="color: var(--text-muted); font-size: 0.95rem;">-</p>
                            </div>
                            <p style="font-size: 0.85rem; color: var(--text-light); text-align: center;">Tap 'Flip Back' for Ghana Card & Passbook details</p>
                        </div>
                        <!-- BACK -->
                        <div class="flip-card-back">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="badge badge-locked">Official Ghana Card ID</span>
                                <button type="button" class="btn btn-outline btn-sm js-flip-trigger" style="background: white; color: var(--text-dark);">🔄 Flip Front</button>
                            </div>
                            <div style="margin: 20px 0;">
                                <p style="font-size: 0.95rem; font-weight: 700;">🪪 Ghana Card Number:</p>
                                <p id="modalCustGhanaCard" style="font-size: 1.2rem; font-weight: 800; letter-spacing: 1px; margin-bottom: 12px;">-</p>
                                
                                <p style="font-size: 0.95rem; font-weight: 700;">🆔 4-Digit Susu ID:</p>
                                <p id="modalCustShortId" style="font-size: 1.4rem; font-weight: 800; color: var(--primary-purple); margin-bottom: 12px;">-</p>

                                <p style="font-size: 0.95rem; font-weight: 700;">💰 Main Balance:</p>
                                <p id="modalCustBalance" style="font-size: 1.6rem; font-weight: 800; color: var(--green-dark);">GH₵ 0.00</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        function showCustomerFlipModal(name, shortId, phone, ghanaCard, balance, picture) {
            document.getElementById('modalCustName').innerText = name;
            document.getElementById('modalCustShortId').innerText = shortId;
            document.getElementById('modalCustPhone').innerText = '📱 ' + phone;
            document.getElementById('modalCustGhanaCard').innerText = ghanaCard;
            document.getElementById('modalCustBalance').innerText = 'GH₵ ' + balance;
            document.getElementById('modalCustPic').src = picture;

            const modalCard = document.getElementById('adminModalFlipCard');
            if (modalCard) modalCard.classList.remove('flipped');

            document.getElementById('cardFlipModal').classList.add('active');
        }
    </script>
</body>
</html>
