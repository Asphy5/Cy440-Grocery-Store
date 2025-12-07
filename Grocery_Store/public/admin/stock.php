<?php
require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/auth.php';

// Only allow managers and stockers to access stock management
require_login();
if (!(require_role('manager') || require_role('stocker'))) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

$csrf = csrf_token();
$msg = $_GET['msg'] ?? '';
$q = trim($_GET['q'] ?? '');
$user = current_user();

// Page settings
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Default Product Display
if ($q === '') {
  // Calculate total products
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

// Page URL Helper
function page_url($p, $q) {
    return "stock.php?page=$p" . ($q !== '' ? "&q=" . urlencode($q) : "");
}
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin — Stock</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 1100px; margin: auto; padding: 20px; }
    table { border-collapse: collapse; width: 100%; margin-top: 15px; }
    th, td { padding: 8px; border: 1px solid #ddd; text-align: left; }
    .top { margin-bottom: 12px; }
    .pagination a { margin: 0 6px; text-decoration: none; }
    .pagination strong { margin: 0 6px; }
  </style>
</head>
<body>
  <h1>Admin — Stock</h1>
  <p class="top">
    <a href="../stock.php">Return</a> |
    <a href="add_product.php">Add New Product</a> |
    <?php if ($user['role'] === 'manager'): ?>
      <a href="add_employee.php">Add New Employee</a> |
    <?php endif; ?>
    <a href="../logout.php">Logout</a>
  </p>
  <?php if ($msg): ?>
    <div style="color:green; margin-bottom:10px;"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>
  <form method="get" action="stock.php" style="margin-bottom: 10px;">
    <input type="text" name="q" placeholder="Search by Name, Category..."
           value="<?= htmlspecialchars($q) ?>" style="width:260px;">
    <button type="submit">Search</button>
    <?php if ($q !== ''): ?>
      <a href="stock.php" style="margin-left:10px;">Clear</a>
    <?php endif; ?>
  </form>
  <h3>
    <?= $q === '' ? "All Products" : "Search Results for: <em>" . htmlspecialchars($q) . "</em>" ?>
    (<?= $totalProducts ?> found)
  </h3>
  <table>
    <thead>
      <tr>
        <th>Category</th>
        <th>Name</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Description</th>
        <th>Last Restock</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (count($products) === 0): ?>
        <tr><td colspan="7">No products found.</td></tr>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['category_name']) ?></td>
            <td><?= htmlspecialchars($p['item_name']) ?></td>
            <td><?= htmlspecialchars($p['price']) ?></td>
            <td><?= htmlspecialchars($p['quantity']) ?></td>
            <td><?= htmlspecialchars($p['description']) ?></td>
            <td><?= htmlspecialchars($p['last_restock_date']) ?></td>
            <td>
              <form action="restock.php" method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="item_id" value="<?= htmlspecialchars($p['item_id']) ?>">
                <button type="submit" style="background:none;border:none;color:blue;cursor:pointer;padding:0;text-decoration:underline;">
                    Restock
                </button>
              </form>
              |
              <form action="edit_product.php" method="post" style="display:inline;">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="item_id" value="<?= htmlspecialchars($p['item_id']) ?>">
                <button type="submit" style="background:none;border:none;color:blue;padding:0;cursor:pointer;text-decoration:underline;">
                    Edit
                </button>
              </form>
              |
              <form action="delete_product.php" method="post" style="display:inline"
                    onsubmit="return confirm('Delete this product?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="item_id" value="<?= htmlspecialchars($p['item_id']) ?>">
                <button type="submit" style="background:none;border:none;color:#c00;cursor:pointer;padding:0;">
                    Delete
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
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
</body>
</html>
