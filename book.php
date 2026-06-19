<?php
session_start();
require_once 'config/db.php';

$id = intval($_GET['id']);
$stmt = mysqli_prepare($conn, "SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id=c.id WHERE b.id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$book) { header("Location: index.php"); exit(); }

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: auth/login.php"); exit();
    }
    $qty = intval($_POST['quantity']);
    if ($qty < 1) $qty = 1;

    // Check if already in cart
    $chk = mysqli_prepare($conn, "SELECT id, quantity FROM cart WHERE user_id=? AND book_id=?");
    mysqli_stmt_bind_param($chk, "ii", $_SESSION['user_id'], $id);
    mysqli_stmt_execute($chk);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

    if ($existing) {
        $new_qty = $existing['quantity'] + $qty;
        $upd = mysqli_prepare($conn, "UPDATE cart SET quantity=? WHERE id=?");
        mysqli_stmt_bind_param($upd, "ii", $new_qty, $existing['id']);
        mysqli_stmt_execute($upd);
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO cart (user_id, book_id, quantity) VALUES (?,?,?)");
        mysqli_stmt_bind_param($ins, "iii", $_SESSION['user_id'], $id, $qty);
        mysqli_stmt_execute($ins);
    }
    header("Location: book.php?id=$id&success=added");
    exit();
}

if (isset($_GET['success'])) $success = "Book added to cart!";

include 'includes/header.php';
?>
<style>
.container { max-width:1000px; margin:40px auto; padding:0 20px; }
.book-detail { display:flex; gap:40px; background:white; border-radius:12px; padding:40px; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
.book-cover-big { width:250px; min-width:250px; height:350px; background:#e8eaf6; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:80px; overflow:hidden; }
.book-cover-big img { width:100%; height:100%; object-fit:cover; border-radius:10px; }
.book-info { flex:1; }
.book-title-big { font-size:26px; font-weight:bold; color:#1a237e; margin-bottom:8px; }
.book-author-big { font-size:15px; color:#666; margin-bottom:12px; }
.book-cat-badge { display:inline-block; background:#e8eaf6; color:#3949ab; padding:4px 12px; border-radius:20px; font-size:13px; margin-bottom:16px; }
.book-desc { font-size:14px; color:#555; line-height:1.8; margin-bottom:20px; }
.book-price-big { font-size:32px; font-weight:bold; color:#e65100; margin-bottom:8px; }
.stock-info { font-size:13px; margin-bottom:20px; }
.in-stock { color:#2e7d32; }
.out-stock { color:#c62828; }
.add-form { display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
.qty-input { width:70px; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:15px; text-align:center; }
.add-btn { padding:12px 28px; background:#e65100; color:white; border:none; border-radius:8px; font-size:15px; cursor:pointer; font-weight:bold; }
.add-btn:hover { background:#bf360c; }
.add-btn:disabled { background:#ccc; cursor:not-allowed; }
.success { background:#e8f5e9; color:#2e7d32; padding:12px 16px; border-radius:8px; margin-bottom:16px; font-size:14px; border-left:4px solid #4CAF50; }
.back-link { display:inline-block; margin-bottom:20px; color:#1a237e; text-decoration:none; font-size:14px; }
</style>

<div class="container">
    <a href="index.php" class="back-link">← Back to Books</a>
    <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>
    <div class="book-detail">
        <div class="book-cover-big">
            <?php if ($book['cover_image'] !== 'default.jpg' && file_exists("uploads/books/".$book['cover_image'])): ?>
                <img src="uploads/books/<?= htmlspecialchars($book['cover_image']) ?>" alt="cover">
            <?php else: ?>
                📖
            <?php endif; ?>
        </div>
        <div class="book-info">
            <div class="book-title-big"><?= htmlspecialchars($book['title']) ?></div>
            <div class="book-author-big">by <?= htmlspecialchars($book['author']) ?></div>
            <div class="book-cat-badge"><?= htmlspecialchars($book['category_name'] ?? 'General') ?></div>
            <div class="book-desc"><?= nl2br(htmlspecialchars($book['description'])) ?></div>
            <div class="book-price-big">₹<?= number_format($book['price'], 2) ?></div>
            <div class="stock-info">
                <?php if ($book['stock'] > 0): ?>
                    <span class="in-stock">✅ In Stock (<?= $book['stock'] ?> available)</span>
                <?php else: ?>
                    <span class="out-stock">❌ Out of Stock</span>
                <?php endif; ?>
            </div>
            <form method="POST" class="add-form">
                <input type="number" name="quantity" value="1" min="1" max="<?= $book['stock'] ?>" class="qty-input">
                <button type="submit" name="add_cart" class="add-btn" <?= $book['stock'] == 0 ? 'disabled' : '' ?>>
                    🛒 Add to Cart
                </button>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>