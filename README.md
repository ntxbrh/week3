# Lab 1 — ออกแบบฐานข้อมูลระบบลงทะเบียน (Student Registration)

เอกสารฉบับนี้อธิบายโครงสร้างระบบฐานข้อมูลและการแปลง Entity-Relationship Diagram (ERD) เป็นตารางฐานข้อมูลเชิงสัมพันธ์ (Relational Database) พร้อมคำอธิบายและแนวทางการเขียน SQL ตามความต้องการที่ปรากฏในรูปภาพสไลด์

---

## 📊 ER Diagram & Entity-Relationship Schema

ภาพรวมโครงสร้างและการเชื่อมโยงข้อมูลของระบบลงทะเบียน (Student Registration System):

```mermaid
erDiagram
    instructors ||--o{ courses : "teaches (สอน)"
    students ||--o{ enrollments : "registers (ลงทะเบียน)"
    courses ||--o{ enrollments : "contains (เปิดรับลงทะเบียน)"
    students ||--o{ audit_logs : "generates (สร้าง)"

    instructors {
        INT instructor_id PK "Auto Increment"
        VARCHAR name "NOT NULL"
        VARCHAR email UK "UNIQUE, NOT NULL"
    }

    students {
        VARCHAR student_id PK "รหัสนักศึกษา (เช่น '65010001')"
        VARCHAR name "NOT NULL"
        VARCHAR email UK "UNIQUE, NOT NULL"
        INT study_year "CHECK (1-8)"
    }

    courses {
        VARCHAR course_id PK "รหัสวิชา (เช่น '4232301')"
        VARCHAR course_name "NOT NULL"
        INT credits "CHECK (> 0)"
        INT instructor_id FK "REFERENCES instructors"
    }

    enrollments {
        VARCHAR student_id PK, FK "REFERENCES students"
        VARCHAR course_id PK, FK "REFERENCES courses"
        VARCHAR grade "CHECK (A, B+, B, C+, C, D+, D, F, W, I)"
    }

    audit_logs {
        INT log_id PK "Auto Increment"
        VARCHAR student_id FK "REFERENCES students (ON DELETE SET NULL)"
        VARCHAR action "NOT NULL (LOGIN, REGISTER_COURSE)"
        TIMESTAMP action_timestamp "DEFAULT CURRENT_TIMESTAMP"
        VARCHAR ip_address "NOT NULL"
    }
```

---

## 🔑 Step 2: รายละเอียดคีย์หลัก (PK), คีย์นอก (FK) และ Cardinality

| ชื่อตาราง (Entity) | คีย์หลัก (Primary Key - PK) | คีย์นอก (Foreign Key - FK) | อัตราส่วนความสัมพันธ์ (Cardinality) | คำอธิบายความสัมพันธ์ |
| :--- | :--- | :--- | :--- | :--- |
| **instructors** *(อาจารย์)* | `instructor_id` | ไม่มี | **1 : N** กับ `courses` | อาจารย์ 1 คน สอนวิชาเรียนได้หลายวิชา (1:N) |
| **students** *(นักศึกษา)* | `student_id` | ไม่มี | **M : N** กับ `courses` (ผ่าน `enrollments`) | นักศึกษา 1 คน ลงทะเบียนได้หลายวิชา และ 1 วิชา มีนักศึกษาได้หลายคน |
| **courses** *(วิชา)* | `course_id` | `instructor_id` | **N : 1** กับ `instructors` | วิชา 1 วิชา ถูกสอนโดยอาจารย์ผู้สอนเพียง 1 ท่าน |
| **enrollments** *(ลงทะเบียน)* | `(student_id, course_id)` *(Composite PK)* | `student_id`, `course_id` | เชื่อมตาราง **students** และ **courses** | ตารางกลาง (Junction Table) สำหรับความสัมพันธ์แบบ M:N และทำหน้าที่เก็บเกรดของผู้เรียน |
| **audit_logs** *(การเข้าใช้ระบบ)*| `log_id` | `student_id` | **N : 1** กับ `students` | นักศึกษา 1 คน ทำกิจกรรมเข้าใช้งานระบบสร้าง Log ได้หลายรายการ |

---

## 🗃️ คำอธิบายขั้นตอนการทำงาน (Steps 3 - 6)

### Step 3: แปลง ER ➡️ SQL CREATE TABLE & Step 4: เพิ่ม Constraints (ข้อบังคับ)
ในขั้นตอนการเขียนโค้ดภาษา SQL เราได้นำโครงสร้างของตัวแปรและข้อบังคับ (Constraints) ไปใช้อย่างสมบูรณ์:
- **NOT NULL**: ป้องกันไม่ให้คอลัมน์สำคัญ เช่น `name`, `email`, `course_name` มีค่าว่าง
- **UNIQUE**: ป้องกันไม่ให้อีเมลซ้ำกัน (`email` ของ `students` และ `instructors`)
- **FOREIGN KEY**: เชื่อมต่อความสัมพันธ์และตั้งค่าการทำงาน เช่น `ON DELETE CASCADE` สำหรับการลบข้อมูลที่เกี่ยวเนื่องกันโดยอัตโนมัติ และ `ON DELETE SET NULL` สำหรับล็อกการเข้าใช้ระบบ (Audit Trail) เพื่อให้ประวัติการเข้าใช้งานยังอยู่แม้ว่าบัญชีนักศึกษาจะถูกลบไปแล้ว
- **CHECK**: ตรวจสอบความถูกต้องของช่วงปีการศึกษา `study_year` (1-8 ปี), หน่วยกิต `credits` (> 0) และเกรดที่เก็บ `grade` (เฉพาะเกรดมาตรฐาน 'A', 'B+', ..., 'F', 'W', 'I')

### Step 5: INSERT ข้อมูลตัวอย่าง (3-5 records ต่อตาราง)
โค้ดในไฟล์ SQL ได้เตรียมชุดข้อมูลตัวอย่างที่สมบูรณ์และมีความเชื่อมโยงกันอย่างเป็นเหตุเป็นผล ได้แก่:
- อาจารย์ 3 ท่าน
- นักศึกษา 5 คน (ครอบคลุมชั้นปี 1 ถึง 4)
- วิชาเรียน 4 วิชา (รวมวิชา Database Security Management รหัส `4232301` ตามที่มีการระบุในสไลด์และ LMS)
- การลงทะเบียนเรียนพร้อมแสดงเกรด 7 รายการ
- ประวัติการเข้าใช้ระบบ (Audit logs) 5 รายการ

### Step 6: SELECT Query ดึงข้อมูลนักศึกษาพร้อมเกรด
เราเขียนคำสั่ง `JOIN` เชื่อมโยงข้อมูล 4 ตาราง เพื่อแสดงรายงานสรุปผลการเรียนของนักศึกษาที่อ่านง่ายและครบถ้วน:
```sql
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
```

---

## 🔒 Bonus: ความปลอดภัยและประสิทธิภาพ

1. **การเพิ่มดัชนี (Index)**:
   - สร้างดัชนีที่คอลัมน์ชื่อนักศึกษา (`students(name)`) และชื่อวิชา (`courses(course_name)`) เพื่อให้ระบบสามารถค้นหาและจัดเรียงข้อมูลได้อย่างรวดเร็วเป็นพิเศษ เมื่อฐานข้อมูลมีขนาดใหญ่ขึ้น
2. **การสร้างวิวเพื่อความปลอดภัย (Security View)**:
   - สร้าง View `v_secure_student_grades` เพื่อบังคับไม่ให้แสดงข้อมูลอ่อนไหว เช่น Email (ของนักศึกษาและอาจารย์) รวมถึง IP Address และข้อมูลส่วนบุคคลอื่นๆ แก่ผู้ใช้งานทั่วไปหรือแผนกอื่นที่ไม่เกี่ยวข้อง

---

## 🚀 วิธีการทดสอบนำไปใช้งาน

1. เปิดโปรแกรม **MySQL Workbench**, **phpMyAdmin** หรือ **Terminal**
2. เรียกใช้งานไฟล์ [lab1_solution.sql](file:///Applications/XAMPP/xamppfiles/htdocs/week3/lab1_solution.sql)
3. รันสคริปต์ทั้งหมดเพื่อสร้างฐานข้อมูล `db4232301_lab1` และรันตัวอย่าง Query พร้อมทดสอบ View ความปลอดภัย
