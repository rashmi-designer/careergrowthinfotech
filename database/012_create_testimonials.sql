-- Migration 012: Create manageable testimonials.
-- Run inside the job_portal database after the existing migrations.

CREATE TABLE IF NOT EXISTS testimonials (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    candidate_name VARCHAR(150) NOT NULL,
    candidate_photo VARCHAR(255) DEFAULT NULL,
    designation VARCHAR(150) DEFAULT NULL,
    company_name VARCHAR(150) DEFAULT NULL,
    rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
    feedback TEXT NOT NULL,
    display_order INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('draft', 'published', 'unpublished') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_testimonials_status_order (status, display_order, created_at),
    KEY idx_testimonials_candidate_name (candidate_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
