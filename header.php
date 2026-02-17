<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>24/7 Online Medical Service - Admin</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="logo">
            <img src="https://img.icons8.com/color/64/stethoscope.png" alt="logo">
            <h1>Admin Dashboard</h1>
        </div>
        <nav>
            <a href="admindashboard.php">Dashboard</a>
            <a href="manage_users.php">Users</a>
            <a href="manage_doctors.php">Doctors</a>
            <a href="manage_patients.php">Patients</a>
            <a href="manage_appointments.php">Appointments</a>
            <a href="reports.php">Reports</a>
        </nav>
        <div class="user-area">
            <span class="username"><?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>
    <main class="content">
