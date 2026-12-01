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

-- Seed only missing records. The name + designation + is_ceo condition preserves existing
-- team member IDs and does not overwrite names, photos, visibility, or display order.
INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Nayan Patil', 'HR | Pune', 0, 1, 1
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Nayan Patil' AND designation = 'HR | Pune' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Manali Pardeshi', 'HR | Nashik', 0, 1, 2
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Manali Pardeshi' AND designation = 'HR | Nashik' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Rahul Rajput', 'HR | Sambhajinagar', 0, 1, 3
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Rahul Rajput' AND designation = 'HR | Sambhajinagar' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Sachin Dumpalwar', 'HR | Nagpur', 0, 1, 4
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Sachin Dumpalwar' AND designation = 'HR | Nagpur' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Manish Jaiswal', 'HR | Hyderabad', 0, 1, 5
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Manish Jaiswal' AND designation = 'HR | Hyderabad' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Atul Khule', 'Marketing & Development', 0, 1, 6
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Atul Khule' AND designation = 'Marketing & Development' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Dipali Kulkarni', 'HR | Yavatmal, Amravati', 0, 1, 7
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Dipali Kulkarni' AND designation = 'HR | Yavatmal, Amravati' AND is_ceo = 0
);

INSERT INTO team_members (name, designation, is_ceo, is_active, display_order)
SELECT 'Manisha Jadhav', 'HR | Akola', 0, 1, 8
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM team_members
    WHERE name = 'Manisha Jadhav' AND designation = 'HR | Akola' AND is_ceo = 0
);
