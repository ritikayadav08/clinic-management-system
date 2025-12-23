<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clinic_management');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");

// Start session
session_start();

// Authentication functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isDoctor() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'doctor';
}

function isPatient() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'patient';
}

// Redirect if not logged in
function checkAuth() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Redirect based on role
function redirectBasedOnRole() {
    if (isAdmin()) {
        header("Location: admin/dashboard.php");
    } elseif (isDoctor()) {
        header("Location: doctor/dashboard.php");
    } elseif (isPatient()) {
        header("Location: patient/dashboard.php");
    }
    exit();
}
?>