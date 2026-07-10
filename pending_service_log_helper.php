<?php
function ensure_pending_service_logs_table($conn) {
    $sql = "
        CREATE TABLE IF NOT EXISTS pending_service_logs (
            request_id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            service_id INT(11) NOT NULL,
            remarks TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Pending',
            admin_note TEXT NULL,
            requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            reviewed_by INT(11) NULL,
            reviewed_at DATETIME NULL,
            service_log_id INT(11) NULL,
            PRIMARY KEY (request_id),
            INDEX idx_pending_service_logs_status (status),
            INDEX idx_pending_service_logs_user (user_id),
            INDEX idx_pending_service_logs_service (service_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";

    if (!$conn->query($sql)) {
        throw new Exception("Unable to prepare service approval table: " . $conn->error);
    }
}
?>
