<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

// Load doctor (and linked auth_user)
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: manage_doctor.php"); exit; }

$fetch = $pdo->prepare("
  SELECT d.*, a.user_id AS au_user_id, a.is_active AS au_active, a.role AS au_role, a.email AS au_email
  FROM doctor d
  LEFT JOIN auth_user a ON a.user_id = d.user_id
  WHERE d.doctor_ID=? LIMIT 1
");
$fetch->execute([$id]);
$doctor = $fetch->fetch();
if (!$doctor) { header("Location: manage_doctor.php"); exit; }

$errors = [];

// Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // gather
  $doctor_name = trim($_POST['doctor_name'] ?? '');
  $doctor_gender = trim($_POST['doctor_gender'] ?? '');
  $doctor_email = trim($_POST['doctor_email'] ?? '');
  $doctor_ph = trim($_POST['doctor_ph'] ?? '');
  $doctor_degree = trim($_POST['doctor_degree'] ?? '');
  $doctor_description = trim($_POST['doctor_description'] ?? '');
  $approve = isset($_POST['login_active']) ? 1 : 0;

  // validate
  if ($doctor_name === '') $errors[] = "Doctor name is required.";
  if ($doctor_email && !filter_var($doctor_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
  if ($doctor_gender && !in_array($doctor_gender, ['Male','Female','Other'], true)) $errors[] = "Invalid gender.";

  if (!$errors) {
    // update doctor
    $up = $pdo->prepare("
      UPDATE doctor SET doctor_name=?, doctor_gender=?, doctor_email=?, doctor_ph=?,
          doctor_degree=?, doctor_description=?, updated_at=NOW()
      WHERE doctor_ID=?
    ");
    $up->execute([$doctor_name, $doctor_gender, $doctor_email, $doctor_ph, $doctor_degree, $doctor_description, $id]);

    // update login active if linked and role=doctor
    if (!empty($doctor['au_user_id']) && $doctor['au_role'] === 'doctor') {
      $pdo->prepare("UPDATE auth_user SET is_active=? WHERE user_id=?")->execute([$approve, (int)$doctor['au_user_id']]);
    }

    $_SESSION['ok'] = 'Doctor updated successfully.';
    header("Location: manage_doctor.php");
    exit;
  } else {
    // keep posted values for re-render
    $doctor = array_merge($doctor, [
      'doctor_name' => $doctor_name,
      'doctor_gender' => $doctor_gender,
      'doctor_email' => $doctor_email,
      'doctor_ph' => $doctor_ph,
      'doctor_degree' => $doctor_degree,
      'doctor_description' => $doctor_description,
      'au_active' => $approve
    ]);
  }
}

require_once __DIR__ . '/admin_nav.php'; // include definition only
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit Doctor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="assets/style.css" rel="stylesheet">
  <style>
    .container{padding:26px}
    .card{background:#fff;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);padding:18px;margin-bottom:20px}
    .input,select,textarea{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px}
    .btn{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:8px;padding:9px 14px;text-decoration:none;display:inline-block;cursor:pointer}
    .btn:hover{opacity:.95}
    .alert-err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px;border-radius:8px;margin-bottom:12px}
    .note{font-size:13px;color:#64748b}
    .pill{display:inline-block;padding:3px 10px;border-radius:999px;background:#eef2ff;color:#4338ca;font-size:12px}
  </style>
</head>
<body>
  <?php admin_nav('Edit Doctor'); ?>

  <div class="container">
    <div class="card">
      <h2>Edit Doctor #<?= (int)$doctor['doctor_ID'] ?></h2>

      <?php if ($errors): ?>
        <div class="alert-err">
          <ul style="margin:0 0 0 18px"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form method="post">
        <label>Full Name *</label>
        <input class="input" type="text" name="doctor_name" required value="<?= htmlspecialchars($doctor['doctor_name'] ?? '') ?>">

        <label>Gender</label>
        <select class="input" name="doctor_gender">
          <?php
            $g = $doctor['doctor_gender'] ?? '';
            foreach ([''=>'Select','Male'=>'Male','Female'=>'Female','Other'=>'Other'] as $v=>$l) {
              $sel = ($g === $v) ? 'selected' : '';
              echo "<option value=\"".htmlspecialchars($v)."\" $sel>".htmlspecialchars($l)."</option>";
            }
          ?>
        </select>

        <label>Email</label>
        <input class="input" type="email" name="doctor_email" value="<?= htmlspecialchars($doctor['doctor_email'] ?? '') ?>">

        <label>Phone</label>
        <input class="input" type="text" name="doctor_ph" value="<?= htmlspecialchars($doctor['doctor_ph'] ?? '') ?>">

        <label>Degree</label>
        <input class="input" type="text" name="doctor_degree" value="<?= htmlspecialchars($doctor['doctor_degree'] ?? '') ?>">

        <label>Description</label>
        <textarea class="input" name="doctor_description" rows="3"><?= htmlspecialchars($doctor['doctor_description'] ?? '') ?></textarea>

        <div style="margin-top:10px">
          <label>Login / Account</label>
          <?php if (!empty($doctor['au_user_id']) && $doctor['au_role'] === 'doctor'): ?>
            <div class="note" style="margin:6px 0 10px">
              Linked user: <span class="pill">user_id #<?= (int)$doctor['au_user_id'] ?></span>
              <?php if (!empty($doctor['au_email'])): ?> • Email: <strong><?= htmlspecialchars($doctor['au_email']) ?></strong><?php endif; ?>
            </div>
            <label style="display:inline-flex;align-items:center;gap:8px;margin-top:4px">
              <input type="checkbox" name="login_active" <?= ((int)($doctor['au_active'] ?? 0) === 1) ? 'checked' : '' ?>>
              Approved (auth_user.is_active)
            </label>
          <?php else: ?>
            <div class="note">No linked login for this doctor. Approval is disabled.</div>
          <?php endif; ?>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">
          <button class="btn" type="submit">Save Changes</button>
          <a class="btn" style="background:#334155" href="manage_doctor.php">Back to Doctors</a>
          <a class="btn" style="background:#475569" href="manage_doctor.php">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
