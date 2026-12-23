-- Apply only after reviewing the production schema and taking a backup.
-- This migration is intentionally separate from the test-only SQLite schema.
ALTER TABLE `tbl_login`
    MODIFY COLUMN `password` VARCHAR(255) NOT NULL,
    ADD COLUMN `employee_id` INT NULL AFTER `Status`,
    ADD CONSTRAINT `fk_tbl_login_employee` FOREIGN KEY (`employee_id`) REFERENCES `tbl_employeemaster` (`empid`);

CREATE TABLE `api_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `revoked_at` DATETIME NULL,
    `last_used_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_api_tokens_hash` (`token_hash`),
    KEY `idx_api_tokens_user` (`user_id`),
    KEY `idx_api_tokens_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `api_login_attempts` (
    `login_key` CHAR(64) NOT NULL,
    `ip_key` CHAR(64) NOT NULL,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `window_started_at` DATETIME NOT NULL,
    `blocked_until` DATETIME NULL,
    PRIMARY KEY (`login_key`, `ip_key`),
    KEY `idx_api_login_blocked` (`blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
