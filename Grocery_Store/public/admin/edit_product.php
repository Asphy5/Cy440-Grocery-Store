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

// Handle the edit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Make sure the given item id is valid (>= 0)
  $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
  if ($item_id <= 0) {
    header('Location: stock.php?msg=' . urlencode('Invalid product id.'));
    exit;
  }

  // Check csrf token
  if (!csrf_check($_POST['csrf'] ?? '')) {
    die('Invalid CSRF token.');
  }

  // Sanitize the inputs
  $item_name = trim($_POST['item_name'] ?? '');
  $quantity = intval($_POST['quantity'] ?? '');
  $price = floatval($_POST['price'] ?? '');
  $description = trim($_POST['description'] ?? '');

  if ($item_name === '') $errors[] = 'Name is required.';
  if (strlen($item_name) > 128) $errors[] = 'Name too long (max 128).';
  if (!is_numeric($_POST['price'] ?? '')) $errors[] = 'Price must be a number.';
  if (!is_numeric($_POST['quantity'] ?? '')) $errors[] = 'Quantity must be a number.';
  if ($description === '') $errors[] = 'Description is required.';
  if (strlen($description) > 255) $errors[] = 'Description too long (max 255).';
  
  // Try to commit the changes
  if (empty($errors)) {
    try {
      $pdo->beginTransaction();

      // Get category id
      $stmt = $pdo->prepare("
        SELECT category_id 
        FROM categories 
        WHERE category_name = :category_name
      ");

      $stmt->execute([':category_name' => $_POST['category_name'] ?? '']);
      $category_id = $stmt->fetchColumn();

      // Prepare the item update
      $stmt = $pdo->prepare("
        UPDATE items 
        SET item_name = :item_name, price = :price, category_id = :category_id, description = :description
        WHERE item_id = :item_id
      ");

      $stmt->execute([
        ':price' => $price ?: null,
        ':item_name' => $item_name,
        ':category_id' => $category_id ?: null,
        ':description' => $description ?: null,
        ':item_id' => $item_id,
      ]);
      
      // Prepare the inventory update
      $stmt = $pdo->prepare("
        UPDATE inventory 
        SET quantity = :quantity
        WHERE item_id = :item_id
      ");

      $stmt->execute([
        ':quantity' => $quantity ?: null,
        ':item_id' => $item_id,
      ]);

      $pdo->commit();

      header('Location: stock.php?msg=' . urlencode('Product updated.'));
      exit;
    } catch (PDOException $e) {
      // Rollback any transactions if there was an error
      if ($pdo->inTransaction()) $pdo->rollBack();
      
      // Used for debug
      // $msg = "Database error: " . $e->getMessage();

      header('Location: stock.php?msg=' . urlencode('Product edit failed due to a database error.'));
      exit;
    }
  }
}
?>

<!doctype html>
<html>
<head><meta charset="utf-8"><title>Edit Product</title></head>
<body>
  <h1>Edit Product</h1>
  <p><a href="stock.php">← Back to products</a></p>

  <?php if ($errors): ?>
    <div style="color:red"><ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_POST['csrf'])?>">
    <input type="hidden" name="item_id" value="<?=htmlspecialchars($_POST['item_id'])?>">

    <label>Item Name<br>
      <input name="item_name" value="<?=htmlspecialchars($_POST['item_name'] ?? $product['item_name'])?>" maxlength="128" required style="width:400px">
    </label><br><br>

    <label>Category Name<br>
      <input name="category_name" value="<?=htmlspecialchars($_POST['category_name'] ?? $product['category_name'])?>" maxlength="128" required style="width:400px">
    </label><br><br>

    <label>Quantity<br>
      <input name="quantity" value="<?=htmlspecialchars($_POST['quantity'] ?? $product['quantity'])?>" maxlength="64" style="width:300px">
    </label><br><br>

    <label>Price<br>
      <input name="price" value="<?=htmlspecialchars($_POST['price'] ?? $product['price'])?>" maxlength="20" style="width:200px">
    </label><br><br>

    <label>Description<br>
      <input name="description" value="<?=htmlspecialchars($_POST['description'] ?? $product['description'])?>" maxlength="255" style="width:400px;">
    </label><br><br>

    <button type="submit">Save changes</button>
  </form>
</body>
</html>
