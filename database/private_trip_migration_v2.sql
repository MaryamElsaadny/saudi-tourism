-- =============================================
-- Smart Tourism KSA - Private Trip System Migration (FIXED)
-- =============================================

USE smart_tourism_ksa;

-- 1. Extend privatetrip table
ALTER TABLE privatetrip
    ADD COLUMN IF NOT EXISTS guide_id INT DEFAULT NULL,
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

-- Foreign key for guide_id
ALTER TABLE privatetrip
    ADD CONSTRAINT fk_pt_guide_fixed
    FOREIGN KEY (guide_id) REFERENCES tourguide(tourID) ON DELETE SET NULL;

-- 2. Extend tripplan table
ALTER TABLE tripplan
    ADD COLUMN IF NOT EXISTS day_number INT DEFAULT 1,
    ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- 3. Extend tourguide
ALTER TABLE tourguide
    ADD COLUMN IF NOT EXISTS specialization VARCHAR(100) DEFAULT 'General Tours',
    ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 4.50,
    ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL;

-- 4. Extend place table
ALTER TABLE place
    ADD COLUMN IF NOT EXISTS placeImage2 VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS placeImage3 VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 4.00,
    ADD COLUMN IF NOT EXISTS duration_hours DECIMAL(4,2) DEFAULT 2.00;
