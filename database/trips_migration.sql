-- =============================================
-- Trips Feature Migration — Smart Tourism KSA
-- Run once in phpMyAdmin on the smart_tourism_ksa database
-- =============================================

USE smart_tourism_ksa;

-- =============================================
-- 1. Trips Table
-- =============================================
CREATE TABLE IF NOT EXISTS trips (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(200) NOT NULL,
    description      TEXT,
    location         VARCHAR(200) NOT NULL,
    image            VARCHAR(255),
    category         VARCHAR(100) DEFAULT 'Cultural',
    price            DECIMAL(10,2) DEFAULT 0.00,
    start_date       DATE NOT NULL,
    end_date         DATE NOT NULL,
    max_participants INT DEFAULT 20,
    current_participants INT DEFAULT 0,
    guide_id         INT,
    latitude         DECIMAL(10,8) DEFAULT NULL,
    longitude        DECIMAL(11,8) DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guide_id) REFERENCES tourguide(tourID) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 2. Trip Participants Table
-- =============================================
CREATE TABLE IF NOT EXISTS trip_participants (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    trip_id    INT NOT NULL,
    user_id    INT NOT NULL,
    joined_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES tourist(touristID) ON DELETE CASCADE,
    UNIQUE KEY unique_participant (trip_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 3. Seed Data — Sample Trips
-- (Dates relative to 2026-03-14 for realistic statuses)
-- =============================================

-- Upcoming trips (start_date > 2026-03-14)
INSERT INTO trips (title, description, location, image, category, price, start_date, end_date, max_participants, current_participants, guide_id, latitude, longitude) VALUES
(
    'AlUla Desert Expedition',
    'Journey through the mystical desert landscapes of AlUla, exploring ancient Nabataean tombs, rose-red rock formations, and the UNESCO-listed Hegra archaeological site. Your expert guide will bring the history of this remarkable region to life with fascinating stories and hidden gems off the beaten path.',
    'AlUla',
    NULL,
    'Desert',
    350.00,
    '2026-04-10',
    '2026-04-14',
    12,
    4,
    1,
    26.61677800,
    37.91658500
),
(
    'Riyadh Heritage Discovery',
    'Uncover the rich cultural heritage of the Saudi capital on this immersive walking tour. Visit the iconic Masmak Fortress, wander through the historic Diriyah site, and explore the vibrant Deera Square. Includes a traditional Saudi lunch and evening at the stunning Kingdom Centre.',
    'Riyadh',
    NULL,
    'Historical',
    180.00,
    '2026-05-01',
    '2026-05-03',
    16,
    7,
    2,
    24.68826700,
    46.71336300
),
(
    'Red Sea Diving Adventure',
    'Experience the breathtaking underwater world of the Red Sea. From vibrant coral reefs teeming with tropical fish to dramatic underwater caves, this adventure trip caters to both beginners and experienced divers. All equipment provided. Discover why the Red Sea is one of the world\'s top diving destinations.',
    'Jeddah',
    NULL,
    'Adventure',
    520.00,
    '2026-06-15',
    '2026-06-20',
    8,
    2,
    3,
    21.48698900,
    39.18700100
);

-- Active trips (start_date <= 2026-03-14 AND end_date >= 2026-03-14)
INSERT INTO trips (title, description, location, image, category, price, start_date, end_date, max_participants, current_participants, guide_id, latitude, longitude) VALUES
(
    'Jeddah Cultural Walk',
    'Walk through the enchanting alleys of Al-Balad, a UNESCO World Heritage site. Admire the iconic Rawasheen wooden balconies, ancient coral-built merchant houses, and the bustling traditional souqs. End the evening with a sunset walk along the stunning Jeddah Corniche.',
    'Jeddah',
    NULL,
    'Cultural',
    120.00,
    '2026-03-10',
    '2026-03-17',
    10,
    8,
    4,
    21.48698900,
    39.18700100
),
(
    'Edge of the World Hike',
    'Stand at the dramatic cliffs of Jebel Fihrayn (Edge of the World) and gaze out over an endless desert horizon that seems to drop off the edge of the earth. This guided hiking adventure takes you through rugged wadis and ancient fossil beds. A truly unforgettable natural spectacle.',
    'Riyadh',
    NULL,
    'Nature',
    200.00,
    '2026-03-12',
    '2026-03-15',
    20,
    15,
    1,
    24.68100000,
    46.22900000
);

-- Finished trips (end_date < 2026-03-14)
INSERT INTO trips (title, description, location, image, category, price, start_date, end_date, max_participants, current_participants, guide_id, latitude, longitude) VALUES
(
    'Abha Mountain Retreat',
    'Escape the heat in the cool mountains of the Asir region. Explore the colorful Asir National Park, visit traditional villages decorated in vibrant geometric art, and experience the famous Abha cable car with panoramic views over misty valleys. Saudi Arabia\'s most beautiful mountain escape.',
    'Abha',
    NULL,
    'Nature',
    280.00,
    '2026-02-01',
    '2026-02-05',
    14,
    14,
    2,
    18.22157200,
    42.50527700
);
