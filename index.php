<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirect logged in users to their dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } elseif (isDoctor()) {
        header('Location: doctor/dashboard.php');
    } else {
        header('Location: patient/dashboard.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Clinic Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1>Welcome to MediCare Clinic</h1>
                    <p class="lead">Comprehensive healthcare management for patients, doctors, and administrators.</p>
                    <div class="cta-buttons">
                        <a href="login.php" class="btn btn-primary btn-lg">Login</a>
                        <a href="register.php" class="btn btn-outline-primary btn-lg">Register</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <img src="assets/images/hero-image.png" alt="Clinic Illustration" class="img-fluid">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section py-5">
        <div class="container">
            <h2 class="text-center mb-5">Our Features</h2>
            <div class="row">
                <div class="col-md-4 feature-card">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-check feature-icon"></i>
                            <h3>Appointment Scheduling</h3>
                            <p>Easy online appointment booking with our qualified doctors.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 feature-card">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-file-medical feature-icon"></i>
                            <h3>Patient Records</h3>
                            <p>Secure digital storage of all your medical history and records.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 feature-card">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-prescription-bottle-alt feature-icon"></i>
                            <h3>Prescription Tracking</h3>
                            <p>Digital prescriptions that you can access anytime, anywhere.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-4 feature-card">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-flask feature-icon"></i>
                            <h3>Lab Results</h3>
                            <p>View and download your lab test results securely online.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 feature-card">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-file-invoice-dollar feature-icon"></i>
                            <h3>Billing Management</h3>
                            <p>Transparent billing and payment system for all services.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 feature-card">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-user-md feature-icon"></i>
                            <h3>Doctor Portal</h3>
                            <p>Specialized interface for healthcare providers to manage patients.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>