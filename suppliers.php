<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';

$sql = "SELECT * FROM suppliers
        WHERE deleted_status = 'Active'
        ORDER BY supplier_name ASC";$result = $conn->query($sql);

include 'header.php';
?>

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="content">
    <h1 class="page-title">Suppliers List</h1>
        <?php include 'breadcrumb.php'; ?>

    <div class="page-card">
        <a class="action-btn" href="add_supplier.php"><i class="fa-solid fa-plus"></i> Add Supplier</a>
        <a class="action-btn" href="add_product.php"><i class="fa-solid fa-plus"></i> Add Product</a>
        <a class="action-btn" href="inventory.php"><i class="fa-solid fa-boxes-stacked"></i> View Inventory</a>
        <a class="action-btn" href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <div class="page-card">
        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Supplier Name</th>
                    <th>Contact Person</th>
                    <th>Phone Number/Email</th>
                    <th>Actions</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['contact_person']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td>
                            <div class="action-group">
                                    <a class="btn-sm btn-edit icon-only" href="edit_supplier.php?id=<?php echo $row['supplier_id']; ?>" title="Edit supplier" aria-label="Edit supplier">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
<a class="btn-sm btn-deactivate icon-only"
   href="javascript:void(0);"
   title="Deactivate supplier"
   aria-label="Deactivate supplier"
   onclick="openConfirmModal(
       'delete_supplier.php?id=<?php echo $row['supplier_id']; ?>',
       'Deactivate Supplier',
       'This supplier will be moved to inactive records and can be reactivated later.'
   )">
   <i class="fa-solid fa-box-archive"></i>
</a>                                    <a class="btn-sm btn-delete icon-only" href="javascript:void(0);"
   title="Delete supplier"
   aria-label="Delete supplier"
   onclick="openConfirmModal(
       'delete_supplier_record.php?id=<?php echo $row['supplier_id']; ?>',
       'Delete Supplier',
       'This supplier will be moved to deleted records history and can be restored later.'
   )">
   <i class="fa-solid fa-trash-can"></i>
</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="empty-message">No suppliers found yet.</p>
        <?php endif; ?>
    </div>

<?php include 'footer.php'; ?>
