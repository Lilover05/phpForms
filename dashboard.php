<?php 
require_once __DIR__ . "/functions.php";
session_start();

// Require login to access dashboard
requireLogin();

$currentUser = getCurrentUser();

if (!$currentUser) {
    $_SESSION['error'] = "Unable to retrieve user information";
    redirect("./login.php");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - User Authentication</title>
    <link rel="stylesheet" href="style.css?v=2">
    <script src="main.js" defer></script>
</head>
<body>

<section>

    <?php require_once "./templates/notice.php" ?>

    <div class="dashboard-header">
        <h1>Welcome, <?= htmlspecialchars($currentUser['full_name']) ?>!</h1>
        <div class="user-info">
            <span class="role-badge role-<?= $currentUser['role'] ?>">
                <?= strtoupper($currentUser['role']) ?>
            </span>
        </div>
    </div>

    <div class="dashboard-content">
        
        <div class="user-card">
            <h2>Your Profile Information</h2>
            <div class="profile-info">
                <div class="info-row">
                    <strong>Full Name:</strong>
                    <span><?= htmlspecialchars($currentUser['full_name']) ?></span>
                </div>
                <div class="info-row">
                    <strong>Email:</strong>
                    <span><?= htmlspecialchars($currentUser['email']) ?></span>
                </div>
                <div class="info-row">
                    <strong>Role:</strong>
                    <span><?= ucfirst($currentUser['role']) ?></span>
                </div>
                <?php if ($currentUser['gender']): ?>
                <div class="info-row">
                    <strong>Gender:</strong>
                    <span><?= ucfirst(str_replace('_', ' ', $currentUser['gender'])) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($currentUser['phone_number']): ?>
                <div class="info-row">
                    <strong>Phone:</strong>
                    <span><?= htmlspecialchars($currentUser['phone_number']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($currentUser['address']): ?>
                <div class="info-row">
                    <strong>Address:</strong>
                    <span><?= htmlspecialchars($currentUser['address']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($currentUser['place_of_birth']): ?>
                <div class="info-row">
                    <strong>Place of Birth:</strong>
                    <span><?= htmlspecialchars($currentUser['place_of_birth']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($currentUser['date_of_birth']): ?>
                <div class="info-row">
                    <strong>Date of Birth:</strong>
                    <span><?= date('F d, Y', strtotime($currentUser['date_of_birth'])) ?></span>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <strong>Member Since:</strong>
                    <span><?= date('F d, Y', strtotime($currentUser['created_at'])) ?></span>
                </div>
                <?php if ($currentUser['last_login']): ?>
                <div class="info-row">
                    <strong>Last Login:</strong>
                    <span><?= date('F d, Y H:i:s', strtotime($currentUser['last_login'])) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-actions">
            <?php if (isAdmin()): ?>
                <a href="./admin.php" class="btn btn-admin">Admin Panel</a>
            <?php endif; ?>
            <a href="./logout.php" class="btn btn-logout">Logout</a>
        </div>

    </div>

</section>

</body>
</html>
