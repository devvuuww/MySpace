# Perubahan database versi 1 → versi 2

Sumber revisi: Class Diagram, PRD, BRD, Use Case Description, Activity Diagrams, BPMN To-Be, Excel master data
(versi bahasa Inggris), dan zip foto terbaru di proyek.

## 1. Perubahan karena dokumen

| Area | Versi 1 | Versi 2 | Dasar |
|---|---|---|---|
| Login | Hanya @student.uph.edu / @uph.edu (tabel `allowed_email_domains`) | Semua akun Google terverifikasi, termasuk @gmail.com; tabel dihapus | FR-01, BRULE-01 |
| User | `full_name`, `google_sub`, `nim_nik`, `is_active`, `last_login_at` | `name`, `google_id`, `npm_nik`, **`is_profile_complete`**; role `REQUESTER/GA_STAFF/ITD_ADMIN` | Class Diagram User, UC-01 S-1 |
| Request | Tabel `bookings` dan `banner_requests` berdiri sendiri | **`requests`** (abstract) + `room_bookings` + `banner_requests`; status history, dokumen & notifikasi menempel ke `requests` | Class Diagram Request |
| Waktu booking | `start_at`, `end_at` (DATETIME) | `event_date`, `start_time`, `end_time` | RoomBooking |
| Field booking | `organization_name`, `contact_phone`, `setup_layout`, kolom cancel/check-in/verifikasi | dihapus; `participant_count`, `room_setup`, `setup_note`; check-in & verifikasi jadi tabel sendiri | RoomBooking, CheckIn, ClassroomVerification |
| Check-in | kolom `checked_in_at` | tabel **`check_ins`** | CheckIn |
| Verifikasi GA | kolom `flagged_at`, `verified_*` | tabel **`classroom_verifications`** (result `IN_USE`/`EMPTY`, note) | ClassroomVerification |
| Auditorium | `booking_auditorium_details` (+ jumlah VIP, catatan) | `auditorium_requirements`: `catering_needed`, `musical_instruments`, `multimedia_needs`, `vip_guests` | AuditoriumRequirement |
| Vendor | `vendors` (banyak per booking, + telepon & jumlah pekerja) | `vendor_infos` (0..1 per booking): `vendor_company`, `pic_name`, `rules_confirmed`, `has_goods_in_out` | VendorInfo |
| Dokumen | `doc_type` huruf kecil, terhubung ke booking/banner/vendor | `document_type` sesuai DocumentType (`WORKER_ID`, `BANNER_APPROVAL_LETTER`, …), selalu ke `requests` | Document |
| Banner | ada `banner_size` | dihapus | FR-21, Activity UC-04, BannerRequest |
| Pelanggaran | `semester_id`, `sanction`, `recorded_by` | `confirmed_at`, **`sequence_no`**, `outcome` | Violation |
| Blacklist | `lifted_at`, `lifted_by` | dihapus; `semester_config_id` wajib | Blacklist, SemesterConfig |
| Email log | `email_logs` (+ alamat penerima) | `notifications` (penerima = user; tipe sesuai NotificationType) | Notification |
| Ruangan | tabel `buildings`, `room_facilities`; `length_m`, `width_m`, `open_time`, `close_time`, `max_duration_minutes` | `building`, `dimensions`, `operating_hours`, `fixed_assets` sebagai teks; `facility_rules`, `lead_time_days`; status `UNDER_RENOVATION` | Room |
| Perlengkapan | `equipment` + `equipment_categories` | `equipment_items` (`standard_name`, `category` teks, `photo`) | EquipmentItem |
| Template form | `code`, `file_path`, `mime_type` | `template_name`, `document_type`, `file_name`, `uploaded_at` | FormTemplate |
| Enumerasi | tabel lookup tanpa kode | kolom `code` = konstanta Class Diagram (mis. `COMPUTER_LABORATORY`) | Enumerasi Class Diagram |
| Lain-lain | `system_settings`, `audit_logs` | dihapus (konstanta pindah ke `config.php`) | tidak ada di dokumen |

## 2. Perubahan karena data baru

- Master data diambil dari Excel versi bahasa Inggris: 31 fakultas/unit (FTI tidak ada lagi), 21 jenis event,
  22 aktivitas, 12 kategori ruangan, 26 ruangan ("UPH Garden", "Computer Laboratory B352"), 101 perlengkapan.
  Pemetaan kode ada di `pemetaan_data_excel.csv`.
- Foto dari zip terbaru (101 + 26 file). Item dengan placeholder "Image Not Found" tetap NULL.
- Layout 26 ruangan dibuat ulang dalam bahasa Inggris; `taman-uph.png` → `uph-garden.png`.
- Data demo ditulis ulang dalam bahasa Inggris, ditambah:
  - 1 user @gmail.com;
  - 1 user baru dengan profil belum lengkap;
  - 1 contoh verifikasi `IN_USE` tanpa penalti.

## 3. Ketidaksesuaian antar-dokumen yang sebaiknya kalian rapikan

1. **Ukuran banner:** Use Case Description (UC-04 langkah 5 & A-1, UC-11 S-5) masih menyebut *banner size*,
   padahal PRD FR-21, Activity Diagram UC-04, dan Class Diagram tidak. Database mengikuti Class Diagram (tanpa ukuran).
2. **Foto ruangan:** FR-03, FR-15, dan UC-13 menyebut *photo*, tetapi kelas `Room` belum punya atribut `photo`.
   Database tetap menyimpan `rooms.photo`; sebaiknya tambahkan atribut ini di Class Diagram.
3. **UC-13 S-1** menyebut *layout images* (jamak) dan *active status* untuk ruangan, sedangkan Class Diagram memakai
   satu `layoutImage` dan `status: RoomStatus`. Database mengikuti Class Diagram.
4. **Profil wajib:** UC-01 S-1 menyebut 3 field wajib (NPM/NIK, fakultas/unit, telepon), Activity Diagram UC-01
   menambahkan *study program*. Database membuat `study_program` opsional karena dosen/staf tidak punya prodi.
5. **Negosiasi setup:** UC-11 S-3 / A-3 punya respons "setuju / tidak setuju" dari Affected Requester, tetapi tidak
   ada kelasnya di Class Diagram. Database tidak menyimpannya; GA mencatat hasilnya di `status_histories.reason`.
   Jika ingin disimpan di sistem, perlu kelas baru (mis. `SetupNegotiation`).
6. **Atribut tambahan di database** yang belum ada di Class Diagram (boleh ditambahkan ke diagram supaya selaras):
   - `rooms.code`;
   - `form_templates.document_type`;
   - `notifications.error_message`;
   - kolom `code` pada tabel enumerasi;
   - tabel `banner_type_locations` dan `holidays`.
