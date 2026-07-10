<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner']);

$_SESSION['toast_type'] = 'warning';
$_SESSION['toast_title'] = 'Direct Reset Disabled';
$_SESSION['toast_message'] = 'Users must request password changes from the login page. Administrators can only approve or reject those requests.';

header('Location: user_management.php');
exit();
?>
