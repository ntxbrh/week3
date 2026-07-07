<?php
require_once 'db.php';

// Handle simulated actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action_type'])) {
        if ($_POST['action_type'] === 'simulate_login') {
            // Simulate log
            $student_id = $_POST['student_id'] ?: null;
            $action = 'LOGIN (Simulated via Web UI)';
            $ip = $_SERVER['REMOTE_ADDR'] === '::1' ? '127.0.0.1' : $_SERVER['REMOTE_ADDR'];
            
            try {
                $stmt = $pdo->prepare("INSERT INTO audit_logs (student_id, action, ip_address) VALUES (?, ?, ?)");
                $stmt->execute([$student_id, $action, $ip]);
                $message = "Simulated login log successfully added for student ID: " . ($student_id ?: 'Guest');
                $message_type = 'success';
            } catch (Exception $e) {
                $message = "Error simulating login: " . $e->getMessage();
                $message_type = 'error';
            }
        } elseif ($_POST['action_type'] === 'add_enrollment') {
            $student_id = $_POST['student_id'];
            $course_id = $_POST['course_id'];
            $grade = $_POST['grade'] ?: null;
            
            try {
                $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, grade) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE grade = ?");
                $stmt->execute([$student_id, $course_id, $grade, $grade]);
                $message = "Enrollment added/updated successfully!";
                $message_type = 'success';
                
                // Log the registration
                $ip = $_SERVER['REMOTE_ADDR'] === '::1' ? '127.0.0.1' : $_SERVER['REMOTE_ADDR'];
                $log_stmt = $pdo->prepare("INSERT INTO audit_logs (student_id, action, ip_address) VALUES (?, ?, ?)");
                $log_stmt->execute([$student_id, "REGISTER_COURSE ($course_id)", $ip]);
            } catch (Exception $e) {
                $message = "Error adding enrollment: " . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Fetch stats
$student_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$course_count = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$instructor_count = $pdo->query("SELECT COUNT(*) FROM instructors")->fetchColumn();
$log_count = $pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();

// Fetch data for view
$grades = $pdo->query("SELECT * FROM v_secure_student_grades ORDER BY student_id ASC, course_id ASC")->fetchAll();
$courses = $pdo->query("SELECT c.*, i.name as instructor_name FROM courses c JOIN instructors i ON c.instructor_id = i.instructor_id")->fetchAll();
$students_list = $pdo->query("SELECT * FROM students")->fetchAll();
$instructors_list = $pdo->query("SELECT * FROM instructors")->fetchAll();
$audit_logs = $pdo->query("SELECT l.*, s.name as student_name FROM audit_logs l LEFT JOIN students s ON l.student_id = s.student_id ORDER BY l.action_timestamp DESC LIMIT 10")->fetchAll();

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบลงทะเบียนเรียนมหาวิทยาลัย - Lab 1 Dashboard</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-color: #0b111e;
            --container-bg: rgba(22, 30, 49, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --primary: #4f46e5;
            --primary-hover: #6366f1;
            --accent-cyan: #06b6d4;
            --accent-emerald: #10b981;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --glass-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', 'Sarabun', sans-serif;
            background-color: var(--bg-color);
            background-image: radial-gradient(circle at 10% 20%, rgba(79, 70, 229, 0.15) 0%, transparent 40%),
                              radial-gradient(circle at 90% 80%, rgba(6, 182, 212, 0.1) 0%, transparent 45%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            padding: 2rem 5%;
            background: rgba(11, 17, 30, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo-section h1 {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #a5b4fc, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-section p {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .badge-status {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid var(--accent-emerald);
            color: var(--accent-emerald);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pulse {
            width: 8px;
            height: 8px;
            background: var(--accent-emerald);
            border-radius: 50%;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulsing 1.6s infinite;
        }

        @keyframes pulsing {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        main {
            flex: 1;
            padding: 2rem 5%;
            max-width: 1600px;
            width: 100%;
            margin: 0 auto;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--container-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            box-shadow: var(--glass-shadow);
            backdrop-filter: blur(8px);
            transition: transform 0.3s ease, border-color 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(79, 70, 229, 0.4);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #fff;
        }

        .stat-icon.blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .stat-icon.purple { background: linear-gradient(135deg, #8b5cf6, #5b21b6); }
        .stat-icon.cyan { background: linear-gradient(135deg, #06b6d4, #0891b2); }
        .stat-icon.emerald { background: linear-gradient(135deg, #10b981, #047857); }

        .stat-info h3 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .stat-info p {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* Message Banner */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        /* Layout Grid */
        .layout-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 1024px) {
            .layout-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Tabs and Lists */
        .tabs-header {
            display: flex;
            gap: 10px;
            margin-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.5rem;
        }

        .tab-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            padding: 10px 20px;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tab-btn.active, .tab-btn:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
        }

        .tab-btn.active {
            color: #a5b4fc;
            box-shadow: inset 0 -2px 0 0 #4f46e5;
            border-radius: 8px 8px 0 0;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            background: var(--container-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--glass-shadow);
            backdrop-filter: blur(8px);
            margin-bottom: 2rem;
        }

        .card h2 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.75rem;
        }

        /* Table Styling */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            padding: 1rem;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-color);
        }

        td {
            padding: 1.2rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            font-size: 0.95rem;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.01);
        }

        .grade-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 0.85rem;
            text-align: center;
            min-width: 32px;
        }

        .grade-A { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); }
        .grade-B, .grade-B-plus { background: rgba(59, 130, 246, 0.15); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.3); }
        .grade-C, .grade-C-plus { background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); }
        .grade-D, .grade-D-plus { background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); }
        .grade-F { background: rgba(220, 38, 38, 0.25); color: #f87171; border: 1px solid rgba(220, 38, 38, 0.4); }

        /* Forms styling */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            background: rgba(11, 17, 30, 0.6);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 12px;
            color: #fff;
            font-family: inherit;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary);
        }

        .btn {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            font-family: inherit;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: background 0.3s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn:hover {
            background: var(--primary-hover);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .audit-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .audit-item {
            background: rgba(11, 17, 30, 0.4);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .audit-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .audit-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            color: var(--accent-cyan);
        }

        .audit-details h4 {
            font-size: 0.9rem;
            font-weight: 600;
        }

        .audit-details p {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .audit-time {
            text-align: right;
        }

        .audit-time span {
            font-size: 0.75rem;
            color: var(--text-muted);
            display: block;
        }

        .audit-ip {
            font-size: 0.8rem;
            color: var(--accent-cyan);
            font-family: monospace;
        }
        
        footer {
            margin-top: auto;
            text-align: center;
            padding: 2rem;
            border-top: 1px solid var(--border-color);
            color: var(--text-muted);
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

    <header>
        <div class="logo-section">
            <h1><i class="fa-solid fa-graduation-cap"></i> Student Registration System</h1>
            <p>Database schema: db4232301_lab1 | University Course Enroller</p>
        </div>
        <div class="badge-status">
            <span class="pulse"></span> Connected to MySQL
        </div>
    </header>

    <main>
        <!-- Stats summary -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $student_count; ?></h3>
                    <p>นักศึกษาทั้งหมด</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fa-solid fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $course_count; ?></h3>
                    <p>รายวิชาเปิดสอน</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon cyan">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $instructor_count; ?></h3>
                    <p>อาจารย์ผู้สอน</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon emerald">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $log_count; ?></h3>
                    <p>ล็อกในระบบ (Audit Trail)</p>
                </div>
            </div>
        </div>

        <!-- Alert messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fa-solid <?php echo $message_type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Main section layout -->
        <div class="layout-grid">
            
            <!-- Left Side: Data Tabs -->
            <div class="left-section">
                
                <div class="tabs-header">
                    <button class="tab-btn active" onclick="openTab(event, 'grades-tab')">
                        <i class="fa-solid fa-star"></i> ผลการเรียน (Grades)
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'courses-tab')">
                        <i class="fa-solid fa-list"></i> รายวิชาทั้งหมด
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'students-tab')">
                        <i class="fa-solid fa-users"></i> รายชื่อนักศึกษา
                    </button>
                </div>

                <!-- Tab 1: Grades View (from security view v_secure_student_grades) -->
                <div id="grades-tab" class="tab-pane active card">
                    <h2><i class="fa-solid fa-shield-halved"></i> เกรดและข้อมูลการลงเรียน (Security View: v_secure_student_grades)</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>รหัสนักศึกษา</th>
                                    <th>ชื่อนักศึกษา</th>
                                    <th>ชั้นปี</th>
                                    <th>รหัสวิชา</th>
                                    <th>ชื่อวิชา</th>
                                    <th>เกรด</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($grades as $row): ?>
                                    <?php $grade_class = 'grade-' . str_replace('+', '-plus', $row['grade']); ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['student_id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td>ชั้นปีที่ <?php echo htmlspecialchars($row['study_year']); ?></td>
                                        <td><code><?php echo htmlspecialchars($row['course_id']); ?></code></td>
                                        <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                                        <td>
                                            <span class="grade-badge <?php echo $grade_class; ?>">
                                                <?php echo htmlspecialchars($row['grade'] ?: 'N/A'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 2: Courses List -->
                <div id="courses-tab" class="tab-pane card">
                    <h2><i class="fa-solid fa-book-open"></i> รายวิชาที่เปิดลงทะเบียนและอาจารย์ผู้สอน</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>รหัสวิชา</th>
                                    <th>ชื่อรายวิชา</th>
                                    <th>หน่วยกิต</th>
                                    <th>อาจารย์ผู้สอน</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $c): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($c['course_id']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($c['course_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($c['credits']); ?> หน่วยกิต</td>
                                        <td><i class="fa-solid fa-user-tie"></i> <?php echo htmlspecialchars($c['instructor_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: Students List -->
                <div id="students-tab" class="tab-pane card">
                    <h2><i class="fa-solid fa-address-book"></i> ทะเบียนประวัตินักศึกษา</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>รหัสนักศึกษา</th>
                                    <th>ชื่อ-นามสกุล</th>
                                    <th>อีเมล</th>
                                    <th>ปีการศึกษา</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students_list as $s): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($s['student_id']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($s['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                                        <td>ชั้นปีที่ <?php echo htmlspecialchars($s['study_year']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Right Side: Forms & Logs -->
            <div class="right-section">
                
                <!-- Action 1: Add/Update Grade Enrollment -->
                <div class="card">
                    <h2><i class="fa-solid fa-plus-minus"></i> ลงทะเบียน / บันทึกเกรด</h2>
                    <form method="POST">
                        <input type="hidden" name="action_type" value="add_enrollment">
                        <div class="form-group">
                            <label for="enroll_student">เลือกนักศึกษา</label>
                            <select name="student_id" id="enroll_student" class="form-control" required>
                                <?php foreach ($students_list as $s): ?>
                                    <option value="<?php echo $s['student_id']; ?>">
                                        [<?php echo $s['student_id']; ?>] <?php echo htmlspecialchars($s['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="enroll_course">เลือกรายวิชา</label>
                            <select name="course_id" id="enroll_course" class="form-control" required>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?php echo $c['course_id']; ?>">
                                        [<?php echo $c['course_id']; ?>] <?php echo htmlspecialchars($c['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="enroll_grade">เลือกเกรดผลการเรียน</label>
                            <select name="grade" id="enroll_grade" class="form-control">
                                <option value="">-- ยังไม่มีเกรด --</option>
                                <option value="A">A</option>
                                <option value="B+">B+</option>
                                <option value="B">B</option>
                                <option value="C+">C+</option>
                                <option value="C">C</option>
                                <option value="D+">D+</option>
                                <option value="D">D</option>
                                <option value="F">F</option>
                                <option value="W">W</option>
                                <option value="I">I</option>
                            </select>
                        </div>

                        <button type="submit" class="btn">
                            <i class="fa-solid fa-save"></i> บันทึกข้อมูล
                        </button>
                    </form>
                </div>

                <!-- Action 2: Simulate Login System Log -->
                <div class="card">
                    <h2><i class="fa-solid fa-user-lock"></i> จำลองล็อกเข้าใช้งาน (Audit Trail)</h2>
                    <form method="POST">
                        <input type="hidden" name="action_type" value="simulate_login">
                        <div class="form-group">
                            <label for="login_student">เลือกบัญชีนักศึกษาที่จะ Login</label>
                            <select name="student_id" id="login_student" class="form-control">
                                <option value="">Guest Account (ไม่ระบุตัวตน)</option>
                                <?php foreach ($students_list as $s): ?>
                                    <option value="<?php echo $s['student_id']; ?>">
                                        <?php echo htmlspecialchars($s['name']); ?> (รหัส: <?php echo $s['student_id']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline">
                            <i class="fa-solid fa-right-to-bracket"></i> จำลองการ Login เข้าระบบ
                        </button>
                    </form>
                </div>

                <!-- Realtime Audit Log view -->
                <div class="card">
                    <h2><i class="fa-solid fa-file-shield"></i> ประวัติการทำรายการล่าสุด (Audit Logs)</h2>
                    <div class="audit-list">
                        <?php if (empty($audit_logs)): ?>
                            <p style="color: var(--text-muted); font-size: 0.9rem;">ไม่มีประวัติการทำรายการ</p>
                        <?php else: ?>
                            <?php foreach ($audit_logs as $log): ?>
                                <div class="audit-item">
                                    <div class="audit-info">
                                        <div class="audit-avatar">
                                            <i class="fa-solid fa-user"></i>
                                        </div>
                                        <div class="audit-details">
                                            <h4><?php echo htmlspecialchars($log['student_name'] ?: 'Guest / ผู้เยี่ยมชม'); ?></h4>
                                            <p><?php echo htmlspecialchars($log['action']); ?></p>
                                        </div>
                                    </div>
                                    <div class="audit-time">
                                        <span><?php echo date('H:i:s', strtotime($log['action_timestamp'])); ?></span>
                                        <span class="audit-ip"><?php echo htmlspecialchars($log['ip_address']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <footer>
        <p>© 2026 Lab 1 - Student Registration Database Security Dashboard • Advanced Web-DB Design</p>
    </footer>

    <script>
        function openTab(evt, tabId) {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => pane.classList.remove('active'));

            // Remove active class from all buttons
            const tabBtns = document.querySelectorAll('.tab-btn');
            tabBtns.forEach(btn => btn.classList.remove('active'));

            // Show current tab pane and add active class to button
            document.getElementById(tabId).classList.add('active');
            evt.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>
