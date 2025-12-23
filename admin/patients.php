<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

checkAuth();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Patient Management";
include '../../includes/header.php';

// Handle patient deletion
if (isset($_GET['delete'])) {
    $patient_id = intval($_GET['delete']);
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // First delete from patients table
        $stmt = $conn->prepare("DELETE FROM patients WHERE user_id = ?");
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        
        // Then delete from users table
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'patient'");
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['success'] = "Patient deleted successfully";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error deleting patient: " . $e->getMessage();
    }
    
    header("Location: patients.php");
    exit();
}

// Fetch all patients
$query = "SELECT u.id, u.name, u.email, p.phone, p.dob, p.gender, p.blood_group, 
          COUNT(a.id) as appointment_count
          FROM users u
          JOIN patients p ON u.id = p.user_id
          LEFT JOIN appointments a ON u.id = a.patient_id
          GROUP BY u.id
          ORDER BY u.name ASC";
$result = $conn->query($query);
?>

<div class="patients">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Patient Management</h2>
        <a href="add.php" class="btn btn-primary">Add New Patient</a>
    </div>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="patientsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Blood Group</th>
                            <th>Appointments</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($patient = $result->fetch_assoc()): 
                            $age = $patient['dob'] ? date_diff(date_create($patient['dob']), date_create('today'))->y : 'N/A';
                        ?>
                        <tr>
                            <td><?php echo $patient['id']; ?></td>
                            <td><?php echo $patient['name']; ?></td>
                            <td><?php echo $patient['email']; ?></td>
                            <td><?php echo $patient['phone']; ?></td>
                            <td><?php echo $age; ?></td>
                            <td><?php echo ucfirst($patient['gender'] ?: 'N/A'); ?></td>
                            <td><?php echo $patient['blood_group'] ?: 'N/A'; ?></td>
                            <td><?php echo $patient['appointment_count']; ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="view.php?id=<?php echo $patient['id']; ?>" class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $patient['id']; ?>" class="btn btn-outline-success" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="patients.php?delete=<?php echo $patient['id']; ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this patient?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#patientsTable').DataTable({
        responsive: true,
        columnDefs: [
            { responsivePriority: 1, targets: 1 },
            { responsivePriority: 2, targets: 2 },
            { responsivePriority: 3, targets: -1 }
        ]
    });
});
</script>

<?php include '../../includes/footer.php'; ?>