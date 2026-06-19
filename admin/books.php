<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit();
}
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
$books = mysqli_query($conn,
    "SELECT b.*, c.name as cat FROM books b LEFT JOIN categories c ON b.category_id=c.id ORDER BY b.id DESC");
include '../includes/header.php';
?>
<style>
.container { max-width:1100px; margin:30px auto; padding:0 20px; }
.top-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; }
.add-btn { background:#e65100; color:white; padding:10px 22px; border-radius:8px; text-decoration:none; font-size:14px; font-weight:bold; }
table { width:100%; background:white; border-collapse:collapse; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
thead { background:#1a237e; color:white; }
th,td { padding:12px 16px; text-align:left; font-size:14px; }
tbody tr { border-bottom:1px solid #f0f0f0; }
tbody tr:hover { background:#f9f9f9; }
.edit-btn { background:#2196F3; color:white; padding:5px 12px; border-radius:5px; text-decoration:none; font-size:13px; margin-right:6px; }
.del-btn { background:#f44336; color:white; padding:5px 12px; border-radius:5px; text-decoration:none; font-size:13px; }
.success { background:#e8f5e9; color:#2e7d32; padding:12px; border-radius:8px; margin-bottom:16px; font-size:14px; border-left:4px solid #4CAF50; }
</style>
<div class="container">
    <div class="top-bar">
        <div class="page-title">📚 Manage Books</div>
        <a href="add_book.php" class="add-btn">+ Add Book</a>
    </div>
    <?php if ($msg === 'added')   echo "<div class='success'>✅ Book added!</div>"; ?>
    <?php if ($msg === 'updated') echo "<div class='success'>✅ Book updated!</div>"; ?>
    <?php if ($msg === 'deleted') echo "<div class='success'>✅ Book deleted!</div>"; ?>
    <table>
        <thead><tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($b = mysqli_fetch_assoc($books)): ?>
        <tr>
            <td><?= $b['id'] ?></td>
            <td><?= htmlspecialchars($b['title']) ?></td>
            <td><?= htmlspecialchars($b['author']) ?></td>
            <td><?= htmlspecialchars($b['cat'] ?? '-') ?></td>
            <td>₹<?= number_format($b['price'], 2) ?></td>
            <td><?= $b['stock'] ?></td>
            <td>
                <a href="edit_book.php?id=<?= $b['id'] ?>" class="edit-btn">✏️ Edit</a>
                <a href="delete_book.php?id=<?= $b['id'] ?>" class="del-btn"
                   onclick="return confirm('Delete this book?')">🗑️ Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?>