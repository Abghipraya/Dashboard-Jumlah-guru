<?php require 'database.php'; require 'auth.php'; require_admin();
$msg = '';
$err = '';
$me = current_user();

// handle POST actions: ban, unban, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['id'])) {
  $action = $_POST['action'];
  $id = intval($_POST['id']);
  if ($id === intval($me['id'])) {
    $err = 'You cannot perform this action on your own account.';
  } else {
    if ($action === 'ban') {
      $minutes = intval($_POST['minutes'] ?? 0);
      if ($minutes <= 0) { $err = 'Invalid duration.'; }
      else {
        $dt = new DateTimeImmutable();
        $until = $dt->modify('+' . $minutes . ' minutes')->format('Y-m-d H:i:s');
        $stmt = $pdo->prepare('UPDATE users SET banned_until = :until WHERE id = :id');
        $stmt->execute(['until'=>$until, 'id'=>$id]);
        require_once 'audit.php'; log_audit($pdo, $me['id'], 'ban_user', 'users', $id, 'Banned user for minutes', ['minutes'=>$minutes, 'until'=>$until]);
        $msg = 'User banned for ' . $minutes . ' minutes.';
      }
    } elseif ($action === 'unban') {
      $stmt = $pdo->prepare('UPDATE users SET banned_until = NULL WHERE id = :id');
      $stmt->execute(['id'=>$id]);
      require_once 'audit.php'; log_audit($pdo, $me['id'], 'unban_user', 'users', $id, 'Unbanned user');
      $msg = 'User unbanned.';
    } elseif ($action === 'delete') {
      // check if deleting last admin
      $stmt = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
      $stmt->execute(['id'=>$id]);
      $r = $stmt->fetchColumn();
      if ($r === 'admin') {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
        if ($count <= 1) { $err = 'Cannot delete the last admin account.'; }
      }
      if ($err === '') {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id'=>$id]);
        require_once 'audit.php'; log_audit($pdo, $me['id'], 'delete_user', 'users', $id, 'Deleted user');
        $msg = 'User deleted.';
      }
    }
  }
}

$users = $pdo->query('SELECT id, username, role, banned_until, created_at FROM users ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>User Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>User Management</h2>
  <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

  <table class="table table-sm table-bordered">
    <thead><tr><th>Username</th><th>Role</th><th>Created</th><th>Banned until</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($users as $u): ?>
        <tr>
          <td><?php echo htmlspecialchars($u['username']); ?><?php if ($u['id'] == $me['id']) echo ' <span class="badge bg-info">you</span>'; ?></td>
          <td><?php echo htmlspecialchars($u['role']); ?></td>
          <td><?php echo htmlspecialchars($u['created_at']); ?></td>
          <td><?php echo $u['banned_until'] ? htmlspecialchars($u['banned_until']) : '<span class="text-muted">not banned</span>'; ?></td>
          <td>
            <?php if ($u['id'] != $me['id']): ?>
              <?php if ($u['banned_until']): ?>
                <form method="post" class="d-inline">
                  <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                  <input type="hidden" name="action" value="unban">
                  <button class="btn btn-sm btn-outline-success" onclick="return confirm('Unban this user?')">Unban</button>
                </form>
              <?php else: ?>
                <form method="post" class="d-inline">
                  <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                  <input type="hidden" name="action" value="ban">
                  <input type="number" name="minutes" value="10" min="1" style="width:80px" class="form-control d-inline-block form-control-sm me-1">
                  <button class="btn btn-sm btn-outline-warning">Ban</button>
                </form>
              <?php endif; ?>
              <form method="post" class="d-inline ms-2">
                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                <input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-danger" onclick="return confirm('Delete user <?php echo addslashes($u['username']); ?>? This is permanent.')">Delete</button>
              </form>
            <?php else: ?>
              <small class="text-muted">(no actions on your account)</small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <a href="index.php" class="btn btn-link">Back</a>
</div>
</body></html>
