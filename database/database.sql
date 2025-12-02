USE attendance_system;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'professor', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    professor_id INT,
    FOREIGN KEY (professor_id) REFERENCES users(id)
);

CREATE TABLE sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT,
    session_date DATE NOT NULL,
    status ENUM('open', 'closed') DEFAULT 'open',
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id INT,
    student_id INT,
    status ENUM('present', 'absent') NOT NULL,
    FOREIGN KEY (session_id) REFERENCES sessions(id),
    FOREIGN KEY (student_id) REFERENCES users(id)
);

CREATE TABLE justifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attendance_id INT,
    reason TEXT,
    file_path VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (attendance_id) REFERENCES attendance(id)
);

-- Données de test
INSERT INTO users (name, email, password, role) VALUES 
('Admin', 'admin@univ.dz', '$2y$10$hashedpassword', 'admin'),
('Prof Ahmed', 'ahmed@univ.dz', '$2y$10$hashedpassword', 'professor'),
('Etudiant Ali', 'ali@univ.dz', '$2y$10$hashedpassword', 'student');