<?php require 'database.php';
$count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) { die('Admin creation disabled: users already exist.'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = trim($_POST['username'] ?? '');
  $pass = $_POST['password'] ?? '';
  if ($user === '' || $pass === '') $err = 'Provide username and password';
  else {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (:u, :h, :r)');
    $stmt->execute(['u'=>$user, 'h'=>$hash, 'r'=>'admin']);
    $newId = $pdo->lastInsertId();
    require_once 'audit.php'; log_audit($pdo, $newId, 'create_admin', 'users', $newId, 'Initial admin created');
    header('Location: login.php'); exit;
  }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-5">
  <div class="card mx-auto" style="max-width:480px">
    <div class="card-body">
      <h3 class="card-title mb-3">Create admin user</h3>
      <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3"><label>Username</label><input name="username" class="form-control" required></div>
        <div class="mb-3"><label>Password</label><input name="password" type="password" class="form-control" required></div>
        <div><button class="btn btn-primary">Create admin</button></div>
      </form>
    </div>
  </div>
</div>
</body></html>
