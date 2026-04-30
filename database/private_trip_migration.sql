-- =============================================
-- Smart Tourism KSA - Private Trip System Migration
-- Run this ONCE to upgrade the private trip feature
-- =============================================

USE smart_tourism_ksa;

-- =============================================
-- 1. Extend privatetrip table
-- =============================================
ALTER TABLE privatetrip
    ADD COLUMN IF NOT EXISTS guideID INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS trip_type VARCHAR(50) DEFAULT 'Cultural',
    ADD COLUMN IF NOT EXISTS num_persons INT DEFAULT 1,
    ADD COLUMN IF NOT EXISTS budget_min DECIMAL(10,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS budget_max DECIMAL(10,2) DEFAULT 5000,
    ADD COLUMN IF NOT EXISTS description TEXT,
    ADD COLUMN IF NOT EXISTS trip_image VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,8) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(11,8) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS status VARCHAR(30) DEFAULT 'draft',
    ADD COLUMN IF NOT EXISTS guide_notes TEXT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Add foreign key for guideID (only if column just added)
-- Wrapped in procedure to avoid error if FK already exists
DROP PROCEDURE IF EXISTS add_fk_guide;
DELIMITER //
CREATE PROCEDURE add_fk_guide()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = 'smart_tourism_ksa'
          AND TABLE_NAME   = 'privatetrip'
          AND CONSTRAINT_NAME = 'fk_pt_guide'
    ) THEN
        ALTER TABLE privatetrip
            ADD CONSTRAINT fk_pt_guide
            FOREIGN KEY (guideID) REFERENCES tourguide(tourID) ON DELETE SET NULL;
    END IF;
END //
DELIMITER ;
CALL add_fk_guide();
DROP PROCEDURE IF EXISTS add_fk_guide;

-- =============================================
-- 2. Extend tripplan table with day_number
-- =============================================
ALTER TABLE tripplan
    ADD COLUMN IF NOT EXISTS day_number INT DEFAULT 1,
    ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- =============================================
-- 3. Extend tourguide with specialization
-- =============================================
ALTER TABLE tourguide
    ADD COLUMN IF NOT EXISTS specialization VARCHAR(100) DEFAULT 'General Tours',
    ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 4.50,
    ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL;

-- Update existing guides with sample specializations
UPDATE tourguide SET specialization = 'Heritage & History Tours' WHERE tourID = 1 AND specialization = 'General Tours';
UPDATE tourguide SET specialization = 'Adventure & Nature Tours' WHERE tourID = 2 AND specialization = 'General Tours';
UPDATE tourguide SET specialization = 'Cultural & Religious Tours' WHERE tourID = 3 AND specialization = 'General Tours';
UPDATE tourguide SET specialization = 'Luxury & City Tours'       WHERE tourID = 4 AND specialization = 'General Tours';

-- =============================================
-- 4. Add image2 & image3 to place if not already present
--    (for Place Details modal gallery)
-- =============================================
ALTER TABLE place
    ADD COLUMN IF NOT EXISTS placeImage2 VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS placeImage3 VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 4.00,
    ADD COLUMN IF NOT EXISTS duration_hours DECIMAL(4,2) DEFAULT 2.00;

-- =============================================
-- Done
-- =============================================
SELECT 'Private Trip Migration completed successfully.' AS result;
