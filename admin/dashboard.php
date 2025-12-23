<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

checkAuth();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Admin Dashboard";
include '../includes/header.php';

// Get counts for dashboard
$patientsCount = $conn->query("SELECT COUNT(*) FROM patients")->fetch_row()[0];
$doctorsCount = $conn->query("SELECT COUNT(*) FROM doctors")->fetch_row()[0];
$appointmentsCount = $conn->query("SELECT COUNT(*) FROM appointments")->fetch_row()[0];
$todayAppointments = $conn->query("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = CURDATE()")->fetch_row()[0];
?>

<div class="dashboard">
    <h2 class="mb-4">Admin Dashboard</h2>
    
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-primary h-100">
                <div class="card-body">
                    <h5 class="card-title">Patients</h5>
                    <h2 class="card-text"><?php echo $patientsCount; ?></h2>
                    <a href="patients.php" class="text-white">View All</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-success h-100">
                <div class="card-body">
                    <h5 class="card-title">Doctors</h5>
                    <h2 class="card-text"><?php echo $doctorsCount; ?></h2>
                    <a href="doctors.php" class="text-white">View All</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-info h-100">
                <div class="card-body">
                    <h5 class="card-title">Total Appointments</h5>
                    <h2 class="card-text"><?php echo $appointmentsCount; ?></h2>
                    <a href="appointments.php" class="text-white">View All</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-warning h-100">
                <div class="card-body">
                    <h5 class="card-title">Today's Appointments</h5>
                    <h2 class="card-text"><?php echo $todayAppointments; ?></h2>
                    <a href="appointments.php?filter=today" class="text-white">View Today</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Recent Appointments</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = "SELECT a.id, p.name as patient_name, d.name as doctor_name, 
                                          a.appointment_date, a.status 
                                          FROM appointments a
                                          JOIN patients p ON a.patient_id = p.id
                                          JOIN doctors d ON a.doctor_id = d.id
                                          ORDER BY a.appointment_date DESC LIMIT 5";
                                $result = $conn->query($query);
                                
                                while ($row = $result->fetch_assoc()):
                                ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo $row['patient_name']; ?></td>
                                    <td><?php echo $row['doctor_name']; ?></td>
                                    <td><?php echo date('M j, Y h:i A', strtotime($row['appointment_date'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $row['status'] == 'completed' ? 'success' : 
                                                 ($row['status'] == 'cancelled' ? 'danger' : 'primary'); 
                                        ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="patients/add.php" class="btn btn-outline-primary">Add New Patient</a>
                        <a href="doctors/add.php" class="btn btn-outline-success">Add New Doctor</a>
                        <a href="appointments/add.php" class="btn btn-outline-info">Create Appointment</a>
                        <a href="billing/create.php" class="btn btn-outline-warning">Generate Bill</a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5>System Notifications</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php
                        $notifications = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 3");
                        while ($note = $notifications->fetch_assoc()):
                        ?>
                        <a href="#" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo $note['title']; ?></h6>
                                <small><?php echo time_ago($note['created_at']); ?></small>
                            </div>
                            <p class="mb-1"><?php echo substr($note['message'], 0, 50); ?>...</p>
                        </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>