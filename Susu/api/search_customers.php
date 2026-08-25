<?php
// api/search_customers.php - Return matching customers JSON
header('Content-Type: application/json');
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'admin')) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

$query = isset($_GET['query']) ? sanitize_input($_GET['query']) : '';

if (empty($query)) {
    echo json_encode(['status' => 'success', 'customers' => []]);
    exit;
}

$search_term = "%" . $query . "%";

$sql = "SELECT id, short_id, full_name, phone, ghana_card, picture_path, main_balance 
        FROM customers 
        WHERE phone LIKE ? OR full_name LIKE ? OR ghana_card LIKE ? OR short_id LIKE ? 
        ORDER BY id DESC LIMIT 10";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
$stmt->execute();
$result = $stmt->get_result();

$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

echo json_encode(['status' => 'success', 'customers' => $customers]);
?>
