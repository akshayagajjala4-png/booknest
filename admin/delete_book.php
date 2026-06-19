<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit();
}
$id   = intval($_GET['id']);
$stmt = mysqli_prepare($conn, "SELECT cover_image FROM books WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($book) {
    if ($book['cover_image'] !== 'default.jpg') {
        $path = "../uploads/books/" . $book['cover_image'];
        if (file_exists($path)) unlink($path);
    }
    $del = mysqli_prepare($conn, "DELETE FROM books WHERE id=?");
    mysqli_stmt_bind_param($del, "i", $id);
    mysqli_stmt_execute($del);
}
header("Location: books.php?msg=deleted");
exit();
?>