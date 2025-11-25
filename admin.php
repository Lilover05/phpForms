<?php 
require_once __DIR__ . "/functions.php";
session_start();

// Require admin role to access this page
requireAdmin();

// Handle user actions (delete, toggle status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                if (isset($_POST['user_id'])) {
                    $result = deleteUser($_POST['user_id']);
                    $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                }
                break;
            case 'toggle_status':
                if (isset($_POST['user_id'])) {
                    $result = toggleUserStatus($_POST['user_id']);
                    $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                }
                break;
        }
        redirect("./admin.php");
    }
}

$allUsers = getAllUsers();
$currentUser = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - User Management</title>
    <link rel="stylesheet" href="style.css?v=2">
    <script src="main.js" defer></script>
</head>
<body>

<section>

    <?php require_once "./templates/notice.php" ?>

    <div class="dashboard-header">
        <h1>Admin Panel - User Management</h1>
        <div class="admin-actions">
            <a href="./dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            <a href="./logout.php" class="btn btn-logout">Logout</a>
        </div>
    </div>

    <div class="dashboard-content">
        
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Users</h3>
                <p class="stat-number"><?= count($allUsers) ?></p>
            </div>
            <div class="stat-card">
                <h3>Admins</h3>
                <p class="stat-number"><?= count(array_filter($allUsers, function($u) { return $u['role'] === 'admin'; })) ?></p>
            </div>
            <div class="stat-card">
                <h3>Students</h3>
                <p class="stat-number"><?= count(array_filter($allUsers, function($u) { return $u['role'] === 'student'; })) ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Users</h3>
                <p class="stat-number"><?= count(array_filter($allUsers, function($u) { return $u['is_active'] == 1; })) ?></p>
            </div>
        </div>

        <div class="users-table-container">
            <h2>All Users</h2>
            <table class="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $user): ?>
                    <tr class="<?= $user['is_active'] ? '' : 'inactive-user' ?>">
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <span class="role-badge role-<?= $user['role'] ?>">
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td><?= $user['phone_number'] ? htmlspecialchars($user['phone_number']) : '-' ?></td>
                        <td>
                            <span class="status-badge <?= $user['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                        <td><?= $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never' ?></td>
                        <td class="action-buttons">
                            <?php if ($user['id'] != $currentUser['id']): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to <?= $user['is_active'] ? 'deactivate' : 'activate' ?> this user?');">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn-small btn-warning">
                                        <?= $user['is_active'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn-small btn-danger">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>

</section>

</body>
</html>
