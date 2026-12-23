<?php
$servername = getenv('HRMS_DB_SERVER') ?: 'localhost';
$username = getenv('HRMS_DB_USERNAME') ?: '';
$password = getenv('HRMS_DB_PASSWORD') ?: '';
$db = getenv('HRMS_DB_NAME') ?: '';

// Create connection

$conn = mysqli_connect($servername, $username, $password, $db);

// Check connection
if (!$conn) {
  die("Connection failed: " . mysqli_connect_error());
}

?>
