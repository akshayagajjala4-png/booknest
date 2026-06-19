<?php
session_start();
session_destroy();
header("Location: /booknest/auth/login.php");
exit();
?>