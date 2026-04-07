-- =============================================
-- SCHOLAR MATRIX - Complete Database
-- Run this in phpMyAdmin
-- =============================================

CREATE DATABASE IF NOT EXISTS scholar_matrix;
USE scholar_matrix;

-- =============================================
-- TABLE 1: users
-- Stores Admin and Student accounts
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    role ENUM('admin', 'student') NOT NULL
);

-- =============================================
-- TABLE 2: subjects
-- Subjects created by admin (e.g. DBMS, Maths)
-- =============================================
CREATE TABLE subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    created_by INT NOT NULL   -- admin user id who created it
);

-- =============================================
-- TABLE 3: tae_exams
-- TAE-1 or TAE-2 linked to a subject
-- =============================================
CREATE TABLE tae_exams (
    tae_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,          -- which subject
    exam_type ENUM('TAE-1','TAE-2') NOT NULL,  -- TAE-1 or TAE-2
    timer_minutes INT NOT NULL DEFAULT 10,      -- timer set by admin
    status ENUM('active','closed') NOT NULL DEFAULT 'active',  -- open/close exam
    created_by INT NOT NULL
);

-- =============================================
-- TABLE 4: tae_questions
-- MCQ Questions for each TAE exam
-- =============================================
CREATE TABLE tae_questions (
    question_id INT AUTO_INCREMENT PRIMARY KEY,
    tae_id INT NOT NULL,           -- which TAE exam
    question TEXT NOT NULL,
    option1 VARCHAR(200) NOT NULL,
    option2 VARCHAR(200) NOT NULL,
    option3 VARCHAR(200) NOT NULL,
    option4 VARCHAR(200) NOT NULL,
    correct_option INT NOT NULL    -- 1, 2, 3, or 4
);

-- =============================================
-- TABLE 5: tae_results
-- Student TAE scores (auto calculated)
-- Score = (correct/total) x 10
-- =============================================
CREATE TABLE tae_results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    tae_id INT NOT NULL,
    subject_id INT NOT NULL,
    exam_type ENUM('TAE-1','TAE-2') NOT NULL,
    correct_answers INT NOT NULL,   -- how many correct
    total_questions INT NOT NULL,   -- total questions in exam
    score DECIMAL(5,2) NOT NULL,    -- (correct/total)*10
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- TABLE 6: cae_exams
-- CAE-1 or CAE-2 linked to a subject
-- =============================================
CREATE TABLE cae_exams (
    cae_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    exam_type ENUM('CAE-1','CAE-2') NOT NULL,
    max_marks INT NOT NULL DEFAULT 20,   -- configurable, default 20
    created_by INT NOT NULL
);

-- =============================================
-- TABLE 7: cae_marks
-- Marks entered by admin for each student
-- =============================================
CREATE TABLE cae_marks (
    mark_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    cae_id INT NOT NULL,
    subject_id INT NOT NULL,
    exam_type ENUM('CAE-1','CAE-2') NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    max_marks INT NOT NULL DEFAULT 20,
    entered_by INT NOT NULL   -- admin who entered marks
);

-- =============================================
-- Default Admin Account
-- Email: admin@scholar.com | Password: admin123
-- =============================================
INSERT INTO users (name, email, password, role)
VALUES ('Admin', 'admin@scholar.com', 'admin123', 'admin');
