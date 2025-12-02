<?php require 'database.php'; require 'auth.php'; require_admin();

$filter_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$filter_event = $_GET['event_type'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
// category: all|admin|viewer
$category = $_GET['category'] ?? 'all';

if (isset($_GET['download']) && $_GET['download']==='csv') {
  $where = [];
  $params = [];
  if ($filter_user) { $where[] = 'user_id = :user_id'; $params['user_id'] = $filter_user; }
  if ($filter_event) { $where[] = 'event_type = :event_type'; $params['event_type'] = $filter_event; }
  if ($category === 'admin') { $where[] = "u.role = 'admin'"; }
  if ($category === 'viewer') { $where[] = "u.role = 'viewer'"; }
  if ($from) { $where[] = 'created_at >= :from'; $params['from'] = $from . ' 00:00:00'; }
  if ($to) { $where[] = 'created_at <= :to'; $params['to'] = $to . ' 23:59:59'; }

  $sql = 'SELECT a.id, a.user_id, u.username, a.event_type, a.target_table, a.target_id, a.message, a.details, a.created_at FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id';
  if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
  $sql .= ' ORDER BY a.created_at DESC LIMIT 10000';

  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="audit_logs_' . date('Ymd_His') . '.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, array_keys($rows[0] ?? ['id','user_id','username','event_type','target_table','target_id','message','details','created_at']));
  foreach ($rows as $r) fputcsv($out, $r);
  exit;
}

$users = $pdo->query('SELECT id, username FROM users ORDER BY username')->fetchAll();
$events = $pdo->query('SELECT DISTINCT event_type FROM audit_logs ORDER BY event_type')->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$params = [];
if ($filter_user) { $where[] = 'a.user_id = :user_id'; $params['user_id'] = $filter_user; }
if ($filter_event) { $where[] = 'a.event_type = :event_type'; $params['event_type'] = $filter_event; }
if ($from) { $where[] = 'a.created_at >= :from'; $params['from'] = $from . ' 00:00:00'; }
if ($to) { $where[] = 'a.created_at <= :to'; $params['to'] = $to . ' 23:59:59'; }
if ($category === 'admin') { $where[] = "u.role = 'admin'"; }
if ($category === 'viewer') { $where[] = "u.role = 'viewer'"; }

$sql = 'SELECT a.id, a.user_id, u.username, a.event_type, a.target_table, a.target_id, a.message, a.details, a.created_at FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id';
if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY a.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Audit Logs</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <h2>Audit Logs</h2>
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-2"><label class="form-label">Category</label>
      <select name="category" class="form-select">
        <option value="all" <?php if ($category==='all') echo 'selected'; ?>>All</option>
        <option value="admin" <?php if ($category==='admin') echo 'selected'; ?>>Admin events</option>
        <option value="viewer" <?php if ($category==='viewer') echo 'selected'; ?>>Viewer events</option>
      </select>
    </div>
    <div class="col-md-3"><label class="form-label">User</label><select name="user_id" class="form-select"><option value="">Any</option><?php foreach($users as $u): ?><option value="<?php echo $u['id']; ?>" <?php if ($filter_user==$u['id']) echo 'selected'; ?>><?php echo htmlspecialchars($u['username']); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Event</label><select name="event_type" class="form-select"><option value="">Any</option><?php foreach($events as $e): ?><option value="<?php echo htmlspecialchars($e); ?>" <?php if ($filter_event==$e) echo 'selected'; ?>><?php echo htmlspecialchars($e); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">From</label><input name="from" type="date" value="<?php echo htmlspecialchars($from); ?>" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">To</label><input name="to" type="date" value="<?php echo htmlspecialchars($to); ?>" class="form-control"></div>
    <div class="col-md-2 align-self-end"><button class="btn btn-primary">Filter</button> <button class="btn btn-success ms-2" name="download" value="csv">Download CSV</button></div>
  </form>

  <table class="table table-sm table-bordered">
    <thead><tr><th>When</th><th>User</th><th>Event</th><th>Target</th><th>Message / details</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['created_at']); ?></td>
          <td><?php echo htmlspecialchars($r['username'] ?? '(system)'); ?></td>
          <td><?php echo htmlspecialchars($r['event_type']); ?></td>
          <td><?php echo htmlspecialchars($r['target_table'] . ' ' . ($r['target_id'] ?? '')); ?></td>
          <td><?php echo htmlspecialchars($r['message']) . '<br><small class="text-muted">' . htmlspecialchars($r['details']) . '</small>'; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <a href="index.php" class="btn btn-link">Back</a>
</div>
</body></html>
