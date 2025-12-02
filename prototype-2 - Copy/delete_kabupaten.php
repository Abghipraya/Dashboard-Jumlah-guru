<?php require 'database.php'; require 'auth.php'; require_admin();

$err = '';
$id = null;

// Accept id via GET for confirmation, POST to perform deletion
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
  $id = (int) $_GET['id'];
  if ($id <= 0) {
    header('Location: add_kabupaten.php');
    exit;
  }
  // Count related values and detect subcategories that are only linked to this kabupaten
  $valuesCountStmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM values_table WHERE kabupaten_id = :id');
  $valuesCountStmt->execute(['id' => $id]);
  $valuesCount = (int) $valuesCountStmt->fetchColumn();

  // Subcategories that will become orphaned (only used by this kabupaten)
  $subOnlyStmt = $pdo->prepare(
    'SELECT COUNT(DISTINCT s.id) FROM subcategory s
     WHERE EXISTS (SELECT 1 FROM values_table v WHERE v.subcategory_id = s.id AND v.kabupaten_id = :id)
       AND NOT EXISTS (SELECT 1 FROM values_table v2 WHERE v2.subcategory_id = s.id AND v2.kabupaten_id <> :id)'
  );
  $subOnlyStmt->execute(['id' => $id]);
  $subOnlyCount = (int) $subOnlyStmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (empty($_POST['id']) || !is_numeric($_POST['id'])) {
    $err = 'Invalid id';
  } else {
    $id = (int) $_POST['id'];
    try {
      // Begin transaction for safety
      $pdo->beginTransaction();

      // Find subcategories that are only referenced by this kabupaten
      $subStmt = $pdo->prepare(
        'SELECT DISTINCT s.id FROM subcategory s
         WHERE EXISTS (SELECT 1 FROM values_table v WHERE v.subcategory_id = s.id AND v.kabupaten_id = :id)
           AND NOT EXISTS (SELECT 1 FROM values_table v2 WHERE v2.subcategory_id = s.id AND v2.kabupaten_id <> :id)'
      );
      $subStmt->execute(['id' => $id]);
      $subIds = $subStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

      // Delete the kabupaten (will cascade-delete values_table rows)
      $delStmt = $pdo->prepare('DELETE FROM kabupaten WHERE id = :id');
      $delStmt->execute(['id' => $id]);

      // Delete orphaned subcategories (those identified above)
      if (!empty($subIds)) {
        $in = implode(',', array_fill(0, count($subIds), '?'));
        $delSub = $pdo->prepare("DELETE FROM subcategory WHERE id IN ($in)");
        $delSub->execute($subIds);
      }

      $pdo->commit();
      // audit: kabupaten deletion and orphaned subcategory deletions
      require_once 'audit.php';
      $uid = $_SESSION['user_id'] ?? null;
      log_audit($pdo, $uid, 'delete_kabupaten', 'kabupaten', $id, 'Deleted kabupaten and cascaded values/subcategories', ['deleted_subcategory_ids'=>$subIds]);
      header('Location: add_kabupaten.php?msg=Deleted');
      exit;
    } catch (Exception $e) {
      $pdo->rollBack();
      $err = 'Error deleting kabupaten: ' . $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Delete Kabupaten</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>Delete Kabupaten</h2>
  <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

  <?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && $id): ?>
    <div class="mb-3">
      <div class="alert alert-warning">You are about to delete Kabupaten ID <?php echo $id; ?>.</div>
      <ul>
        <li><strong><?php echo $valuesCount; ?></strong> related value(s) will be removed (via cascade).</li>
        <li><strong><?php echo $subOnlyCount; ?></strong> subcategory(ies) are only used by this kabupaten and will be deleted as well.</li>
      </ul>
    </div>
    <form method="post">
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <button class="btn btn-danger">Yes, delete Kabupaten and orphaned subcategories</button>
      <a class="btn btn-secondary" href="add_kabupaten.php">Cancel</a>
    </form>
  <?php else: ?>
    <a class="btn btn-link" href="add_kabupaten.php">Back</a>
  <?php endif; ?>
</div>
</body></html>
