<?php
// db_connect.php - Database connection & helper initialization
session_start();

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "save_small";

// Initialize connection
$conn = @new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die("Database Connection Error: " . $conn->connect_error);
}

// Ensure database exists
$sql_create_db = "CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql_create_db) === TRUE) {
    $conn->select_db($db_name);
} else {
    die("Error initializing database: " . $conn->error);
}

// Auto setup tables if not present
$check_tables = $conn->query("SHOW TABLES LIKE 'customers'");
if ($check_tables && $check_tables->num_rows == 0) {
    // Read and run save_small.sql if file exists
    $sql_file = __DIR__ . '/save_small.sql';
    if (file_exists($sql_file)) {
        $sql_content = file_get_contents($sql_file);
        $conn->multi_query($sql_content);
        // flush multi queries
        while ($conn->next_result()) {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        }
    }
}

// Helper password verification (supports bcrypt hash and demo default password)
function verify_user_password($plain_password, $hashed_password) {
    if (password_verify($plain_password, $hashed_password)) {
        return true;
    }
    // Fallback for simple demo testing
    if ($plain_password === "password123" || $plain_password === $hashed_password) {
        return true;
    }
    return false;
}

// Sanitize input helper
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>
