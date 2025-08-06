<?php
session_start();
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "user_auth"; // adjust if different

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

if (!isset($_SESSION['username'])) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$username = $_SESSION['username']; // assuming this matches account_holder_name in `accounts`

$sql = "SELECT account_number FROM accounts WHERE account_holder_name = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(['account_number' => $row['account_number']]);
} else {
    echo json_encode(['error' => 'Account number not found']);
}

$stmt->close();
$conn->close();
?>
