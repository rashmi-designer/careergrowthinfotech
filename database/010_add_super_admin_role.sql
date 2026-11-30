-- Migration 010: Add the super_admin role and promote the confirmed owner account
-- Safe to rerun: the ENUM modification is idempotent and the owner update is targeted.

ALTER TABLE users
    MODIFY COLUMN role ENUM('candidate','admin','super_admin') NOT NULL DEFAULT 'candidate';

UPDATE users
SET role = 'super_admin'
WHERE id = 1
  AND email = 'ankitkumarbup@gmail.com'
  AND role = 'admin'
  AND status = 1;
