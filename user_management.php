<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'csrf.php';
include 'password_reset_helper.php';

ensure_password_reset_table($conn);
expire_password_reset_requests($conn);

$pending_password_resets = $conn->query("
    SELECT
        pr.request_id,
        pr.requested_at,
        u.full_name,
        u.username,
        u.email,
        u.status AS user_status
    FROM password_reset_requests pr
    INNER JOIN users u ON u.user_id = pr.user_id
    WHERE pr.status = 'Pending'
    ORDER BY pr.requested_at ASC
");

$pending_users = $conn->query("
    SELECT user_id, full_name, username, email, role, status, created_at
    FROM users
    WHERE status = 'Pending'
    ORDER BY created_at ASC
");

$active_users = $conn->query("
    SELECT user_id, full_name, username, email, role, status, created_at
    FROM users
    WHERE status IN ('Active', 'Inactive')
    ORDER BY status ASC, full_name ASC
");

include 'header.php';
?>

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="content">
        <h1 class="page-title">User Management</h1>

        <?php include 'breadcrumb.php'; ?>

        <div class="page-card">
            <a class="action-btn" href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a class="action-btn" href="audit_logs.php"><i class="fa-solid fa-shield-halved"></i> Audit Logs</a>
        </div>

        <div class="page-card">
            <h3>Password Change Requests</h3>

            <?php if ($pending_password_resets && $pending_password_resets->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Account Status</th>
                        <th>Requested</th>
                        <th>Action</th>
                    </tr>

                    <?php while ($row = $pending_password_resets->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['user_status']); ?></td>
                            <td><?php echo htmlspecialchars($row['requested_at']); ?></td>
                            <td class="table-actions">
                                <form method="POST" action="review_password_reset.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="request_id" value="<?php echo (int)$row['request_id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn-sm btn-restore icon-only" title="Approve password change" aria-label="Approve password change">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>

                                <form method="POST" action="review_password_reset.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="request_id" value="<?php echo (int)$row['request_id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn-sm btn-delete icon-only" title="Reject password change" aria-label="Reject password change">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p class="empty-message">No pending password change requests right now.</p>
            <?php endif; ?>
        </div>

        <div class="page-card">
            <h3>Pending Staff Accounts</h3>

            <?php if ($pending_users && $pending_users->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>

                    <?php while ($row = $pending_users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['role']); ?></td>
                            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td class="table-actions">
                                <form method="POST" action="update_user_status.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo (int)$row['user_id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn-sm btn-restore icon-only" title="Approve account" aria-label="Approve account">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>

                                <form method="POST" action="update_user_status.php">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo (int)$row['user_id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn-sm btn-delete icon-only" title="Reject account" aria-label="Reject account">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p class="empty-message">No pending staff accounts right now.</p>
            <?php endif; ?>
        </div>

        <div class="page-card">
            <h3>Active and Inactive Users</h3>

            <?php if ($active_users && $active_users->num_rows > 0): ?>
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>

                    <?php while ($row = $active_users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['role']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td class="table-actions">
                                <?php if ((int)$row['user_id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="empty-message">Current user</span>
                                <?php elseif ($row['status'] === 'Active'): ?>
                                    <form method="POST" action="update_user_status.php">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="user_id" value="<?php echo (int)$row['user_id']; ?>">
                                        <input type="hidden" name="action" value="deactivate">
                                        <button type="submit" class="btn-sm btn-delete icon-only" title="Deactivate account" aria-label="Deactivate account">
                                            <i class="fa-solid fa-user-slash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="update_user_status.php">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="user_id" value="<?php echo (int)$row['user_id']; ?>">
                                        <input type="hidden" name="action" value="reactivate">
                                        <button type="submit" class="btn-sm btn-restore icon-only" title="Reactivate account" aria-label="Reactivate account">
                                            <i class="fa-solid fa-user-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p class="empty-message">No user accounts found.</p>
            <?php endif; ?>
        </div>

<?php include 'footer.php'; ?>
