<?php
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$username = $_SESSION['username'];

$conn = new mysqli("localhost", "root", "root", "user_auth");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed']);
    exit();
}

$sql = "SELECT 
            a.account_number, 
            a.account_holder_name, 
            a.face_image, 
            u.phone_number,
            a.bank_name
        FROM accounts a 
        JOIN users u ON u.username = a.account_holder_name
        WHERE u.username = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'account_number' => "N/A",
        'name' => "Unknown User",
        'phone' => "N/A",
        'face_image' => null,
        'bank_name' => "Unknown Bank"
    ]);
} else {
    $row = $result->fetch_assoc();
    $face_image_base64 = null;
    if ($row['face_image']) {
        $face_image_base64 = 'data:image/jpeg;base64,' . base64_encode($row['face_image']);
    }
    echo json_encode([
        'account_number' => htmlspecialchars($row['account_number']),
        'name' => htmlspecialchars($row['account_holder_name']),
        'phone' => htmlspecialchars($row['phone_number']),
        'face_image' => $face_image_base64,
        'bank_name' => htmlspecialchars($row['bank_name'] ?? 'Your Bank')
    ]);
}

$stmt->close();
$conn->close();
