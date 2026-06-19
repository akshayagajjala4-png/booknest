<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit();
}
$users = mysqli_query($conn,
    "SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id=r.id ORDER BY u.id DESC");
include '../includes/header.php';
?>
<style>
.container { max-width:1000px; margin:30px auto; padding:0 20px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; margin-bottom:24px; }
table { width:100%; background:white; border-collapse:collapse; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
thead { background:#1a237e; color:white; }
th,td { padding:12px 16px; text-align:left; font-size:14px; }
tbody tr { border-bottom:1px solid #f0f0f0; }
tbody tr:hover { background:#f9f9f9; }
.badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
.badge-admin { background:#fff3e0; color:#e65100; }
.badge-user { background:#e8f5e9; color:#2e7d32; }
</style>
<div class="container">
    <div class="page-title">👥 All Users</div>
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
        <tbody>
        <?php while ($u = mysqli_fetch_assoc($users)): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge badge-<?= $u['role_name'] ?>"><?= ucfirst($u['role_name']) ?></span></td>
            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?>