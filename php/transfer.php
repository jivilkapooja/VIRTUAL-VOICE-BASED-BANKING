<?php
header("Content-Type: application/json");
try {
    // Decode incoming JSON request
    $data = json_decode(file_get_contents("php://input"), true);
    $from = $data['fromAccount'];
    $to = $data['toAccount'];
    $amount = $data['amount'];
    $lang = $data['lang'] ?? 'en';

    // Connect to MySQL
    $conn = new mysqli("localhost", "root", "root", "user_auth");
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Multilingual messages with placeholders for the amount and the rupee symbol
    $messages = [
        "en" => ["success" => "Transfer amount ₹{amount} successful!", "failed" => "Transfer failed!"],
        "hi" => ["success" => "राशि ₹{amount} का स्थानांतरण सफल रहा!", "failed" => "स्थानांतरण विफल!"],
        "te" => ["success" => "₹{amount} మొత్తం బదిలీ విజయవంతం!", "failed" => "బదిలీ విఫలమైంది!"]
    ];

    if (!array_key_exists($lang, $messages)) {
        $lang = "en";
    }
    $msg = $messages[$lang];

    // Start transaction
    $conn->begin_transaction();

    // Deduct from sender
    $deduct = $conn->prepare("UPDATE accounts SET balance = balance - ? WHERE account_number = ? AND balance >= ?");
    $deduct->bind_param("dsd", $amount, $from, $amount);
    $deduct->execute();
    if ($deduct->affected_rows === 0) {
        throw new Exception("Invalid source account or insufficient funds.");
    }

    // Add to receiver
    $add = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE account_number = ?");
    $add->bind_param("ds", $amount, $to);
    $add->execute();
    if ($add->affected_rows === 0) {
        throw new Exception("Invalid destination account.");
    }

    // Insert into transfer table
    $transactionType = "transfer";
    $insert = $conn->prepare("INSERT INTO transfer (from_account, to_account, amount, transaction_type, timestamp) VALUES (?, ?, ?, ?, NOW())");
    $insert->bind_param("ssds", $from, $to, $amount, $transactionType);
    $insert->execute();

    // Commit transaction
    $conn->commit();

    // Replace placeholder with the actual amount and rupee symbol
    $successMessage = str_replace("{amount}", $amount, $msg['success']);

    // Prepare the response without the timestamp
    echo json_encode([
        "success" => true,
        "message" => $successMessage,
        "transaction" => [
            "from" => $from,
            "to" => $to,
            "amount" => $amount,
            "type" => $transactionType
        ]
    ]);
} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();  // Rollback on error
    echo json_encode([
        "success" => false,
        "message" => ($msg['failed'] ?? "Transfer failed!") . " " . $e->getMessage()
    ]);
}
?>









