<?php
require_once '../includes/config.php';
redirectIfNotLoggedIn();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    $_SESSION['message'] = "Appointment deleted successfully.";
    header("Location: appointments.php");
    exit();
}

// Handle status filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$where_clause = "";
if ($status_filter !== 'all') {
    $where_clause = "WHERE a.status = ?";
}

// Get appointments
$query = "
    SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.reason,
           p.first_name AS patient_first, p.last_name AS patient_last,
           d.first_name AS doctor_first, d.last_name AS doctor_last
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    $where_clause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
";

$stmt = $conn->prepare($query);
if ($status_filter !== 'all') {
    $stmt->bind_param("s", $status_filter);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<?php include '../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Appointments</h2>
    <a href="?action=create" class="btn btn-primary">
        <i class="bi bi-plus"></i> New Appointment
    </a>
</div>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-3">
                <label for="status" class="form-label">Filter by Status</label>
                <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                    <option value="scheduled" <?php echo $status_filter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="no-show" <?php echo $status_filter === 'no-show' ? 'selected' : ''; ?>>No Show</option>
                </select>
            </div>
            <div class="col-md-5">
                <label for="search" class="form-label">Search</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="search" name="search" placeholder="Search by patient or doctor name...">
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                </div>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="button" class="btn btn-outline-secondary me-2" onclick="window.location='appointments.php'">
                    Reset Filters
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['patient_first'] . ' ' . $row['patient_last']); ?></td>
                        <td><?php echo htmlspecialchars($row['doctor_first'] . ' ' . $row['doctor_last']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($row['appointment_date'])) . ' at ' . date('g:i A', strtotime($row['appointment_time'])); ?></td>
                        <td><?php echo htmlspecialchars($row['reason']); ?></td>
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
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="appointment.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary" data-bs-toggle="tooltip" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="appointment.php?id=<?php echo $row['id']; ?>&action=edit" class="btn btn-outline-success" data-bs-toggle="tooltip" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="appointments.php?delete=<?php echo $row['id']; ?>" class="btn btn-outline-danger" data-bs-toggle="tooltip" title="Delete" onclick="return confirm('Are you sure you want to delete this appointment?')">
                                    <i class="bi bi-trash"></i>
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

<?php include '../includes/footer.php'; ?>




<?php
require_once '../includes/config.php';
redirectIfNotLoggedIn();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : 'view';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Initialize variables
$appointment = [
    'patient_id' => '',
    'doctor_id' => '',
    'appointment_date' => '',
    'appointment_time' => '',
    'reason' => '',
    'notes' => '',
    'status' => 'scheduled'
];

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $appointment['patient_id'] = intval($_POST['patient_id']);
    $appointment['doctor_id'] = intval($_POST['doctor_id']);
    $appointment['appointment_date'] = $_POST['appointment_date'];
    $appointment['appointment_time'] = $_POST['appointment_time'];
    $appointment['reason'] = trim($_POST['reason']);
    $appointment['notes'] = trim($_POST['notes']);
    $appointment['status'] = $_POST['status'];
    
    // Validate required fields
    if (empty($appointment['patient_id'])) {
        $errors['patient_id'] = 'Please select a patient';
    }
    
    if (empty($appointment['doctor_id'])) {
        $errors['doctor_id'] = 'Please select a doctor';
    }
    
    if (empty($appointment['appointment_date'])) {
        $errors['appointment_date'] = 'Please select a date';
    }
    
    if (empty($appointment['appointment_time'])) {
        $errors['appointment_time'] = 'Please select a time';
    }
    
    if (empty($appointment['reason'])) {
        $errors['reason'] = 'Please enter a reason for the appointment';
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        if ($action === 'create') {
            $stmt = $conn->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iisssss", 
                $appointment['patient_id'], 
                $appointment['doctor_id'], 
                $appointment['appointment_date'], 
                $appointment['appointment_time'], 
                $appointment['reason'], 
                $appointment['notes'], 
                $appointment['status']
            );
            
            if ($stmt->execute()) {
                $id = $stmt->insert_id;
                $_SESSION['message'] = "Appointment created successfully.";
                header("Location: appointment.php?id=$id");
                exit();
            } else {
                $errors[] = "Error creating appointment: " . $stmt->error;
            }
        } elseif ($action === 'edit') {
            $stmt = $conn->prepare("
                UPDATE appointments 
                SET patient_id = ?, doctor_id = ?, appointment_date = ?, appointment_time = ?, reason = ?, notes = ?, status = ?
                WHERE id = ?
            ");
            $stmt->bind_param(
                "iisssssi", 
                $appointment['patient_id'], 
                $appointment['doctor_id'], 
                $appointment['appointment_date'], 
                $appointment['appointment_time'], 
                $appointment['reason'], 
                $appointment['notes'], 
                $appointment['status'],
                $id
            );
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Appointment updated successfully.";
                header("Location: appointment.php?id=$id");
                exit();
            } else {
                $errors[] = "Error updating appointment: " . $stmt->error;
            }
        }
    }
} elseif ($action === 'edit' || $action === 'view') {
    // Load existing appointment
    $stmt = $conn->prepare("
        SELECT a.*, 
               p.first_name AS patient_first, p.last_name AS patient_last,
               d.first_name AS doctor_first, d.last_name AS doctor_last
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $appointment = $result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Appointment not found.";
        header("Location: appointments.php");
        exit();
    }
}

// Get patients for dropdown
$patients = [];
$stmt = $conn->prepare("SELECT id, first_name, last_name FROM patients ORDER BY last_name, first_name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $patients[] = $row;
}

// Get doctors for dropdown
$doctors = [];
$stmt = $conn->prepare("SELECT id, first_name, last_name, specialization FROM doctors ORDER BY last_name, first_name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $doctors[] = $row;
}
?>

<?php include '../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <?php 
        if ($action === 'create') {
            echo 'Create New Appointment';
        } elseif ($action === 'edit') {
            echo 'Edit Appointment';
        } else {
            echo 'Appointment Details';
        }
        ?>
    </h2>
    <a href="appointments.php" class="btn btn-outline-secondary">Back to List</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <?php if ($action === 'view'): ?>
            <div class="row mb-3">
                <div class="col-md-6">
                    <h5>Patient Information</h5>
                    <p>
                        <strong>Name:</strong> <?php echo htmlspecialchars($appointment['patient_first'] . ' ' . $appointment['patient_last']); ?><br>
                        <a href="patient.php?id=<?php echo $appointment['patient_id']; ?>">View Patient Record</a>
                    </p>
                </div>
                <div class="col-md-6">
                    <h5>Doctor Information</h5>
                    <p>
                        <strong>Name:</strong> <?php echo htmlspecialchars($appointment['doctor_first'] . ' ' . $appointment['doctor_last']); ?><br>
                        <strong>Specialization:</strong> <?php echo htmlspecialchars($appointment['specialization']); ?>
                    </p>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <h5>Appointment Details</h5>
                    <p>
                        <strong>Date:</strong> <?php echo date('l, F j, Y', strtotime($appointment['appointment_date'])); ?><br>
                        <strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?><br>
                        <strong>Status:</strong> 
                        <span class="badge bg-<?php 
                            switch($appointment['status']) {
                                case 'scheduled': echo 'primary'; break;
                                case 'completed': echo 'success'; break;
                                case 'cancelled': echo 'secondary'; break;
                                case 'no-show': echo 'danger'; break;
                                default: echo 'light';
                            }
                        ?>">
                            <?php echo ucfirst($appointment['status']); ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-6">
                    <h5>Reason & Notes</h5>
                    <p>
                        <strong>Reason:</strong> <?php echo htmlspecialchars($appointment['reason']); ?><br>
                        <strong>Notes:</strong> <?php echo htmlspecialchars($appointment['notes']); ?>
                    </p>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <a href="appointment.php?id=<?php echo $id; ?>&action=edit" class="btn btn-primary me-2">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <a href="appointments.php?delete=<?php echo $id; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this appointment?')">
                    <i class="bi bi-trash"></i> Delete
                </a>
            </div>
        <?php else: ?>
            <form method="post">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="patient_id" class="form-label">Patient</label>
                        <select class="form-select <?php echo isset($errors['patient_id']) ? 'is-invalid' : ''; ?>" id="patient_id" name="patient_id" required>
                            <option value="">Select Patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>" <?php echo $appointment['patient_id'] == $patient['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($patient['last_name'] . ', ' . $patient['first_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['patient_id'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['patient_id']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="doctor_id" class="form-label">Doctor</label>
                        <select class="form-select <?php echo isset($errors['doctor_id']) ? 'is-invalid' : ''; ?>" id="doctor_id" name="doctor_id" required>
                            <option value="">Select Doctor</option>
                            <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['id']; ?>" <?php echo $appointment['doctor_id'] == $doctor['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($doctor['last_name'] . ', ' . $doctor['first_name'] . ' (' . $doctor['specialization'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['doctor_id'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['doctor_id']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="appointment_date" class="form-label">Date</label>
                        <input type="date" class="form-control <?php echo isset($errors['appointment_date']) ? 'is-invalid' : ''; ?>" id="appointment_date" name="appointment_date" 
                               value="<?php echo htmlspecialchars($appointment['appointment_date']); ?>" required>
                        <?php if (isset($errors['appointment_date'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['appointment_date']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="appointment_time" class="form-label">Time</label>
                        <input type="time" class="form-control <?php echo isset($errors['appointment_time']) ? 'is-invalid' : ''; ?>" id="appointment_time" name="appointment_time" 
                               value="<?php echo htmlspecialchars($appointment['appointment_time']); ?>" required>
                        <?php if (isset($errors['appointment_time'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['appointment_time']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="reason" class="form-label">Reason for Appointment</label>
                    <textarea class="form-control <?php echo isset($errors['reason']) ? 'is-invalid' : ''; ?>" id="reason" name="reason" rows="2" required><?php echo htmlspecialchars($appointment['reason']); ?></textarea>
                    <?php if (isset($errors['reason'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['reason']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($appointment['notes']); ?></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="scheduled" <?php echo $appointment['status'] === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                        <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="no-show" <?php echo $appointment['status'] === 'no-show' ? 'selected' : ''; ?>>No Show</option>
                    </select>
                </div>
                
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $action === 'create' ? 'Create Appointment' : 'Update Appointment'; ?>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>