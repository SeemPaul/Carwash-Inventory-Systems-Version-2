<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';
include 'password_reset_helper.php';
include 'email_notifications.php';

require_post_csrf();
ensure_password_reset_table($conn);
expire_password_reset_requests($conn);

$request_id = (int)($_POST['request_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($request_id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    http_response_code(400);
    die('Invalid password change review request.');
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("
        SELECT
            pr.request_id,
            pr.user_id,
            pr.requested_password_hash,
            pr.status,
            u.full_name,
            u.username,
            u.email
        FROM password_reset_requests pr
        INNER JOIN users u ON u.user_id = pr.user_id
        WHERE pr.request_id = ?
        FOR UPDATE
    ");
    $stmt->bind_param('i', $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $request = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$request || $request['status'] !== 'Pending') {
        throw new RuntimeException('This password change request is no longer pending.');
    }

    $decision = $action === 'approve' ? 'Approved' : 'Rejected';

    if ($decision === 'Approved') {
        $update_user = $conn->prepare("
            UPDATE users
            SET password = ?
            WHERE user_id = ?
        ");
        $update_user->bind_param(
            'si',
            $request['requested_password_hash'],
            $request['user_id']
        );
        $update_user->execute();
        $update_user->close();
    }

    $update_request = $conn->prepare("
        UPDATE password_reset_requests
        SET status = ?,
            reviewed_at = NOW(),
            reviewed_by = ?,
            requested_password_hash = ''
        WHERE request_id = ?
          AND status = 'Pending'
    ");
    $reviewer_id = (int)$_SESSION['user_id'];
    $update_request->bind_param('sii', $decision, $reviewer_id, $request_id);
    $update_request->execute();

    if ($update_request->affected_rows !== 1) {
        throw new RuntimeException('The password change request could not be updated.');
    }

    $update_request->close();
    $conn->commit();

    log_audit(
        $conn,
        $decision . ' Password Change',
        'Users',
        $decision . ' password change request for: '
            . ($request['full_name'] ?: $request['username'])
    );

    $email_sent = send_password_decision_email(
        $request['email'],
        $request['full_name'] ?: $request['username'],
        $decision
    );

    if ($email_sent) {
        $email_update = $conn->prepare("
            UPDATE password_reset_requests
            SET decision_email_sent_at = NOW()
            WHERE request_id = ?
        ");
        $email_update->bind_param('i', $request_id);
        $email_update->execute();
        $email_update->close();
    }

    $_SESSION['toast_type'] = 'success';
    $_SESSION['toast_title'] = 'Password Request ' . $decision;
    $_SESSION['toast_message'] = $decision === 'Approved'
        ? 'The requested password is now active.'
        : 'The existing password was kept unchanged.';
} catch (Throwable $error) {
    $conn->rollback();
    $_SESSION['toast_type'] = 'error';
    $_SESSION['toast_title'] = 'Review Failed';
    $_SESSION['toast_message'] = $error->getMessage();
}

header('Location: user_management.php');
exit();
?>
