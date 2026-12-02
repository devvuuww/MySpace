-- =====================================================================
-- 03_seed_master_dummy.sql  (versi 2)
-- DATA DUMMY untuk master data yang belum ada di Excel: dimensi, jam operasional,
-- aset tetap, layout (ilustrasi), token QR, stok perlengkapan. Ganti dengan data asli dari GA bila ada.
-- Jalankan setelah 02_seed_master_asli.sql.
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- Room: dimensi & layout (mengikuti assets/img/layouts/), jam operasional, aset tetap – DUMMY
UPDATE rooms SET dimensions = '15.2 m x 12.4 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Sound system (1), Projector (2), Screen (2), Stage (1), Podium (1), Audience chair (120), AC (6)', layout_image = 'assets/img/layouts/b112.png' WHERE id = 1;
UPDATE rooms SET dimensions = '9.0 m x 8.3 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (40), Lecturer desk (1)', layout_image = 'assets/img/layouts/b139.png' WHERE id = 2;
UPDATE rooms SET dimensions = '9.0 m x 9.9 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (50), Lecturer desk (1)', layout_image = 'assets/img/layouts/b210a.png' WHERE id = 3;
UPDATE rooms SET dimensions = '9.0 m x 9.9 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (50), Lecturer desk (1)', layout_image = 'assets/img/layouts/b210b.png' WHERE id = 4;
UPDATE rooms SET dimensions = '9.0 m x 9.9 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (50), Lecturer desk (1)', layout_image = 'assets/img/layouts/b210c.png' WHERE id = 5;
UPDATE rooms SET dimensions = '9.0 m x 9.9 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (50), Lecturer desk (1)', layout_image = 'assets/img/layouts/b210d.png' WHERE id = 6;
UPDATE rooms SET dimensions = '9.0 m x 9.9 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (50), Lecturer desk (1)', layout_image = 'assets/img/layouts/b210e.png' WHERE id = 7;
UPDATE rooms SET dimensions = '9.0 m x 8.3 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (40), Lecturer desk (1)', layout_image = 'assets/img/layouts/b256.png' WHERE id = 8;
UPDATE rooms SET dimensions = '15.7 m x 9.8 m', operating_hours = '08:00 - 20:00', fixed_assets = 'Drawing table (15), Stool (30), Mobile whiteboard (1), Screen / TV (1), Sink (2), Storage cabinet (4), Projector (1), AC (2)', layout_image = 'assets/img/layouts/b301.png' WHERE id = 9;
UPDATE rooms SET dimensions = '9.0 m x 9.1 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (45), Lecturer desk (1)', layout_image = 'assets/img/layouts/b309.png' WHERE id = 10;
UPDATE rooms SET dimensions = '9.0 m x 9.1 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (45), Lecturer desk (1)', layout_image = 'assets/img/layouts/b325.png' WHERE id = 11;
UPDATE rooms SET dimensions = '9.0 m x 9.1 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (45), Lecturer desk (1)', layout_image = 'assets/img/layouts/b328.png' WHERE id = 12;
UPDATE rooms SET dimensions = '9.0 m x 8.3 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (40), Lecturer desk (1)', layout_image = 'assets/img/layouts/b332.png' WHERE id = 13;
UPDATE rooms SET dimensions = '9.0 m x 8.3 m', operating_hours = '07:00 - 21:00', fixed_assets = 'Projector (1), Projector screen (1), Whiteboard (1), AC (2), Tablet-arm chair (40), Lecturer desk (1)', layout_image = 'assets/img/layouts/b333a.png' WHERE id = 14;
UPDATE rooms SET dimensions = '18.1 m x 14.6 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Sound system (1), Projector (2), Screen (2), Stage (1), Podium (1), Speaker sofa (6), Coffee table (2), Audience chair (200), AC (6)', layout_image = 'assets/img/layouts/myc-mpr.png' WHERE id = 15;
UPDATE rooms SET dimensions = '46.0 m x 58.0 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Sound system (1), Stage lighting (1), Projector (2), Screen (2), Stage (1), Podium (1), Audience seat (main floor + balcony) (2000), Sound & lighting control room (1)', layout_image = 'assets/img/layouts/gc61.png' WHERE id = 16;
UPDATE rooms SET dimensions = '17.1 m x 13.5 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Sound system (1), Projector (2), Screen (2), Stage (1), Podium (1), Audience chair (150), AC (6)', layout_image = 'assets/img/layouts/d501.png' WHERE id = 17;
UPDATE rooms SET dimensions = '17.4 m x 13.6 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Sound system (1), Projector (2), Screen (2), Stage (1), Podium (1), Stage armchair (2), Seminar table (4 seats) (20), Chair (80), AC (6)', layout_image = 'assets/img/layouts/d502.png' WHERE id = 18;
UPDATE rooms SET dimensions = '8.4 m x 5.0 m', operating_hours = '08:00 - 20:00', fixed_assets = 'TV / display 65" (1), Meeting table (1), Meeting chair (15), Whiteboard (1), AC (1)', layout_image = 'assets/img/layouts/d503.png' WHERE id = 19;
UPDATE rooms SET dimensions = '16.8 m x 11.2 m', operating_hours = '08:00 - 20:00', fixed_assets = 'Screen / display (1), Projector (1), Whiteboard (1), Speaker table (1), Seminar table (2 seats) (50), Chair (100), AC (4)', layout_image = 'assets/img/layouts/hp201.png' WHERE id = 20;
UPDATE rooms SET dimensions = '15.7 m x 11.3 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Sound system (1), Projector (1), Screen (1), Stage (1), Podium (1), Audience chair (100), AC (6)', layout_image = 'assets/img/layouts/hp401.png' WHERE id = 21;
UPDATE rooms SET dimensions = '23.7 m x 16.9 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Outdoor power outlet (4), Garden lamp (10), Eagle statue (1)', layout_image = 'assets/img/layouts/uph-garden.png' WHERE id = 22;
UPDATE rooms SET dimensions = '18.7 m x 13.4 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Exhibition power outlet (6), Display area (1)', layout_image = 'assets/img/layouts/lobby-b.png' WHERE id = 23;
UPDATE rooms SET dimensions = '18.7 m x 13.4 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Exhibition power outlet (6), Display area (1)', layout_image = 'assets/img/layouts/lobby-d.png' WHERE id = 24;
UPDATE rooms SET dimensions = '18.7 m x 13.4 m', operating_hours = '07:00 - 22:00', fixed_assets = 'Exhibition power outlet (6), Display area (1)', layout_image = 'assets/img/layouts/lobby-f.png' WHERE id = 25;
UPDATE rooms SET dimensions = '11.8 m x 11.0 m', operating_hours = '08:00 - 20:00', fixed_assets = 'PC (50), Computer desk (5 PCs) (10), Instructor desk (1), Projector (1), Projector screen (1), Whiteboard (1), AC (3)', layout_image = 'assets/img/layouts/b352.png' WHERE id = 26;

-- Token QR hanya untuk ruangan classroom-type (FR-15). Di aplikasi, buat dengan bin2hex(random_bytes(16)).
UPDATE rooms r JOIN room_categories c ON c.id = r.category_id
   SET r.qr_token = MD5(CONCAT('myspace-qr-', r.code))
 WHERE c.requires_checkin = 1;

-- EquipmentItem: total_stock – DUMMY (Excel belum mencatat jumlah stok)
UPDATE equipment_items SET total_stock = 40 WHERE id = 1;
UPDATE equipment_items SET total_stock = 40 WHERE id = 2;
UPDATE equipment_items SET total_stock = 300 WHERE id = 3;
UPDATE equipment_items SET total_stock = 300 WHERE id = 4;
UPDATE equipment_items SET total_stock = 6 WHERE id = 5;
UPDATE equipment_items SET total_stock = 20 WHERE id = 6;
UPDATE equipment_items SET total_stock = 10 WHERE id = 7;
UPDATE equipment_items SET total_stock = 6 WHERE id = 8;
UPDATE equipment_items SET total_stock = 30 WHERE id = 9;
UPDATE equipment_items SET total_stock = 3 WHERE id = 10;
UPDATE equipment_items SET total_stock = 40 WHERE id = 11;
UPDATE equipment_items SET total_stock = 300 WHERE id = 12;
UPDATE equipment_items SET total_stock = 6 WHERE id = 13;
UPDATE equipment_items SET total_stock = 20 WHERE id = 14;
UPDATE equipment_items SET total_stock = 50 WHERE id = 15;
UPDATE equipment_items SET total_stock = 30 WHERE id = 16;
UPDATE equipment_items SET total_stock = 30 WHERE id = 17;
UPDATE equipment_items SET total_stock = 10 WHERE id = 18;
UPDATE equipment_items SET total_stock = 10 WHERE id = 19;
UPDATE equipment_items SET total_stock = 20 WHERE id = 20;
UPDATE equipment_items SET total_stock = 20 WHERE id = 21;
UPDATE equipment_items SET total_stock = 20 WHERE id = 22;
UPDATE equipment_items SET total_stock = 20 WHERE id = 23;
UPDATE equipment_items SET total_stock = 150 WHERE id = 24;
UPDATE equipment_items SET total_stock = 150 WHERE id = 25;
UPDATE equipment_items SET total_stock = 150 WHERE id = 26;
UPDATE equipment_items SET total_stock = 150 WHERE id = 27;
UPDATE equipment_items SET total_stock = 20 WHERE id = 28;
UPDATE equipment_items SET total_stock = 150 WHERE id = 29;
UPDATE equipment_items SET total_stock = 150 WHERE id = 30;
UPDATE equipment_items SET total_stock = 20 WHERE id = 31;
UPDATE equipment_items SET total_stock = 150 WHERE id = 32;
UPDATE equipment_items SET total_stock = 150 WHERE id = 33;
UPDATE equipment_items SET total_stock = 150 WHERE id = 34;
UPDATE equipment_items SET total_stock = 200 WHERE id = 35;
UPDATE equipment_items SET total_stock = 50 WHERE id = 36;
UPDATE equipment_items SET total_stock = 20 WHERE id = 37;
UPDATE equipment_items SET total_stock = 20 WHERE id = 38;
UPDATE equipment_items SET total_stock = 20 WHERE id = 39;
UPDATE equipment_items SET total_stock = 20 WHERE id = 40;
UPDATE equipment_items SET total_stock = 20 WHERE id = 41;
UPDATE equipment_items SET total_stock = 20 WHERE id = 42;
UPDATE equipment_items SET total_stock = 20 WHERE id = 43;
UPDATE equipment_items SET total_stock = 12 WHERE id = 44;
UPDATE equipment_items SET total_stock = 10 WHERE id = 45;
UPDATE equipment_items SET total_stock = 10 WHERE id = 46;
UPDATE equipment_items SET total_stock = 20 WHERE id = 47;
UPDATE equipment_items SET total_stock = 20 WHERE id = 48;
UPDATE equipment_items SET total_stock = 20 WHERE id = 49;
UPDATE equipment_items SET total_stock = 20 WHERE id = 50;
UPDATE equipment_items SET total_stock = 20 WHERE id = 51;
UPDATE equipment_items SET total_stock = 20 WHERE id = 52;
UPDATE equipment_items SET total_stock = 20 WHERE id = 53;
UPDATE equipment_items SET total_stock = 20 WHERE id = 54;
UPDATE equipment_items SET total_stock = 10 WHERE id = 55;
UPDATE equipment_items SET total_stock = 20 WHERE id = 56;
UPDATE equipment_items SET total_stock = 20 WHERE id = 57;
UPDATE equipment_items SET total_stock = 20 WHERE id = 58;
UPDATE equipment_items SET total_stock = 20 WHERE id = 59;
UPDATE equipment_items SET total_stock = 20 WHERE id = 60;
UPDATE equipment_items SET total_stock = 20 WHERE id = 61;
UPDATE equipment_items SET total_stock = 20 WHERE id = 62;
UPDATE equipment_items SET total_stock = 200 WHERE id = 63;
UPDATE equipment_items SET total_stock = 200 WHERE id = 64;
UPDATE equipment_items SET total_stock = 20 WHERE id = 65;
UPDATE equipment_items SET total_stock = 200 WHERE id = 66;
UPDATE equipment_items SET total_stock = 200 WHERE id = 67;
UPDATE equipment_items SET total_stock = 200 WHERE id = 68;
UPDATE equipment_items SET total_stock = 200 WHERE id = 69;
UPDATE equipment_items SET total_stock = 200 WHERE id = 70;
UPDATE equipment_items SET total_stock = 200 WHERE id = 71;
UPDATE equipment_items SET total_stock = 200 WHERE id = 72;
UPDATE equipment_items SET total_stock = 200 WHERE id = 73;
UPDATE equipment_items SET total_stock = 200 WHERE id = 74;
UPDATE equipment_items SET total_stock = 50 WHERE id = 75;
UPDATE equipment_items SET total_stock = 50 WHERE id = 76;
UPDATE equipment_items SET total_stock = 20 WHERE id = 77;
UPDATE equipment_items SET total_stock = 200 WHERE id = 78;
UPDATE equipment_items SET total_stock = 200 WHERE id = 79;
UPDATE equipment_items SET total_stock = 200 WHERE id = 80;
UPDATE equipment_items SET total_stock = 200 WHERE id = 81;
UPDATE equipment_items SET total_stock = 50 WHERE id = 82;
UPDATE equipment_items SET total_stock = 50 WHERE id = 83;
UPDATE equipment_items SET total_stock = 200 WHERE id = 84;
UPDATE equipment_items SET total_stock = 200 WHERE id = 85;
UPDATE equipment_items SET total_stock = 200 WHERE id = 86;
UPDATE equipment_items SET total_stock = 200 WHERE id = 87;
UPDATE equipment_items SET total_stock = 200 WHERE id = 88;
UPDATE equipment_items SET total_stock = 200 WHERE id = 89;
UPDATE equipment_items SET total_stock = 200 WHERE id = 90;
UPDATE equipment_items SET total_stock = 200 WHERE id = 91;
UPDATE equipment_items SET total_stock = 20 WHERE id = 92;
UPDATE equipment_items SET total_stock = 50 WHERE id = 93;
UPDATE equipment_items SET total_stock = 30 WHERE id = 94;
UPDATE equipment_items SET total_stock = 30 WHERE id = 95;
UPDATE equipment_items SET total_stock = 30 WHERE id = 96;
UPDATE equipment_items SET total_stock = 20 WHERE id = 97;
UPDATE equipment_items SET total_stock = 6 WHERE id = 98;
UPDATE equipment_items SET total_stock = 10 WHERE id = 99;
UPDATE equipment_items SET total_stock = 8 WHERE id = 100;
UPDATE equipment_items SET total_stock = 200 WHERE id = 101;
