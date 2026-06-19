<?php
$host   = "localhost";
$dbname = "booknest";
$user   = "root";
$pass   = "";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("❌ Connection failed: " . mysqli_connect_error());
}
// temporary test line
?>