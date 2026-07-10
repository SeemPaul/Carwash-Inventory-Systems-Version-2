<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';

require_post_csrf();

if (!isset($_GET['id'])) {
    die("Service ID is missing.");
}

$service_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT service_name FROM services WHERE service_id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("Service not found.");
}

$service = $result->fetch_assoc();
$service_name = $service['service_name'];
$stmt->close();

$stmt = $conn->prepare("UPDATE services SET deleted_status = 'Deleted' WHERE service_id = ?");
$stmt->bind_param("i", $service_id);

if ($stmt->execute()) {
    log_audit(
        $conn,
        'Deleted Service',
        'Services',
        'Moved service to deleted history: ' . $service_name
    );

    header("Location: services.php");
    $_SESSION['toast_type'] = 'success';
    $_SESSION['toast_title'] = 'Service Deleted';
    $_SESSION['toast_message'] = 'The service was moved to deleted records history.';
    exit();
} else {
    die("Failed to delete service.");
}
