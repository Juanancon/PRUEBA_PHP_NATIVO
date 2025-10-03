-- Set charset
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS bookmanager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE bookmanager;

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- Create books table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(13) NULL,
    publication_year INT,
    description TEXT,
    cover_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_isbn (isbn),
    FULLTEXT INDEX idx_search (title, author)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create api_rate_limits table for rate limiting
CREATE TABLE IF NOT EXISTS api_rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    ip_address VARCHAR(45) NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    requests_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_ip_endpoint (ip_address, endpoint),
    INDEX idx_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash) VALUES
('admin', 'admin@bookmanager.com', '$2y$10$OXhKtKYvJotAKNJgbsuldutG3pv0UMO6RbXO7B5YGI5f0EA1I4HnC');

-- Insert sample books
INSERT INTO books (title, author, isbn, publication_year, description, cover_url) VALUES
('Tropas del Espacio', 'Robert A. Heinlein', '9780441783588', 1959, 'Novela de ciencia ficción militar que narra la historia de Juan "Johnnie" Rico y su carrera en la Infantería Móvil durante una guerra interestelar contra una raza alienígena de insectos conocida como los Arácnidos.', 'https://covers.openlibrary.org/b/isbn/9780441783588-L.jpg'),
('Rebelión en la Granja', 'George Orwell', '9780451526342', 1945, 'Sátira política que cuenta la historia de los animales de una granja que se rebelan contra sus dueños humanos, estableciendo su propio gobierno que gradualmente se corrompe hasta convertirse en una tiranía tan brutal como la que derrocaron.', 'https://covers.openlibrary.org/b/isbn/9780451526342-L.jpg'),
('El Guardián entre el Centeno', 'J.D. Salinger', '9780316769174', 1951, 'Novela narrada por Holden Caulfield, un adolescente que ha sido expulsado de su escuela preparatoria y vaga por Nueva York durante tres días, reflexionando sobre la hipocresía del mundo adulto y su deseo de proteger la inocencia infantil.', 'https://covers.openlibrary.org/b/isbn/9780316769174-L.jpg');
