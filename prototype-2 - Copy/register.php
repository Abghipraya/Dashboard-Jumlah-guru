<?php require 'database.php'; if (session_status()===PHP_SESSION_NONE) session_start();
$error = '';
$success = '';

// If already logged in redirect to chart/index
if (!empty($_SESSION['user_id'])) {
  header('Location: view_chart.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $password2 = $_POST['password2'] ?? '';

  if ($username === '' || $password === '' || $password2 === '') {
    $error = 'Please fill all fields.';
  } elseif ($password !== $password2) {
    $error = 'Passwords do not match.';
  } elseif (strlen($password) < 6) {
    $error = 'Choose a password with at least 6 characters.';
  } else {
    // ensure username is unique
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
    $stmt->execute(['u'=>$username]);
    if ($stmt->fetchColumn() > 0) {
      $error = 'Username already taken.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $ins = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (:u, :h, :r)');
      $ins->execute(['u'=>$username, 'h'=>$hash, 'r'=>'viewer']);
      // After registration, require the user to login for access — redirect to login with a flag
      // log the registration event
      require_once 'audit.php';
      $newId = $pdo->lastInsertId();
      log_audit($pdo, $newId, 'register', 'users', $newId, 'User self-registered');
      header('Location: login.php?registered=1');
      exit;
    }
  }
}

$usersExist = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-5">
  <div class="card mx-auto" style="max-width:520px">
    <div class="card-body">
      <h3 class="card-title mb-3">Create a viewer account</h3>
      <p class="text-muted">Viewer accounts let you view the chart. Admin accounts must be created by an existing admin or using <code>create_admin.php</code> (first-time setup).</p>
      <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Password</label><input name="password" type="password" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Confirm password</label><input name="password2" type="password" class="form-control" required></div>
        <div class="d-flex justify-content-between align-items-center">
          <button class="btn btn-primary">Create account</button>
          <a href="login.php" class="btn btn-link">Back to login</a>
        </div>
      </form>
    </div>
  </div>
</div>
</body></html>
