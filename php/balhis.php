<?php
session_start();
header('Content-Type: application/json');
require 'connect.php';

if (!isset($_SESSION['username'])) {
    echo json_encode(["status" => "error", "message" => "Not authenticated."]);
    exit;
}

$username = $_SESSION['username'];

// Fetch the account number for the logged-in user
$stmt = $conn->prepare("SELECT account_number FROM accounts WHERE account_holder_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $accountNumber = $row['account_number'];
} else {
    echo json_encode(["status" => "error", "message" => "Account not found."]);
    exit;
}
$stmt->close();

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? null;

if (!$action) {
    echo json_encode(["status" => "error", "message" => "Action is required."]);
    exit;
}

if ($action === 'balance') {
    $stmt = $conn->prepare("SELECT balance FROM accounts WHERE account_number = ?");
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode(["status" => "success", "data" => ["balance" => $row['balance']]]);
    } else {
        echo json_encode(["status" => "error", "message" => "Account not found."]);
    }
    $stmt->close();

} elseif ($action === 'history') {
    $stmt = $conn->prepare("
        SELECT 
            t.id,
            t.from_account,
            t.to_account,
            t.amount,
            t.timestamp,
            fa.account_holder_name AS from_name,
            fa.bank_name AS from_bank,
            ta.account_holder_name AS to_name,
            ta.bank_name AS to_bank
        FROM transfer t
        LEFT JOIN accounts fa ON t.from_account = fa.account_number
        LEFT JOIN accounts ta ON t.to_account = ta.account_number
        WHERE t.from_account = ? OR t.to_account = ?
        ORDER BY t.timestamp DESC
        LIMIT 10
    ");
    $stmt->bind_param("ss", $accountNumber, $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();

    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $transactions]);
    $stmt->close();
} else {
    echo json_encode(["status" => "error", "message" => "Invalid action."]);
}

$conn->close();
?>
