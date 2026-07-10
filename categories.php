<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';

$sql = "SELECT * FROM categories 
        WHERE deleted_status = 'Active'
        ORDER BY category_name ASC";$result = $conn->query($sql);

include 'header.php';
?>

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="content">
    <h1 class="page-title">Categories List</h1>
        <?php include 'breadcrumb.php'; ?>

    <div class="page-card">
        <a class="action-btn" href="add_category.php"><i class="fa-solid fa-plus"></i> Add Category</a>
        <a class="action-btn" href="add_product.php"><i class="fa-solid fa-plus"></i> Add Product</a>
        <a class="action-btn" href="inventory.php"><i class="fa-solid fa-boxes-stacked"></i> Inventory</a>
    </div>

    <div class="page-card">
        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                        <td>
                                 <div class="action-group">
                                 <a class="btn-sm btn-edit icon-only" href="edit_category.php?id=<?php echo $row['category_id']; ?>" title="Edit category" aria-label="Edit category">
                                     <i class="fa-solid fa-pen"></i>
                                 </a>
                                 <a class="btn-sm btn-deactivate icon-only"
   href="javascript:void(0);"
   title="Deactivate category"
   aria-label="Deactivate category"
   onclick="openConfirmModal(
       'delete_category.php?id=<?php echo $row['category_id']; ?>',
       'Deactivate Category',
       'This category will be moved to inactive records and can be reactivated later.'
   )">
   <i class="fa-solid fa-box-archive"></i>
</a>
                                 <a class="btn-sm btn-delete icon-only" href="javascript:void(0);"
   title="Delete category"
   aria-label="Delete category"
   onclick="openConfirmModal(
       'delete_category_record.php?id=<?php echo $row['category_id']; ?>',
       'Delete Category',
       'This category will be moved to deleted records history and can be restored later.'
   )">
   <i class="fa-solid fa-trash-can"></i>
</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="empty-message">No categories found.</p>
        <?php endif; ?>
    </div>
<?php include 'footer.php'; ?>
