<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php"); exit();
}
$user_id = $_SESSION['user_id'];
$success = isset($_GET['success']) ? "Order placed successfully!" : '';

$stmt = mysqli_prepare($conn,
    "SELECT o.*, COUNT(oi.id) as item_count
     FROM orders o
     LEFT JOIN order_items oi ON o.id=oi.order_id
     WHERE o.user_id=?
     GROUP BY o.id
     ORDER BY o.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

include 'includes/header.php';
?>
<style>
.container { max-width:900px; margin:40px auto; padding:0 20px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; margin-bottom:24px; }
.order-card { background:white; border-radius:12px; padding:24px; box-shadow:0 2px 8px rgba(0,0,0,0.08); margin-bottom:16px; }
.order-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px; }
.order-id { font-size:16px; font-weight:bold; color:#1a237e; }
.order-date { font-size:13px; color:#888; }
.order-total { font-size:18px; font-weight:bold; color:#e65100; }
.status-badge { padding:4px 12px; border-radius:20px; font-size:12px; font-weight:bold; }
.status-pending { background:#fff3e0; color:#e65100; }
.status-completed { background:#e8f5e9; color:#2e7d32; }
.items-table { width:100%; border-collapse:collapse; margin-top:12px; }
.items-table td, .items-table th { padding:8px 10px; font-size:13px; border-bottom:1px solid #f5f5f5; }
.items-table th { color:#888; font-weight:normal; background:#fafafa; }
.success { background:#e8f5e9; color:#2e7d32; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:14px; border-left:4px solid #4CAF50; }
.empty { text-align:center; padding:60px; background:white; border-radius:12px; color:#888; }
</style>

<div class="container">
    <div class="page-title">📦 My Orders</div>
    <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>

    <?php if (mysqli_num_rows($orders) === 0): ?>
        <div class="empty">
            <div style="font-size:60px;margin-bottom:16px;">📭</div>
            <p style="font-size:18px;margin-bottom:16px;">No orders yet!</p>
            <a href="index.php" style="color:#1a237e;">← Browse Books</a>
        </div>
    <?php else: ?>
        <?php while ($order = mysqli_fetch_assoc($orders)): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <div class="order-id">Order #<?= $order['id'] ?></div>
                    <div class="order-date"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                </div>
                <div style="display:flex;gap:12px;align-items:center;">
                    <span class="status-badge status-<?= $order['status'] ?>">
                        <?= ucfirst($order['status']) ?>
                    </span>
                    <div class="order-total">₹<?= number_format($order['total_amount'], 2) ?></div>
                </div>
            </div>

            <?php
            $items_stmt = mysqli_prepare($conn,
                "SELECT oi.quantity, oi.price, b.title
                 FROM order_items oi JOIN books b ON oi.book_id=b.id
                 WHERE oi.order_id=?");
            mysqli_stmt_bind_param($items_stmt, "i", $order['id']);
            mysqli_stmt_execute($items_stmt);
            $order_items = mysqli_stmt_get_result($items_stmt);
            ?>
            <table class="items-table">
                <thead>
                    <tr><th>Book</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
                </thead>
                <tbody>
                <?php while ($oi = mysqli_fetch_assoc($order_items)): ?>
                <tr>
                    <td><?= htmlspecialchars($oi['title']) ?></td>
                    <td><?= $oi['quantity'] ?></td>
                    <td>₹<?= number_format($oi['price'], 2) ?></td>
                    <td>₹<?= number_format($oi['price'] * $oi['quantity'], 2) ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>