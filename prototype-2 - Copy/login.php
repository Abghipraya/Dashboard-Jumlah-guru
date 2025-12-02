<?php require 'database.php'; if (session_status()===PHP_SESSION_NONE) session_start();
$error = '';
// if already logged in, redirect
if (!empty($_SESSION['user_id'])) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  if ($username === '' || $password === '') {
    $error = 'Please provide username and password.';
  } else {
    $stmt = $pdo->prepare('SELECT id, username, password_hash, role, banned_until FROM users WHERE username = :u LIMIT 1');
    $stmt->execute(['u'=>$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
      // check if user is banned
      if (!empty($user['banned_until'])) {
        $now = new DateTimeImmutable();
        $banned_until = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $user['banned_until']);
        if ($banned_until && $banned_until > $now) {
          $error = 'Account is banned until ' . $banned_until->format('Y-m-d H:i:s');
        }
      }
      if ($error === '') {
        $_SESSION['user_id'] = $user['id'];
        // log login success
        require_once 'audit.php';
        log_audit($pdo, $user['id'], 'login', 'users', $user['id'], 'User logged in');
        // redirect to index
        header('Location: index.php');
        exit;
      }
    } else {
      $error = 'Invalid credentials';
    }
  }
}

$usersExist = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-5">
  <div class="card mx-auto" style="max-width:480px">
    <div class="card-body">
      <h3 class="card-title mb-3">Sign in</h3>
      <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
      <?php if (isset($_GET['registered']) && $_GET['registered'] == '1'): ?>
        <div class="alert alert-success">Account created. Please sign in to continue.</div>
      <?php endif; ?>
      <?php if (!$usersExist): ?>
        <div class="alert alert-warning">No users found. <a href="create_admin.php">Create an admin account</a>.</div>
      <?php endif; ?>
      <p class="mt-2">Don't have an account? <a href="register.php">Register as a viewer</a></p>
      <form method="post">
        <div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Password</label><input name="password" type="password" class="form-control" required></div>
        <div class="d-flex justify-content-between align-items-center">
          <button class="btn btn-primary">Sign in</button>
          <a href="index.php" class="btn btn-link">Back</a>
        </div>
      </form>
    </div>
  </div>
</div>
</body></html>
