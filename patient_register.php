<?php
require_once "db.php"; 
require_once "session.php"; 
require_once "helpers.php";

$err = "";
$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";
  $dob = trim($_POST["dob"] ?? "");
  $gender = trim($_POST["gender"] ?? "");

  if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$password || !$dob || !$gender) {
    $err = "Please fill all fields correctly.";
  } else {
    // Check duplicate email
    $st = $pdo->prepare("SELECT user_id FROM auth_user WHERE email=?");
    $st->execute([$email]);
    if ($st->fetch()) {
      $err = "Email already registered.";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $st = $pdo->prepare("INSERT INTO auth_user(email,password_hash,role,is_active,created_at) VALUES(?,?,?,?,NOW())");
      $st->execute([$email,$hash,'patient',1]);
      
      // Save patient details
      $uid = $pdo->lastInsertId();
      $st2 = $pdo->prepare("INSERT INTO patient(user_id,patient_name,patient_email,patient_gender,patient_dob,created_at) VALUES(?,?,?,?,?,NOW())");
      $st2->execute([$uid,$name,$email,$gender,$dob]);
      
      $msg = "Signup successful! You can now log in.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Sign Up - 24/7 Online Medical Service</title>
  <style>
    * {
      margin: 0; padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
    }

    .container {
      background: white;
      width: 100%;
      max-width: 380px;
      border-radius: 15px;
      padding: 30px 25px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
      text-align: center;
      animation: fadeIn 0.6s ease-in-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-15px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .logo img {
      width: 60px;
      margin-bottom: 8px;
    }

    .logo h1 {
      color: #2d3748;
      margin-bottom: 5px;
      font-size: 22px;
    }

    .logo p {
      color: #718096;
      font-size: 14px;
      margin-bottom: 20px;
    }

    .form-group {
      text-align: left;
      margin-bottom: 14px;
    }

    .form-group label {
      display: block;
      color: #4a5568;
      font-weight: 600;
      margin-bottom: 5px;
      font-size: 14px;
    }

    .form-group input, .form-group select {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #cbd5e0;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: 0.2s;
    }

    .form-group input:focus, .form-group select:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 2px rgba(102,126,234,0.3);
    }

    button {
      width: 100%;
      padding: 10px;
      border: none;
      border-radius: 8px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
      margin-top: 8px;
    }

    button:hover {
      transform: scale(1.02);
      box-shadow: 0 5px 15px rgba(102,126,234,0.4);
    }

    p.note {
      margin-top: 15px;
      font-size: 13px;
      color: #4a5568;
    }

    p.note a {
      color: #667eea;
      text-decoration: none;
      font-weight: 600;
    }

    p.note a:hover {
      text-decoration: underline;
    }

    .message {
      margin-top: 10px;
      font-weight: 500;
      font-size: 14px;
    }

    .message.error { color: #e53e3e; }
    .message.success { color: #38a169; }

    @media (max-width: 480px) {
      .container {
        margin: 15px;
        padding: 25px 20px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="logo">
      <img src="image/logo.jpg" alt="logo"/>
      <h1>Patient Sign Up</h1>
      <p>Join our telemedicine platform</p>
    </div>

    <form method="post">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="name" placeholder="Enter your full name" required>
      </div>

      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="Enter your email" required>
      </div>

      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Create a password" required>
      </div>

      <div class="form-group">
        <label>Date of Birth</label>
        <input type="date" name="dob" required>
      </div>

      <div class="form-group">
        <label>Gender</label>
        <select name="gender" required>
          <option value="">Select</option>
          <option>Male</option>
          <option>Female</option>
          <option>Other</option>
        </select>
      </div>

      <button type="submit">Create Account</button>
    </form>

    <?php if($err): ?>
      <p class="message error"><?= e($err) ?></p>
    <?php endif; ?>
    <?php if($msg): ?>
      <p class="message success"><?= e($msg) ?></p>
    <?php endif; ?>

    <p class="note">Already have an account? <a href="login.php">Login</a></p>
  </div>
</body>
</html>
