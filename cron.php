<?php
/**
 * Cron Job (cPanel): backup otomatis harian tanpa harus membuka panel.
 * Alamat lengkapnya (dengan kunci) tampil di Admin Settings → Backup Otomatis, contoh perintah Cron Job:
 *   wget -q -O /dev/null "https://domain-anda/bilingku/cron.php?key=KUNCI"
 * atau lewat PHP CLI:  php /home/USER/public_html/bilingku/cron.php KUNCI
 */
require __DIR__ . '/inc/core.php';
header('Content-Type: text/plain; charset=utf-8');
$key = PHP_SAPI === 'cli' ? (string)($argv[1] ?? '') : (string)($_GET['key'] ?? '');
$a = cfg('autobackup', []) ?: [];
if (empty($a['key']) || !hash_equals((string)$a['key'], $key)) { http_response_code(403); exit("Kunci salah.\n"); }
$tz = (string)setting('tz');
foreach (routers() as $r) { if (!empty($r['tz']) && in_array($r['tz'], timezone_identifiers_list(), true)) { $tz = $r['tz']; break; } }
if ($tz !== '' && in_array($tz, timezone_identifiers_list(), true)) @date_default_timezone_set($tz);
$name = ab_tick();
echo $name !== '' ? "Backup dibuat: $name\n" : (ab_cfg()['on'] ? "Belum waktunya atau sudah dibuat hari ini.\n" : "Backup otomatis mati di Admin Settings.\n");
