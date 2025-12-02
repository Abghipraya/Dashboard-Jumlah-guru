<?php require 'database.php'; require 'auth.php'; require_admin(); ?>
<?php
$msg='';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['label'])) {
  $ordering = intval($_POST['ordering']);
  $stmt = $pdo->prepare('INSERT INTO timeline (label, ordering) VALUES (:label, :ordering)');
  try {
    $stmt->execute(['label'=>$_POST['label'], 'ordering'=>$ordering]);
    $msg = 'Saved.';
    require_once 'audit.php'; $uid = $_SESSION['user_id'] ?? null; log_audit($pdo, $uid, 'create_timeline', 'timeline', $pdo->lastInsertId(), 'Created timeline', ['label'=>$_POST['label'],'ordering'=>$ordering]);
  } catch (Exception $e) {
    $msg = 'Error: ' . $e->getMessage();
  }
}

// generate default timeline entries (Ganjil/Genap 2020/2021 -> 2029/2030) if request ?generate=1
if (isset($_GET['generate']) && $_GET['generate']=='1') {
  $pdo->beginTransaction();
  $stmt = $pdo->prepare('INSERT IGNORE INTO timeline (label, ordering) VALUES (:label, :ordering)');
  $order = 1;
  for ($y=2020; $y<=2029; $y++) {
    $label1 = 'Ganjil ' . $y . '/' . ($y+1);
    $label2 = 'Genap ' . $y . '/' . ($y+1);
    $stmt->execute(['label'=>$label1, 'ordering'=>$order++]);
    $stmt->execute(['label'=>$label2, 'ordering'=>$order++]);
  }
  $pdo->commit();
  // log generation event
  require_once 'audit.php'; $uid = $_SESSION['user_id'] ?? null; log_audit($pdo, $uid, 'generate_timeline', 'timeline', null, 'Generated default timeline range');
  header('Location: add_timeline.php');
  exit;
}

  $rows = $pdo->query('SELECT * FROM timeline ORDER BY ordering')->fetchAll();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Add Timeline</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>Add Timeline (e.g. Ganjil 2020/2021)</h2>
  <?php if($msg): ?><div class="alert alert-info"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <form method="post" class="row g-3 mb-4">
    <div class="col-md-6">
      <input name="label" class="form-control" placeholder="Label (e.g. Ganjil 2020/2021)" required>
    </div>
    <div class="col-md-3">
      <input name="ordering" type="number" class="form-control" placeholder="Ordering (small int)" required>
    </div>
    <div class="col-auto">
      <button class="btn btn-primary">Add</button>
    </div>
  </form>

  <a class="btn btn-secondary mb-3" href="?generate=1" onclick="return confirm('Generate default range 2020/2021 - 2029/2030?')">Generate default timeline (Ganjil/Genap 2020/2021 -> 2029/2030)</a>

  <h5>Existing (ordered)</h5>
  <ul class="list-group">
    <?php foreach($rows as $r): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <div><?php echo htmlspecialchars($r['label']); ?> <small class="text-muted">Order <?php echo $r['ordering']; ?></small></div>
        <div class="d-flex align-items-center">
          <a href="edit_timeline.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-secondary me-2">Edit</a>
          <a href="delete_timeline.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger me-2">Delete</a>
          <small class="text-muted">ID <?php echo $r['id']; ?></small>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>

  <a class="btn btn-link mt-3" href="index.php">Back</a>
</div>
</body></html>
