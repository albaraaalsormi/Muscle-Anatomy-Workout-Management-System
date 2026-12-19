-- =====================================================================
-- MuscleTech – OPTIONAL demo accounts for classroom presentation ONLY.
-- Import AFTER muscletech.sql. Passwords are stored as password_hash() values.
-- Demo credentials are listed in README.md. Delete or change these accounts
-- (Admin > Users) before using the system for anything real.
-- =====================================================================
USE `muscletech`;

INSERT INTO users (full_name, email, password_hash, role, preferred_lang) VALUES
('Demo Admin', 'admin@muscletech.local', '$2y$10$rVM7BTOCxcSmCMlNyjZZLe6nvvwisNA8JE3Gzi./cOa38B/7zt4iu', 'admin', 'en'),
('Demo User', 'user@muscletech.local', '$2y$10$qHi9ZDWQ.2PuN01d9S8wBeXTN2bqHj78acI3SCXq.gng/qfIMEui6', 'user', 'en')
ON DUPLICATE KEY UPDATE email = email;
