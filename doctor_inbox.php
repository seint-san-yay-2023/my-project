<?php
require_once "session.php"; require_once "db.php"; require_once "helpers.php";
require_login();
if ($_SESSION['role'] !== 'doctor') redirect_role($_SESSION['role']);

$POOL_DOCTOR_ID = 9999;
$doctor_id = (int)$pdo->query("SELECT doctor_ID FROM doctor WHERE user_id=".(int)$_SESSION['user_id']." LIMIT 1")->fetchColumn();

// Unassigned appts (pool) happening today and in future (TIME-only model)
$stmt = $pdo->prepare("
  SELECT a.appointment_id, a.service_id, p.patient_name, s.start_dt, s.end_dt
  FROM appointment a
  JOIN schedule_slot s ON s.slot_id = a.slot_id
  JOIN patient p ON p.patient_ID = a.patient_id
  WHERE s.doctor_id = ?
    AND s.start_dt >= CURTIME()
  ORDER BY s.start_dt
");
$stmt->execute([$POOL_DOCTOR_ID]);
$reqs = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head><?php head_tag("Doctor Inbox"); ?></head>
<body>
<?php include "nav.php"; ?>
<div class="wrapper">
  <h3>Unassigned Requests</h3>
  <div class="list">
    <?php if (!$reqs): ?>
      <div class="item"><div class="left"><strong>No pending requests</strong></div></div>
    <?php else: foreach ($reqs as $r): ?>
      <div class="item">
        <div class="left">
          <div><strong><?= e($r['patient_name']) ?></strong></div>
          <div class="meta">🕒 <?= e(substr($r['start_dt'],0,5)) ?> - <?= e(substr($r['end_dt'],0,5)) ?></div>
        </div>
        <div class="actions">
          <a class="btn-sm" href="doctor_claim.php?appointment_id=<?= (int)$r['appointment_id'] ?>">Accept</a>
          <!-- Decline can be a no-op or a separate page; since you said there will always be an accept, this is optional -->
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
</body>
</html>
