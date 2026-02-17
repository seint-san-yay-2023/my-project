<?php
require_once "session.php";
require_once "db.php";

// If already logged in, go straight to your dashboard
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
  redirect_role($_SESSION['role']);
}

$err = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";
  $role = $_POST["role"] ?? "patient"; // optional role tab on login UI

  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    $err = "Enter a valid email and password.";
  } else {
    // You can include role in the WHERE clause if your login is role-specific
    $st = $pdo->prepare("SELECT user_id, email, password_hash, role, is_active FROM auth_user WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u) {
      $err = "Account not found.";
    } elseif (!$u['is_active']) {
      $err = "Account is inactive. Please contact support.";
    } elseif (!password_verify($password, $u['password_hash'])) {
      $err = "Incorrect password.";
    } else {
      // Success: set session safely
      session_regenerate_id(true);
      $_SESSION['user_id'] = (int)$u['user_id'];
      $_SESSION['email']   = $u['email'];
      $_SESSION['role']    = $u['role'];

      // If we were headed somewhere protected (e.g., book_doctor.php), go there
      $go = $_SESSION['redirect_after_login'] ?? '';
      unset($_SESSION['redirect_after_login']);
      if ($go) {
        header("Location: " . $go);
        exit;
      }
      // Otherwise go by role
      redirect_role($_SESSION['role']);
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <link rel="stylesheet" href="styles.css">
  <title>HealthConnect - Login</title>
</head>
<body>
  <div class="container" style="max-width:400px;margin:8vh auto;">
    <div class="logo" style="text-align:center;margin-bottom:18px;">
      <h1>HealthConnect</h1>
      <p>Your telemedicine platform</p>
    </div>
    <?php if($err): ?><div class="err" style="margin-bottom:10px"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="post">
      <!-- if you have role tabs in your UI, keep them -->
      <div class="form-group">
        <label>Email</label>
        <input class="input" type="email" name="email" placeholder="Enter your email" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input class="input" type="password" name="password" placeholder="Enter your password" required>
      </div>
      <button type="submit">Sign In</button>
    </form>
  </div>
</body>
</html>
