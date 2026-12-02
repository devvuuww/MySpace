-- =====================================================================
-- 02_seed_master_asli.sql  (versi 2)
-- DATA ASLI: Excel "Current Database Space Booking UPH - Group 1" (versi bahasa Inggris)
--            + konstanta enumerasi Class Diagram (kolom code) + semester + libur nasional
--            (SKB 3 Menteri) + template form + akun tim.
-- Jalankan setelah 01_schema.sql.
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE banner_type_locations; TRUNCATE TABLE banner_locations; TRUNCATE TABLE banner_types;
TRUNCATE TABLE equipment_items; TRUNCATE TABLE rooms; TRUNCATE TABLE room_categories;
TRUNCATE TABLE event_activities; TRUNCATE TABLE event_types; TRUNCATE TABLE faculty_units;
TRUNCATE TABLE semester_configs; TRUNCATE TABLE holidays; TRUNCATE TABLE form_templates;
DELETE FROM users WHERE id <= 5;
SET FOREIGN_KEY_CHECKS = 1;

-- Â«enumerationÂ» FacultyUnit (sheet: Faculties and Units)
INSERT INTO faculty_units (id, code, name) VALUES
  (1, 'AI_ROBOTICS_FAIR', 'Faculty of Artificial Intelligence and Robotics (FAIR)'),
  (2, 'ECONOMICS_AND_BUSINESS', 'Faculty of Economics and Business'),
  (3, 'EDUCATION', 'Faculty of Education'),
  (4, 'HOSPITALITY_AND_TOURISM', 'Faculty of Hospitality and Tourism'),
  (5, 'LAW', 'Faculty of Law'),
  (6, 'LIBERAL_ARTS', 'Faculty of Liberal Arts'),
  (7, 'MEDICINE', 'Faculty of Medicine'),
  (8, 'NURSING', 'Faculty of Nursing'),
  (9, 'PSYCHOLOGY', 'Faculty of Psychology'),
  (10, 'SCIENCE_TECHNOLOGY_FAST', 'Faculty of Science and Technology (FaST)'),
  (11, 'SOCIAL_AND_POLITICAL_SCIENCES', 'Faculty of Social and Political Sciences'),
  (12, 'SCHOOL_OF_DESIGN', 'School of Design'),
  (13, 'CONSERVATORY_OF_MUSIC', 'Conservatory of Music'),
  (14, 'ALLIED_HEALTH_SCIENCES', 'Faculty of Allied Health Sciences'),
  (15, 'GRADUATE_SCHOOL_OF_EDUCATION', 'Graduate School of Education'),
  (16, 'EXECUTIVE_EDUCATION_CENTER', 'Executive Education Center'),
  (17, 'RECTORATE', 'Rectorate'),
  (18, 'ACADEMIC_ADMINISTRATION_REGISTRY', 'Academic Administration Directorate (Registry)'),
  (19, 'FINANCE', 'Finance'),
  (20, 'GENERAL_AFFAIRS_AND_FACILITIES', 'General Affairs and Facilities'),
  (21, 'GLOBAL_PARTNERSHIPS_INTL_OFFICE', 'Global Partnerships and International Office'),
  (22, 'HUMAN_RESOURCES_DIRECTORATE', 'Human Resources Directorate'),
  (23, 'INFORMATION_TECHNOLOGY_DIRECTORATE', 'Information Technology Directorate'),
  (24, 'MARKETING_AND_ADMISSIONS', 'Marketing and Admissions'),
  (25, 'STUDENT_LIFE', 'Student Life'),
  (26, 'UNIVERSITY_SPIRITUAL_FORMATION', 'University Spiritual Formation'),
  (27, 'LIBRARY', 'Library'),
  (28, 'RESEARCH_COMMUNITY_SERVICE_INSTITUTE', 'Institute for Research and Community Service'),
  (29, 'TEACHING_LEARNING_CENTER', 'Center for Teaching and Learning'),
  (30, 'DISABILITY_SERVICES_UNIT', 'Disability Services and Studies Unit'),
  (31, 'PROFESSIONAL_CERTIFICATION_INSTITUTE', 'UPH Professional Certification Institute');

-- Â«enumerationÂ» EventType (sheet: Event Types)
INSERT INTO event_types (id, code, name) VALUES
  (1, 'BASKETBALL_PRACTICE', 'Basketball Practice'),
  (2, 'BASKETBALL_SCRIMMAGE', 'Basketball Scrimmage'),
  (3, 'BASKETBALL_TOURNAMENT', 'Basketball Tournament'),
  (4, 'EVENT', 'Event'),
  (5, 'EXAMINATION', 'Examination'),
  (6, 'FRIDAY_NIGHT', 'Friday Night'),
  (7, 'GATHERING_MONTHLY_EVENT', 'Gathering â€“ Monthly Event'),
  (8, 'GATHERING_STUDY_PROGRAM', 'Gathering â€“ Study Program Gathering'),
  (9, 'GATHERING_STUDENT_FELLOWSHIP', 'Gathering â€“ Student Fellowship'),
  (10, 'CCK_ACTIVITIES', 'CCK Activities'),
  (11, 'EXTERNAL_ACTIVITIES', 'External Activities'),
  (12, 'GSRI_ACTIVITIES', 'GSRI Activities'),
  (13, 'KPC_ACTIVITIES', 'KPC Activities'),
  (14, 'PUBLIC_LECTURE', 'Public Lecture'),
  (15, 'MOU', 'Memorandum of Understanding (MoU)'),
  (16, 'PSYCHOLOGY_LAB_USAGE', 'Psychology Laboratory Usage'),
  (17, 'RECITAL_CONCERT', 'Recital / Concert'),
  (18, 'SEMINAR_TALK_SHOW_INTERNAL', 'Seminar / Talk Show â€“ Internal'),
  (19, 'DOCTORAL_DEFENSE', 'Doctoral Defense'),
  (20, 'INTERNAL_TRAINING', 'Internal Training'),
  (21, 'GRADUATION_CEREMONY_UPH_FEST', 'Graduation / Inauguration / Doctor''s Oath / UPH Fest');

-- Â«enumerationÂ» EventActivity (sheet: Event Activities)
INSERT INTO event_activities (id, code, name) VALUES
  (1, 'ASSESSMENT', 'Assessment'),
  (2, 'BARBECUE', 'Barbecue (BBQ)'),
  (3, 'BAZAAR', 'Bazaar'),
  (4, 'CAMPFIRE', 'Campfire'),
  (5, 'COUNSELING', 'Counseling'),
  (6, 'EAGLES_BASKETBALL_PRACTICE', 'Eagles Basketball Practice'),
  (7, 'EAGLES_CLUB', 'Eagles Club'),
  (8, 'BOXED_MEALS_BUFFET', 'Eating Boxed Meals / Buffet'),
  (9, 'EATING_SNACKS', 'Eating Snacks'),
  (10, 'DATA_COLLECTION', 'Data Collection'),
  (11, 'GAMES', 'Games'),
  (12, 'INTERVIEW', 'Interview'),
  (13, 'ISL', 'ISL'),
  (14, 'LAYOUT_ARRANGEMENT', 'Layout Arrangement'),
  (15, 'OVERNIGHT_STAY', 'Overnight Stay'),
  (16, 'COMMUNITY_SERVICE', 'Pengabdian Kepada Masyarakat / Community Service'),
  (17, 'PERFORMANCE', 'Performance'),
  (18, 'PRACTICAL_SESSION', 'Practical Session'),
  (19, 'PRESENTATION', 'Presentation'),
  (20, 'RESEARCH', 'Research'),
  (21, 'VIDEO_SHOOTING_PHOTOSHOOT', 'Video Shooting / Photoshoot'),
  (22, 'WORSHIP_SERVICE', 'Worship Service');

-- Â«enumerationÂ» RoomCategory (sheet: Room Categories)
-- Auditorium H-5, lainnya H-3. QR check-in: classroom-type (UC-07 A-2).
INSERT INTO room_categories (id, code, name, default_lead_days, is_auditorium, requires_checkin) VALUES
  (1, 'AUDITORIUM', 'Auditorium', 5, 1, 0),
  (2, 'CLASSROOM', 'Classroom', 3, 0, 1),
  (3, 'COMPUTER_LABORATORY', 'Computer Laboratory', 3, 0, 1),
  (4, 'HOTEL', 'Hotel', 3, 0, 0),
  (5, 'LOBBY', 'Lobby', 3, 0, 0),
  (6, 'MEETING_ROOM', 'Meeting Room', 3, 0, 0),
  (7, 'OUTDOOR_AREA', 'Outdoor Area', 3, 0, 0),
  (8, 'PRACTICAL_CLASSROOM', 'Practical Classroom', 3, 0, 1),
  (9, 'SPORTS_AREA', 'Sports Area', 3, 0, 0),
  (10, 'STUDIO_CLASSROOM', 'Studio Classroom', 3, 0, 1),
  (11, 'WORKING_SPACE', 'Working Space', 3, 0, 0),
  (12, 'LABORATORY', 'Laboratory', 3, 0, 1);

-- Â«enumerationÂ» BannerType & BannerLocation (sheet: Banner Types & Locations)
INSERT INTO banner_types (id, code, name) VALUES
  (1, 'GIANT_BANNER', 'Giant Banner'),
  (2, 'X_BANNER', 'X Banner'),
  (3, 'LAMP_BANNER', 'Lamp Banner'),
  (4, 'BANNER_GATE_2', 'Banner Gate 2');

INSERT INTO banner_locations (id, code, name) VALUES
  (1, 'BUILDING_B', 'Building B'),
  (2, 'LOBBY_B_EVEN', 'Lobby B (Even)'),
  (3, 'LOBBY_B_ODD', 'Lobby B (Odd)'),
  (4, 'LOBBY_C2', 'Lobby C2'),
  (5, 'LOBBY_D', 'Lobby D'),
  (6, 'LOBBY_F', 'Lobby F'),
  (7, 'FRONT_OF_GRAND_CHAPEL', 'In Front of Grand Chapel'),
  (8, 'GARDEN', 'Garden'),
  (9, 'GATE_2', 'Gate 2');

INSERT INTO banner_type_locations (banner_type_id, banner_location_id) VALUES
  (1, 1),
  (2, 2),
  (2, 3),
  (2, 4),
  (2, 5),
  (2, 6),
  (2, 7),
  (3, 8),
  (4, 9);

-- Room (sheet: Rooms). Kolom ASLI: nama, kapasitas, gedung, deskripsi, room rules, status.
-- Kategori dipetakan tim. Foto -> 06, dimensi/jam operasional/aset tetap/layout/QR (dummy) -> 03.
INSERT INTO rooms (id, code, name, building, category_id, capacity, description, facility_rules, lead_time_days, status) VALUES
  (1, 'B112', 'Pelita Hall', 'Building B', 1, 120, 'A large multi-purpose hall used for seminars, workshops, and other major events', 'Usage requires approval from the Rectorate or the person in charge of Building B at least 5 days before the event.', 5, 'AVAILABLE'),
  (2, 'B139', 'Classroom B139', 'Building B', 2, 40, 'A standard lecture room equipped with a projector and whiteboard', 'Food and beverages are not allowed inside the classroom.', 3, 'AVAILABLE'),
  (3, 'B210A', 'Theory Classroom B210A', 'Building B', 2, 50, 'A lecture room designed for general lectures', 'Students must dress appropriately and maintain order.', 3, 'AVAILABLE'),
  (4, 'B210B', 'Theory Classroom B210B', 'Building B', 2, 50, 'A lecture room designed for general lectures', 'Students must dress appropriately and maintain order.', 3, 'AVAILABLE'),
  (5, 'B210C', 'Theory Classroom B210C', 'Building B', 2, 50, 'A lecture room designed for general lectures', 'Students must dress appropriately and maintain order.', 3, 'AVAILABLE'),
  (6, 'B210D', 'Theory Classroom B210D', 'Building B', 2, 50, 'A lecture room designed for general lectures', 'Students must dress appropriately and maintain order.', 3, 'AVAILABLE'),
  (7, 'B210E', 'Theory Classroom B210E', 'Building B', 2, 50, 'A lecture room designed for general lectures', 'Students must dress appropriately and maintain order.', 3, 'AVAILABLE'),
  (8, 'B256', 'Theory Classroom B256', 'Building B', 2, 40, 'A standard lecture room', 'Moving tables and chairs without permission is prohibited.', 3, 'AVAILABLE'),
  (9, 'B301', 'Fine Arts Lab', 'Building B', 12, 30, 'A specialized fine arts laboratory equipped with drawing tables and art supplies', 'Restricted to School of Design (SoD) students or those with permission from a supervising lecturer.', 3, 'AVAILABLE'),
  (10, 'B309', 'Theory Classroom B309', 'Building B', 2, 45, 'A medium-sized lecture room', 'Keep the room clean and turn off the air conditioning and projector after use.', 3, 'AVAILABLE'),
  (11, 'B325', 'Theory Classroom B325', 'Building B', 2, 45, 'A medium-sized lecture room', 'Keep the room clean and turn off the air conditioning and projector after use.', 3, 'AVAILABLE'),
  (12, 'B328', 'Theory Classroom B328', 'Building B', 2, 45, 'A medium-sized lecture room', 'Keep the room clean and turn off the air conditioning and projector after use.', 3, 'AVAILABLE'),
  (13, 'B332', 'Theory Classroom B332', 'Building B', 2, 40, 'A standard lecture room', 'Damaging classroom facilities is prohibited.', 3, 'AVAILABLE'),
  (14, 'B333A', 'Theory Classroom B333A', 'Building B', 2, 40, 'A standard lecture room', 'Damaging classroom facilities is prohibited.', 3, 'AVAILABLE'),
  (15, 'MYC-MPR', 'MYC Multi-Purpose Room', 'Building C', 1, 200, 'A multi-purpose room in the MYC Building for student activities and internal meetings', 'Reserved for UPH academic community members only; booking through the reservation system is required.', 5, 'AVAILABLE'),
  (16, 'GC61', 'Grand Chapel 6th Floor', 'Building C', 1, 2000, 'A large main auditorium used for Chapel services, graduation ceremonies, and music concerts', 'Large-scale events require approval from the designated committee and Facilities Management.', 5, 'AVAILABLE'),
  (17, 'D501', 'Concert Hall', 'Building D', 1, 150, 'A concert hall with specialized acoustics for musical performances', 'Priority is given to the Conservatory of Music (CoM); sharp objects and liquids that may damage the wooden floor are prohibited.', 5, 'AVAILABLE'),
  (18, 'D502', 'Seminar Hall', 'Building D', 1, 80, 'A seminar hall for academic presentations and thesis defenses', 'Reservations must be made at least 1 week in advance.', 7, 'AVAILABLE'),
  (19, 'D503', 'Breakout Room', 'Building D', 6, 15, 'A small room for group discussions or private meetings', 'Usage is limited to a maximum of 2 hours per booking session.', 3, 'AVAILABLE'),
  (20, 'HP201', 'HOPE 2', 'HOPE Building', 6, 100, 'A medium-sized meeting room in the HOPE Building', 'Reserved exclusively for formal university or faculty events.', 3, 'AVAILABLE'),
  (21, 'HP401', 'HOPE 4', 'HOPE Building', 1, 100, 'A medium-sized meeting room in the HOPE Building', 'Reserved exclusively for formal university or faculty events.', 5, 'AVAILABLE'),
  (22, 'UPH-GARDEN', 'UPH Garden', 'Outdoor', 7, 100, 'A green open space in the center of campus for recreation and outdoor events', 'Littering and damaging plants are prohibited.', 3, 'AVAILABLE'),
  (23, 'LOBBY-B', 'Lobby B', 'Building B', 5, 100, 'The main lobby area of Building B, used for exhibitions and waiting areas', 'The main evacuation route must remain unobstructed at all times.', 3, 'AVAILABLE'),
  (24, 'LOBBY-D', 'Lobby D', 'Building D', 5, 100, 'The lobby area of Building D, used for guest reception and artwork displays', 'Maintain a quiet environment to avoid disturbing the nearby concert hall.', 3, 'AVAILABLE'),
  (25, 'LOBBY-F', 'Lobby F', 'Building F', 5, 100, 'The lobby area of Building F', 'Keep public areas clean.', 3, 'AVAILABLE'),
  (26, 'B352', 'Computer Laboratory B352', 'Building B', 3, 50, 'A computer laboratory in Building B', 'Eating and drinking are prohibited inside the computer laboratory.', 3, 'UNDER_RENOVATION');

-- EquipmentItem (sheet: Equipment). Nama & detail ASLI; kategori diturunkan dari nama.
-- Foto -> 05, total_stock (dummy) -> 03.
INSERT INTO equipment_items (id, standard_name, detail, category, total_stock) VALUES
  (1, 'Roundtable Putih Diameter 120-150 cm', 'White, Diameter: 120â€“150 cm', 'Furniture', 0),
  (2, 'Meja Plastik Putih', 'White, L: 150 cm, W: 75 cm, H: 74 cm', 'Furniture', 0),
  (3, 'Kursi Futura', NULL, 'Furniture', 0),
  (4, 'Kursi Sebel', 'Green, Plastic', 'Furniture', 0),
  (5, 'Heater 20 L', '20 L', 'Electronics & Multimedia', 0),
  (6, 'Partisi Kayu Hitam', 'Black', 'Furniture', 0),
  (7, 'Flip Chart', NULL, 'Signage & Display', 0),
  (8, 'Cermin 160x60', 'H: 160 cm, W: 60 cm', 'Furniture', 0),
  (9, 'Tiang Pembatas', 'H: 90 cm, Strap L: 19 cm', 'Furniture', 0),
  (10, 'Mini Garden', 'L: 5 m', 'Decoration', 0),
  (11, 'Meja Kayu', 'L: 180 cm, W: 60 cm', 'Furniture', 0),
  (12, 'Kursi Tiffany Putih', 'H: 90 cm, W: 50 cm', 'Furniture', 0),
  (13, 'Dispenser', 'Black', 'Electronics & Multimedia', 0),
  (14, 'Acrylic Scan', 'Clear / Transparent', 'Signage & Display', 0),
  (15, 'Papan Nama Table Segitiga Bening', 'H: 7 cm, L: 25 cm', 'Signage & Display', 0),
  (16, 'Kabel Extension Hitam Kotak', 'L: 3 m, Black, Square', 'Electronics & Multimedia', 0),
  (17, 'Kabel Extension Akreditasi Putih', 'L: 1.5 m, White', 'Electronics & Multimedia', 0),
  (18, 'Karpet Abu-Abu', 'W: 2 m', 'Furniture', 0),
  (19, 'Terpal Biru', NULL, 'Furniture', 0),
  (20, 'Taplak Roundtable Biru', 'L: 260 cm, W: 160 cm', 'Linen & Table Cloth', 0),
  (21, 'Taplak Meja Roundtable Biru', 'L: 160 cm, W: 160 cm', 'Linen & Table Cloth', 0),
  (22, 'Taplak Meja Logo UPH Biru', 'L: 3 m, W: 170 cm', 'Linen & Table Cloth', 0),
  (23, 'Taplak Meja Panjang Biru', 'L: 250 cm, W: 100 cm', 'Linen & Table Cloth', 0),
  (24, 'Placemat Hitam', '28 cm', 'Linen & Table Cloth', 0),
  (25, 'Placemat Panjang Hitam', '45 cm', 'Linen & Table Cloth', 0),
  (26, 'Placemat Coklat', '45 cm', 'Linen & Table Cloth', 0),
  (27, 'Napkin Putih 47cm', '47 cm', 'Linen & Table Cloth', 0),
  (28, 'Kain Merah', NULL, 'Linen & Table Cloth', 0),
  (29, 'Napkin Putih 60x60cm', 'L: 60 cm, W: 60 cm', 'Linen & Table Cloth', 0),
  (30, 'Napkin Merah 50cm', '50 cm', 'Linen & Table Cloth', 0),
  (31, 'Kain Putih', NULL, 'Linen & Table Cloth', 0),
  (32, 'Napkin Hijau', 'L: 55 cm, W: 55 cm', 'Linen & Table Cloth', 0),
  (33, 'Napkin Biru 50cm', '50 cm', 'Linen & Table Cloth', 0),
  (34, 'Placemat Panjang Merah', 'L: 40 cm, W: 30 cm', 'Linen & Table Cloth', 0),
  (35, 'Cover Kursi Putih', NULL, 'Linen & Table Cloth', 0),
  (36, 'Besek Bambu Anyaman', NULL, 'Decoration', 0),
  (37, 'Skirting Cream 275x75cm', 'L: 275 cm, W: 75 cm', 'Linen & Table Cloth', 0),
  (38, 'Skirting Cream 415x74cm', 'L: 415 cm, W: 74 cm', 'Linen & Table Cloth', 0),
  (39, 'Skirting putih', NULL, 'Linen & Table Cloth', 0),
  (40, 'Skirting Merah 530x73cm', 'L: 530 cm, W: 73 cm', 'Linen & Table Cloth', 0),
  (41, 'Taplak Putih Skirting 2m', '2 m', 'Linen & Table Cloth', 0),
  (42, 'Skirting Gold Glossy 485x74', 'L: 485 cm, W: 74 cm', 'Linen & Table Cloth', 0),
  (43, 'Tiang Signage Hitam 195cm', 'H: 195 cm', 'Signage & Display', 0),
  (44, 'Level Panggung Merah 120x80cm', 'L: 120 cm, W: 80 cm', 'Furniture', 0),
  (45, 'Karpet Hijau', NULL, 'Furniture', 0),
  (46, 'Stand Flower Hitam 120cm', 'H: 120 cm', 'Decoration', 0),
  (47, 'Teko Decanter Bening', NULL, 'Tableware', 0),
  (48, 'Taplak Skirting Cream 55x77 cm', 'L: 55 cm, W: 77 cm', 'Linen & Table Cloth', 0),
  (49, 'Kain Panjang Putih 8mx150cm', 'L: 8 m, W: 150 cm', 'Linen & Table Cloth', 0),
  (50, 'Taplak Meja Roundtable Gold 167cm', 'L: 167 cm, W: 167 cm', 'Linen & Table Cloth', 0),
  (51, 'Kain Tiang Tenda Cream', NULL, 'Linen & Table Cloth', 0),
  (52, 'Taplak Akreditasi Putih 205x150cm', 'L: 205 cm, W: 150 cm', 'Linen & Table Cloth', 0),
  (53, 'Skirting Putih 525x72cm', 'L: 525 cm, W: 72 cm', 'Linen & Table Cloth', 0),
  (54, 'Taplak Meja Panjang Merah 167cm', 'L: 167 cm, W: 167 cm', 'Linen & Table Cloth', 0),
  (55, 'Center Piece Batik 177x30cm', 'L: 177 cm, W: 30 cm', 'Decoration', 0),
  (56, 'Taplak Logo (MOU) Dongker 177x167cm', 'L: 177 cm, W: 167 cm', 'Linen & Table Cloth', 0),
  (57, 'Kain Biru', NULL, 'Linen & Table Cloth', 0),
  (58, 'Kain Runner Abu-Abu 150x31cm', 'L: 150 cm, W: 31 cm', 'Linen & Table Cloth', 0),
  (59, 'Kain Atasan Skirting Hitam Kotak 228x145cm', 'L: 228 cm, W: 145 cm', 'Linen & Table Cloth', 0),
  (60, 'Skirting Pudar Satin Putih 590x75cm', 'L: 590 cm, W: 75 cm', 'Linen & Table Cloth', 0),
  (61, 'Taplak Meja Hitam 228x145cm', 'L: 228 cm, W: 145 cm', 'Linen & Table Cloth', 0),
  (62, 'Skirting Hitam 5m', '5 m', 'Linen & Table Cloth', 0),
  (63, 'Cover Kursi Merah', NULL, 'Linen & Table Cloth', 0),
  (64, 'Cover Kursi Broken White', NULL, 'Linen & Table Cloth', 0),
  (65, 'Runner Batik Coklat 172x40', 'L: 172 cm, W: 40 cm', 'Linen & Table Cloth', 0),
  (66, 'Cangkir Kopi Teh Putih', '8 cm, H: 6 cm', 'Tableware', 0),
  (67, 'Mangkuk Mie Putih 14cm', '14 cm', 'Tableware', 0),
  (68, 'Gelas Soup Cup Putih', '10 cm, H: 6 cm', 'Tableware', 0),
  (69, 'Piring Besar Putih', NULL, 'Tableware', 0),
  (70, 'Piring Snack Putih', '30 cm', 'Tableware', 0),
  (71, 'Piring Snack List Hitam 30cm', '30 cm', 'Tableware', 0),
  (72, 'Mangkuk Lebar Putih 18cm', '18 cm', 'Tableware', 0),
  (73, 'Mangkuk Puding Putih', NULL, 'Tableware', 0),
  (74, 'Piring Makan Putih 28cm', '28 cm', 'Tableware', 0),
  (75, 'Wadah Serbuk Bumbu Putih', NULL, 'Tableware', 0),
  (76, 'Wadah Gula Putih 8cm', '8 cm', 'Tableware', 0),
  (77, 'Poci Tea Putih 16cm', NULL, 'Tableware', 0),
  (78, 'Mangkuk Saus Kecil Bening 9cm', '9 cm', 'Tableware', 0),
  (79, 'Gelas Jus Silver', 'H: 10 cm, W: 7 cm', 'Tableware', 0),
  (80, 'Garpu Sendok Silver', 'L: 20 cm, W: 20 cm', 'Tableware', 0),
  (81, 'Sendok Putih 20cm', '20 cm', 'Tableware', 0),
  (82, 'Wadah Saus Hitam Bundar 10cm', '10 cm', 'Tableware', 0),
  (83, 'Nampan Putih 35cm', '35 cm', 'Tableware', 0),
  (84, 'Mangkuk Sop Bening', NULL, 'Tableware', 0),
  (85, 'Piring Bening 28cm', '28 cm', 'Tableware', 0),
  (86, 'Piring Snack Kotak Bening', NULL, 'Tableware', 0),
  (87, 'Piring Pisin Bening', NULL, 'Tableware', 0),
  (88, 'Mangkuk Zupa Soup Putih', NULL, 'Tableware', 0),
  (89, 'Mangkuk Zupa Soup Bening', NULL, 'Tableware', 0),
  (90, 'Gelas Goblet Putih 15cm', 'H: 15 cm, W: 7 cm', 'Tableware', 0),
  (91, 'BNB Plate Putih 16cm', '16 cm', 'Tableware', 0),
  (92, 'Paralon Panjang', NULL, 'Others', 0),
  (93, 'Box Tissue Cream', NULL, 'Tableware', 0),
  (94, 'Bunga Bulat', NULL, 'Decoration', 0),
  (95, 'Bunga Panjang 40cm', '40 cm', 'Decoration', 0),
  (96, 'Bunga Panjang 60cm', 'Plastic flower, 60 cm', 'Decoration', 0),
  (97, 'Taplak Meja MOU Biru', NULL, 'Linen & Table Cloth', 0),
  (98, 'Single Sofa', 'Gray', 'Furniture', 0),
  (99, 'Signage Outdoor Stainless', 'Stainless steel', 'Signage & Display', 0),
  (100, 'Mic', 'This is an asset for Hybrid multimedia', 'Electronics & Multimedia', 0),
  (101, 'Cup Teh/Kopi Putih', NULL, 'Tableware', 0);

-- SemesterConfig (UC-10)
-- !! PERKIRAAN â€“ cocokkan dengan kalender akademik resmi UPH sebelum dipakai !!
INSERT INTO semester_configs (id, semester_name, start_date, end_date) VALUES
  (1, 'Odd Semester 2025/2026',  '2025-08-18', '2026-01-10'),
  (2, 'Even Semester 2025/2026', '2026-01-26', '2026-06-20'),
  (3, 'Odd Semester 2026/2027',  '2026-08-17', '2027-01-09'),
  (4, 'Even Semester 2026/2027', '2027-01-25', '2027-06-19');

-- Hari libur nasional & cuti bersama (SKB 3 Menteri 2026 & 2027) â€“ untuk 'working day' Daily GA Recap
INSERT INTO holidays (holiday_date, name, holiday_type) VALUES
  ('2026-12-24', 'Collective Leave â€“ Christmas', 'COLLECTIVE_LEAVE'),
  ('2026-12-25', 'Christmas Day', 'NATIONAL_HOLIDAY'),
  ('2027-01-01', 'New Year''s Day 2027', 'NATIONAL_HOLIDAY'),
  ('2027-01-05', 'Isra Mi''raj of Prophet Muhammad', 'NATIONAL_HOLIDAY'),
  ('2027-02-05', 'Collective Leave â€“ Chinese New Year', 'COLLECTIVE_LEAVE'),
  ('2027-02-06', 'Chinese New Year 2578', 'NATIONAL_HOLIDAY'),
  ('2027-03-08', 'Nyepi (Saka New Year 1949)', 'NATIONAL_HOLIDAY'),
  ('2027-03-09', 'Collective Leave â€“ Eid al-Fitr', 'COLLECTIVE_LEAVE'),
  ('2027-03-10', 'Eid al-Fitr 1448 H (day 1)', 'NATIONAL_HOLIDAY'),
  ('2027-03-11', 'Eid al-Fitr 1448 H (day 2)', 'NATIONAL_HOLIDAY'),
  ('2027-03-12', 'Collective Leave â€“ Eid al-Fitr', 'COLLECTIVE_LEAVE'),
  ('2027-03-15', 'Collective Leave â€“ Eid al-Fitr', 'COLLECTIVE_LEAVE'),
  ('2027-03-25', 'Collective Leave â€“ Good Friday', 'COLLECTIVE_LEAVE'),
  ('2027-03-26', 'Good Friday', 'NATIONAL_HOLIDAY'),
  ('2027-03-28', 'Easter Sunday', 'NATIONAL_HOLIDAY'),
  ('2027-05-01', 'International Labour Day', 'NATIONAL_HOLIDAY'),
  ('2027-05-06', 'Ascension of Jesus Christ', 'NATIONAL_HOLIDAY'),
  ('2027-05-17', 'Eid al-Adha 1448 H', 'NATIONAL_HOLIDAY'),
  ('2027-05-18', 'Collective Leave â€“ Eid al-Adha', 'COLLECTIVE_LEAVE'),
  ('2027-05-19', 'Collective Leave â€“ Vesak', 'COLLECTIVE_LEAVE'),
  ('2027-05-20', 'Vesak Day 2571 BE', 'NATIONAL_HOLIDAY'),
  ('2027-06-01', 'Pancasila Day', 'NATIONAL_HOLIDAY'),
  ('2027-06-06', 'Islamic New Year 1449 H', 'NATIONAL_HOLIDAY'),
  ('2027-08-15', 'Prophet Muhammad''s Birthday', 'NATIONAL_HOLIDAY'),
  ('2027-08-17', 'Independence Day', 'NATIONAL_HOLIDAY'),
  ('2027-12-24', 'Collective Leave â€“ Christmas', 'COLLECTIVE_LEAVE'),
  ('2027-12-25', 'Christmas Day', 'NATIONAL_HOLIDAY'),
  ('2027-12-26', 'Isra Mi''raj of Prophet Muhammad', 'NATIONAL_HOLIDAY');

-- FormTemplate (UC-14). file_name masih NULL = "template belum tersedia" (UC-03 A-5).
-- GA mengunggah file asli lewat halaman Manage Form Templates; aplikasi lalu mengisi file_name & uploaded_at.
INSERT INTO form_templates (id, template_name, document_type, file_name, uploaded_at) VALUES
  (1, 'Room Permission Form',          'ROOM_PERMISSION_FORM', NULL, NULL),
  (2, 'Work Permit Form',              'WORK_PERMIT_FORM',     NULL, NULL),
  (3, 'Job Safety Analysis (JSA)',     'JSA',                  NULL, NULL),
  (4, 'Goods In/Out Form (Gate Pass)', 'GOODS_IN_OUT_FORM',    NULL, NULL);

-- Akun tim (bootstrap role). Login boleh memakai akun Google apa pun, termasuk @gmail.com (FR-01).
-- !! GANTI email di bawah dengan email Google masing-masing anggota; sistem mencocokkan berdasarkan email
--    saat login pertama lalu mengisi google_id. Pembagian role boleh diubah (minimal 1 ITD_ADMIN & 1 GA_STAFF).
INSERT INTO users (id, email, name, role, npm_nik, faculty_unit_id, study_program, phone, is_profile_complete) VALUES
  (1, 'ganti.email.01081250022@gmail.com', 'Angelina Gracilda', 'REQUESTER', '01081250022', 10, 'Information Systems', '081200000001', 1),
  (2, 'ganti.email.01081250005@gmail.com', 'Anthony de Jayson Wiranata', 'REQUESTER', '01081250005', 10, 'Information Systems', '081200000002', 1),
  (3, 'teukuahmaddeva@gmail.com', 'Teuku Ahmad Devanio', 'ITD_ADMIN', '01081250013', 10, 'Information Systems', '081200000003', 1),
  (4, 'ganti.email.01081250001@gmail.com', 'Marshabella Chrisfrans', 'REQUESTER', '01081250001', 10, 'Information Systems', '081200000004', 1),
  (5, 'ganti.email.01081250018@gmail.com', 'Ephraim Wilson Prayoga', 'REQUESTER', '01081250018', 10, 'Information Systems', '081200000005', 1);
