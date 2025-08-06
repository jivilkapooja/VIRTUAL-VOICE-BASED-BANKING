<?php
$host = "localhost";
$user = "root";
$pass = "root";
$db   = "user_auth";

// Connect to database
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Directory where your images are stored
$imageDirectory = 'uploads/';

// Ensure the directory exists
if (!is_dir($imageDirectory)) {
    die("Error: Image directory '$imageDirectory' does not exist.");
}

// Scan the image directory for files
$imageFiles = scandir($imageDirectory);

foreach ($imageFiles as $imageFile) {
    // Skip dot files and directories
    if ($imageFile === '.' || $imageFile === '..') {
        continue;
    }

    // Assuming your image filenames are the account numbers followed by an extension (e.g., 1234567890.jpg)
    $accountNumber = pathinfo($imageFile, PATHINFO_FILENAME);
    $imagePath = $imageDirectory . $imageFile;
    $imageData = @file_get_contents($imagePath);

    if ($imageData === false) {
        echo "Warning: Could not read image file '$imageFile'. Skipping.<br>";
        continue;
    }

    // Prepare and bind the UPDATE statement
    $stmt = $conn->prepare("UPDATE accounts SET face_image = ? WHERE account_number = ?");
    $null = NULL;
    $stmt->bind_param("bs", $null, $accountNumber);
    $stmt->send_long_data(0, $imageData); // 0 refers to the first bound parameter (the BLOB)

    if ($stmt->execute()) {
        echo "✅ Image updated for account number: $accountNumber ($imageFile)<br>";
    } else {
        echo "❌ Error updating image for account number: $accountNumber ($imageFile) - " . $stmt->error . "<br>";
    }

    $stmt->close();
}

$conn->close();

echo "Operation completed.<br>";

?>