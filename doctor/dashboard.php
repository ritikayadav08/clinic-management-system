<?php
require_once '../includes/config.php';
redirectIfNotLoggedIn();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-md-3">
        <div class="card text-white bg-primary mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Patients</h5>
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM patients");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $count = $result->fetch_row()[0];
                        ?>
                        <h2 class="mb-0"><?php echo $count; ?></h2>
                    </div>
                    <i class="bi bi-people-fill" style="font-size: 2rem;"></i>
                </div>
                <a href="patients.php" class="text-white stretched-link"></a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-success mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Doctors</h5>
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM doctors");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $count = $result->fetch_row()[0];
                        ?>
                        <h2 class="mb-0"><?php echo $count; ?></h2>
                    </div>
                    <i class="bi bi-person-badge-fill" style="font-size: 2rem;"></i>
                </div>
                <a href="#" class="text-white stretched-link"></a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-info mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Appointments</h5>
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE status = 'scheduled'");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $count = $result->fetch_row()[0];
                        ?>
                        <h2 class="mb-0"><?php echo $count; ?></h2>
                    </div>
                    <i class="bi bi-calendar-check-fill" style="font-size: 2rem;"></i>
                </div>
                <a href="appointments.php" class="text-white stretched-link"></a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-warning mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Pending Bills</h5>
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM billing WHERE status = 'pending'");
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $count = $result->fetch_row()[0];
                        ?>
                        <h2 class="mb-0"><?php echo $count; ?></h2>
                    </div>
                    <i class="bi bi-currency-dollar" style="font-size: 2rem;"></i>
                </div>
                <a href="billing.php" class="text-white stretched-link"></a>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-8">
        <div class="card">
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
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("
                                SELECT a.id, a.appointment_date, a.appointment_time, a.status, 
                                       p.first_name AS patient_first, p.last_name AS patient_last,
                                       d.first_name AS doctor_first, d.last_name AS doctor_last
                                FROM appointments a
                                JOIN patients p ON a.patient_id = p.id
                                JOIN doctors d ON a.doctor_id = d.id
                                ORDER BY a.appointment_date DESC, a.appointment_time DESC
                                LIMIT 5
                            ");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            while ($row = $result->fetch_assoc()):
                            ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['patient_first'] . ' ' . $row['patient_last']); ?></td>
                                <td><?php echo htmlspecialchars($row['doctor_first'] . ' ' . $row['doctor_last']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($row['appointment_date'])) . ' at ' . date('g:i A', strtotime($row['appointment_time'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        switch($row['status']) {
                                            case 'scheduled': echo 'primary'; break;
                                            case 'completed': echo 'success'; break;
                                            case 'cancelled': echo 'secondary'; break;
                                            case 'no-show': echo 'danger'; break;
                                            default: echo 'light';
                                        }
                                    ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="appointment.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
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
        <div class="card">
            <div class="card-header">
                <h5>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="appointments.php?action=create" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Create Appointment
                    </a>
                    <a href="patients.php?action=create" class="btn btn-success">
                        <i class="bi bi-person-plus"></i> Add Patient
                    </a>
                    <a href="billing.php?action=create" class="btn btn-info">
                        <i class="bi bi-file-earmark-plus"></i> Create Bill
                    </a>
                    <a href="prescriptions.php?action=create" class="btn btn-warning">
                        <i class="bi bi-prescription"></i> Add Prescription
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5>Upcoming Appointments</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php
                    $today = date('Y-m-d');
                    $stmt = $conn->prepare("
                        SELECT a.id, a.appointment_date, a.appointment_time, 
                               p.first_name AS patient_first, p.last_name AS patient_last
                        FROM appointments a
                        JOIN patients p ON a.patient_id = p.id
                        WHERE a.appointment_date >= ? AND a.status = 'scheduled'
                        ORDER BY a.appointment_date ASC, a.appointment_time ASC
                        LIMIT 5
                    ");
                    $stmt->bind_param("s", $today);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    while ($row = $result->fetch_assoc()):
                    ?>
                    <a href="appointment.php?id=<?php echo $row['id']; ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?php echo htmlspecialchars($row['patient_first'] . ' ' . $row['patient_last']); ?></h6>
                            <small><?php echo date('M j', strtotime($row['appointment_date'])); ?></small>
                        </div>
                        <small class="text-muted"><?php echo date('g:i A', strtotime($row['appointment_time'])); ?></small>
                    </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>