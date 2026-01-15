-- PPST Mentor-Mentee Management System - Demo Data
-- Minimal setup with 3 demo accounts
-- Password for all demo accounts: demo123

CREATE DATABASE IF NOT EXISTS mentor_mentee_db;
USE mentor_mentee_db;

-- Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Mentors Table
CREATE TABLE IF NOT EXISTS mentors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    office VARCHAR(100),
    department VARCHAR(100) NOT NULL,
    expertise VARCHAR(255),
    bio TEXT,
    education VARCHAR(255),
    experience VARCHAR(255),
    research_areas TEXT,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students Table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matric_no VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    dob DATE,
    address VARCHAR(255),
    program VARCHAR(100) NOT NULL,
    year_of_study INT DEFAULT 1,
    specialization VARCHAR(100),
    bio TEXT,
    cgpa DECIMAL(3,2) DEFAULT 0.00,
    assigned_mentor_id INT,
    storage_used INT DEFAULT 0,
    storage_limit INT DEFAULT 104857600,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_mentor_id) REFERENCES mentors(id) ON DELETE SET NULL
);

-- Announcements Table
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    target_audience ENUM('All', 'Students', 'Mentors') DEFAULT 'All',
    admin_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
);

-- Appointments Table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    mentor_id INT NOT NULL,
    requested_by ENUM('student', 'mentor') NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    purpose VARCHAR(255),
    location VARCHAR(100) DEFAULT 'Online',
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE
);

-- Meeting Notes Table
CREATE TABLE IF NOT EXISTS meeting_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    user_id INT NOT NULL,
    user_type ENUM('student', 'mentor') NOT NULL,
    discussion_points TEXT,
    action_items TEXT,
    remarks TEXT,
    next_steps TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);

-- Goals Table
CREATE TABLE IF NOT EXISTS goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'General',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    target_date DATE,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    progress INT DEFAULT 0,
    mentor_feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Goal Milestones Table
CREATE TABLE IF NOT EXISTS goal_milestones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    goal_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    is_completed BOOLEAN DEFAULT FALSE,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (goal_id) REFERENCES goals(id) ON DELETE CASCADE
);

-- Portfolio Table
CREATE TABLE IF NOT EXISTS portfolio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('Certificate', 'Project', 'Image', 'Document') DEFAULT 'Document',
    category VARCHAR(100),
    file_size INT DEFAULT 0,
    status ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Feedback Table
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    mentor_id INT NOT NULL,
    appointment_id INT,
    rating INT DEFAULT 5,
    comment TEXT,
    mentor_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('student', 'mentor', 'admin') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    category ENUM('sessions', 'feedback', 'goals', 'mentors', 'system') DEFAULT 'system',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- System Settings Table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Mentor Availability Table
CREATE TABLE IF NOT EXISTS mentor_availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mentor_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE
);

-- Activity Logs Table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    user_type ENUM('student', 'mentor', 'admin') NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Student Registrations Table
CREATE TABLE IF NOT EXISTS student_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    ic_number VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    program VARCHAR(100) NOT NULL,
    cohort VARCHAR(20) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    ethnicity VARCHAR(50),
    religion VARCHAR(50),
    state_of_birth VARCHAR(50),
    residence_state VARCHAR(50),
    dob DATE NOT NULL,
    home_address TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    matric_no VARCHAR(20),
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    rejection_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- Registration Documents Table
CREATE TABLE IF NOT EXISTS registration_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    registration_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT DEFAULT 0,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (registration_id) REFERENCES student_registrations(id) ON DELETE CASCADE
);

-- =====================================================
-- INSERT DEMO DATA (3 Accounts Only)
-- Password for all demo accounts: demo123
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- =====================================================

-- 1. Demo Admin
INSERT INTO admins (name, username, email, password) VALUES 
('Super Admin', 'superadmin', 'admin1@ppst.edu', '$2a$10$PZvFBw9CKkkfJ2rxt.aXD.bZoJJU3krpHOAFYWYdcuznBROz/DjiW');

-- 2. Demo Mentor
INSERT INTO mentors (staff_id, name, email, department, expertise, password) VALUES 
('STAFF001', 'Dr. Sarah Abdullah', 'mentor1@ppst.edu', 'Computer Science', 'Web Development, Software Engineering', '$2a$10$PZvFBw9CKkkfJ2rxt.aXD.bZoJJU3krpHOAFYWYdcuznBROz/DjiW');

-- 3. Demo Student
INSERT INTO students (matric_no, name, email, phone, program, year_of_study, specialization, cgpa, assigned_mentor_id, password) VALUES 
('PPST2021001', 'Ahmad Rahman', 'student1@ppst.edu', '+60123456789', 'Foundation of Information Technology', 1, 'Software Engineering', 3.75, 1, '$2a$10$PZvFBw9CKkkfJ2rxt.aXD.bZoJJU3krpHOAFYWYdcuznBROz/DjiW');

-- Insert System Settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'PPST Mentorship Management System', 'string', 'The name of the system'),
('max_session_duration', '120', 'number', 'Maximum session duration in minutes'),
('session_buffer_time', '15', 'number', 'Buffer time between sessions in minutes'),
('max_mentees_per_mentor', '10', 'number', 'Maximum number of mentees per mentor'),
('enable_notifications', 'true', 'boolean', 'Enable email notifications'),
('enable_feedback', 'true', 'boolean', 'Enable feedback system'),
('enable_portfolio', 'true', 'boolean', 'Enable portfolio management'),
('enable_goals', 'true', 'boolean', 'Enable goal tracking');
