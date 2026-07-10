<?php
include 'auth.php';
include 'config.php';


$sql = "SELECT * FROM services 
        WHERE deleted_status = 'Active' 
        ORDER BY service_name ASC";$result = $conn->query($sql);

include 'header.php';
?>

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="content">
    <h1 class="page-title">Services List</h1>
        <?php include 'breadcrumb.php'; ?>

    <div class="page-card">
<?php if (in_array($_SESSION['role'], ['Admin', 'Manager', 'Owner'])): ?>
    <a class="action-btn" href="add_service.php"><i class="fa-solid fa-plus"></i> Add Service</a>
    <a class="action-btn" href="service_products.php"><i class="fa-solid fa-link"></i> Assign Products</a>
<?php endif; ?>
        <a class="action-btn" href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <div class="page-card">
        <table>
            <tr>
                <th>Service Name</th>
                <th>Description</th>
                <th>Estimated Duration</th>
                <th>Status</th>
                <?php if (in_array($_SESSION['role'], ['Admin', 'Manager', 'Owner'])): ?>
    <th>Actions</th>
<?php endif; ?>
            </tr>

            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['description']); ?></td>
                    <td><?php echo htmlspecialchars($row['estimated_duration']); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
<?php if (in_array($_SESSION['role'], ['Admin', 'Manager', 'Owner'])): ?>
    <td>
<div class="action-group">
    <a class="btn-sm btn-edit icon-only" href="edit_service.php?id=<?php echo $row['service_id']; ?>" title="Edit service" aria-label="Edit service">
        <i class="fa-solid fa-pen"></i>
    </a>
    
    <a class="btn-sm btn-deactivate icon-only" href="javascript:void(0);" title="Deactivate service" aria-label="Deactivate service" onclick="openConfirmModal('delete_service.php?id=<?php echo $row['service_id']; ?>', 'Deactivate Service', 'This service will be moved to inactive records and can be reactivated later.')">
        <i class="fa-solid fa-box-archive"></i>
    </a>
    <a class="btn-sm btn-delete icon-only" href="javascript:void(0);" title="Delete service" aria-label="Delete service" onclick="openConfirmModal('delete_service_record.php?id=<?php echo $row['service_id']; ?>', 'Delete Service', 'This service will be moved to deleted records history and can be restored later.')">
        <i class="fa-solid fa-trash-can"></i>
    </a>
</div>
    </td>
<?php endif; ?>
                </tr>
            <?php endwhile; ?>
        </table>
      </div>

<?php include 'footer.php'; ?>
