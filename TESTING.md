# Checklist Uji Penerimaan – Stok Material Ruangan Screen

> Pengujian integrasi membutuhkan MySQL/MariaDB aktif dan migration sudah dijalankan. Checklist ini disediakan agar alur dapat diuji pada database project pengguna.

## Persiapan
1. Backup database dan folder project.
2. Pastikan migration `database/migrations/20261207_screen_room_inventory.sql` sukses.
3. Buat master material contoh: `MAT-TEST`, nama `Screen Cleaner`, satuan `liter`, stok minimum `2`.
4. Pastikan saldo awal pada Stok Material Ruangan adalah `0`.

## Skenario transaksi
1. **Penerimaan:** masukkan 10 liter dari gudang utama. Saldo ruangan harus menjadi 10 liter dan satu transaksi `in` tercatat.
2. **Pemakaian aktivitas:** buat aktivitas Pembersihan Screen Mesin Printing dan gunakan 2 liter Screen Cleaner. Saldo harus menjadi 8 liter; tabel aktivitas dan riwayat transaksi harus menunjukkan pemakaian 2 liter.
3. **Multi-material:** tambahkan material kedua pada aktivitas yang sama. Kedua material harus berkurang sesuai jumlah masing-masing.
4. **Validasi stok:** coba gunakan jumlah melebihi saldo. Penyimpanan harus gagal dan saldo serta aktivitas tidak berubah.
5. **Validasi jumlah:** coba nilai 0 atau negatif. Form/browser dan server harus menolak.
6. **Edit aktivitas:** ubah pemakaian Screen Cleaner dari 2 menjadi 3 liter. Saldo akhir harus 7 liter, bukan 5 liter atau 8 liter; riwayat menampilkan pengembalian koreksi dan pemakaian terbaru.
7. **Hapus aktivitas:** hapus aktivitas uji. Saldo harus kembali menjadi 10 liter dan transaksi `return` tercatat.
8. **Pengeluaran manual:** catat 1 liter keluar ruangan. Saldo menjadi 9 liter.
9. **Notifikasi minimum:** atur stok minimum 9 liter. Saldo 9 liter harus memunculkan peringatan stok minimum.
10. **Submit ganda:** kirim ulang payload form yang sama. Token submit dan unique key harus menolak transaksi duplikat.
11. **Validasi hapus master:** master yang memiliki saldo atau riwayat tidak boleh dihapus.
12. **Pencarian/filter:** cari kode/nama dan filter kategori pada halaman Stok Material Ruangan.

## Batas verifikasi pada paket ini
Pemeriksaan statis PHP (`php -l`) dilakukan pada seluruh file PHP. Uji transaksi database end-to-end belum dapat dijalankan di lingkungan build karena tidak tersedia server MySQL/MariaDB maupun driver PDO database. Jalankan checklist di atas pada XAMPP sebelum dipakai di operasional.


## Master Produk dan Line Produksi
- [ ] Tambahkan produk baru dari menu Master Produk.
- [ ] Pastikan produk baru muncul pada pilihan Produk di form Laporan Produksi.
- [ ] Ubah nama/kode produk dan pastikan perubahan terlihat di daftar master.
- [ ] Produk yang sudah digunakan laporan tidak dapat dihapus.
- [ ] Pilihan Line pada form Laporan Produksi hanya menampilkan LINE 1, LINE 2, LINE 3, LINE 4, LINE 5, LINE 6, dan LINE AUTO.
- [ ] Simpan laporan dengan salah satu Line dan pastikan nama Line muncul di tabel laporan.
