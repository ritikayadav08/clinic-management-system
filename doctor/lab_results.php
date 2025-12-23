<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

checkAuth();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Lab Results Management";
include '../../includes/header.php';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_result'])) {
    $patient_id = intval($_POST['patient_id']);
    $test_type = $conn->real_escape_string($_POST['test_type']);
    $test_date = $conn->real_escape_string($_POST['test_date']);
    $notes = $conn->real_escape_string($_POST['notes']);
    $uploaded_by = $_SESSION['user_id'];
    
    // File upload handling
    $target_dir = "../uploads/lab_results/";
    $file_name = basename($_FILES["result_file"]["name"]);
    $target_file = $target_dir . uniqid() . '_' . $file_name;
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check if file is a valid document
    $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    if (!in_array($file_type, $allowed_types)) {
        $_SESSION['error'] = "Only PDF, DOC, JPG, PNG files are allowed.";
    } elseif ($_FILES["result_file"]["size"] > 5000000) {
        $_SESSION['error'] = "File is too large. Maximum size is 5MB.";
    } else {
        if (move_uploaded_file($_FILES["result_file"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO lab_results (patient_id, test_type, test_date, file_path, notes, uploaded_by) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssi", $patient_id, $test_type, $test_date, $target_file, $notes, $uploaded_by);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Lab result uploaded successfully";
                header("Location: lab_results.php");
                exit();
            } else {
                $_SESSION['error'] = "Error saving lab result: " . $conn->error;
                // Delete the uploaded file if DB insert failed
                unlink($target_file);
            }
        } else {
            $_SESSION['error'] = "Sorry, there was an error uploading your file.";
        }
    }
}

// Handle result deletion
if (isset($_GET['delete'])) {
    $result_id = intval($_GET['delete']);
    
    // Get file path first
    $stmt = $conn->prepare("SELECT file_path FROM lab_results WHERE id = ?");
    $stmt->bind_param("i", $result_id);
    $stmt->execute();
    $stmt->bind_result($file_path);
    $stmt->fetch();
    $stmt->close();
    
    // Delete record from database
    $stmt = $conn->prepare("DELETE FROM lab_results WHERE id = ?");
    $stmt->bind_param("i", $result_id);
    
    if ($stmt->execute()) {
        // Delete the file
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $_SESSION['success'] = "Lab result deleted successfully";
    } else {
        $_SESSION['error'] = "Error deleting lab result";
    }
    
    header("Location: lab_results.php");
    exit();
}

// Fetch all lab results
$query = "SELECT lr.id, lr.test_type, lr.test_date, lr.uploaded_at, lr.file_path, 
          u.name as patient_name, ub.name as uploaded_by_name
          FROM lab_results lr
          JOIN users u ON lr.patient_id = u.id
          JOIN users ub ON lr.uploaded_by = ub.id
          ORDER BY lr.test_date DESC";
$result = $conn->query($query);
?>

<div class="lab-results">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Lab Results Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadLabResultModal">
            <i class="fas fa-upload me-1"></i> Upload Result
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
                <table class="table table-hover" id="labResultsTable">
                    <thead>
                        <tr>
                            <th>Test ID</th>
                            <th>Patient</th>
                            <th>Test Type</th>
                            <th>Test Date</th>
                            <th>Uploaded On</th>
                            <th>Uploaded By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($lab_result = $result->fetch_assoc()): 
                            $file_ext = pathinfo($lab_result['file_path'], PATHINFO_EXTENSION);
                        ?>
                        <tr>
                            <td><?php echo str_pad($lab_result['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo $lab_result['patient_name']; ?></td>
                            <td><?php echo $lab_result['test_type']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($lab_result['test_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($lab_result['uploaded_at'])); ?></td>
                            <td><?php echo $lab_result['uploaded_by_name']; ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="view.php?id=<?php echo $lab_result['id']; ?>" class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="../uploads/lab_results/<?php echo basename($lab_result['file_path']); ?>" 
                                       class="btn btn-outline-success" title="Download" download>
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <a href="lab_results.php?delete=<?php echo $lab_result['id']; ?>" 
                                       class="btn btn-outline-danger" title="Delete" 
                                       onclick="return confirm('Are you sure you want to delete this lab result?')">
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

<!-- Upload Lab Result Modal -->
<div class="modal fade" id="uploadLabResultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Lab Result</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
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
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="test_type" class="form-label">Test Type</label>
                            <input type="text" class="form-control" id="test_type" name="test_type" required>
                        </div>
                        <div class="col-md-6">
                            <label for="test_date" class="form-label">Test Date</label>
                            <input type="date" class="form-control" id="test_date" name="test_date" required 
                                   max="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="result_file" class="form-label">Result File</label>
                        <input class="form-control" type="file" id="result_file" name="result_file" required>
                        <div class="form-text">Allowed file types: PDF, DOC, JPG, PNG (Max 5MB)</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_result" class="btn btn-primary">Upload Result</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#labResultsTable').DataTable({
        responsive: true,
        columnDefs: [
            { responsivePriority: 1, targets: 1 },
            { responsivePriority: 2, targets: 2 },
            { responsivePriority: 3, targets: -1 }
        ]
    });
    
    // Set default test date to today
    $('#test_date').val('<?php echo date('Y-m-d'); ?>');
});
</script>

<?php include '../../includes/footer.php'; ?>