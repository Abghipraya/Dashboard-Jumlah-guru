<?php require 'database.php'; require 'auth.php'; require_admin();

$filter_kab = isset($_GET['kabupaten_id']) ? intval($_GET['kabupaten_id']) : 0;
$filter_sub = isset($_GET['subcategory_id']) ? intval($_GET['subcategory_id']) : 0;
$filter_tim = isset($_GET['timeline_id']) ? intval($_GET['timeline_id']) : 0;

// download CSV
if (isset($_GET['download']) && $_GET['download'] === 'csv') {
  // build query
  $where = [];
  $params = [];
  if ($filter_kab) { $where[] = 'kabupaten_id = :kab'; $params['kab'] = $filter_kab; }
  if ($filter_sub) { $where[] = 'subcategory_id = :sub'; $params['sub'] = $filter_sub; }
  if ($filter_tim) { $where[] = 'timeline_id = :tim'; $params['tim'] = $filter_tim; }
  $sql = 'SELECT v.id, v.subcategory_id, s.name AS subcategory, v.timeline_id, t.label AS timeline, v.kabupaten_id, k.name AS kabupaten, v.value FROM values_table v LEFT JOIN subcategory s ON s.id=v.subcategory_id LEFT JOIN timeline t ON t.id=v.timeline_id LEFT JOIN kabupaten k ON k.id=v.kabupaten_id';
  if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
  $sql .= ' ORDER BY v.id';

  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="values_export_' . date('Ymd_His') . '.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, array_keys($rows[0] ?? ['id','subcategory_id','subcategory','timeline_id','timeline','kabupaten_id','kabupaten','value']));
  foreach ($rows as $r) fputcsv($out, $r);
  exit;
}

$kabupatens = $pdo->query('SELECT * FROM kabupaten ORDER BY name')->fetchAll();
$subcategories = $pdo->query('SELECT * FROM subcategory ORDER BY name')->fetchAll();
$timelines = $pdo->query('SELECT * FROM timeline ORDER BY ordering')->fetchAll();

?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Export Values CSV</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>Export Values (CSV)</h2>
  <p class="text-muted">Filter the values and download CSV. If no filter is set the entire values_table is exported.</p>
  <form method="get" class="row g-2 align-items-end mb-3">
    <div class="col-md-3">
      <label class="form-label">Kabupaten</label>
      <select name="kabupaten_id" class="form-select"><option value="">All</option><?php foreach($kabupatens as $k): ?><option value="<?php echo $k['id']; ?>" <?php if ($filter_kab==$k['id']) echo 'selected'; ?>><?php echo htmlspecialchars($k['name']); ?></option><?php endforeach; ?></select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Subcategory</label>
      <select name="subcategory_id" class="form-select"><option value="">All</option><?php foreach($subcategories as $s): ?><option value="<?php echo $s['id']; ?>" <?php if ($filter_sub==$s['id']) echo 'selected'; ?>><?php echo htmlspecialchars($s['name']); ?></option><?php endforeach; ?></select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Timeline</label>
      <select name="timeline_id" class="form-select"><option value="">All</option><?php foreach($timelines as $t): ?><option value="<?php echo $t['id']; ?>" <?php if ($filter_tim==$t['id']) echo 'selected'; ?>><?php echo htmlspecialchars($t['label']); ?></option><?php endforeach; ?></select>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-primary">Preview</button>
      <button type="submit" name="download" value="csv" class="btn btn-success ms-2">Download CSV</button>
    </div>
  </form>

  <a href="index.php" class="btn btn-link">Back</a>
</div>
</body></html>
