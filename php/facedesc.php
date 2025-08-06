<?php
header('Content-Type: application/json');

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
$accountNumber = $input['account_number'];
$newDescriptor = $input['face_image'];

// DB connection
$mysqli = new mysqli("localhost", "root", "root", "user_auth");
if ($mysqli->connect_errno) {
    echo json_encode(["match" => false, "error" => "DB connection failed"]);
    exit();
}

// Fetch face image blob
$stmt = $mysqli->prepare("SELECT face_image FROM accounts WHERE account_number = ?");
$stmt->bind_param("s", $accountNumber);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo json_encode(["match" => false, "error" => "No face image found"]);
    exit();
}

$stmt->bind_result($blob);
$stmt->fetch();
$stmt->close();

// Convert blob to base64
$imageB64 = base64_encode($blob);

// Prepare input for Python
$pyInput = json_encode([
    "stored_image_b64" => $imageB64,
    "new_descriptor" => $newDescriptor
]);

// Call Python script
$command = "python verify.py";
$descriptorsMatch = false;

$process = proc_open(
    $command,
    [
        0 => ["pipe", "r"],  // stdin
        1 => ["pipe", "w"],  // stdout
        2 => ["pipe", "w"]   // stderr
    ],
    $pipes
);

if (is_resource($process)) {
    fwrite($pipes[0], $pyInput);
    fclose($pipes[0]);

    $output = stream_get_contents($pipes[1]);
    $error  = stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);

    if ($error) {
        echo json_encode(["match" => false, "error" => $error]);
    } else {
        echo $output;
    }
} else {
    echo json_encode(["match" => false, "error" => "Failed to start Python script"]);
}
?>
