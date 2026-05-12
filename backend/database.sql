-- ================================================================
--  SMART SEMESTER — Complete MySQL Database
--  HOW TO USE:
--  1. Open phpMyAdmin → http://localhost/phpmyadmin
--  2. Click "Import" tab → Choose this file → Click Go
-- ================================================================

CREATE DATABASE IF NOT EXISTS smart_semester
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_semester;

-- ── TABLE 1: users ──
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    role        ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
    photo       VARCHAR(255)  DEFAULT NULL,
    department  VARCHAR(50)   DEFAULT NULL,
    semester    VARCHAR(20)   DEFAULT NULL,
    is_active   TINYINT(1)    DEFAULT 1,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── TABLE 2: materials ──
CREATE TABLE IF NOT EXISTS materials (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200) NOT NULL,
    subject      VARCHAR(100) NOT NULL,
    department   VARCHAR(50)  NOT NULL,
    semester     VARCHAR(20)  NOT NULL,
    type         ENUM('pdf','video','pyq') NOT NULL,
    file_path    VARCHAR(255) NOT NULL,
    file_size    VARCHAR(30)  DEFAULT NULL,
    uploaded_by  INT          NOT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ── TABLE 3: tests ──
CREATE TABLE IF NOT EXISTS tests (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200) NOT NULL,
    subject      VARCHAR(100) NOT NULL,
    department   VARCHAR(50)  NOT NULL,
    semester     VARCHAR(20)  NOT NULL,
    duration     INT          NOT NULL DEFAULT 30,
    total_marks  INT          NOT NULL DEFAULT 20,
    scheduled_at DATE         DEFAULT NULL,
    status       ENUM('draft','active','completed') DEFAULT 'active',
    created_by   INT          NOT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ── TABLE 4: questions ──
CREATE TABLE IF NOT EXISTS questions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    test_id     INT          NOT NULL,
    question    TEXT         NOT NULL,
    option_a    VARCHAR(255) NOT NULL,
    option_b    VARCHAR(255) NOT NULL,
    option_c    VARCHAR(255) NOT NULL,
    option_d    VARCHAR(255) NOT NULL,
    correct_ans ENUM('A','B','C','D') NOT NULL,
    marks       INT          NOT NULL DEFAULT 1,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE
);

-- ── TABLE 5: test_attempts ──
CREATE TABLE IF NOT EXISTS test_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    test_id      INT NOT NULL,
    student_id   INT NOT NULL,
    score        INT NOT NULL DEFAULT 0,
    total_marks  INT NOT NULL DEFAULT 0,
    percentage   DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    time_taken   INT DEFAULT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_attempt (test_id, student_id),
    FOREIGN KEY (test_id)    REFERENCES tests(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── TABLE 6: attempt_answers ──
CREATE TABLE IF NOT EXISTS attempt_answers (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id   INT NOT NULL,
    question_id  INT NOT NULL,
    selected_ans ENUM('A','B','C','D') DEFAULT NULL,
    is_correct   TINYINT(1) DEFAULT 0,
    FOREIGN KEY (attempt_id)  REFERENCES test_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id)     ON DELETE CASCADE
);

-- ── TABLE 7: messages ──
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT  NOT NULL,
    receiver_id INT  NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    sent_at     TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── TABLE 8: attendance ──
CREATE TABLE IF NOT EXISTS attendance (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT          NOT NULL,
    subject     VARCHAR(100) NOT NULL,
    date        DATE         NOT NULL,
    status      ENUM('present','absent','late') DEFAULT 'present',
    marked_by   INT          NOT NULL,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by)  REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================================
--  DEMO DATA
--  All passwords = "demo123"  |  Admin password = "admin123"
-- ================================================================

INSERT INTO users (name, email, password, role, department, semester) VALUES
('Rahul Sharma',     'student@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'CSE',  'Semester 5'),
('Priya Mehta',      'priya@demo.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'CSE',  'Semester 5'),
('Arjun Das',        'arjun@demo.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'AI/ML','Semester 3'),
('Prof. Anita Verma','teacher@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'CSE',  NULL),
('Prof. Rajan Kumar','rajan@demo.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'AI/ML',NULL),
('Admin',            'admin@demo.com',   '$2y$10$TKh8H1.PfbuSeX7Due097ugat0tCPmtEW2RFmB3taYZuoiPozFB5.',  'admin',   NULL,   NULL);

-- Demo materials (uploaded by teacher id=4)
INSERT INTO materials (title, subject, department, semester, type, file_path, file_size, uploaded_by) VALUES
('DS Unit 1 — Arrays & Linked Lists',  'Data Structures',    'CSE',  'Semester 5', 'pdf',   'uploads/materials/ds_unit1.pdf',    '2.4 MB', 4),
('DBMS ER Diagram Tutorial',           'DBMS',               'CSE',  'Semester 5', 'video', 'uploads/materials/dbms_er.mp4',      '45 min', 4),
('OS Process Scheduling Notes',        'Operating Systems',  'CSE',  'Semester 5', 'pdf',   'uploads/materials/os_notes.pdf',     '1.8 MB', 4),
('CN Previous Year Questions 2023',    'Computer Networks',  'CSE',  'Semester 5', 'pyq',   'uploads/materials/cn_pyq.pdf',       '3.1 MB', 4),
('SE SDLC Video Lecture',              'Software Engg.',     'CSE',  'Semester 5', 'video', 'uploads/materials/se_sdlc.mp4',      '60 min', 4),
('DS PYQ 2022–2024 Collection',        'Data Structures',    'CSE',  'Semester 5', 'pyq',   'uploads/materials/ds_pyq.pdf',       '4.2 MB', 4),
('AI/ML Unit 1 — Introduction',        'Machine Learning',   'AI/ML','Semester 3', 'pdf',   'uploads/materials/aiml_unit1.pdf',   '3.0 MB', 5);

-- Demo tests
INSERT INTO tests (title, subject, department, semester, duration, total_marks, scheduled_at, status, created_by) VALUES
('Unit Test 1 — Data Structures', 'Data Structures', 'CSE', 'Semester 5', 30, 20, '2025-03-15', 'completed', 4),
('Unit Test 2 — DBMS',            'DBMS',            'CSE', 'Semester 5', 30, 20, '2025-03-28', 'completed', 4),
('Mid Semester — All Subjects',   'All Subjects',    'CSE', 'Semester 5', 60, 60, '2025-04-10', 'active',    4);

-- Questions for Test 1
INSERT INTO questions (test_id, question, option_a, option_b, option_c, option_d, correct_ans, marks) VALUES
(1, 'Which data structure uses LIFO principle?',           'Queue',    'Stack',        'Array',        'Tree',             'B', 2),
(1, 'Time complexity of Binary Search?',                   'O(n)',     'O(n²)',        'O(log n)',     'O(1)',             'C', 2),
(1, 'Which traversal visits root first?',                  'Inorder',  'Postorder',    'Preorder',     'Level order',      'C', 2),
(1, 'A linked list node contains?',                        'Only data','Only pointer', 'Data+pointer', 'None',             'C', 2),
(1, 'Which sorting has worst case O(n log n)?',            'Bubble',   'Selection',    'Merge Sort',   'Insertion',        'C', 2);

-- Questions for Test 2
INSERT INTO questions (test_id, question, option_a, option_b, option_c, option_d, correct_ans, marks) VALUES
(2, 'SQL stands for?',                    'Structured Query Language','Simple Query Language','Standard Query Lookup','None', 'A', 2),
(2, 'Which SQL command retrieves data?',  'INSERT','UPDATE','SELECT','DELETE',  'C', 2),
(2, 'PRIMARY KEY allows NULL values?',    'True','False','Sometimes','None',    'B', 2),
(2, 'Which is NOT a SQL aggregate fn?',   'COUNT','SUM','DISPLAY','AVG',        'C', 2),
(2, 'FOREIGN KEY links?',                 'Two DBs','Two columns','Two tables','None', 'C', 2);

-- Questions for Test 3 (Mid Semester)
INSERT INTO questions (test_id, question, option_a, option_b, option_c, option_d, correct_ans, marks) VALUES
(3, 'What is an Operating System?',              'Application Software','System Software','Hardware','None',  'B', 4),
(3, 'Which protocol is used for email?',         'HTTP','FTP','SMTP','TCP',     'C', 4),
(3, 'Normalization removes?',                    'Data','Redundancy','Tables','Keys', 'B', 4),
(3, 'Which layer handles routing in OSI?',       'Physical','Data Link','Network','Transport', 'C', 4),
(3, 'What does RAM stand for?',                  'Read Access Memory','Random Access Memory','Rapid Access Memory','None', 'B', 4);

-- Demo test attempts (student 1)
INSERT INTO test_attempts (test_id, student_id, score, total_marks, percentage, time_taken) VALUES
(1, 1, 16, 20, 80.00, 1200),
(2, 1, 18, 20, 90.00, 1100),
(1, 2, 14, 20, 70.00, 1400),
(2, 2, 15, 20, 75.00, 1300);

-- Demo messages
INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES
(4, 1, 'Hello Rahul! Please submit your DS assignment by Friday.', 0),
(1, 4, 'Yes maam, I will submit before the deadline!', 1),
(4, 1, 'Unit Test 1 results are published. Check your dashboard.', 0),
(4, 2, 'Priya, your DBMS score is excellent! Keep it up.', 0);

-- Demo attendance
INSERT INTO attendance (student_id, subject, date, status, marked_by) VALUES
(1,'Data Structures','2025-03-01','present',4),(1,'Data Structures','2025-03-03','present',4),
(1,'Data Structures','2025-03-05','present',4),(1,'Data Structures','2025-03-07','absent', 4),
(1,'Data Structures','2025-03-10','present',4),(1,'DBMS','2025-03-01','present',4),
(1,'DBMS','2025-03-03','present',4),(1,'DBMS','2025-03-05','present',4),
(1,'DBMS','2025-03-07','present',4),(1,'DBMS','2025-03-10','present',4),
(1,'OS','2025-03-01','present',4),(1,'OS','2025-03-03','absent', 4),
(1,'OS','2025-03-05','present',4),(1,'OS','2025-03-07','absent', 4),
(1,'OS','2025-03-10','present',4);
