-- Master produk sudah tersedia pada schema awal. Migrasi ini menyiapkan pilihan LINE.
-- Jalankan satu kali setelah schema.sql dan migrasi stok ruangan.

-- Nonaktifkan daftar mesin lama tanpa menghapus relasi laporan produksi terdahulu.
UPDATE machines SET is_active = 0;

-- Tambahkan pilihan LINE dengan kode tetap agar aman dijalankan ulang.
INSERT INTO machines (machine_code, machine_name, location, is_active)
VALUES
 ('LINE-1', 'LINE 1', 'Production Line', 1),
 ('LINE-2', 'LINE 2', 'Production Line', 1),
 ('LINE-3', 'LINE 3', 'Production Line', 1),
 ('LINE-4', 'LINE 4', 'Production Line', 1),
 ('LINE-5', 'LINE 5', 'Production Line', 1),
 ('LINE-6', 'LINE 6', 'Production Line', 1),
 ('LINE-AUTO', 'LINE AUTO', 'Production Line', 1)
ON DUPLICATE KEY UPDATE machine_name = VALUES(machine_name), location = VALUES(location), is_active = 1;
