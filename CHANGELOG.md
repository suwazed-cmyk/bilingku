# Catatan perubahan Bilingku (edisi hosting)

Edisi PHP untuk shared hosting, tanpa server database. Fiturnya mengikuti versi VPS (Node.js) dengan nomor versi yang sama.
Admin Settings › Pembaruan menampilkan poin-poin ini sebelum memperbarui.

## 4.7.0
- Edisi hosting baru: tampilan, menu, dan fitur sama dengan versi VPS 4.7.0, berjalan di PHP 7.4+ tanpa MySQL (SQLite, atau berkas JSON bila pdo_sqlite tidak ada)
- Harga pelanggan PPP ikut harga paket, masa aktif bulanan atau harian, dan Kebal bayar per pelanggan
- Kompatibel Mikhmon per router, Hapus otomatis bulanan di router, Hapus laporan dan voucher expired per rentang tanggal
- Notifikasi Telegram dari panel dan dari router (script terpisah bilingku-notif; script inti on-login tidak ditimpa)
- Admin Settings: Backup Otomatis harian (lewat Cron Job cPanel atau saat panel dibuka) dan Pembaruan satu klik dari GitHub
- Backup bisa dipulihkan bolak-balik antara versi hosting dan versi VPS, termasuk akun admin
