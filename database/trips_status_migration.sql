-- =============================================
-- Admin Trip Management Migration
-- Run once in phpMyAdmin on smart_tourism_ksa
-- =============================================

USE smart_tourism_ksa;

-- Add 'status' column to trips if it doesn't already exist
ALTER TABLE trips
    ADD COLUMN IF NOT EXISTS `status` VARCHAR(20) DEFAULT 'upcoming'
    AFTER `current_participants`;

-- Ensure uploads/trips directory can be created (no SQL needed)
-- Constraint check: valid status values are upcoming, active, finished, closed
