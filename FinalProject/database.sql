-- cs2623 final project - task tracker tables
-- local: run this in phpmyadmin (sql tab)
-- apollo: upload it with the instructor's db_import.php (it skips the create database and use lines)

CREATE DATABASE IF NOT EXISTS cs2623_final CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cs2623_final;

-- drop in this order because tasks points at the other two
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Table 1: users
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 2: categories
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- seed categories
INSERT INTO categories (name) VALUES
('Work'), ('School'), ('Personal'), ('Health'), ('Finance');

-- Table 3: tasks
CREATE TABLE tasks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT,
    title       VARCHAR(200) NOT NULL,
    description TEXT,
    priority    ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    status      ENUM('pending', 'in_progress', 'done') NOT NULL DEFAULT 'pending',
    due_date    DATE,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
