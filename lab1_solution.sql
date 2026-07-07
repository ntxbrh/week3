-- =====================================================================
-- Lab 1: ระบบลงทะเบียนวิชาเรียนของมหาวิทยาลัย (Student Registration System)
-- Schema: db4232301_lab1
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db4232301_lab1;
USE db4232301_lab1;

-- ---------------------------------------------------------------------
-- Step 3 & 4: แปลง ER -> SQL CREATE TABLE & เพิ่ม Constraints
-- ---------------------------------------------------------------------

-- ป้องกันข้อผิดพลาดในการรันสคริปต์ซ้ำ (Reset database tables)
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS instructors;

-- 1. ตารางอาจารย์ (instructors)
-- อาจารย์ 1 คน สามารถสอนได้หลายวิชา (1:N)
CREATE TABLE IF NOT EXISTS instructors (
    instructor_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ตารางนักศึกษา (students)
CREATE TABLE IF NOT EXISTS students (
    student_id VARCHAR(15) PRIMARY KEY, -- รหัสประจำตัวนักศึกษา (เช่น '65010001')
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    study_year INT NOT NULL CHECK (study_year BETWEEN 1 AND 8) -- ชั้นปีที่เรียน (1 ถึง 8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ตารางวิชา (courses)
-- 1 วิชา มีผู้สอนเป็นอาจารย์ 1 ท่าน (อิงตามความสัมพันธ์ 1:N จาก instructors)
CREATE TABLE IF NOT EXISTS courses (
    course_id VARCHAR(10) PRIMARY KEY, -- รหัสวิชา (เช่น '4232301')
    course_name VARCHAR(150) NOT NULL,
    credits INT NOT NULL CHECK (credits > 0),
    instructor_id INT NOT NULL,
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. ตารางลงทะเบียน (enrollments)
-- นักศึกษา 1 คน ลงทะเบียนได้หลายวิชา และ 1 วิชา มีนักศึกษาหลายคน (M:N Relationship)
-- เก็บเกรดในตารางลงทะเบียนนี้ตามข้อกำหนด
CREATE TABLE IF NOT EXISTS enrollments (
    student_id VARCHAR(15) NOT NULL,
    course_id VARCHAR(10) NOT NULL,
    grade VARCHAR(2) DEFAULT NULL CHECK (grade IN ('A', 'B+', 'B', 'C+', 'C', 'D+', 'D', 'F', 'W', 'I')),
    PRIMARY KEY (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ตารางล็อกการเข้าใช้ระบบ (audit_logs - Audit trail)
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(15) DEFAULT NULL,
    action VARCHAR(100) NOT NULL, -- เช่น 'LOGIN', 'LOGOUT', 'REGISTER'
    action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Step 5: INSERT ข้อมูลตัวอย่าง 3-5 records/table
-- ---------------------------------------------------------------------

-- 1. เพิ่มข้อมูลอาจารย์ (3 คน)
INSERT INTO instructors (name, email) VALUES
('Dr. Somchai Jaidee', 'somchai.j@university.ac.th'),
('Asst. Prof. Somsri Rakrian', 'somsri.r@university.ac.th'),
('Dr. John Doe', 'john.doe@university.ac.th');

-- 2. เพิ่มข้อมูลนักศึกษา (5 คน)
INSERT INTO students (student_id, name, email, study_year) VALUES
('65010001', 'Anan Boonsong', 'anan.b@student.ac.th', 2),
('65010002', 'Boonmee Siri', 'boonmee.s@student.ac.th', 2),
('66010003', 'Chaiwat Dee', 'chaiwat.d@student.ac.th', 1),
('64010004', 'Duangchan Lert', 'duangchan.l@student.ac.th', 3),
('63010005', 'Ekkachai Keng', 'ekkachai.k@student.ac.th', 4);

-- 3. เพิ่มข้อมูลรายวิชา (4 วิชา)
INSERT INTO courses (course_id, course_name, credits, instructor_id) VALUES
('4232301', 'Database Security Management', 3, 1),
('4232302', 'Web Application Development', 3, 2),
('4232303', 'Introduction to Artificial Intelligence', 3, 3),
('GEN0101', 'Ethics and Society', 2, 2);

-- 4. เพิ่มข้อมูลการลงทะเบียนเรียนและเกรด (7 รายการ)
INSERT INTO enrollments (student_id, course_id, grade) VALUES
('65010001', '4232301', 'A'),
('65010001', '4232302', 'B+'),
('65010002', '4232301', 'B'),
('66010003', '4232302', 'A'),
('64010004', '4232303', 'C+'),
('63010005', '4232301', 'A'),
('63010005', 'GEN0101', 'B');

-- 5. เพิ่มข้อมูลล็อกการเข้าใช้ระบบ (5 รายการ)
INSERT INTO audit_logs (student_id, action, ip_address) VALUES
('65010001', 'LOGIN', '192.168.1.10'),
('65010001', 'REGISTER_COURSE (4232301)', '192.168.1.10'),
('65010002', 'LOGIN', '192.168.1.11'),
('66010003', 'LOGIN', '10.0.0.5'),
('63010005', 'LOGIN', '172.16.0.4');


-- ---------------------------------------------------------------------
-- Step 6: เขียน SELECT query ดูข้อมูลนักศึกษา + เกรด
-- ---------------------------------------------------------------------

SELECT 
    s.student_id AS 'รหัสนักศึกษา',
    s.name AS 'ชื่อนักศึกษา',
    s.study_year AS 'ชั้นปี',
    c.course_id AS 'รหัสวิชา',
    c.course_name AS 'ชื่อวิชา',
    c.credits AS 'หน่วยกิต',
    e.grade AS 'เกรด',
    i.name AS 'อาจารย์ผู้สอน'
FROM students s
JOIN enrollments e ON s.student_id = e.student_id
JOIN courses c ON e.course_id = c.course_id
JOIN instructors i ON c.instructor_id = i.instructor_id
ORDER BY s.student_id ASC, c.course_id ASC;


-- ---------------------------------------------------------------------
-- Bonus: เพิ่ม Index และ View เพื่อความปลอดภัย
-- ---------------------------------------------------------------------

-- 1. เพิ่ม Index สำหรับคอลัมน์ที่ดึงข้อมูลมาค้นหาหรือกรองบ่อยๆ
CREATE INDEX idx_students_name ON students(name);
CREATE INDEX idx_courses_name ON courses(course_name);

-- 2. สร้าง View เพื่อความปลอดภัย (Security View)
-- ป้องกันการมองเห็นข้อมูลอีเมลและประวัติล็อกอินโดยตรง ให้เห็นเฉพาะสรุปเกรดรายวิชา
CREATE OR REPLACE VIEW v_secure_student_grades AS
SELECT 
    s.student_id,
    s.name AS student_name,
    s.study_year,
    c.course_id,
    c.course_name,
    e.grade
FROM students s
JOIN enrollments e ON s.student_id = e.student_id
JOIN courses c ON e.course_id = c.course_id;

-- ทดสอบดึงข้อมูลจาก View ความปลอดภัย
SELECT * FROM v_secure_student_grades;
