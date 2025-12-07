<?php
require_once __DIR__ . '/config.php';

// Login using username and password
function login_user(PDO $pdo, $employee_id, $password) {
  // Prepare and execute statement to fetch user data
  $stmt = $pdo->prepare("
    SELECT employee_id, first_name, last_name, pw, role 
    FROM employees
    WHERE employee_id = :employee_id LIMIT 1"
  );
  
  $stmt->execute([':employee_id' => $employee_id]);
  $user = $stmt->fetch();
  
  // Verify password
  if ($user && password_verify($password, $user['pw'])) {
    // regenerate session id
    session_regenerate_id(true);
    $_SESSION['employee_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['role'] = $user['role'];
    return true;
  } else{
    return false;
  }
}

// Send user to login if not logged in
function require_login() {
  if (empty($_SESSION['employee_name'])) {
    header('Location: /index.php');
    exit;
  }
}

// Check user's role
function require_role($role) {
  if (empty($_SESSION['role']) || $_SESSION['role'] !== $role) {
    return false;
  }
  return true;
}

// Return user's info
function current_user() {
  if (empty($_SESSION['employee_name'])) {
    return null;
  }
  return [
    'employee_name' => $_SESSION['employee_name'],
    'role' => $_SESSION['role']
  ];
}

// Logout user
function logout_user() {
  // Make sure a session exists then clear data
  session_start();
  $_SESSION = [];
  
  // Delete session cookie
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
  }
  session_destroy();
}

// Create csrf token
function csrf_token() {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

// Check csrf token
function csrf_check($token) {
  return hash_equals($_SESSION['csrf_token'] ?? '', $token ?? '');
}
