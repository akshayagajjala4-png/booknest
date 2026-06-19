<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit();
}
$id    = intval($_GET['id']);
$error = '';
$stmt  = mysqli_prepare($conn, "SELECT * FROM books WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$book) { header("Location: books.php"); exit(); }
$cats = mysqli_query($conn, "SELECT * FROM categories");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title  = trim($_POST['title']);
    $author = trim($_POST['author']);
    $desc   = trim($_POST['description']);
    $price  = floatval($_POST['price']);
    $stock  = intval($_POST['stock']);
    $cat_id = intval($_POST['category_id']);
    $cover  = $book['cover_image'];

    if (empty($title) || empty($author) || $price <= 0) {
        $error = "Title, author and price are required.";
    } else {
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] === 0) {
            $ext     = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (!in_array($ext, $allowed)) {
                $error = "Only image files allowed.";
            } elseif ($_FILES['cover']['size'] > 3 * 1024 * 1024) {
                $error = "Image must be under 3MB.";
            } else {
                if ($cover !== 'default.jpg' && file_exists("../uploads/books/$cover")) unlink("../uploads/books/$cover");
                $cover = "book_" . time() . "." . $ext;
                move_uploaded_file($_FILES['cover']['tmp_name'], "../uploads/books/$cover");
            }
        }
        if (empty($error)) {
            $upd = mysqli_prepare($conn,
                "UPDATE books SET title=?,author=?,description=?,price=?,stock=?,cover_image=?,category_id=? WHERE id=?");
            mysqli_stmt_bind_param($upd, "sssdisii", $title, $author, $desc, $price, $stock, $cover, $cat_id, $id);
            if (mysqli_stmt_execute($upd)) {
                header("Location: books.php?msg=updated"); exit();
            } else {
                $error = "Update failed.";
            }
        }
    }
}
include '../includes/header.php';
?>
<style>
.container { max-width:600px; margin:40px auto; padding:0 20px; }
.card { background:white; border-radius:12px; padding:36px; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
.page-title { font-size:20px; font-weight:bold; color:#1a237e; margin-bottom:24px; }
label { display:block; margin-bottom:5px; font-weight:bold; font-size:13px; color:#444; }
input,select,textarea { width:100%; padding:10px 14px; margin-bottom:16px; border:1px solid #ddd; border-radius:8px; font-size:14px; }
textarea { height:100px; resize:vertical; }
.submit-btn { width:100%; padding:13px; background:#1a237e; color:white; border:none; border-radius:8px; font-size:15px; cursor:pointer; font-weight:bold; }
.error { background:#ffebee; color:#c62828; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border-left:3px solid #f44336; }
.back { display:inline-block; margin-bottom:16px; color:#1a237e; text-decoration:none; font-size:13px; }
small { color:#999; display:block; margin-top:-12px; margin-bottom:12px; font-size:12px; }
</style>
<div class="container">
    <a href="books.php" class="back">← Back</a>
    <div class="card">
        <div class="page-title">✏️ Edit Book</div>
        <?php if ($error) echo "<div class='error'>$error</div>"; ?>
        <form method="POST" enctype="multipart/form-data">
            <label>Title *</label>
            <input type="text" name="title" value="<?= htmlspecialchars($book['title']) ?>" required>
            <label>Author *</label>
            <input type="text" name="author" value="<?= htmlspecialchars($book['author']) ?>" required>
            <label>Description</label>
            <textarea name="description"><?= htmlspecialchars($book['description']) ?></textarea>
            <label>Price (₹) *</label>
            <input type="number" name="price" step="0.01" value="<?= $book['price'] ?>" required>
            <label>Stock</label>
            <input type="number" name="stock" min="0" value="<?= $book['stock'] ?>">
            <label>Category</label>
            <select name="category_id">
                <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $book['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <label>Cover Image</label>
            <?php if ($book['cover_image'] !== 'default.jpg'): ?>
                <img src="../uploads/books/<?= htmlspecialchars($book['cover_image']) ?>"
                     style="width:80px;height:100px;object-fit:cover;border-radius:6px;margin-bottom:8px;display:block;">
            <?php endif; ?>
            <input type="file" name="cover" accept="image/*">
            <small>Leave blank to keep current image</small>
            <button type="submit" class="submit-btn">Update Book</button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>