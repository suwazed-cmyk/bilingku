# Bilingku

Billing PPPoE & Hotspot untuk MikroTik: paket, pelanggan, jatuh tempo, isolir otomatis, pembayaran, voucher, laporan, dan notifikasi Telegram.

- **Node.js tanpa dependensi npm.** Database SQLite bawaan Node.js 22.13+ (`node:sqlite`).
- **Router lewat API MikroTik** (RouterOS v6 dan v7). Data voucher, profil, dan secret tetap di router.
- **Bisa berdiri sendiri**, atau dipasang sebagai aplikasi di panel [Gerbangku](https://github.com/suwazed-cmyk/gerbangku).

## Fitur utama

- **PPPoE:** harga dan masa aktif ikut paket (bulanan dengan tanggal tetap, atau harian), kebal bayar per pelanggan, isolir otomatis dengan halaman pemberitahuan, pembayaran banyak pelanggan sekaligus, kwitansi dan tagihan.
- **Hotspot:** generate dan cetak voucher, user profile (harga, masa aktif), Expire Monitor, laporan penjualan.
- **Hapus otomatis bulanan** laporan dan voucher expired lama di router, berjalan di router sendiri.
- **Notifikasi Telegram** dari panel (voucher dibuat, pembayaran, pelanggan baru) dan dari router (PPPoE tersambung/terputus, isolir otomatis, voucher login/logout).
- **Backup otomatis harian** di server, pembaruan aplikasi dari halaman Admin Settings.

## Pasang (mandiri)

Butuh VPS **Ubuntu 22.04/24.04 atau Debian 11/12**. Login sebagai root (atau pakai `sudo`), lalu jalankan:

```
curl -fsSL https://raw.githubusercontent.com/suwazed-cmyk/bilingku/main/install.sh | sudo bash
```

Penginstal akan bertanya dua hal:

1. **Port** (bawaan `8092`).
2. **Domain** untuk HTTPS, boleh dikosongkan. Bila diisi (mis. `billing.contoh.com`), Caddy dipasang dan sertifikat HTTPS dibuat otomatis. Arahkan DNS domain ke IP VPS lebih dulu.

Setelah selesai, buka alamat yang ditampilkan (`http://IP-VPS:8092` atau `https://domain-anda`), buat akun admin, lalu tambahkan router.

Yang dipasang: Node.js 22, kode Bilingku di `/opt/bilingku`, pengguna sistem `bilingku`, layanan systemd `bilingku` (menyala otomatis saat VPS restart), port di firewall ufw bila aktif, dan perintah `bilingku`.

Tanpa pertanyaan: `sudo bash install.sh --port 8092 --domain billing.contoh.com --yes`

## Hubungkan router MikroTik

Di MikroTik, aktifkan API dan batasi hanya dari IP VPS:

```
/ip service set api disabled=no address=IP-VPS/32
/user add name=bilingku group=full password=SANDI-KUAT address=IP-VPS/32
```

Lalu di Bilingku: **Settings → Router → Tambah Router**, isi alamat `IP-ROUTER:8728`, username, dan password tadi. Router di balik NAT bisa dihubungkan lewat VPN (L2TP, WireGuard, ZeroTier) ke VPS.

## Perintah di server

| Perintah | Fungsi |
|---|---|
| `bilingku status` | keadaan layanan dan versi |
| `sudo bilingku update` | perbarui dari GitHub lalu jalankan ulang |
| `sudo bilingku restart` | jalankan ulang |
| `bilingku logs` | lihat log (Ctrl+C untuk keluar) |
| `sudo bilingku backup` | buat backup sekarang |

Pembaruan juga bisa dari **Admin Settings → Pembaruan** (Periksa pembaruan, lalu Perbarui sekarang).

## Backup

- **Admin Settings → Backup Otomatis:** backup harian pada jam yang dipilih, menyimpan 3/7/14/30 backup terakhir di `/opt/bilingku/data/backup`. Bisa diunduh dari daftar di halaman yang sama.
- **Admin Settings → Backup & Restore:** unduh atau pulihkan file backup `.zip`.
- Simpan juga salinan di luar VPS sesekali. Backup berisi login router dan data pelanggan, jadi simpan di tempat yang aman.

## Sebagai aplikasi Gerbangku

Di panel [Gerbangku](https://github.com/suwazed-cmyk/gerbangku): menu **Aplikasi → Bilingku → Pasang**. Panel mengunduh repo ini, menjalankan layanannya, dan membukanya lewat alamat panel (mis. `/billing/`). Router bisa dipilih langsung dari daftar router panel (lewat VPN). Pembaruan dilakukan dari menu Aplikasi di panel.

## Jalankan manual (pengembangan)

```
node --disable-warning=ExperimentalWarning server.js
```

Environment: `PORT` (bawaan 8092), `HOST` (bawaan 127.0.0.1), `DATA_DIR` (bawaan `./data`).

## Pindah dari versi PHP

- Akun admin lama tetap bisa login. Saat login pertama, hash kata sandi lama diverifikasi sekali (lewat `php` atau `python3` bila ada) lalu diganti ke scrypt.
- Login router, pelanggan, pembayaran, penjualan, template, dan logo terbawa otomatis. Backup `.zip` dari versi PHP bisa di-restore di versi ini.
- Semua sesi lama berakhir: login ulang sekali.

Versi PHP terakhir (3.5.7, untuk shared hosting) tersimpan di branch `php-lama`.

## Keamanan

- Folder `data/` **tidak ikut repo**: berisi akun admin, login router (terenkripsi), data pelanggan, penjualan, dan backup.
- Hanya folder `assets/` yang bisa dibuka dari web; halaman isolir pelanggan (`isopage.php?r=…`) tanpa login dan tanpa script.
- Logout otomatis setelah 1 jam tanpa aktivitas, batas 5x salah login per 15 menit, CSRF di semua formulir.
- Bila dibuka lewat internet, pakai domain dengan HTTPS (pilihan domain di penginstal).

## Lisensi

GPL-2.0.
