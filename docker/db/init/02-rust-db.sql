-- Databases for the Laravel Rust port (spec 003): `scrumwala_rust` for `docker compose --profile rust`, plus the
-- per-test databases Laravel Rust creates from DATABASE_URL. Kept apart from the PHP app's databases until cut-over.
CREATE DATABASE IF NOT EXISTS scrumwala_rust CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON `scrumwala\_rust%`.* TO 'scrumwala'@'%';
