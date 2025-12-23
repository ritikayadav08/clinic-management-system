<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

checkAuth();
if (!isPatient()) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "My Appointments";
include '../../includes/header.php';

$patient_id = $_SESSION['user_id'];

// Handle appointment cancellation
if (isset($_GET['cancel']) {
    $appointment_id = intval($_GET['cancel']);
    $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ?");
    $stmt->bind_param("ii", $appointment_id, $patient_id);
    $stmt->execute();
    $stmt->close();
    
    $_SESSION['success'] = "Appointment cancelled successfully";
    header("Location: appointments.php");
    exit();
}

// Fetch upcoming appointments
$upcomingQuery = $conn->prepare("SELECT a.id, a.appointment_date, a.status, d.name as doctor_name, 
                                s.name as specialization, a.reason 
                                FROM appointments a
                                JOIN doctors d ON a.doctor_id = d.user_id
                                JOIN specializations s ON d.specialization_id = s.id
                                WHERE a.patient_id = ? AND a.appointment_date >= NOW() AND a.status != 'cancelled'
                                ORDER BY a.appointment_date ASC");
$upcomingQuery->bind_param("i", $patient_id);
$upcomingQuery->execute();
$upcomingResult = $upcomingQuery->get_result();

// Fetch past appointments
$pastQuery = $conn->prepare("SELECT a.id, a.appointment_date, a.status, d.name as doctor_name, 
                            s.name as specialization, a.reason, a.diagnosis, a.prescription_id
                            FROM appointments a
                            JOIN doctors d ON a.doctor_id = d.user_id
                            JOIN specializations s ON d.specialization_id = s.id
                            WHERE a.patient_id = ? AND (a.appointment_date < NOW() OR a.status = 'completed')
                            ORDER BY a.appointment_date DESC");
$pastQuery->bind_param("i", $patient_id);
$pastQuery->execute();
$pastResult = $pastQuery->get_result();
?>

<div class="appointments">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Appointments</h2>
        <a href="book.php" class="btn btn-primary">Book New Appointment</a>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <ul class="nav nav-tabs mb-4" id="appointmentTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab">
                Upcoming (<?php echo $upcomingResult->num_rows; ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past" type="button" role="tab">
                Past (<?php echo $pastResult->num_rows; ?>)
            </button>
        </li>
    </ul>
    
    <div class="tab-content" id="appointmentTabsContent">
        <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
            <?php if ($upcomingResult->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($appointment = $upcomingResult->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M j, Y h:i A', strtotime($appointment['appointment_date'])); ?></td>
                                <td>Dr. <?php echo $appointment['doctor_name']; ?></td>
                                <td><?php echo $appointment['specialization']; ?></td>
                                <td><?php echo $appointment['reason']; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $appointment['status'] == 'scheduled' ? 'primary' : 
                                             ($appointment['status'] == 'confirmed' ? 'success' : 'warning'); 
                                    ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view.php?id=<?php echo $appointment['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <?php if ($appointment['status'] == 'scheduled' || $appointment['status'] == 'confirmed'): ?>
                                        <a href="appointments.php?cancel=<?php echo $appointment['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to cancel this appointment?')">Cancel</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">You have no upcoming appointments.</div>
            <?php endif; ?>
        </div>
        
        <div class="tab-pane fade" id="past" role="tabpanel">
            <?php if ($pastResult->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Diagnosis</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($appointment = $pastResult->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M j, Y h:i A', strtotime($appointment['appointment_date'])); ?></td>
                                <td>Dr. <?php echo $appointment['doctor_name']; ?></td>
                                <td><?php echo $appointment['specialization']; ?></td>
                                <td><?php echo $appointment['diagnosis'] ? substr($appointment['diagnosis'], 0, 50) . (strlen($appointment['diagnosis']) > 50 ? '...' : '') : 'N/A'; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $appointment['status'] == 'completed' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view.php?id=<?php echo $appointment['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <?php if ($appointment['prescription_id']): ?>
                                        <a href="../prescriptions/view.php?id=<?php echo $appointment['prescription_id']; ?>" class="btn btn-sm btn-outline-info">Prescription</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">You have no past appointments.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>