-- =====================================================
-- MediRush.BD — Migration: add soft-delete status to clients
-- Run this once against an existing medirush_bd database.
-- =====================================================

USE medirush_bd;

ALTER TABLE clients
    ADD COLUMN status TINYINT(1) NOT NULL DEFAULT 1 AFTER email;
    -- status: 1 = active, 0 = deleted (soft-deleted)

ALTER TABLE clients
    ADD INDEX idx_client_status (status);
