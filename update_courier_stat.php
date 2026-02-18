<?php
// Ensure no extra whitespace or accidental output
ob_start();
ob_clean();
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

header('Content-Type: application/json');

// Load safe DB connection
require_once 'db.php';

// Get POSTed JSON
$data = json_decode(file_get_contents('php://input'), true);
$orderId = $data['orderId'] ?? null;
$consignmentId = $data['consignmentId'] ?? null;

// Validate input
if ($orderId && $consignmentId) {
    $sql = "UPDATE orders SET courier_stat = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $consignmentId, $orderId);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        error_log("DB Update Error: " . $stmt->error);
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }

    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid input data.']);
}

$conn->close();
