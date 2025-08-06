<?php
include 'connect.php';

// Set JSON header
header('Content-Type: application/json');

// Receive data
$data = json_decode(file_get_contents("php://input"));

$username = $data->username;
$phone = $data->phone;
$password = $data->password;

// Basic validation
if (empty($username) || empty($phone) || empty($password)) {
    echo json_encode(["message" => "All fields are required"]);
    exit();
}

// Validate phone number format (10 digits)
if (!preg_match('/^\d{10}$/', $phone)) {
    echo json_encode(["message" => "Phone number must be exactly 10 digits"]);
    exit();
}

// Check if username already exists
$sql = "SELECT * FROM users WHERE username = '$username'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo json_encode(["message" => "Username already taken"]);
} else {
    // Encrypt password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert into the database
    $sql = "INSERT INTO users (username, phone_number, password) VALUES ('$username', '$phone', '$hashed_password')";
    
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["message" => "Registered Successfully"]);
    } else {
        echo json_encode(["message" => "Error: " . $conn->error]);
    }
}

$conn->close();
?>
