-- =============================================
-- Smart Tourism KSA - Database Schema
-- =============================================

CREATE DATABASE IF NOT EXISTS smart_tourism_ksa;
USE smart_tourism_ksa;

-- =============================================
-- 1. Admin Table
-- =============================================
CREATE TABLE IF NOT EXISTS admin (
    adminID INT AUTO_INCREMENT PRIMARY KEY,
    adminName VARCHAR(100) NOT NULL,
    adminEmail VARCHAR(150) NOT NULL UNIQUE,
    adminPass VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 2. Place Table
-- =============================================
CREATE TABLE IF NOT EXISTS place (
    placeID INT AUTO_INCREMENT PRIMARY KEY,
    placeTitle VARCHAR(200) NOT NULL,
    placeLocation VARCHAR(200) NOT NULL,
    placeCategory VARCHAR(100) DEFAULT 'History',
    placeDesc TEXT,
    ticketPrice VARCHAR(50) DEFAULT 'Free',
    openingHours VARCHAR(100),
    placeImage VARCHAR(255),
    latitude  DECIMAL(10,8) DEFAULT NULL,   -- GPS latitude  (-90  to  90)
    longitude DECIMAL(11,8) DEFAULT NULL    -- GPS longitude (-180 to 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 3. Tour Guide Table
-- =============================================
CREATE TABLE IF NOT EXISTS tourguide (
    tourID INT AUTO_INCREMENT PRIMARY KEY,
    tourName VARCHAR(100) NOT NULL,
    tourEmail VARCHAR(150) NOT NULL UNIQUE,
    tourPhone VARCHAR(20),
    tourPass VARCHAR(255) NOT NULL,
    Nationality VARCHAR(100),
    Gender VARCHAR(10) DEFAULT 'Male',
    experYears VARCHAR(10) DEFAULT '1',
    tourPhoto VARCHAR(255),
    tourLanguages VARCHAR(200) DEFAULT 'English',
    tourState VARCHAR(20) DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 4. Tourist Table
-- =============================================
CREATE TABLE IF NOT EXISTS tourist (
    touristID INT AUTO_INCREMENT PRIMARY KEY,
    touristName VARCHAR(100) NOT NULL,
    touristEmail VARCHAR(150) NOT NULL UNIQUE,
    touristPhone VARCHAR(20),
    touristPass VARCHAR(255) NOT NULL,
    Nationality VARCHAR(100),
    Gender VARCHAR(10) DEFAULT 'Male',
    touristDOB DATE,
    touristPhoto VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 5. Event Table
-- =============================================
CREATE TABLE IF NOT EXISTS event (
    eventID INT AUTO_INCREMENT PRIMARY KEY,
    eventTitle VARCHAR(200) NOT NULL,
    eventLocation VARCHAR(200) NOT NULL,
    eventDesc TEXT,
    startDate DATE,
    endDate DATE,
    ticketPrice VARCHAR(50) DEFAULT 'Free',
    openingHours VARCHAR(100),
    eventImage VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 6. Photo Table
-- =============================================
CREATE TABLE IF NOT EXISTS photo (
    photoID INT AUTO_INCREMENT PRIMARY KEY,
    placeID INT,
    photoDesc VARCHAR(255),
    photoFile VARCHAR(255) NOT NULL,
    FOREIGN KEY (placeID) REFERENCES place(placeID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 7. Private Trip Table
-- =============================================
CREATE TABLE IF NOT EXISTS privatetrip (
    tripID INT AUTO_INCREMENT PRIMARY KEY,
    touristID INT NOT NULL,
    startDate DATE,
    endDate DATE,
    Destination VARCHAR(200),
    totalCost DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 8. Chat Table
-- =============================================
CREATE TABLE IF NOT EXISTS chat (
    chatID INT AUTO_INCREMENT PRIMARY KEY,
    touristID INT NOT NULL,
    guideID INT NOT NULL,
    chatMessage TEXT NOT NULL,
    chatDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    userType VARCHAR(20) DEFAULT 'tourist',
    chatType VARCHAR(20) DEFAULT 'Private',
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE,
    FOREIGN KEY (guideID) REFERENCES tourguide(tourID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 9. Trip Plan Table
-- =============================================
CREATE TABLE IF NOT EXISTS tripplan (
    planID INT AUTO_INCREMENT PRIMARY KEY,
    tripID INT NOT NULL,
    activityID INT,
    activityType VARCHAR(50) DEFAULT 'place',
    FOREIGN KEY (tripID) REFERENCES privatetrip(tripID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 10. Request Tour Table
-- =============================================
CREATE TABLE IF NOT EXISTS requesttour (
    requestID INT AUTO_INCREMENT PRIMARY KEY,
    touristID INT NOT NULL,
    guideID INT NOT NULL,
    requestDate DATE,
    requestState VARCHAR(20) DEFAULT 'wait',
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE,
    FOREIGN KEY (guideID) REFERENCES tourguide(tourID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 11. Tour Guide Review Table
-- =============================================
CREATE TABLE IF NOT EXISTS tourguidereview (
    reviewID INT AUTO_INCREMENT PRIMARY KEY,
    tourID INT NOT NULL,
    touristID INT NOT NULL,
    reviewBody TEXT,
    reviewDate DATE,
    FOREIGN KEY (tourID) REFERENCES tourguide(tourID) ON DELETE CASCADE,
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 12. Preferences Table
-- =============================================
CREATE TABLE IF NOT EXISTS preferences (
    prefID INT AUTO_INCREMENT PRIMARY KEY,
    touristID INT NOT NULL,
    PrefCategory VARCHAR(100),
    PrefCity VARCHAR(100),
    PrefActivity VARCHAR(100),
    PrefBudgetLimit VARCHAR(50),
    PrefTransport VARCHAR(50) DEFAULT 'Taxi',
    PrefFood VARCHAR(50) DEFAULT 'Local',
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 13. Group Trip Table
-- =============================================
CREATE TABLE IF NOT EXISTS grouptrip (
    tripID INT AUTO_INCREMENT PRIMARY KEY,
    guideID INT NOT NULL,
    tripTitle VARCHAR(200) NOT NULL,
    startDate DATE,
    endDate DATE,
    tripDesc TEXT,
    tripCapacity INT DEFAULT 10,
    tripStatus VARCHAR(20) DEFAULT 'wait',
    tripImage VARCHAR(255),
    FOREIGN KEY (guideID) REFERENCES tourguide(tourID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 14. Booking Trip Table
-- =============================================
CREATE TABLE IF NOT EXISTS bookingtrip (
    bookID INT AUTO_INCREMENT PRIMARY KEY,
    tripID INT NOT NULL,
    touristID INT NOT NULL,
    bookingDate DATE,
    bookingState VARCHAR(20) DEFAULT 'wait',
    FOREIGN KEY (tripID) REFERENCES grouptrip(tripID) ON DELETE CASCADE,
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =============================================
-- SEED DATA
-- =============================================

-- Admin (password: admin123)
INSERT INTO admin (adminName, adminEmail, adminPass) VALUES
('Admin', 'admin@smarttourism.sa', '$2y$10$KpviIFLIxJBx3x.RYhFmguUPvaIeJI.mgC2oXViPcDSmIbREEH7eG');

-- Tour Guides (password: guide123)
INSERT INTO tourguide (tourName, tourEmail, tourPhone, tourPass, Nationality, Gender, experYears, tourPhoto, tourLanguages, tourState) VALUES
('Mohamed AlHarbi', 'mohamed@smarttourism.sa', '0551234567', '$2y$10$j.Q2V/94hnUYO95Ll8KYPOd9D5EVS7Y/HA4Cswhadphtq3XIbTD9q', 'Saudi', 'Male', '5', 'guide1.jpg', 'English, French', 'active'),
('Salah AlFaleh', 'salah@smarttourism.sa', '0559876543', '$2y$10$j.Q2V/94hnUYO95Ll8KYPOd9D5EVS7Y/HA4Cswhadphtq3XIbTD9q', 'Saudi', 'Male', '3', 'guide2.jpg', 'English, French, Spanish', 'active'),
('Sara Al Otibi', 'sara@smarttourism.sa', '0555551234', '$2y$10$j.Q2V/94hnUYO95Ll8KYPOd9D5EVS7Y/HA4Cswhadphtq3XIbTD9q', 'Saudi', 'Female', '4', 'guide3.jpg', 'English, Spanish', 'active'),
('Nora AlShehri', 'nora@smarttourism.sa', '0554443322', '$2y$10$j.Q2V/94hnUYO95Ll8KYPOd9D5EVS7Y/HA4Cswhadphtq3XIbTD9q', 'Saudi', 'Female', '2', 'guide4.jpg', 'English, Italian', 'active');

-- Tourists (password: tourist123)
INSERT INTO tourist (touristName, touristEmail, touristPhone, touristPass, Nationality, Gender, touristDOB, touristPhoto) VALUES
('John Adam', 'john@email.com', '0561112233', '$2y$10$l2xQTjswNOj1Wr9.0efhVejp9Ch44kOYLVDtW7UA7XjaHtKv6dqEK', 'American', 'Male', '1990-05-15', 'tourist1.jpg'),
('Stefen Baolo', 'stefen@email.com', '0562223344', '$2y$10$l2xQTjswNOj1Wr9.0efhVejp9Ch44kOYLVDtW7UA7XjaHtKv6dqEK', 'Italian', 'Male', '1988-08-22', 'tourist2.jpg'),
('Naden Saad', 'naden@email.com', '0563334455', '$2y$10$l2xQTjswNOj1Wr9.0efhVejp9Ch44kOYLVDtW7UA7XjaHtKv6dqEK', 'Saudi', 'Female', '1995-03-10', 'tourist3.jpg');

-- Places
INSERT INTO place (placeTitle, placeLocation, placeCategory, placeDesc, ticketPrice, openingHours, placeImage, latitude, longitude) VALUES
('Al-Ula Heritage Site', 'Al-Ula', 'Cultural & Heritage', 'Ancient Nabataean tombs and rock formations in the desert landscape of Al-Ula.', '80 SR', '8:00 AM - 6:00 PM', 'alula.jpg', 26.61677800, 37.91658500),
('Masmak Fortress', 'Riyadh', 'History', 'A clay and mud-brick fort in the center of Riyadh, dating back to 1865.', 'Free', '9:00 AM - 5:00 PM', 'masmak.jpg', 24.68826700, 46.71336300),
('Edge of the World', 'Riyadh', 'Nature & Desert', 'Dramatic cliff edge overlooking an endless expanse of desert.', 'Free', 'Open 24 Hours', 'edge.jpg', 24.68100000, 46.22900000),
('Al-Balad Historic District', 'Jeddah', 'Cultural & Heritage', 'The historic center of Jeddah featuring traditional coral architecture.', 'Free', '9:00 AM - 10:00 PM', 'albalad.jpg', 21.48698900, 39.18700100),
('Farasan Islands', 'Jazan', 'Nature & Desert', 'A tropical archipelago in the Red Sea known for pristine beaches and coral reefs.', '50 SR', '7:00 AM - 7:00 PM', 'farasan.jpg', 16.70305600, 41.92908300);

-- Events
INSERT INTO event (eventTitle, eventLocation, eventDesc, startDate, endDate, ticketPrice, openingHours, eventImage) VALUES
('Riyadh Season 2025', 'Riyadh', 'The biggest entertainment event in Saudi Arabia featuring concerts, shows, and activities.', '2025-10-15', '2026-02-28', '100 SR', '4:00 PM - 2:00 AM', 'riyadh_season.jpg'),
('Janadriyah Festival', 'Riyadh', 'Annual cultural heritage festival showcasing Saudi traditions, crafts, and folklore.', '2025-12-01', '2025-12-20', 'Free', '10:00 AM - 10:00 PM', 'janadriyah.jpg'),
('AlUla Arts Festival', 'Al-Ula', 'An international arts and culture festival set against the stunning desert landscape.', '2025-11-10', '2025-12-15', '150 SR', '9:00 AM - 11:00 PM', 'alula_arts.jpg');

-- Group Trips
INSERT INTO grouptrip (guideID, tripTitle, startDate, endDate, tripDesc, tripCapacity, tripStatus, tripImage) VALUES
(1, 'Riyadh Heritage Tour', '2025-12-20', '2025-12-25', 'Explore the historic sites of Riyadh including Masmak Fortress and Al-Diriyah.', 15, 'active', 'riyadh_tour.jpg'),
(2, 'Jeddah Cultural Walk', '2026-01-10', '2026-01-12', 'Walk through the historic Al-Balad district and discover Jeddah corniche.', 10, 'active', 'jeddah_tour.jpg');
