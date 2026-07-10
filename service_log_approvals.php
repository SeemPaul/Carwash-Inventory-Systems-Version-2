<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'csrf.php';
include 'pending_service_log_helper.php';

ensure_pending_service_logs_table($conn);

$pending_requests = $conn->query("
    SELECT 
        psl.request_id,
        psl.remarks,
        psl.status,
        psl.requested_at,
        u.full_name,
        u.username,
        s.service_name
    FROM pending_service_logs psl
    INNER JOIN users u ON psl.user_id = u.user_id
    INNER JOIN services s ON psl.service_id = s.service_id
    WHERE psl.status = 'Pending'
    ORDER BY psl.requested_at ASC
");

$reviewed_requests = $conn->query("
    SELECT 
        psl.request_id,
        psl.remarks,
        psl.status,
        psl.requested_at,
        psl.reviewed_at,
        requester.full_name AS requester_name,
        reviewer.full_name AS reviewer_name,
        s.service_name
    FROM pending_service_logs psl
    INNER JOIN users requester ON psl.user_id = requester.user_id
    LEFT JOIN users reviewer ON psl.reviewed_by = reviewer.user_id
    INNER JOIN services s ON psl.service_id = s.service_id
    WHERE psl.status IN ('Approved', 'Rejected')
    ORDER BY psl.reviewed_at DESC
    LIMIT 20
");

include 'header.php';
?>

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="content">
        <h1 class="page-title">Service Usage Approvals</h1>

        <?php include 'breadcrumb.php'; ?>

        <div class="page-card">
            <a class="action-btn" href="log_service.php"><i class="fa-solid fa-clipboard-check"></i> Log Service Usage</a>
            <a class="action-btn" href="usage_logs.php"><i class="fa-solid fa-file-lines"></i> Usage Logs</a>
            <a class="action-btn" href="inventory.php"><i class="fa-solid fa-boxes-stacked"></i> Inventory</a>
        </div>

        <div class="page-card">
            <h3>Pending Service Logs</h3>

            <?php if ($pending_requests && $pending_requests->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>Requested By</th>
                        <th>Service</th>
                        <th>Remarks</th>
                        <th>Requested At</th>
                        <th>Action</th>
                    </tr>

                    <?php while ($row = $pending_requests->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name'] ?: $row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['remarks'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['requested_at']); ?></td>
                            <td class="table-actions">
                                <form method="POST" action="review_service_log_request.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="request_id" value="<?php echo (int)$row['request_id']; ?>">
                                    <input type="hidden" name="decision" value="approve">
                                    <button type="submit" class="btn-sm btn-restore icon-only" title="Approve service usage" aria-label="Approve service usage">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>

                                <form method="POST" action="review_service_log_request.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="request_id" value="<?php echo (int)$row['request_id']; ?>">
                                    <input type="hidden" name="decision" value="reject">
                                    <button type="submit" class="btn-sm btn-delete icon-only" title="Reject service usage" aria-label="Reject service usage">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p class="empty-message">No pending service usage requests right now.</p>
            <?php endif; ?>
        </div>

        <div class="page-card">
            <h3>Recently Reviewed</h3>

            <?php if ($reviewed_requests && $reviewed_requests->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>Requested By</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Reviewed By</th>
                        <th>Reviewed At</th>
                    </tr>

                    <?php while ($row = $reviewed_requests->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['requester_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['reviewer_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['reviewed_at'] ?? 'N/A'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p class="empty-message">No reviewed requests yet.</p>
            <?php endif; ?>
        </div>

<?php include 'footer.php'; ?>
