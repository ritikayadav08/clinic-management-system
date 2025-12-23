<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

checkAuth();
if (!isAdmin()) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Billing Management";
include '../../includes/header.php';

// Handle payment status update
if (isset($_POST['update_status'])) {
    $bill_id = intval($_POST['bill_id']);
    $status = $conn->real_escape_string($_POST['status']);
    
    $stmt = $conn->prepare("UPDATE bills SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $bill_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Bill status updated successfully";
    } else {
        $_SESSION['error'] = "Error updating bill status";
    }
    
    $stmt->close();
    header("Location: billing.php");
    exit();
}

// Fetch all bills
$query = "SELECT b.id, b.bill_date, b.due_date, b.total_amount, b.status, 
          p.name as patient_name, u.name as created_by
          FROM bills b
          JOIN patients p ON b.patient_id = p.user_id
          JOIN users u ON b.created_by = u.id
          ORDER BY b.bill_date DESC";
$result = $conn->query($query);
?>

<div class="billing">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Billing Management</h2>
        <a href="create.php" class="btn btn-primary">Create New Bill</a>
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
                <table class="table table-hover" id="billsTable">
                    <thead>
                        <tr>
                            <th>Bill #</th>
                            <th>Patient</th>
                            <th>Bill Date</th>
                            <th>Due Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($bill = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo str_pad($bill['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo $bill['patient_name']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($bill['bill_date'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($bill['due_date'])); ?></td>
                            <td>$<?php echo number_format($bill['total_amount'], 2); ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="bill_id" value="<?php echo $bill['id']; ?>">
                                    <select name="status" class="form-select form-select-sm status-select" onchange="this.form.submit()">
                                        <option value="pending" <?php echo $bill['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="paid" <?php echo $bill['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                        <option value="overdue" <?php echo $bill['status'] == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                                        <option value="cancelled" <?php echo $bill['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <noscript><button type="submit" name="update_status" class="btn btn-sm btn-outline-primary mt-1">Update</button></noscript>
                                </form>
                            </td>
                            <td><?php echo $bill['created_by']; ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="view.php?id=<?php echo $bill['id']; ?>" class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $bill['id']; ?>" class="btn btn-outline-success" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="print.php?id=<?php echo $bill['id']; ?>" class="btn btn-outline-info" title="Print" target="_blank">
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

<script>
$(document).ready(function() {
    $('#billsTable').DataTable({
        responsive: true,
        dom: '<"top"lf>rt<"bottom"ip>',
        columnDefs: [
            { responsivePriority: 1, targets: 1 },
            { responsivePriority: 2, targets: 4 },
            { responsivePriority: 3, targets: -1 }
        ]
    });
    
    // Style status select based on value
    $('.status-select').each(function() {
        let status = $(this).val();
        let color = 'secondary';
        
        if (status == 'paid') color = 'success';
        else if (status == 'pending') color = 'warning';
        else if (status == 'overdue') color = 'danger';
        else if (status == 'cancelled') color = 'dark';
        
        $(this).addClass('bg-' + color + ' text-white border-' + color);
    });
    
    $('.status-select').change(function() {
        let status = $(this).val();
        let color = 'secondary';
        
        if (status == 'paid') color = 'success';
        else if (status == 'pending') color = 'warning';
        else if (status == 'overdue') color = 'danger';
        else if (status == 'cancelled') color = 'dark';
        
        $(this).removeClass (function (index, className) {
            return (className.match (/(^|\s)bg-\S+/g) || []).join(' ');
        }).removeClass (function (index, className) {
            return (className.match (/(^|\s)text-\S+/g) || []).join(' ');
        }).removeClass (function (index, className) {
            return (className.match (/(^|\s)border-\S+/g) || []).join(' ');
        }).addClass('bg-' + color + ' text-white border-' + color);
    });
});
</script>

<?php include '../../includes/footer.php'; ?>