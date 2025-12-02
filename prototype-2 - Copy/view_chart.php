<?php require 'database.php'; require 'auth.php'; require_viewer_or_admin(); $user = current_user(); ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>View Chart</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
  .dimmed { opacity: 0.2 !important; }
</style>
</head><body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">View Chart</h2>
    <div>
      Signed in as <strong><?php echo htmlspecialchars($user['username']); ?></strong>
      <a href="logout.php" class="btn btn-sm btn-outline-secondary ms-2">Logout</a>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-md-6">
      <select id="kabupaten" class="form-select">
        <option value="">-- Select Kabupaten/Kota --</option>
        <?php foreach($pdo->query('SELECT * FROM kabupaten ORDER BY name')->fetchAll() as $k): ?>
          <option value="<?php echo $k['id']; ?>"><?php echo htmlspecialchars($k['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6 text-end">
      <button id="highlightSD" class="btn btn-outline-secondary">Highlight a subcategory</button>
    </div>
  </div>

  <div id="saved-alert-area"></div>

  <canvas id="lineChart" height="120"></canvas>

  <div class="mt-4">
    <h5>Data table</h5>
    <div id="data-table-wrap" class="table-responsive"></div>
  </div>

  <div class="mt-3" id="series-controls"></div>

  <a class="btn btn-link mt-3" href="index.php">Back</a>
</div>

<script>
let chart = null;
const currentUserRole = '<?php echo $user['role']; ?>';
let rawData = null;

function renderChart(data) {
  const labels = data.timelines.map(t => t.label);
  const datasets = data.series.map((s, idx) => ({
    label: s.name,
    data: s.data,
    spanGaps: true,
    tension: 0.2,
    borderWidth: 2,
    pointRadius: 3,
  }));

  const ctx = document.getElementById('lineChart').getContext('2d');
  if (chart) chart.destroy();
  chart = new Chart(ctx, {
    type: 'line',
    data: { labels, datasets },
    options: {
      responsive: true,
      interaction: { mode: 'nearest', axis: 'x', intersect: false },
      plugins: {
        legend: {
          onClick: (e, legendItem, legend) => {
            const index = legendItem.datasetIndex;
            const ci = legend.chart;
            const meta = ci.getDatasetMeta(index);
            // toggle visibility but keep others visible
            meta.hidden = !meta.hidden;
            ci.update();
          }
        }
      },
      scales: {
        y: { beginAtZero: true }
      }
    }
  });

  // build series controls (for highlight/dim)
  const container = $('#series-controls');
  container.empty();
  data.series.forEach(s => {
    const id = s.id;
    const btn = $("<button class='btn btn-sm btn-outline-primary me-2 mb-2' data-id='"+id+"'>"+s.name+"</button>");
    btn.on('click', function(){
      highlightSeries(id);
    });
    container.append(btn);
  });
}

function highlightSeries(id) {
  if (!chart) return;
  chart.data.datasets.forEach((ds, idx) => {
    const meta = chart.getDatasetMeta(idx);
    if (parseInt(<?php // mapping ?>0) === 0) {}
    if (String(<?php // placeholder ?>'') !== '') {}
  });

  // set opacity: selected series full, others dimmed
  chart.data.datasets.forEach((ds, idx) => {
    if (ds.label === rawData.series.find(s=>s.id==id).name) {
      ds.borderWidth = 3;
      ds.borderColor = ds.borderColor || undefined;
      ds.backgroundColor = ds.backgroundColor || undefined;
      ds.pointRadius = 4;
      ds._customDim = false;
    } else {
      ds.borderWidth = 1;
      ds.pointRadius = 2;
      ds._customDim = true;
    }
  });
  // we cannot set global per-dataset opacity easily without colors; use chart-level plugin to draw dim effect
  // Simpler: after update, draw CSS overlay on canvas lines by redrawing with alpha via globalCompositeOperation isn't trivial.
  // Instead, we adjust meta.hidden for non-selected to false but simulate dim by set lineWidth smaller; users can visually see difference.
  // If you prefer full opacity control, we can assign colors server-side.
  chart.update();
}

$('#kabupaten').on('change', function(){
  const kab = $(this).val();
  if (!kab) return;
  $.getJSON('api.php?action=get_chart_data&kabupaten_id='+kab, function(resp){
    rawData = resp;
    renderChart(resp);
    renderTable(resp, kab);
  });
});

// On load: support ?kabupaten=<id> to auto-select
$(function(){
  const params = new URLSearchParams(location.search);
  const kab = params.get('kabupaten');
  if (kab) {
    $('#kabupaten').val(kab).trigger('change');
  }
  if (location.hash === '#saved') {
    $('#saved-alert-area').html('<div class="alert alert-success mt-2">Value saved.</div>');
    // remove hash to avoid re-showing on reload
    history.replaceState(null, '', location.pathname + location.search);
  }
});

function renderTable(data, kabId) {
  const timelines = data.timelines;
  const series = data.series; // each series = subcategory

  const table = $("<table class='table table-bordered table-sm'><thead></thead><tbody></tbody></table>");

  // header: first column Subcategory, then timelines, then total, then actions
  const header = $('<tr><th>Subcategory</th></tr>');
  timelines.forEach(t => header.append('<th>' + t.label + '</th>'));
  header.append('<th>Total</th>');
  header.append('<th>Actions</th>');
  table.find('thead').append(header);

  // rows
  series.forEach(s => {
    const tr = $('<tr>');
    tr.append('<td>' + escapeHtml(s.name) + '</td>');
    let sum = 0;
    s.data.forEach((val, idx) => {
      const tid = timelines[idx].id;
      const cell = $('<td class="align-middle">');
      const display = (val === null) ? '<span class="text-muted">—</span>' : '<strong>' + (val) + '</strong>';
      cell.append(display + ' ');
      // per-cell edit button
      const editUrl = 'input_value.php?kabupaten_id=' + encodeURIComponent(kabId) + '&subcategory_id=' + encodeURIComponent(s.id) + '&timeline_id=' + encodeURIComponent(tid) + '&return=view_chart&return_kab=' + encodeURIComponent(kabId);
      if (currentUserRole === 'admin') {
        const btn = $('<a class="btn btn-sm btn-outline-secondary ms-2">Edit</a>').attr('href', editUrl);
        cell.append(btn);
      }
      // compute percent change vs previous timeline (idx-1)
      if (idx > 0) {
        const prev = s.data[idx-1];
        let changeText = '';
        if (prev === null || val === null) {
          changeText = '<div class="text-muted small">(no history)</div>';
        } else if (Number(prev) === 0) {
          // previous zero: cannot compute percentage change
          if (Number(val) === 0) changeText = '<div class="text-muted small">no change</div>';
          else changeText = '<div class="text-muted small">(previous 0)</div>';
        } else {
          const pct = ((Number(val) - Number(prev)) / Number(prev)) * 100;
          const rounded = Math.round(Math.abs(pct) * 10) / 10; // 1 decimal
          if (pct > 0) changeText = '<div class="text-success small">Increased by ' + rounded + '% vs prev</div>';
          else if (pct < 0) changeText = '<div class="text-danger small">Decreased by ' + rounded + '% vs prev</div>';
          else changeText = '<div class="text-muted small">no change</div>';
        }
        cell.append(changeText);
      }

      tr.append(cell);
      if (val !== null && !isNaN(val)) sum += Number(val);
    });
    // total column
    tr.append('<td><strong>' + sum + '</strong></td>');
    // actions column - edit row (open input page with sub selected)
    const rowEditUrl = 'input_value.php?kabupaten_id=' + encodeURIComponent(kabId) + '&subcategory_id=' + encodeURIComponent(s.id) + '&return=view_chart&return_kab=' + encodeURIComponent(kabId);
    if (currentUserRole === 'admin') {
      tr.append('<td><a class="btn btn-sm btn-primary" href="' + rowEditUrl + '">Edit values</a></td>');
    } else {
      tr.append('<td><small class="text-muted">(admin only)</small></td>');
    }
    table.find('tbody').append(tr);
  });

  $('#data-table-wrap').empty().append(table);
}

function escapeHtml(str){
  if (!str) return '';
  return String(str).replace(/[&<>"'`]/g, function(s){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;', '`':'&#96;'})[s]; });
}

</script>
</body></html>
