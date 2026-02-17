
<?php require_once "session.php"; require_once "helpers.php"; require_login();
if ($_SESSION['role'] !== 'admin') redirect_role($_SESSION['role']);
?>
<!doctype html>
<html>
<head><?php head_tag("Admin Dashboard"); ?></head>
<body>
<?php nav(); ?>
<div class="container">
  <div class="card">
    <h2>Admin Dashboard</h2>
    <p class="help">Activate/deactivate accounts, view metrics, and manage services.</p>
    <div class="actions"><a class="btn" href="logout.php">Log out</a></div>
  </div>
</div>
</body>
</html>
