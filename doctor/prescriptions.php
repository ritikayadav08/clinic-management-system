<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

checkAuth();
if (!isDoctor()) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Prescription Management";
include '../../includes/header.php';

$doctor_id = $_SESSION['user_id'];

// Handle new prescription
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_prescription'])) {
    $patient_id = intval($_POST['patient_id']);
    $appointment_id = intval($_POST['appointment_id']);
    $medications = $_POST['medications'];
    $instructions = $_POST['instructions'];
    $notes = $_POST['notes'];
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Insert prescription
        $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, instructions, notes) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $patient_id, $doctor_id, $appointment_id, $instructions, $notes);
        $stmt->execute();
        $prescription_id = $stmt->insert_id;
        
        // Insert medications
        $stmt = $conn->prepare("INSERT INTO prescription_medications (prescription_id, medication_name, dosage, frequency, duration) 
                               VALUES (?, ?, ?, ?, ?)");
        
        foreach ($medications as $med) {
            if (!empty($med['name'])) {
                $stmt->bind_param("issss", $prescription_id, $med['name'], $med['dosage'], $med['frequency'], $med['duration']);
                $stmt->execute();
            }
        }
        
        // Update appointment with prescription ID
        $stmt = $conn->prepare("UPDATE appointments SET prescription_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $prescription_id, $appointment_id);
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['success'] = "Prescription created successfully";
        header("Location: prescriptions.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error creating prescription: " . $e->getMessage();
        header("Location: prescriptions.php");
        exit();
    }
}

// Fetch all prescriptions by this doctor
$query = "SELECT p.id, p.created_at, u.name as patient_name, 
          a.appointment_date, p.status, COUNT(pm.id) as medication_count
          FROM prescriptions p
          JOIN users u ON p.patient_id = u.id
          LEFT JOIN appointments a ON p.appointment_id = a.id
          LEFT JOIN prescription_medications pm ON p.id = pm.prescription_id
          WHERE p.doctor_id = ?
          GROUP BY p.id
          ORDER BY p.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="prescriptions">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Prescription Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newPrescriptionModal">
            <i class="fas fa-plus me-1"></i> New Prescription
        </button>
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
                <table class="table table-hover" id="prescriptionsTable">
                    <thead>
                        <tr>
                            <th>Prescription #</th>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Appointment Date</th>
                            <th>Medications</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($prescription = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo str_pad($prescription['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo $prescription['patient_name']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($prescription['created_at'])); ?></td>
                            <td><?php echo $prescription['appointment_date'] ? date('M j, Y', strtotime($prescription['appointment_date'])) : 'N/A'; ?></td>
                            <td><?php echo $prescription['medication_count']; ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $prescription['status'] == 'active' ? 'success' : 
                                         ($prescription['status'] == 'expired' ? 'secondary' : 'warning'); 
                                ?>">
                                    <?php echo ucfirst($prescription['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="view.php?id=<?php echo $prescription['id']; ?>" class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $prescription['id']; ?>" class="btn btn-outline-success" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="print.php?id=<?php echo $prescription['id']; ?>" class="btn btn-outline-info" title="Print" target="_blank">
                                        <i class="fas fa-print"></i>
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

<!-- New Prescription Modal -->
<div class="modal fade" id="newPrescriptionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Prescription</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="patient_id" class="form-label">Patient</label>
                            <select class="form-select" id="patient_id" name="patient_id" required>
                                <option value="">Select Patient</option>
                                <?php
                                $patients = $conn->query("SELECT u.id, u.name FROM users u 
                                                         JOIN patients p ON u.id = p.user_id
                                                         ORDER BY u.name");
                                while ($patient = $patients->fetch_assoc()):
                                ?>
                                <option value="<?php echo $patient['id']; ?>"><?php echo $patient['name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="appointment_id" class="form-label">Appointment (Optional)</label>
                            <select class="form-select" id="appointment_id" name="appointment_id">
                                <option value="">Select Appointment</option>
                                <?php
                                $appointments = $conn->query("SELECT a.id, a.appointment_date, u.name as patient_name 
                                                             FROM appointments a
                                                             JOIN users u ON a.patient_id = u.id
                                                             WHERE a.doctor_id = $doctor_id AND a.prescription_id IS NULL
                                                             ORDER BY a.appointment_date DESC");
                                while ($appt = $appointments->fetch_assoc()):
                                ?>
                                <option value="<?php echo $appt['id']; ?>" data-patient="<?php echo $appt['patient_name']; ?>">
                                    <?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?> - <?php echo $appt['patient_name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Medications</label>
                        <div id="medications-container">
                            <div class="medication-item row g-2 mb-2">
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="medications[0][name]" placeholder="Medication Name" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control" name="medications[0][dosage]" placeholder="Dosage" required>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control" name="medications[0][frequency]" placeholder="Frequency (e.g., 2 times daily)" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control" name="medications[0][duration]" placeholder="Duration (e.g., 7 days)" required>
                                </div>
                                <div class="col-md-1">
                                    <button type="button" class="btn btn-danger btn-sm remove-medication" disabled>
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button type="button" id="add-medication" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fas fa-plus me-1"></i> Add Medication
                        </button>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instructions" class="form-label">Instructions</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_prescription" class="btn btn-primary">Create Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#prescriptionsTable').DataTable({
        responsive: true,
        columnDefs: [
            { responsivePriority: 1, targets: 1 },
            { responsivePriority: 2, targets: 4 },
            { responsivePriority: 3, targets: -1 }
        ]
    });
    
    // Medication management
    let medCount = 1;
    
    $('#add-medication').click(function() {
        const newMed = `
            <div class="medication-item row g-2 mb-2">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="medications[${medCount}][name]" placeholder="Medication Name" required>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control" name="medications[${medCount}][dosage]" placeholder="Dosage" required>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="medications[${medCount}][frequency]" placeholder="Frequency" required>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control" name="medications[${medCount}][duration]" placeholder="Duration" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm remove-medication">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        $('#medications-container').append(newMed);
        medCount++;
    });
    
    $(document).on('click', '.remove-medication', function() {
        if ($('.medication-item').length > 1) {
            $(this).closest('.medication-item').remove();
            // Reindex the remaining medications
            $('.medication-item').each(function(index) {
                $(this).find('input').each(function() {
                    const name = $(this).attr('name').replace(/\[\d+\]/, '[' + index + ']');
                    $(this).attr('name', name);
                });
            });
            medCount--;
        }
    });
    
    // Auto-select patient when appointment is selected
    $('#appointment_id').change(function() {
        if ($(this).val()) {
            const selectedOption = $(this).find('option:selected');
            const patientName = selectedOption.data('patient');
            
            // Find and select the patient in the patient dropdown
            $('#patient_id option').each(function() {
                if ($(this).text() === patientName) {
                    $(this).prop('selected', true);
                    return false; // break the loop
                }
            });
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>