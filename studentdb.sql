-- Create Database
CREATE DATABASE IF NOT EXISTS studentdb 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_general_ci;

USE studentdb;

-- Create departments table
CREATE TABLE IF NOT EXISTS departments (
    department_id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create courses table
CREATE TABLE IF NOT EXISTS courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(100) NOT NULL,
    description TEXT,
    department_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE CASCADE
);

-- Create students table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rolenumber VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    course_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
);

-- Create results table
CREATE TABLE IF NOT EXISTS results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    marks DECIMAL(5,2) NOT NULL,
    grade VARCHAR(5) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
);

-- Create admin table
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: 'password')
INSERT INTO admin (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert sample departments
INSERT INTO departments (department_name) VALUES 
('Computer Science'),
('Business Management'),
('Electrical Engineering'),
('Mechanical Engineering'),
('Civil Engineering');

-- Insert sample courses
INSERT INTO courses (course_name, description, department_id) VALUES
('Introduction to Programming', 'Learn basic coding with Python', 1),
('Web Development Basics', 'HTML, CSS, and JavaScript fundamentals', 1),
('Database Management', 'SQL and database design principles', 1),
('Principles of Marketing', 'Study marketing strategies and branding', 2),
('Business Communication', 'Improve writing and speaking skills', 2),
('Circuit Analysis', 'Learn the basics of electrical circuits', 3),
('Digital Systems', 'Understand logic gates and binary systems', 3),
('Thermodynamics', 'Study heat and energy transfer', 4),
('Structural Analysis', 'Learn about building structures', 5);