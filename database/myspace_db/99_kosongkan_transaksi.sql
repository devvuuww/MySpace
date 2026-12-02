-- =====================================================================
-- 99_kosongkan_transaksi.sql  (versi 2)
-- Mengosongkan semua request, data turunannya, notifikasi, pelanggaran & requester dummy
-- (email 'demo.%'). Pakai sebelum go-live. Master data tetap ada.
-- =====================================================================
SET NAMES utf8mb4;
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
TRUNCATE TABLE setup_responses;
TRUNCATE TABLE banner_requests;
TRUNCATE TABLE room_bookings;
TRUNCATE TABLE requests;
DELETE FROM users WHERE email LIKE 'demo.%';
SET FOREIGN_KEY_CHECKS = 1;
