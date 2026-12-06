# MySpace – Database (PBW, SYS24031 Group 1) · versi 2

Satu database MySQL/MariaDB (mis. `myspace_db`, charset `utf8mb4`) berisi **27 tabel**. Struktur
mengikuti **Class Diagram**, PRD, Use Case Description, dan Activity Diagram terbaru. Sudah diuji di
MariaDB 10.11 dan bisa diimpor lewat phpMyAdmin. Daftar perubahan dari versi 1 ada di `PERUBAHAN_V2.md`.

## Urutan import

| File | Isi | Jenis data |
|---|---|---|
| `01_schema.sql` | Struktur 27 tabel + FK + index (menghapus tabel versi 1 juga) | – |
| `02_seed_master_asli.sql` | Data dari Excel (versi bahasa Inggris), enumerasi Class Diagram, semester, libur nasional, template form, akun tim | **ASLI** |
| `03_seed_master_dummy.sql` | Dimensi, jam operasional, aset tetap & layout ruangan, token QR, stok perlengkapan | **DUMMY** |
| `04_seed_demo_transaksi.sql` | 13 user dummy, 24 room booking, 8 banner request, dokumen, riwayat status, check-in, verifikasi, pelanggaran & blacklist | **DUMMY** |
| `05_update_foto_perlengkapan.sql` | Path foto 90 perlengkapan | **ASLI** |
| `06_update_foto_ruangan.sql` | Path foto 17 ruangan | **ASLI** |
| `99_kosongkan_transaksi.sql` | Mengosongkan semua request + turunannya, notifikasi, pelanggaran, user dummy | – |

`notifications` sengaja **kosong**: diisi otomatis oleh aplikasi setiap kali email dikirim (status `SENT` / `FAILED`).

**Sebelum import file 02:** ganti email `ganti.email.<NIM>@gmail.com` dengan email Google masing-masing
anggota. Akun apa pun boleh, termasuk @gmail.com (FR-01). Saat login pertama, aplikasi mencocokkan email lalu
mengisi `google_id`. Role default: Anthony & Wilson = `GA_STAFF`, Teuku = `ITD_ADMIN`,
Angelina & Bella = `REQUESTER` (boleh ditukar).

**Sebelum presentasi:** jalankan ulang `04_seed_demo_transaksi.sql`. Semua tanggal dihitung relatif dari
waktu file dijalankan, sehingga:
- booking B139 (#12, milik Bella) siap untuk demo QR check-in ±20 menit setelah import;
- booking B210D (#13) langsung muncul di antrean verifikasi GA;
- request PENDING punya urgency High / Medium / Low, dan aturan H-3/H-5/H-7 serta batas 1 bulan selalu masuk akal.

## Pemetaan Class Diagram → tabel

| Class Diagram | Tabel | Catatan |
|---|---|---|
| User (+ Requester, GAStaff, ITDAdmin) | `users` | subclass → kolom `role` |
| SemesterConfig | `semester_configs` | |
| Request «abstract» | `requests` | `request_type` = ROOM_BOOKING / BANNER_REQUEST |
| RoomBooking | `room_bookings` | PK = FK ke `requests` |
| RoomBooking.activities: EventActivity[] | `booking_activities` | |
| BannerRequest | `banner_requests` | PK = FK ke `requests` |
| StatusHistory | `status_histories` | |
| Document | `documents` | |
| Notification | `notifications` | |
| BookingEquipment | `booking_equipment` | |
| AuditoriumRequirement | `auditorium_requirements` | |
| VendorInfo | `vendor_infos` | |
| CheckIn | `check_ins` | |
| ClassroomVerification | `classroom_verifications` | `result` NULL = masih di antrean |
| Violation | `violations` | |
| Blacklist | `blacklists` | |
| Room | `rooms` | + kolom `code` dan `photo` |
| EquipmentItem | `equipment_items` | |
| FormTemplate | `form_templates` | + kolom `document_type` |
| «enum» RoomCategory, EventType, EventActivity, FacultyUnit, BannerType, BannerLocation | tabel lookup | kolom `code` = nama konstanta di diagram |
| «enum» Role, RequestStatus, RoomStatus, RequesterType, VerificationResult, ViolationType, PenaltyOutcome, DocumentType, NotificationType | kolom `ENUM` | nilai sama persis (huruf besar) |
| (tidak ada di diagram) | `banner_type_locations`, `holidays` | lokasi yang diizinkan per tipe banner; hari libur untuk "working day" |

## Foto & layout

| | Foto asli | Placeholder (kolom `photo` NULL) |
|---|---|---|
| Perlengkapan (101) | 90 | 11: no. 51, 52, 55, 56, 59, 79, 92, 94, 95, 96, 97 |
| Ruangan (26) | 17 | 9: B139, B210A–E, B256, B352, HP201 |

- Jika `photo` NULL atau file tidak ditemukan, tampilkan `assets/img/placeholder.jpg`.
- Foto sudah dikecilkan dan metadatanya (termasuk lokasi GPS) dibuang. Status tiap item ada di `daftar_foto_*.csv`.
- **Layout** (`rooms.layout_image`) tersedia untuk 26 ruangan di `assets/img/layouts/`, berbahasa Inggris.
  Ini **ilustrasi dummy**, bukan denah resmi UPH, dan setiap gambar berlabel begitu. `rooms.dimensions` mengikuti layout.

## Yang masih perlu diverifikasi / diganti data asli

1. Tanggal di `semester_configs` masih **perkiraan**. Cocokkan dengan kalender akademik UPH.
2. Isi file 03 (dimensi, jam operasional, aset tetap, stok): minta data asli ke GA bila memungkinkan.
3. Template form: `form_templates.file_name` masih NULL (sistem menampilkan "template belum tersedia").
   Unggah file asli lewat halaman Manage Form Templates (UC-14).
4. Kapasitas D503 di Excel 15 orang, tetapi fotonya menunjukkan ± 50 orang.

## Catatan untuk kode PHP

- Setelah koneksi PDO: `SET time_zone = '+07:00'` (NFR-06).
- Folder `storage/` (dokumen & template) harus di **luar** `public_html` dan dikirim lewat script PHP yang
  mengecek hak akses (BRULE-06). Folder `assets/` boleh publik.
- Cek bentrok & stok secara atomic (FR-10): `START TRANSACTION` → `SELECT id FROM rooms WHERE id = ? FOR UPDATE` →
  cek overlap `rb.room_id = ? AND rb.event_date = ? AND rb.start_time < :end AND rb.end_time > :start AND r.status IN ('PENDING','APPROVED')`
  → kunci baris `equipment_items ... FOR UPDATE` dan cek `SUM(quantity)` pada slot yang sama → `INSERT requests` lalu
  `room_bookings` (id yang sama) → `COMMIT`.
- Saat approve (UC-11 S-7), ulangi cek yang sama dengan mengabaikan request yang sedang direview.
- Blacklist aktif: `CURDATE() BETWEEN start_date AND end_date`. Pelanggaran berikutnya: `sequence_no = MAX + 1`;
  1 → `WARNING`, ≥ 2 → `BLACKLIST` selama satu periode semester penuh (`DATEDIFF(semester_configs.end_date, semester_configs.start_date) + 1` hari inklusif dari tanggal pelanggaran: `end_date = DATE_ADD(violation_date, INTERVAL (period_days - 1) DAY)`). Bila blacklist masih aktif, pertahankan satu baris aktif dan perpanjang `end_date = GREATEST(existing_end_date, new_end_date)`. Blacklist hanya memblokir room booking (banner request tidak diblokir).
- Hari kerja (daily recap 08:00): bukan Sabtu/Minggu dan tidak ada di `holidays`.
- Banner request hanya memakai status `PENDING` / `APPROVED` / `REJECTED`.
- Konstanta yang dulu ada di tabel `system_settings` sekarang cukup ditaruh di `config.php`:
  maks 30 hari ke depan, check-in −15/+30 menit, reminder 30 menit sebelum mulai, recap 08:00 WIB,
  upload maks 5 MB (pdf/jpg/png), urgency High ≤ 3 hari (≤ 5 auditorium), Medium ≤ 7 hari.
- Token QR: buat ulang dengan `bin2hex(random_bytes(16))` saat GA generate QR.
