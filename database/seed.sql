-- Dữ liệu mẫu để test. Mật khẩu của TẤT CẢ tài khoản mẫu là: 123456
SET NAMES utf8mb4;

INSERT INTO faculties (id, name) VALUES (1, 'Khoa Công nghệ thông tin');

INSERT INTO users (id, username, password_hash, full_name, email, role, status, email_verified_at) VALUES
(1, 'admin',      '$2y$10$wEOTvfKw7FrREsBiZ.eJ5eeuEC0h9ONPoUpA9s.FvISyd6A6dbxlO', 'Quản trị viên',  'admin@qnu.edu.vn',    'admin',    'active', NOW()),
(2, 'gv001',      '$2y$10$wEOTvfKw7FrREsBiZ.eJ5eeuEC0h9ONPoUpA9s.FvISyd6A6dbxlO', 'Giảng viên mẫu', 'gv001@qnu.edu.vn',    'lecturer', 'active', NOW()),
(3, 'cb001',      '$2y$10$wEOTvfKw7FrREsBiZ.eJ5eeuEC0h9ONPoUpA9s.FvISyd6A6dbxlO', 'Cán bộ coi thi', 'cb001@qnu.edu.vn',    'proctor',  'active', NOW()),
(4, 'tk001',      '$2y$10$wEOTvfKw7FrREsBiZ.eJ5eeuEC0h9ONPoUpA9s.FvISyd6A6dbxlO', 'Trưởng khoa',    'tk001@qnu.edu.vn',    'head',     'active', NOW()),
(5, '4751050024', '$2y$10$wEOTvfKw7FrREsBiZ.eJ5eeuEC0h9ONPoUpA9s.FvISyd6A6dbxlO', 'Võ Tiếc Cương',  'cuong@example.com',   'student',  'active', NOW());

INSERT INTO student_profiles (user_id, student_code, class_name, faculty_id) VALUES
(5, '4751050024', 'CNTT47B', 1);

INSERT INTO subjects (id, code, name, faculty_id) VALUES
(1, 'CSDL', 'Cơ sở dữ liệu', 1);

INSERT INTO course_sections (id, code, subject_id, lecturer_id, semester) VALUES
(1, 'CSDL-01', 1, 2, 'HK1-2026');

INSERT INTO section_students (section_id, student_id) VALUES (1, 5);

INSERT INTO questions (id, code, subject_id, created_by, level, content, explanation) VALUES
(1, 'CH001', 1, 2, 'nhan_biet', 'Khóa chính (Primary Key) dùng để làm gì?', 'Định danh duy nhất mỗi bản ghi.');
INSERT INTO question_options (question_id, label, content, is_correct) VALUES
(1, 'A', 'Định danh duy nhất mỗi bản ghi', 1),
(1, 'B', 'Sắp xếp dữ liệu', 0),
(1, 'C', 'Mã hóa dữ liệu', 0),
(1, 'D', 'Sao lưu dữ liệu', 0);
