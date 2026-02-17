<?php
require_once "session.php";
require_once "db.php";
require_once "helpers.php";
require_login();

if (($_SESSION['role'] ?? '') !== 'patient') redirect_role($_SESSION['role']);

/* Current patient */
$pq = $pdo->prepare("SELECT patient_ID FROM patient WHERE user_id=? LIMIT 1");
$pq->execute([$_SESSION['user_id']]);
$patient = $pq->fetch();
if (!$patient) { header("Location: login.php"); exit; }

/* Dropdown data */
$services = $pdo->query("SELECT service_ID, service_name FROM service ORDER BY service_name")->fetchAll();
$available_languages = ['Thai', 'English', 'Chinese', 'Myanmar'];

/* Filters */
$selected_service_id = (int)($_GET['service_id'] ?? ($services[0]['service_ID'] ?? 0));
$selected_language   = trim($_GET['language'] ?? '');
$selected_date       = $_GET['date'] ?? date('Y-m-d');

if (strtotime($selected_date) < strtotime('today') || strtotime($selected_date) > strtotime('+7 days')) {
  $selected_date = date('Y-m-d');
}

/* Query doctors that have available slots on that date */
$params = [$selected_date];
$sql = "
  SELECT DISTINCT d.doctor_ID, d.doctor_name, COUNT(s.slot_id) AS available_count
  FROM doctor d
  JOIN schedule_slot s ON s.doctor_id = d.doctor_ID
  LEFT JOIN doctor_languages dl ON dl.doctor_id = d.doctor_ID
  WHERE s.status='available'
    AND DATE(s.start_dt) = ?
    AND s.start_dt > NOW()
";

/* Optional language filter (skip 'All Languages') */
if ($selected_language !== '' && strtolower(trim($selected_language)) !== 'all languages') {
  $sql .= " AND EXISTS (
    SELECT 1
    FROM doctor_languages dl2
    WHERE dl2.doctor_id = d.doctor_ID
      AND LOWER(TRIM(dl2.language)) = LOWER(TRIM(?))
  )";
  $params[] = $selected_language;
}

$sql .= " GROUP BY d.doctor_ID, d.doctor_name ORDER BY d.doctor_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
  <?php head_tag("Book Appointment"); ?>
  <style>
    body { background:#f7f7fb; margin:0; font-family:'Segoe UI',sans-serif; }
    .wrapper { max-width:1200px; margin:auto; padding:16px 20px; }
    .page-title { font-size:24px; font-weight:700; margin-bottom:6px; }
    .page-sub { color:#6b7280; margin-bottom:12px; }

    .filters-panel { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:16px; margin-bottom:16px; }
    .filters { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; }
    @media(max-width:900px){ .filters{ grid-template-columns:1fr; } }
    .label { font-weight:600; margin-bottom:6px; display:block; }
    .input { width:100%; padding:10px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; }

    /* grid: 5 → 4 → 3 → 2 → 1 */
    .doctors-grid { display:grid; gap:16px; grid-template-columns:repeat(5,1fr); }
    @media(max-width:1400px){ .doctors-grid{ grid-template-columns:repeat(4,1fr); } }
    @media(max-width:1100px){ .doctors-grid{ grid-template-columns:repeat(3,1fr); } }
    @media(max-width:900px){ .doctors-grid{ grid-template-columns:repeat(2,1fr); } }
    @media(max-width:600px){ .doctors-grid{ grid-template-columns:1fr; } }

    .doctor-card {
      display:flex;
      flex-direction:column;
      background:#fff;
      border:2px solid #e5e7eb;
      border-radius:12px;
      padding:14px;
      transition:border-color .2s, box-shadow .2s;
      cursor:pointer;
      position:relative;
      min-height:140px;
    }
    .doctor-card:hover {
      border-color:#4338ca;
      box-shadow:0 4px 12px rgba(67,56,202,.15);
    }
    .doctor-name { font-weight:700; font-size:16px; margin-bottom:4px; }
    .avail-count { font-size:12px; color:#10b981; font-weight:700; }

    .empty { text-align:center; color:#6b7280; padding:40px; }

    /* STABLE black button: never changes color even when the card is hovered */
    .doctor-card .btn-stable {
      display:inline-block;
      background:#111827 !important;   /* black */
      color:#ffffff !important;         /* white text */
      border:0 !important;
      border-radius:10px !important;
      padding:10px 14px !important;
      font-size:13px !important;
      font-weight:700 !important;
      text-decoration:none !important;
      line-height:1 !important;
      margin-top:auto;                  /* stick to bottom of card */
      align-self:flex-start;
      box-shadow:none !important;
      user-select:none;
      transition:none !important;
    }
    .doctor-card .btn-stable:hover,
    .doctor-card .btn-stable:focus,
    .doctor-card .btn-stable:active {
      background:#111827 !important;
      color:#ffffff !important;
      box-shadow:none !important;
      transform:none !important;
      outline:none !important;
    }
  </style>
</head>
<body>
<?php include "nav.php"; ?>
<div class="wrapper">
  <div class="page-title">Book Appointment</div>
  <div class="page-sub">Select your preferred language and date to find available doctors</div>

  <div class="filters-panel">
    <form method="get" class="filters">
      <div>
        <label class="label">Service</label>
        <select name="service_id" class="input" onchange="this.form.submit()">
          <?php foreach($services as $s): ?>
            <option value="<?= (int)$s['service_ID'] ?>" <?= $selected_service_id===(int)$s['service_ID']?'selected':'' ?>>
              <?= e($s['service_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="label">Preferred Language</label>
        <select name="language" class="input" onchange="this.form.submit()">
          <option value="">All Languages</option>
          <?php foreach($available_languages as $lang): ?>
            <option value="<?= e($lang) ?>" <?= $selected_language===$lang?'selected':'' ?>><?= e($lang) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="label">Date</label>
        <input type="date" name="date" class="input" value="<?= e($selected_date) ?>"
               min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+7 days')) ?>"
               onchange="this.form.submit()">
      </div>
    </form>
  </div>

  <?php if (empty($doctors)): ?>
    <div class="empty">
      <strong>No available doctors found</strong><br>Try a different date or language
    </div>
  <?php else: ?>
    <div class="doctors-grid">
      <?php foreach ($doctors as $doc): ?>
        <?php
          // keep current filters when navigating to doctor_view
          $q = http_build_query([
            'id'         => (int)$doc['doctor_ID'],
            'date'       => $selected_date,
            'service_id' => $selected_service_id ?: null,
            'language'   => $selected_language ?: null,
          ]);
        ?>
        <div class="doctor-card" onclick="window.location.href='doctor_view.php?<?= $q ?>'">
          <div class="doctor-name">Dr.<?= e($doc['doctor_name']) ?></div>
          <div class="avail-count"><?= (int)$doc['available_count'] ?> slot(s) available</div>

          <!-- Stable black button -->
          <a href="doctor_view.php?<?= $q ?>" class="btn-stable">View Details</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>