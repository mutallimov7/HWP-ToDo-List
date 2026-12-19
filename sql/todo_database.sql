-- =====================================================================
-- Task Manager (To-Do List) - MySQL / MariaDB database
-- Based on the database project (categories, priorities, statuses, tasks).
-- Changes for the PHP version:
--   * AUTO_INCREMENT ids, so PHP does not have to choose the ids
--   * tasks: progress, archived, updatedAt, completedAt
--   * categories: a color for the charts and badges
--   * many-to-many relationship: tasks <-> tags (bridge table task_tags)
--     (replaces tasks_categories: a task keeps ONE main category,
--      and can have MANY tags, and a tag can be used by MANY tasks)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+04:00';

DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS task_tags;
DROP TABLE IF EXISTS tasks_categories;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS priorities;
DROP TABLE IF EXISTS statuses;

CREATE TABLE categories (
    idCategory INT NOT NULL AUTO_INCREMENT,
    category   VARCHAR(50) NOT NULL,
    color      CHAR(7) NOT NULL DEFAULT '#4a6fa5',
    PRIMARY KEY (idCategory),
    UNIQUE KEY uq_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE priorities (
    idPriority INT NOT NULL,          -- 1 = Very High ... 5 = Very Low (used for sorting)
    priority   VARCHAR(50) NOT NULL,
    PRIMARY KEY (idPriority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE statuses (
    idStatus INT NOT NULL,            -- 1 = Pending, 2 = In Progress, 3 = Completed, 4 = Cancelled
    status   VARCHAR(50) NOT NULL,
    PRIMARY KEY (idStatus)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
    idTask          INT NOT NULL AUTO_INCREMENT,
    taskTitle       VARCHAR(100) NOT NULL,
    taskDescription VARCHAR(500) NOT NULL DEFAULT '',
    idPriority      INT NOT NULL,
    idCategory      INT NOT NULL,
    idStatus        INT NOT NULL DEFAULT 1,
    dueDate         DATE NULL,                       -- optional
    progress        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    archived        TINYINT(1) NOT NULL DEFAULT 0,
    createdAt       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    completedAt     DATETIME NULL,
    PRIMARY KEY (idTask),
    CONSTRAINT chk_progress CHECK (progress BETWEEN 0 AND 100),
    CONSTRAINT fk_task_priority FOREIGN KEY (idPriority) REFERENCES priorities (idPriority),
    CONSTRAINT fk_task_category FOREIGN KEY (idCategory) REFERENCES categories (idCategory),
    CONSTRAINT fk_task_status   FOREIGN KEY (idStatus)   REFERENCES statuses (idStatus)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
    idTag INT NOT NULL AUTO_INCREMENT,
    tag   VARCHAR(30) NOT NULL,
    PRIMARY KEY (idTag),
    UNIQUE KEY uq_tag (tag)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- bridge table of the many-to-many relationship tasks <-> tags
CREATE TABLE task_tags (
    idTask INT NOT NULL,
    idTag  INT NOT NULL,
    PRIMARY KEY (idTask, idTag),
    CONSTRAINT fk_tt_task FOREIGN KEY (idTask) REFERENCES tasks (idTask) ON DELETE CASCADE,
    CONSTRAINT fk_tt_tag  FOREIGN KEY (idTag)  REFERENCES tags (idTag)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- login account (bcrypt hash of the password, never the password itself)
CREATE TABLE users (
    idUser       INT NOT NULL AUTO_INCREMENT,
    username     VARCHAR(50) NOT NULL,
    passwordHash VARCHAR(255) NOT NULL,
    PRIMARY KEY (idUser),
    UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data (same ids and values as the database project)
-- ---------------------------------------------------------------------

-- demo account of the login page: username demo / password demo
INSERT INTO users (username, passwordHash) VALUES
('demo', '$2y$12$GMe7Ot8G4tUkbhnhfhD9hOFgAv0/r7/fLyd34ykyzg.N4jf15OLCm');

INSERT INTO categories (idCategory, category, color) VALUES
(1, 'Work',      '#4a6fa5'),
(2, 'Personal',  '#8e44ad'),
(3, 'Shopping',  '#e67e22'),
(4, 'Health',    '#2e8b57'),
(5, 'Education', '#166088'),
(6, 'Home',      '#17a2b8');

INSERT INTO priorities (idPriority, priority) VALUES
(1, 'Very High'),
(2, 'High'),
(3, 'Medium'),
(4, 'Low'),
(5, 'Very Low');

INSERT INTO statuses (idStatus, status) VALUES
(1, 'Pending'),
(2, 'In Progress'),
(3, 'Completed'),
(4, 'Cancelled');

INSERT INTO tasks (idTask, taskTitle, taskDescription, idPriority, idCategory, dueDate, idStatus, progress, archived, createdAt, completedAt) VALUES
(1,  'UFAZ Project Submission', 'Complete the MongoDB aggregation pipeline task and export JSON.', 1, 5, '2026-05-10', 3, 100, 1, '2026-05-04 08:45:00', '2026-05-09 21:10:00'),
(2,  'Gym Session', 'Leg day and cardio training for 1 hour.', 3, 4, '2026-05-05', 3, 100, 1, '2026-05-04 09:00:00', '2026-05-05 19:30:00'),
(3,  'Buy Groceries', 'Milk, eggs, bread, and fruits from the supermarket.', 4, 3, '2026-05-04', 3, 100, 1, '2026-05-03 18:30:00', '2026-05-04 17:00:00'),
(4,  'Summer internship report', 'Write the final report and send it to the supervisor.', 2, 1, '2026-07-15', 3, 100, 0, '2026-07-01 10:00:00', '2026-07-14 16:20:00'),
(5,  'Python data analysis course', 'Finish the pandas and matplotlib modules.', 3, 5, '2026-08-20', 3, 100, 0, '2026-07-20 11:00:00', '2026-08-18 20:00:00'),
(6,  'Renew passport', 'Bring the photos and the old passport.', 1, 2, '2026-08-30', 3, 100, 0, '2026-08-05 09:30:00', '2026-08-27 12:00:00'),
(7,  'Plan semester schedule', 'Add all courses and practical works to the calendar.', 3, 5, '2026-09-05', 3, 100, 0, '2026-09-01 08:00:00', '2026-09-03 18:45:00'),
(8,  'Buy textbooks', 'Databases and web programming books.', 4, 3, '2026-09-10', 3, 100, 0, '2026-09-02 14:00:00', '2026-09-09 13:15:00'),
(9,  'Organise desk and cables', '', 5, 6, '2026-10-15', 3, 100, 0, '2026-10-10 17:00:00', '2026-10-12 19:00:00'),
(10, 'Morning running routine', 'Run 3 times a week during October.', 4, 4, '2026-10-31', 3, 100, 0, '2026-10-01 07:00:00', '2026-10-30 07:40:00'),
(11, 'Back-End PW0 - loan schedule', 'Payment schedule with a for loop and strtotime.', 2, 5, '2026-11-30', 3, 100, 0, '2026-11-21 09:00:00', '2026-11-25 11:30:00'),
(12, 'Team meeting notes', 'Write and share the summary of the Monday meeting.', 3, 1, '2026-11-24', 3, 100, 0, '2026-11-23 15:00:00', '2026-11-24 10:00:00'),
(13, 'Back-End PW1 - timetable', 'Query the lessons with mysqli and display them with DataTables.', 2, 5, '2026-11-30', 3, 100, 0, '2026-11-24 10:00:00', '2026-11-30 12:40:00'),
(14, 'Back-End PW3 - products', 'Prepared statements with the mysqli class.', 2, 5, '2026-12-01', 3, 100, 0, '2026-11-28 09:00:00', '2026-12-01 10:30:00'),
(15, 'Dentist appointment', 'Call the clinic and book a check-up.', 2, 4, '2026-11-25', 1, 0, 0, '2026-11-15 12:00:00', NULL),
(16, 'Weekly groceries', 'Milk, eggs, bread, fruits and vegetables.', 3, 3, '2026-11-29', 1, 0, 0, '2026-11-27 19:00:00', NULL),
(17, 'Fix kitchen tap', 'Buy a new washer and replace it.', 3, 6, '2026-11-28', 2, 50, 0, '2026-11-22 18:00:00', NULL),
(18, 'To-Do List PHP project', 'Move the localStorage version to PHP and MySQL.', 1, 5, '2026-12-14', 2, 40, 0, '2026-12-01 11:00:00', NULL),
(19, 'Database exam revision', 'Joins, GROUP BY, subqueries and ERD exercises.', 2, 5, '2026-12-10', 2, 30, 0, '2026-11-20 18:00:00', NULL),
(20, 'Update CV', 'Add the new projects and skills.', 2, 1, '2026-12-08', 2, 60, 0, '2026-11-26 21:00:00', NULL),
(21, 'Presentation slides', 'Slides for the group project.', 2, 1, '2026-12-04', 2, 20, 0, '2026-11-29 16:00:00', NULL),
(22, 'Gym - leg day', 'Squats, lunges and 20 minutes of cardio.', 3, 4, '2026-12-02', 1, 0, 0, '2026-11-30 08:00:00', NULL),
(23, 'Electricity bill', 'Pay online before the deadline.', 2, 6, '2026-12-03', 1, 0, 0, '2026-11-28 20:00:00', NULL),
(24, 'Clean the room', '', 5, 6, '2026-12-05', 1, 0, 0, '2026-11-30 10:00:00', NULL),
(25, 'Buy winter jacket', 'Check the sales before the weekend.', 4, 3, '2026-12-06', 1, 0, 0, '2026-11-29 20:15:00', NULL),
(26, 'Birthday gift for a friend', 'Find a book or a board game.', 2, 2, '2026-12-12', 1, 0, 0, '2026-11-25 13:00:00', NULL),
(27, 'Read a machine learning paper', 'Take notes on the method and the results.', 4, 5, '2026-12-20', 1, 0, 0, '2026-11-28 22:00:00', NULL),
(28, 'Call grandparents', '', 3, 2, NULL, 1, 0, 0, '2026-11-30 19:00:00', NULL),
(29, 'Concert tickets', 'The concert was moved to next year.', 4, 2, '2026-11-20', 4, 0, 0, '2026-10-25 21:00:00', NULL),
(30, 'Old website redesign', 'Replaced by the new portfolio project.', 3, 1, '2026-10-30', 4, 35, 0, '2026-09-15 10:00:00', NULL);

INSERT INTO tags (idTag, tag) VALUES
(1, 'ufaz'), (2, 'php'), (3, 'mysql'), (4, 'exam'), (5, 'online'),
(6, 'family'), (7, 'urgent'), (8, 'weekly'), (9, 'money'), (10, 'sport');

INSERT INTO task_tags (idTask, idTag) VALUES
(1, 1), (1, 3),
(2, 10),
(3, 8),
(5, 5),
(6, 7),
(7, 1),
(8, 1), (8, 9),
(10, 10), (10, 8),
(11, 1), (11, 2),
(13, 1), (13, 2), (13, 3),
(14, 1), (14, 2), (14, 3),
(15, 7),
(16, 8), (16, 9),
(18, 1), (18, 2), (18, 3),
(19, 1), (19, 3), (19, 4),
(21, 1),
(22, 10), (22, 8),
(23, 9), (23, 5), (23, 7),
(26, 6), (26, 9),
(27, 5),
(28, 6),
(29, 9);
