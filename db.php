<?php
date_default_timezone_set('Asia/Dhaka');
$servername = "localhost";
$username = "root";
$password = ""; // XAMPP default is blank
$dbname = "foodloop";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Escape text before putting it inside a query
function esc($value) {
    global $conn;
    return $conn->real_escape_string($value);
}

// Mark listings whose expiry time has passed
$conn->query("UPDATE food_listing SET status = 'expired' WHERE status = 'active' AND expiry_time <= NOW()");
?>