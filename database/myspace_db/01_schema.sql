-- =====================================================================
-- MySpace – Space Booking System UPH (SYS24031 Group 1)
-- 01_schema.sql  (versi 2 – disesuaikan dengan Class Diagram, PRD, UCD & Activity Diagram terbaru)
-- MySQL 5.7+/8.x atau MariaDB 10.3+. Jalankan di database yang sudah dibuat.
-- File ini menghapus & membuat ulang semua tabel MySpace.
--
-- Pemetaan Class Diagram -> tabel:
--   User (+Requester/GAStaff/ITDAdmin) -> users.role     SemesterConfig -> semester_configs
--   Request (abstract)  -> requests                       RoomBooking    -> room_bookings
--   BannerRequest       -> banner_requests                StatusHistory  -> status_histories
--   Document            -> documents                      Notification   -> notifications
--   BookingEquipment    -> booking_equipment              AuditoriumRequirement -> auditorium_requirements
--   VendorInfo          -> vendor_infos                   CheckIn        -> check_ins
--   ClassroomVerification -> classroom_verifications      Violation      -> violations
--   Blacklist           -> blacklists                     Room           -> rooms
--   EquipmentItem       -> equipment_items                FormTemplate   -> form_templates
--   Enumerasi master data (RoomCategory, EventType, EventActivity, FacultyUnit, BannerType,
--   BannerLocation) -> tabel lookup dengan kolom `code` = nama konstanta di Class Diagram.
--   Enumerasi status (Role, RequestStatus, RoomStatus, dst.) -> kolom ENUM dengan nilai yang sama.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';           -- NFR-06: semua waktu dalam WIB
SET FOREIGN_KEY_CHECKS = 0;

-- tabel versi 2
DROP TABLE IF EXISTS notifications, blacklists, violations, classroom_verifications, check_ins,
  vendor_infos, auditorium_requirements, booking_equipment, booking_activities, documents,
  status_histories, banner_requests, room_bookings, requests, form_templates, equipment_items,
  rooms, holidays, semester_configs, users, banner_type_locations, banner_locations, banner_types,
  faculty_units, event_activities, event_types, room_categories;
-- tabel versi 1 yang sudah tidak dipakai
DROP TABLE IF EXISTS audit_logs, email_logs, vendors, bookings, equipment, equipment_categories,
  room_facilities, buildings, allowed_email_domains, system_settings, semesters, faculties_units;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- A. ENUMERASI MASTER DATA (tabel lookup)
-- =====================================================================

-- «enumeration» RoomCategory
-- default_lead_days : H-3 / H-5 (BRULE-02), disalin ke rooms.lead_time_days
-- is_auditorium     : form AuditoriumRequirement (FR-05) + ambang urgency H-5 (FR-22)
-- requires_checkin  : "classroom-type" (UC-07 A-2): CLASSROOM, PRACTICAL_CLASSROOM,
--                     STUDIO_CLASSROOM, COMPUTER_LABORATORY, LABORATORY
CREATE TABLE room_categories (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code               VARCHAR(40)  NOT NULL,
  name               VARCHAR(60)  NOT NULL,
  default_lead_days  TINYINT UNSIGNED NOT NULL DEFAULT 3,
  is_auditorium      TINYINT(1) NOT NULL DEFAULT 0,
  requires_checkin   TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_categories_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- «enumeration» EventType
CREATE TABLE event_types (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code  VARCHAR(60)  NOT NULL,
  name  VARCHAR(120) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_event_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- «enumeration» EventActivity
CREATE TABLE event_activities (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code  VARCHAR(60)  NOT NULL,
  name  VARCHAR(120) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_event_activities_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- «enumeration» FacultyUnit
CREATE TABLE faculty_units (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code  VARCHAR(60)  NOT NULL,
  name  VARCHAR(150) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_faculty_units_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- «enumeration» BannerType
CREATE TABLE banner_types (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code  VARCHAR(40) NOT NULL,
  name  VARCHAR(60) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_banner_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- «enumeration» BannerLocation
CREATE TABLE banner_locations (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code  VARCHAR(40)  NOT NULL,
  name  VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_banner_locations_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lokasi yang diizinkan per tipe banner (BannerRequest.validateAllowedLocation(), FR-21)
CREATE TABLE banner_type_locations (
  banner_type_id      INT UNSIGNED NOT NULL,
  banner_location_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (banner_type_id, banner_location_id),
  CONSTRAINT fk_btl_type     FOREIGN KEY (banner_type_id)     REFERENCES banner_types (id) ON DELETE CASCADE,
  CONSTRAINT fk_btl_location FOREIGN KEY (banner_location_id) REFERENCES banner_locations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- B. USER & KONFIGURASI
-- =====================================================================

-- User (abstract) + Requester / GAStaff / ITDAdmin -> kolom role («enumeration» Role)
-- Login: semua akun Google dengan email terverifikasi, termasuk @gmail.com (FR-01, BRULE-01).
-- Akun baru: role REQUESTER, is_profile_complete = 0 sampai profil diisi (UC-01 S-1).
CREATE TABLE users (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  google_id            VARCHAR(64)  NULL,             -- "sub" dari Google ID token
  name                 VARCHAR(150) NOT NULL,
  email                VARCHAR(150) NOT NULL,
  phone                VARCHAR(20)  NULL,
  npm_nik              VARCHAR(30)  NULL,
  faculty_unit_id      INT UNSIGNED NULL,             -- facultyOrUnit: FacultyUnit
  study_program        VARCHAR(100) NULL,
  role                 ENUM('REQUESTER','GA_STAFF','ITD_ADMIN') NOT NULL DEFAULT 'REQUESTER',
  is_profile_complete  TINYINT(1) NOT NULL DEFAULT 0,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_active            TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_google_id (google_id),
  KEY idx_users_role (role),
  CONSTRAINT fk_users_faculty_unit FOREIGN KEY (faculty_unit_id) REFERENCES faculty_units (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SemesterConfig (dikelola ITDAdmin, UC-10). Tidak boleh tumpang tindih (divalidasi di PHP).
CREATE TABLE semester_configs (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  semester_name  VARCHAR(50) NOT NULL,
  start_date     DATE NOT NULL,
  end_date       DATE NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_semester_configs_name (semester_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pendukung (tidak ada di Class Diagram): hari libur untuk menentukan
-- "working day" pada Daily GA Recap (FR-22, UC-11 A-6).
CREATE TABLE holidays (
  holiday_date  DATE NOT NULL,
  name          VARCHAR(150) NOT NULL,
  holiday_type  ENUM('NATIONAL_HOLIDAY','COLLECTIVE_LEAVE') NOT NULL DEFAULT 'NATIONAL_HOLIDAY',
  PRIMARY KEY (holiday_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- C. MASTER DATA (dikelola GAStaff, UC-13 & UC-14)
-- =====================================================================

-- Room. Status «enumeration» RoomStatus. Ruangan yang sudah dipakai booking tidak dihapus,
-- cukup diubah status-nya (UC-13 S-3).
CREATE TABLE rooms (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             VARCHAR(30)  NOT NULL,                -- kode ruangan, mis. B112
  name             VARCHAR(100) NOT NULL,
  building         VARCHAR(60)  NOT NULL,
  category_id      INT UNSIGNED NOT NULL,                -- category: RoomCategory
  capacity         SMALLINT UNSIGNED NOT NULL,
  dimensions       VARCHAR(50)  NULL,                    -- mis. "9.0 m x 9.1 m"
  layout_image     VARCHAR(255) NULL,
  photo            VARCHAR(255) NULL,                    -- FR-03 & FR-15 (belum ada di Class Diagram)
  description      TEXT NULL,
  facility_rules   TEXT NULL,
  fixed_assets     TEXT NULL,                            -- aset tetap, bukan stok pinjaman (BRULE-09)
  operating_hours  VARCHAR(50)  NULL,                    -- mis. "07:00 - 21:00"
  lead_time_days   TINYINT UNSIGNED NOT NULL DEFAULT 3,  -- BRULE-02
  qr_token         CHAR(32) NULL,                        -- hanya ruangan classroom-type (FR-15)
  status           ENUM('AVAILABLE','CLOSED','UNDER_RENOVATION') NOT NULL DEFAULT 'AVAILABLE',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_code (code),
  UNIQUE KEY uq_rooms_qr_token (qr_token),
  KEY idx_rooms_category (category_id),
  CONSTRAINT fk_rooms_category FOREIGN KEY (category_id) REFERENCES room_categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- EquipmentItem (stok yang bisa dipinjam, FR-06/FR-15). Dinonaktifkan, bukan dihapus.
CREATE TABLE equipment_items (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  standard_name  VARCHAR(150) NOT NULL,
  detail         VARCHAR(255) NULL,                      -- warna / ukuran
  category       VARCHAR(50)  NOT NULL,
  photo          VARCHAR(255) NULL,
  total_stock    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_equipment_items_name (standard_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FormTemplate (UC-14). document_type menghubungkan template dengan kolom upload di form (UC-03 S-5).
-- file_name NULL = "template belum tersedia" (UC-03 A-5).
CREATE TABLE form_templates (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_name  VARCHAR(150) NOT NULL,
  document_type  ENUM('ROOM_PERMISSION_FORM','WORK_PERMIT_FORM','JSA','GOODS_IN_OUT_FORM') NOT NULL,
  file_name      VARCHAR(255) NULL,                      -- relatif terhadap folder storage
  uploaded_at    DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_form_templates_type (document_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- D. REQUEST (abstract) + RoomBooking + BannerRequest
-- =====================================================================

-- Request (abstract). «enumeration» RequestStatus.
-- Slot terblokir bila status IN ('PENDING','APPROVED') (BRULE-07).
-- BannerRequest hanya memakai PENDING / APPROVED / REJECTED (divalidasi di PHP).
CREATE TABLE requests (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference_no      VARCHAR(30) NOT NULL,                -- FR-11
  request_type      ENUM('ROOM_BOOKING','BANNER_REQUEST') NOT NULL,
  requester_id      INT UNSIGNED NOT NULL,               -- Requester "submits"
  reviewed_by       INT UNSIGNED NULL,                   -- GAStaff "reviews"
  status            ENUM('PENDING','APPROVED','REJECTED','CANCELLED','RELEASED') NOT NULL DEFAULT 'PENDING',
  submitted_at      DATETIME NOT NULL,                   -- timestamp prioritas slot
  rejection_reason  TEXT NULL,                           -- wajib bila REJECTED (BRULE-12)
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_requests_reference_no (reference_no),
  KEY idx_requests_type_status (request_type, status),
  KEY idx_requests_requester (requester_id),
  CONSTRAINT fk_requests_requester FOREIGN KEY (requester_id) REFERENCES users (id),
  CONSTRAINT fk_requests_reviewer  FOREIGN KEY (reviewed_by)  REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RoomBooking (subclass Request, PK = FK ke requests). Room "reserves" RoomBooking.
CREATE TABLE room_bookings (
  request_id         INT UNSIGNED NOT NULL,
  room_id            INT UNSIGNED NOT NULL,
  event_name         VARCHAR(150) NOT NULL,
  event_type_id      INT UNSIGNED NOT NULL,              -- eventType: EventType
  description        TEXT NULL,
  participant_count  SMALLINT UNSIGNED NOT NULL,
  event_date         DATE NOT NULL,
  start_time         TIME NOT NULL,
  end_time           TIME NOT NULL,
  requester_type     ENUM('STUDENT','ORGANIZATION','LECTURER','STAFF') NOT NULL,
  room_setup         VARCHAR(40)  NOT NULL DEFAULT 'Default',   -- dibandingkan saat cek konflik setup
  setup_note         VARCHAR(255) NULL,
  PRIMARY KEY (request_id),
  KEY idx_room_bookings_slot (room_id, event_date, start_time, end_time),
  CONSTRAINT fk_room_bookings_request    FOREIGN KEY (request_id)    REFERENCES requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_room_bookings_room       FOREIGN KEY (room_id)       REFERENCES rooms (id),
  CONSTRAINT fk_room_bookings_event_type FOREIGN KEY (event_type_id) REFERENCES event_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RoomBooking.activities: EventActivity[] (satu atau lebih, FR-05)
CREATE TABLE booking_activities (
  request_id         INT UNSIGNED NOT NULL,
  event_activity_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (request_id, event_activity_id),
  CONSTRAINT fk_ba_booking  FOREIGN KEY (request_id)        REFERENCES room_bookings (request_id) ON DELETE CASCADE,
  CONSTRAINT fk_ba_activity FOREIGN KEY (event_activity_id) REFERENCES event_activities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- BannerRequest (subclass Request). FK komposit = lokasi harus diizinkan untuk tipe banner tsb.
CREATE TABLE banner_requests (
  request_id          INT UNSIGNED NOT NULL,
  title               VARCHAR(150) NOT NULL,
  banner_type_id      INT UNSIGNED NOT NULL,             -- bannerType: BannerType
  banner_location_id  INT UNSIGNED NOT NULL,             -- placementLocation: BannerLocation
  start_date          DATE NOT NULL,
  end_date            DATE NOT NULL,
  PRIMARY KEY (request_id),
  KEY idx_banner_requests_start (start_date),
  CONSTRAINT fk_br_request       FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_br_type_location FOREIGN KEY (banner_type_id, banner_location_id)
    REFERENCES banner_type_locations (banner_type_id, banner_location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- StatusHistory (Request "hasHistory" 1..*). changed_by NULL = sistem.
CREATE TABLE status_histories (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id   INT UNSIGNED NOT NULL,
  from_status  ENUM('PENDING','APPROVED','REJECTED','CANCELLED','RELEASED') NULL,
  to_status    ENUM('PENDING','APPROVED','REJECTED','CANCELLED','RELEASED') NOT NULL,
  changed_by   INT UNSIGNED NULL,
  changed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reason       VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_status_histories_request (request_id, changed_at),
  CONSTRAINT fk_sh_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_sh_user    FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Document («enumeration» DocumentType). PDF/JPG/PNG maks 5 MB (divalidasi di PHP).
-- file_name relatif terhadap folder storage PRIVAT (di luar public_html).
CREATE TABLE documents (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id     INT UNSIGNED NOT NULL,
  document_type  ENUM('ROOM_PERMISSION_FORM','WORK_PERMIT_FORM','JSA','WORKER_ID',
                      'GOODS_IN_OUT_FORM','BANNER_ARTWORK','BANNER_APPROVAL_LETTER') NOT NULL,
  file_name      VARCHAR(255) NOT NULL,
  file_format    VARCHAR(10)  NOT NULL,                  -- pdf / jpg / png
  file_size      INT UNSIGNED NOT NULL,                  -- byte
  uploaded_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_documents_request (request_id, document_type),
  CONSTRAINT fk_documents_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- E. KOMPOSISI RoomBooking
-- =====================================================================

-- BookingEquipment (RoomBooking "contains" 0..*; EquipmentItem "requestedAs").
-- FK ke room_bookings memastikan perlengkapan hanya bisa dipinjam lewat booking ruangan (BRULE-09).
CREATE TABLE booking_equipment (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id         INT UNSIGNED NOT NULL,
  equipment_item_id  INT UNSIGNED NOT NULL,
  quantity           SMALLINT UNSIGNED NOT NULL,
  usage_location     VARCHAR(150) NULL,                  -- NULL = dipakai di ruangan yang dibooking
  PRIMARY KEY (id),
  UNIQUE KEY uq_booking_equipment (request_id, equipment_item_id),
  KEY idx_booking_equipment_item (equipment_item_id),
  CONSTRAINT fk_be_booking   FOREIGN KEY (request_id)        REFERENCES room_bookings (request_id) ON DELETE CASCADE,
  CONSTRAINT fk_be_equipment FOREIGN KEY (equipment_item_id) REFERENCES equipment_items (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AuditoriumRequirement (0..1 per RoomBooking, hanya untuk ruangan auditorium)
CREATE TABLE auditorium_requirements (
  request_id           INT UNSIGNED NOT NULL,
  catering_needed      TINYINT(1) NOT NULL DEFAULT 0,
  musical_instruments  TINYINT(1) NOT NULL DEFAULT 0,
  multimedia_needs     ENUM('NONE','LIVE_STREAMING','BROADCAST','CAMERA_AND_CABLES') NOT NULL DEFAULT 'NONE',
  vip_guests           TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (request_id),
  CONSTRAINT fk_ar_booking FOREIGN KEY (request_id) REFERENCES room_bookings (request_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VendorInfo (0..1 per RoomBooking). Dokumen vendor (Work Permit, JSA, KTP per pekerja,
-- Goods In/Out) disimpan di tabel documents milik request yang sama.
CREATE TABLE vendor_infos (
  request_id        INT UNSIGNED NOT NULL,
  vendor_company    VARCHAR(150) NOT NULL,
  pic_name          VARCHAR(100) NOT NULL,
  rules_confirmed   TINYINT(1) NOT NULL DEFAULT 0,       -- centang General Vendor Work Rules
  has_goods_in_out  TINYINT(1) NOT NULL DEFAULT 0,       -- wajib Goods In/Out Form
  PRIMARY KEY (request_id),
  CONSTRAINT fk_vi_booking FOREIGN KEY (request_id) REFERENCES room_bookings (request_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CheckIn (RoomBooking "recordedBy" 0..1) – FR-18
CREATE TABLE check_ins (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id     INT UNSIGNED NOT NULL,
  check_in_time  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_check_ins_booking (request_id),
  CONSTRAINT fk_ci_booking FOREIGN KEY (request_id) REFERENCES room_bookings (request_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ClassroomVerification (RoomBooking "flaggedFor" 0..1; GAStaff "performs") – FR-19, UC-12
-- result NULL = masih di antrean verifikasi GA.
CREATE TABLE classroom_verifications (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id   INT UNSIGNED NOT NULL,
  flagged_at   DATETIME NOT NULL,
  verified_at  DATETIME NULL,
  verified_by  INT UNSIGNED NULL,
  result       ENUM('IN_USE','EMPTY') NULL,              -- «enumeration» VerificationResult
  note         VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_classroom_verifications_booking (request_id),
  KEY idx_classroom_verifications_queue (result, flagged_at),
  CONSTRAINT fk_cv_booking  FOREIGN KEY (request_id)  REFERENCES room_bookings (request_id) ON DELETE CASCADE,
  CONSTRAINT fk_cv_verifier FOREIGN KEY (verified_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- F. PENALTY MANAGEMENT (FR-17, FR-19, FR-20)
-- =====================================================================

-- Violation (Requester "commits"; RoomBooking "causes" 0..1)
-- sequence_no = urutan pelanggaran terkonfirmasi Requester; 1 -> WARNING, >= 2 -> BLACKLIST.
CREATE TABLE violations (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,
  request_id      INT UNSIGNED NOT NULL,
  violation_type  ENUM('D_DAY_CANCELLATION','NO_SHOW') NOT NULL,
  confirmed_at    DATETIME NOT NULL,
  sequence_no     SMALLINT UNSIGNED NOT NULL,
  outcome         ENUM('WARNING','BLACKLIST') NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_violations_booking (request_id),
  UNIQUE KEY uq_violations_user_seq (user_id, sequence_no),
  CONSTRAINT fk_violations_user    FOREIGN KEY (user_id)    REFERENCES users (id),
  CONSTRAINT fk_violations_booking FOREIGN KEY (request_id) REFERENCES room_bookings (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blacklist (Requester "has"; Violation "resultsIn" 0..1; SemesterConfig "endsAt")
-- Aktif bila CURDATE() BETWEEN start_date AND end_date (Blacklist.isActiveNow()).
CREATE TABLE blacklists (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             INT UNSIGNED NOT NULL,
  violation_id        INT UNSIGNED NOT NULL,
  semester_config_id  INT UNSIGNED NOT NULL,
  start_date          DATE NOT NULL,
  end_date            DATE NOT NULL,                     -- = semester_configs.end_date
  PRIMARY KEY (id),
  UNIQUE KEY uq_blacklists_violation (violation_id),
  KEY idx_blacklists_user_end (user_id, end_date),
  CONSTRAINT fk_blacklists_user      FOREIGN KEY (user_id)            REFERENCES users (id),
  CONSTRAINT fk_blacklists_violation FOREIGN KEY (violation_id)       REFERENCES violations (id),
  CONSTRAINT fk_blacklists_semester  FOREIGN KEY (semester_config_id) REFERENCES semester_configs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- G. NOTIFICATION (dibiarkan kosong – diisi otomatis oleh sistem)
-- =====================================================================

-- Notification (User "receives" 0..*; "about" Request 0..1 – DAILY_RECAP tidak terkait 1 request)
-- send_status FAILED dicatat agar bisa ditinjau / dikirim ulang (UC-03 E-6, UC-05 E-3, dst.)
CREATE TABLE notifications (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id            INT UNSIGNED NOT NULL,              -- penerima
  request_id         INT UNSIGNED NULL,
  notification_type  ENUM('RECEIVED','APPROVED','REJECTED','CANCELLED','CHECK_IN_REMINDER',
                          'NO_SHOW_RELEASED','BLACKLIST_APPLIED','DAILY_RECAP') NOT NULL,
  subject            VARCHAR(200) NOT NULL,
  sent_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  send_status        ENUM('SENT','FAILED') NOT NULL,
  error_message      TEXT NULL,
  dedupe_key         VARCHAR(190) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notifications_dedupe (dedupe_key),
  KEY idx_notifications_request_type (request_id, notification_type),   -- cegah reminder terkirim 2x
  KEY idx_notifications_status (send_status, sent_at),
  CONSTRAINT fk_notifications_user    FOREIGN KEY (user_id)    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_notifications_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
