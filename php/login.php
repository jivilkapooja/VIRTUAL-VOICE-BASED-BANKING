<?php
session_start(); // ✅ Start session
include 'connect.php';

$data = json_decode(file_get_contents("php://input"));
$username = $data->username ?? '';
$password = $data->password ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(["message" => "All fields are required"]);
    exit();
}

// ✅ Use prepared statements to prevent SQL injection
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();

    // ✅ Verify the hashed password
    if (password_verify($password, $row['password'])) {
        $_SESSION['username'] = $username; // ✅ Store user in session
        echo json_encode(["message" => "Welcome, $username!"]);
    } else {
        echo json_encode(["message" => "Wrong username or password"]);
    }
} else {
    echo json_encode(["message" => "Wrong username or password"]);
}

$stmt->close();
$conn->close();
?>
