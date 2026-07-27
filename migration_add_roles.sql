-- =====================================================
-- MediRush.BD — Migration: roles + account locking for users
-- Run this once against an existing medirush_bd database.
-- =====================================================

USE medirush_bd;

ALTER TABLE users
    ADD COLUMN role ENUM('admin', 'editor', 'viewer') NOT NULL DEFAULT 'viewer' AFTER password,
    ADD COLUMN is_locked TINYINT(1) NOT NULL DEFAULT 0 AFTER role;

-- Promote the existing default admin account to the admin role.
UPDATE users SET role = 'admin' WHERE username = 'admin';
