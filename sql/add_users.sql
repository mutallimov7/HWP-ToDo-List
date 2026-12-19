-- Adds ONLY the login table to an existing database (no data is deleted).
-- Use this file on the Alwaysdata database instead of re-importing todo_database.sql.

CREATE TABLE IF NOT EXISTS users (
    idUser       INT NOT NULL AUTO_INCREMENT,
    username     VARCHAR(50) NOT NULL,
    passwordHash VARCHAR(255) NOT NULL,
    PRIMARY KEY (idUser),
    UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- demo account of the login page: username demo / password demo
INSERT IGNORE INTO users (username, passwordHash) VALUES
('demo', '$2y$12$GMe7Ot8G4tUkbhnhfhD9hOFgAv0/r7/fLyd34ykyzg.N4jf15OLCm');
