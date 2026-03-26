CREATE TABLE IF NOT EXISTS access_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_id INT UNSIGNED NOT NULL,
    public_token VARCHAR(128) NOT NULL,
    ip_address VARCHAR(64) NOT NULL DEFAULT '',
    user_agent TEXT NULL,
    verify_result VARCHAR(30) NOT NULL DEFAULT 'unknown',
    verify_mode VARCHAR(30) NOT NULL DEFAULT 'password',
    accessed_at DATETIME NOT NULL,
    KEY idx_access_logs_case_id (case_id),
    KEY idx_access_logs_token (public_token),
    KEY idx_access_logs_accessed_at (accessed_at),
    CONSTRAINT fk_access_logs_case_id FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
