<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';

require_post_csrf();

$user_id = (int)($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($user_id <= 0) {
    die("User ID is missing.");
}

if ($user_id === (int)$_SESSION['user_id'] && in_array($action, ['reject', 'deactivate'], true)) {
    $_SESSION['toast_type'] = 'error';
    $_SESSION['toast_title'] = 'Action Blocked';
    $_SESSION['toast_message'] = 'You cannot deactivate your own account.';
    header("Location: user_management.php");
    exit();
}

$stmt = $conn->prepare("SELECT full_name, username, status FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();
$stmt->close();

$new_status = null;
$audit_action = '';
$toast_title = '';
$toast_message = '';

if ($action === 'approve') {
    $new_status = 'Active';
    $audit_action = 'Approved User';
    $toast_title = 'User Approved';
    $toast_message = 'The account can now log in and use assigned system features.';
} elseif ($action === 'reject') {
    $new_status = 'Inactive';
    $audit_action = 'Rejected User';
    $toast_title = 'User Rejected';
    $toast_message = 'The pending account was set to inactive.';
} elseif ($action === 'deactivate') {
    $new_status = 'Inactive';
    $audit_action = 'Deactivated User';
    $toast_title = 'User Deactivated';
    $toast_message = 'The account can no longer log in.';
} elseif ($action === 'reactivate') {
    $new_status = 'Active';
    $audit_action = 'Reactivated User';
    $toast_title = 'User Reactivated';
    $toast_message = 'The account can now log in again.';
} else {
    die("Invalid action.");
}

$stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
$stmt->bind_param("si", $new_status, $user_id);

if ($stmt->execute()) {
    log_audit(
        $conn,
        $audit_action,
        'Users',
        $audit_action . ': ' . ($user['full_name'] ?: $user['username'])
    );

    $_SESSION['toast_type'] = 'success';
    $_SESSION['toast_title'] = $toast_title;
    $_SESSION['toast_message'] = $toast_message;
    header("Location: user_management.php");
    exit();
}

die("Failed to update user account.");
?>
