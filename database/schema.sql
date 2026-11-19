-- Hệ thống thi trắc nghiệm ĐH Quy Nhơn - schema MySQL
-- Cách dùng: tạo CSDL thi_trac_nghiem trong phpMyAdmin rồi Import file này.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE faculties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tên đăng nhập (username) dùng chung cho mọi vai trò:
-- sinh viên dùng MSSV, giảng viên/cán bộ/trưởng khoa/admin dùng mã cán bộ hoặc tên do trường cấp.
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) UNIQUE,
  phone VARCHAR(20),
  role ENUM('student','lecturer','proctor','head','admin') NOT NULL DEFAULT 'student',
  status ENUM('pending','active','locked') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student_profiles (
  user_id INT PRIMARY KEY,
  student_code VARCHAR(20) NOT NULL UNIQUE,
  class_name VARCHAR(50),
  faculty_id INT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculties(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE email_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token VARCHAR(100) NOT NULL UNIQUE,
  purpose ENUM('verify_email','reset_password') NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  faculty_id INT,
  FOREIGN KEY (faculty_id) REFERENCES faculties(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE course_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  subject_id INT NOT NULL,
  lecturer_id INT NOT NULL,
  semester VARCHAR(20),
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (lecturer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE section_students (
  section_id INT NOT NULL,
  student_id INT NOT NULL,
  PRIMARY KEY (section_id, student_id),
  FOREIGN KEY (section_id) REFERENCES course_sections(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Ngân hàng câu hỏi (SR-3.x) =====
CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  subject_id INT NOT NULL,
  created_by INT NOT NULL,
  level ENUM('nhan_biet','thong_hieu','van_dung') NOT NULL,
  content TEXT NOT NULL,
  image_path VARCHAR(255),
  explanation TEXT,
  status ENUM('active','hidden') NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  updated_by INT NULL,
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE question_options (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  label CHAR(1) NOT NULL,            -- A, B, C, D
  content TEXT NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Kỳ thi, ma trận đề, ca thi (SR-4.1 -> 4.3) =====
CREATE TABLE exams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(200) NOT NULL,
  subject_id INT NOT NULL,
  section_id INT NOT NULL,
  created_by INT NOT NULL,
  duration_minutes INT NOT NULL,
  max_attempts INT NOT NULL DEFAULT 1,
  shuffle_questions TINYINT(1) DEFAULT 1,
  shuffle_options TINYINT(1) DEFAULT 1,
  show_answers TINYINT(1) DEFAULT 0,
  is_important TINYINT(1) DEFAULT 0,
  approval_status ENUM('normal','pending','approved','rejected') DEFAULT 'normal',
  approved_by INT NULL,
  reject_reason VARCHAR(255),
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (section_id) REFERENCES course_sections(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE exam_matrix (
  exam_id INT NOT NULL,
  level ENUM('nhan_biet','thong_hieu','van_dung') NOT NULL,
  question_count INT NOT NULL,
  PRIMARY KEY (exam_id, level),
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE exam_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL,
  exam_id INT NOT NULL,
  room VARCHAR(20),
  open_at DATETIME NOT NULL,
  close_at DATETIME NOT NULL,
  created_by INT NOT NULL,
  FOREIGN KEY (exam_id) REFERENCES exams(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE session_students (
  session_id INT NOT NULL,
  student_id INT NOT NULL,
  approval ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  approved_by INT NULL,
  PRIMARY KEY (session_id, student_id),
  FOREIGN KEY (session_id) REFERENCES exam_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Làm bài và chấm điểm (SR-4.5, 4.7) =====
CREATE TABLE attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  session_id INT NOT NULL,
  student_id INT NOT NULL,
  attempt_no INT NOT NULL DEFAULT 1,
  started_at DATETIME NOT NULL,
  deadline_at DATETIME NOT NULL,
  extra_minutes INT DEFAULT 0,
  submitted_at DATETIME NULL,
  correct_count INT NULL,
  score DECIMAL(4,2) NULL,
  status ENUM('in_progress','submitted','auto_submitted') DEFAULT 'in_progress',
  tab_switch_count INT DEFAULT 0,
  FOREIGN KEY (exam_id) REFERENCES exams(id),
  FOREIGN KEY (session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (student_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Đề riêng của từng sinh viên (thứ tự câu hỏi đã trộn)
CREATE TABLE attempt_questions (
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  position INT NOT NULL,
  option_order VARCHAR(20),          -- vd "C,A,D,B"
  flagged TINYINT(1) DEFAULT 0,
  PRIMARY KEY (attempt_id, question_id),
  FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES questions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Đáp án tự lưu trong lúc làm
CREATE TABLE attempt_answers (
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  option_id INT NULL,
  saved_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attempt_id, question_id),
  FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Giám sát, sự cố, biên bản (SR-4.6) =====
CREATE TABLE incidents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  student_id INT NULL,               -- NULL nếu áp dụng cả ca
  handled_by INT NOT NULL,
  action ENUM('resume','extend') NOT NULL,
  extra_minutes INT DEFAULT 0,
  scope ENUM('student','session') NOT NULL DEFAULT 'student',
  reason VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (handled_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE retake_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  session_id INT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  handled_by INT NULL,
  reject_reason VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES users(id),
  FOREIGN KEY (session_id) REFERENCES exam_sessions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE session_reports (
  session_id INT PRIMARY KEY,
  proctor_id INT NOT NULL,
  note TEXT,
  confirmed_at DATETIME NULL,        -- đã xác nhận thì khóa, không sửa
  FOREIGN KEY (session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (proctor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Thông báo, phản hồi, nhận xét, nhật ký =====
CREATE TABLE announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  created_by INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT,
  is_read TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE feedbacks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  exam_id INT NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES users(id),
  FOREIGN KEY (exam_id) REFERENCES exams(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE head_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  head_id INT NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (exam_id) REFERENCES exams(id),
  FOREIGN KEY (head_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,       -- vd: question.create, exam.approve, incident.resume
  detail VARCHAR(255),
  ip_address VARCHAR(45),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
