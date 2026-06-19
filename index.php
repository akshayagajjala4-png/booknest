<?php
session_start();
require_once __DIR__ . '/config/db.php';

$search   = isset($_GET['search'])   ? trim($_GET['search'])   : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Pagination
$per_page    = 8;
$page        = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset      = ($page - 1) * $per_page;

// Build query with search + filter
$where = "WHERE 1=1";
$params = [];
$types  = "";

if ($search !== '') {
    $where   .= " AND (b.title LIKE ? OR b.author LIKE ?)";
    $like     = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types   .= "ss";
}
if ($category > 0) {
    $where   .= " AND b.category_id = ?";
    $params[] = $category;
    $types   .= "i";
}

// Count total
$count_sql  = "SELECT COUNT(*) as total FROM books b $where";
$count_stmt = mysqli_prepare($conn, $count_sql);
if ($types) mysqli_stmt_bind_param($count_stmt, $types, ...$params);
mysqli_stmt_execute($count_stmt);
$total_rows = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt))['total'];
$total_pages = ceil($total_rows / $per_page);

// Fetch books
$sql  = "SELECT b.*, c.name as category_name
         FROM books b
         LEFT JOIN categories c ON b.category_id = c.id
         $where ORDER BY b.created_at DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
$params[] = $per_page;
$params[] = $offset;
$types   .= "ii";
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$books = mysqli_stmt_get_result($stmt);

// Fetch categories for filter
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

include 'includes/header.php';
?>

<style>
.container { max-width:1200px; margin:30px auto; padding:0 20px; }
.page-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px; }
.page-title { font-size:22px; font-weight:bold; color:#1a237e; }

/* Filter bar */
.filters { display:flex; gap:10px; flex-wrap:wrap; }
.filters a {
    padding:7px 16px; border-radius:20px;
    font-size:13px; text-decoration:none;
    background:#e8eaf6; color:#3949ab;
    border:1px solid #c5cae9;
}
.filters a.active, .filters a:hover {
    background:#1a237e; color:white; border-color:#1a237e;
}

/* Books grid */
.books-grid {
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap:24px;
    margin-top:24px;
}
.book-card {
    background:white;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 2px 8px rgba(0,0,0,0.08);
    transition:transform 0.2s, box-shadow 0.2s;
    text-decoration:none;
    color:inherit;
    display:block;
}
.book-card:hover { transform:translateY(-4px); box-shadow:0 6px 16px rgba(0,0,0,0.12); }
.book-cover {
    width:100%; height:200px;
    object-fit:cover;
    background:#e8eaf6;
    display:flex; align-items:center; justify-content:center;
    font-size:60px;
}
.book-cover img { width:100%; height:200px; object-fit:cover; }
.book-info { padding:16px; }
.book-title { font-size:15px; font-weight:bold; color:#1a237e; margin-bottom:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.book-author { font-size:12px; color:#888; margin-bottom:8px; }
.book-category { display:inline-block; background:#e8eaf6; color:#3949ab; padding:2px 8px; border-radius:10px; font-size:11px; margin-bottom:10px; }
.book-price { font-size:18px; font-weight:bold; color:#e65100; }
.book-stock { font-size:11px; color:#888; margin-top:2px; }

/* Pagination */
.pagination { display:flex; gap:8px; justify-content:center; margin-top:30px; }
.pagination a, .pagination span {
    padding:8px 14px; border-radius:6px;
    font-size:14px; text-decoration:none;
    background:white; color:#1a237e;
    border:1px solid #c5cae9;
}
.pagination a:hover { background:#1a237e; color:white; }
.pagination .current { background:#1a237e; color:white; }

.no-results { text-align:center; padding:60px; color:#888; font-size:16px; }
</style>

<div class="container">
    <div class="page-top">
        <div class="page-title">
            <?php if ($search): ?>
                Search results for "<?= htmlspecialchars($search) ?>"
            <?php else: ?>
                All Books
            <?php endif; ?>
            <small style="font-size:13px;color:#888;font-weight:normal;margin-left:8px;">(<?= $total_rows ?> books)</small>
        </div>
    </div>

    <!-- Category filters -->
    <div class="filters">
        <a href="index.php" class="<?= $category === 0 && !$search ? 'active' : '' ?>">All</a>
        <?php
        mysqli_data_seek($categories, 0);
        while ($cat = mysqli_fetch_assoc($categories)):
        ?>
            <a href="index.php?category=<?= $cat['id'] ?>"
               class="<?= $category === intval($cat['id']) ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endwhile; ?>
    </div>

    <!-- Books grid -->
    <?php if (mysqli_num_rows($books) === 0): ?>
        <div class="no-results">📭 No books found. Try a different search.</div>
    <?php else: ?>
    <div class="books-grid">
        <?php while ($book = mysqli_fetch_assoc($books)): ?>
        <a href="book.php?id=<?= $book['id'] ?>" class="book-card">
            <div class="book-cover">
                <?php if ($book['cover_image'] !== 'default.jpg' && file_exists("uploads/books/" . $book['cover_image'])): ?>
                    <img src="uploads/books/<?= htmlspecialchars($book['cover_image']) ?>" alt="cover">
                <?php else: ?>
                    📖
                <?php endif; ?>
            </div>
            <div class="book-info">
                <div class="book-title"><?= htmlspecialchars($book['title']) ?></div>
                <div class="book-author">by <?= htmlspecialchars($book['author']) ?></div>
                <div class="book-category"><?= htmlspecialchars($book['category_name'] ?? 'General') ?></div>
                <div class="book-price">₹<?= number_format($book['price'], 2) ?></div>
                <div class="book-stock"><?= $book['stock'] > 0 ? "In stock ({$book['stock']})" : "Out of stock" ?></div>
            </div>
        </a>
        <?php endwhile; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>">← Prev</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <?php if ($i == $page): ?>
                <span class="current"><?= $i ?></span>
            <?php else: ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>