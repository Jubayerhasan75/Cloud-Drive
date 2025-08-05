<?php
$conn = new mysqli("localhost", "root", "", "file_repoo");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>