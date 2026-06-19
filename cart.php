<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php"); exit();
}
$user_id = $_SESSION['user_id'];

// Remove item
if (isset($_GET['remove'])) {
    $del = mysqli_prepare($conn, "DELETE FROM cart WHERE id=? AND user_id=?");
    mysqli_stmt_bind_param($del, "ii", $_GET['remove'], $user_id);
    mysqli_stmt_execute($del);
    header("Location: cart.php"); exit();
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    foreach ($_POST['qty'] as $cart_id => $qty) {
        $qty = intval($qty);
        if ($qty < 1) $qty = 1;
        $upd = mysqli_prepare($conn, "UPDATE cart SET quantity=? WHERE id=? AND user_id=?");
        mysqli_stmt_bind_param($upd, "iii", $qty, $cart_id, $user_id);
        mysqli_stmt_execute($upd);
    }
    header("Location: cart.php"); exit();
}

// Fetch cart items
$stmt = mysqli_prepare($conn,
    "SELECT c.id as cart_id, c.quantity, b.id as book_id, b.title, b.author, b.price, b.stock, b.cover_image
     FROM cart c JOIN books b ON c.book_id=b.id
     WHERE c.user_id=?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);

$total = 0;
$cart_rows = [];
while ($row = mysqli_fetch_assoc($items)) {
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $total += $row['subtotal'];
    $cart_rows[] = $row;
}

include 'includes/header.php';
?>
<style>
.container { max-width:900px; margin:40px auto; padding:0 20px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; margin-bottom:24px; }
.cart-table { width:100%; background:white; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08); border-collapse:collapse; }
.cart-table th { background:#1a237e; color:white; padding:14px 16px; text-align:left; font-size:14px; }
.cart-table td { padding:14px 16px; border-bottom:1px solid #f0f0f0; font-size:14px; }
.cart-table tbody tr:last-child td { border-bottom:none; }
.book-thumb { width:50px; height:60px; object-fit:cover; border-radius:4px; background:#e8eaf6; display:inline-flex; align-items:center; justify-content:center; font-size:24px; }
.qty-input { width:60px; padding:6px; border:1px solid #ddd; border-radius:6px; text-align:center; font-size:14px; }
.remove-link { color:#f44336; text-decoration:none; font-size:13px; }
.remove-link:hover { text-decoration:underline; }
.cart-footer { background:white; border-radius:12px; padding:24px; margin-top:20px; box-shadow:0 2px 8px rgba(0,0,0,0.08); display:flex; justify-content:space-between; align-items:center; }
.total-amt { font-size:22px; font-weight:bold; color:#1a237e; }
.action-btns { display:flex; gap:12px; }
.update-btn { padding:11px 22px; background:#3949ab; color:white; border:none; border-radius:8px; cursor:pointer; font-size:14px; }
.checkout-btn { padding:11px 22px; background:#e65100; color:white; border:none; border-radius:8px; cursor:pointer; font-size:14px; font-weight:bold; text-decoration:none; display:inline-block; }
.empty-cart { text-align:center; padding:60px; background:white; border-radius:12px; color:#888; }
</style>

<div class="container">
    <div class="page-title">🛒 My Cart</div>

    <?php if (empty($cart_rows)): ?>
        <div class="empty-cart">
            <div style="font-size:60px;margin-bottom:16px;">🛒</div>
            <p style="font-size:18px;margin-bottom:16px;">Your cart is empty!</p>
            <a href="index.php" style="color:#1a237e;font-size:14px;">← Browse Books</a>
        </div>
    <?php else: ?>
    <form method="POST">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Title</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Remove</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cart_rows as $item): ?>
            <tr>
                <td>
                    <?php if ($item['cover_image'] !== 'default.jpg' && file_exists("uploads/books/".$item['cover_image'])): ?>
                        <img src="uploads/books/<?= htmlspecialchars($item['cover_image']) ?>" class="book-thumb">
                    <?php else: ?>
                        <div class="book-thumb">📖</div>
                    <?php endif; ?>
                </td>
                <td>
                    <strong><?= htmlspecialchars($item['title']) ?></strong><br>
                    <small style="color:#888;">by <?= htmlspecialchars($item['author']) ?></small>
                </td>
                <td>₹<?= number_format($item['price'], 2) ?></td>
                <td>
                    <input type="number" name="qty[<?= $item['cart_id'] ?>]"
                           value="<?= $item['quantity'] ?>"
                           min="1" max="<?= $item['stock'] ?>"
                           class="qty-input">
                </td>
                <td><strong>₹<?= number_format($item['subtotal'], 2) ?></strong></td>
                <td>
                    <a href="cart.php?remove=<?= $item['cart_id'] ?>"
                       class="remove-link"
                       onclick="return confirm('Remove this item?')">✕ Remove</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-footer">
            <div class="total-amt">Total: ₹<?= number_format($total, 2) ?></div>
            <div class="action-btns">
                <button type="submit" name="update" class="update-btn">🔄 Update Cart</button>
                <a href="checkout.php" class="checkout-btn">Checkout →</a>
            </div>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>