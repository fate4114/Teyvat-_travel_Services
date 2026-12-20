CREATE TABLE IF NOT EXISTS inquiries (
    inquiry_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_key CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    nation VARCHAR(30) NULL,
    message VARCHAR(2000) NOT NULL,
    status ENUM('pending','resolved') NOT NULL DEFAULT 'pending',
    handled_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    CONSTRAINT fk_inquiry_director FOREIGN KEY (handled_by)
        REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_inquiry_queue (status, inquiry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
