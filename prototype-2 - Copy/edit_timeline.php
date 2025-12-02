<?php require 'database.php'; require 'auth.php'; require_admin();
$err='';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: add_timeline.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM timeline WHERE id = :id');
$stmt->execute(['id'=>$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: add_timeline.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $label = trim($_POST['label'] ?? '');
  $ordering = intval($_POST['ordering'] ?? 0);
  if ($label === '') { $err = 'Label required'; }
  else {
    $u = $pdo->prepare('UPDATE timeline SET label = :label, ordering = :ordering WHERE id = :id');
    $u->execute(['label'=>$label, 'ordering'=>$ordering, 'id'=>$id]);
    require_once 'audit.php'; log_audit($pdo, $_SESSION['user_id'] ?? null, 'edit_timeline', 'timeline', $id, 'Edited timeline', ['label'=>$label,'ordering'=>$ordering]);
    header('Location: add_timeline.php?msg=Updated'); exit;
  }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit Timeline</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h3>Edit Timeline</h3>
  <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <form method="post" class="row g-3">
    <div class="col-md-6"><input name="label" class="form-control" value="<?php echo htmlspecialchars($row['label']); ?>" required></div>
    <div class="col-md-2"><input name="ordering" type="number" class="form-control" value="<?php echo intval($row['ordering']); ?>" required></div>
    <div class="col-auto"><button class="btn btn-primary">Save</button></div>
    <div class="col-12 mt-2"><a class="btn btn-link" href="add_timeline.php">Back</a></div>
  </form>
</div>
</body></html>
