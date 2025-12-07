<?php
require_once __DIR__ . '/../../src/config.php';
require_once __DIR__ . '/../../src/auth.php';

// Only allow managers to add employees
require_login();
if (!(require_role('manager'))) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

$errors = [];
$csrf = csrf_token(); 

// Registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Only accept POST requests
  // Check the csrf token
  if (!csrf_check($_POST['csrf'] ?? '')) {
    die('Invalid CSRF token.');
  }

  // Sanitize the inputs
  // Make sure the inputs aren't null
  $first_name = trim($_POST['first_name'] ?? '');
  $last_name = trim($_POST['last_name'] ?? '');
  $job_title = trim($_POST['job_title'] ?? '');
  $role = trim($_POST['role'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $pw = $_POST['pw'] ?? '';
  $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

  // Make sure the lengths are valid
  if (strlen($first_name) < 1 || strlen($last_name) < 1) {
      $errors[] = "First and last name are required.";
  } 
  if (strlen($pw) < 8 || !$email) {
      $errors[] = "Valid email and password (>=8 chars) required.";
  } 
  if (strlen($job_title) < 1) {
      $errors[] = "Job title is required.";
  } 
  if (strlen($role) < 1) {
      $errors[] = "Role is required.";
  } 

  // Make sure password has complexity
  if (!preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
      $errors[] = "Password must contain at least one uppercase letter, one lowercase letter, and one number.";
  }

  // Make sure the email is unique
  $stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM employees 
    WHERE email = :e"
  );

  $stmt->execute([':e'=>$email]);
  if ($stmt->fetchColumn() > 0) {
      $errors[] = "Email already exists.";
  }

  if (empty($errors)) {
    try {
      $pdo->beginTransaction();

      // Hash the password
      $hash = password_hash($pw, PASSWORD_DEFAULT);

      // Insert user into the database
      $stmt = $pdo->prepare("
        INSERT INTO employees (first_name, last_name, job_title, role, pw, email, phone) 
        VALUES (:first_name, :last_name, :job_title, :role, :pw, :email, :phone)"
      );
      $stmt->execute([
          ':first_name' => $first_name,
          ':last_name' => $last_name,
          ':job_title' => $job_title,
          ':role' => $role,
          ':pw' => $hash,
          ':email' => $email,
          ':phone' => $phone
      ]);

      $pdo->commit();

      // Send user back to the stock management page
      header('Location: stock.php?msg=' . urlencode('Employee added'));
      exit;
    } catch (PDOException $e) {
      // Rollback any transactions if there was an error
      if ($pdo->inTransaction()) $pdo->rollBack();

      // Used for debug
      // $msg = "Database error: " . $e->getMessage();

      $errors[] = "Registration failed due to a database error.";
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Employee</title>
</head>
<body>
<h1>Add Employee</h1>

<?php if ($errors): ?>
  <div style="color:red"><ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form method="POST" action="">
  <label>First Name <br>
    <input name="first_name" value="<?=htmlspecialchars($_POST['first_name'] ?? '')?>" maxlength="50" required style="width:200px">
  </label> <br> <br>

  <label>Last Name <br>
    <input name="last_name" value="<?=htmlspecialchars($_POST['last_name'] ?? '')?>" maxlength="50" required style="width:200px">
  </label> <br> <br>

  <label>Job Title <br>
    <input name="job_title" value="<?=htmlspecialchars($_POST['job_title'] ?? '')?>" maxlength="50" required style="width:200px">
  </label> <br> <br>

  <label>Role <br>
  <select name="role" required style="width:200px">
    <option value="">-- Select Role --</option>
    <option value="manager" <?= (($_POST['role'] ?? '') === 'manager') ? 'selected' : '' ?>>Manager</option>
    <option value="stocker" <?= (($_POST['role'] ?? '') === 'stocker') ? 'selected' : '' ?>>Stocker</option>
    <option value="cashier" <?= (($_POST['role'] ?? '') === 'cashier') ? 'selected' : '' ?>>Cashier</option>
  </select>
  </label>
  <br><br>

  <label>Phone <br>
    <input name="phone" value="<?=htmlspecialchars($_POST['phone'] ?? '')?>" maxlength="20" required style="width:200px">
  </label> <br> <br>

  <label>Email <br>
    <input type="email" name="email" value="<?=htmlspecialchars($_POST['email'] ?? '')?>" maxlength="100" required style="width:200px">
  </label> <br> <br>

  <label>Password <br>
    <input type="password" name="pw" required minlength="8" maxlength="255" style="width:200px">
  </label> <br> <br>

  <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
  <button type="submit">Add Employee</button>
</form>
</body>
</html>

