# Bilingku — edisi hosting (PHP)

Billing PPPoE & Hotspot untuk MikroTik yang bisa dipasang di **shared hosting** (cPanel dan sejenisnya): voucher, paket, pelanggan, jatuh tempo, isolir otomatis, laporan penjualan, notifikasi Telegram.

Edisi ini adalah pasangan dari versi VPS (Node.js) di branch `main`. Tampilan, menu, dan fiturnya sama, nomor versinya sama, dan setiap pembaruan versi VPS ikut dibawa ke sini.

- **Tanpa MySQL.** Data panel disimpan di `data/bilingku.db` (SQLite). Bila hosting tidak punya `pdo_sqlite`, otomatis memakai berkas JSON di folder `data/`.
- **Data di router tetap di router.** Voucher, profil, dan secret disimpan di MikroTik; panel hanya mengaturnya lewat API.
- **Backup bolak-balik.** File backup dari versi hosting bisa dipulihkan di versi VPS, dan sebaliknya (termasuk akun admin).

## Kebutuhan

| | |
|---|---|
| PHP | 7.4 atau lebih baru (8.x dianjurkan) |
| Ekstensi | `pdo_sqlite` (dianjurkan), `zip` (backup & pembaruan), `curl`, `mbstring` |
| Koneksi keluar | ke port API router (bawaan 8728); ke `api.telegram.org` bila memakai notifikasi Telegram; ke `github.com` untuk pembaruan |
| Router | punya IP publik, atau dijangkau lewat VPN / port forwarding; jam router benar (aktifkan NTP client) |

Banyak shared hosting menutup koneksi keluar ke port selain 80/443. Tanyakan ke penyedia hosting bila router tidak bisa dihubungi (tombol **Ping** di form router membantu memeriksanya).

## Cara pasang (cPanel)

1. Unduh ZIP edisi hosting: <https://github.com/suwazed-cmyk/bilingku/archive/refs/heads/php-hosting.zip>
2. Di cPanel buka **File Manager**, masuk ke `public_html`, lalu **Upload** ZIP tadi dan **Extract**. Ganti nama foldernya, misalnya menjadi `bilingku`.
3. Pastikan folder `bilingku/data` bisa ditulis (izin 755; bila gagal, 775).
4. Di **Select PHP Version**, pilih PHP 8.x dan pastikan ekstensi `pdo_sqlite`, `zip`, `curl`, dan `mbstring` tercentang.
5. Buka `https://domain-anda/bilingku/`, buat akun admin, lalu **Tambah Router**.

Di MikroTik, aktifkan API dan buat pengguna khusus panel. Batasi hanya dari IP hosting:

```
/ip service set api disabled=no address=IP.HOSTING.ANDA/32
/user add name=bilingku group=full password=SANDI-KUAT address=IP.HOSTING.ANDA/32
```

## Cron Job (backup otomatis harian)

Backup otomatis diatur di **Admin Settings › Backup Otomatis**. Backup dibuat saat panel dibuka setelah jam yang dipilih. Supaya tetap berjalan walau panel tidak dibuka, tambahkan Cron Job di cPanel, sekali tiap jam:

```
wget -q -O /dev/null "https://domain-anda/bilingku/cron.php?key=KUNCI"
```

Alamat lengkap beserta kuncinya tertera di halaman Admin Settings. Kunci itu rahasia; jangan dibagikan.

Hapus otomatis laporan dan voucher expired, isolir PPPoE, masa aktif voucher, dan notifikasi Telegram dari router berjalan **di router** (scheduler dan script MikroTik), jadi tidak butuh Cron Job.

## Pembaruan

- **Dari panel:** Admin Settings › Pembaruan › *Periksa pembaruan*, lalu *Perbarui sekarang*. Panel mengunduh ZIP branch ini dari GitHub dan menimpa berkas aplikasi. Folder `data/` dan logo unggahan tidak disentuh.
- **Manual:** unduh ZIP terbaru (alamat di atas), unggah, lalu timpa semua berkas **kecuali** folder `data/`.

Unduh backup dulu sebelum memperbarui.

## Pindah dari / ke versi VPS

1. Di versi asal: Admin Settings › Backup & Restore › **Unduh File Backup (.zip)**.
2. Di versi tujuan: Admin Settings › Backup & Restore › **Restore**.

Akun admin, router, pelanggan, pembayaran, penjualan voucher, template, dan logo ikut pindah. Login admin memakai kata sandi yang sama.

## Keamanan

- Folder `data/`, `inc/`, `pages/`, `bin/` tidak bisa dibuka dari web (`.htaccess` untuk Apache/LiteSpeed, `router.php` untuk server PHP bawaan).
- Folder `data/` **tidak ikut repo**: berisi akun admin, login router, data pelanggan, dan penjualan. Simpan backup di tempat yang aman.
- Token bot Telegram diisi lewat menu **Notifikasi Telegram**, tidak pernah ditulis di kode. Bila token pernah tersebar, buat token baru di @BotFather (*Revoke current token*).

## Mencoba di komputer sendiri

```
php -S 127.0.0.1:8080 router.php
```

lalu buka <http://127.0.0.1:8080/>.
