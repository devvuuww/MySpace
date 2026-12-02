-- =====================================================================
-- 06_update_foto_ruangan.sql  (versi 2)
-- Foto ruangan dari tim (zip "Database Pictures Equipment & Rooms"), tersimpan di assets/img/rooms/.
-- Item yang fotonya masih placeholder "Image Not Found" dibiarkan NULL -> website menampilkan
-- assets/img/placeholder.jpg. Jika nanti ada foto asli: simpan dengan nama yang sama, hapus tanda --
-- pada baris item tersebut, lalu jalankan ulang file ini.
-- =====================================================================
SET NAMES utf8mb4;
UPDATE rooms SET photo = 'assets/img/rooms/b112.jpg' WHERE id = 1;  -- B112 Pelita Hall
-- UPDATE rooms SET photo = 'assets/img/rooms/b139.jpg' WHERE id = 2;  -- B139 Classroom B139 (PLACEHOLDER)
-- UPDATE rooms SET photo = 'assets/img/rooms/b210a.jpg' WHERE id = 3;  -- B210A Theory Classroom B210A (PLACEHOLDER)
-- UPDATE rooms SET photo = 'assets/img/rooms/b210b.jpg' WHERE id = 4;  -- B210B Theory Classroom B210B (PLACEHOLDER)
-- UPDATE rooms SET photo = 'assets/img/rooms/b210c.jpg' WHERE id = 5;  -- B210C Theory Classroom B210C (PLACEHOLDER)
-- UPDATE rooms SET photo = 'assets/img/rooms/b210d.jpg' WHERE id = 6;  -- B210D Theory Classroom B210D (PLACEHOLDER)
-- UPDATE rooms SET photo = 'assets/img/rooms/b210e.jpg' WHERE id = 7;  -- B210E Theory Classroom B210E (PLACEHOLDER)
-- UPDATE rooms SET photo = 'assets/img/rooms/b256.jpg' WHERE id = 8;  -- B256 Theory Classroom B256 (PLACEHOLDER)
UPDATE rooms SET photo = 'assets/img/rooms/b301.jpg' WHERE id = 9;  -- B301 Fine Arts Lab
UPDATE rooms SET photo = 'assets/img/rooms/b309.jpg' WHERE id = 10;  -- B309 Theory Classroom B309
UPDATE rooms SET photo = 'assets/img/rooms/b325.jpg' WHERE id = 11;  -- B325 Theory Classroom B325
UPDATE rooms SET photo = 'assets/img/rooms/b328.jpg' WHERE id = 12;  -- B328 Theory Classroom B328
UPDATE rooms SET photo = 'assets/img/rooms/b332.jpg' WHERE id = 13;  -- B332 Theory Classroom B332
UPDATE rooms SET photo = 'assets/img/rooms/b333a.jpg' WHERE id = 14;  -- B333A Theory Classroom B333A
UPDATE rooms SET photo = 'assets/img/rooms/myc-mpr.jpg' WHERE id = 15;  -- MYC-MPR MYC Multi-Purpose Room
UPDATE rooms SET photo = 'assets/img/rooms/gc61.jpg' WHERE id = 16;  -- GC61 Grand Chapel 6th Floor
UPDATE rooms SET photo = 'assets/img/rooms/d501.jpg' WHERE id = 17;  -- D501 Concert Hall
UPDATE rooms SET photo = 'assets/img/rooms/d502.jpg' WHERE id = 18;  -- D502 Seminar Hall
UPDATE rooms SET photo = 'assets/img/rooms/d503.jpg' WHERE id = 19;  -- D503 Breakout Room
-- UPDATE rooms SET photo = 'assets/img/rooms/hp201.jpg' WHERE id = 20;  -- HP201 HOPE 2 (PLACEHOLDER)
UPDATE rooms SET photo = 'assets/img/rooms/hp401.jpg' WHERE id = 21;  -- HP401 HOPE 4
UPDATE rooms SET photo = 'assets/img/rooms/uph-garden.jpg' WHERE id = 22;  -- UPH-GARDEN UPH Garden
UPDATE rooms SET photo = 'assets/img/rooms/lobby-b.jpg' WHERE id = 23;  -- LOBBY-B Lobby B
UPDATE rooms SET photo = 'assets/img/rooms/lobby-d.jpg' WHERE id = 24;  -- LOBBY-D Lobby D
UPDATE rooms SET photo = 'assets/img/rooms/lobby-f.jpg' WHERE id = 25;  -- LOBBY-F Lobby F
-- UPDATE rooms SET photo = 'assets/img/rooms/b352.jpg' WHERE id = 26;  -- B352 Computer Laboratory B352 (PLACEHOLDER)
