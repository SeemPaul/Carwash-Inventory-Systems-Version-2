CREATE TABLE IF NOT EXISTS password_reset_requests (
    request_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    requested_password_hash VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by INT NULL,
    request_ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    requested_email_sent_at DATETIME NULL,
    decision_email_sent_at DATETIME NULL,
    PRIMARY KEY (request_id),
    KEY idx_password_reset_status_requested (status, requested_at),
    KEY idx_password_reset_user_status (user_id, status),
    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_password_reset_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
