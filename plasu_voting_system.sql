-- ============================================
-- STEP 1: DROP ALL EXISTING TABLES (RUN THIS FIRST)
-- ============================================
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS candidates;
DROP TABLE IF EXISTS elections;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS voting_codes;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS admin;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- STEP 2: CREATE TABLES (RUN THIS SECOND)
-- ============================================

-- Admin table
CREATE TABLE admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin') DEFAULT 'admin',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample admin users
INSERT INTO admin (username, email, password, fullname, role) VALUES
('admin', 'admin@plasu.edu.ng', MD5('admin123'), 'System Administrator', 'super_admin'),
('adamu', 'adamu@plasu.edu.ng', MD5('admin123'), 'Adamu Ibrahim', 'admin'),
('fatima', 'fatima@plasu.edu.ng', MD5('admin123'), 'Fatima Bello', 'admin'),
('okonkwo', 'okonkwo@plasu.edu.ng', MD5('admin123'), 'Okonkwo Emeka', 'admin'),
('mercy', 'mercy@plasu.edu.ng', MD5('admin123'), 'Mercy John', 'admin');

-- Students table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    matric_number VARCHAR(20) UNIQUE NOT NULL,
    is_registered BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample students
INSERT IGNORE INTO students (matric_number) VALUES
('PLASU/SCI/CSC/2022/001'),
('PLASU/SCI/CSC/2022/002'),
('PLASU/SCI/CSC/2022/003'),
('PLASU/SCI/CSC/2022/004'),
('PLASU/SCI/CSC/2022/005'),
('PLASU/SCI/PHY/2022/001'),
('PLASU/SCI/PHY/2022/002'),
('PLASU/SCI/CHM/2022/001'),
('PLASU/SCI/CHM/2022/002'),
('PLASU/SCI/BIO/2022/001');

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    matric_number VARCHAR(20) UNIQUE NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    department VARCHAR(100) NOT NULL,
    faculty VARCHAR(100) NOT NULL,
    level VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    public_key TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (matric_number) REFERENCES students(matric_number)
);

-- Categories table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT NULL
);

INSERT INTO categories (name, description) VALUES
('SUG', 'Student Union Government Elections'),
('Faculty', 'Faculty Level Elections'),
('Department', 'Department Level Elections');

-- Elections table
CREATE TABLE elections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    faculty VARCHAR(100) NULL,
    department VARCHAR(100) NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('pending', 'active', 'closed') DEFAULT 'pending',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (created_by) REFERENCES admin(id)
);

-- Insert sample elections
INSERT INTO elections (category_id, title, description, start_date, end_date, status, created_by) VALUES
(1, 'SUG President Election 2026', 'Election for Student Union Government President', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),
(1, 'SUG Vice President Election 2026', 'Election for Student Union Government Vice President', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1);

-- Candidates table
CREATE TABLE candidates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    manifesto TEXT,
    photo VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
);

-- Insert sample candidates
INSERT INTO candidates (election_id, fullname, position, manifesto) VALUES
(1, 'John Doe', 'President', 'I will improve student welfare.'),
(1, 'Mary Musa', 'President', 'I will enhance academic support.'),
(2, 'Fatima Bello', 'Vice President', 'I will support all students.');

-- Voting codes table
CREATE TABLE voting_codes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    code VARCHAR(64) UNIQUE NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Votes table
CREATE TABLE votes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    candidate_id INT NOT NULL,
    user_id INT NOT NULL,
    voting_code_id INT NOT NULL,
    encrypted_vote TEXT NOT NULL,
    encrypted_key TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id) REFERENCES elections(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (voting_code_id) REFERENCES voting_codes(id),
    UNIQUE KEY unique_vote (election_id, user_id)
);

-- Results table
CREATE TABLE results (
    id INT PRIMARY KEY AUTO_INCREMENT,
    election_id INT NOT NULL,
    candidate_id INT NOT NULL,
    vote_count INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id) REFERENCES elections(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id),
    UNIQUE KEY unique_result (election_id, candidate_id)
);

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES admin(id)
);

-- Backup logs table
CREATE TABLE IF NOT EXISTS backup_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    file_size INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin(id)
);

-- Insert default settings
INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, description) VALUES
('system_name', 'PLASU Voting System', 'text', 'Name of the voting system'),
('institution_name', 'Plateau State University Bokkos', 'text', 'Full institution name'),
('admin_email', 'admin@plasu.edu.ng', 'text', 'System administrator email'),
('timezone', 'Africa/Lagos', 'text', 'Default timezone'),
('code_expiry', '24', 'number', 'Voting code expiry in hours'),
('max_candidates', '50', 'number', 'Maximum candidates per election'),
('results_display', 'percentage', 'text', 'How results are displayed'),
('session_timeout', '30', 'number', 'Session timeout in minutes'),
('max_login_attempts', '5', 'number', 'Maximum login attempts before lockout'),
('require_email_verification', '0', 'boolean', 'Require email verification for new users'),
('enable_recaptcha', '0', 'boolean', 'Enable Google reCAPTCHA on login');

INSERT IGNORE INTO categories (name, description) VALUES
('SUG', 'Student Union Government Elections - All students vote'),
('Faculty', 'Faculty Level Elections - Students vote within their faculty'),
('Department', 'Department Level Elections - Students vote within their department'),
('Hall', 'Hall of Residence Elections'),
('Sports', 'Sports Association Elections');

-- First, let's see what categories we have
SELECT * FROM categories;

-- Add Faculty Elections for different faculties
INSERT INTO elections (category_id, title, description, faculty, department, start_date, end_date, status, created_by) VALUES
-- Faculty of Science Elections
(2, 'Faculty of Science Representative 2026', 'Election for Faculty of Science Representative', 'Faculty of Science', NULL, '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),
(2, 'Faculty of Science Secretary 2026', 'Election for Faculty of Science Secretary', 'Faculty of Science', NULL, '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),

-- Faculty of Arts Elections
(2, 'Faculty of Arts Representative 2026', 'Election for Faculty of Arts Representative', 'Faculty of Arts', NULL, '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),

-- Faculty of Law Elections
(2, 'Faculty of Law Representative 2026', 'Election for Faculty of Law Representative', 'Faculty of Law', NULL, '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1);

-- Add Department Elections
INSERT INTO elections (category_id, title, description, faculty, department, start_date, end_date, status, created_by) VALUES
-- Computer Science Department (Faculty of Science)
(3, 'Computer Science Department President 2026', 'Election for Computer Science Department President', 'Faculty of Science', 'Computer Science', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),
(3, 'Computer Science Department Secretary 2026', 'Election for Computer Science Department Secretary', 'Faculty of Science', 'Computer Science', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),

-- Physics Department (Faculty of Science)
(3, 'Physics Department President 2026', 'Election for Physics Department President', 'Faculty of Science', 'Physics', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),

-- Chemistry Department (Faculty of Science)
(3, 'Chemistry Department President 2026', 'Election for Chemistry Department President', 'Faculty of Science', 'Chemistry', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1),

-- English Department (Faculty of Arts)
(3, 'English Department President 2026', 'Election for English Department President', 'Faculty of Arts', 'English', '2026-03-10 08:00:00', '2026-03-11 17:00:00', 'active', 1);

-- Now add candidates for these new elections
INSERT INTO candidates (election_id, fullname, position, manifesto) VALUES
-- Candidates for Faculty of Science Representative (election_id 3)
(3, 'Dr. Sarah Okonkwo', 'Faculty Representative', 'I will improve science facilities and research opportunities.'),
(3, 'Prof. Michael Musa', 'Faculty Representative', 'Better funding for science departments is my priority.'),

-- Candidates for Computer Science Department President (election_id 5)
(5, 'Grace Emmanuel', 'Department President', 'I will organize coding workshops and hackathons.'),
(5, 'Peter John', 'Department President', 'Modern lab equipment and internship opportunities.'),
(5, 'Blessing Ade', 'Department President', 'Student welfare and academic support for all.'),
(5, 'Emmanuel Chinedu', 'Department President', 'Industry partnerships and tech events.'),

-- Candidates for Computer Science Secretary (election_id 6)
(6, 'Esther Paul', 'Secretary', 'Efficient communication and record keeping.'),
(6, 'Daniel Oche', 'Secretary', 'Transparent documentation and student support.');