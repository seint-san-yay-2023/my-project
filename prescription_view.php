<?php
require_once "session.php";
require_once "db.php";
require_once "helpers.php";
require_login();
if (($_SESSION['role'] ?? '') !== 'doctor') redirect_role($_SESSION['role']);

$rx_id = (int)($_GET['id'] ?? 0);
if (!$rx_id) { header("Location: doctor_patients.php"); exit; }

/* Current doctor */
$dStmt = $pdo->prepare("SELECT doctor_ID, doctor_name, doctor_degree, doctor_ph, doctor_email FROM doctor WHERE user_id = ? LIMIT 1");
$dStmt->execute([$_SESSION['user_id']]);
$doctor = $dStmt->fetch();
$doctor_id   = (int)($doctor['doctor_ID'] ?? 0);
$displayName = $doctor['doctor_name'] ?? ($_SESSION['email'] ?? 'Doctor');
if (!$doctor_id) { header("Location: login.php"); exit; }

/* Load prescription + ensure it belongs to this doctor */
$rxStmt = $pdo->prepare("
  SELECT pr.*, p.patient_name, p.patient_dob, p.patient_gender,
         a.appointment_id, a.service_id, a.preferred_language,
         s.start_dt, s.end_dt,
         sv.service_name
  FROM prescription pr
  JOIN patient p        ON p.patient_ID = pr.patient_ID
  LEFT JOIN appointment a ON a.appointment_id = pr.appointment_ID
  LEFT JOIN schedule_slot s ON s.slot_id = a.slot_id
  LEFT JOIN service sv   ON sv.service_ID = a.service_id
  WHERE pr.prescription_ID = ? AND pr.doctor_ID = ?
  LIMIT 1
");
$rxStmt->execute([$rx_id, $doctor_id]);
$rx = $rxStmt->fetch();
if (!$rx) {
  $_SESSION['flash_error'] = "Prescription not found or not yours.";
  header("Location: doctor_patients.php"); exit;
}

/* Load items */
$itStmt = $pdo->prepare("
  SELECT item_id, medicine_name, dosage, instructions, duration_days
  FROM prescription_items
  WHERE prescription_ID = ?
  ORDER BY item_id
");
$itStmt->execute([$rx_id]);
$items = $itStmt->fetchAll();

/* Optional fields */
$rx_description = array_key_exists('prescription_description', $rx) ? (string)($rx['prescription_description'] ?? '') : '';
$rx_diagnosis   = array_key_exists('diagnosis', $rx) ? (string)($rx['diagnosis'] ?? '') : '';

/* Info */
$clinicName   = "Online Medical Service";
$clinicAddr   = "Bangkok, Thailand";
$clinicPhone  = $doctor['doctor_ph']    ?? '';
$clinicEmail  = $doctor['doctor_email'] ?? '';
$doctorLine   = $doctor['doctor_name'] . (!empty($doctor['doctor_degree']) ? ", " . $doctor['doctor_degree'] : "");
$rxDate       = !empty($rx['prescription_date']) ? date('Y-m-d', strtotime($rx['prescription_date'])) : date('Y-m-d');
$apptTimeLine = $rx['start_dt'] ? (date('Y-m-d H:i', strtotime($rx['start_dt'])) . " – " . date('H:i', strtotime($rx['end_dt']))) : '-';
?>
<!doctype html>
<html>
<head>
  <?php head_tag("Prescription #".$rx_id); ?>
  <link rel="stylesheet" href="styles.css">
  <style>
    html, body { margin:0; }
    body { padding-top:0 !important; background:#f7f7fb; color:#111827; }
    .wrapper { max-width: 900px; margin: 0 auto; padding: 20px; }

    .rx-card {
      background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:22px;
      box-shadow: 0 3px 10px rgba(0,0,0,.04);
    }

    .rx-header {
      display:flex; align-items:center; gap:16px; border-bottom:1px solid #e5e7eb; padding-bottom:14px; margin-bottom:14px;
    }
    .rx-logo {
      width:56px; height:56px; border-radius:12px; background:#eef2ff; display:flex; align-items:center; justify-content:center;
      font-weight:700;
    }
    .rx-headlines { display:flex; flex-direction:column; }
    .rx-title { font-size:20px; font-weight:800; line-height:1.2; }
    .rx-sub   { color:#6b7280; font-size:13px; }

    .rx-meta { display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-top:10px; }
    @media (max-width:700px){ .rx-meta{ grid-template-columns:1fr; } }
    .meta-block {
      background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px; padding:12px;
      font-size:14px;
    }
    .meta-block strong { display:inline-block; min-width:130px; }

    .section-title { margin:16px 0 8px; font-weight:700; }
    .muted { color:#6b7280; }

    table.rx-items { width:100%; border-collapse:collapse; margin-top:6px; }
    table.rx-items th, table.rx-items td { border:1px solid #e5e7eb; padding:8px; font-size:14px; vertical-align:top; }
    table.rx-items th { background:#f3f4f6; text-align:left; }

    .rx-footer {
      display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-top:24px;
    }
    .sig { text-align:right; }
    .sig .line { width:220px; height:1px; background:#d1d5db; margin:34px 0 6px  auto; }
    .sig .name { font-weight:700; }

    /* Buttons */
    .btnbar { display:flex; gap:10px; justify-content:flex-end; margin-bottom:12px; }
    .btn {
      border-radius:10px;
      padding:10px 14px;
      text-decoration:none;
      display:inline-block;
      font-weight:600;
      transition:all .2s ease;
    }
    .btn.back {
      background:#4b5563;
      color:#fff;
    }
    .btn.back:hover { background:#374151; }

    .btn.edit {
      background:linear-gradient(135deg,#6366f1 0%,#8b5cf6 100%);
      color:#fff;
    }
    .btn.edit:hover { background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); transform:translateY(-2px); }

    .btn.print {
      background:#2563eb;
      color:#fff;
    }
    .btn.print:hover { background:#1d4ed8; }

    /* Print */
    @media print {
      body { background:#fff; }
      .btnbar, nav { display:none !important; }
      .wrapper { max-width:100%; padding:0; }
      .rx-card { border:none; box-shadow:none; border-radius:0; }
    }
  </style>
</head>
<body>
  <?php include "nav.php"; ?>

  <div class="wrapper">
    <div class="btnbar">
      <a class="btn back" href="doctor_patients.php?patient_id=<?= (int)$rx['patient_ID'] ?>">← Back to Patient</a>
      <a class="btn edit" href="prescription_edit.php?appointment_id=<?= (int)$rx['appointment_ID'] ?>">Edit</a>
      <a class="btn print" href="#" onclick="window.print();return false;">Print</a>
    </div>

    <div class="rx-card">
      <div class="rx-header">
        <div class="rx-logo">Rx</div>
        <div class="rx-headlines">
          <div class="rx-title"><?= e($clinicName) ?></div>
          <div class="rx-sub">
            <?= e($clinicAddr) ?>
            <?php if ($clinicPhone): ?>&nbsp;•&nbsp;Tel: <?= e($clinicPhone) ?><?php endif; ?>
            <?php if ($clinicEmail): ?>&nbsp;•&nbsp;Email: <?= e($clinicEmail) ?><?php endif; ?>
          </div>
        </div>
      </div>

      <div class="rx-meta">
        <div class="meta-block">
          <div><strong>Patient:</strong> <?= e($rx['patient_name']) ?></div>
          <div><strong>DOB:</strong> <?= e($rx['patient_dob'] ?? '-') ?></div>
          <div><strong>Gender:</strong> <?= e($rx['patient_gender'] ?? '-') ?></div>
        </div>
        <div class="meta-block">
          <div><strong>Prescription No.:</strong> #<?= (int)$rx_id ?></div>
          <div><strong>Date:</strong> <?= e($rxDate) ?></div>
          <div><strong>Doctor:</strong> <?= e($doctorLine) ?></div>
        </div>
      </div>

      <div class="meta-block" style="margin-top:12px;">
        <div><strong>Service:</strong> <?= e($rx['service_name'] ?: 'Appointment') ?></div>
        <div><strong>Consultation Time:</strong> <?= e($apptTimeLine) ?></div>
        <div><strong>Preferred Language:</strong> <?= e($rx['preferred_language'] ?: '-') ?></div>
      </div>

      <?php if ($rx_diagnosis !== ''): ?>
        <div class="section-title">Diagnosis</div>
        <div class="meta-block"><?= nl2br(e($rx_diagnosis)) ?></div>
      <?php endif; ?>

      <?php if ($rx_description !== ''): ?>
        <div class="section-title">General Notes / Instructions</div>
        <div class="meta-block"><?= nl2br(e($rx_description)) ?></div>
      <?php endif; ?>

      <div class="section-title">Medications</div>
      <?php if (!$items): ?>
        <div class="muted">No medications recorded.</div>
      <?php else: ?>
        <table class="rx-items">
          <thead>
            <tr>
              <th style="width:28%;">Medicine</th>
              <th style="width:16%;">Dosage</th>
              <th>Instructions</th>
              <th style="width:12%;">Duration (days)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><strong><?= e($it['medicine_name']) ?></strong></td>
                <td><?= e($it['dosage']) ?></td>
                <td><?= nl2br(e($it['instructions'])) ?></td>
                <td><?= e($it['duration_days']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <div class="rx-footer">
        <div class="muted">
          * Take medicines exactly as directed. Return or seek urgent care if symptoms worsen or allergic reactions occur.
        </div>
        <div class="sig">
          <div class="line"></div>
          <div class="name"><?= e($doctorLine) ?></div>
          <div class="muted">Signature</div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>