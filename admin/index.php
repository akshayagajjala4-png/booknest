<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit();
}

$total_books  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books"))['c'];
$total_users  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'];
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM orders"))['c'];
$total_revenue= mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as c FROM orders"))['c'] ?? 0;

$recent_orders = mysqli_query($conn,
    "SELECT o.id, o.total_amount, o.status, o.created_at, u.name as user_name
     FROM orders o JOIN users u ON o.user_id=u.id
     ORDER BY o.created_at DESC LIMIT 5");

include '../includes/header.php';
?>
<style>
.container { max-width:1100px; margin:30px auto; padding:0 20px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; margin-bottom:24px; }
.stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:20px; margin-bottom:30px; }
.stat-card { background:white; border-radius:12px; padding:24px; box-shadow:0 2px 8px rgba(0,0,0,0.08); text-align:center; }
.stat-icon { font-size:40px; margin-bottom:10px; }
.stat-num { font-size:32px; font-weight:bold; color:#1a237e; }
.stat-label { font-size:13px; color:#888; margin-top:4px; }
.admin-links { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:30px; }
.admin-link-btn {
    padding:12px 24px; border-radius:8px;
    text-decoration:none; font-size:14px; font-weight:bold;
    display:inline-flex; align-items:center; gap:8px;
}
.btn-blue { background:#1a237e; color:white; }
.btn-orange { background:#e65100; color:white; }
.btn-green { background:#2e7d32; color:white; }
.btn-blue:hover { background:#283593; }
.btn-orange:hover { background:#bf360c; }
.btn-green:hover { background:#1b5e20; }
.section-title { font-size:16px; font-weight:bold; color:#1a237e; margin-bottom:16px; }
table { width:100%; background:white; border-collapse:collapse; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
thead { background:#1a237e; color:white; }
th, td { padding:12px 16px; text-align:left; font-size:14px; }
tbody tr { border-bottom:1px solid #f0f0f0; }
tbody tr:hover { background:#f9f9f9; }
.badge { padding:3px 10px; border-radius:20px; font-size:11px; font-weight:bold; }
.badge-pending { background:#fff3e0; color:#e65100; }
.badge-completed { background:#e8f5e9; color:#2e7d32; }
</style>

<div class="container">
    <div class="page-title">📊 Admin Dashboard</div>

    <!-- Quick links -->
    <div class="admin-links">
        <a href="books.php" class="admin-link-btn btn-blue">📚 Manage Books</a>
        <a href="add_book.php" class="admin-link-btn btn-orange">➕ Add Book</a>
        <a href="users.php" class="admin-link-btn btn-green">👥 Manage Users</a>
        <a href="../index.php" class="admin-link-btn" style="background:#546e7a;color:white;">🏠 View Store</a>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <div class="stat-num"><?= $total_books ?></div>
            <div class="stat-label">Total Books</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-num"><?= $total_users ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-num"><?= $total_orders ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-num">₹<?= number_format($total_revenue, 0) ?></div>
            <div class="stat-label">Total Revenue</div>
        </div>
    </div>

    <!-- Recent orders -->
    <div class="section-title">Recent Orders</div>
    <table>
        <thead>
            <tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php while ($ord = mysqli_fetch_assoc($recent_orders)): ?>
        <tr>
            <td>#<?= $ord['id'] ?></td>
            <td><?= htmlspecialchars($ord['user_name']) ?></td>
            <td>₹<?= number_format($ord['total_amount'], 2) ?></td>
            <td><span class="badge badge-<?= $ord['status'] ?>"><?= ucfirst($ord['status']) ?></span></td>
            <td><?= date('d M Y', strtotime($ord['created_at'])) ?></td>
            <td>
                <?php if ($ord['status'] === 'pending'): ?>
                <a href="?complete=<?= $ord['id'] ?>" style="color:#2e7d32;font-size:13px;"
                   onclick="return confirm('Mark as completed?')">✅ Complete</a>
                <?php else: ?>
                <span style="color:#888;font-size:13px;">Done</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php
// Mark order complete
if (isset($_GET['complete'])) {
    $oid = intval($_GET['complete']);
    $upd = mysqli_prepare($conn, "UPDATE orders SET status='completed' WHERE id=?");
    mysqli_stmt_bind_param($upd, "i", $oid);
    mysqli_stmt_execute($upd);
    header("Location: index.php"); exit();
}
?>
<?php include '../includes/footer.php'; ?>