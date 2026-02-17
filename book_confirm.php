<?php
// book_confirm.php — Review → Confirm (with Edit & Cancel)
require_once "session.php";
require_once "db.php";
require_once "helpers.php";
require_login();

if (($_SESSION['role'] ?? '') !== 'patient') redirect_role($_SESSION['role']);

// ---------- tiny helper to render the error page and exit ----------
function render_error_and_exit(string $msg): void {
  ?>
  <!doctype html>
  <html>
  <head>
    <?php head_tag("Booking Error"); ?>
    <style>
      body{ background:#f7f7fb; margin:0; font-family:'Segoe UI', Tahoma, sans-serif; }
      .wrapper{ max-width: 760px; margin:auto; padding:22px 20px; }
      .panel{ background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:16px; }
      .title{ font-size:28px; font-weight:800; margin:0 0 12px; }
      .err{ background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:12px; border-radius:8px; margin:12px 0; }
      .link{ color:#4338ca; text-decoration:none; }
    </style>
  </head>
  <body>
    <?php include "nav.php"; ?>
    <div class="wrapper">
      <div class="panel">
        <div class="title">We couldn't complete your booking</div>
        <div class="err"><?= e($msg) ?></div>
        <a class="link" href="javascript:history.back()">← Back</a>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

function display_doctor_name(string $name): string {
  // Prefix with "Dr." only if the name doesn't already start with it
  return preg_match('/^\s*dr\.?/i', $name) ? $name : "Dr." . $name;
}

/* ---------------- Patient ---------------- */
$pq = $pdo->prepare("SELECT patient_ID FROM patient WHERE user_id=? LIMIT 1");
$pq->execute([$_SESSION['user_id']]);
$patient = $pq->fetch();
$patient_id = (int)($patient['patient_ID'] ?? 0);
if (!$patient_id) { header("Location: login.php"); exit; }

/* ---------------- Inputs (from doctor_view.php) ---------------- */
$slot_id            = (int)($_REQUEST['slot_id'] ?? 0);
// Accept both doctor_id and id (from doctor_view / edit deep-link)
$doctor_id          = (int)($_REQUEST['doctor_id'] ?? $_REQUEST['id'] ?? 0);
$selected_date      = trim($_REQUEST['date'] ?? '');
$service_id         = isset($_REQUEST['service_id']) ? (int)$_REQUEST['service_id'] : 0;
$preferred_language = trim($_REQUEST['preferred_language'] ?? '');
$notes              = trim($_REQUEST['notes'] ?? '');
$confirmFlag        = isset($_POST['confirm']) ? (int)$_POST['confirm'] : 0;

if (!$slot_id || !$doctor_id || $selected_date === '') {
  render_error_and_exit("Missing required data.");
}

/* Clamp date to today..+7d */
$today  = date('Y-m-d');
$maxDay = date('Y-m-d', strtotime('+7 days'));
if ($selected_date < $today || $selected_date > $maxDay) $selected_date = $today;

/* ---------------- Fetch slot & doctor ---------------- */
$slotQ = $pdo->prepare("
  SELECT s.slot_id, s.doctor_id, s.start_dt, s.end_dt, s.status
  FROM schedule_slot s
  WHERE s.slot_id = ? AND s.doctor_id = ? AND DATE(s.start_dt) = ? AND s.start_dt > NOW()
  LIMIT 1
");
$slotQ->execute([$slot_id, $doctor_id, $selected_date]);
$slot = $slotQ->fetch();

$docQ = $pdo->prepare("SELECT doctor_ID, doctor_name FROM doctor WHERE doctor_ID=? LIMIT 1");
$docQ->execute([$doctor_id]);
$doctor = $docQ->fetch();

if (!$slot || !$doctor) {
  render_error_and_exit("That time is no longer available or doctor not found.");
}

/* ---------------- Resolve service_id robustly ---------------- */
if (!$service_id) {
  try {
    $svcQ = $pdo->prepare("SELECT service_id FROM schedule_slot WHERE slot_id=? LIMIT 1");
    $svcQ->execute([$slot_id]);
    $svcRow = $svcQ->fetch();
    if (!empty($svcRow['service_id'])) $service_id = (int)$svcRow['service_id'];
  } catch (Throwable $t) { /* ignore if column doesn't exist */ }
}
if (!$service_id) {
  $firstSvc = $pdo->query("SELECT service_ID FROM service ORDER BY service_name LIMIT 1")->fetch();
  if (!empty($firstSvc['service_ID'])) $service_id = (int)$firstSvc['service_ID'];
}

/* ---------------- Build links for Edit / Cancel ---------------- */
$editQS = array_filter([
  'id'         => $doctor_id,
  'date'       => $selected_date,
  'service_id' => $service_id ?: null,
  'language'   => $preferred_language ?: null,
  'notes'      => $notes !== '' ? $notes : null,   // prefill notes when returning
  'slot_id'    => $slot_id ?: null,                // auto-select the same time when editing
], fn($v) => !is_null($v) && $v !== '');
$editHref = 'doctor_view.php?' . http_build_query($editQS) . '#confirmForm';

$cancelQS = array_filter([
  'service_id' => $service_id ?: null,
  'language'   => $preferred_language ?: null,
  'date'       => $selected_date,
], fn($v) => !is_null($v) && $v !== '');
$cancelHref = 'book.php' . (empty($cancelQS) ? '' : ('?' . http_build_query($cancelQS)));

/* ---------------- Phase B: Commit booking ---------------- */
if ($confirmFlag === 1) {
  if (!$service_id) {
    render_error_and_exit("Service could not be determined. Please re-select.");
  }
  if ($slot['status'] !== 'available') {
    render_error_and_exit("Sorry, that time just became unavailable.");
  }

  // Language pre-validation
  $langNorm = strtolower(trim($preferred_language));
  if ($preferred_language !== '' && $langNorm !== 'all languages') {
    $chk = $pdo->prepare("
      SELECT 1
      FROM doctor_languages
      WHERE doctor_id = ?
        AND LOWER(TRIM(language)) = LOWER(TRIM(?))
      LIMIT 1
    ");
    $chk->execute([$doctor_id, $preferred_language]);
    if (!$chk->fetchColumn()) {
      render_error_and_exit(
        "This doctor does not speak " . e($preferred_language) . ". Please go back and choose another language or doctor."
      );
    }
  }

  try {
    $langArg = null;
    if ($preferred_language !== '' && $langNorm !== 'all languages') {
      $langArg = $preferred_language;
    }

    $stmt = $pdo->prepare("CALL book_appointment_with_language(?, ?, ?, ?, ?)");
    $stmt->execute([$patient_id, $slot_id, $service_id, $langArg, $notes]);

    $_SESSION['flash_success'] =
      "✅ Appointment booked with " . display_doctor_name($doctor['doctor_name']) .
      " at " . date('H:i', strtotime($slot['start_dt'])) . " - " . date('H:i', strtotime($slot['end_dt'])) .
      " on " . date('M j, Y', strtotime($selected_date)) . ". Awaiting doctor confirmation.";
    header("Location: patient.php#today");
    exit;

  } catch (PDOException $e) {
    render_error_and_exit($e->getMessage());
  }
}

/* ---------------- Phase A: Review ---------------- */
$timeLabel     = date('H:i', strtotime($slot['start_dt'])) . ' - ' . date('H:i', strtotime($slot['end_dt']));
$notes_display = trim($notes) !== '' ? nl2br(e($notes)) : '<span style="color:#6b7280">—</span>';
?>
<!doctype html>
<html>
<head>
  <?php head_tag("Confirm Appointment"); ?>
  <style>
    body{ background:#f7f7fb; margin:0; font-family:'Segoe UI', Tahoma, sans-serif; }
    .wrapper{ max-width: 880px; margin:auto; padding:22px 20px; }
    .panel{ background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:20px; }
    .title{ font-size:28px; font-weight:800; margin:0 0 12px; }
    .row{ display:flex; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px dashed #e5e7eb; }
    .row:last-child{ border-bottom:0; }
    .label{ color:#6b7280; width:40%; }
    .val{ font-weight:700; width:60%; text-align:right; }

    .section-label{ color:#6b7280; font-weight:600; margin:16px 0 8px; }
    .reason-box{
      background:#f9fafb; border:1px dashed #e5e7eb; border-radius:12px;
      padding:14px; width:100%; box-sizing:border-box; font-weight:700;
    }

    .actions{ margin-top:14px; display:flex; gap:10px; flex-wrap:wrap; }

    /* Stable black buttons for all three actions */
    .btn-stable{
      background:#111827; color:#fff; border:0; border-radius:10px;
      padding:10px 16px; cursor:pointer; font-weight:700;
      text-decoration:none; display:inline-block;
    }
    .btn-stable:hover,.btn-stable:focus,.btn-stable:active{
      background:#111827; color:#fff; box-shadow:none; outline:none;
    }
  </style>
</head>
<body>
  <?php include "nav.php"; ?>
  <div class="wrapper">
    <div class="panel">
      <div class="title">Confirm your appointment</div>

      <div class="row"><div class="label">Doctor</div><div class="val"><?= e(display_doctor_name($doctor['doctor_name'])) ?></div></div>
      <div class="row"><div class="label">Date</div><div class="val"><?= e(date('D, M j, Y', strtotime($selected_date))) ?></div></div>
      <div class="row"><div class="label">Time</div><div class="val"><?= e($timeLabel) ?></div></div>

      <div class="section-label">Reason for Visit</div>
      <div class="reason-box"><?= $notes_display ?></div>

      <form method="post" class="actions">
        <!-- carry forward everything (including notes) -->
        <input type="hidden" name="slot_id" value="<?= (int)$slot_id ?>">
        <input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>">
        <input type="hidden" name="date" value="<?= e($selected_date) ?>">
        <input type="hidden" name="service_id" value="<?= (int)$service_id ?>">
        <input type="hidden" name="preferred_language" value="<?= e($preferred_language) ?>">
        <input type="hidden" name="notes" value="<?= e($notes) ?>">
        <input type="hidden" name="confirm" value="1">

        <button type="submit" class="btn-stable">Confirm booking</button>
        <a class="btn-stable" href="<?= e($editHref) ?>">Edit</a>
        <a class="btn-stable" href="<?= e($cancelHref) ?>">Cancel</a>
      </form>
    </div>
  </div>
</body>
</html>