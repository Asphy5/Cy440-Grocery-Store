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

$errors = [];

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['quantity'])) {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        die('Invalid CSRF token.');
    }

    // Make sure the given item id is valid (>= 0)
    $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
    if ($item_id <= 0) {
        header('Location: stock.php?msg=' . urlencode('Invalid product id.'));
        exit;
    }

    // Sanitize the inputs
    $quantity = intval($_POST['quantity'] ?? '');
    if (!is_numeric($_POST['quantity'] ?? '')) {
        $errors[] = 'Quantity must be a number.';
    }

    // Try to commit the changes
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update the item quantity
            $stmt = $pdo->prepare("
                UPDATE inventory 
                SET quantity = quantity + :quantity 
                WHERE item_id = :item_id
            ");

            $stmt->execute([
                ':quantity' => $quantity,
                ':item_id' => $item_id
            ]);

            // Update the date
            $stmt = $pdo->prepare("
                UPDATE inventory
                SET last_restock_date = NOW() 
                WHERE item_id = :item_id
            ");

            $stmt->execute([
                ':item_id' => $item_id
            ]);

            $pdo->commit();

            header('Location: stock.php?msg=' . urlencode('Product restocked.'));
            exit;
        } catch (PDOException $e) {
            // Rollback any transactions if there was an error
            if ($pdo->inTransaction()) $pdo->rollBack();

            // Used for debug
            // $msg = "Database error: " . $e->getMessage();

            header('Location: stock.php?msg=' . urlencode('Restock failed due to a database error.'));
            exit;
        }
    }
}
?>

<!doctype html>
<html>
<head><meta charset="utf-8"><title>Restock Product</title></head>
<body>
  <h1>Restock Product</h1>
  <p><a href="stock.php">← Back to products</a></p>

  <?php if ($errors): ?>
    <div style="color:red"><ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_POST['csrf'])?>">
    <input type="hidden" name="item_id" value="<?=htmlspecialchars($_POST['item_id'])?>">

    <label>Amount to Add<br>
      <input name="quantity" value="<?=htmlspecialchars($_POST['quantity'] ?? $product['quantity'])?>" maxlength="64" style="width:100px">
    </label><br><br>

    <button type="submit">Restock</button>
  </form>
</body>
</html>
