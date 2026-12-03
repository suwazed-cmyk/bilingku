# Catatan perubahan Bilingku

Garis besar setiap versi. Panel utama menampilkan poin-poin ini sebelum memperbarui.

## 4.8.7
- Menu samping: menu yang sedang dibuka kini berupa blok biru penuh dengan teks putih tebal, item menu sedikit lebih besar dan lega (termasuk sub menu)

## 4.8.6
- Kartu router di halaman Router diperkecil agar seukuran kartu lain di panel

## 4.8.5
- Halaman Router: kartu router baru yang lebih lega (nama, alamat, status VPN berwarna, kotak Sesi dan Hotspot, tombol Connect besar dengan Edit dan Hapus) serta kartu Tambah Router bergaris putus-putus

## 4.8.4
- Halaman masuk lebih ringkas: logo dan nama aplikasi, kolom Username dan Password, tombol Masuk; ikon mata untuk melihat sandi kini berada di dalam kolom Password

## 4.8.3
- Setelah menekan Ya pada konfirmasi, muncul pop-up loading ("Menghapus…" untuk hapus, "Memproses…" untuk tindakan lain) sampai hasilnya tampil
- Tombol muat ulang di dalam halaman dihapus; cukup tombol muat ulang di header, yang kini selalu mengambil data terbaru dari router (termasuk sinkron penjualan di Laporan)

## 4.8.2
- Dasbor ditata ulang dengan gaya gk-ui yang sama: grafik pendapatan 30 hari terakhir (Hotspot dan PPPoE per hari), perbandingan pendapatan dengan bulan lalu, serta bar online di KPI
- Kartu router lebih ringkas (jam, uptime, CPU, memory, HDD) di samping grafik traffic; Netwatch, scheduler, dan tunggakan dirangkum di kartu "Perlu diperhatikan"
- Baris bawah: voucher terlaris bulan ini, pembayaran terbaru, dan aktivitas router; semuanya menautkan ke halamannya

## 4.8.1
- Menu samping kini bertingkat: Hotspot, PPP, Laporan & Sistem, dan Pengaturan menjadi sub menu yang bisa dilipat; hanya grup halaman yang sedang dibuka yang terbuka, jadi menu tidak lagi punya bar gulir
- Menu halaman yang sedang dibuka kembali disorot di sidebar

## 4.8.0
- Tampilan baru mengikuti desain bersama gk-ui: sidebar navy dengan kelompok menu, header (pencarian di halaman, muat ulang, tema terang/gelap, bahasa, menu pengguna dengan Kembali ke panel), baris judul dengan tombol utama di kanan, lebar konten sama di semua halaman, tampilan menyesuaikan lebar layar tanpa geser ke samping
- Bahasa tampilan English (bawaan) dan Bahasa Indonesia, dipilih di header atau halaman masuk dan diingat di browser; semua menu, tombol, tabel, pop-up, dan pesan dari server ikut berganti
- Setiap tombol yang mengubah data menampilkan pop-up konfirmasi lalu pop-up hasil; notifikasi lonceng diganti kartu "Perlu diperhatikan" di Dasbor
- Dasbor hanya berisi ringkasan: KPI, hal yang perlu diperhatikan, router (sumber daya dan traffic), serta kartu ringkasan per halaman yang menautkan ke halamannya. Baris "Perlu diperhatikan" hanya menautkan ke halamannya; tombol Create Scheduler kini ada di halaman Pelanggan PPP
- Tampilan cetak voucher, kwitansi, dan tagihan tidak berubah

## 4.7.0
- Pemasangan mandiri sekali jalan: install.sh (Node.js 22, layanan systemd, firewall, HTTPS otomatis dengan Caddy bila diisi domain) dan perintah server bilingku (status, update, restart, logs, backup)
- Admin Settings: Pembaruan (periksa dan perbarui dari GitHub, aplikasi menyala ulang sendiri) dan Backup Otomatis harian (simpan 3–30 backup terakhir, unduh/hapus dari daftar)
- README ditulis ulang untuk pemasangan mandiri

## 4.6.0
- Notifikasi Telegram dari router: isolir otomatis, PPPoE tersambung/terputus, voucher login/logout (script terpisah bilingku-notif; script inti on-login tidak ditimpa)
- Notifikasi dari panel: pelanggan PPPoE baru dan isolir manual
- Hapus otomatis lebih mudah dipahami: "Hapus data N bulan sebelumnya, setiap tanggal X" dengan contoh bulan yang dihapus dan yang tetap ada

## 4.5.0
- Hapus otomatis per router: pilih simpan 1–12 bulan dan tanggal mulai menghapus; scheduler di router menghapus laporan dan voucher expired yang lebih lama setiap bulan (menggantikan "Simpan di router"), tetap jalan tanpa Telegram
- Menu Notifikasi Telegram: token bot, Chat ID, kirim tes, dan sakelar notifikasi voucher dibuat, pembayaran PPPoE, serta hasil hapus otomatis

## 4.4.0
- Pengaturan Kompatibel Mikhmon per router: aktif = pendapatan tetap terbaca di Mikhmon (catatan di router disimpan 1–12 bulan, bawaan 2); mati = catatan penjualan langsung dibersihkan dari router. Riwayat lengkap tetap di Bilingku
- Report: Hapus laporan per rentang tanggal (penjualan voucher beserta catatannya di router, dan/atau pembayaran PPPoE)
- User List: Hapus voucher expired berdasarkan rentang tanggal habis

## 4.3.0
- Harga pelanggan PPP ikut harga paket (PPP Profiles): ubah harga paket, semua pelanggannya ikut; tarif per pelanggan dihapus
- Masa aktif paket bulanan (jatuh tempo tanggal tetap) atau harian (sejumlah hari); paket harian yang telat bayar dihitung ulang dari hari bayar
- Kebal bayar per pelanggan (saat tambah maupun edit): harga paket tetap tampil, tanpa tagihan, tidak pernah diisolir; menggantikan NON Expired
- Kwitansi dan tagihan memakai variabel baru `$periode` (mis. "3 bulan" / "7 hari")

## 4.2.1
- Teks lebih kontras dan mudah dibaca

## 4.2.0
- Tampilan baru yang lebih rapi
