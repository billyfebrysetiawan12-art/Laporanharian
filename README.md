# Screen Manufacturing Management System

Aplikasi operasional departemen Screen berbasis PHP Native, PDO, MySQL/MariaDB, HTML, CSS, dan JavaScript.

## Kebutuhan
- PHP 8.1+ (PDO MySQL)
- MySQL 5.7+ atau MariaDB yang mendukung InnoDB
- XAMPP / Apache

## Instalasi awal
1. Ekstrak folder `screen_manufacturing_system` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buat database `screen_manufacturing` melalui phpMyAdmin.
4. Import `database/schema.sql` untuk membuat tabel dasar.
5. Setelah itu, import `database/migrations/20261207_screen_room_inventory.sql` satu kali agar tabel stok ruangan dan relasi pemakaian aktivitas dibuat.
6. Periksa `config/database.php` (default XAMPP: host `localhost`, user `root`, password kosong, database `screen_manufacturing`).
7. Buka `http://localhost/screen_manufacturing_system/setup_admin.php` satu kali untuk membuat akun administrator awal.
8. Login melalui `http://localhost/screen_manufacturing_system/login.php`.
9. Hapus `setup_admin.php` setelah akun berhasil dibuat dan ganti password awal.

## Pembaruan dari project/database lama
1. Backup database terlebih dahulu melalui phpMyAdmin (Export > Quick > SQL).
2. Salin folder project baru ke `C:\xampp\htdocs\screen_manufacturing_system` setelah membuat backup folder lama.
3. Buka phpMyAdmin, pilih database `screen_manufacturing` yang sudah digunakan.
4. Pilih menu Import dan jalankan file `database/migrations/20261207_screen_room_inventory.sql`.
5. Migration ini menambahkan deskripsi master material dan tabel `screen_material_stock`, `screen_material_transactions`, serta `activity_material_usages`, dan kolom token anti-submit ganda. Migration tidak menghapus tabel/data lama.
6. Saldo awal `screen_material_stock` sengaja dibuat 0 untuk semua material lama. Angka `materials.stock_qty` lama tidak disalin karena tidak dapat dipastikan sebagai stok ruangan Screen.
7. Masukkan saldo fisik ruangan melalui menu **Stok Material Ruangan > Material masuk ke ruangan** setelah diverifikasi dengan stok fisik.
8. Pastikan nilai `BASE_URL` pada `config/app.php` sesuai nama folder project jika berbeda.

## Akun awal
Dibuat melalui halaman setup:
- Username: `admin`
- Password awal: `Admin@123`

Segera ganti password setelah login. Hapus `setup_admin.php` setelah penggunaan pertama.

## Modul aktif
- Dashboard dan ringkasan produksi / stok material ruangan
- Laporan produksi
- Aktivitas harian dengan pemakaian beberapa material per aktivitas
- Master material (tambah, edit, hapus tervalidasi)
- Stok Material Ruangan: material masuk, material keluar, saldo aktual, filter, riwayat, dan notifikasi minimum
- Stok bingkai screen
- Login, session, CSRF untuk transaksi modul, prepared statements, dan audit transaksi persediaan

## Kebijakan stok
- `materials.stock_qty` dan `material_transactions` lama dipertahankan demi kompatibilitas dan tidak dipakai sebagai saldo ruangan.
- Saldo ruangan Screen hanya dibaca dari `screen_material_stock`.
- Pemakaian aktivitas disimpan pada `activity_material_usages` dan dicatat sebagai transaksi `use`.
- Edit aktivitas mengembalikan pemakaian sebelumnya ke saldo (transaksi `return`) sebelum menerapkan pemakaian terbaru.
- Hapus aktivitas mengembalikan seluruh material yang sebelumnya dipakai.
- Semua perubahan saldo berjalan di dalam database transaction dan mengunci baris stok (`SELECT ... FOR UPDATE`).
- Master material dengan stok atau riwayat transaksi tidak dapat dihapus.

## Navigasi
- WORKSPACE: Dashboard
- OPERASIONAL: Laporan Produksi
- MANAJEMEN SCREEN: Aktivitas Harian, Material & Pemakaian, Stok Material Ruangan, Stok Bingkai
- SISTEM: Keluar

Database Gambar dikeluarkan dari navigasi dan akses modul langsung dinonaktifkan. Data/tabel `screen_images` tidak dihapus.


## Master Produk dan Line Produksi

- Menu **Master Produk** digunakan untuk menambah, mengubah, dan menghapus master produk. Produk yang sudah tercatat pada laporan produksi tidak dapat dihapus agar histori tetap terjaga.
- Form **Laporan Produksi** mengambil pilihan produk langsung dari tabel `products`.
- Kolom pilihan yang sebelumnya bernama Mesin sekarang ditampilkan sebagai **Line**, dengan pilihan LINE 1 sampai LINE 6 dan LINE AUTO.
- Jalankan migrasi `database/migrations/20261207_product_master_and_lines.sql` satu kali setelah schema dan migrasi stok ruangan. Migrasi menonaktifkan mesin lama tanpa menghapusnya, sehingga nama mesin pada laporan historis tetap tersimpan.


## Master Produk dan Laporan Produksi

Produk tidak diisi otomatis oleh sistem. Administrator menambahkan sendiri setiap produk baru melalui menu **Master Produk** (atau tautan **Tambah / Kelola Produk** pada form Input Produksi). Setelah disimpan, produk langsung muncul pada pilihan Produk di form laporan produksi. Tabel `products` pada database awal sudah digunakan; tidak diperlukan migrasi tambahan khusus master produk.
