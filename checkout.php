<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php"); exit();
}
$user_id = $_SESSION['user_id'];

// Fetch cart
$stmt = mysqli_prepare($conn,
    "SELECT c.quantity, b.id as book_id, b.title, b.price, b.stock
     FROM cart c JOIN books b ON c.book_id=b.id WHERE c.user_id=?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);
$cart  = [];
$total = 0;
while ($row = mysqli_fetch_assoc($items)) {
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $total += $row['subtotal'];
    $cart[] = $row;
}

if (empty($cart)) { header("Location: cart.php"); exit(); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate stock
    $stock_ok = true;
    foreach ($cart as $item) {
        if ($item['quantity'] > $item['stock']) {
            $error = "'{$item['title']}' only has {$item['stock']} in stock.";
            $stock_ok = false; break;
        }
    }

    if ($stock_ok) {
        // Create order
        $ord = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_amount) VALUES (?,?)");
        mysqli_stmt_bind_param($ord, "id", $user_id, $total);
        mysqli_stmt_execute($ord);
        $order_id = mysqli_insert_id($conn);

        foreach ($cart as $item) {
            // Insert order item
            $oi = mysqli_prepare($conn, "INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($oi, "iiid", $order_id, $item['book_id'], $item['quantity'], $item['price']);
            mysqli_stmt_execute($oi);

            // Reduce stock
            $st = mysqli_prepare($conn, "UPDATE books SET stock=stock-? WHERE id=?");
            mysqli_stmt_bind_param($st, "ii", $item['quantity'], $item['book_id']);
            mysqli_stmt_execute($st);
        }

        // Clear cart
        $clr = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id=?");
        mysqli_stmt_bind_param($clr, "i", $user_id);
        mysqli_stmt_execute($clr);

        header("Location: orders.php?success=ordered");
        exit();
    }
}

include 'includes/header.php';
?>
<style>
.container { max-width:700px; margin:40px auto; padding:0 20px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; margin-bottom:24px; }
.order-card { background:white; border-radius:12px; padding:30px; box-shadow:0 2px 8px rgba(0,0,0,0.08); margin-bottom:20px; }
.order-card h3 { color:#1a237e; margin-bottom:16px; font-size:16px; }
table { width:100%; border-collapse:collapse; }
td, th { padding:10px 12px; text-align:left; font-size:14px; border-bottom:1px solid #f0f0f0; }
th { color:#888; font-weight:normal; }
.total-row td { font-weight:bold; font-size:16px; color:#1a237e; border-top:2px solid #e8eaf6; }
.place-btn { width:100%; padding:14px; background:#e65100; color:white; border:none; border-radius:8px; font-size:16px; font-weight:bold; cursor:pointer; }
.place-btn:hover { background:#bf360c; }
.error { background:#ffebee; color:#c62828; padding:12px 16px; border-radius:8px; margin-bottom:16px; font-size:14px; border-left:4px solid #f44336; }
</style>

<div class="container">
    <div class="page-title">📦 Checkout</div>
    <?php if ($error) echo "<div class='error'>⚠️ $error</div>"; ?>

    <div class="order-card">
        <h3>Order Summary</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cart as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['title']) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td>₹<?= number_format($item['price'], 2) ?></td>
                <td>₹<?= number_format($item['subtotal'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="3">Total</td>
                <td>₹<?= number_format($total, 2) ?></td>
            </tr>
            </tbody>
        </table>
    </div>

    <div class="order-card">
        <h3>Shipping Info</h3>
        <p style="color:#888;font-size:13px;">Order will be delivered to your registered address.</p>
        <p style="margin-top:8px;font-size:14px;"><strong>Name:</strong> <?= htmlspecialchars($_SESSION['user_name']) ?></p>
    </div>

    <form method="POST">
        <button type="submit" class="place-btn">✅ Place Order</button>
    </form>
</div>
<?php include 'includes/footer.php'; ?>