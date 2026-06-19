<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>BookNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }

        nav {
            background: #1a237e;
            padding: 14px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .nav-brand {
            color: white;
            font-size: 22px;
            font-weight: bold;
            text-decoration: none;
        }
        .nav-links { display: flex; gap: 16px; align-items: center; }
        .nav-links a {
            color: #c5cae9;
            text-decoration: none;
            font-size: 14px;
            padding: 6px 12px;
            border-radius: 6px;
            transition: background 0.2s;
        }
        .nav-links a:hover { background: rgba(255,255,255,0.1); color: white; }
        .nav-links a.active { background: rgba(255,255,255,0.15); color: white; }
        .cart-btn {
            background: #ff6f00;
            color: white !important;
            padding: 7px 16px !important;
            border-radius: 6px;
        }
        .cart-btn:hover { background: #e65100 !important; }
        .login-btn {
            background: #3949ab;
            color: white !important;
            padding: 7px 16px !important;
            border-radius: 6px;
        }

        /* Search bar in nav */
        .nav-search {
            display: flex;
            gap: 6px;
        }
        .nav-search input {
            padding: 7px 12px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            width: 200px;
        }
        .nav-search button {
            padding: 7px 14px;
            background: #ff6f00;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }

        /* Flash messages */
        .flash-success {
            background: #e8f5e9; color: #2e7d32;
            padding: 12px 20px; text-align: center;
            font-size: 14px; border-bottom: 2px solid #4CAF50;
        }
        .flash-error {
            background: #ffebee; color: #c62828;
            padding: 12px 20px; text-align: center;
            font-size: 14px; border-bottom: 2px solid #f44336;
        }
    </style>
</head>
<body>
<nav>
    <a href="/booknest/index.php" class="nav-brand">📚 BookNest</a>

    <form class="nav-search" method="GET" action="/booknest/index.php">
        <input type="text" name="search"
               placeholder="Search books..."
               value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
        <button type="submit">Search</button>
    </form>

    <div class="nav-links">
        <a href="/booknest/index.php">Home</a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/booknest/cart.php" class="cart-btn">🛒 Cart</a>
            <a href="/booknest/orders.php">My Orders</a>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <a href="/booknest/admin/index.php">Admin Panel</a>
            <?php endif; ?>
            <a href="/booknest/auth/logout.php">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
        <?php else: ?>
            <a href="/booknest/auth/login.php" class="login-btn">Login</a>
            <a href="/booknest/auth/register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>