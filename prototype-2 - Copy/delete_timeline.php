<?php require 'database.php'; require 'auth.php'; require_admin();
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: add_timeline.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (empty($_POST['id']) || !is_numeric($_POST['id'])) { $err='Invalid id'; }
  else {
    try {
      $stmt = $pdo->prepare('DELETE FROM timeline WHERE id = :id');
      $stmt->execute(['id'=>intval($_POST['id'])]);
      require_once 'audit.php'; $uid = $_SESSION['user_id'] ?? null; log_audit($pdo, $uid, 'delete_timeline', 'timeline', intval($_POST['id']), 'Deleted timeline');
      header('Location: add_timeline.php?msg=Deleted'); exit;
    } catch (Exception $e) { $err = $e->getMessage(); }
  }
}

// show confirm
$stmt = $pdo->prepare('SELECT * FROM timeline WHERE id = :id');
$stmt->execute(['id'=>$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: add_timeline.php'); exit; }
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Delete Timeline</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h3>Delete Timeline</h3>
  <?php if (!empty($err)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <div class="alert alert-warning">Deleting timeline "<?php echo htmlspecialchars($row['label']); ?>" will remove associated values.</div>
  <form method="post">
    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
    <button class="btn btn-danger">Yes, delete</button>
    <a class="btn btn-secondary" href="add_timeline.php">Cancel</a>
  </form>
</div>
</body></html>
