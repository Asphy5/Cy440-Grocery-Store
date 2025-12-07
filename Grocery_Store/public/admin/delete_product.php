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

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Check csrf token
  if (!csrf_check($_POST['csrf'] ?? '')) {
    die('Invalid CSRF token.');
  }

  // Make sure the given item id is valid (>= 0)
  $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
  if ($item_id <= 0) {
    header('Location: stock.php?msg=' . urlencode('Invalid product id.'));
    exit;
  }

  // Delete the product
  try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
      DELETE FROM items 
      WHERE item_id = :item_id
    ");

    $stmt->execute([':item_id' => $item_id]);

    $pdo->commit();

    header('Location: stock.php?msg=' . urlencode('Product deleted.'));
    exit;
  } catch (PDOException $e) {
    // Rollback any transactions if there was an error
    if ($pdo->inTransaction()) $pdo->rollBack();

    // Used for debug
    // $msg = "Database error: " . $e->getMessage();

    header('Location: stock.php?msg=' . urlencode('Product deletion failed due to a database error.'));
    exit;
  }
} else {
  header('Location: stock.php?msg=' . urlencode('Product deletion failed.'));
  exit;
}




