-- =============================================
-- SMART TOURISM - SAFE DATABASE UPDATE
-- No duplicate column errors
-- =============================================

USE smart_tourism_ksa;

-- =============================================
-- ADMIN TABLE
-- =============================================
ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS adminBio TEXT NULL,
ADD COLUMN IF NOT EXISTS adminPhoto VARCHAR(255) NULL;

-- =============================================
-- BOOKING TRIP TABLE
-- =============================================
ALTER TABLE bookingtrip 
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- =============================================
-- CHAT TABLE
-- =============================================
ALTER TABLE chat 
ADD COLUMN IF NOT EXISTS isRead TINYINT(1) DEFAULT 0;

-- =============================================
-- TOUR GUIDE TABLE
-- =============================================
ALTER TABLE tourguide 
ADD COLUMN IF NOT EXISTS specialization VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS bio TEXT NULL,
ADD COLUMN IF NOT EXISTS lastSeen TIMESTAMP NULL DEFAULT NULL;

-- =============================================
-- PLACE TABLE
-- =============================================
ALTER TABLE place 
ADD COLUMN IF NOT EXISTS placeImage2 VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS placeImage3 VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS duration_hours INT NULL;

-- =============================================
-- PRIVATE TRIP TABLE
-- =============================================
ALTER TABLE privatetrip 
ADD COLUMN IF NOT EXISTS guideID INT NULL,
ADD COLUMN IF NOT EXISTS trip_type VARCHAR(50) NULL,
ADD COLUMN IF NOT EXISTS num_persons INT NULL,
ADD COLUMN IF NOT EXISTS budget_min DECIMAL(10,2) NULL,
ADD COLUMN IF NOT EXISTS budget_max DECIMAL(10,2) NULL,
ADD COLUMN IF NOT EXISTS description TEXT NULL,
ADD COLUMN IF NOT EXISTS trip_image VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,8) NULL,
ADD COLUMN IF NOT EXISTS longitude DECIMAL(11,8) NULL,
ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'wait',
ADD COLUMN IF NOT EXISTS guide_notes TEXT NULL,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;