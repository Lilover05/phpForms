<?php

require_once __DIR__ . "/database.php";

/**
 * Validate and sanitize input
 */
function validateInput(string $input) {
  $validatedInput =  htmlspecialchars(stripslashes(trim($input)));
  return $validatedInput;
}

/**
 * Redirect to a specific path
 */
function redirect(string $path) {
    header("Location: $path");
    exit;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_email']);
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Check if user is student
 */
function isStudent() {
    return hasRole('student');
}

/**
 * Require login - redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Please login to access this page";
        redirect("./login.php");
    }
}

/**
 * Require admin role - redirect if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        redirect("./dashboard.php");
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        $_SESSION['error'] = "Access denied. Insufficient privileges.";
        redirect("./dashboard.php");
    }
}

/**
 * Get current user data
 */
function getCurrentUser() {
    global $connection;
    
    if (!isLoggedIn()) {
        return null;
    }
    
    $userId = $_SESSION['user_id'];
    $stmt = $connection->prepare("SELECT id, full_name, email, role, gender, phone_number, address, place_of_birth, date_of_birth, created_at, last_login FROM users WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Register a new user
 */
function registerUser($data) {
    global $connection;
    
    // Validate required fields
    if (empty($data['fullName']) || empty($data['email']) || empty($data['password'])) {
        return ['success' => false, 'message' => 'Full name, email, and password are required'];
    }
    
    // Validate email format
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    // Check password strength (minimum 6 characters)
    if (strlen($data['password']) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters long'];
    }
    
    // Check if email already exists
    $stmt = $connection->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return ['success' => false, 'message' => 'Email address already registered'];
    }
    
    // Hash password
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Set default role to student
    $role = isset($data['role']) && in_array($data['role'], ['student', 'admin']) ? $data['role'] : 'student';
    
    // Insert user
    $stmt = $connection->prepare("INSERT INTO users (full_name, email, password, role, gender, phone_number, address, place_of_birth, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $fullName = validateInput($data['fullName']);
    $email = validateInput($data['email']);
    $gender = isset($data['gender']) ? $data['gender'] : null;
    $phoneNumber = isset($data['phoneNumber']) ? validateInput($data['phoneNumber']) : null;
    $address = isset($data['address']) ? validateInput($data['address']) : null;
    $placeOfBirth = isset($data['placeOfBirth']) ? validateInput($data['placeOfBirth']) : null;
    $dateOfBirth = isset($data['dateOfBirth']) && !empty($data['dateOfBirth']) ? $data['dateOfBirth'] : null;
    
    $stmt->bind_param("sssssssss", $fullName, $email, $hashedPassword, $role, $gender, $phoneNumber, $address, $placeOfBirth, $dateOfBirth);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Registration successful! You can now login.'];
    } else {
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
}

/**
 * Login user
 */
function loginUser($email, $password) {
    global $connection;
    
    // Validate input
    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Email and password are required'];
    }
    
    // Log attempt
    logLoginAttempt($email, false);
    
    // Check for too many failed attempts (simple rate limiting)
    if (hasExceededLoginAttempts($email)) {
        return ['success' => false, 'message' => 'Too many failed login attempts. Please try again later.'];
    }
    
    // Get user from database
    $stmt = $connection->prepare("SELECT id, full_name, email, password, role, is_active FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    $user = $result->fetch_assoc();
    
    // Check if account is active
    if ($user['is_active'] != 1) {
        return ['success' => false, 'message' => 'Your account has been deactivated. Please contact administrator.'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    // Log successful attempt
    logLoginAttempt($email, true);
    
    // Update last login
    $updateStmt = $connection->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $updateStmt->bind_param("i", $user['id']);
    $updateStmt->execute();
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['logged_in_at'] = time();
    
    return ['success' => true, 'message' => 'Login successful!', 'user' => $user];
}

/**
 * Logout user
 */
function logoutUser() {
    // Clear all session variables
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    return true;
}

/**
 * Log login attempt
 */
function logLoginAttempt($email, $success) {
    global $connection;
    
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $connection->prepare("INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $email, $ipAddress, $success);
    $stmt->execute();
}

/**
 * Check if user has exceeded login attempts
 */
function hasExceededLoginAttempts($email, $maxAttempts = 5, $timeWindow = 900) {
    global $connection;
    
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $connection->prepare("SELECT COUNT(*) as attempt_count FROM login_attempts WHERE email = ? AND ip_address = ? AND success = 0 AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)");
    $stmt->bind_param("ssi", $email, $ipAddress, $timeWindow);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['attempt_count'] >= $maxAttempts;
}

/**
 * Get all users (admin only)
 */
function getAllUsers() {
    global $connection;
    
    $stmt = $connection->prepare("SELECT id, full_name, email, role, gender, phone_number, is_active, created_at, last_login FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    return $users;
}

/**
 * Delete user (admin only)
 */
function deleteUser($userId) {
    global $connection;
    
    // Prevent deleting own account
    if ($userId == $_SESSION['user_id']) {
        return ['success' => false, 'message' => 'Cannot delete your own account'];
    }
    
    $stmt = $connection->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'User deleted successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to delete user'];
    }
}

/**
 * Toggle user active status (admin only)
 */
function toggleUserStatus($userId) {
    global $connection;
    
    // Prevent deactivating own account
    if ($userId == $_SESSION['user_id']) {
        return ['success' => false, 'message' => 'Cannot deactivate your own account'];
    }
    
    $stmt = $connection->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $userId);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'User status updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to update user status'];
    }
}