<?php require 'database.php'; require 'auth.php'; require_admin();

$err = '';
$id = null;

// Accept an id via GET for confirmation, or POST to perform deletion
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
  $id = (int) $_GET['id'];
  if ($id <= 0) {
    header('Location: add_subcategory.php');
    exit;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (empty($_POST['id']) || !is_numeric($_POST['id'])) {
    $err = 'Invalid id';
  } else {
    $id = (int) $_POST['id'];
    try {
      $stmt = $pdo->prepare('DELETE FROM subcategory WHERE id = :id');
      $stmt->execute(['id' => $id]);
      // Redirect back with an optional message
      require_once 'audit.php'; $uid = $_SESSION['user_id'] ?? null; log_audit($pdo, $uid, 'delete_subcategory', 'subcategory', $id, 'Deleted subcategory');
      header('Location: add_subcategory.php?msg=Deleted');
      exit;
    } catch (Exception $e) {
      $err = 'Error deleting subcategory: ' . $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Delete Subcategory</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>Delete Subcategory</h2>
  <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

  <?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && $id): ?>
    <div class="alert alert-warning">Are you sure you want to delete subcategory ID <?php echo $id; ?>? This will remove associated values (cascade).</div>
    <form method="post">
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <button class="btn btn-danger">Yes, delete</button>
      <a class="btn btn-secondary" href="add_subcategory.php">Cancel</a>
    </form>
  <?php else: ?>
    <a class="btn btn-link" href="add_subcategory.php">Back</a>
  <?php endif; ?>
</div>
</body></html>
