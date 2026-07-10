<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';
include 'pending_service_log_helper.php';
include 'service_usage_helper.php';

require_post_csrf();
ensure_pending_service_logs_table($conn);

$request_id = (int)($_POST['request_id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$reviewer_id = (int)$_SESSION['user_id'];

if ($request_id <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
    die("Invalid request.");
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("
        SELECT request_id, user_id, service_id, remarks, status
        FROM pending_service_logs
        WHERE request_id = ?
        FOR UPDATE
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result || $result->num_rows === 0) {
        throw new Exception("Service usage request not found.");
    }

    $request = $result->fetch_assoc();
    $stmt->close();

    if ($request['status'] !== 'Pending') {
        throw new Exception("This request has already been reviewed.");
    }

    if ($decision === 'approve') {
        $service_log_id = apply_service_usage(
            $conn,
            (int)$request['service_id'],
            (int)$request['user_id'],
            $request['remarks'] ?? '',
            date("Y-m-d H:i:s")
        );

        $status = 'Approved';
        $stmt = $conn->prepare("
            UPDATE pending_service_logs
            SET status = ?, reviewed_by = ?, reviewed_at = NOW(), service_log_id = ?
            WHERE request_id = ?
        ");
        $stmt->bind_param("siii", $status, $reviewer_id, $service_log_id, $request_id);
        $stmt->execute();
        $stmt->close();

        log_audit(
            $conn,
            'Approved Service Usage',
            'Service Approvals',
            'Approved pending service usage request ID: ' . $request_id
        );

        $_SESSION['toast_type'] = 'success';
        $_SESSION['toast_title'] = 'Service Usage Approved';
        $_SESSION['toast_message'] = 'Inventory was updated and the usage log was recorded.';
    } else {
        $status = 'Rejected';
        $stmt = $conn->prepare("
            UPDATE pending_service_logs
            SET status = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE request_id = ?
        ");
        $stmt->bind_param("sii", $status, $reviewer_id, $request_id);
        $stmt->execute();
        $stmt->close();

        log_audit(
            $conn,
            'Rejected Service Usage',
            'Service Approvals',
            'Rejected pending service usage request ID: ' . $request_id
        );

        $_SESSION['toast_type'] = 'success';
        $_SESSION['toast_title'] = 'Service Usage Rejected';
        $_SESSION['toast_message'] = 'No inventory changes were applied.';
    }

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['toast_type'] = 'error';
    $_SESSION['toast_title'] = 'Review Failed';
    $_SESSION['toast_message'] = $e->getMessage();
}

header("Location: service_log_approvals.php");
exit();
?>
