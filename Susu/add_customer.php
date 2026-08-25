<?php
// add_customer.php - Register new Susu customer with camera picture upload & auto short_id
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'admin')) {
    header("Location: login.php");
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $ghana_card = sanitize_input($_POST['ghana_card']);
    $password = "password123"; // Default password for new customer

    if (empty($full_name) || empty($phone) || empty($ghana_card)) {
        $message = "Please fill in all required customer details.";
        $message_type = "danger";
    } else {
        // Check for phone uniqueness
        $stmt = $conn->prepare("SELECT id FROM customers WHERE phone = ? LIMIT 1");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "A customer with phone number {$phone} already exists!";
            $message_type = "danger";
        } else {
            // Auto-generate next 4-digit short_id (0001, 0002...)
            $res_max = $conn->query("SELECT MAX(CAST(short_id AS UNSIGNED)) AS max_id FROM customers");
            $row_max = $res_max->fetch_assoc();
            $next_num = ($row_max['max_id']) ? intval($row_max['max_id']) + 1 : 1;
            $short_id = sprintf("%04d", $next_num);

            // Handle Picture Upload
            $picture_path = "uploads/default_avatar.svg";
            if (isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['picture']['tmp_name'];
                $file_name = $_FILES['picture']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

                if (in_array($ext, $allowed_exts)) {
                    $new_file_name = "cust_" . $short_id . "_" . time() . "." . $ext;
                    $target_dir = __DIR__ . "/uploads/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $target_path = $target_dir . $new_file_name;
                    if (move_uploaded_file($file_tmp, $target_path)) {
                        $picture_path = "uploads/" . $new_file_name;
                    }
                }
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert into customers table using prepared statement
            $insert_stmt = $conn->prepare("INSERT INTO customers (short_id, full_name, phone, ghana_card, picture_path, password_hash, main_balance) VALUES (?, ?, ?, ?, ?, ?, 0.00)");
            $insert_stmt->bind_param("ssssss", $short_id, $full_name, $phone, $ghana_card, $picture_path, $password_hash);

            if ($insert_stmt->execute()) {
                $new_cust_id = $insert_stmt->insert_id;
                $message = "🎉 Customer registered successfully! Assigned 4-Digit ID: <strong>{$short_id}</strong>. Default Password: <code>password123</code>";
                $message_type = "success";
            } else {
                $message = "Database error: " . $conn->error;
                $message_type = "danger";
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
    <title>Register New Customer - SaveSmall</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-content">
            <a href="<?php echo ($_SESSION['user_role'] === 'admin') ? 'admin_dashboard.php' : 'agent_dashboard.php'; ?>" class="brand-logo">
                <div class="brand-icon">💼</div>
                <span>SaveSmall Agent</span>
            </a>
            <div class="nav-user">
                <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <div class="app-container" style="max-width: 600px; margin-top: 20px;">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <a href="<?php echo ($_SESSION['user_role'] === 'admin') ? 'admin_dashboard.php' : 'agent_dashboard.php'; ?>" class="btn btn-outline btn-sm">
                ⬅️ Back to Dashboard
            </a>
            <span class="badge badge-deposit">Agent Portal</span>
        </div>

        <div class="card" style="border-top: 6px solid var(--green-main);">
            <div style="text-align: center; margin-bottom: 24px;">
                <div style="font-size: 3rem; margin-bottom: 8px;">➕ 🙋‍♀️</div>
                <h2 style="font-weight: 800; color: var(--primary-purple);">Register New Market Customer</h2>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Enter customer details and take or upload profile photo</p>
            </div>

            <?php if (!empty($message)): ?>
                <div style="background: <?php echo ($message_type === 'success') ? '#E6FAF5' : '#FFEAEA'; ?>; 
                            color: <?php echo ($message_type === 'success') ? 'var(--green-dark)' : 'var(--danger-red)'; ?>; 
                            padding: 16px; border-radius: 14px; margin-bottom: 20px; font-weight: 700;">
                    <?php echo $message; ?>
                    <?php if ($message_type === 'success'): ?>
                        <div style="margin-top: 12px;">
                            <a href="agent_dashboard.php" class="btn btn-green btn-sm">💰 Make First Deposit Now</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="add_customer.php" method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label class="form-label" for="full_name">👤 Full Name (As on Ghana Card)</label>
                    <input type="text" name="full_name" id="full_name" class="form-control" placeholder="e.g. Kwesi Manu" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">📱 Phone Number (Unique)</label>
                    <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 0540001122" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="ghana_card">🪪 Ghana Card Number</label>
                    <input type="text" name="ghana_card" id="ghana_card" class="form-control" placeholder="e.g. GHA-123456789-0" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="picture">📸 Customer Photo (Camera Capture or File)</label>
                    <input type="file" name="picture" id="picture" class="form-control" accept="image/*" capture="camera">
                    <small style="color: var(--text-muted); font-size: 0.85rem; display: block; margin-top: 6px;">
                        💡 On mobile phones, this button will open your smartphone camera directly for photo verification.
                    </small>
                </div>

                <button type="submit" class="btn btn-green btn-bounce btn-block" style="margin-top: 14px; font-size: 1.2rem;">
                    ✅ Save Customer & Generate ID
                </button>
            </form>
        </div>

    </div>
</body>
</html>
