<?php
require 'database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Prevent cached protected pages from being shown after logout.
function send_nocache_headers() {
  // Conservative headers to prevent browser caching of authenticated pages
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Cache-Control: post-check=0, pre-check=0', false);
  header('Pragma: no-cache');
  header('Expires: 0');
}

function current_user() {
  global $pdo;
  if (empty($_SESSION['user_id'])) return null;
  static $user = null;
  if ($user === null) {
    $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = :id');
    $stmt->execute(['id'=>$_SESSION['user_id']]);
    $user = $stmt->fetch();
  }
  return $user;
}

function is_logged_in() {
  return !empty($_SESSION['user_id']);
}

function require_login() {
  send_nocache_headers();
  if (!is_logged_in()) {
    header('Location: login.php');
    exit;
  }
}

function require_admin() {
  send_nocache_headers();
  if (!is_logged_in()) { header('Location: login.php'); exit; }
  $u = current_user();
  if (!$u || ($u['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "<h3>Forbidden</h3><p>You must be an admin to access this page.</p><p><a href=\"index.php\">Back</a></p>";
    exit;
  }
}

function require_viewer_or_admin() {
  send_nocache_headers();
  $u = current_user();
  if (!$u) { header('Location: login.php'); exit; }
  // both admin and viewer allowed
}

?>
