<?php require 'database.php'; require 'auth.php'; require_admin(); ?>
<?php
$msg='';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
  $stmt = $pdo->prepare('INSERT INTO subcategory (name) VALUES (:name)');
  try {
    $stmt->execute(['name'=>$_POST['name']]);
    $msg = 'Saved.';
    require_once 'audit.php';
    $uid = $_SESSION['user_id'] ?? null;
    log_audit($pdo, $uid, 'create_subcategory', 'subcategory', $pdo->lastInsertId(), 'Created subcategory', ['name'=>$_POST['name']]);
  } catch (Exception $e) {
    $msg = 'Error: ' . $e->getMessage();
  }
}
$rows = $pdo->query('SELECT * FROM subcategory ORDER BY name')->fetchAll();

// Allow simple messages passed via GET (e.g. ?msg=Deleted)
if (isset($_GET['msg']) && !empty($_GET['msg'])) {
  $msg = $_GET['msg'];
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Add Subcategory</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>Add Subcategory (SD, SMP, SMA...)</h2>
  <?php if($msg): ?><div class="alert alert-info"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <form method="post" class="row g-3 mb-4">
    <div class="col-md-6">
      <input name="name" class="form-control" placeholder="Subcategory name (e.g. SD)" required>
    </div>
    <div class="col-auto">
      <button class="btn btn-primary">Add</button>
    </div>
  </form>

  <h5>Existing</h5>
  <ul class="list-group">
    <?php foreach($rows as $r): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <div><?php echo htmlspecialchars($r['name']); ?></div>
        <div class="d-flex align-items-center">
          <a href="edit_subcategory.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary me-2">Edit</a>
          <a href="delete_subcategory.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger me-2">Delete</a>
          <small class="text-muted">ID <?php echo $r['id']; ?></small>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>

  <a class="btn btn-link mt-3" href="index.php">Back</a>
</div>
</body></html>
