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
$success = '';

// Handle product creation form
// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
  // Check csrf token
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $errors[] = 'Invalid CSRF token.';
  } else {
    // Sanitize the inputs
    $item_name = trim($_POST['item_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? '');
    $quantity = intval($_POST['quantity'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Make sure the inputs are valid
    if ($item_name === '') $errors[] = 'Name is required.';
    if ($category === '') $errors[] = 'Category is required.';
    if ($description === '') $errors[] = 'Description is required.';
    if (strlen($item_name) > 150) $errors[] = 'Name too long (max 150).';
    if (strlen($category) > 100) $errors[] = 'Category name too long (max 100).';
    if (strlen($description) > 255) $errors[] = 'Description too long (max 255).';
    if ($price < 0) $errors[] = 'Price cannot be negative.';
    if ($quantity < 0) $errors[] = 'Quantity cannot be negative.';
    
    // Make sure price and quantity are numbers
    if (!is_numeric($_POST['price'] ?? '')) $errors[] = 'Price must be a number.';
    if (!is_numeric($_POST['quantity'] ?? '')) $errors[] = 'Quantity must be a number.';

    // Get category id
    $stmt = $pdo->prepare("
      SELECT category_id 
      FROM categories 
      WHERE category_name = :category_name
    ");

    $stmt->execute([':category_name' => $category ?? '']);
    $category_id = $stmt->fetchColumn();

    // Make sure the category exists
    if (!($category_id)) {
      $errors[] = 'Category does not exist.';
    }

    // Insert the product if there were no errors
    if (empty($errors)) {
      try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
          INSERT INTO items (item_name, category_id, price, description) 
          VALUES (:item_name, :category_id, :price, :description)
        ");

        $stmt->execute([
          ':price' => $price ?: null,
          ':item_name' => $item_name,
          ':category_id' => $category_id ?: null,
          ':description' => $description ?: null,
        ]);

        $stmt = $pdo->prepare("
          INSERT INTO inventory (item_id, quantity, last_restock_date) 
          VALUES (:item_id, :quantity, NOW())
        ");

        $stmt->execute([
          ':item_id' => $pdo->lastInsertId(),
          ':quantity' => $quantity ?: null,
        ]);

        $pdo->commit();

        // Redirect to the book list with a success message
        header('Location: stock.php?msg=' . urlencode('Product added.'));
        exit;
      } catch (PDOException $e) {
        // Rollback any transactions if there was an error
        if ($pdo->inTransaction()) $pdo->rollBack();
        
        // Used for debug
        $msg = "Database error: " . $e->getMessage();

        header('Location: stock.php?msg=' . urlencode('Product addition failed due to a database error.' . ' ' . $msg));
        exit;
      }
    }
  }
}

$csrf = csrf_token();

?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Add Product</title></head>
<body>
  <h1>Add Product</h1>
  <p><a href="stock.php">← Back to products</a></p>

  <?php if ($errors): ?>
    <div style="color:red"><ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>">
    <label>Item Name (required)<br>
      <input name="item_name" value="<?=htmlspecialchars($_POST['item_name'] ?? '')?>" maxlength="128" required style="width:400px">
    </label><br><br>

    <label>Category<br>
      <input name="category" value="<?=htmlspecialchars($_POST['category'] ?? '')?>" maxlength="64" style="width:300px">
    </label><br><br>

    <label>Price<br>
      <input name="price" value="<?=htmlspecialchars($_POST['price'] ?? '')?>" maxlength="20" style="width:200px">
    </label><br><br>

    <label>Quantity<br>
      <input name="quantity" value="<?=htmlspecialchars($_POST['quantity'] ?? '')?>" maxlength="20" style="width:200px">
    </label><br><br>

    <label>Description<br>
      <input name="description" value="<?=htmlspecialchars($_POST['description'] ?? '')?>" maxlength="255" style="width:400px;">
    </label><br><br>

    <button type="submit">Add Product</button>
  </form>
</body>
</html>
