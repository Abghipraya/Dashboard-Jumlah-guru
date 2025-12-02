<?php require 'database.php'; require 'auth.php'; require_admin(); ?>
<?php
$msg='';
// Prefill when coming from view_chart (GET)
$prefill_kab = isset($_GET['kabupaten_id']) ? intval($_GET['kabupaten_id']) : null;
$prefill_sub = isset($_GET['subcategory_id']) ? intval($_GET['subcategory_id']) : null;
$prefill_tim = isset($_GET['timeline_id']) ? intval($_GET['timeline_id']) : null;
// optional return metadata
$return_to = $_GET['return'] ?? null;
$return_kab = isset($_GET['return_kab']) ? intval($_GET['return_kab']) : null;

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['kabupaten_id'], $_POST['subcategory_id'], $_POST['timeline_id'], $_POST['value'])) {
  $kab = intval($_POST['kabupaten_id']);
  $sub = intval($_POST['subcategory_id']);
  $tim = intval($_POST['timeline_id']);
  $val = intval($_POST['value']);

  // upsert into values_table
  $stmt = $pdo->prepare('INSERT INTO values_table (subcategory_id, timeline_id, kabupaten_id, value)
    VALUES (:sub, :tim, :kab, :val)
    ON DUPLICATE KEY UPDATE value = :val2');
  $stmt->execute(['sub'=>$sub, 'tim'=>$tim, 'kab'=>$kab, 'val'=>$val, 'val2'=>$val]);
  $msg = 'Saved.';

  // audit: record who saved/updated a value
  require_once 'audit.php';
  if (session_status() === PHP_SESSION_NONE) session_start();
  $currentUserId = $_SESSION['user_id'] ?? null;
  log_audit($pdo, $currentUserId, 'value_saved', 'values_table', null, 'Saved value', ['kabupaten_id'=>$kab, 'subcategory_id'=>$sub, 'timeline_id'=>$tim, 'value'=>$val]);

  // if caller requested a redirect back to the chart page, do so
  if (!empty($_POST['return']) && $_POST['return'] === 'view_chart' && !empty($_POST['return_kab'])) {
    $rkab = intval($_POST['return_kab']);
    header('Location: view_chart.php?kabupaten=' . $rkab . '#saved');
    exit;
  }
}

$kabupatens = $pdo->query('SELECT * FROM kabupaten ORDER BY name')->fetchAll();
$subcategories = $pdo->query('SELECT * FROM subcategory ORDER BY name')->fetchAll();
$timelines = $pdo->query('SELECT * FROM timeline ORDER BY ordering')->fetchAll();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Input Values</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head><body class="bg-light">
<div class="container py-4">
  <h2>Input Values</h2>
  <?php if($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

  <form method="post" class="row g-3 mb-4">
    <div class="col-md-4">
      <label class="form-label">Kabupaten/Kota</label>
      <select name="kabupaten_id" id="kabupaten" class="form-select" required>
        <option value="">-- select --</option>
        <?php foreach($kabupatens as $k): ?>
          <option value="<?php echo $k['id']; ?>" <?php if ($prefill_kab !== null && $prefill_kab == $k['id']) echo 'selected'; ?>><?php echo htmlspecialchars($k['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-4">
      <label class="form-label">Subcategory</label>
      <select name="subcategory_id" id="subcategory" class="form-select" required>
        <option value="">-- select --</option>
        <?php foreach($subcategories as $s): ?>
          <option value="<?php echo $s['id']; ?>" <?php if ($prefill_sub !== null && $prefill_sub == $s['id']) echo 'selected'; ?>><?php echo htmlspecialchars($s['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-4">
      <label class="form-label">Timeline</label>
      <select name="timeline_id" id="timeline" class="form-select" required>
        <option value="">-- select --</option>
        <?php foreach($timelines as $t): ?>
          <option value="<?php echo $t['id']; ?>" <?php if ($prefill_tim !== null && $prefill_tim == $t['id']) echo 'selected'; ?>><?php echo htmlspecialchars($t['label']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Value</label>
      <input name="value" id="valueInput" type="number" step="1" class="form-control" required>
    </div>

    <div class="col-auto align-self-end">
      <button class="btn btn-primary">Save Value</button>
    </div>
    <?php if ($return_to === 'view_chart' && $return_kab): ?>
      <input type="hidden" name="return" value="view_chart">
      <input type="hidden" name="return_kab" value="<?php echo $return_kab; ?>">
    <?php endif; ?>
  </form>

<?php
// If prefill params were provided, load any existing value and prefill the value field
if ($prefill_kab && $prefill_sub && $prefill_tim) {
  $vstmt = $pdo->prepare('SELECT value FROM values_table WHERE kabupaten_id=:kab AND subcategory_id=:sub AND timeline_id=:tim LIMIT 1');
  $vstmt->execute(['kab'=>$prefill_kab, 'sub'=>$prefill_sub, 'tim'=>$prefill_tim]);
  $existing = $vstmt->fetchColumn();
  if ($existing !== false) {
    echo "<script>document.getElementById('valueInput').value = '" . intval($existing) . "';</script>";
  }
}
?>

  <p class="text-muted">Tip: If a value for the same kabupaten+subcategory+timeline exists, it will be updated.</p>

  <a class="btn btn-link mt-3" href="index.php">Back</a>
</div>
</body></html>
