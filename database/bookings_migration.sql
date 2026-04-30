-- =============================================
-- My Bookings Feature Migration — Smart Tourism KSA
-- Run once in phpMyAdmin on the smart_tourism_ksa database
-- =============================================

USE smart_tourism_ksa;

-- =============================================
-- bookings Table
-- Links tourist → trips (the modern trips table)
-- Status: pending → guide can confirm or cancel
-- =============================================
CREATE TABLE IF NOT EXISTS bookings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    trip_id      INT NOT NULL,
    tourist_id   INT NOT NULL,
    seats        INT NOT NULL DEFAULT 1,
    booking_date DATE NOT NULL,
    status       ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id)    REFERENCES trips(id)             ON DELETE CASCADE,
    FOREIGN KEY (tourist_id) REFERENCES tourist(touristID)    ON DELETE CASCADE,
    UNIQUE KEY unique_booking (trip_id, tourist_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
