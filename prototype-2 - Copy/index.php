<?php require 'database.php'; require 'auth.php'; require_login(); $user = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Prototype-2 - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <h1 class="mb-4">Prototype-2 — Line Chart Data</h1>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>Signed in as <strong><?php echo htmlspecialchars($user['username']); ?></strong> (<?php echo htmlspecialchars($user['role']); ?>)</div>
    <div><a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a></div>
  </div>
  <div class="list-group">
    <?php if ($user['role'] === 'admin'): ?>
      <a class="list-group-item list-group-item-action" href="add_kabupaten.php">Add Kabupaten/Kota</a>
      <a class="list-group-item list-group-item-action" href="export_values.php">Export Values (CSV)</a>
      <a class="list-group-item list-group-item-action" href="export_values.php?download=csv">Export All Values (CSV) — immediate</a>
      <a class="list-group-item list-group-item-action" href="audit_logs.php">Audit Logs (all)</a>
      <a class="list-group-item list-group-item-action" href="audit_logs.php?category=admin">Audit Logs (admin only)</a>
      <a class="list-group-item list-group-item-action" href="audit_logs.php?category=viewer">Audit Logs (viewer only)</a>
      <a class="list-group-item list-group-item-action" href="user_management.php">Manage Users</a>
      <a class="list-group-item list-group-item-action" href="add_subcategory.php">Add Subcategory (SD/SMP/SMA...)</a>
      <a class="list-group-item list-group-item-action" href="add_timeline.php">Add Timeline (Ganjil/Genap)</a>
      <a class="list-group-item list-group-item-action" href="input_value.php">Input Values</a>
    <?php endif; ?>
    <a class="list-group-item list-group-item-action" href="view_chart.php">View Chart</a>
  </div>

  <hr class="my-4">
  <p class="text-muted">Notes: Subcategories are global (shared among kabupaten). Timeline entries are ordered by the 'ordering' integer to preserve chronological order.</p>
</div>
</body>
</html>
