<?php
$host = "localhost";
$db_name = "student_data";
$username = "root";   // default XAMPP username
$password = "";       // default XAMPP password is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
     //echo "Connected successfully"; // optional for testing
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
