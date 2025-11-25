<?php

require_once __DIR__ . "/functions.php";

session_start();

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Invalid Request Method";
    redirect("./index.php");
}
else {
    // Register user
    $result = registerUser($_POST);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        redirect("./login.php");
    } else {
        $_SESSION['error'] = $result['message'];
        redirect("./index.php");
    }
}




