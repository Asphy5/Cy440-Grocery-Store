<?php
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_login();

$user = current_user();
$csrf = csrf_token();

$q = trim($_GET['q'] ?? '');
$msg = $_GET['msg'] ?? '';

// Page settings
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get products
if ($q === '') {
    // Default product display
    // Count the total products
    $stmt = $pdo->query("SELECT COUNT(*) FROM items");
    $totalProducts = $stmt->fetchColumn();

    // Prepare query to get products
    $stmt = $pdo->prepare("
        SELECT i.item_id, i.category_id, i.item_name, i.price, i.description,
        s.quantity, s.last_restock_date, c.category_name
        FROM items i
        LEFT JOIN inventory s ON i.item_id = s.item_id
        LEFT JOIN categories c ON i.category_id = c.category_id
        ORDER BY i.item_name ASC
        LIMIT :limit OFFSET :offset
    ");

    $stmt->execute([
      ':limit' => $limit,
      ':offset' => $offset
    ]);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {
    // The user has searched for something
    $like = "%$q%";

    // Count the total results
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.category_id
        WHERE i.item_name LIKE :n OR c.category_name LIKE :c
    ");

    $stmt->execute([
      ':n' => $like,
      ':c' => $like
    ]);

    $totalProducts = $stmt->fetchColumn();

    // Prepare search query
    $stmt = $pdo->prepare("
        SELECT i.item_id, i.item_name, i.price, i.description,
        s.quantity, s.last_restock_date, c.category_name
        FROM items i
        LEFT JOIN inventory s ON i.item_id = s.item_id
        LEFT JOIN categories c ON i.category_id = c.category_id
        WHERE i.item_name LIKE :n OR c.category_name LIKE :c
        LIMIT :limit OFFSET :offset
    ");

    $stmt->execute([
        ':n' => $like,
        ':c' => $like,
        ':limit' => $limit,
        ':offset' => $offset
    ]);
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

}

// Calculate total pages
$totalPages = max(1, ceil($totalProducts / $limit));

// Page URL helper
function page_url($p, $q) {
    return "stock.php?page=$p" . ($q !== '' ? "&q=" . urlencode($q) : "");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Search Products</title>
<style>
.container { max-width: 900px; margin: auto; padding: 20px; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
.status-available { color: green; font-weight: bold; }
.status-out { color: red; font-weight: bold; }
.logout { margin-bottom: 20px; }
.admin-btn { margin-left: 20px; }
.message { padding: 10px; margin-bottom: 15px; border-left: 4px solid green; background: #e0ffe0; }
.pagination a { margin: 0 5px; text-decoration: none; }
.pagination strong { margin: 0 5px; }
form.inline { display: inline; margin: 0; }
</style>
</head>
<body>
<div class="container">
    <div class="logout">
        Logged in as <strong><?= htmlspecialchars($user['employee_name']) ?></strong> | 
        <a href="logout.php">Logout</a>
        <?php if ($user['role'] === 'manager' || $user['role'] === 'stocker'): ?>
            <a class="admin-btn" href="admin/stock.php">Management Panel</a>
        <?php endif; ?>
    </div>
    <?php if ($msg): ?>
        <div class="message"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <h2>Search Products</h2>
    <form method="get" action="">
        <input type="text" name="q" placeholder="Search by Name, Category..."
               value="<?= htmlspecialchars($q) ?>">
        <button type="submit">Search</button>

        <?php if ($q !== ''): ?>
            <a href="stock.php" style="margin-left: 10px;">Clear Search</a>
        <?php endif; ?>
    </form>
    <h3>
        <?php if ($q === ''): ?>
            All products
        <?php else: ?>
            Results for: <em><?= htmlspecialchars($q) ?></em>
        <?php endif; ?>
        (<?= $totalProducts ?> found)
    </h3>
    <?php if (count($products) === 0): ?>
        <p>No products found.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Category</th>
                <th>Name</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Description</th>
                <th>Last Restock</th>
            </tr>
            <?php foreach ($products as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['category_name']) ?></td>
                <td><?= htmlspecialchars($p['item_name']) ?></td>
                <td><?= htmlspecialchars($p['price']) ?></td>
                <td><?= htmlspecialchars($p['quantity']) ?></td>
                <td><?= htmlspecialchars($p['description']) ?></td>
                <td><?= htmlspecialchars($p['last_restock_date']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?= page_url($page - 1, $q) ?>">&laquo; Prev</a>
            <?php endif; ?>

            <strong>Page <?= $page ?> of <?= $totalPages ?></strong>

            <?php if ($page < $totalPages): ?>
                <a href="<?= page_url($page + 1, $q) ?>">Next &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
