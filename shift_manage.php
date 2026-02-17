<?php
// shift_manage.php — Doctor manages today's shift and slots

require_once "session.php";
require_once "db.php";
require_once "helpers.php";

require_login();
if (($_SESSION['role'] ?? '') !== 'doctor') {
  redirect_role($_SESSION['role'] ?? '');
  exit;
}

/* ---------- Current doctor ---------- */
$st = $pdo->prepare("SELECT doctor_ID, doctor_name FROM doctor WHERE user_id = ? LIMIT 1");
$st->execute([$_SESSION['user_id']]);
$doc = $st->fetch();
$doctor_id = (int)($doc['doctor_ID'] ?? 0);
if (!$doctor_id) { header("Location: login.php"); exit; }

/* ---------- DB date/time (server truth) ---------- */
$row   = $pdo->query("SELECT NOW() AS now_dt, CURDATE() AS today")->fetch();
$nowDt = $row['now_dt'];
$today = $row['today'];

/* ---------- Flash messages ---------- */
$ok  = $_SESSION['flash_success'] ?? '';
$err = $_SESSION['flash_error']  ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

/* ---------- Save shift ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $start = trim($_POST['shift_start'] ?? '');
    $end   = trim($_POST['shift_end']   ?? '');

    if (!preg_match('/^\d{2}:\d{2}$/', $start)) throw new Exception("Invalid start time (HH:MM).");
    if (!preg_match('/^\d{2}:\d{2}$/', $end))   throw new Exception("Invalid end time (HH:MM).");

    $start_dt = "$today $start:00";  // DATETIME for today
    $end_dt   = "$today $end:00";

    if (strtotime($end_dt) <= strtotime($start_dt)) {
      throw new Exception("End time must be after start time.");
    }

    $pdo->beginTransaction();

    // Insert a fresh shift row; your trigger can (re)generate/flip slots for this range
    $pdo->prepare("
      INSERT INTO doctor_shift (doctor_id, shift_start, shift_end, is_active, created_at)
      VALUES (?, ?, ?, 1, NOW())
    ")->execute([$doctor_id, $start_dt, $end_dt]);

    // 1) Block ALL of today's slots that are OUTSIDE the new range (unless already booked)
    $pdo->prepare("
      UPDATE schedule_slot
      SET status = 'blocked'
      WHERE doctor_id = ?
        AND DATE(start_dt) = ?
        AND (start_dt < ? OR end_dt > ?)
        AND status IN ('available','held')
    ")->execute([$doctor_id, $today, $start_dt, $end_dt]);

    // 2) Ensure all slots INSIDE the new range are available (don't touch booked)
    $pdo->prepare("
      UPDATE schedule_slot
      SET status = 'available'
      WHERE doctor_id = ?
        AND DATE(start_dt) = ?
        AND start_dt >= ?
        AND end_dt <= ?
        AND status <> 'booked'
    ")->execute([$doctor_id, $today, $start_dt, $end_dt]);

    $pdo->commit();

    $_SESSION['flash_success'] = "New shift saved for today ($start – $end). Slots updated.";
    header("Location: shift_manage.php"); exit;

  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash_error'] = $e->getMessage();
    header("Location: shift_manage.php"); exit;
  }
}

/* ---------- List TODAY's slots only ---------- */
$slots = $pdo->prepare("
  SELECT DATE_FORMAT(start_dt,'%H:%i') AS s,
         DATE_FORMAT(end_dt,'%H:%i')   AS e,
         status
  FROM schedule_slot
  WHERE doctor_id = ?
    AND DATE(start_dt) = CURDATE()
  ORDER BY start_dt
");
$slots->execute([$doctor_id]);
$list = $slots->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <title>Manage Today’s Shift</title>
  <style>
    *{box-sizing:border-box;font-family:"Segoe UI",Arial,sans-serif;margin:0;padding:0}
    body{background:#f7f7fb;min-height:100vh}
    .navspace{margin-bottom:8px}
    .wrap{max-width:900px;margin:0 auto;padding:24px}
    .panel{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;margin-bottom:16px}
    .row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
    .input{width:100%;padding:10px 12px;border:1px solid #e5e7eb;border-radius:10px}
    /* Stable black button */
    .btn-stable{
      background:#111827;color:#fff;border:0;border-radius:10px;
      padding:10px 14px;cursor:pointer;font-weight:700;text-decoration:none;display:inline-block
    }
    .btn-stable:hover,.btn-stable:focus,.btn-stable:active{
      background:#111827;color:#fff;box-shadow:none;outline:none
    }
    .muted{color:#6b7280}
    .ok{background:#ecfdf5;border:1px solid #10b981;color:#065f46;padding:10px 14px;border-radius:10px;margin-bottom:12px}
    .err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:10px;margin-bottom:12px}
    .slots{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
    .chip{padding:8px 10px;border:1px solid #e5e7eb;border-radius:10px;background:#fff;display:flex;justify-content:space-between}
    .badge{padding:2px 8px;border-radius:999px;font-size:.8rem;color:#fff}
    .badge.available{background:#166534}
    .badge.held{background:#6b7280}
    .badge.blocked{background:#6b7280}
    .badge.booked{background:#1e3a8a}
    .badge.completed{background:#065f46}
    .badge.expired{background:#991b1b}
  </style>
</head>
<body>
  <div class="navspace">
    <?php include "nav.php"; ?>
  </div>

  <div class="wrap">
    <div class="panel">
      <div class="row" style="justify-content:space-between;margin-bottom:10px">
        <h2>Manage Today’s Shift</h2>
        <div class="muted"><?=htmlspecialchars($today)?> · Server: <?=htmlspecialchars(date('H:i', strtotime($nowDt)))?></div>
      </div>

      <?php if($ok): ?><div class="ok"><?=htmlspecialchars($ok)?></div><?php endif; ?>
      <?php if($err): ?><div class="err"><?=htmlspecialchars($err)?></div><?php endif; ?>

      <form method="post" class="panel">
        <div class="row">
          <div style="flex:1;min-width:180px">
            <label><strong>Start time</strong></label>
            <input class="input" type="time" name="shift_start" step="1800" value="09:00" required>
          </div>
          <div style="flex:1;min-width:180px">
            <label><strong>End time</strong></label>
            <input class="input" type="time" name="shift_end" step="1800" value="17:00" required>
          </div>
        </div>
        <div class="row" style="justify-content:space-between;margin-top:10px">
          <span class="muted">Saving inserts a new shift; today’s slots outside the range are blocked automatically.</span>
          <button class="btn-stable" type="submit">Save shift</button>
        </div>
      </form>
    </div>

    <div class="panel">
      <h3 style="margin-bottom:10px">Today’s Slots</h3>
      <?php if (!$list): ?>
        <p class="muted">No slots for today yet.</p>
      <?php else: ?>
        <div class="slots">
          <?php foreach ($list as $s): ?>
            <div class="chip">
              <span><?=htmlspecialchars($s['s'])?>–<?=htmlspecialchars($s['e'])?></span>
              <span class="badge <?=htmlspecialchars($s['status'])?>"><?=htmlspecialchars($s['status'])?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>