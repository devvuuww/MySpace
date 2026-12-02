-- =====================================================================
-- 04_seed_demo_transaksi.sql  (versi 2)
-- DATA DUMMY transaksi untuk development & presentasi.
-- Semua tanggal RELATIF terhadap waktu file ini dijalankan (CURDATE()/NOW()), jadi aturan
-- H-3/H-5/H-7, batas 1 bulan, urgency, QR check-in & antrean verifikasi GA selalu masuk akal.
-- Jalankan ulang file ini sesaat sebelum presentasi. Aman dijalankan berkali-kali.
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+07:00';

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE notifications;
TRUNCATE TABLE blacklists;
TRUNCATE TABLE violations;
TRUNCATE TABLE classroom_verifications;
TRUNCATE TABLE check_ins;
TRUNCATE TABLE vendor_infos;
TRUNCATE TABLE auditorium_requirements;
TRUNCATE TABLE booking_equipment;
TRUNCATE TABLE booking_activities;
TRUNCATE TABLE documents;
TRUNCATE TABLE status_histories;
TRUNCATE TABLE banner_requests;
TRUNCATE TABLE room_bookings;
TRUNCATE TABLE requests;
DELETE FROM users WHERE email LIKE 'demo.%';
SET FOREIGN_KEY_CHECKS = 1;

SET @today      = CURDATE();
SET @ci_start   = DATE_FORMAT(NOW() + INTERVAL 20 MINUTE, '%Y-%m-%d %H:%i:00');  -- demo QR check-in
SET @flag_start = DATE_FORMAT(NOW() - INTERVAL 40 MINUTE, '%Y-%m-%d %H:%i:00');  -- demo antrean verifikasi GA
-- semester berjalan (atau semester berikutnya bila hari ini di antara dua semester)
SET @sem_id  = COALESCE((SELECT id FROM semester_configs WHERE @today BETWEEN start_date AND end_date LIMIT 1),
                        (SELECT id FROM semester_configs WHERE start_date > @today ORDER BY start_date LIMIT 1),
                        (SELECT id FROM semester_configs ORDER BY end_date DESC LIMIT 1));
SET @sem_end = GREATEST((SELECT end_date FROM semester_configs WHERE id = @sem_id), @today);

-- ---------------------------------------------------------------- Requester dummy (tidak bisa login – hanya pengisi riwayat)
-- 112 memakai @gmail.com (FR-01: semua akun Google boleh). 113 baru login & profil belum lengkap (UC-01 S-1).
INSERT INTO users (id, email, name, npm_nik, phone, faculty_unit_id, study_program, role, is_profile_complete) VALUES
  (101, 'demo.kevin.santoso@student.uph.edu', 'Kevin Santoso', '0303125001', '081200000101', 10, 'Informatics', 'REQUESTER', 1),
  (102, 'demo.nadia.putri@student.uph.edu', 'Nadia Putri', '0303125002', '081200000102', 2, 'Management', 'REQUESTER', 1),
  (103, 'demo.rafael.wijaya@student.uph.edu', 'Rafael Wijaya', '0303125003', '081200000103', 5, 'Law', 'REQUESTER', 1),
  (104, 'demo.clarissa.tan@student.uph.edu', 'Clarissa Tan', '0303125004', '081200000104', 12, 'Visual Communication Design', 'REQUESTER', 1),
  (105, 'demo.jonathan.lim@student.uph.edu', 'Jonathan Lim', '0303125005', '081200000105', 13, 'Music', 'REQUESTER', 1),
  (106, 'demo.stefanie.gunawan@student.uph.edu', 'Stefanie Gunawan', '0303125006', '081200000106', 9, 'Psychology', 'REQUESTER', 1),
  (107, 'demo.michael.hartono@student.uph.edu', 'Michael Hartono', '0303125007', '081200000107', 4, 'Hospitality Management', 'REQUESTER', 1),
  (108, 'demo.grace.sihombing@student.uph.edu', 'Grace Sihombing', '0303125008', '081200000108', 8, 'Nursing', 'REQUESTER', 1),
  (109, 'demo.andreas.halim@uph.edu', 'Dr. Andreas Halim', 'D0300109', '081200000109', 1, NULL, 'REQUESTER', 1),
  (110, 'demo.maria.lestari@uph.edu', 'Maria Lestari', 'S0300110', '081200000110', 25, NULL, 'REQUESTER', 1),
  (111, 'demo.yohanes.pratama@uph.edu', 'Yohanes Pratama', 'S0300111', '081200000111', 24, NULL, 'REQUESTER', 1),
  (112, 'demo.felicia.wong@gmail.com', 'Felicia Wong', '0303125012', '081200000112', 6, 'Liberal Arts', 'REQUESTER', 1),
  (113, 'demo.new.user@gmail.com', 'Jessica Halim', NULL, NULL, NULL, NULL, 'REQUESTER', 0);

-- ---------------------------------------------------------------- Request (abstract)
INSERT INTO requests (id, reference_no, request_type, requester_id, reviewed_by, status, submitted_at, rejection_reason) VALUES
  (1, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00'), '%y%m%d'), '-', LPAD(1, 4, '0')), 'ROOM_BOOKING', 109, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00'), NULL),
  (2, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '20:30:00'), '%y%m%d'), '-', LPAD(2, 4, '0')), 'ROOM_BOOKING', 102, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '20:30:00'), NULL),
  (3, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '08:45:00'), '%y%m%d'), '-', LPAD(3, 4, '0')), 'ROOM_BOOKING', 1, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '08:45:00'), NULL),
  (4, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '14:10:00'), '%y%m%d'), '-', LPAD(4, 4, '0')), 'ROOM_BOOKING', 101, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '14:10:00'), NULL),
  (5, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '11:00:00'), '%y%m%d'), '-', LPAD(5, 4, '0')), 'ROOM_BOOKING', 106, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '11:00:00'), NULL),
  (6, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '09:30:00'), '%y%m%d'), '-', LPAD(6, 4, '0')), 'ROOM_BOOKING', 111, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '09:30:00'), NULL),
  (7, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '13:00:00'), '%y%m%d'), '-', LPAD(7, 4, '0')), 'ROOM_BOOKING', 107, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '13:00:00'), NULL),
  (8, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '16:20:00'), '%y%m%d'), '-', LPAD(8, 4, '0')), 'ROOM_BOOKING', 104, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '16:20:00'), NULL),
  (9, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '19:00:00'), '%y%m%d'), '-', LPAD(9, 4, '0')), 'ROOM_BOOKING', 4, 5, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '19:00:00'), NULL),
  (10, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00'), '%y%m%d'), '-', LPAD(10, 4, '0')), 'ROOM_BOOKING', 112, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00'), NULL),
  (11, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(11, 4, '0')), 'ROOM_BOOKING', 105, 5, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '10:00:00'), NULL),
  (12, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '21:00:00'), '%y%m%d'), '-', LPAD(12, 4, '0')), 'ROOM_BOOKING', 4, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '21:00:00'), NULL),
  (13, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '09:00:00'), '%y%m%d'), '-', LPAD(13, 4, '0')), 'ROOM_BOOKING', 101, 5, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '09:00:00'), NULL),
  (14, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '13:30:00'), '%y%m%d'), '-', LPAD(14, 4, '0')), 'ROOM_BOOKING', 108, 2, 'REJECTED', TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '13:30:00'), 'The Room Permission Form has not been signed by the Faculty Admin. Please resubmit with a complete form.'),
  (15, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '18:00:00'), '%y%m%d'), '-', LPAD(15, 4, '0')), 'ROOM_BOOKING', 1, 5, 'CANCELLED', TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '18:00:00'), NULL),
  (16, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(16, 4, '0')), 'ROOM_BOOKING', 101, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '10:00:00'), NULL),
  (17, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -11 DAY), '16:00:00'), '%y%m%d'), '-', LPAD(17, 4, '0')), 'ROOM_BOOKING', 102, 5, 'RELEASED', TIMESTAMP(DATE_ADD(@today, INTERVAL -11 DAY), '16:00:00'), NULL),
  (18, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -20 DAY), '09:00:00'), '%y%m%d'), '-', LPAD(18, 4, '0')), 'ROOM_BOOKING', 103, 2, 'CANCELLED', TIMESTAMP(DATE_ADD(@today, INTERVAL -20 DAY), '09:00:00'), NULL),
  (19, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '09:00:00'), '%y%m%d'), '-', LPAD(19, 4, '0')), 'ROOM_BOOKING', 103, 2, 'RELEASED', TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '09:00:00'), NULL),
  (20, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '08:30:00'), '%y%m%d'), '-', LPAD(20, 4, '0')), 'ROOM_BOOKING', 110, 5, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '08:30:00'), NULL),
  (21, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '13:00:00'), '%y%m%d'), '-', LPAD(21, 4, '0')), 'ROOM_BOOKING', 104, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '13:00:00'), NULL),
  (22, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(22, 4, '0')), 'ROOM_BOOKING', 104, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '10:00:00'), NULL),
  (23, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '21:15:00'), '%y%m%d'), '-', LPAD(23, 4, '0')), 'ROOM_BOOKING', 4, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '21:15:00'), NULL),
  (24, CONCAT('RB-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '11:00:00'), '%y%m%d'), '-', LPAD(24, 4, '0')), 'ROOM_BOOKING', 112, 5, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '11:00:00'), NULL),
  (25, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '22:00:00'), '%y%m%d'), '-', LPAD(25, 4, '0')), 'BANNER_REQUEST', 4, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '22:00:00'), NULL),
  (26, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '09:00:00'), '%y%m%d'), '-', LPAD(26, 4, '0')), 'BANNER_REQUEST', 107, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '09:00:00'), NULL),
  (27, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(27, 4, '0')), 'BANNER_REQUEST', 110, NULL, 'PENDING', TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:00:00'), NULL),
  (28, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(28, 4, '0')), 'BANNER_REQUEST', 105, 5, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '10:00:00'), NULL),
  (29, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(29, 4, '0')), 'BANNER_REQUEST', 111, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '10:00:00'), NULL),
  (30, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '16:00:00'), '%y%m%d'), '-', LPAD(30, 4, '0')), 'BANNER_REQUEST', 101, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '16:00:00'), NULL),
  (31, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '12:00:00'), '%y%m%d'), '-', LPAD(31, 4, '0')), 'BANNER_REQUEST', 112, 5, 'REJECTED', TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '12:00:00'), 'The location In Front of Grand Chapel is fully booked on those dates. Please choose Lobby C2 or Lobby F.'),
  (32, CONCAT('BN-', DATE_FORMAT(TIMESTAMP(DATE_ADD(@today, INTERVAL -14 DAY), '10:00:00'), '%y%m%d'), '-', LPAD(32, 4, '0')), 'BANNER_REQUEST', 104, 2, 'APPROVED', TIMESTAMP(DATE_ADD(@today, INTERVAL -14 DAY), '10:00:00'), NULL);

-- ---------------------------------------------------------------- RoomBooking
INSERT INTO room_bookings (request_id, room_id, event_name, event_type_id, description, participant_count, event_date, start_time, end_time, requester_type, room_setup, setup_note) VALUES
  (1, 16, 'Public Lecture: AI in Healthcare', 14, 'Public lecture with industry speakers, open to all students.', 800, DATE_ADD(@today, INTERVAL 6 DAY), '09:00:00', '12:00:00', 'LECTURER', 'Theater', NULL),
  (2, 1, 'Career Talk: Fresh Graduate 101', 18, 'Organized by the Management Student Association.', 110, DATE_ADD(@today, INTERVAL 5 DAY), '13:00:00', '16:00:00', 'ORGANIZATION', 'Theater', NULL),
  (3, 3, 'Information Systems 2025 Student Fellowship', 9, NULL, 40, DATE_ADD(@today, INTERVAL 4 DAY), '16:00:00', '18:00:00', 'STUDENT', 'Default', NULL),
  (4, 10, 'Git & GitHub Workshop', 20, 'Organized by the Programming Club.', 40, DATE_ADD(@today, INTERVAL 10 DAY), '10:00:00', '13:00:00', 'ORGANIZATION', 'Classroom', NULL),
  (5, 18, 'Student Mental Health Seminar', 18, 'Organized by the Psychology Student Association.', 70, DATE_ADD(@today, INTERVAL 12 DAY), '09:00:00', '12:00:00', 'ORGANIZATION', 'Theater', NULL),
  (6, 20, 'MoU Signing: UPH and Industry Partners', 15, NULL, 40, DATE_ADD(@today, INTERVAL 3 DAY), '10:00:00', '12:00:00', 'STAFF', 'U-Shape', NULL),
  (7, 15, 'Hospitality Night: Table Manner Class', 4, 'Organized by the Hospitality Club.', 120, DATE_ADD(@today, INTERVAL 8 DAY), '18:00:00', '21:00:00', 'ORGANIZATION', 'Round Table', '12 round tables, 10 chairs each'),
  (8, 15, 'Visual Communication Design Portfolio Exhibition', 4, NULL, 80, DATE_ADD(@today, INTERVAL 8 DAY), '13:00:00', '16:00:00', 'ORGANIZATION', 'Standing', 'Exhibition panels along the walls (different from the round-table setup that evening)'),
  (9, 11, 'Information Systems Study Program Gathering', 8, NULL, 45, DATE_ADD(@today, INTERVAL 2 DAY), '15:00:00', '17:00:00', 'STUDENT', 'Default', NULL),
  (10, 22, 'Liberal Arts BBQ Night', 7, 'Organized by the Liberal Arts Student Association.', 90, DATE_ADD(@today, INTERVAL 7 DAY), '17:00:00', '21:00:00', 'ORGANIZATION', 'Standing', NULL),
  (11, 17, 'Junior Piano Recital', 17, NULL, 120, DATE_ADD(@today, INTERVAL 9 DAY), '18:30:00', '21:00:00', 'STUDENT', 'Theater', NULL),
  (12, 2, 'Web Programming Study Group', 4, 'Demo booking for QR check-in (starts about 20 minutes after this file is run).', 25, DATE(@ci_start), TIME(@ci_start), IF(TIME(@ci_start) > '21:59:00', '23:59:00', ADDTIME(TIME(@ci_start), '02:00:00')), 'STUDENT', 'Default', NULL),
  (13, 6, 'Competitive Programming Practice', 4, 'Demo booking for the GA verification queue (no check-in, already flagged).', 30, DATE(@flag_start), TIME(@flag_start), IF(TIME(@flag_start) > '21:59:00', '23:59:00', ADDTIME(TIME(@flag_start), '02:00:00')), 'STUDENT', 'Default', NULL),
  (14, 8, 'Basic Life Support (BLS) Training', 20, 'Organized by the Nursing Student Association.', 35, DATE_ADD(@today, INTERVAL 6 DAY), '09:00:00', '12:00:00', 'ORGANIZATION', 'Classroom', NULL),
  (15, 12, 'IS Christmas Committee Meeting', 4, NULL, 30, DATE_ADD(@today, INTERVAL 2 DAY), '13:00:00', '15:00:00', 'STUDENT', 'Default', NULL),
  (16, 4, 'Coding Bootcamp Session 1', 20, NULL, 45, DATE_ADD(@today, INTERVAL -3 DAY), '10:00:00', '12:00:00', 'ORGANIZATION', 'Classroom', NULL),
  (17, 13, 'Business Plan Competition Rehearsal', 4, NULL, 10, DATE_ADD(@today, INTERVAL -5 DAY), '13:00:00', '15:00:00', 'STUDENT', 'Default', NULL),
  (18, 14, 'Moot Court Practice', 4, NULL, 20, DATE_ADD(@today, INTERVAL -12 DAY), '10:00:00', '12:00:00', 'STUDENT', 'Default', NULL),
  (19, 5, 'Moot Court Practice (2)', 4, NULL, 20, DATE_ADD(@today, INTERVAL -4 DAY), '15:00:00', '17:00:00', 'STUDENT', 'Default', NULL),
  (20, 19, 'Student Life Coordination Meeting', 4, NULL, 12, DATE_ADD(@today, INTERVAL -2 DAY), '10:00:00', '12:00:00', 'STAFF', 'Default', NULL),
  (21, 23, 'Visual Communication Design Student Art Exhibition', 4, NULL, 100, DATE_ADD(@today, INTERVAL -1 DAY), '08:00:00', '17:00:00', 'ORGANIZATION', 'Standing', NULL),
  (22, 9, 'Additional Fine Arts Practical Session', 4, NULL, 25, DATE_ADD(@today, INTERVAL 5 DAY), '09:00:00', '12:00:00', 'STUDENT', 'Default', NULL),
  (23, 24, 'Information Systems Christmas Bazaar', 4, 'Organized by the Information Systems Student Association.', 100, DATE_ADD(@today, INTERVAL 11 DAY), '10:00:00', '14:00:00', 'ORGANIZATION', 'Standing', NULL),
  (24, 7, 'Liberal Arts Reading Group', 4, NULL, 20, DATE_ADD(@today, INTERVAL -6 DAY), '13:00:00', '15:00:00', 'STUDENT', 'Default', NULL);

INSERT INTO booking_activities (request_id, event_activity_id) VALUES
  (1, 19),
  (1, 9),
  (2, 19),
  (2, 9),
  (3, 22),
  (3, 9),
  (4, 19),
  (5, 19),
  (6, 19),
  (7, 8),
  (7, 17),
  (7, 14),
  (8, 19),
  (9, 11),
  (9, 9),
  (10, 2),
  (10, 11),
  (11, 17),
  (12, 19),
  (13, 19),
  (14, 19),
  (15, 19),
  (16, 19),
  (17, 19),
  (18, 19),
  (19, 19),
  (20, 19),
  (21, 3),
  (22, 18),
  (23, 3),
  (23, 9),
  (24, 19);

INSERT INTO booking_equipment (request_id, equipment_item_id, quantity, usage_location) VALUES
  (1, 100, 4, NULL),
  (1, 11, 6, NULL),
  (1, 23, 6, NULL),
  (1, 10, 1, NULL),
  (1, 15, 10, NULL),
  (2, 7, 2, NULL),
  (2, 2, 2, NULL),
  (4, 16, 4, NULL),
  (6, 56, 2, NULL),
  (6, 55, 2, NULL),
  (6, 15, 8, NULL),
  (6, 96, 2, NULL),
  (7, 1, 12, NULL),
  (7, 20, 12, NULL),
  (7, 12, 120, NULL),
  (7, 74, 120, NULL),
  (7, 80, 120, NULL),
  (7, 27, 120, NULL),
  (7, 90, 120, NULL),
  (8, 6, 8, NULL),
  (9, 16, 2, NULL),
  (10, 2, 6, NULL),
  (10, 19, 4, NULL),
  (10, 6, 4, 'Lobby F (registration desk)'),
  (11, 46, 4, NULL),
  (21, 6, 6, NULL),
  (21, 9, 4, NULL),
  (23, 2, 8, NULL),
  (23, 4, 16, NULL);

INSERT INTO auditorium_requirements (request_id, catering_needed, musical_instruments, multimedia_needs, vip_guests) VALUES
  (1, 1, 0, 'LIVE_STREAMING', 1),
  (2, 0, 0, 'NONE', 0),
  (5, 0, 0, 'CAMERA_AND_CABLES', 0),
  (7, 1, 0, 'NONE', 0),
  (8, 0, 0, 'NONE', 0),
  (11, 0, 1, 'BROADCAST', 1);

INSERT INTO vendor_infos (request_id, vendor_company, pic_name, rules_confirmed, has_goods_in_out) VALUES
  (1, 'PT Sinar Multimedia Production', 'Budi Hartanto', 1, 1),
  (10, 'CV Dapur Nusantara Catering', 'Sari Wulandari', 1, 1);

-- ---------------------------------------------------------------- CheckIn & ClassroomVerification
INSERT INTO check_ins (request_id, check_in_time) VALUES
  (16, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '09:55:00'));

INSERT INTO classroom_verifications (request_id, flagged_at, verified_at, verified_by, result, note) VALUES
  (13, DATE_ADD(@flag_start, INTERVAL 30 MINUTE), NULL, NULL, NULL, NULL),
  (17, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '13:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '13:45:00'), 5, 'EMPTY', 'Classroom empty on site'),
  (19, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '15:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '15:50:00'), 2, 'EMPTY', 'Classroom empty on site'),
  (24, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '13:30:00'), TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '13:40:00'), 5, 'IN_USE', 'Room in use; the Requester forgot to check in. No penalty.');

-- ---------------------------------------------------------------- BannerRequest
INSERT INTO banner_requests (request_id, title, banner_type_id, banner_location_id, start_date, end_date) VALUES
  (25, 'Open Recruitment: IS Christmas Committee', 2, 6, DATE_ADD(@today, INTERVAL 2 DAY), DATE_ADD(@today, INTERVAL 9 DAY)),
  (26, 'Hospitality Night: Table Manner Class', 2, 2, DATE_ADD(@today, INTERVAL 5 DAY), DATE_ADD(@today, INTERVAL 8 DAY)),
  (27, 'UPH Career Fair 2026', 1, 1, DATE_ADD(@today, INTERVAL 12 DAY), DATE_ADD(@today, INTERVAL 20 DAY)),
  (28, 'Junior Piano Recital', 3, 8, DATE_ADD(@today, INTERVAL 1 DAY), DATE_ADD(@today, INTERVAL 9 DAY)),
  (29, 'UPH Open House', 4, 9, DATE_ADD(@today, INTERVAL -3 DAY), DATE_ADD(@today, INTERVAL 4 DAY)),
  (30, 'Programming Club Hackathon', 2, 5, DATE_ADD(@today, INTERVAL 3 DAY), DATE_ADD(@today, INTERVAL 6 DAY)),
  (31, 'Liberal Arts BBQ Night', 2, 7, DATE_ADD(@today, INTERVAL 2 DAY), DATE_ADD(@today, INTERVAL 7 DAY)),
  (32, 'VCD Student Art Exhibition', 1, 1, DATE_ADD(@today, INTERVAL -6 DAY), DATE_ADD(@today, INTERVAL -1 DAY));

-- ---------------------------------------------------------------- Document (file contoh di storage/demo/)
INSERT INTO documents (request_id, document_type, file_name, file_format, file_size, uploaded_at) VALUES
  (1, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00')),
  (1, 'WORK_PERMIT_FORM', 'demo/sample_work_permit_form.pdf', 'pdf', 78462, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00')),
  (1, 'JSA', 'demo/sample_jsa.pdf', 'pdf', 78796, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00')),
  (1, 'WORKER_ID', 'demo/sample_worker_id.png', 'png', 35094, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00')),
  (1, 'WORKER_ID', 'demo/sample_worker_id.png', 'png', 35094, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00')),
  (1, 'GOODS_IN_OUT_FORM', 'demo/sample_goods_in_out_form.pdf', 'pdf', 83056, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00')),
  (2, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '20:30:00')),
  (3, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '08:45:00')),
  (4, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '14:10:00')),
  (5, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '11:00:00')),
  (6, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '09:30:00')),
  (7, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '13:00:00')),
  (8, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '16:20:00')),
  (9, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '19:00:00')),
  (10, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (10, 'WORK_PERMIT_FORM', 'demo/sample_work_permit_form.pdf', 'pdf', 78462, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (10, 'JSA', 'demo/sample_jsa.pdf', 'pdf', 78796, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (10, 'WORKER_ID', 'demo/sample_worker_id.png', 'png', 35094, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (10, 'WORKER_ID', 'demo/sample_worker_id.png', 'png', 35094, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (10, 'WORKER_ID', 'demo/sample_worker_id.png', 'png', 35094, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (10, 'GOODS_IN_OUT_FORM', 'demo/sample_goods_in_out_form.pdf', 'pdf', 83056, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00')),
  (11, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '10:00:00')),
  (12, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '21:00:00')),
  (13, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '09:00:00')),
  (14, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '13:30:00')),
  (15, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '18:00:00')),
  (16, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '10:00:00')),
  (17, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -11 DAY), '16:00:00')),
  (18, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -20 DAY), '09:00:00')),
  (19, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '09:00:00')),
  (20, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '08:30:00')),
  (21, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '13:00:00')),
  (22, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '10:00:00')),
  (23, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '21:15:00')),
  (24, 'ROOM_PERMISSION_FORM', 'demo/sample_room_permission_form.pdf', 'pdf', 84239, TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '11:00:00')),
  (25, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '22:00:00')),
  (25, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '22:00:00')),
  (26, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '09:00:00')),
  (26, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '09:00:00')),
  (27, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:00:00')),
  (27, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:00:00')),
  (28, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '10:00:00')),
  (28, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '10:00:00')),
  (29, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '10:00:00')),
  (29, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '10:00:00')),
  (30, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '16:00:00')),
  (30, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '16:00:00')),
  (31, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '12:00:00')),
  (31, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '12:00:00')),
  (32, 'BANNER_ARTWORK', 'demo/sample_banner_artwork.png', 'png', 27990, TIMESTAMP(DATE_ADD(@today, INTERVAL -14 DAY), '10:00:00')),
  (32, 'BANNER_APPROVAL_LETTER', 'demo/sample_banner_approval_letter.pdf', 'pdf', 83773, TIMESTAMP(DATE_ADD(@today, INTERVAL -14 DAY), '10:00:00'));

-- ---------------------------------------------------------------- StatusHistory (actor, time, reason)
INSERT INTO status_histories (request_id, from_status, to_status, changed_by, changed_at, reason) VALUES
  (1, NULL, 'PENDING', 109, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:15:00'), 'Request submitted'),
  (2, NULL, 'PENDING', 102, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '20:30:00'), 'Request submitted'),
  (3, NULL, 'PENDING', 1, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '08:45:00'), 'Request submitted'),
  (4, NULL, 'PENDING', 101, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '14:10:00'), 'Request submitted'),
  (5, NULL, 'PENDING', 106, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '11:00:00'), 'Request submitted'),
  (6, NULL, 'PENDING', 111, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '09:30:00'), 'Request submitted'),
  (7, NULL, 'PENDING', 107, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '13:00:00'), 'Request submitted'),
  (7, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '10:00:00'), 'Approved by GA Staff'),
  (8, NULL, 'PENDING', 104, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '16:20:00'), 'Request submitted'),
  (9, NULL, 'PENDING', 4, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '19:00:00'), 'Request submitted'),
  (9, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '09:15:00'), 'Approved by GA Staff'),
  (10, NULL, 'PENDING', 112, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '15:00:00'), 'Request submitted'),
  (10, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '11:00:00'), 'Approved by GA Staff'),
  (11, NULL, 'PENDING', 105, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '10:00:00'), 'Request submitted'),
  (11, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '14:00:00'), 'Approved by GA Staff'),
  (12, NULL, 'PENDING', 4, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '21:00:00'), 'Request submitted'),
  (12, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '10:30:00'), 'Approved by GA Staff'),
  (13, NULL, 'PENDING', 101, TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '09:00:00'), 'Request submitted'),
  (13, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '10:00:00'), 'Approved by GA Staff'),
  (14, NULL, 'PENDING', 108, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '13:30:00'), 'Request submitted'),
  (14, 'PENDING', 'REJECTED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '15:00:00'), 'The Room Permission Form has not been signed by the Faculty Admin. Please resubmit with a complete form.'),
  (15, NULL, 'PENDING', 1, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '18:00:00'), 'Request submitted'),
  (15, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '09:00:00'), 'Approved by GA Staff'),
  (15, 'APPROVED', 'CANCELLED', 1, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '19:00:00'), 'Cancelled by the Requester at H-1 or earlier (no penalty): meeting moved online'),
  (16, NULL, 'PENDING', 101, TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '10:00:00'), 'Request submitted'),
  (16, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -7 DAY), '09:00:00'), 'Approved by GA Staff'),
  (17, NULL, 'PENDING', 102, TIMESTAMP(DATE_ADD(@today, INTERVAL -11 DAY), '16:00:00'), 'Request submitted'),
  (17, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '10:00:00'), 'Approved by GA Staff'),
  (17, 'APPROVED', 'RELEASED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '13:45:00'), 'Released: classroom empty during GA verification (no-show confirmed)'),
  (18, NULL, 'PENDING', 103, TIMESTAMP(DATE_ADD(@today, INTERVAL -20 DAY), '09:00:00'), 'Request submitted'),
  (18, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -17 DAY), '11:00:00'), 'Approved by GA Staff'),
  (18, 'APPROVED', 'CANCELLED', 103, TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '07:30:00'), 'D-Day cancellation confirmed by the Requester (recorded as a violation)'),
  (19, NULL, 'PENDING', 103, TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '09:00:00'), 'Request submitted'),
  (19, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '13:00:00'), 'Approved by GA Staff'),
  (19, 'APPROVED', 'RELEASED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '15:50:00'), 'Released: classroom empty during GA verification (no-show confirmed)'),
  (20, NULL, 'PENDING', 110, TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '08:30:00'), 'Request submitted'),
  (20, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '09:00:00'), 'Approved by GA Staff'),
  (21, NULL, 'PENDING', 104, TIMESTAMP(DATE_ADD(@today, INTERVAL -9 DAY), '13:00:00'), 'Request submitted'),
  (21, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '10:00:00'), 'Approved by GA Staff'),
  (22, NULL, 'PENDING', 104, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '10:00:00'), 'Request submitted'),
  (23, NULL, 'PENDING', 4, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '21:15:00'), 'Request submitted'),
  (24, NULL, 'PENDING', 112, TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '11:00:00'), 'Request submitted'),
  (24, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '09:30:00'), 'Approved by GA Staff'),
  (25, NULL, 'PENDING', 4, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '22:00:00'), 'Request submitted'),
  (26, NULL, 'PENDING', 107, TIMESTAMP(DATE_ADD(@today, INTERVAL -1 DAY), '09:00:00'), 'Request submitted'),
  (27, NULL, 'PENDING', 110, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '10:00:00'), 'Request submitted'),
  (28, NULL, 'PENDING', 105, TIMESTAMP(DATE_ADD(@today, INTERVAL -6 DAY), '10:00:00'), 'Request submitted'),
  (28, 'PENDING', 'APPROVED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '09:00:00'), 'Approved by GA Staff'),
  (29, NULL, 'PENDING', 111, TIMESTAMP(DATE_ADD(@today, INTERVAL -10 DAY), '10:00:00'), 'Request submitted'),
  (29, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -8 DAY), '13:00:00'), 'Approved by GA Staff'),
  (30, NULL, 'PENDING', 101, TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '16:00:00'), 'Request submitted'),
  (30, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -3 DAY), '10:00:00'), 'Approved by GA Staff'),
  (31, NULL, 'PENDING', 112, TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '12:00:00'), 'Request submitted'),
  (31, 'PENDING', 'REJECTED', 5, TIMESTAMP(DATE_ADD(@today, INTERVAL -2 DAY), '11:00:00'), 'The location In Front of Grand Chapel is fully booked on those dates. Please choose Lobby C2 or Lobby F.'),
  (32, NULL, 'PENDING', 104, TIMESTAMP(DATE_ADD(@today, INTERVAL -14 DAY), '10:00:00'), 'Request submitted'),
  (32, 'PENDING', 'APPROVED', 2, TIMESTAMP(DATE_ADD(@today, INTERVAL -11 DAY), '09:00:00'), 'Approved by GA Staff');

-- ---------------------------------------------------------------- Violation & Blacklist (FR-20)
-- Nadia (102): 1x no-show                                -> sequence 1, WARNING
-- Rafael (103): D-Day cancellation (1) + no-show (2)     -> sequence 2, BLACKLIST s.d. akhir semester
INSERT INTO violations (id, user_id, request_id, violation_type, confirmed_at, sequence_no, outcome) VALUES
  (1, 102, 17, 'NO_SHOW',            TIMESTAMP(DATE_ADD(@today, INTERVAL -5 DAY), '13:45:00'),  1, 'WARNING'),
  (2, 103, 18, 'D_DAY_CANCELLATION', TIMESTAMP(DATE_ADD(@today, INTERVAL -12 DAY), '07:30:00'), 1, 'WARNING'),
  (3, 103, 19, 'NO_SHOW',            TIMESTAMP(DATE_ADD(@today, INTERVAL -4 DAY), '15:50:00'),  2, 'BLACKLIST');

INSERT INTO blacklists (user_id, violation_id, semester_config_id, start_date, end_date) VALUES
  (103, 3, @sem_id, DATE_ADD(@today, INTERVAL -4 DAY), @sem_end);

-- notifications sengaja DIBIARKAN KOSONG (diisi otomatis oleh aplikasi saat email dikirim).
