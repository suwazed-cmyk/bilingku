// Bahasa tampilan Bilingku: English (bawaan) atau Bahasa Indonesia, disimpan di browser (localStorage "bk.lang").
// Teks sumber di halaman (dari server dan dari JS) sebagian besar berbahasa Indonesia, sebagian istilah berbahasa Inggris.
// Mode English: teks Indonesia diterjemahkan lewat kamus EN + pola PE. Mode Indonesia: label berbahasa Inggris
// diterjemahkan lewat kamus ID + pola PI. Istilah MikroTik/Mikhmon (Hotspot, PPP, Profile, Uptime, Validity, …) dibiarkan.
// Kalimat yang dipotong elemen inline (<b>, <code>, <a>, …) diterjemahkan utuh dengan penanda {0}, {1}, …
// Teks yang tampil belakangan (pop-up, isi dari fetch) ikut diterjemahkan lewat MutationObserver.
(function () {
  var lang = "en";
  try { lang = localStorage.getItem("bk.lang") || "en"; } catch (e) { /* abaikan */ }
  if (lang !== "id") lang = "en";
  var de = document.documentElement;
  de.lang = lang;

  // ---------------- nama bulan & hari ----------------
  var BLN = { Januari: "January", Februari: "February", Maret: "March", April: "April", Mei: "May", Juni: "June", Juli: "July", Agustus: "August", September: "September", Oktober: "October", November: "November", Desember: "December" };
  var MO = "(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)";
  var mo = function (s) { return String(s).replace(new RegExp("\\b" + MO + "\\b", "g"), function (m) { return BLN[m]; }); };
  var dur = function (s) { return String(s).replace(/(\d+) tahun/g, function (a, n) { return n + (n === "1" ? " year" : " years"); }).replace(/(\d+) bulan/g, function (a, n) { return n + (n === "1" ? " month" : " months"); }).replace(/(\d+) hari/g, function (a, n) { return n + (n === "1" ? " day" : " days"); }); };
  var pl = function (n, one, many) { return n + " " + (String(n).replace(/\./g, "") === "1" ? one : many); };

  // ================= EN: Indonesia → English =================
  var EN = {
    // kerangka, menu, header
    "Ringkasan": "Overview", "Dasbor": "Dashboard", "Daftar User": "User List", "Generate Voucher": "Generate Vouchers",
    "Pelanggan PPP": "PPP Customers", "Pembayaran PPP": "PPP Payments", "Laporan": "Reports", "Laporan & Sistem": "Reports & System",
    "Pengaturan": "Settings", "Pengaturan Admin": "Admin Settings", "Notifikasi Telegram": "Telegram Notifications", "Upload Logo": "Upload Logo",
    "Tentang": "About", "Kembali ke panel": "Back to panel", "Keluar": "Sign out", "Muat ulang": "Reload", "Tema terang/gelap": "Light/dark theme",
    "Tampilkan/sembunyikan menu": "Show/hide menu", "Menu utama": "Main menu", "Pilih router": "Select router", "Kelola router": "Manage routers",
    "Cari…": "Search…", "Cari": "Search", "Cari di halaman ini…": "Search this page…", "Tidak ditemukan": "Nothing found", "Buka menu": "Open menu",
    "Halaman ini": "This page", "Cari di semua data:": "Search all data:", "Cari di semua data: ": "Search all data: ", "Router terhubung": "Router connected",
    "Router tidak terhubung": "Router not connected", "Terhubung": "Connected", "Status belum diketahui": "Status unknown", "Tidak terhubung": "Not connected",
    "Language / Bahasa": "Language / Bahasa", "Kembali": "Back", "Halaman tidak ditemukan": "Page not found", "Ke Dashboard": "Go to dashboard",
    "Alamat tidak ada di panel ini. Mungkin salah ketik atau tautannya sudah lama.": "This address does not exist in this panel. It may be mistyped or the link is outdated.",
    "Periksa router": "Check router", "Panel": "Panel", "Pelanggan & tagihan": "Customers & billing",
    // pop-up
    "Batal": "Cancel", "Ya": "Yes", "Konfirmasi": "Confirm", "Lanjutkan tindakan ini?": "Continue with this action?", "Berhasil": "Done", "Gagal": "Failed",
    "Perhatian": "Warning", "Perubahan sudah diterapkan.": "The change has been applied.", "Tutup": "Close", "Ya, hapus": "Yes, delete", "Ya, reboot": "Yes, reboot",
    "Ya, simpan": "Yes, save", "Hapus": "Delete", "Simpan": "Save", "Tambah": "Add", "Pilih": "Select", "Bayar": "Pay", "Blokir": "Block", "Putuskan": "Disconnect",
    // masuk / buat akun
    "Masuk": "Sign in", "Masuk untuk melanjutkan.": "Sign in to continue.", "Nama pengguna": "Username", "Kata sandi": "Password", "Ulangi kata sandi": "Repeat password",
    "Buat akun": "Create account", "Buat akun admin": "Create admin account", "Buat akun admin untuk panel ini.": "Create the admin account for this panel.",
    "Lihat kata sandi": "Show password", "Buat kata sandi acak": "Generate random password",
    // dasbor
    "Voucher hotspot": "Hotspot vouchers", "Menunggak": "Overdue", "Pendapatan bulan ini": "Revenue this month", "Perlu diperhatikan": "Needs attention",
    "Diurutkan dari yang paling mendesak": "Most urgent first", "Semua normal": "All normal", "AMAN": "OK", "PENTING": "URGENT", "PERIKSA": "CHECK",
    "Tidak ada tunggakan, tidak ada yang segera jatuh tempo, dan scheduler isolir terpasang.": "No overdue customers, nothing due soon, and the isolation scheduler is installed.",
    "Router": "Router", "Tanggal": "Date", "Jam": "Time", "Zona waktu": "Time zone", "Dari setiap halaman": "From each page", "Lihat semua →": "View all →",
    "Voucher": "Vouchers", "Sedang online": "Online now", "Terjual bulan ini": "Sold this month", "Pelanggan": "Customers", "Segera jatuh tempo": "Due soon",
    "vs bulan lalu": "vs last month", "Belum ada pembanding bulan lalu": "No data from last month to compare", "Pendapatan 30 hari terakhir": "Revenue, last 30 days",
    "Laporan →": "Reports →", "Rata-rata per hari": "Daily average", "Belum ada pendapatan dalam 30 hari terakhir.": "No revenue in the last 30 days.",
    "Diperbarui setiap 3 detik": "Updated every 3 seconds", "Voucher terlaris": "Best-selling vouchers", "Belum ada voucher terjual bulan ini.": "No vouchers sold this month yet.",
    "Pembayaran terbaru": "Latest payments", "Belum ada pembayaran PPPoE.": "No PPPoE payments yet.", "Aktivitas router": "Router activity",
    "Log hotspot & PPP terbaru": "Latest hotspot & PPP log",
    "Pembayaran bulan ini": "Payments this month", "Nilai bulan ini": "Value this month", "Tunggakan": "Arrears", "Hari ini": "Today", "Bulan ini": "This month",
    "Host dipantau": "Monitored hosts", "Scheduler di router": "Schedulers on router", "Belum ada catatan hotspot atau PPP.": "No hotspot or PPP entries yet.",
    "Pelanggan menunggak": "Overdue customers", "Scheduler PPP belum terpasang": "PPP scheduler not installed", "Log tidak bisa dimuat.": "The log could not be loaded.",
    "Pemberitahuan": "Notifications", "Tidak ada pemberitahuan.": "No notifications.",
    // umum
    "Aksi lain": "More actions", "Aktif": "Active", "Alamat": "Address", "Aplikasi": "Application", "Baru": "New", "Belum diatur": "Not set", "Belum dibayar": "Unpaid",
    "Belum bayar": "Unpaid", "Belum dipakai": "Unused", "Belum login": "Not logged in", "Berlaku": "Applies", "Bulan": "Month", "Bulan berikutnya": "Next month",
    "Bulan sebelumnya": "Previous month", "Bulanan": "Monthly", "Dari": "From", "Sampai": "To", "Dari panel": "From the panel", "Dari router": "From the router",
    "Data pelanggan": "Customer data", "Detail": "Details", "Domain": "Domain", "Filter": "Filter", "Hapus saringan": "Clear filter", "Harga": "Price",
    "Harga paket": "Package price", "Harga per bulan": "Price per month", "Harga per periode": "Price per period", "Harian (dihitung per hari)": "Daily (counted per day)",
    "Bulanan (jatuh tempo tanggal tetap)": "Monthly (fixed due date)", "Informasi": "Information", "Jenis": "Type", "Jumlah hari": "Number of days",
    "Jumlah transaksi": "Transactions", "Kegunaan": "Purpose", "Keterangan": "Notes", "Kolom": "Columns", "Koneksi": "Connection", "Lokasi": "Location",
    "Mati": "Off", "Menu": "Menu", "Nama": "Name", "Nama pelanggan": "Customer name", "Nama hotspot": "Hotspot name", "Nomor WhatsApp": "WhatsApp number",
    "Nomor voucher": "Voucher number", "Pemakaian": "Usage", "Pemakaian Bandwidth": "Bandwidth usage", "Pembayaran": "Payment", "Pembaruan": "Updates",
    "Perangkat": "Device", "Periode": "Period", "Petunjuk": "Guide", "Pilihan cepat": "Quick picks", "Profil": "Profile", "Riwayat": "History",
    "Riwayat pembayaran": "Payment history", "Satuan": "Unit", "Semua": "All", "Semua bulan": "All months", "Semua comment": "All comments", "Semua profil": "All profiles",
    "Semua topik": "All topics", "Sesi": "Session", "Setelah bayar": "After payment", "Siap dipakai": "Ready to use", "Tagihan": "Bill", "Tampilan": "Appearance",
    "Tanggal Daftar": "Registered", "Tanggal daftar": "Registration date", "Telah bayar": "Paid", "Tiket": "Ticket", "Topik": "Topic", "Total dibayar": "Total paid",
    "Total semua": "Grand total", "Total semua pembayaran": "Total of all payments", "Total voucher": "Total vouchers", "Ukuran": "Size", "Versi": "Version",
    "Versi terpasang": "Installed version", "Waktu yang tepat": "Best time", "Warna per Harga": "Color by Price", "Yang bisa dilakukan": "What it does",
    "opsional": "optional", "belum diisi": "not set", "Manual": "Manual", "Otomatis": "Automatic", "Ikut profil": "Follow profile", "Kosongkan bila tidak diganti": "Leave empty to keep",
    "Tanpa tagihan": "No bill", "Tidak dihapus otomatis": "Not deleted automatically", "Hitam Putih": "Black & White", "Klasik": "Classic", "Standar": "Standard",
    "Standar (dipakai)": "Standard (in use)", "Kompatibel": "Compatible", "Kompatibel Mikhmon": "Mikhmon compatible", "Kartu voucher standar": "Standard voucher card",
    "Ringkas, cocok untuk thermal": "Compact, suits thermal printers", "Voucher dengan kode QR": "Voucher with QR code", "Bila ingin": "Optional",
    "Pilih tanggal": "Pick a date", "None (tanpa jatuh tempo)": "None (no due date)", "Dihitung dari Start Date sesuai masa aktif paket": "Calculated from Start Date using the package period",
    "Min": "Sun", "Sen": "Mon", "Sel": "Tue", "Rab": "Wed", "Kam": "Thu", "Jum": "Fri", "Sab": "Sat",
    "Halaman tabel": "Table pages", "Baris per halaman": "Rows per page", "Halaman pertama": "First page", "Halaman sebelumnya": "Previous page",
    "Halaman berikutnya": "Next page", "Halaman terakhir": "Last page", "0 item": "0 items", "Pilih semua": "Select all",
    // validasi formulir
    "Wajib diisi": "Required", "Wajib dipilih": "Please choose one", "Pilih filenya dulu": "Choose a file first", "Format tidak sesuai": "Invalid format",
    "Isi dengan angka": "Enter a number", "Isian tidak sesuai": "Invalid value",
    // hotspot: user, generate, profile
    "Cari user, nama, profile…": "Search user, name, profile…", "Cari nama, comment, MAC…": "Search name, comment, MAC…", "Cari profil…": "Search profiles…",
    "Menyaring sambil mengetik; tekan Enter untuk mencari di semua voucher": "Filters as you type; press Enter to search all vouchers",
    "Cetak voucher": "Print vouchers", "Cetak voucher yang dicentang, atau semua yang tampil": "Print the checked vouchers, or all that are shown",
    "Comment / kelompok": "Comment / group", "Saring comment ini": "Filter by this comment", "Saring status": "Filter by status", "Hapus Expired": "Delete Expired",
    "Hapus voucher expired": "Delete expired vouchers", "Hapus voucher yang sudah kedaluwarsa": "Delete vouchers that have expired", "Habis dari": "Expired from",
    "Hapus voucher expired dalam rentang ini dari router?": "Delete the expired vouchers in this range from the router?",
    "Riwayat penjualannya tetap ada di Report. Voucher yang belum habis tidak ikut terhapus.": "Their sales history stays in Report. Vouchers that have not expired are not deleted.",
    "Hapus voucher yang dicentang?": "Delete the checked vouchers?", "Hapus semua yang dicentang?": "Delete all checked items?", "Hapus item ini?": "Delete this item?",
    "Putuskan koneksi semua yang dicentang?": "Disconnect all checked sessions?", "Yang dicentang, atau semua hasil saringan": "Checked items, or all filter results",
    "Username / kode voucher": "Username / voucher code", "Username & Password": "Username & Password", "Username = Password": "Username = Password",
    "Username hanya bisa dipakai di 1 perangkat.": "The username can be used on 1 device only.", "User dihapus saat masa aktifnya habis.": "The user is removed when its validity ends.",
    "User tidak dihapus dan mendapat pemberitahuan setelah masa aktif habis (limit-uptime 1s, ditandai Expired).": "The user is kept and gets a notice after its validity ends (limit-uptime 1s, marked Expired).",
    "Kontrol untuk user hotspot. Pilihan: Remove, Notice, Remove & Record, Notice & Record.": "Control for hotspot users. Options: Remove, Notice, Remove & Record, Notice & Record.",
    "Masa aktif": "Validity", "Validity profil": "Profile validity", "Tanpa Expired Mode": "No Expired Mode", "Sebaiknya Time Limit < Validity.": "Time Limit should be shorter than Validity.",
    "Format Time Limit.": "Time Limit format.", "Format Validity": "Validity format", "Add User dengan Time Limit.": "Add User with a Time Limit.",
    "Format Validity: jumlah hari, boleh angka saja atau dengan satuan d (hari) / w (minggu). Contoh: 3 atau 3d = 3 hari, 1w = 7 hari, 1w3d = 10 hari.": "Validity format: number of days, a plain number or with unit d (days) / w (weeks). Example: 3 or 3d = 3 days, 1w = 7 days, 1w3d = 10 days.",
    "[dhm] Contoh: 30d = 30 hari, 12h = 12 jam, 30m = 30 menit.": "[dhm] Example: 30d = 30 days, 12h = 12 hours, 30m = 30 minutes.",
    "[wdhm] Contoh: 30d = 30 hari, 12h = 12 jam, 4w3d = 31 hari.": "[wdhm] Example: 30d = 30 days, 12h = 12 hours, 4w3d = 31 days.",
    "mis. 3h, 1d": "e.g. 3h, 1d", "mis. Template 2": "e.g. Template 2", "Jumlah hari di isolir, mis. 3": "Days in isolation, e.g. 3",
    "Format script lama. Save ulang profil ini untuk memperbaikinya.": "Old script format. Save this profile again to fix it.",
    "Bermasalah — buka profil lalu Save untuk memperbaiki (arahkan kursor ke titik untuk detail)": "Has problems — open the profile and Save to fix it (hover the dot for details)",
    "Menyimpan harga setiap user yang login, untuk menghitung total penjualan hotspot di Report.": "Stores the price of every user that logs in, to total hotspot sales in Report.",
    "Comment kosong atau diawali vc / up supaya masa aktif profil dihitung saat login pertama. Comment lain otomatis diberi awalan up- (atau vc- bila Name = Password).": "Leave Comment empty or start it with vc / up so the profile validity starts at first login. Other comments automatically get the prefix up- (or vc- when Name = Password).",
    "Masa habis hanya diberikan pada voucher yang comment-nya kosong atau diawali vc / up. Voucher dari Generate dan Add User di panel ini sudah otomatis begitu.": "Expiry is only applied to vouchers whose comment is empty or starts with vc / up. Vouchers from Generate and Add User in this panel already follow this.",
    "Saat Save, panel memastikan scheduler Expire Monitor (Expire-Monitor, Reset-Expire-Monitor, Reset-Expire-Monitor-Daily) ada dan utuh di router. Yang terhapus, rusak, atau dinonaktifkan dipasang lagi otomatis. Interval Expire-Monitor bawaannya 1 menit dan bisa diubah langsung di System > Scheduler router; panel tidak mengubahnya.": "On Save, the panel makes sure the Expire Monitor schedulers (Expire-Monitor, Reset-Expire-Monitor, Reset-Expire-Monitor-Daily) exist and are intact on the router. Missing, broken or disabled ones are reinstalled automatically. The Expire-Monitor interval defaults to 1 minute and can be changed directly in the router's System > Scheduler; the panel does not change it.",
    "Belum ada hasil Generate di router.": "No Generate results on the router yet.", "Belum dipakai": "Unused", "Status voucher: new / active / expired": "Voucher status: new / active / expired",
    "Status untuk ditampilkan: Baru / Dipakai / Expired": "Status to display: New / Used / Expired", "Dipakai": "Used", "Dipakai saat Print": "Used when printing",
    "Saat Print": "When printing", "Price tanpa format": "Price without formatting", "Selling Price tanpa format": "Selling Price without formatting",
    "Harga (Selling Price, atau Price bila kosong)": "Price (Selling Price, or Price when empty)", "Pratinjau voucher": "Voucher preview",
    "Belum dipakai (16)": "Unused (16)", "Pemakaian direset.": "Usage reset.", "Jadikan bypass": "Make bypass", "Ubah ke blocked": "Change to blocked",
    "Ubah ke bypassed": "Change to bypassed", "Ubah ke regular": "Change to regular", "IP saat ini": "Current IP", "Sisa": "Remaining",
    "Isi MAC Address atau Address.": "Fill in MAC Address or Address.", "IP binding ditambahkan.": "IP binding added.", "Address (opsional)": "Address (optional)",
    "To Address (opsional)": "To Address (optional)", "Address : Port": "Address : Port",
    // PPP
    "Akun PPP": "PPP account", "Isolir": "Isolate", "Isolir manual": "Manual isolation", "Isolir otomatis": "Automatic isolation", "Isolir PPPoE": "PPPoE isolation",
    "Profil Isolir": "Isolation profile", "Halaman isolir": "Isolation page", "Halaman isolir (.html)": "Isolation page (.html)", "Diisolir (1)": "Isolated (1)",
    "Jatuh Tempo": "Due Date", "Kebal bayar": "Payment exempt", "Lama berlangganan": "Subscribed for", "Tanggal mulai berlangganan.": "Subscription start date.",
    "Terisi otomatis saat pelanggan pertama kali dibuat": "Filled in automatically when the customer is first created", "Tidak perlu bayar, internet tetap jalan": "No payment needed, internet stays on",
    "Pelanggan sedang offline.": "The customer is offline.", "Pemakaian diambil dari interface PPP pelanggan dan tampil saat ia terhubung.": "Usage comes from the customer's PPP interface and is shown while they are connected.",
    "Kosong = memakai PPP Name": "Empty = use PPP Name", "Pilih paket…": "Choose a package…", "Dipakai profil PPP": "Used by PPP profiles", "Tidak ada secret di saringan ini.": "No secrets match this filter.",
    "Pelanggan PPPoE baru": "New PPPoE customer", "Simpan pelanggan baru?": "Save the new customer?", "Tutup, kembali ke PPP User": "Close, back to PPP User",
    "Start Date = hari ini, Jatuh Tempo dihitung ulang sesuai masa aktif paket": "Start Date = today, Due Date recalculated from the package period",
    "Hanya saat Edit. Tombol di kolom Start Date: Start Date diisi hari ini dan Jatuh Tempo dihitung ulang sesuai masa aktif paket. Berlaku setelah Save.": "Edit only. The button in the Start Date column sets Start Date to today and recalculates the Due Date from the package period. Takes effect after Save.",
    "Batas kecepatan rx/tx (unggah/unduh pelanggan), misalnya 20M/20M.": "Speed limit rx/tx (customer upload/download), e.g. 20M/20M.",
    "Batas waktu pembayaran, terisi otomatis dari Start Date sesuai masa aktif paket: bulanan = 1 bulan setelahnya (bisa diubah lewat kalender, misalnya ingin membayar tiap tanggal 1), harian = hari terakhir masa aktif. Maju satu periode setiap pembayaran diterima.": "Payment deadline, filled in automatically from Start Date using the package period: monthly = 1 month later (can be changed with the calendar, e.g. to pay on the 1st of each month), daily = last day of the period. Moves forward one period with every payment received.",
    "Bulanan: jatuh tempo di tanggal yang sama tiap bulan, maju 1 bulan setiap bayar. Harian: aktif sejumlah hari per pembayaran; bila telat bayar, masa aktif dihitung ulang dari hari bayar (selama telat pelanggan diisolir). Bayar sebelum habis, sisa harinya tidak hangus.": "Monthly: due on the same date every month, moving 1 month forward with each payment. Daily: active for a number of days per payment; if paid late, the period restarts from the payment day (the customer is isolated while late). Paying before it runs out keeps the remaining days.",
    "Dibuat lewat tombol Add Isolir di daftar profil, lalu dipilih sebagai Isolir Profile di PPP User.": "Created with the Add Isolir button in the profile list, then chosen as Isolir Profile in PPP User.",
    "Jangka waktu yang diberikan kepada pelanggan (secret) di isolir sebelum status layanan dinonaktifkan (di-disable). Kosong = tetap di isolir sampai membayar.": "How long the customer (secret) stays isolated before the service is disabled. Empty = stays isolated until paid.",
    "Paket pelanggan selama belum melewati jatuh tempo. Profil isolir tidak ditampilkan di sini.": "The customer's package while not past the due date. Isolation profiles are not listed here.",
    "Pelanggan di profil ini masuk Address List. Firewall hanya mengizinkan DNS dan halaman pemberitahuan, lalu web proxy mengalihkan semua situs HTTP ke halaman pemberitahuan pembayaran.": "Customers in this profile are added to the Address List. The firewall only allows DNS and the notice page, and the web proxy redirects all HTTP sites to the payment notice page.",
    "Pelanggan di profil ini masuk Address List; internet dihentikan dan semua situs HTTP diarahkan ke halaman pemberitahuan pembayaran.": "Customers in this profile are added to the Address List; internet is stopped and all HTTP sites are redirected to the payment notice page.",
    "Pelanggan otomatis kembali ke Main Profile, secret aktif lagi, dan Jatuh Tempo maju satu periode (paket harian yang telat: dihitung dari hari bayar).": "The customer automatically returns to the Main Profile, the secret is enabled again, and the Due Date moves forward one period (late daily packages: counted from the payment day).",
    "Pelanggan tidak perlu membayar: harga paket tetap tercatat, tetapi tanpa jatuh tempo, tidak pernah diisolir maupun di-disable. Bila dimatikan lagi, Jatuh Tempo mulai dari hari itu.": "The customer does not need to pay: the package price is still recorded, but there is no due date and they are never isolated or disabled. When turned off again, the Due Date starts from that day.",
    "Pilih IP pool yang ada di router, atau klik Add untuk membuat pool baru. Pelanggan mendapat IP bergantian dari pool. Untuk IP tetap, isi Remote Address di secret dengan alamat di luar rentang pool.": "Choose an IP pool on the router, or click Add to create a new pool. Customers get IPs from the pool in turn. For a fixed IP, set Remote Address on the secret to an address outside the pool range.",
    "Profil yang diterapkan setelah melewati jatuh tempo: internet berhenti dan pelanggan diarahkan ke halaman pemberitahuan pembayaran. Bawaan: isolir. Jika belum tersedia di router, panel membuatnya otomatis saat Save, lengkap dengan Address List isolir, firewall, dan web proxy.": "Profile applied after the due date passes: internet stops and the customer is redirected to the payment notice page. Default: isolir. If it does not exist on the router yet, the panel creates it on Save, with the isolation Address List, firewall and web proxy.",
    "Satu file .html yang berdiri sendiri (gambar ditanam di dalam file, bukan file terpisah). Satu halaman dipakai untuk semua profil isolir di router ini.": "A single self-contained .html file (images embedded in the file, not separate files). One page is used for every isolation profile on this router.",
    "Situs HTTPS": "HTTPS sites", "Tidak bisa dialihkan, jadi hanya gagal dibuka. Ponsel biasanya tetap memunculkan halaman isolir lewat pemeriksaan koneksi otomatis.": "They cannot be redirected, so they simply fail to open. Phones usually still show the isolation page through their automatic connectivity check.",
    "Tagihan pelanggan selalu ikut harga Main Profile di PPP Profiles. Harga paket diubah, semua pelanggannya ikut.": "A customer's bill always follows the Main Profile price in PPP Profiles. Change the package price and all its customers follow.",
    "Tagihan semua pelanggan paket ini. Ubah harga di sini, semua pelanggannya ikut. Pelanggan tertentu bisa dibebaskan dengan Kebal bayar di PPP User.": "The bill for every customer on this package. Change the price here and all its customers follow. Individual customers can be exempted with Payment exempt in PPP User.",
    "Jadikan profil ini profil isolir": "Make this an isolation profile", "Isolir bawaan": "Default isolation", "belum lengkap": "incomplete", "isolir (bawaan)": "isolir (default)",
    "(tanpa pool)": "(no pool)", "Pool cadangan yang dipakai bila pool ini habis.": "Fallback pool used when this pool runs out.",
    "Profil yang memakai pool ini ikut memakai nama barunya.": "Profiles using this pool switch to the new name.",
    "Rentang alamat, misalnya 192.168.22.10-192.168.22.250. Beberapa rentang dipisah koma.": "Address range, e.g. 192.168.22.10-192.168.22.250. Separate multiple ranges with commas.",
    "Address-list, aturan firewall, dan aturan web proxy yang dibuat di sini ikut dihapus. IP pool tidak ikut dihapus; kelola di menu IP Pool. Web proxy dimatikan lagi bila panel yang menyalakannya.": "Address lists, firewall rules and web proxy rules created here are removed too. The IP pool is not removed; manage it in the IP Pool menu. The web proxy is turned off again if the panel turned it on.",
    "Satu scheduler di router (bilingku-expire) memeriksa semua secret tiap hari: yang lewat jatuh tempo dipindah ke Isolir Profile dan comment-nya jadi \"expired\"; bila Validity habis, secret di-disable. Koneksinya diputus 5 menit kemudian supaya profil baru berlaku.": "One scheduler on the router (bilingku-expire) checks every secret daily: overdue ones move to the Isolir Profile and their comment becomes \"expired\"; when Validity runs out, the secret is disabled. Connections are dropped 5 minutes later so the new profile applies.",
    "Scheduler Isolir": "Isolation scheduler", "Scheduler Expire-Monitor dipakai panel (isolir PPP / masa aktif voucher).": "The Expire-Monitor scheduler is used by the panel (PPP isolation / voucher validity).",
    "Pesan bisa memakai {nama}, {jumlah}, {jatuh_tempo}, dan {perusahaan}. Paket isolir dibuat otomatis bila belum ada di router. Alur PPPoE: lewat jatuh tempo → pindah ke Isolir Profile → setelah Validity pelanggan habis (diisi per pelanggan di PPP User) secret di-disable, tidak dihapus → saat dibayar secret aktif lagi dan kembali ke paketnya.": "Messages can use {nama} (name), {jumlah} (amount), {jatuh_tempo} (due date) and {perusahaan} (company). The isolation package is created automatically if it is not on the router. PPPoE flow: past the due date → moved to the Isolir Profile → after the customer's Validity runs out (set per customer in PPP User) the secret is disabled, not deleted → once paid the secret is enabled again and returns to its package.",
    "Misalnya nomor pengaduan": "For example a support number", "PAKET CADANGAN": "BACKUP PACKAGE", "Pindahkan ke isolir": "Move to isolation",
    // pembayaran & laporan
    "Pembayaran PPPoE": "PPPoE payments", "Kwitansi PPP": "PPP receipt", "Tagihan PPP": "PPP bills", "Belum ada pembayaran.": "No payments yet.",
    "Belum ada pelanggan yang berstatus telah bayar.": "No customers are marked as paid yet.", "Belum ada pelanggan yang punya Jatuh Tempo.": "No customers have a Due Date yet.",
    "Tidak ada pelanggan yang belum bayar.": "No unpaid customers.", "Pilih minimal satu pelanggan.": "Select at least one customer.", "Diambil otomatis dari System › Clock router setiap kali panel terhubung.": "Taken automatically from the router's System › Clock every time the panel connects.",
    "Jenis pendapatan": "Revenue type", "Penjualan voucher Hotspot": "Hotspot voucher sales", "Hotspot & PPPoE": "Hotspot & PPPoE", "Hotspot & PPP": "Hotspot & PPP",
    "Hapus data": "Delete data", "Hapus laporan": "Delete report", "Hapus laporan dalam rentang ini? Tidak bisa dibatalkan.": "Delete the reports in this range? This cannot be undone.",
    "Penjualan voucher ikut dihapus dari catatan di router supaya tidak tertarik lagi (router harus terhubung). Menghapus pembayaran PPPoE hanya menghapus catatannya dari laporan dan riwayat; jatuh tempo pelanggan tidak berubah. Tidak bisa dibatalkan, jadi unduh Export dulu bila perlu.": "Voucher sales are also removed from the router's records so they are not pulled again (the router must be connected). Deleting PPPoE payments only removes them from reports and history; customers' due dates do not change. This cannot be undone, so download an Export first if needed.",
    "Ambil penjualan terbaru dari router": "Fetch the latest sales from the router", "Ambil ulang dari router": "Fetch again from the router", "Excel (.xlsx)": "Excel (.xlsx)",
    "Hasil hapus otomatis": "Auto-delete results", "Hapus otomatis": "Auto delete", "Setiap tanggal": "Every month on day",
    "Setiap voucher pertama kali login, router mencatat penjualannya di System › Scripts. Bilingku menarik catatan itu ke laporannya (riwayat lengkap tersimpan di Bilingku, tidak pernah dihapus otomatis).": "When a voucher logs in for the first time, the router records the sale in System › Scripts. Bilingku pulls those records into its reports (the full history is kept in Bilingku and never deleted automatically).",
    "Aktif (terbaca di Mikhmon)": "On (readable in Mikhmon)", "Mati (router lebih bersih)": "Off (cleaner router)",
    ": catatan langsung dibersihkan dari router begitu tersimpan, sehingga router tidak dipenuhi script; Mikhmon tidak lagi bisa membaca pendapatan router ini.": ": records are removed from the router as soon as they are saved, so the router is not filled with scripts; Mikhmon can no longer read this router's revenue.",
    ": catatan tetap ber-comment mikhmon dan disimpan di router, sehingga pendapatan masih terbaca bila router dibuka dengan Mikhmon (catatan lama dibersihkan oleh Hapus otomatis).": ": records keep the mikhmon comment and stay on the router, so revenue can still be read when the router is opened with Mikhmon (old records are cleaned up by Auto delete).",
    "Laporan dan voucher expired di router tidak dihapus otomatis.": "Reports and expired vouchers on the router are not deleted automatically.",
    // router & pengaturan
    "Tambah Router": "Add Router", "Tambah router baru": "Add a new router", "Multi router": "Multi-router", "Beberapa MikroTik dikelola dari satu panel; data tiap router disimpan terpisah.": "Several MikroTiks managed from one panel; each router's data is stored separately.",
    "Alamat VPN router (L2TP, ZeroTier, WireGuard dari panel utama) atau IP publik/domain yang bisa dijangkau dari VPS, diikuti port API, misalnya . Port boleh dikosongkan (bawaan 8728). Aktifkan service api di IP › Services dan batasi Available From ke IP VPS.": "The router's VPN address (L2TP, ZeroTier, WireGuard from the main panel) or a public IP/domain reachable from the VPS, followed by the API port, e.g. . The port may be left empty (default 8728). Enable the api service in IP › Services and limit Available From to the VPS IP.",
    "Sebaiknya pengguna khusus panel dengan group full.": "Preferably a dedicated panel user with group full.", "DNS name hotspot": "Hotspot DNS name",
    "Nama yang tercetak di voucher ().": "The name printed on vouchers ().", "DNS name server hotspot, dipakai untuk alamat login dan kode QR ().": "The hotspot server DNS name, used for the login address and QR code ().",
    "URL logo hotspot": "Hotspot logo URL", "Data yang disertakan:": "Data included:", "Backup Otomatis": "Automatic backup", "Backup harian": "Daily backup", "Backup sekarang": "Back up now",
    "Belum ada backup di server.": "No backups on the server yet.", "Unduh File Backup (.zip)": "Download Backup File (.zip)", "Pilih file backup (.zip):": "Choose a backup file (.zip):",
    "Restore Sekarang": "Restore now", "Restore backup ini?": "Restore this backup?", "PULIHKAN DATA": "RESTORE DATA", "• dari file backup": "• from a backup file",
    "Data panel sekarang akan diganti isi backup. Keadaan sekarang disimpan otomatis dulu.": "The panel data will be replaced by the backup. The current state is saved automatically first.",
    "Data sekarang disimpan otomatis sebelum diganti isi backup.": "The current data is saved automatically before being replaced by the backup.",
    "Berisi login router dan data pelanggan: simpan di tempat yang aman. Format sama dengan versi PHP, jadi bisa dipulihkan di kedua versi.": "Contains router logins and customer data: keep it somewhere safe. The format is the same as the PHP version, so it can be restored in either version.",
    "Periksa pembaruan": "Check for updates", "Perbarui": "Update", "Perbarui sekarang": "Update now",
    "Bilingku tidak berjalan sebagai layanan (systemd), jadi tombol Perbarui tidak tersedia. Di server jalankan: , atau lalu jalankan ulang.": "Bilingku is not running as a service (systemd), so the Update button is not available. On the server run: , or then restart it.",
    "Zona waktu": "Time zone", "Kantor pusat": "Head office",
    // telegram
    "Bot": "Bot", "Token bot": "Bot token", "Lihat token": "Show token", "Kirim tes": "Send test", "Voucher dibuat": "Voucher created", "Voucher login": "Voucher login",
    "Voucher logout": "Voucher logout", "Voucher login / logout": "Voucher login / logout", "PPPoE tersambung": "PPPoE connected", "PPPoE terputus": "PPPoE disconnected",
    "Setelah reboot": "After reboot",
    "Buat bot lewat @BotFather di Telegram (/newbot), lalu salin tokennya. Jangan bagikan token ke orang lain; bila token pernah tersebar, buat token baru di @BotFather (Revoke current token).": "Create a bot with @BotFather in Telegram (/newbot), then copy its token. Do not share the token; if it ever leaked, create a new one with @BotFather (Revoke current token).",
    "Tekan Start di bot Anda, lalu cari Chat ID lewat bot seperti @userinfobot. Untuk grup, tambahkan bot ke grup; Chat ID grup diawali tanda minus.": "Press Start in your bot, then look up the Chat ID with a bot such as @userinfobot. For a group, add the bot to the group; group Chat IDs start with a minus sign.",
    "Dikirim langsung oleh Bilingku saat Anda melakukan aksinya di panel.": "Sent directly by Bilingku when you perform the action in the panel.",
    "Dikirim oleh router sendiri, jadi tetap jalan walaupun panel mati (router perlu akses internet). Bilingku memasang script bilingku-notif di System › Scripts, lalu menambahkan satu baris pemanggil di akhir on-login / on-logout profil hotspot dan on-up / on-down profil PPP. Script inti tidak ditimpa; bila notifikasi gagal, login dan pencatatan voucher tetap berjalan. Diterapkan ke router saat router dibuka di panel.": "Sent by the router itself, so it keeps working even when the panel is down (the router needs internet access). Bilingku installs the bilingku-notif script in System › Scripts and adds one calling line at the end of the hotspot profiles' on-login / on-logout and the PPP profiles' on-up / on-down. The core scripts are not overwritten; if a notification fails, login and voucher recording still work. Applied to the router when it is opened in the panel.",
    "Saat admin memindahkan pelanggan ke isolir atau mengembalikannya": "When an admin moves a customer to isolation or back", "Saat pelanggan PPPoE baru ditambahkan": "When a new PPPoE customer is added",
    "Saat pelanggan PPPoE terputus": "When a PPPoE customer disconnects", "Saat pelanggan PPPoE tersambung (IP dan Caller ID)": "When a PPPoE customer connects (IP and Caller ID)",
    "Saat pembayaran pelanggan PPPoE disimpan": "When a PPPoE customer's payment is saved", "Saat router mengisolir pelanggan yang lewat jatuh tempo": "When the router isolates an overdue customer",
    "Saat voucher hotspot dibuat (Generate atau Add User)": "When a hotspot voucher is created (Generate or Add User)",
    "Saat voucher hotspot login (kode, profil, IP, MAC). Bisa sangat ramai bila voucher banyak": "When a hotspot voucher logs in (code, profile, IP, MAC). Can be very busy with many vouchers",
    "Saat voucher hotspot logout (total pemakaian). Bisa sangat ramai bila voucher banyak": "When a hotspot voucher logs out (total usage). Can be very busy with many vouchers",
    "Setelah laporan dan voucher expired lama dihapus (bila ada yang terhapus)": "After old reports and expired vouchers are deleted (if anything was deleted)",
    "Setiap login dan logout dikirim, jadi bisa ratusan pesan per hari. Aktifkan bila jumlah voucher sedikit, atau pakai grup Telegram khusus.": "Every login and logout is sent, so it can be hundreds of messages a day. Turn it on when you have few vouchers, or use a dedicated Telegram group.",
    "Tetap berjalan walaupun notifikasi Telegram dimatikan.": "Keeps running even when Telegram notifications are off.",
    "Setiap bulan pada tanggal yang dipilih, router menghapus catatan laporan (System › Scripts) dan voucher expired dari N bulan sebelumnya dan yang lebih lama. Contoh: Hapus data 1 bulan sebelumnya, setiap tanggal 18: pada 18 Desember data November dan sebelumnya dihapus. Hapus data 3 bulan sebelumnya: pada 18 Desember data September dan sebelumnya dihapus, Oktober dan November tetap ada. Bila router mati pada tanggal itu, penghapusan terjadi pada hari berikutnya router menyala. Voucher yang belum dipakai atau masih aktif tidak ikut terhapus, dan riwayat di Report Bilingku tetap utuh. Dipasang ke router saat router ini dibuka di panel.": "Every month on the chosen day, the router deletes report records (System › Scripts) and expired vouchers from N months back and older. Example: Delete data 1 month back, every 18th: on 18 December, November and older are deleted. Delete data 3 months back: on 18 December, September and older are deleted; October and November stay. If the router is off on that day, the deletion happens the next day it is on. Unused or still active vouchers are not deleted, and the history in Bilingku's Report stays intact. Installed on the router when it is opened in the panel.",
    // sistem, log
    "Log router": "Router log", "Search log…": "Search log…", "Reboot Router": "Reboot Router",
    "Router dimatikan lalu menyala lagi. Semua pelanggan hotspot dan PPPoE terputus selama itu, biasanya 1–2 menit.": "The router shuts down and starts again. All hotspot and PPPoE customers are disconnected during that time, usually 1–2 minutes.",
    "Lakukan saat sepi pemakaian. Jumlah yang sedang terhubung terlihat di Hotspot Active dan PPP Active.": "Do it when usage is low. The number connected right now is shown in Hotspot Active and PPP Active.",
    "Panel akan menampilkan router tidak terhubung sampai router menyala. Tunggu sebentar lalu muat ulang halaman.": "The panel shows the router as not connected until it is back up. Wait a moment, then reload the page.",
    "Memantau Scheduler dan Netwatch, serta Reboot router dari panel.": "Monitor Scheduler and Netwatch, and reboot the router from the panel.",
    "gateway ISP": "ISP gateway", "printer kantor": "office printer",
    // template & logo
    "Template & Logo": "Templates & Logo", "Tambah Template": "Add Template", "Salin dari": "Copy from", "Langsung pakai template ini": "Use this template right away",
    "Kembalikan ke isi bawaan": "Restore default content", "Perubahan Anda pada tampilan ini akan hilang.": "Your changes to this view will be lost.",
    "Template aman — struktur HTML dan PHP OK.": "Template is safe — HTML and PHP structure OK.", "Kode QR (HTML)": "QR code (HTML)",
    "Belum ada unggahan, jadi dipakai halaman bawaan.": "Nothing uploaded yet, so the default page is used.", "Script MikroTik (.rsc)": "MikroTik script (.rsc)",
    "PNG, JPG, GIF, atau WEBP, paling besar 1 MB. Dipakai sebagai di template voucher.": "PNG, JPG, GIF or WEBP, at most 1 MB. Used as in the voucher templates.",
    "Hitam Putih Default": "Black & White Default", "Hitam Putih Small": "Black & White Small", "Klasik Default": "Classic Default", "Klasik Small": "Classic Small",
    "Standar Default": "Standard Default", "Standar Small": "Standard Small", "Tiket Default": "Ticket Default", "Tiket Small": "Ticket Small",
    "Warna per Harga Default": "Color by Price Default", "Warna per Harga Small": "Color by Price Small",
    // tentang
    "adalah panel web untuk mengelola usaha hotspot dan PPPoE berbasis MikroTik: dari membuat voucher, menagih pelanggan bulanan, sampai melihat laporan pendapatan, semuanya dari satu tempat.": "is a web panel for running a MikroTik-based hotspot and PPPoE business: from creating vouchers and billing monthly customers to viewing revenue reports, all in one place.",
    "Membuat voucher satuan atau massal, mengatur User Profile (harga, masa aktif, batas kecepatan), memantau user yang sedang terhubung, Hosts, IP Bindings, dan Cookies.": "Create single or bulk vouchers, manage User Profiles (price, validity, speed limit), and monitor connected users, Hosts, IP Bindings and Cookies.",
    "Data pelanggan PPPoE, harga paket dengan masa aktif bulanan atau harian, kebal bayar, isolir otomatis dengan halaman pemberitahuan, pembayaran, kwitansi, dan tagihan.": "PPPoE customer data, package prices with monthly or daily periods, payment exemption, automatic isolation with a notice page, payments, receipts and bills.",
    "Pendapatan voucher dan PPPoE per hari, per profil, dan per paket, lengkap dengan ekspor XLSX / CSV.": "Voucher and PPPoE revenue per day, per profile and per package, with XLSX / CSV export.",
    "Beberapa pilihan template dengan tampilan Default, QR, dan Small. Template bisa ditambah dan diubah sendiri di Template Editor.": "Several templates in Default, QR and Small layouts. Templates can be added and edited in Template Editor.",
    "RouterOS v6 dan v7 lewat API MikroTik. Catatan penjualan voucher memakai format yang sama dengan Mikhmon, jadi laporannya tetap terbaca di Mikhmon.": "RouterOS v6 and v7 through the MikroTik API. Voucher sales records use the same format as Mikhmon, so the reports stay readable in Mikhmon.",
    "Terima Kasih": "Thank You", "Terima kasih yang sebesar-besarnya kepada": "Our deepest thanks to", "(MikroTik Hotspot Monitor) dan pengembangnya,": "(MikroTik Hotspot Monitor) and its developer,",
    "Mikhmon adalah aplikasi yang selama bertahun-tahun membantu banyak pengusaha hotspot mengelola voucher dengan mudah dan gratis. Cara kerja voucher, script masa aktif, format laporan penjualan, dan template cetak di panel ini mengikuti dan terinspirasi dari Mikhmon. Tanpa karya beliau, aplikasi ini tidak akan ada.": "Mikhmon is the application that for years has helped many hotspot owners manage vouchers easily and for free. The voucher workflow, validity script, sales report format and print templates in this panel follow and are inspired by Mikhmon. Without his work, this application would not exist.",
    "Terima kasih juga untuk semua yang telah mendukung pengembangan Mikhmon dan aplikasi ini: para pengguna, penguji, dan komunitas MikroTik Indonesia.": "Thanks also to everyone who supported the development of Mikhmon and this application: the users, testers and the MikroTik Indonesia community.",
    "Aplikasi ini dipersembahkan untuk pengusaha hotspot di mana pun Anda berada. Semoga usahanya makin lancar dan makin sukses.": "This application is dedicated to hotspot owners wherever you are. May your business run ever more smoothly and successfully.",
    // pesan dari server (tetap)
    "Terlalu banyak percobaan gagal. Coba lagi 15 menit lagi.": "Too many failed attempts. Try again in 15 minutes.", "Nama pengguna atau kata sandi salah.": "Wrong username or password.",
    "Nama pengguna 3–30 karakter: huruf, angka, titik, garis.": "Username must be 3–30 characters: letters, digits, dots, dashes.", "Kata sandi minimal 8 karakter.": "Password must be at least 8 characters.",
    "Ulangi kata sandi dengan sama persis.": "Repeat the password exactly.", "Akun admin dibuat. Sekarang tambahkan router MikroTik Anda.": "Admin account created. Now add your MikroTik router.",
    "Time Limit ditulis seperti 1h, 30m, 1d, atau 4w3d.": "Write Time Limit like 1h, 30m, 1d or 4w3d.", "Isi Name.": "Fill in Name.", "User tidak ditemukan.": "User not found.",
    "Isi Name (huruf, angka, titik, garis).": "Fill in Name (letters, digits, dots, dashes).", "Validity ditulis seperti 30m, 12h, 1d, atau 30d (satu satuan saja).": "Write Validity like 30m, 12h, 1d or 30d (one unit only).",
    "Kerangka script on-login tidak ditemukan (berkas inc/bundle/onlogin.txt hilang). Pulihkan berkas panel lalu ulangi.": "The on-login script skeleton was not found (file inc/bundle/onlogin.txt is missing). Restore the panel files and try again.",
    "Isi rentang tanggal habis dengan benar (Dari tidak boleh setelah Sampai).": "Enter a valid expiry date range (From cannot be after To).", "Isi rentang tanggal dengan benar (Dari tidak boleh setelah Sampai).": "Enter a valid date range (From cannot be after To).",
    "Pembayaran gagal disimpan.": "The payment could not be saved.", "Pembayaran dibatalkan dan jatuh tempo dikembalikan.": "Payment cancelled and due date restored.",
    "Hanya pembayaran terakhir seorang pelanggan yang bisa dibatalkan.": "Only a customer's last payment can be cancelled.", "Isi nama profil.": "Fill in the profile name.",
    "Isi jumlah hari masa aktif (1-366), misalnya 30.": "Fill in the number of active days (1-366), e.g. 30.", "File halaman isolir harus .html dan paling besar 512 KB.": "The isolation page file must be .html and at most 512 KB.",
    "Pemeriksaan dijalankan di router. Secret yang lewat tanggal dipindah ke Isolir Profile sekarang, koneksinya diputus 5 menit kemudian. Muat ulang daftar untuk melihat hasilnya.": "The check is running on the router. Overdue secrets are moved to the Isolir Profile now and disconnected 5 minutes later. Reload the list to see the result.",
    "Isi Name (nama pengguna PPP).": "Fill in Name (PPP username).", "Validity ditulis dalam hari, misalnya 3 atau 3d (1w = 7 hari). Kosongkan bila secret tidak perlu di-disable.": "Write Validity in days, e.g. 3 or 3d (1w = 7 days). Leave empty if the secret does not need to be disabled.",
    "Pilih Main Profile (paket) pelanggan.": "Choose the customer's Main Profile (package).", "Pilih minimal satu jenis laporan yang dihapus.": "Choose at least one report type to delete.",
    "Router tidak terhubung. Penjualan voucher hanya bisa dihapus saat router terhubung, supaya catatannya di router ikut dihapus dan tidak tertarik lagi.": "The router is not connected. Voucher sales can only be deleted while the router is connected, so its records on the router are removed too and not pulled again.",
    "Catatan penjualan di router gagal dibaca, laporan tidak dihapus. Coba lagi.": "Could not read the sales records on the router; the report was not deleted. Try again.",
    "Router dihapus dari daftar. Data tagihannya tetap tersimpan.": "Router removed from the list. Its billing data is kept.", "Router disimpan.": "Router saved.",
    "Semua kolom wajib diisi: Router Name, Address:Port, Username, Password, Hotspot Name, dan DNS Name. Port harus 1-65535.": "All fields are required: Router Name, Address:Port, Username, Password, Hotspot Name and DNS Name. Port must be 1-65535.",
    "Kata sandi saat ini salah.": "The current password is wrong.", "Kata sandi baru minimal 8 karakter.": "The new password must be at least 8 characters.",
    "Ulangi kata sandi baru dengan sama persis.": "Repeat the new password exactly.", "Kata sandi diganti.": "Password changed.", "Backup otomatis dimatikan.": "Automatic backup turned off.",
    "Backup tidak ditemukan.": "Backup not found.", "Bilingku dipasang sebagai aplikasi Gerbangku: perbarui dari menu Aplikasi di panel.": "Bilingku is installed as a Gerbangku application: update it from the Applications menu in the panel.",
    "Pembaruan dari halaman ini hanya untuk Bilingku yang dipasang dengan install.sh. Jalankan di server: bilingku update": "Updating from this page only works for Bilingku installed with install.sh. Run on the server: bilingku update",
    "Pilih file backup (.zip) dulu.": "Choose a backup file (.zip) first.", "Backup tidak berisi config.json.php, restore dibatalkan.": "The backup has no config.json.php; restore cancelled.",
    "Format token bot tidak dikenali. Salin token dari @BotFather, bentuknya seperti 123456789:AAH….": "Bot token format not recognised. Copy the token from @BotFather; it looks like 123456789:AAH….",
    "Chat ID berupa angka (mis. 1248077760, grup diawali tanda minus) atau @namachannel.": "Chat ID is a number (e.g. 1248077760; groups start with a minus sign) or @channelname.",
    "Isi token bot dan Chat ID dulu.": "Fill in the bot token and Chat ID first.", "Pesan tes terkirim. Periksa Telegram Anda.": "Test message sent. Check your Telegram.",
    "Isi nama template.": "Fill in the template name.", "Template gagal dibuat.": "The template could not be created.", "Template gagal disimpan.": "The template could not be saved.",
    "Isi bawaan tidak ditemukan.": "Default content not found.", "Logo dihapus. Voucher memakai logo bawaan.": "Logo removed. Vouchers use the default logo.",
    "Pilih file gambar dulu.": "Choose an image file first.", "Ukuran logo paling besar 1 MB.": "The logo can be at most 1 MB.", "File harus gambar PNG, JPG, GIF, atau WEBP.": "The file must be a PNG, JPG, GIF or WEBP image.",
    "Logo diunggah. Dipakai di semua template voucher.": "Logo uploaded. Used in all voucher templates.", "Router tidak terhubung, perintah reboot tidak terkirim.": "The router is not connected; the reboot command was not sent.",
    "Sesi router tidak ditemukan. Silakan pilih router.": "Router session not found. Please choose a router.", "Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.": "The form has expired. Reload the page and try again.",
    "Pool gagal dibuat.": "The pool could not be created.", "Tidak ada jawaban dari panel. Muat ulang halaman lalu coba lagi.": "No response from the panel. Reload the page and try again.",
    "Pelanggan ini Kebal bayar, jadi tidak punya tagihan.": "This customer is payment exempt, so has no bill.", "Pelanggan ini belum punya Jatuh Tempo. Atur dulu di PPP User.": "This customer has no Due Date yet. Set it in PPP User first.",
    "{0}Bermasalah — buka profil lalu Save untuk memperbaiki (arahkan kursor ke titik untuk detail)": "{0}Has problems — open the profile and Save to fix it (hover the dot for details)",
    "Semua status": "All statuses", "Pilih paket dulu": "Choose a package first", "Generate voucher": "Generate vouchers", "yes = satu secret hanya boleh dipakai satu perangkat.": "yes = one secret can only be used by one device.",
    "Backup & Restore": "Backup & Restore",
    "{0} adalah panel web untuk mengelola usaha hotspot dan PPPoE berbasis MikroTik: dari membuat voucher, menagih pelanggan bulanan, sampai melihat laporan pendapatan, semuanya dari satu tempat.": "{0} is a web panel for running a MikroTik-based hotspot and PPPoE business: from creating vouchers and billing monthly customers to viewing revenue reports, all in one place.",
    "Terima kasih yang sebesar-besarnya kepada {0} (MikroTik Hotspot Monitor) dan pengembangnya, {1}.": "Our deepest thanks to {0} (MikroTik Hotspot Monitor) and its developer, {1}.",
    "Alamat {0} tidak ada di panel ini. Mungkin salah ketik atau tautannya sudah lama.": "The address {0} does not exist in this panel. It may be mistyped or the link is outdated.",
    "Dibuat lewat tombol Add Isolir di daftar profil, lalu dipilih sebagai Isolir Profile di PPP User. {0}": "Created with the Add Isolir button in the profile list, then chosen as Isolir Profile in PPP User. {0}",
    "Belum ada unggahan, jadi dipakai halaman bawaan. {0}": "Nothing uploaded yet, so the default page is used. {0}",
    "Lewat jatuh tempo → pindah ke {0} (internet berhenti, halaman pemberitahuan) sampai membayar. Setelah bayar → kembali ke {1}.": "Past the due date → moved to {0} (internet stops, notice page) until paid. After payment → back to {1}.",
    "{0}: harga paket tetap tercatat, tetapi tanpa tagihan; pelanggan tidak pernah diisolir maupun di-disable.": "{0}: the package price is still recorded, but there is no bill; the customer is never isolated or disabled.",
    "Alamat VPN router (L2TP, ZeroTier, WireGuard dari panel utama) atau IP publik/domain yang bisa dijangkau dari VPS, diikuti port API, misalnya {0}. Port boleh dikosongkan (bawaan 8728). Aktifkan service api di IP › Services dan batasi Available From ke IP VPS.": "The router's VPN address (L2TP, ZeroTier, WireGuard from the main panel) or a public IP/domain reachable from the VPS, followed by the API port, e.g. {0}. The port may be left empty (default 8728). Enable the api service in IP › Services and limit Available From to the VPS IP.",
    "Nama yang tercetak di voucher ({0}).": "The name printed on vouchers ({0}).",
    "DNS name server hotspot, dipakai untuk alamat login dan kode QR ({0}).": "The hotspot server DNS name, used for the login address and QR code ({0}).",
    "Setiap voucher pertama kali login, router mencatat penjualannya di System › Scripts. Bilingku menarik catatan itu ke laporannya (riwayat lengkap tersimpan di Bilingku, tidak pernah dihapus otomatis). {0}: catatan tetap ber-comment mikhmon dan disimpan di router, sehingga pendapatan masih terbaca bila router dibuka dengan Mikhmon (catatan lama dibersihkan oleh Hapus otomatis). {1}: catatan langsung dibersihkan dari router begitu tersimpan, sehingga router tidak dipenuhi script; Mikhmon tidak lagi bisa membaca pendapatan router ini.": "When a voucher logs in for the first time, the router records the sale in System › Scripts. Bilingku pulls those records into its reports (the full history is kept in Bilingku and never deleted automatically). {0}: records keep the mikhmon comment and stay on the router, so revenue can still be read when the router is opened with Mikhmon (old records are cleaned up by Auto delete). {1}: records are removed from the router as soon as they are saved, so the router is not filled with scripts; Mikhmon can no longer read this router's revenue.",
    "Bilingku tidak berjalan sebagai layanan (systemd), jadi tombol Perbarui tidak tersedia. Di server jalankan: {0}, atau {1} lalu jalankan ulang.": "Bilingku is not running as a service (systemd), so the Update button is not available. On the server run {0}, or {1}, then restart it.",
    "PNG, JPG, GIF, atau WEBP, paling besar 1 MB. Dipakai sebagai {0} di template voucher.": "PNG, JPG, GIF or WEBP, at most 1 MB. Used as {0} in the voucher templates.",
    "Terima Pembayaran": "Receive payment", "Terima pembayaran": "Receive payment", "Daftar Router": "Router list", "Unduh": "Download", "otomatis": "automatic", "manual": "manual",
    "Hapus backup ini dari server?": "Delete this backup from the server?", "Jumlah": "Amount", "Proses generate tidak ditemukan. Ulangi Generate.": "The generate job was not found. Run Generate again.",
    "Tidak ada voucher yang cocok dengan saringan ini.": "No vouchers match this filter.", "Belum ada voucher.": "No vouchers yet.", "Belum ada user yang terhubung.": "No users connected.",
    "Belum ada data.": "No data yet.", "Name hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.": "Name may only contain letters, digits, dots, underscores and hyphens.",
    "Belum ada IP pool di router ini.": "No IP pools on this router yet.", "Bila log hotspot atau PPP tidak pernah muncul, aktifkan lewat terminal router:": "If hotspot or PPP logs never appear, enable them from the router terminal:",
    "Belum ada yang terhubung.": "Nobody is connected.", "Lunas": "Paid", "lunas": "paid", "Jatuh tempo sekarang": "Current due date", "Jatuh tempo berikutnya": "Next due date",
    "Total": "Total", "Cara bayar": "Payment method", "Tanggal bayar": "Payment date", "Jumlah periode": "Number of periods", "Tunai": "Cash", "Transfer": "Transfer",
    "Cukup pilih berapa periode yang dibayar. Total dihitung otomatis dari harga paket.": "Just choose how many periods are paid. The total is calculated from the package price.",
    "Paket bulanan: maju sebanyak bulan yang dibayar, dengan tanggal yang sama tiap bulan. Paket harian: maju sejumlah hari; bila telat, dihitung dari hari bayar.": "Monthly packages: move forward by the months paid, on the same date each month. Daily packages: move forward by the days; if late, counted from the payment day.",
    "Pelanggan yang sedang di profil isolir dikembalikan ke Main Profile dan comment-nya berisi tanggal baru.": "Customers currently in the isolation profile return to the Main Profile and their comment gets the new date.",
    "Paket harian yang telat: masa aktif dihitung ulang dari hari bayar.": "Late daily package: the period restarts from the payment day.", "Bayar untuk berapa bulan": "Pay for how many months",
    "Tambah periode": "Add period", "Keluarkan dari pembayaran": "Remove from payment", "User / Pelanggan": "User / Customer", "Per hari": "Per day",
    "Router tidak terhubung, jadi penjualan voucher terbaru belum diambil dari router. Data di bawah adalah yang sudah tersimpan.": "The router is not connected, so the latest voucher sales were not fetched. The data below is what is already stored.",
    "Tidak ada penjualan voucher.": "No voucher sales.", "Tidak ada pembayaran PPPoE.": "No PPPoE payments.", "semua bulan": "all months",
    "Dari panel utama": "From the main panel", "— Isi manual —": "— Enter manually —", "belum ada alamat": "no address yet", "IP diisi otomatis dari VPN panel utama.": "The IP is filled in automatically from the main panel VPN.",
    "Aplikasi menyala ulang, halaman dimuat ulang otomatis.": "The application restarts; the page reloads automatically.",
    "Bilingku dipasang sebagai aplikasi Gerbangku. Perbarui dari menu Aplikasi di panel Gerbangku.": "Bilingku is installed as a Gerbangku application. Update it from the Applications menu in the Gerbangku panel.",
    "Folder aplikasi ini bukan hasil pemasangan install.sh, jadi tidak bisa diperbarui dari sini. Pasang ulang dengan install.sh (data tetap aman bila folder data dipindahkan).": "This application folder was not installed with install.sh, so it cannot be updated from here. Reinstall with install.sh (data stays safe if the data folder is moved).",
    "Buka (Connect) router dulu untuk memasang scheduler.": "Open (Connect) the router first to install the scheduler.", "Hapus token": "Remove token", "Ganti nama": "Rename", "Pakai saat Print": "Use when printing",
    "Ganti Nama Template": "Rename template", "Belum ada router. Tambahkan router dulu.": "No routers yet. Add a router first.",
    "Script on-login tidak dikenali. Save ulang profil ini untuk memperbaikinya.": "The on-login script is not recognised. Save this profile again to fix it.",
    "Script on-login berbeda dari seharusnya (versi lama atau diubah manual). Save ulang profil ini untuk memperbaikinya.": "The on-login script differs from what it should be (old version or edited by hand). Save this profile again to fix it.",
    "Expire Monitor di router tidak lengkap, voucher tidak akan kedaluwarsa. Save profil ini untuk memasangnya.": "Expire Monitor on the router is incomplete; vouchers will not expire. Save this profile to install it.",
    "Script dan Expire Monitor OK": "Script and Expire Monitor OK", "Hotspot Name belum diisi": "Hotspot Name not set", "URL tidak valid": "Invalid URL", "Panel utama tidak menjawab": "The main panel did not respond",
    "Nama usaha (Admin Settings)": "Business name (Admin Settings)", "ID pelanggan (secret)": "Customer ID (secret)", "Alamat pelanggan": "Customer address", "Harga paket per periode": "Package price per period",
    "Jumlah periode (angka)": "Number of periods (number)", "Periode dibayar, mis. 3 bulan / 30 hari": "Period paid, e.g. 3 months / 30 days", "Jumlah (berformat)": "Amount (formatted)",
    "Jumlah tanpa format": "Amount without formatting", "Tanggal cetak": "Print date", "Aktif sampai": "Active until", "Router tidak merespons (timeout)": "The router did not respond (timeout)",
    "Koneksi ke router terputus": "The connection to the router was lost", "Koneksi ditutup": "Connection closed", "Tidak terhubung ke router": "Not connected to the router", "perintah ditolak": "command refused",
    "waktu habis": "timed out", "Tidak ada di router": "Not on the router", "Kebal bayar: tanpa tagihan, tidak diisolir": "Payment exempt: no bill, never isolated",
    "Tidak diisi (tetap di isolir sampai bayar)": "Not set (stays isolated until paid)", "Lama terhubung": "Connected for", "Total pemakaian": "Total usage", "Profile di router": "Profile on router",
    "belum diisi di PPP Profiles": "not set in PPP Profiles", "Pelanggan tidak ditemukan.": "Customer not found.", "Belum ada PPP user di router ini.": "No PPP users on this router yet.", "Scheduler aktif": "Scheduler active", "Menghapus…": "Deleting…", "Memproses…": "Processing…", "Mohon tunggu sebentar.": "Please wait a moment.", "Scheduler belum terpasang": "Scheduler not installed",
    "Jalankan pemeriksaan sekarang? Secret yang lewat tanggal langsung dipindah ke Isolir Profile.": "Run the check now? Overdue secrets are moved to the Isolir Profile right away.",
    "Router tidak terhubung, jadi profil di router belum diperbarui.": "The router is not connected, so the profile on the router has not been updated.", "Dikembalikan ke Main Profile.": "Returned to the Main Profile.",
    "Masih menunggak, belum dikembalikan ke Main Profile.": "Still overdue, not yet returned to the Main Profile.", "jatuh tempo hari ini": "due today",
    "Tetapi sebagian aturan isolir gagal dipasang. Periksa pesan di atas lalu simpan ulang profil ini.": "But some isolation rules failed to install. Check the messages above and save this profile again.",
    "Aturan isolirnya dihapus.": "Its isolation rules were removed.",
    "Alamat router diambil dari panel utama setiap terhubung (lewat VPN), jadi tidak perlu membuka API ke internet. Di MikroTik, izinkan API dari VPS:": "The router address is taken from the main panel on every connection (over VPN), so the API does not need to be opened to the internet. On the MikroTik, allow the API from the VPS:",
    "IP diisi otomatis dari VPN panel utama. {0} adalah port API bawaan MikroTik (Winbox → IP → Services → {1}). Bila port API router Anda diganti, ubah angka setelah titik dua. Tidak perlu port forwarding: Bilingku menghubungi router langsung lewat VPN.": "The IP is filled in automatically from the main panel VPN. {0} is MikroTik's default API port (Winbox → IP → Services → {1}). If your router's API port was changed, edit the number after the colon. No port forwarding needed: Bilingku reaches the router directly over the VPN.",
    "Print Kwitansi": "Print receipt", "Tidak ada voucher kedaluwarsa": "No expired vouchers", "Harga paket": "Package price"
  };

  // ================= PE: pola English =================
  var PE = [
    [/^([\d.]+) profil voucher$/, function (a, n) { return pl(n, "voucher profile", "voucher profiles"); }],
    [/^([\d.]+) voucher$/, function (a, n) { return pl(n, "voucher", "vouchers"); }],
    [/^([\d.]+) voucher terjual$/, function (a, n) { return pl(n, "voucher", "vouchers") + " sold"; }],
    [/^data router (.+)$/, "router data $1"],
    [/^([\d.]+) pool di router$/, function (a, n) { return pl(n, "pool", "pools") + " on the router"; }],
    [/^([\d.]+) user yang sedang login$/, function (a, n) { return pl(n, "user", "users") + " logged in"; }],
    [/^([\d.]+) aturan bypass \/ blokir$/, function (a, n) { return pl(n, "bypass / block rule", "bypass / block rules"); }],
    [/^([\d.]+) login otomatis tersimpan$/, function (a, n) { return pl(n, "saved auto-login", "saved auto-logins"); }],
    [/^([\d.]+) perangkat yang terlihat hotspot$/, function (a, n) { return pl(n, "device", "devices") + " seen by the hotspot"; }],
    [/^([\d.]+) koneksi tersambung$/, function (a, n) { return pl(n, "connection", "connections"); }],
    [/^([\d.]+) baris terbaru$/, function (a, n) { return pl(n, "latest line", "latest lines"); }],
    [/^([\d.]+) paket & profil isolir$/, function (a, n) { return pl(n, "package", "packages") + " & isolation profiles"; }],
    [/^([\d.]+) secret$/, function (a, n) { return pl(n, "secret", "secrets"); }],
    [/^([\d.]+) transaksi$/, function (a, n) { return pl(n, "transaction", "transactions"); }],
    [/^([\d.]+) pembayaran$/, function (a, n) { return pl(n, "payment", "payments"); }],
    [/^([\d.]+) pelanggan$/, function (a, n) { return pl(n, "customer", "customers"); }],
    [/^([\d.]+) router$/, function (a, n) { return pl(n, "router", "routers"); }],
    [/^([\d.]+) user$/, function (a, n) { return pl(n, "user", "users"); }],
    [/^([\d.]+) bulan sebelumnya \(dan yang lebih lama\)$/, function (a, n) { return pl(n, "month", "months") + " back (and older)"; }],
    [/^([\d.]+) backup terakhir$/, function (a, n) { return "last " + pl(n, "backup", "backups"); }],
    [/^(\S+) atau (\S+)$/, "$1 or $2"],
    [/^Isi Address dulu, misalnya (.+)$/, "Fill in Address first, e.g. $1"],
    [/^Belum diisi di PPP Profiles \((.+)\)$/, "Not set in PPP Profiles ($1)"],
    [/^Bayar untuk berapa periode \((\d+) hari\)$/, "Pay for how many periods ($1 days)"],
    [/^(Kurangi|Tambah) satu (bulan|hari)$/, function (a, w, u) { return (w === "Kurangi" ? "One " : "One more ") + (u === "bulan" ? "month" : "day") + (w === "Kurangi" ? " less" : ""); }],
    [/^Jumlah (bulan|hari)$/, function (a, u) { return "Number of " + (u === "bulan" ? "months" : "days"); }],
    [/^(Rp [\d.]+) \/ (\d+ hari|bulan)$/, function (a, m, u) { return m + " / " + (u === "bulan" ? "month" : dur(u)); }],
    [/^([\d.]+) × (\d+) hari$/, "$1 × $2 days"],
    [/^Pembayaran (.+) \((.+)\) dari (.+) diterima\. Jatuh tempo berikutnya (\S+)\.(.*)$/, function (a, per, m, n, d, r) { var x = r.trim(); return "Payment for " + dur(per.replace(/(\d+) × (\d+) hari/, "$1 × $2 days")) + " (" + m + ") from " + n + " received. Next due date " + d + "." + (x ? " " + (tr(x) || x) : ""); }],
    [/^Harga paket (.+) masih kosong, jadi totalnya Rp 0\. Isi harganya di PPP Profiles\.$/, "The price of package $1 is empty, so the total is Rp 0. Set the price in PPP Profiles."],
    [/^(dinonaktifkan, )?menunggak (\d+) hari$/, function (a, d, n) { return (d ? "disabled, " : "") + "overdue " + pl(n, "day", "days"); }],
    [/^(\d+) hari lagi$/, function (a, n) { return "in " + pl(n, "day", "days"); }],
    [/^Jatuh tempo hari ini · jatuh tempo (.+)$/, "Due today · due $1"],
    [/^(\d+) hari lagi · jatuh tempo (.+)$/, function (a, n, d) { return "In " + pl(n, "day", "days") + " · due " + d; }],
    [/^Menunggak \{0\} sejak jatuh tempo (.+)$/, "Overdue {0} since due date $1"],
    [/^tagihan (.+) \{(\d)\}$/, function (a, x, i) { return "bill " + dur(x) + " {" + i + "}"; }],
    [/^di (\S+) sejak (\S+)$/, "in $1 since $2"],
    [/^secret di-disable sejak (\S+)$/, "secret disabled since $1"],
    [/^dipindah ke (\S+) sejak (\S+)$/, "moved to $1 since $2"],
    [/^(secret di-disable|pindah ke (\S+)) (\S+) \((-?\d+) hari lagi\)$/, function (a, w, p, d, n) { return (p ? "moves to " + p : "secret disabled") + " " + d + " (in " + pl(n, "day", "days") + ")"; }],
    [/^(\d+) hari di isolir, lalu secret di-disable$/, function (a, n) { return pl(n, "day", "days") + " in isolation, then the secret is disabled"; }],
    [/^Tanpa (\S+), secret yang lewat tanggal tidak dipindahkan ke Isolir Profile\.$/, "Without $1, overdue secrets are not moved to the Isolir Profile."],
    [/^Buat scheduler (\S+) di router ini\?$/, "Create scheduler $1 on this router?"],
    [/^(\S+) jalan tiap hari pukul 00:01(?:, berikutnya (.+?))?\. Sudah jalan (\d+) kali\.$/, function (a, n, nx, c) { return n + " runs daily at 00:01" + (nx ? ", next " + nx : "") + ". Ran " + c + " times so far."; }],
    [/^(\S+) \(bawaan, dibuat otomatis saat Save\)$/, "$1 (default, created automatically on Save)"],
    [/^(\S+) \(bawaan\)$/, "$1 (default)"],
    [/^Belum ada log (.+) di router\.$/, "No $1 log on the router yet."],
    [/^Belum ada (.+) di router ini\.$/, "No $1 on this router yet."],
    [/^([\d.]+) user hotspot dan ([\d.]+) PPP yang sedang terhubung akan terputus sampai router menyala lagi\.$/, "$1 hotspot users and $2 PPP sessions currently connected will be dropped until the router is back up."],
    [/^Hapus template (.+)\?$/, "Delete template $1?"],
    [/^Tampilan Default dan Small di template ini akan hilang dan tidak bisa dikembalikan\.$/, "The Default and Small layouts in this template will be lost and cannot be restored."],
    [/^Perbarui ke versi (.+)\? Aplikasi menyala ulang beberapa detik\.$/, "Update to version $1? The application restarts for a few seconds."],
    [/^Sudah versi terbaru\. Diperiksa (.+)$/, "Already the latest version. Checked $1"],
    [/^Backup otomatis terakhir gagal: (.+)$/, "The last automatic backup failed: $1"],
    [/^Cadangan terakhir: (.+)$/, "Last safety copy: $1"],
    [/^Tidak terjangkau: (.+) — cek status VPN router di panel utama$/, "Unreachable: $1 — check the router's VPN status in the main panel"],
    [/^Login ke router gagal: (.+)$/, "Router login failed: $1"],
    [/^Tidak bisa terhubung ke (.+)$/, "Cannot connect to $1"],
    [/^Periksa: service \{0\} aktif di router \(IP → Services\), alamat dan port bisa dijangkau dari VPS, serta nama pengguna dan kata sandi benar\.$/, "Check that the {0} service is enabled on the router (IP → Services), the address and port are reachable from the VPS, and the username and password are correct."],
    [/^Isolir dipasang: address-list (\S+), firewall, dan web proxy\.$/, "Isolation installed: address list $1, firewall and web proxy."],
    [/^([\d.]+) voucher berhasil dibuat\.$/, function (a, n) { return pl(n, "voucher", "vouchers") + " created."; }],
    [/^Contoh: pada tanggal \{0\}, laporan dan voucher expired \{1\} dihapus dari router\. Yang tetap ada: (.+?)\. Bila router mati di tanggal itu, dihapus pada hari berikutnya router menyala\. Berjalan otomatis di router \((\S+)\), dengan atau tanpa Telegram\.$/, function (a, keep, sc) { return "Example: on {0}, reports and expired vouchers from {1} are deleted from the router. Kept: " + mo(keep).replace(/ dan /g, " and ") + ". If the router is off on that day, they are deleted the next day it is on. Runs automatically on the router (" + sc + "), with or without Telegram."; }],
    [new RegExp("^(\\d+) " + MO + "$"), function (a) { return mo(a); }],
    [new RegExp("^" + MO + " (\\d{4}) dan sebelumnya$"), function (a) { return mo(a).replace(" dan sebelumnya", " and older"); }],
    [/^Hapus user (.+) dari router\?$/, "Delete user $1 from the router?"],
    [/^Hapus secret (.+) dari router\?$/, "Delete secret $1 from the router?"],
    [/^Hapus router (.+) dari daftar\?$/, "Remove router $1 from the list?"],
    [/^Hapus IP pool (.+)\? Pool ini masih dipakai profil (.+)\.$/, "Delete IP pool $1? This pool is still used by profile(s) $2."],
    [/^Hapus IP pool (.+)\?$/, "Delete IP pool $1?"],
    [/^Hapus profil (.+)\? Masih ada ([\d.]+) voucher yang memakai profil ini\.$/, "Delete profile $1? $2 vouchers still use this profile."],
    [/^Hapus profil (.+)\?$/, "Delete profile $1?"],
    [/^Hapus voucher (.+)\?$/, "Delete voucher $1?"],
    [/^Hapus (.+) dari router\?$/, "Delete $1 from the router?"],
    [/^Hapus ([\d.]+) voucher yang dicentang\?$/, "Delete the $1 checked vouchers?"],
    [/^Hapus (\d+)$/, "Delete $1"],
    [/^Nonaktifkan secret (.+)\?$/, "Disable secret $1?"],
    [/^Nonaktifkan (.+)\?$/, "Disable $1?"],
    [/^Aktifkan (.+)\?$/, "Enable $1?"],
    [/^Putuskan koneksi (.+)\?$/, "Disconnect $1?"],
    [/^Putuskan (\S+)$/, "Disconnect $1"],
    [/^Pilih (\S+)$/, "Select $1"],
    [/^Pelanggan (\S+)$/, "Customer $1"],
    [/^Saring comment (.+)$/, "Filter by comment $1"],
    [/^Simpan perubahan (.+)\?$/, "Save changes to $1?"],
    [/^Blokir (.+) lewat IP binding\?$/, "Block $1 with an IP binding?"],
    [/^Buat IP binding bypassed untuk (.+)\? Perangkat ini bisa internet tanpa login\.$/, "Create a bypassed IP binding for $1? This device will get internet without logging in."],
    [/^Pindahkan (.+) ke profil isolir dan putuskan koneksinya\?$/, "Move $1 to the isolation profile and disconnect it?"],
    [/^Kembalikan (.+) ke isi bawaan\?$/, "Restore $1 to its default content?"],
    [/^Reboot router (.+) sekarang\?$/, "Reboot router $1 now?"],
    [/^Interface (.+) tidak ditemukan di router\.$/, "Interface $1 was not found on the router."],
    [/^Router: (.+)$/, function (a, x) { var p = tr(x); return "Router: " + (p === null ? x : p); }],
    [new RegExp("^" + MO + " (\\d{4})$"), function (a) { return mo(a); }],
    [new RegExp("^(Report|Total|Pendapatan|Laporan) " + MO + " (\\d{4})$"), function (a, w, m, y) { return ({ Report: "Report", Total: "Total", Pendapatan: "Revenue", Laporan: "Report" })[w] + " " + BLN[m] + " " + y; }],
    [new RegExp("^Belum ada pembayaran pada (.+)\\.$"), function (a, x) { return "No payments in " + mo(x) + " yet."; }],
    [new RegExp("^Belum ada pendapatan (.+) pada (.+)\\.$"), function (a, w, x) { return "No " + w + " revenue in " + mo(x) + " yet."; }],
    [/^([\d.]+)-([\d.]+) dari ([\d.]+) item$/, "$1-$2 of $3 items"],
    [/^dari ([\d.]+) item$/, function (a, n) { return "of " + pl(n, "item", "items"); }],
    [/^([\d.]+) item$/, function (a, n) { return pl(n, "item", "items"); }],
    [/^([\d.]+) dari ([\d.]+) baris cocok di halaman ini$/, "$1 of $2 rows match on this page"],
    [/^Halaman (\d+)$/, "Page $1"],
    [/^Hari ini (.+)$/, "Today $1"],
    [/^([\d.]+) segera$/, "$1 due soon"],
    [/^([\d.]+) online$/, "$1 online"],
    [/^([\d.]+) offline$/, "$1 offline"],
    [/^(L2TP|ZeroTier|WireGuard) · (tersambung|terputus)$/, function (a, t, st) { return t + " · " + (st === "tersambung" ? "connected" : "disconnected"); }],
    [/^([\d.]+) terjual$/, "$1 sold"],
    [/^Bulan ini · ([\d.]+) terjual$/, "This month · $1 sold"],
    [/^Bulan ini · ([\d.]+) pembayaran · (.+)$/, function (a, n, v) { return "This month · " + pl(n, "payment", "payments") + " · " + v; }],
    [/^(\d+) dari 30 hari ada pendapatan$/, "Revenue on $1 of 30 days"],
    [/^([\d.]+) hal$/, function (a, n) { return pl(n, "item", "items"); }],
    [/^sisa (.+)$/, "$1 left"],
    [/^• ([\d.]+) data$/, function (a, n) { return "• " + pl(n, "record", "records"); }],
    [/^mulai (.+)$/, "starts $1"],
    [/^(\d+ (tahun|bulan|hari))( \d+ (bulan|hari))*$/, function (a) { return dur(a); }],
    [/^Node\.js (\S+) \(tanpa PHP\)$/, "Node.js $1 (no PHP)"],
    [/^([\d.]+) pelanggan PPP sudah lewat Jatuh Tempo dan masuk Isolir Profile\.$/, "$1 PPP customer(s) are past the Due Date and in the Isolir Profile."],
    [/^([\d.]+) pelanggan PPP jatuh tempo dalam 7 hari\.$/, "$1 PPP customer(s) are due within 7 days."],
    [/^Router ini belum punya scheduler (.+) \(atau namanya belum sesuai nama panel\)\. Tanpa itu, secret yang lewat tanggal tidak dipindahkan ke Isolir Profile\. Scheduler dibuat otomatis saat Anda menyimpan secret, atau buat di halaman Pelanggan PPP.$/, "This router has no $1 scheduler yet (or its name does not match the panel name). Without it, overdue secrets are not moved to the Isolir Profile. The scheduler is created automatically when you save a secret, or create it on the PPP Customers page."],
    [/^Satu scheduler di router \((.*)\) memeriksa semua PPP secret tiap hari\. Secret yang tanggal di comment-nya sudah lewat dipindah ke Isolir Profile, lalu koneksinya diputus 5 menit kemudian\. Pakai tombol ini bila scheduler terhapus atau data di router diubah dari luar panel\.$/, "One scheduler on the router ($1) checks every PPP secret daily. Secrets whose comment date has passed are moved to the Isolir Profile and disconnected 5 minutes later. Use this button if the scheduler was deleted or the router data was changed outside the panel."],
    [/^Menghapus voucher yang masa aktifnya sudah habis, berdasarkan tanggal habisnya\. Saat ini ada ([\d.]+) voucher berstatus Expired\.$/, "Deletes vouchers whose validity has ended, by their expiry date. There are currently $1 vouchers with status Expired."],
    [/^Disimpan di server \((.+)\)\. Simpan juga salinan di luar server sesekali: unduh dari daftar di bawah\.$/, "Stored on the server ($1). Keep a copy outside the server now and then: download it from the list below."],
    [/^Expire Monitor di router belum lengkap \((.+)\): voucher tidak akan kedaluwarsa\. Buka salah satu profil ber-Expired Mode lalu Save untuk memasangnya\.$/, function (a, x) { return "Expire Monitor on the router is incomplete (" + x.replace(/perlu diperbaiki/g, "needs repair") + "): vouchers will not expire. Open any profile with an Expired Mode and Save to install it."; }],
    [/^Anda otomatis keluar karena (\d+) menit tanpa aktivitas\. Silakan login lagi\.$/, "You were signed out automatically after $1 minutes of inactivity. Please sign in again."],
    [/^Router menolak: (.+)$/, "Router refused: $1"],
    [/^User (.*) dihapus\.$/, "User $1 deleted."],
    [/^User (.+) disimpan\.$/, "User $1 saved."],
    [/^Router menolak setelah ([\d.]+) user: (.+)$/, "Router refused after $1 users: $2"],
    [/^Hanya ([\d.]+) dari ([\d.]+) user yang bisa dibuat: kombinasi nama dengan panjang dan Character ini hampir habis\. Perbesar Length atau pakai Character campuran\.$/, "Only $1 of $2 users could be created: name combinations for this length and Character are nearly used up. Increase Length or use mixed Characters."],
    [/^Profil (\S+) disimpan\.(.*)$/, function (a, n, rest) { return "Profile " + n + " saved." + rest.replace(/ Dipasang di router: (.+?)\./, " Installed on the router: $1.").replace(/ Diperbaiki: (.+?)\./, " Repaired: $1."); }],
    [/^Profil (\S+) dihapus\.(.*)$/, function (a, n, rest) { return "Profile " + n + " deleted." + rest.replace(/ Address-list, firewall, dan aturan web proxy isolirnya ikut dihapus \((\d+) aturan\)\./, " Its isolation address list, firewall and web proxy rules were removed too ($1 rules).").replace(" IP pool-nya ikut dihapus.", " Its IP pool was removed too."); }],
    [/^Belum ada di router dan belum ada salinannya: (.+?)\. (.*)$/, "Not on the router and no copy available: $1. $2"],
    [/^([\d.]+) voucher kedaluwarsa \(habis (.+) – (.+)\) dihapus\.$/, "$1 expired vouchers (expired $2 – $3) deleted."],
    [/^Tidak ada voucher kedaluwarsa dengan tanggal habis (.+)\.$/, "No expired vouchers with expiry date $1."],
    [/^Koneksi (.+) diputuskan\.$/, "$1 disconnected."],
    [/^(.+) dijadikan IP binding (blocked|bypassed)\.$/, "$1 set as a $2 IP binding."],
    [/^Type diubah ke (.+)\.$/, "Type changed to $1."],
    [/^([\d.]+) item diputuskan dari Hotspot Active\.$/, "$1 items disconnected from Hotspot Active."],
    [/^([\d.]+) item dihapus\.$/, "$1 items deleted."],
    [/^IP pool (.+) dihapus\.$/, "IP pool $1 deleted."],
    [/^IP pool (.+) disimpan\.$/, "IP pool $1 saved."],
    [/^([\d.]+) koneksi diputuskan\.$/, "$1 connections disconnected."],
    [/^Jumlah (bulan|hari) antara 1 dan 120\.$/, function (a, u) { return "Number of " + (u === "bulan" ? "months" : "days") + " must be between 1 and 120."; }],
    [/^([\d.]+) pelanggan dibayar \((.+)\)\.(?: ([\d.]+) gagal\.)?$/, function (a, n, s, f) { return n + " customer(s) paid (" + s + ")." + (f ? " " + f + " failed." : ""); }],
    [/^Perhatian: profil (\S+) tanpa (.+?)\. Setiap secret yang memakainya wajib diisi alamatnya sendiri, kalau tidak PPPoE tidak bisa tersambung\.(.*)$/, function (a, n, w, r) { return "Warning: profile " + n + " has no " + w.replace(" dan ", " and ") + ". Every secret using it must have its own address, otherwise PPPoE cannot connect." + r; }],

    [/^Scheduler (\S+) dibuat\. Router memeriksa semua secret tiap hari pukul 00:01 dan tiap kali menyala\.$/, "Scheduler $1 created. The router checks every secret daily at 00:01 and every time it starts."],
    [/^Scheduler (\S+) belum ada di router ini, jadi dibuat otomatis\.$/, "Scheduler $1 was missing on this router, so it was created automatically."],
    [/^Isolir Profile tidak boleh sama dengan Main Profile\. Pilih profil isolir, misalnya (.+)\.$/, "Isolir Profile cannot be the same as Main Profile. Choose an isolation profile, e.g. $1."],
    [/^Perhatian: Isolir Profile (.+) tidak punya (.+)\. Setelah diisolir, (.+) tidak akan bisa tersambung sampai profil itu dilengkapi\.$/, "Warning: Isolir Profile $1 has no $2. Once isolated, $3 cannot connect until that profile is completed."],
    [/^Profil (\S+) dipasang lengkap di router: address-list isolir, firewall, dan web proxy ke halaman pemberitahuan\.$/, "Profile $1 fully installed on the router: isolation address list, firewall and web proxy to the notice page."],
    [/^Profil (\S+) belum terpasang lengkap \(firewall \/ web proxy\)\. Buka PPP Profiles, edit profil (\S+) lalu Save supaya aturan isolirnya dipasang ulang\.$/, "Profile $1 is not fully installed (firewall / web proxy). Open PPP Profiles, edit profile $2 and Save to reinstall its isolation rules."],
    [/^Start Date (\S+) diatur ulang ke hari ini\.(.*)$/, function (a, n, r) { return "Start Date for " + n + " reset to today." + jt(r); }],
    [/^Secret (\S+) disimpan\.(.*)$/, function (a, n, r) { return "Secret " + n + " saved." + jt(r); }],
    [/^Harga paket (.+) belum diisi, jadi tagihannya Rp 0\. Isi harganya di PPP Profiles\.$/, "The price of package $1 is not set, so the bill is Rp 0. Set the price in PPP Profiles."],
    [/^([\d.]+) secret dihapus\. Riwayat pembayarannya tetap tersimpan\.$/, "$1 secrets deleted. Their payment history is kept."],
    [/^Secret (\S+) dihapus\. Riwayat pembayarannya tetap tersimpan\.$/, "Secret $1 deleted. Its payment history is kept."],
    [/^Secret (\S+) dinonaktifkan\.$/, "Secret $1 disabled."],
    [/^Secret (\S+) diaktifkan\.$/, "Secret $1 enabled."],
    [/^(\S+) dipindahkan ke profil (\S+) dan koneksinya diputuskan\.$/, "$1 moved to profile $2 and disconnected."],
    [/^(\S+) masih lewat Jatuh Tempo\. Terima pembayarannya untuk mengembalikan ke Main Profile\.$/, "$1 is still past the Due Date. Accept the payment to return it to the Main Profile."],
    [/^(\S+) dikembalikan ke Main Profile\.$/, "$1 returned to the Main Profile."],
    [/^Laporan (.+) – (.+) dihapus: (.+)\.$/, function (a, f, t2, m) { return "Report " + f + " – " + t2 + " deleted: " + m.replace(/ dan /g, " and ").replace(/penjualan voucher/g, "voucher sales").replace(/pembayaran PPPoE/g, "PPPoE payments").replace(/catatan/g, "records") + "."; }],
    [/^Router disimpan dan berhasil terhubung\. Zona waktu: (.+)\.$/, "Router saved and connected. Time zone: $1."],
    [/^Router disimpan, tetapi gagal terhubung: (.*)$/, "Router saved, but the connection failed: $1"],
    [/^Router tidak terhubung: (.*)$/, "Router not connected: $1"],
    [/^Pengaturan disimpan\.(?: Scheduler isolir ([\d.]+) pelanggan diperbarui\.)?$/, function (a, n) { return "Settings saved." + (n ? " Isolation scheduler updated for " + n + " customer(s)." : ""); }],
    [/^Profil dan scheduler isolir ([\d.]+) pelanggan sudah disamakan dengan data tagihan\.$/, "Profiles and isolation schedulers of $1 customer(s) now match the billing data."],
    [/^Backup otomatis aktif: setiap hari pukul (.+), menyimpan ([\d.]+) backup terakhir di server\.$/, "Automatic backup on: every day at $1, keeping the last $2 backups on the server."],
    [/^Backup dibuat: (.+)\.$/, "Backup created: $1."],
    [/^Backup gagal: (.+)$/, "Backup failed: $1"],
    [/^Backup (.+) dihapus\.$/, "Backup $1 deleted."],
    [/^Versi baru tersedia(?:: (.+))?\.$/, function (a, v) { return "A new version is available" + (v ? ": " + v : "") + "."; }],
    [/^Sudah versi terbaru \((.+)\)\.$/, "Already the latest version ($1)."],
    [/^File ini bukan backup (.+)\.$/, "This file is not a $1 backup."],
    [/^Restore selesai: ([\d.]+) file dipulihkan(?:, ([\d.]+) file diabaikan)?\. Keadaan sebelumnya disimpan di (.+)\.$/, function (a, n, b, p) { return "Restore finished: " + n + " files restored" + (b ? ", " + b + " files skipped" : "") + ". The previous state was saved in " + p + "."; }],
    [/^Token dan Chat ID dihapus\. Notifikasi Telegram berhenti(.*)$/, "Token and Chat ID removed. Telegram notifications stopped$1"],
    [/^Pesan tes gagal: (.+)\. Periksa token, Chat ID, dan pastikan Anda sudah menekan Start di bot\.$/, "Test message failed: $1. Check the token and Chat ID, and make sure you pressed Start in the bot."],
    [/^Pengaturan notifikasi disimpan\.( Notifikasi dari router dipasang saat router dibuka di panel\.)?$/, function (a, x) { return "Notification settings saved." + (x ? " Router notifications are installed when the router is opened in the panel." : ""); }],
    [/^Nama template (.+) sudah dipakai\.$/, "Template name $1 is already used."],
    [/^Template (.+) dibuat dari salinan (.+) \(Default dan Small\)\. Silakan ubah lalu Save\.$/, "Template $1 created as a copy of $2 (Default and Small). Edit it, then Save."],
    [/^Nama template diubah menjadi (.+)\.$/, "Template renamed to $1."],
    [/^Template (.+) sekarang dipakai saat Print\.$/, "Template $1 is now used when printing."],
    [/^Template belum disimpan\. (.*)$/, "Template not saved. $1"],
    [/^Template (.+) dikembalikan ke isi bawaan(.*)\.$/, "Template $1 restored to its default content$2."],
    [/^Template (.+) dihapus\.$/, "Template $1 deleted."],
    [/^Template (.+) disimpan\.$/, "Template $1 saved."],
    [/^Perintah reboot terkirim ke (.+?)\.(.*)$/, function (a, n, r) { return "Reboot command sent to " + n + "." + r.replace(/Router menyala ulang/, "The router restarts"); }],
    [/^(.+) dinonaktifkan\.$/, "$1 disabled."],
    [/^(.+) diaktifkan\.$/, "$1 enabled."],
    [/^(.+) dihapus\.$/, "$1 deleted."],
    [/^Wajib diisi karena profil (.+) tidak punya (IP pool|Local Address)$/, "Required because profile $1 has no $2"],
    [/^(.+) belum ada: profil (.+) tidak punya (.+) dan di secret (ini )?juga kosong\. (.*)$/, function (a, w, p, x, i, r) { return w.replace(/ dan /g, " and ") + " missing: profile " + p + " has no " + x + " and it is empty on this secret too. " + (r.indexOf("Isi di sini") === 0 ? "Fill it in here, or complete the profile in PPP Profiles." : r); }],
    [/^Paling (kecil|besar|banyak|sedikit) (.+)$/, function (a, w, n) { return ({ kecil: "At least ", besar: "At most ", banyak: "At most ", sedikit: "At least " })[w] + n + (/banyak|sedikit/.test(w) ? " characters" : ""); }],
    [/^Harus kelipatan (.+)$/, "Must be a multiple of $1"],
    [/^Isi Validity dulu \(misalnya 30d\) supaya Jatuh Tempo bisa dihitung$/, "Fill in Validity first (e.g. 30d) so the Due Date can be calculated"],
    [/^Contoh: pada tanggal (.+)$/, function (a) { return a; }]
  ];
  function jt(r) {
    return r.replace(" Kebal bayar: tanpa tagihan dan tidak diisolir.", " Payment exempt: no bill and never isolated.").replace(/ Jatuh Tempo (\S+)\./, " Due Date $1.");
  }

  // ================= ID: English → Indonesia =================
  var ID = {
    "Overview": "Ringkasan", "Back to panel": "Kembali ke panel", "Settings": "Pengaturan", "Sign out": "Keluar",
    "Add": "Tambah", "Add IP Binding": "Tambah IP Binding", "Add IP Pool": "Tambah IP Pool", "Add Isolir": "Tambah Isolir", "Add Isolir Profile": "Tambah Profil Isolir",
    "Add PPP Profile": "Tambah PPP Profile", "Add PPP User": "Tambah PPP User", "Add Profile": "Tambah Profil", "Add Router": "Tambah Router", "Add User": "Tambah User",
    "Add User Profile": "Tambah User Profile", "Edit": "Ubah", "Edit IP Pool": "Ubah IP Pool", "Edit Isolir Profile": "Ubah Profil Isolir", "Edit PPP Profile": "Ubah PPP Profile",
    "Edit PPP User": "Ubah PPP User", "Edit Router": "Ubah Router", "Edit User": "Ubah User", "Edit User Profile": "Ubah User Profile",
    "About": "Tentang", "Admin Password": "Kata Sandi Admin", "Author": "Pembuat", "Cancel": "Batal", "Change Password": "Ganti Kata Sandi", "Character": "Karakter",
    "Clear Filter": "Hapus Saringan", "Company": "Perusahaan", "Confirm Password": "Ulangi Kata Sandi", "Connect": "Hubungkan", "Create Scheduler": "Buat Scheduler",
    "Currency": "Mata Uang", "Current Logo": "Logo Saat Ini", "Current Password": "Kata Sandi Saat Ini", "Disable": "Nonaktifkan", "Disabled": "Nonaktif",
    "Enable": "Aktifkan", "Enabled": "Aktif", "Explanation": "Penjelasan", "Export": "Ekspor", "General": "Umum", "Generate User": "Generate User",
    "Last Generate": "Generate Terakhir", "Last Logged Out": "Terakhir Logout", "Licence": "Lisensi", "Messages": "Pesan", "Move to Isolir": "Pindahkan ke Isolir",
    "Name": "Nama", "Name Length": "Panjang Nama", "New Password": "Kata Sandi Baru", "Next Pool": "Pool Berikutnya", "Next Run": "Jalan Berikutnya", "None": "Tidak ada",
    "Only One": "Hanya Satu", "Panel Name": "Nama Panel", "Phone": "Telepon", "Preview": "Pratinjau", "Print": "Cetak", "Print QR": "Cetak QR", "Qty": "Jumlah",
    "Read Me": "Petunjuk", "Reinstall Scheduler": "Pasang Ulang Scheduler", "Reload Data": "Muat Ulang Data", "Remove": "Hapus", "Remove Active": "Hapus yang Aktif",
    "Rename": "Ganti Nama", "Report": "Laporan", "Reset counters": "Reset penghitung", "Restore": "Pulihkan", "Router Name": "Nama Router", "Rule": "Aturan",
    "Run Count": "Jumlah Jalan", "Save": "Simpan", "Save & Connect": "Simpan & Hubungkan", "Search": "Cari", "Search log…": "Cari log…", "Since": "Sejak",
    "Source": "Sumber", "Time": "Waktu", "Upload": "Unggah", "Upload Logo": "Unggah Logo", "User Detail": "Detail User", "User List": "Daftar User", "User Mode": "Mode User",
    "Variables": "Variabel", "Vouchers": "Voucher", "Website": "Situs web", "WhatsApp Message": "Pesan WhatsApp", "Voucher Note": "Catatan Voucher", "Hotspot Name": "Nama Hotspot",
    "Template Editor": "Template Editor", "Router Info": "Info Router", "Phone number": "Nomor telepon", "Address": "Alamat", "Status": "Status", "Type": "Tipe",
    "Expired": "Kedaluwarsa", "Detail": "Detail", "Services": "Layanan", "Service": "Layanan", "Bytes In / Out": "Byte Masuk / Keluar", "Total User": "Total User",
    "Price Rp": "Harga Rp", "Selling Price Rp": "Harga Jual Rp", "Interface": "Interface", "Main Profile": "Main Profile", "Session": "Sesi", "Data limit": "Data limit",
    "Time limit": "Time limit", "User profile": "User profile", "Select": "Pilih", "View Voucher": "Lihat Voucher", "View": "Lihat", "Yes": "Ya", "OK": "OK", "Close": "Tutup", "Delete": "Hapus", "Pay": "Bayar"
  };
  var PI = [
    [/^Remove (\d+)$/, "Hapus $1"],
    [/^Router: (.+)$/, function (a, x) { var p = tr(x); return "Router: " + (p === null ? x : p); }]
  ];

  var D = lang === "en" ? EN : ID, P = lang === "en" ? PE : PI;
  var norm = function (s) { return String(s).replace(/\s+/g, " ").trim(); };
  var nk = function (o) { var r = {}; for (var k in o) if (Object.prototype.hasOwnProperty.call(o, k)) r[norm(k)] = o[k]; return r; };
  EN = nk(EN); ID = nk(ID);
  D = lang === "en" ? EN : ID;
  // teks yang memang tidak perlu diterjemahkan dalam bahasa ini (sumber berbahasa sama) → bukan "missing"
  var KNOWN = Object.create(null), kk;
  for (kk in (lang === "en" ? ID : EN)) KNOWN[kk] = 1;
  // istilah MikroTik/Mikhmon & nama yang sengaja tidak diterjemahkan di kedua bahasa
  ("Bilingku|Billing & Hotspot|Billing & Hotspot MikroTik|Hotspot|PPP|PPPoE|User Profile|Hotspot Active|Hosts|IP Bindings|Cookies|PPP Profiles|PPP Active|PPP User|IP Pool|Scheduler|Netwatch|Log|Template Editor|" +
   "Reboot|Reboot Router|Generate|Time Limit|Data Limit|Lock User|MAC Address|Shared Users|Rate Limit|Expired Mode|Selling Price|Price|Address Pool|Parent Queue|Local Address|Remote Address|" +
   "Address List|DNS Server|DNS Name|Start Date|PPP Name|Isolir Profile|Main Profile|Caller ID|Time Zone|Start Time|Chat ID|To Address|Validity|Comment|Profile|Uptime|Server|Interval|" +
   "Online|Offline|Expired|Disabled|Enabled|Bypass|Login|Logo|Secret|Secrets|Username|Password|Ranges|Rx|Tx|Up|Down|Ping|Host|Timeout|Traffic|Interface|User|Voucher|QR|CSV|XLSX|" +
   "Mikhmon|RouterOS|MikroTik|Default|Small|Template|TEMPLATE|RESET|Reset|Remove|Notice|Record|Remove & Record|Notice & Record|Rp 0|Router|English|Bahasa Indonesia|Language / Bahasa|" +
   "Facebook|Phone|Website|Domain|IP|DNS|Backup|Restore|Upload|Preview|Status|Type|Detail|Total User|Bytes In / Out|Rate limit [up/down]|Character|Prefix|Qty|Vouchers|Session|" +
   "Isolir|Item|Filter|Variables|Source|Since|Rule|Run Count|Next Run|Remove Active|Reset counters|Messages|Services|Service|Address|Address : Port|Admin Password|Panel|Bot|Menu|" +
   "© 2026 suwazed|Ranges|Next Pool|Price Rp|Selling Price Rp|Time|Data limit|Time limit|User profile|User Mode|Name Length|Last Generate|Last Logged Out|User List|User Detail|Read Me|Generate User|" +
   "View Voucher|Explanation|Licence|Author|API Class|Print|Print QR|Export|Reload Data|Create Scheduler|Reinstall Scheduler|Move to Isolir|Change Password|Current Password|" +
   "New Password|Confirm Password|Panel Name|Router Name|Hotspot Name|Company|Currency|Current Logo|Voucher Note|WhatsApp Message|General|Only One|Connect|Save & Connect|" +
   "Add|Edit|Save|Cancel|Search|Rename|About|None|yes|no|all|any|none|default|regular|blocked|bypassed|yes / no|cookie|isolir|admin").split("|").forEach(function (x) { KNOWN[x] = 1; });
  // teks sumber yang cocok dengan pola bahasa lain juga dikenal (mis. pesan dinamis berbahasa Indonesia di mode Indonesia)
  var OTHERP = lang === "en" ? PI : PE;
  var known = function (k) {
    if (k in KNOWN || /^(Bilingku )?v?\d+\.\d+\.\d+$/.test(k)) return true;
    for (var i = 0; i < OTHERP.length; i++) if (OTHERP[i][0].test(k)) return true;
    return false;
  };
  var OUT = Object.create(null);
  for (var ko in D) OUT[D[ko]] = 1;

  var cache = Object.create(null), missing = Object.create(null);
  function look(k) {
    if (k in D) return D[k];
    for (var i = 0; i < P.length; i++) {
      var p = P[i];
      if (p[0].test(k)) return k.replace(p[0], p[1]);
    }
    return null;
  }
  function tr(k) {
    if (k in D) return D[k];
    if (k in OUT || known(k)) return null;
    if (k in cache) return cache[k];
    var r = look(k);
    if (r === k) { cache[k] = null; return null; }
    var SEPS = [" · ", " — "];
    for (var si = 0; r === null && si < SEPS.length; si++) {
      if (k.indexOf(SEPS[si]) <= 0) continue;
      // teks gabungan "a · b · c" / "Judul — Bilingku": terjemahkan per bagian; bagian yang tidak dikenal dicatat sendiri
      var parts = k.split(SEPS[si]), ch = false;
      for (var j = 0; j < parts.length; j++) { var x = tr(parts[j]); if (x !== null) { parts[j] = x; ch = true; } }
      if (ch) r = parts.join(SEPS[si]);
      else { cache[k] = null; return null; }
    }
    if (r === null) {
      // label dengan jumlah: "Online (5)"
      var c = /^(.+) \(([\d.]+)\)$/.exec(k);
      if (c && (c[1] in D)) r = D[c[1]] + " (" + c[2] + ")";
      else if (c && (known(c[1]) || c[1] in OUT)) { cache[k] = null; return null; }
    }
    if (r === null) {
      // tanda baca di ujung: "Simpan?" "Hapus…" "Catatan:" "(opsional)"
      var m = /^([(«"“]?)(.+?)([?:.…!)»"”]+)$/.exec(k);
      if (m && m[2] in D) r = m[1] + D[m[2]] + m[3];
    }
    if (Object.keys(cache).length > 5000) cache = Object.create(null);
    cache[k] = r;
    if (r === null) missing[k] = 1; else OUT[r] = 1;
    return r;
  }
  function t(s) {
    if (s == null) return s;
    s = String(s);
    var k = norm(s);
    if (!k || !/[A-Za-z]/.test(k)) return s;
    var r = tr(k);
    if (r === null || r === undefined) return s;
    var a = s.search(/\S/), b = s.length - s.match(/\s*$/)[0].length;
    return s.slice(0, a) + r + s.slice(b);
  }

  var SKIP = "script,style,pre,code,textarea,.mono,.notr,.codewrap,.logs";
  var ATTRS = ["title", "placeholder", "aria-label"];
  var INL = { B: 1, STRONG: 1, I: 1, EM: 1, CODE: 1, A: 1, KBD: 1, U: 1, SPAN: 1 };
  // elemen yang kalimatnya sudah diproses utuh: isi teksnya dicatat, diproses ulang bila isinya diganti skrip
  var isDone = function (el) { return el.__bkc !== undefined && el.__bkc === el.textContent; };
  // kalimat yang dipotong elemen inline: "Klik <b>Save</b> lalu ..." → kunci "Klik {0} lalu ..."
  function compound(el) {
    if (isDone(el)) return;
    var ch = el.childNodes, txt = 0, els = [], key = "";
    if (ch.length < 2) return;
    for (var i = 0; i < ch.length; i++) {
      var n = ch[i];
      if (n.nodeType === 3) { key += n.nodeValue; if (/[A-Za-z]{2}/.test(n.nodeValue)) txt++; }
      else if (n.nodeType === 1 && INL[n.tagName] && !n.querySelector("svg,input,select,button")) { key += "{" + els.length + "}"; els.push(n); }
      else return;
    }
    if (!txt || !els.length) return;
    key = norm(key);
    var r = key in D ? D[key] : look(key);
    if ((r === null || r === key) && (known(key) || key in OUT)) { el.__bkc = el.textContent; return; }
    if (r === null || r === key) {
      // catat kalimat utuhnya hanya bila ada potongan yang memang belum dikenal
      for (var q = 0; q < ch.length; q++) if (ch[q].nodeType === 3) { var fk = norm(ch[q].nodeValue); if (/[A-Za-z]{2}/.test(fk) && tr(fk) === null && !(fk in OUT) && !known(fk) && (fk in missing)) { missing[key] = 1; break; } }
      return;
    }
    OUT[r] = 1;
    var f = document.createDocumentFragment(), seg = r.split(/(\{\d+\})/);
    for (var j = 0; j < seg.length; j++) {
      var mm = /^\{(\d+)\}$/.exec(seg[j]);
      if (mm && els[+mm[1]]) f.appendChild(els[+mm[1]]);
      else if (seg[j]) { f.appendChild(document.createTextNode(seg[j])); OUT[norm(seg[j])] = 1; }
    }
    // spasi di tepi dipertahankan
    el.textContent = "";
    el.appendChild(f);
    el.__bkc = el.textContent;
  }
  function trText(n) {
    var p = n.parentElement;
    if (!p || p.closest(SKIP)) return;
    if (isDone(p)) return;
    var v = n.nodeValue, r = t(v);
    if (r !== v) n.nodeValue = r;
  }
  function trAttrs(el) {
    if (el.closest && el.closest(".notr")) return;
    compound(el);
    for (var i = 0; i < ATTRS.length; i++) {
      var a = ATTRS[i], v = el.getAttribute(a);
      if (v) { var r = t(v); if (r !== v) el.setAttribute(a, r); }
    }
    // tombol <input type=submit|button> menampilkan value
    if (el.tagName === "INPUT" && /^(submit|button)$/i.test(el.type) && el.value) { var r2 = t(el.value); if (r2 !== el.value) el.value = r2; }
    // <option> dalam <select>
  }
  function walk(root) {
    if (root.nodeType === 3) { trText(root); return; }
    if (root.nodeType !== 1) return;
    if (root.matches && root.matches(SKIP)) return;
    trAttrs(root);
    var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT, {
      acceptNode: function (n) { return n.nodeType === 1 && n.matches(SKIP) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT; }
    });
    var n;
    while ((n = w.nextNode())) { if (n.nodeType === 3) trText(n); else trAttrs(n); }
  }
  // halaman disembunyikan sebentar sampai teksnya diterjemahkan (tanpa kedip teks bahasa lain)
  var st = document.createElement("style");
  st.textContent = "html.bk-tr body{visibility:hidden}";
  (document.head || de).appendChild(st);
  de.classList.add("bk-tr");
  var shown = function () { de.classList.remove("bk-tr"); };
  setTimeout(shown, 1500);
  function start() {
    try {
      walk(document.body);
      if (document.title) document.title = t(document.title);
    } finally { shown(); }
    new MutationObserver(function (ms) {
      for (var i = 0; i < ms.length; i++) {
        var m = ms[i];
        if (m.type === "childList") { if (m.target.nodeType === 1 && !m.target.closest(SKIP)) compound(m.target); for (var j = 0; j < m.addedNodes.length; j++) walk(m.addedNodes[j]); }
        else if (m.type === "characterData") trText(m.target);
        else if (m.type === "attributes") trAttrs(m.target);
      }
    }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });
  }
  function setLang(l) {
    try { localStorage.setItem("bk.lang", l === "id" ? "id" : "en"); } catch (e) { /* abaikan */ }
    location.reload();
  }
  function bind() {
    var sel = document.getElementById("langSel");
    if (sel) { sel.value = lang; sel.addEventListener("change", function () { setLang(sel.value); }); }
  }
  window.BKI18N = { lang: lang, t: t, set: setLang, missing: function () { return Object.keys(missing); } };
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", function () { bind(); start(); });
  else { bind(); start(); }
})();
