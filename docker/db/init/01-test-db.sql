-- Separate database for PHPUnit (RefreshDatabase wipes it). Dev/CI only; runs on first DB init (tmpfs = every start).
CREATE DATABASE IF NOT EXISTS scrumwala_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON scrumwala_test.* TO 'scrumwala'@'%';
