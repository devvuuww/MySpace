-- =====================================================================
-- 05_update_foto_perlengkapan.sql  (versi 2)
-- Foto perlengkapan dari tim (zip "Database Pictures Equipment & Rooms"), tersimpan di assets/img/equipment/.
-- Item yang fotonya masih placeholder "Image Not Found" dibiarkan NULL -> website menampilkan
-- assets/img/placeholder.jpg. Jika nanti ada foto asli: simpan dengan nama yang sama, hapus tanda --
-- pada baris item tersebut, lalu jalankan ulang file ini.
-- =====================================================================
SET NAMES utf8mb4;
UPDATE equipment_items SET photo = 'assets/img/equipment/001-roundtable-putih-diameter-120-150-cm.jpg' WHERE id = 1;  -- Roundtable Putih Diameter 120-150 cm
UPDATE equipment_items SET photo = 'assets/img/equipment/002-meja-plastik-putih.jpg' WHERE id = 2;  -- Meja Plastik Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/003-kursi-futura.jpg' WHERE id = 3;  -- Kursi Futura
UPDATE equipment_items SET photo = 'assets/img/equipment/004-kursi-sebel.jpg' WHERE id = 4;  -- Kursi Sebel
UPDATE equipment_items SET photo = 'assets/img/equipment/005-heater-20-l.jpg' WHERE id = 5;  -- Heater 20 L
UPDATE equipment_items SET photo = 'assets/img/equipment/006-partisi-kayu-hitam.jpg' WHERE id = 6;  -- Partisi Kayu Hitam
UPDATE equipment_items SET photo = 'assets/img/equipment/007-flip-chart.jpg' WHERE id = 7;  -- Flip Chart
UPDATE equipment_items SET photo = 'assets/img/equipment/008-cermin-160x60.jpg' WHERE id = 8;  -- Cermin 160x60
UPDATE equipment_items SET photo = 'assets/img/equipment/009-tiang-pembatas.jpg' WHERE id = 9;  -- Tiang Pembatas
UPDATE equipment_items SET photo = 'assets/img/equipment/010-mini-garden.jpg' WHERE id = 10;  -- Mini Garden
UPDATE equipment_items SET photo = 'assets/img/equipment/011-meja-kayu.jpg' WHERE id = 11;  -- Meja Kayu
UPDATE equipment_items SET photo = 'assets/img/equipment/012-kursi-tiffany-putih.jpg' WHERE id = 12;  -- Kursi Tiffany Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/013-dispenser.jpg' WHERE id = 13;  -- Dispenser
UPDATE equipment_items SET photo = 'assets/img/equipment/014-acrylic-scan.jpg' WHERE id = 14;  -- Acrylic Scan
UPDATE equipment_items SET photo = 'assets/img/equipment/015-papan-nama-table-segitiga-bening.jpg' WHERE id = 15;  -- Papan Nama Table Segitiga Bening
UPDATE equipment_items SET photo = 'assets/img/equipment/016-kabel-extension-hitam-kotak.jpg' WHERE id = 16;  -- Kabel Extension Hitam Kotak
UPDATE equipment_items SET photo = 'assets/img/equipment/017-kabel-extension-akreditasi-putih.jpg' WHERE id = 17;  -- Kabel Extension Akreditasi Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/018-karpet-abu-abu.jpg' WHERE id = 18;  -- Karpet Abu-Abu
UPDATE equipment_items SET photo = 'assets/img/equipment/019-terpal-biru.jpg' WHERE id = 19;  -- Terpal Biru
UPDATE equipment_items SET photo = 'assets/img/equipment/020-taplak-roundtable-biru.jpg' WHERE id = 20;  -- Taplak Roundtable Biru
UPDATE equipment_items SET photo = 'assets/img/equipment/021-taplak-meja-roundtable-biru.jpg' WHERE id = 21;  -- Taplak Meja Roundtable Biru
UPDATE equipment_items SET photo = 'assets/img/equipment/022-taplak-meja-logo-uph-biru.jpg' WHERE id = 22;  -- Taplak Meja Logo UPH Biru
UPDATE equipment_items SET photo = 'assets/img/equipment/023-taplak-meja-panjang-biru.jpg' WHERE id = 23;  -- Taplak Meja Panjang Biru
UPDATE equipment_items SET photo = 'assets/img/equipment/024-placemat-hitam.jpg' WHERE id = 24;  -- Placemat Hitam
UPDATE equipment_items SET photo = 'assets/img/equipment/025-placemat-panjang-hitam.jpg' WHERE id = 25;  -- Placemat Panjang Hitam
UPDATE equipment_items SET photo = 'assets/img/equipment/026-placemat-coklat.jpg' WHERE id = 26;  -- Placemat Coklat
UPDATE equipment_items SET photo = 'assets/img/equipment/027-napkin-putih-47cm.jpg' WHERE id = 27;  -- Napkin Putih 47cm
UPDATE equipment_items SET photo = 'assets/img/equipment/028-kain-merah.jpg' WHERE id = 28;  -- Kain Merah
UPDATE equipment_items SET photo = 'assets/img/equipment/029-napkin-putih-60x60cm.jpg' WHERE id = 29;  -- Napkin Putih 60x60cm
UPDATE equipment_items SET photo = 'assets/img/equipment/030-napkin-merah-50cm.jpg' WHERE id = 30;  -- Napkin Merah 50cm
UPDATE equipment_items SET photo = 'assets/img/equipment/031-kain-putih.jpg' WHERE id = 31;  -- Kain Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/032-napkin-hijau.jpg' WHERE id = 32;  -- Napkin Hijau
UPDATE equipment_items SET photo = 'assets/img/equipment/033-napkin-biru-50cm.jpg' WHERE id = 33;  -- Napkin Biru 50cm
UPDATE equipment_items SET photo = 'assets/img/equipment/034-placemat-panjang-merah.jpg' WHERE id = 34;  -- Placemat Panjang Merah
UPDATE equipment_items SET photo = 'assets/img/equipment/035-cover-kursi-putih.jpg' WHERE id = 35;  -- Cover Kursi Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/036-besek-bambu-anyaman.jpg' WHERE id = 36;  -- Besek Bambu Anyaman
UPDATE equipment_items SET photo = 'assets/img/equipment/037-skirting-cream-275x75cm.jpg' WHERE id = 37;  -- Skirting Cream 275x75cm
UPDATE equipment_items SET photo = 'assets/img/equipment/038-skirting-cream-415x74cm.jpg' WHERE id = 38;  -- Skirting Cream 415x74cm
UPDATE equipment_items SET photo = 'assets/img/equipment/039-skirting-putih.jpg' WHERE id = 39;  -- Skirting putih
UPDATE equipment_items SET photo = 'assets/img/equipment/040-skirting-merah-530x73cm.jpg' WHERE id = 40;  -- Skirting Merah 530x73cm
UPDATE equipment_items SET photo = 'assets/img/equipment/041-taplak-putih-skirting-2m.jpg' WHERE id = 41;  -- Taplak Putih Skirting 2m
UPDATE equipment_items SET photo = 'assets/img/equipment/042-skirting-gold-glossy-485x74.jpg' WHERE id = 42;  -- Skirting Gold Glossy 485x74
UPDATE equipment_items SET photo = 'assets/img/equipment/043-tiang-signage-hitam-195cm.jpg' WHERE id = 43;  -- Tiang Signage Hitam 195cm
UPDATE equipment_items SET photo = 'assets/img/equipment/044-level-panggung-merah-120x80cm.jpg' WHERE id = 44;  -- Level Panggung Merah 120x80cm
UPDATE equipment_items SET photo = 'assets/img/equipment/045-karpet-hijau.jpg' WHERE id = 45;  -- Karpet Hijau
UPDATE equipment_items SET photo = 'assets/img/equipment/046-stand-flower-hitam-120cm.jpg' WHERE id = 46;  -- Stand Flower Hitam 120cm
UPDATE equipment_items SET photo = 'assets/img/equipment/047-teko-decanter-bening.jpg' WHERE id = 47;  -- Teko Decanter Bening
UPDATE equipment_items SET photo = 'assets/img/equipment/048-taplak-skirting-cream-55x77-cm.jpg' WHERE id = 48;  -- Taplak Skirting Cream 55x77 cm
UPDATE equipment_items SET photo = 'assets/img/equipment/049-kain-panjang-putih-8mx150cm.jpg' WHERE id = 49;  -- Kain Panjang Putih 8mx150cm
UPDATE equipment_items SET photo = 'assets/img/equipment/050-taplak-meja-roundtable-gold-167cm.jpg' WHERE id = 50;  -- Taplak Meja Roundtable Gold 167cm
-- UPDATE equipment_items SET photo = 'assets/img/equipment/051-kain-tiang-tenda-cream.jpg' WHERE id = 51;  -- Kain Tiang Tenda Cream (PLACEHOLDER)
-- UPDATE equipment_items SET photo = 'assets/img/equipment/052-taplak-akreditasi-putih-205x150cm.jpg' WHERE id = 52;  -- Taplak Akreditasi Putih 205x150cm (PLACEHOLDER)
UPDATE equipment_items SET photo = 'assets/img/equipment/053-skirting-putih-525x72cm.jpg' WHERE id = 53;  -- Skirting Putih 525x72cm
UPDATE equipment_items SET photo = 'assets/img/equipment/054-taplak-meja-panjang-merah-167cm.jpg' WHERE id = 54;  -- Taplak Meja Panjang Merah 167cm
-- UPDATE equipment_items SET photo = 'assets/img/equipment/055-center-piece-batik-177x30cm.jpg' WHERE id = 55;  -- Center Piece Batik 177x30cm (PLACEHOLDER)
-- UPDATE equipment_items SET photo = 'assets/img/equipment/056-taplak-logo-mou-dongker-177x167cm.jpg' WHERE id = 56;  -- Taplak Logo (MOU) Dongker 177x167cm (PLACEHOLDER)
UPDATE equipment_items SET photo = 'assets/img/equipment/057-kain-biru.jpg' WHERE id = 57;  -- Kain Biru
UPDATE equipment_items SET photo = 'assets/img/equipment/058-kain-runner-abu-abu-150x31cm.jpg' WHERE id = 58;  -- Kain Runner Abu-Abu 150x31cm
-- UPDATE equipment_items SET photo = 'assets/img/equipment/059-kain-atasan-skirting-hitam-kotak-228x145cm.jpg' WHERE id = 59;  -- Kain Atasan Skirting Hitam Kotak 228x145cm (PLACEHOLDER)
UPDATE equipment_items SET photo = 'assets/img/equipment/060-skirting-pudar-satin-putih-590x75cm.jpg' WHERE id = 60;  -- Skirting Pudar Satin Putih 590x75cm
UPDATE equipment_items SET photo = 'assets/img/equipment/061-taplak-meja-hitam-228x145cm.jpg' WHERE id = 61;  -- Taplak Meja Hitam 228x145cm
UPDATE equipment_items SET photo = 'assets/img/equipment/062-skirting-hitam-5m.jpg' WHERE id = 62;  -- Skirting Hitam 5m
UPDATE equipment_items SET photo = 'assets/img/equipment/063-cover-kursi-merah.jpg' WHERE id = 63;  -- Cover Kursi Merah
UPDATE equipment_items SET photo = 'assets/img/equipment/064-cover-kursi-broken-white.jpg' WHERE id = 64;  -- Cover Kursi Broken White
UPDATE equipment_items SET photo = 'assets/img/equipment/065-runner-batik-coklat-172x40.jpg' WHERE id = 65;  -- Runner Batik Coklat 172x40
UPDATE equipment_items SET photo = 'assets/img/equipment/066-cangkir-kopi-teh-putih.jpg' WHERE id = 66;  -- Cangkir Kopi Teh Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/067-mangkuk-mie-putih-14cm.jpg' WHERE id = 67;  -- Mangkuk Mie Putih 14cm
UPDATE equipment_items SET photo = 'assets/img/equipment/068-gelas-soup-cup-putih.jpg' WHERE id = 68;  -- Gelas Soup Cup Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/069-piring-besar-putih.jpg' WHERE id = 69;  -- Piring Besar Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/070-piring-snack-putih.jpg' WHERE id = 70;  -- Piring Snack Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/071-piring-snack-list-hitam-30cm.jpg' WHERE id = 71;  -- Piring Snack List Hitam 30cm
UPDATE equipment_items SET photo = 'assets/img/equipment/072-mangkuk-lebar-putih-18cm.jpg' WHERE id = 72;  -- Mangkuk Lebar Putih 18cm
UPDATE equipment_items SET photo = 'assets/img/equipment/073-mangkuk-puding-putih.jpg' WHERE id = 73;  -- Mangkuk Puding Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/074-piring-makan-putih-28cm.jpg' WHERE id = 74;  -- Piring Makan Putih 28cm
UPDATE equipment_items SET photo = 'assets/img/equipment/075-wadah-serbuk-bumbu-putih.jpg' WHERE id = 75;  -- Wadah Serbuk Bumbu Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/076-wadah-gula-putih-8cm.jpg' WHERE id = 76;  -- Wadah Gula Putih 8cm
UPDATE equipment_items SET photo = 'assets/img/equipment/077-poci-tea-putih-16cm.jpg' WHERE id = 77;  -- Poci Tea Putih 16cm
UPDATE equipment_items SET photo = 'assets/img/equipment/078-mangkuk-saus-kecil-bening-9cm.jpg' WHERE id = 78;  -- Mangkuk Saus Kecil Bening 9cm
-- UPDATE equipment_items SET photo = 'assets/img/equipment/079-gelas-jus-silver.jpg' WHERE id = 79;  -- Gelas Jus Silver (PLACEHOLDER)
UPDATE equipment_items SET photo = 'assets/img/equipment/080-garpu-sendok-silver.jpg' WHERE id = 80;  -- Garpu Sendok Silver
UPDATE equipment_items SET photo = 'assets/img/equipment/081-sendok-putih-20cm.jpg' WHERE id = 81;  -- Sendok Putih 20cm
UPDATE equipment_items SET photo = 'assets/img/equipment/082-wadah-saus-hitam-bundar-10cm.jpg' WHERE id = 82;  -- Wadah Saus Hitam Bundar 10cm
UPDATE equipment_items SET photo = 'assets/img/equipment/083-nampan-putih-35cm.jpg' WHERE id = 83;  -- Nampan Putih 35cm
UPDATE equipment_items SET photo = 'assets/img/equipment/084-mangkuk-sop-bening.jpg' WHERE id = 84;  -- Mangkuk Sop Bening
UPDATE equipment_items SET photo = 'assets/img/equipment/085-piring-bening-28cm.jpg' WHERE id = 85;  -- Piring Bening 28cm
UPDATE equipment_items SET photo = 'assets/img/equipment/086-piring-snack-kotak-bening.jpg' WHERE id = 86;  -- Piring Snack Kotak Bening
UPDATE equipment_items SET photo = 'assets/img/equipment/087-piring-pisin-bening.jpg' WHERE id = 87;  -- Piring Pisin Bening
UPDATE equipment_items SET photo = 'assets/img/equipment/088-mangkuk-zupa-soup-putih.jpg' WHERE id = 88;  -- Mangkuk Zupa Soup Putih
UPDATE equipment_items SET photo = 'assets/img/equipment/089-mangkuk-zupa-soup-bening.jpg' WHERE id = 89;  -- Mangkuk Zupa Soup Bening
UPDATE equipment_items SET photo = 'assets/img/equipment/090-gelas-goblet-putih-15cm.jpg' WHERE id = 90;  -- Gelas Goblet Putih 15cm
UPDATE equipment_items SET photo = 'assets/img/equipment/091-bnb-plate-putih-16cm.jpg' WHERE id = 91;  -- BNB Plate Putih 16cm
-- UPDATE equipment_items SET photo = 'assets/img/equipment/092-paralon-panjang.jpg' WHERE id = 92;  -- Paralon Panjang (PLACEHOLDER)
UPDATE equipment_items SET photo = 'assets/img/equipment/093-box-tissue-cream.jpg' WHERE id = 93;  -- Box Tissue Cream
-- UPDATE equipment_items SET photo = 'assets/img/equipment/094-bunga-bulat.jpg' WHERE id = 94;  -- Bunga Bulat (PLACEHOLDER)
-- UPDATE equipment_items SET photo = 'assets/img/equipment/095-bunga-panjang-40cm.jpg' WHERE id = 95;  -- Bunga Panjang 40cm (PLACEHOLDER)
-- UPDATE equipment_items SET photo = 'assets/img/equipment/096-bunga-panjang-60cm.jpg' WHERE id = 96;  -- Bunga Panjang 60cm (PLACEHOLDER)
-- UPDATE equipment_items SET photo = 'assets/img/equipment/097-taplak-meja-mou-biru.jpg' WHERE id = 97;  -- Taplak Meja MOU Biru (PLACEHOLDER)
UPDATE equipment_items SET photo = 'assets/img/equipment/098-single-sofa.jpg' WHERE id = 98;  -- Single Sofa
UPDATE equipment_items SET photo = 'assets/img/equipment/099-signage-outdoor-stainless.jpg' WHERE id = 99;  -- Signage Outdoor Stainless
UPDATE equipment_items SET photo = 'assets/img/equipment/100-mic.jpg' WHERE id = 100;  -- Mic
UPDATE equipment_items SET photo = 'assets/img/equipment/101-cup-teh-kopi-putih.jpg' WHERE id = 101;  -- Cup Teh/Kopi Putih
