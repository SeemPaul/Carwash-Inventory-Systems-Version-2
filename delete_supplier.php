<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';

require_post_csrf();

if (!isset($_GET['id'])) {
    die("Supplier ID is missing.");
}

$supplier_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT supplier_name FROM suppliers WHERE supplier_id = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("Supplier not found.");
}

$supplier = $result->fetch_assoc();
$supplier_name = $supplier['supplier_name'];
$stmt->close();

$stmt = $conn->prepare("UPDATE suppliers SET status = 'Inactive' WHERE supplier_id = ?");
$stmt->bind_param("i", $supplier_id);

if ($stmt->execute()) {
    log_audit(
        $conn,
        'Deactivated Supplier',
        'Suppliers',
        'Set supplier as Inactive: ' . $supplier_name
    );

    header("Location: suppliers.php");
    $_SESSION['toast_type'] = 'success';
    $_SESSION['toast_title'] = 'Supplier Deactivated';
    $_SESSION['toast_message'] = 'The supplier was moved to inactive records.';
    exit();
} else {
    die("Failed to deactivate supplier.");
}
