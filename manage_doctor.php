<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

// Flash helpers
function flash(string $key, string $val = null) {
  if ($val === null) { $v = $_SESSION[$key] ?? ''; unset($_SESSION[$key]); return $v; }
  $_SESSION[$key] = $val;
}

// Toggle via GET (approve/unapprove)
if (isset($_GET['toggle'])) {
  $uid = (int)$_GET['toggle'];
  $q = $pdo->prepare("SELECT is_active FROM auth_user WHERE user_id=? AND role='doctor' LIMIT 1");
  $q->execute([$uid]);
  if ($row = $q->fetch()) {
    $new = $row['is_active'] ? 0 : 1;
    $u = $pdo->prepare("UPDATE auth_user SET is_active=? WHERE user_id=?");
    $u->execute([$new, $uid]);
    flash('ok', $new ? 'Doctor approved.' : 'Doctor set to inactive.');
  } else {
    flash('ok', 'No linked login found for that doctor.');
  }
  header("Location: manage_doctor.php");
  exit;
}

// Fetch list
$sql = "
  SELECT d.doctor_ID, d.doctor_name, d.doctor_gender, d.doctor_email, d.doctor_ph,
         d.doctor_degree, d.updated_at,
         a.user_id, a.is_active
  FROM doctor d
  LEFT JOIN auth_user a ON a.user_id = d.user_id AND a.role='doctor'
  ORDER BY d.updated_at DESC, d.doctor_name ASC
";
$list = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$success = flash('ok');

require_once __DIR__ . '/admin_nav.php'; // include definition only
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Manage Doctors</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .container{padding:26px}
    .card{background:#fff;border-radius:12px;box-shadow:0 3px 10px rgba(0,0,0,.08);padding:18px;margin-bottom:20px}
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{padding:10px;border-bottom:1px solid #e2e8f0}
    .table th{background:#f8fafc;text-align:left}
    .btn{padding:7px 12px;border-radius:8px;text-decoration:none;border:none;cursor:pointer;color:#fff;background:linear-gradient(135deg,#667eea,#764ba2)}
    .btn:hover{opacity:.92}
    .badge-active{background:#dcfce7;color:#166534;padding:4px 10px;border-radius:8px;font-size:13px}
    .badge-inactive{background:#fee2e2;color:#991b1b;padding:4px 10px;border-radius:8px;font-size:13px}
    .alert-success{background:#ecfdf5;color:#065f46;border:1px solid #bbf7d0;padding:10px;border-radius:8px;margin:16px 0}
  </style>
</head>
<body>
  <?php admin_nav('Manage Doctors'); ?>

  <div class="container">
    <div class="card">
      <h2>Doctors</h2>
      <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <div style="overflow:auto">
        <table class="table">
          <thead>
            <tr>
              <th style="min-width:70px">ID</th>
              <th style="min-width:180px">Name</th>
              <th>Gender</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Degree</th>
              <th>Status</th>
              <th style="min-width:200px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$list): ?>
              <tr><td colspan="8">No doctors found.</td></tr>
            <?php else: foreach ($list as $d): ?>
              <tr>
                <td>#<?= (int)$d['doctor_ID'] ?></td>
                <td><?= htmlspecialchars($d['doctor_name']) ?></td>
                <td><?= htmlspecialchars($d['doctor_gender']) ?></td>
                <td><?= htmlspecialchars($d['doctor_email']) ?></td>
                <td><?= htmlspecialchars($d['doctor_ph']) ?></td>
                <td><?= htmlspecialchars($d['doctor_degree']) ?></td>
                <td>
                  <?php if ($d['user_id'] && (int)$d['is_active'] === 1): ?>
                    <span class="badge-active">Active</span>
                  <?php elseif ($d['user_id']): ?>
                    <span class="badge-inactive">Inactive</span>
                  <?php else: ?>
                    <span class="badge-inactive" style="opacity:.8">No login</span>
                  <?php endif; ?>
                </td>
                <td style="display:flex;gap:8px;flex-wrap:wrap">
                  <a class="btn" href="doctor_edit.php?id=<?= (int)$d['doctor_ID'] ?>">Edit</a>
                  <?php if ($d['user_id']): ?>
                    <a class="btn" href="manage_doctor.php?toggle=<?= (int)$d['user_id'] ?>">
                      <?= (int)$d['is_active'] ? 'Unapprove' : 'Approve' ?>
                    </a>
                  <?php else: ?>
                    <button class="btn" disabled title="No linked auth_user">Approve</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
