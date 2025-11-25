<?php 
require_once __DIR__ . "/functions.php";
session_start();

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect("./dashboard.php");
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = validateInput($_POST['email']);
    $password = $_POST['password'];
    
    $result = loginUser($email, $password);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        redirect("./dashboard.php");
    } else {
        $_SESSION['error'] = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - User Authentication</title>
    <link rel="stylesheet" href="style.css?v=2">
    <script src="main.js" defer></script>
</head>
<body>

<section>

    <?php require_once "./templates/notice.php" ?>

    <h1>User Login</h1>

    <form action="./login.php" method="POST">

        <!-- Email -->
        <div>
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email" required />
        </div>

        <!-- Password -->
        <div>
            <label for="password">Password</label>
            <input type="password" name="password" id="password" required />
        </div>

        <button type="submit">Login</button>

    </form>

    <p style="margin-top: 20px; text-align: center;">
        Don't have an account? <a href="./index.php">Register here</a>
    </p>

</section>

</body>
</html>
