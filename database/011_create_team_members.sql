-- Migration 011: Add manageable About page team members.
-- Run inside the job_portal database after the existing migrations.

CREATE TABLE IF NOT EXISTS team_members (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    designation VARCHAR(180) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    is_ceo TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_team_members_display (is_active, is_ceo, display_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order) VALUES
('Nayan Patil', 'HR | Pune', 0, 1, 1),
('Manali Pardeshi', 'HR | Nashik', 0, 1, 2),
('Rahul Rajput', 'HR | Sambhajinagar', 0, 1, 3),
('Sachin Dumpalwar', 'HR | Nagpur', 0, 1, 4),
('Manish Jaiswal', 'HR | Hyderabad', 0, 1, 5),
('Atul Khule', 'Marketing & Development', 0, 1, 6),
('Dipali Kulkarni', 'HR | Yavatmal, Amravati', 0, 1, 7),
('Manisha Jadhav', 'HR | Akola', 0, 1, 8);
