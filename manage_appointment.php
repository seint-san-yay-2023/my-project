<?php
// ka23/manage_appointments.php — Read + Update appointments (filters + status changes)
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/admin_nav.php';

$errors = [];
$success = '';
$editing = null;

// CSRF
if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$CSRF = $_SESSION['csrf_token'];

function require_csrf($t) {
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $t ?? '')) {
    http_response_code(400);
    die('Invalid CSRF token');
  }
}

/**
 * Expected schema (based on your previous code / ERD snippets):
 * appointment(appointment_id, patient_id, slot_id, status, admin_note, requested_at, updated_at)
 * schedule_slot(slot_id, doctor_id, start_dt, end_dt)
 * doctor(doctor_ID, doctor_name, doctor_email, doctor_ph)
 * patient(patient_ID, patient_name, patient_email, patient_ph)
 */

// ---------- Update handler: change status / admin_note ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
  require_csrf($_POST['csrf'] ?? '');
  $id = (int)($_POST['appointment_id'] ?? 0);

  $status = trim($_POST['status'] ?? '');
  $admin_note = trim($_POST['admin_note'] ?? '');

  $validStatuses = ['pending','confirmed','rejected','completed','cancelled'];
  if ($id <= 0) $errors[] = 'Invalid appointment ID.';
  if (!in_array($status, $validStatuses, true)) $errors[] = 'Invalid status.';

  if (!$errors) {
    $stmt = $pdo->prepare("
      UPDATE appointment
      SET status = ?, admin_note = ?, updated_at = NOW()
      WHERE appointment_id = ?
    ");
    $stmt->execute([$status, ($admin_note === '' ? null : $admin_note), $id]);

    // ✅ Redirect back to main list with success message (and keep filter-less list)
    header("Location: manage_appointments.php?updated=1");
    exit;
  }
}

// ---------- Success banner after redirect ----------
if (isset($_GET['updated'])) {
  $success = 'Appointment updated successfully.';
}

// ---------- If editing, fetch the record with doctor & patient ----------
if (isset($_GET['edit'])) {
  $editId = (int)$_GET['edit'];
  if ($editId > 0) {
    $row = $pdo->prepare("
      SELECT 
        a.appointment_id, a.status, a.admin_note, a.requested_at, a.updated_at,
        p.patient_ID, p.patient_name, p.patient_email, p.patient_ph,
        d.doctor_ID, d.doctor_name, d.doctor_email, d.doctor_ph,
        s.start_dt, s.end_dt
      FROM appointment a
      LEFT JOIN schedule_slot s ON s.slot_id = a.slot_id
      LEFT JOIN doctor d ON d.doctor_ID = s.doctor_id
      LEFT JOIN patient p ON p.patient_ID = a.patient_id
      WHERE a.appointment_id = ?
      LIMIT 1
    ");
    $row->execute([$editId]);
    $editing = $row->fetch(PDO::FETCH_ASSOC);
    if (!$editing) {
      $errors[] = 'Appointment not found.';
    }
  }
}

// ---------- Filters (q, status, date range) ----------
$q       = trim($_GET['q'] ?? '');
$statusF = trim($_GET['status'] ?? ''); // '', pending, confirmed, rejected, completed, cancelled
$from    = trim($_GET['from'] ?? '');   // YYYY-MM-DD
$to      = trim($_GET['to'] ?? '');     // YYYY-MM-DD

$params = [];
$wheres = [];

// text search across patient/doctor/email/phone
if ($q !== '') {
  $wheres[] = "(p.patient_name LIKE ? OR p.patient_email LIKE ? OR p.patient_ph LIKE ? OR d.doctor_name LIKE ?)";
  $like = "%$q%";
  array_push($params, $like, $like, $like, $like);
}

// status filter
$validStatuses = ['pending','confirmed','rejected','completed','cancelled'];
if ($statusF !== '' && in_array($statusF, $validStatuses, true)) {
  $wheres[] = "a.status = ?";
  $params[] = $statusF;
}

// date range filter based on schedule start_dt
if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
  $wheres[] = "DATE(s.start_dt) >= ?";
  $params[] = $from;
}
if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
  $wheres[] = "DATE(s.start_dt) <= ?";
  $params[] = $to;
}

$whereSql = $wheres ? ('WHERE ' . implode(' AND ', $wheres)) : '';

// ---------- Fetch list ----------
$list = $pdo->prepare("
  SELECT 
    a.appointment_id, a.status, a.requested_at, a.updated_at,
    p.patient_ID, p.patient_name, p.patient_email, p.patient_ph,
    d.doctor_ID, d.doctor_name, d.doctor_email, d.doctor_ph,
    s.start_dt, s.end_dt
  FROM appointment a
  LEFT JOIN schedule_slot s ON s.slot_id = a.slot_id
  LEFT JOIN doctor d ON d.doctor_ID = s.doctor_id
  LEFT JOIN patient p ON p.patient_ID = a.patient_id
  $whereSql
  ORDER BY s.start_dt DESC, a.updated_at DESC
  LIMIT 300
");
$appts = $list->fetchAll(PDO::FETCH_ASSOC);

// Helper: badge color by status
function status_badge_class($status) {
  switch ($status) {
    case 'pending':   return 'bd-pending';
    case 'confirmed': return 'bd-confirmed';
    case 'rejected':  return 'bd-rejected';
    case 'completed': return 'bd-completed';
    case 'cancelled': return 'bd-cancelled';
    default:          return 'bd-default';
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Appointments</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .container {padding: 26px;}
    .card {background:#fff;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);padding:20px;margin-bottom:22px;}
    h2 {margin:0 0 10px;color:#334155}
    .table {width:100%;border-collapse:collapse}
    .table th,.table td{padding:10px 12px;border-bottom:1px solid #e2e8f0; vertical-align: top;}
    .table th{background:#f8fafc;text-align:left;color:#475569}
    .input, select, textarea {width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px}
    .row {display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
    .btn{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;padding:9px 14px;text-decoration:none;display:inline-block;cursor:pointer}
    .btn:hover{opacity:.95}
    .btn-dark {background:#334155;}
    .alert{padding:12px;border-radius:8px;margin-bottom:12px}
    .alert-ok{background:#ecfdf5;color:#065f46;border:1px solid #bbf7d0}
    .alert-err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}

    .badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700}
    .bd-pending   {background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;}
    .bd-confirmed {background:#ecfeff;color:#155e75;border:1px solid #a5f3fc;}
    .bd-rejected  {background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}
    .bd-completed {background:#ecfdf5;color:#065f46;border:1px solid #bbf7d0;}
    .bd-cancelled {background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;}
    .bd-default   {background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;}

    .actions {display:flex; gap:8px; flex-wrap:wrap}
    .mini {padding:6px 10px; font-size:12px; border-radius:7px;}
    .filters {display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;}

    .mono {font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono","Courier New", monospace;}
  </style>
</head>
<body>
  <?php admin_nav('Appointments'); ?>

  <div class="container">

    <div class="card">
      <h2>Appointments</h2>
      <form id="filterForm" method="get" class="filters" style="margin-top:10px;">
        <input class="input" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search patient/doctor/email/phone">
        <select class="input" name="status">
          <?php
            $opt = [
              '' => 'All statuses',
              'pending' => 'Pending',
              'confirmed' => 'Confirmed',
              'rejected' => 'Rejected',
              'completed' => 'Completed',
              'cancelled' => 'Cancelled',
            ];
            foreach ($opt as $v => $label) {
              $sel = ($statusF === $v) ? 'selected' : '';
              echo "<option value=\"".htmlspecialchars($v)."\" $sel>".htmlspecialchars($label)."</option>";
            }
          ?>
        </select>
        <input class="input" type="date" name="from" value="<?= htmlspecialchars($from) ?>" placeholder="From date">
        <input class="input" type="date" name="to"   value="<?= htmlspecialchars($to)   ?>" placeholder="To date">

        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
          <button class="btn" type="submit">Apply Filters</button>
          <button type="button" class="btn btn-dark" id="resetBtn">Reset</button>
        </div>
      </form>
    </div>

    <script>
      // Reset filters: clear inputs and submit (restores full list in-place)
      document.getElementById('resetBtn').addEventListener('click', function(){
        const f = document.getElementById('filterForm');
        Array.from(f.elements).forEach(el => {
          if (el.name === 'q') el.value = '';
          if (el.name === 'status') el.value = '';
          if (el.name === 'from') el.value = '';
          if (el.name === 'to') el.value = '';
        });
        f.submit();
      });
    </script>

    <?php if ($success): ?>
      <div class="alert alert-ok"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-err">
        <ul style="margin:0 0 0 18px;">
          <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="card" style="overflow:auto;">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th style="min-width:200px;">Patient</th>
            <th style="min-width:200px;">Doctor</th>
            <th style="min-width:150px;">Date</th>
            <th style="min-width:120px;">Time</th>
            <th>Status</th>
            <th class="mono" style="min-width:160px;">Requested</th>
            <th class="mono" style="min-width:160px;">Updated</th>
            <th style="min-width:120px;">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$appts): ?>
          <tr><td colspan="9">No appointments found.</td></tr>
        <?php else: foreach ($appts as $a): 
            $date = $a['start_dt'] ? date('Y-m-d', strtotime($a['start_dt'])) : '—';
            $time = $a['start_dt'] && $a['end_dt'] ? (date('H:i', strtotime($a['start_dt'])) . ' - ' . date('H:i', strtotime($a['end_dt']))) : '—';
            $badgeClass = status_badge_class($a['status']);
        ?>
          <tr>
            <td>#<?= (int)$a['appointment_id'] ?></td>
            <td>
              <div><strong><?= htmlspecialchars($a['patient_name'] ?? '—') ?></strong></div>
              <div style="font-size:12px;opacity:.8"><?= htmlspecialchars($a['patient_email'] ?? '') ?></div>
              <div style="font-size:12px;opacity:.8"><?= htmlspecialchars($a['patient_ph'] ?? '') ?></div>
            </td>
            <td>
              <div><strong><?= htmlspecialchars($a['doctor_name'] ?? '—') ?></strong></div>
              <div style="font-size:12px;opacity:.8"><?= htmlspecialchars($a['doctor_email'] ?? '') ?></div>
              <div style="font-size:12px;opacity:.8"><?= htmlspecialchars($a['doctor_ph'] ?? '') ?></div>
            </td>
            <td><?= htmlspecialchars($date) ?></td>
            <td><?= htmlspecialchars($time) ?></td>
            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($a['status']) ?></span></td>
            <td class="mono"><?= htmlspecialchars($a['requested_at'] ?? '') ?></td>
            <td class="mono"><?= htmlspecialchars($a['updated_at'] ?? '') ?></td>
            <td class="actions">
              <a class="btn mini" href="manage_appointments.php?edit=<?= (int)$a['appointment_id'] ?>">Edit</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($editing): ?>
      <!-- Edit panel appears ONLY when ?edit=ID is present -->
      <div class="card">
        <h2>Edit Appointment</h2>
        <div class="row" style="margin-bottom:12px;">
          <div>
            <label>Patient</label>
            <input class="input" type="text" value="<?= htmlspecialchars(($editing['patient_name'] ?? '—') . ' | ' . ($editing['patient_email'] ?? '')) ?>" disabled>
          </div>
          <div>
            <label>Doctor</label>
            <input class="input" type="text" value="<?= htmlspecialchars(($editing['doctor_name'] ?? '—') . ' | ' . ($editing['doctor_email'] ?? '')) ?>" disabled>
          </div>
          <div>
            <label>Date</label>
            <input class="input" type="text" value="<?= $editing['start_dt'] ? htmlspecialchars(date('Y-m-d', strtotime($editing['start_dt']))) : '—' ?>" disabled>
          </div>
          <div>
            <label>Time</label>
            <input class="input" type="text" value="<?=
              ($editing['start_dt'] && $editing['end_dt'])
                ? htmlspecialchars(date('H:i', strtotime($editing['start_dt'])) . ' - ' . date('H:i', strtotime($editing['end_dt'])))
                : '—'
            ?>" disabled>
          </div>
        </div>

        <form method="post" class="row">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="appointment_id" value="<?= (int)$editing['appointment_id'] ?>">

          <div>
            <label>Status</label>
            <select class="input" name="status" required>
              <?php
                $curr = $editing['status'] ?? '';
                $opts = ['pending','confirmed','rejected','completed','cancelled'];
                foreach ($opts as $st) {
                  $sel = ($curr === $st) ? 'selected' : '';
                  echo "<option value=\"".htmlspecialchars($st)."\" $sel>".ucfirst($st)."</option>";
                }
              ?>
            </select>
          </div>

          <div style="grid-column:1 / -1">
            <label>Admin Note (optional)</label>
            <textarea class="input" name="admin_note" rows="3" placeholder="Notes for this appointment (internal)">
              <?= htmlspecialchars($editing['admin_note'] ?? '') ?>
            </textarea>
          </div>

          <div style="grid-column:1 / -1;display:flex;gap:10px;flex-wrap:wrap;">
            <button class="btn" type="submit">Save Changes</button>
            <a class="btn btn-dark" href="manage_appointments.php">Cancel</a>
          </div>
        </form>
      </div>
    <?php endif; ?>

  </div>
</body>
</html>
