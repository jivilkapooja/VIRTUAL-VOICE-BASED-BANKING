<?php
$servername = "localhost";  // usually localhost
$username = "root";          // your DB username
$password = "root";              // your DB password
$dbname = "user_auth";       // database name
$conn = new mysqli($servername, $username, $password, $dbname);
// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
?>
