<?php
require_once __DIR__ . "/functions.php";
session_start();

logoutUser();

$_SESSION['success'] = "You have been logged out successfully";
redirect("./login.php");
