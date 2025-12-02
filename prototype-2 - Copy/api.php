<?php
// Generic AJAX/API endpoint for prototype-2
require 'database.php';
require 'auth.php';
require_viewer_or_admin();
require 'audit.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'get_subcategories') {
  $rows = $pdo->query('SELECT * FROM subcategory ORDER BY name')->fetchAll();
  echo json_encode($rows);
  exit;
}

if ($action === 'get_timelines') {
  $rows = $pdo->query('SELECT * FROM timeline ORDER BY ordering')->fetchAll();
  echo json_encode($rows);
  exit;
}

if ($action === 'get_chart_data') {
  // expects kabupaten_id
  $kab = intval($_GET['kabupaten_id'] ?? 0);
  if (!$kab) { echo json_encode(['error'=>'kabupaten_id required']); exit; }

  // log chart access for timeline/audit
  $u = current_user();
  $uid = $u ? intval($u['id']) : null;
  try { log_audit($pdo, $uid, 'view_chart', 'kabupaten', $kab, 'Viewed chart data for kabupaten', ['kabupaten_id'=>$kab]); } catch(Exception $e) {}

  // fetch timelines ordered
  $timelines = $pdo->query('SELECT id, label FROM timeline ORDER BY ordering')->fetchAll();
  $timeline_ids = array_column($timelines, 'id');

  // fetch subcategories
  $subs = $pdo->query('SELECT id, name FROM subcategory ORDER BY name')->fetchAll();

  // prepare result structure
  $result = [
    'timelines' => array_values(array_map(function($t){ return ['id'=>$t['id'],'label'=>$t['label']]; }, $timelines)),
    'series' => []
  ];

  $stmt = $pdo->prepare('SELECT value FROM values_table WHERE kabupaten_id=:kab AND subcategory_id=:sub AND timeline_id=:tim LIMIT 1');

  foreach ($subs as $s) {
    $data = [];
    foreach ($timeline_ids as $tid) {
      $stmt->execute(['kab'=>$kab, 'sub'=>$s['id'], 'tim'=>$tid]);
      $row = $stmt->fetch();
      $data[] = $row ? intval($row['value']) : null;
    }
    $result['series'][] = [
      'id' => $s['id'],
      'name' => $s['name'],
      'data' => $data
    ];
  }

  echo json_encode($result);
  exit;
}

echo json_encode(['error'=>'unknown action']);
exit;
?>