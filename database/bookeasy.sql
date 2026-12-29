-- =====================================================
--  BookEasy - Database (TiDB Cloud / MySQL version for Vercel)
--  Paste this whole file into the TiDB Cloud SQL Editor, select ALL (Ctrl+A) and click Run.
--  Every table name starts with 'bookeasy.' so it works even if the editor runs each command separately.
-- =====================================================

-- Create the database (if it does not exist) and use it
CREATE DATABASE IF NOT EXISTS bookeasy CHARACTER SET utf8mb4;

-- Remove old tables (children first because of foreign keys)
DROP TABLE IF EXISTS bookeasy.sessions;
DROP TABLE IF EXISTS bookeasy.appointments;
DROP TABLE IF EXISTS bookeasy.services;
DROP TABLE IF EXISTS bookeasy.users;

-- -----------------------------------------------------
-- 1) USERS table: stores both normal users and admins
-- -----------------------------------------------------
CREATE TABLE bookeasy.users (
    id          INT AUTO_INCREMENT PRIMARY KEY,          -- Primary key
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,            -- No two users with same email
    phone       VARCHAR(20)  DEFAULT NULL,
    password    VARCHAR(255) NOT NULL,                   -- Stores password_hash() result
    role        ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2) SERVICES table: services that users can book
-- -----------------------------------------------------
CREATE TABLE bookeasy.services (
    id           INT AUTO_INCREMENT PRIMARY KEY,         -- Primary key
    name         VARCHAR(100) NOT NULL,
    description  TEXT NOT NULL,
    duration     INT NOT NULL DEFAULT 30,                -- Minutes
    price        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3) APPOINTMENTS table: links a user to a service
-- -----------------------------------------------------
CREATE TABLE bookeasy.appointments (
    id                INT AUTO_INCREMENT PRIMARY KEY,    -- Primary key
    user_id           INT NOT NULL,                      -- Foreign key -> users.id
    service_id        INT NOT NULL,                      -- Foreign key -> services.id
    name              VARCHAR(100) NOT NULL,
    email             VARCHAR(150) NOT NULL,
    appointment_date  DATE NOT NULL,
    appointment_time  TIME NOT NULL,
    reason            TEXT NOT NULL,
    status            ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Relationships: if a user or service is deleted, their appointments are deleted too
    CONSTRAINT fk_appointment_user
        FOREIGN KEY (user_id) REFERENCES bookeasy.users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appointment_service
        FOREIGN KEY (service_id) REFERENCES bookeasy.services(id) ON DELETE CASCADE,

    -- Index to make the "is this slot already booked?" check fast
    INDEX idx_slot (service_id, appointment_date, appointment_time)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4) SESSIONS table (helper table, not one of the 3 main tables)
--    Keeps users logged in on Vercel, where every request
--    can run on a different server.
-- -----------------------------------------------------
CREATE TABLE bookeasy.sessions (
    id          VARCHAR(128) PRIMARY KEY,                -- session id from the browser cookie
    data        MEDIUMTEXT NOT NULL,                     -- the saved session values
    updated_at  INT NOT NULL,                            -- last used (unix time)
    INDEX idx_updated (updated_at)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Sample services (so the site is not empty on first run)
-- -----------------------------------------------------
INSERT INTO bookeasy.services (name, description, duration, price) VALUES
('General Consultation', 'A one-to-one meeting with a general consultant to discuss your problem and get expert advice.', 30, 1500.00),
('Dental Checkup', 'Complete dental examination including cleaning and a professional oral health review.', 45, 2500.00),
('Eye Examination', 'Full eye test for vision, eye pressure and general eye health by a qualified optometrist.', 30, 2000.00),
('Physiotherapy Session', 'Therapy session to help with joint pain, muscle injuries and body movement problems.', 60, 3000.00),
('Career Counseling', 'Guidance session to help students choose the right career path and plan their future.', 45, 1000.00),
('Skin Care Consultation', 'Consultation with a skin specialist for acne, allergies and general skin care.', 30, 2200.00);

-- NOTE: The admin account is created automatically the first time the website opens,
-- using the ADMIN_EMAIL and ADMIN_PASSWORD Environment Variables set in Vercel.
