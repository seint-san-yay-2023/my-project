<?php
// ka23/manage_patients.php — Read + Update patients (no Create/Delete, no Action column)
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

// -------- Update handler --------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
  require_csrf($_POST['csrf'] ?? '');
  $id = (int)($_POST['patient_ID'] ?? 0);

  // collect inputs
  $patient_name        = trim($_POST['patient_name'] ?? '');
  $patient_email       = trim($_POST['patient_email'] ?? '');
  $patient_ph          = trim($_POST['patient_ph'] ?? '');
  $patient_gender      = trim($_POST['patient_gender'] ?? '');
  $patient_dob         = trim($_POST['patient_dob'] ?? '');
  $patient_address     = trim($_POST['patient_address'] ?? '');
  $patient_weight      = trim($_POST['patient_weight'] ?? '');
  $patient_height      = trim($_POST['patient_height'] ?? '');
  $patient_blood       = trim($_POST['patient_blood'] ?? '');
  $patient_condition   = trim($_POST['patient_condition'] ?? '');
  $patient_nationality = trim($_POST['patient_nationality'] ?? '');

  // validations
  if ($id <= 0) $errors[] = 'Invalid patient ID.';
  if ($patient_name === '') $errors[] = 'Name is required.';
  if ($patient_email !== '' && !filter_var($patient_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
  if ($patient_gender && !in_array($patient_gender, ['Male','Female','Other'], true)) $errors[] = 'Invalid gender.';
  if ($patient_dob && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $patient_dob)) $errors[] = 'DOB must be YYYY-MM-DD.';
  if ($patient_weight !== '' && !is_numeric($patient_weight)) $errors[] = 'Weight must be numeric.';
  if ($patient_height !== '' && !is_numeric($patient_height)) $errors[] = 'Height must be numeric.';

  if (!$errors) {
    $stmt = $pdo->prepare("
      UPDATE patient SET
        patient_name=?, patient_email=?, patient_ph=?, patient_gender=?, patient_dob=?,
        patient_address=?, patient_weight=?, patient_height=?, patient_blood=?, patient_condition=?,
        patient_nationality=?, updated_at=NOW()
      WHERE patient_ID=?
    ");
    $stmt->execute([
      $patient_name, $patient_email, $patient_ph, $patient_gender, $patient_dob,
      $patient_address, ($patient_weight === '' ? null : $patient_weight),
      ($patient_height === '' ? null : $patient_height),
      $patient_blood, $patient_condition, $patient_nationality, $id
    ]);

    // ✅ Redirect back to main list with success message
    header("Location: manage_patients.php?updated=1");
    exit;
  }
}

// -------- If redirected after save, show success --------
if (isset($_GET['updated'])) {
  $success = 'Patient updated successfully.';
}

// -------- If editing, fetch one --------
if (isset($_GET['edit'])) {
  $editId = (int)$_GET['edit'];
  if ($editId > 0) {
    $row = $pdo->prepare("SELECT * FROM patient WHERE patient_ID=? LIMIT 1");
    $row->execute([$editId]);
    $editing = $row->fetch();
    if (!$editing) {
      $errors[] = 'Patient not found.';
    }
  }
}

// -------- Search / Filter (Read) --------
$q = trim($_GET['q'] ?? '');
$params = [];
$where = '';
if ($q !== '') {
  $where = "WHERE patient_name LIKE ? OR patient_email LIKE ? OR patient_ph LIKE ? OR patient_blood LIKE ? OR patient_nationality LIKE ?";
  $like = "%$q%";
  $params = [$like,$like,$like,$like,$like];
}

$list = $pdo->prepare("
  SELECT patient_ID, patient_name, patient_gender, patient_email, patient_ph,
         patient_blood, patient_nationality, updated_at
  FROM patient
  $where
  ORDER BY updated_at DESC, patient_name ASC
  LIMIT 200
");
$list->execute($params);
$patients = $list->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Patients</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .container {padding: 26px;}
    .card {background:#fff;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);padding:20px;margin-bottom:22px;}
    h2 {margin:0 0 10px;color:#334155}
    .table {width:100%;border-collapse:collapse}
    .table th,.table td{padding:10px 12px;border-bottom:1px solid #e2e8f0}
    .table th{background:#f8fafc;text-align:left;color:#475569}
    .input, select, textarea {width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px}
    .row {display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
    .btn{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;padding:9px 14px;text-decoration:none;display:inline-block}
    .btn:hover{opacity:.95}
    .alert{padding:12px;border-radius:8px;margin-bottom:12px}
    .alert-ok{background:#ecfdf5;color:#065f46;border:1px solid #bbf7d0}
    .alert-err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
    .badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;background:#eef2ff;color:#4338ca}
  </style>
</head>
<body>
  <?php admin_nav('Patients'); ?>

  <div class="container">

    <div class="card">
      <h2>Patients</h2>
      <form id="searchForm" method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:8px;">
        <input class="input" style="min-width:260px" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search name, email, phone, blood, nationality...">
        <button class="btn" type="submit">Search</button>
        <button type="button" class="btn" style="background:#334155" id="resetBtn">Reset</button>
      </form>
    </div>

    <script>
      // ✅ Reset button: clear search field and instantly reload full list
      document.getElementById('resetBtn').addEventListener('click', function() {
        const input = document.querySelector('input[name="q"]');
        input.value = '';
        const form = document.getElementById('searchForm');
        form.submit(); // instantly refresh the same page without ?q=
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
            <th style="min-width:70px;">ID</th>
            <th style="min-width:200px;">Name</th>
            <th>Gender</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Blood</th>
            <th>Nationality</th>
            <th>Updated</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$patients): ?>
          <tr><td colspan="8">No patients found.</td></tr>
        <?php else: foreach ($patients as $p): ?>
          <tr>
            <td>#<?= (int)$p['patient_ID'] ?></td>
            <td><?= htmlspecialchars($p['patient_name']) ?></td>
            <td><?= htmlspecialchars($p['patient_gender']) ?></td>
            <td><?= htmlspecialchars($p['patient_email']) ?></td>
            <td><?= htmlspecialchars($p['patient_ph']) ?></td>
            <td><span class="badge"><?= htmlspecialchars($p['patient_blood']) ?></span></td>
            <td><?= htmlspecialchars($p['patient_nationality']) ?></td>
            <td><?= htmlspecialchars($p['updated_at']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($editing): ?>
      <!-- Edit form appears ONLY when ?edit=ID is present -->
      <div class="card">
        <h2>Edit Patient</h2>
        <form method="post" class="row">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($CSRF) ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="patient_ID" value="<?= (int)$editing['patient_ID'] ?>">

          <div>
            <label>Full Name *</label>
            <input class="input" type="text" name="patient_name" required value="<?= htmlspecialchars($editing['patient_name'] ?? '') ?>">
          </div>

          <div>
            <label>Email</label>
            <input class="input" type="email" name="patient_email" value="<?= htmlspecialchars($editing['patient_email'] ?? '') ?>">
          </div>

          <div>
            <label>Phone</label>
            <input class="input" type="text" name="patient_ph" value="<?= htmlspecialchars($editing['patient_ph'] ?? '') ?>">
          </div>

          <div>
            <label>Gender</label>
            <select class="input" name="patient_gender">
              <?php
                $g = $editing['patient_gender'] ?? '';
                $opts = ['' => 'Select', 'Male'=>'Male','Female'=>'Female','Other'=>'Other'];
                foreach ($opts as $val => $lab) {
                  $sel = ($g === $val) ? 'selected' : '';
                  echo "<option value=\"".htmlspecialchars($val)."\" $sel>".htmlspecialchars($lab)."</option>";
                }
              ?>
            </select>
          </div>

          <div>
            <label>Date of Birth (YYYY-MM-DD)</label>
            <input class="input" type="date" name="patient_dob" value="<?= htmlspecialchars($editing['patient_dob'] ?? '') ?>">
          </div>

          <div style="grid-column:1 / -1">
            <label>Address</label>
            <input class="input" type="text" name="patient_address" value="<?= htmlspecialchars($editing['patient_address'] ?? '') ?>">
          </div>

          <div>
            <label>Weight (kg)</label>
            <input class="input" type="number" step="0.1" name="patient_weight" value="<?= htmlspecialchars($editing['patient_weight'] ?? '') ?>">
          </div>

          <div>
            <label>Height (cm)</label>
            <input class="input" type="number" step="0.1" name="patient_height" value="<?= htmlspecialchars($editing['patient_height'] ?? '') ?>">
          </div>

          <div>
            <label>Blood Group</label>
            <input class="input" type="text" name="patient_blood" placeholder="e.g., A+, O-, B" value="<?= htmlspecialchars($editing['patient_blood'] ?? '') ?>">
          </div>

          <div>
            <label>Nationality</label>
            <input class="input" type="text" name="patient_nationality" value="<?= htmlspecialchars($editing['patient_nationality'] ?? '') ?>">
          </div>

          <div style="grid-column:1 / -1">
            <label>Medical Conditions / Notes</label>
            <textarea class="input" name="patient_condition" rows="3"><?= htmlspecialchars($editing['patient_condition'] ?? '') ?></textarea>
          </div>

          <div style="grid-column:1 / -1;display:flex;gap:10px;flex-wrap:wrap;">
            <button class="btn" type="submit">Update Patient</button>
            <a class="btn" style="background:#334155" href="manage_patients.php">Cancel</a>
          </div>
        </form>
      </div>
    <?php endif; ?>

  </div>
</body>
</html>
