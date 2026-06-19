<?php
session_start();
require_once '../config/db.php';
$error = '';

if (isset($_GET['success']) && $_GET['success'] === 'registered') {
    $success = "Account created! Please login.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $stmt = mysqli_prepare($conn,
            "SELECT u.id, u.name, u.password, r.role_name
             FROM users u JOIN roles r ON u.role_id=r.id
             WHERE u.email=?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id']   = $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_role'] = $row['role_name'];

                if ($row['role_name'] === 'admin') {
                    header("Location: ../admin/index.php");
                } else {
                    header("Location: ../index.php");
                }
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
        }
    }
}
?>
<!DOCTYPE html><html><head><title>Login - BookNest</title>
<style>
* { box-sizing:border-box; margin:0; padding:0; }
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
.success { background:#e8f5e9; color:#2e7d32; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border-left:3px solid #4CAF50; }
.link { text-align:center; margin-top:16px; font-size:13px; color:#666; }
.link a { color:#1a237e; }
</style></head><body>
<div class="card">
    <div class="logo">📚 BookNest</div>
    <div class="subtitle">Login to your account</div>
    <?php if (!empty($error))   echo "<div class='error'>$error</div>"; ?>
    <?php if (!empty($success)) echo "<div class='success'>✅ $success</div>"; ?>
    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" placeholder="Enter your email" required>
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>
        <button type="submit">Login</button>
    </form>
    <div class="link">No account yet? <a href="register.php">Register</a></div>
</div>
</body></html>