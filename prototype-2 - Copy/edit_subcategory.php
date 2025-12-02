<?php require 'database.php'; require 'auth.php'; require_admin();
$err='';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header('Location: add_subcategory.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM subcategory WHERE id = :id');
$stmt->execute(['id'=>$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: add_subcategory.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  if ($name === '') { $err = 'Name required'; }
  else {
    $u = $pdo->prepare('UPDATE subcategory SET name = :name WHERE id = :id');
    $u->execute(['name'=>$name, 'id'=>$id]);
    require_once 'audit.php'; log_audit($pdo, $_SESSION['user_id'] ?? null, 'edit_subcategory', 'subcategory', $id, 'Edited subcategory name', ['name'=>$name]);
    header('Location: add_subcategory.php?msg=Updated'); exit;
  }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit Subcategory</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h3>Edit Subcategory</h3>
  <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <form method="post" class="row g-3">
    <div class="col-md-6"><input name="name" class="form-control" value="<?php echo htmlspecialchars($row['name']); ?>" required></div>
    <div class="col-auto"><button class="btn btn-primary">Save</button></div>
    <div class="col-12 mt-2"><a class="btn btn-link" href="add_subcategory.php">Back</a></div>
  </form>
</div>
</body></html>
