<?php
session_start();
require_once '../config/db.php';
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email=?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = "Email already registered.";
        } else {
            $hashed  = password_hash($password, PASSWORD_DEFAULT);
            $role_id = 2;
            $stmt = mysqli_prepare($conn, "INSERT INTO users (name,email,password,role_id) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $hashed, $role_id);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?success=registered");
                exit();
            } else {
                $error = "Registration failed.";
            }
        }
    }
}
?>
<!DOCTYPE html><html><head><title>Register - BookNest</title>
<style>
* { box-sizing: border-box; margin:0; padding:0; }
body { font-family:Arial,sans-serif; background:#f0f2f5; display:flex; justify-content:center; align-items:center; min-height:100vh; }
.card { background:white; padding:40px; border-radius:12px; width:400px; box-shadow:0 2px 12px rgba(0,0,0,0.1); }
.logo { text-align:center; font-size:28px; font-weight:bold; color:#1a237e; margin-bottom:6px; }
.subtitle { text-align:center; color:#888; font-size:13px; margin-bottom:24px; }
label { display:block; margin-bottom:5px; font-weight:bold; font-size:13px; color:#444; }
input { width:100%; padding:11px 14px; margin-bottom:16px; border:1px solid #ddd; border-radius:8px; font-size:14px; }
input:focus { outline:none; border-color:#1a237e; }
button { width:100%; padding:13px; background:#1a237e; color:white; border:none; border-radius:8px; font-size:15px; cursor:pointer; font-weight:bold; }
button:hover { background:#283593; }
.error { background:#ffebee; color:#c62828; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border-left:3px solid #f44336; }
.link { text-align:center; margin-top:16px; font-size:13px; color:#666; }
.link a { color:#1a237e; }
</style></head><body>
<div class="card">
    <div class="logo">📚 BookNest</div>
    <div class="subtitle">Create your account</div>
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" placeholder="Enter your name" required>
        <label>Email Address</label>
        <input type="email" name="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" placeholder="Enter your email" required>
        <label>Password</label>
        <input type="password" name="password" placeholder="Min 6 characters" required>
        <button type="submit">Create Account</button>
    </form>
    <div class="link">Already have an account? <a href="login.php">Login</a></div>
</div>
</body></html>