<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';

require_post_csrf();

if (!isset($_GET['id'])) {
    die("Category ID is missing.");
}

$category_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT category_name FROM categories WHERE category_id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("Category not found.");
}

$category = $result->fetch_assoc();
$category_name = $category['category_name'];
$stmt->close();

$stmt = $conn->prepare("UPDATE categories SET status = 'Inactive' WHERE category_id = ?");
$stmt->bind_param("i", $category_id);

if ($stmt->execute()) {
    log_audit(
        $conn,
        'Deactivated Category',
        'Categories',
        'Set category as Inactive: ' . $category_name
    );

    header("Location: categories.php");
    $_SESSION['toast_type'] = 'success';
    $_SESSION['toast_title'] = 'Category Deactivated';
    $_SESSION['toast_message'] = 'The category was moved to inactive records.';
    exit();
} else {
    die("Failed to deactivate category.");
}
