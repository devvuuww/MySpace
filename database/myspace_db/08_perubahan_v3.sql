-- =====================================================================
-- 08_perubahan_v3.sql
-- Master data corrections and schema updates (v3)
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- a) rooms matched by code: name, capacity, description, facility_rules (Excel "Room Rules"), status
UPDATE rooms SET name = 'B112 - PELITA HALL', capacity = 120, description = 'A large multi-purpose hall used for seminars, workshops, and other major events', facility_rules = 'Usage requires approval from the Rectorate or the person in charge of Building B at least 3 days before the event.', status = 'AVAILABLE' WHERE code = 'B112';
UPDATE rooms SET name = 'B139', capacity = 40, description = 'A standard lecture room equipped with a projector and whiteboard', facility_rules = 'Food and beverages are not allowed inside the classroom.', status = 'AVAILABLE' WHERE code = 'B139';
UPDATE rooms SET name = 'B210A - THEORY CLASSROOM', capacity = 50, description = 'A lecture room designed for general lectures', facility_rules = 'Students must dress appropriately and maintain order.', status = 'AVAILABLE' WHERE code = 'B210A';
UPDATE rooms SET name = 'B210B - THEORY CLASSROOM', capacity = 50, description = 'A lecture room designed for general lectures', facility_rules = 'Students must dress appropriately and maintain order.', status = 'AVAILABLE' WHERE code = 'B210B';
UPDATE rooms SET name = 'B210C - THEORY CLASSROOM', capacity = 50, description = 'A lecture room designed for general lectures', facility_rules = 'Students must dress appropriately and maintain order.', status = 'AVAILABLE' WHERE code = 'B210C';
UPDATE rooms SET name = 'B210D - THEORY CLASSROOM', capacity = 50, description = 'A lecture room designed for general lectures', facility_rules = 'Students must dress appropriately and maintain order.', status = 'AVAILABLE' WHERE code = 'B210D';
UPDATE rooms SET name = 'B210E - THEORY CLASSROOM', capacity = 50, description = 'A lecture room designed for general lectures', facility_rules = 'Students must dress appropriately and maintain order.', status = 'AVAILABLE' WHERE code = 'B210E';
UPDATE rooms SET name = 'B256 - THEORY CLASSROOM', capacity = 40, description = 'A standard lecture room', facility_rules = 'Moving tables and chairs without permission is prohibited.', status = 'AVAILABLE' WHERE code = 'B256';
UPDATE rooms SET name = 'B301 - FINE ARTS LAB', capacity = 30, description = 'A specialized fine arts laboratory equipped with drawing tables and art supplies', facility_rules = 'Restricted to School of Design (SoD) students or those with permission from a supervising lecturer.', status = 'AVAILABLE' WHERE code = 'B301';
UPDATE rooms SET name = 'B309 - THEORY CLASSROOM', capacity = 45, description = 'A medium-sized lecture room', facility_rules = 'Keep the room clean and turn off the air conditioning and projector after use.', status = 'AVAILABLE' WHERE code = 'B309';
UPDATE rooms SET name = 'B325 - THEORY CLASSROOM', capacity = 45, description = 'A medium-sized lecture room', facility_rules = 'Keep the room clean and turn off the air conditioning and projector after use.', status = 'AVAILABLE' WHERE code = 'B325';
UPDATE rooms SET name = 'B328 - THEORY CLASSROOM', capacity = 45, description = 'A medium-sized lecture room', facility_rules = 'Keep the room clean and turn off the air conditioning and projector after use.', status = 'AVAILABLE' WHERE code = 'B328';
UPDATE rooms SET name = 'B332 - THEORY CLASSROOM', capacity = 40, description = 'A standard lecture room', facility_rules = 'Damaging classroom facilities is prohibited.', status = 'AVAILABLE' WHERE code = 'B332';
UPDATE rooms SET name = 'B333A - THEORY CLASSROOM', capacity = 40, description = 'A standard lecture room', facility_rules = 'Damaging classroom facilities is prohibited.', status = 'AVAILABLE' WHERE code = 'B333A';
UPDATE rooms SET name = 'MYC MPR - MYC MPR', capacity = 200, description = 'A multi-purpose room in the MYC Building for student activities and internal meetings', facility_rules = 'Reserved for UPH academic community members only; booking through the reservation system is required.', status = 'AVAILABLE' WHERE code = 'MYC-MPR';
UPDATE rooms SET name = 'GC61 - GRAND CHAPEL 6TH FLOOR', capacity = 2000, description = 'A large main auditorium used for Chapel services, graduation ceremonies, and music concerts', facility_rules = 'Large-scale events require approval from the designated committee and Facilities Management.', status = 'AVAILABLE' WHERE code = 'GC61';
UPDATE rooms SET name = 'D501 - CONCERT HALL', capacity = 150, description = 'A concert hall with specialized acoustics for musical performances', facility_rules = 'Priority is given to the Conservatory of Music (CoM); sharp objects and liquids that may damage the wooden floor are prohibited.', status = 'AVAILABLE' WHERE code = 'D501';
UPDATE rooms SET name = 'D502 - SEMINAR HALL', capacity = 80, description = 'A seminar hall for academic presentations and thesis defenses', facility_rules = 'Reservations must be made at least 1 week in advance.', status = 'AVAILABLE' WHERE code = 'D502';
UPDATE rooms SET name = 'D503 - BREAKOUT ROOM', capacity = 15, description = 'A small room for group discussions or private meetings', facility_rules = 'Usage is limited to a maximum of 2 hours per booking session.', status = 'AVAILABLE' WHERE code = 'D503';
UPDATE rooms SET name = 'HP201 - HOPE 2', capacity = 100, description = 'A medium-sized meeting room in the HOPE Building', facility_rules = 'Reserved exclusively for formal university or faculty events.', status = 'AVAILABLE' WHERE code = 'HP201';
UPDATE rooms SET name = 'HP401 - HOPE 4', capacity = 100, description = 'A medium-sized meeting room in the HOPE Building', facility_rules = 'Reserved exclusively for formal university or faculty events.', status = 'AVAILABLE' WHERE code = 'HP401';
UPDATE rooms SET name = 'UPH Garden', capacity = 100, description = 'A green open space in the center of campus for recreation and outdoor events', facility_rules = 'Littering and damaging plants are prohibited.', status = 'AVAILABLE' WHERE code = 'UPH-GARDEN';
UPDATE rooms SET name = 'LOBBY B - Lobby B', capacity = 100, description = 'The main lobby area of Building B, used for exhibitions and waiting areas', facility_rules = 'The main evacuation route must remain unobstructed at all times.', status = 'AVAILABLE' WHERE code = 'LOBBY-B';
UPDATE rooms SET name = 'LOBBY D - Lobby D', capacity = 100, description = 'The lobby area of Building D, used for guest reception and artwork displays', facility_rules = 'Maintain a quiet environment to avoid disturbing the nearby concert hall.', status = 'AVAILABLE' WHERE code = 'LOBBY-D';
UPDATE rooms SET name = 'LOBBY F - Lobby F', capacity = 100, description = 'The lobby area of Building F', facility_rules = 'Keep public areas clean.', status = 'AVAILABLE' WHERE code = 'LOBBY-F';
UPDATE rooms SET name = 'B352 - Computer Laboratory', capacity = 50, description = 'A computer laboratory in Building B', facility_rules = 'Eating and drinking are prohibited inside the computer laboratory.', status = 'UNDER_RENOVATION' WHERE code = 'B352';

-- b) HP401 category_id = room_categories where code 'MEETING_ROOM'. D502 category_id = room_categories where code 'AUDITORIUM'.
UPDATE rooms SET category_id = (SELECT id FROM room_categories WHERE code = 'MEETING_ROOM') WHERE code = 'HP401';
UPDATE rooms SET category_id = (SELECT id FROM room_categories WHERE code = 'AUDITORIUM') WHERE code = 'D502';

-- c) lead_time_days: D502 = 7, B112 = 3.
UPDATE rooms SET lead_time_days = 7 WHERE code = 'D502';
UPDATE rooms SET lead_time_days = 3 WHERE code = 'B112';

-- d) ALTER TABLE banner_requests ADD COLUMN banner_size VARCHAR(50) NULL AFTER banner_location_id;
ALTER TABLE banner_requests ADD COLUMN banner_size VARCHAR(50) NULL AFTER banner_location_id;

-- e) ALTER TABLE documents MODIFY document_type: keep the existing values from 01_schema.sql exactly, and add 'EVENT_LAYOUT' and 'EVENT_RUNDOWN' at the end. NOT NULL.
ALTER TABLE documents MODIFY document_type ENUM('ROOM_PERMISSION_FORM','WORK_PERMIT_FORM','JSA','WORKER_ID','GOODS_IN_OUT_FORM','BANNER_ARTWORK','BANNER_APPROVAL_LETTER','EVENT_LAYOUT','EVENT_RUNDOWN') NOT NULL;

-- f) CREATE TABLE setup_responses
CREATE TABLE setup_responses (
  request_id INT UNSIGNED NOT NULL PRIMARY KEY,
  proposed_room_setup VARCHAR(40) NOT NULL,
  proposed_note VARCHAR(255) NULL,
  proposed_by INT UNSIGNED NULL,
  proposed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  response ENUM('PENDING','AGREED','DISAGREED') NOT NULL DEFAULT 'PENDING',
  response_note VARCHAR(255) NULL,
  responded_at DATETIME NULL,
  CONSTRAINT fk_setup_resp_booking FOREIGN KEY (request_id) REFERENCES room_bookings(request_id) ON DELETE CASCADE,
  CONSTRAINT fk_setup_resp_by FOREIGN KEY (proposed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- g) Reference numbers
UPDATE requests SET reference_no = CONCAT('MS-', DATE_FORMAT(submitted_at,'%y%m'), '-', LPAD(id,4,'0'));

-- h) UPDATE users SET faculty_unit_id = 1 WHERE email = 'teukuahmaddeva@gmail.com';
UPDATE users SET faculty_unit_id = 1 WHERE email = 'teukuahmaddeva@gmail.com';
