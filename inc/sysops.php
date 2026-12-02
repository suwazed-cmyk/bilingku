<?php
/**
 * Operasional edisi hosting (pasangan lib/sysops.js versi VPS):
 * backup manual & otomatis harian (Cron Job cPanel atau saat panel dibuka), dan pembaruan satu klik dari GitHub.
 */

define('BK_DIR', DATA . '/backup');
define('UPD_REPO', 'suwazed-cmyk/bilingku');
define('UPD_BRANCH', 'php-hosting');

/* ---------- backup ---------- */

function backup_files()
{
    $f = [];
    foreach (['png', 'jpg', 'gif', 'webp'] as $x) {
        $p = ROOT . '/assets/upload/logo.' . $x;
        if (is_file($p)) $f['upload/logo.' . $x] = $p;
    }
    return $f;
}
/** Isi backup: data panel (format data/*.json.php, sama dengan versi VPS dan versi lama) + logo. */
function backup_to_zip($z)
{
    foreach (db_export() as $name => $s) $z->addFromString('data/' . $name, $s);
    foreach (backup_files() as $name => $p) $z->addFile($p, $name);
}
function backup_write($path, $note = '')
{
    if (!class_exists('ZipArchive')) throw new Exception('Hosting tidak mendukung ZipArchive');
    $z = new ZipArchive();
    if ($z->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new Exception('File backup tidak bisa dibuat di ' . dirname($path));
    backup_to_zip($z);
    $z->addFromString('bilingku-backup.txt', APP_NAME . ' ' . APP_VER . "\nDibuat " . date('Y-m-d H:i:s') . ($note !== '' ? "\n" . $note : '') . "\n");
    $z->close();
    @chmod($path, 0600);
}
const BK_RE = '/^backup-[a-z0-9-]+-\d{8}-\d{6}-(auto|manual)\.zip$/';
function backups_list()
{
    $out = [];
    foreach (glob(BK_DIR . '/backup-*.zip') ?: [] as $p) {
        $n = basename($p);
        if (!preg_match(BK_RE, $n)) continue;
        $out[] = ['name' => $n, 'size' => (int)filesize($p), 'at' => (int)filemtime($p), 'auto' => substr($n, -9) === '-auto.zip'];
    }
    usort($out, function ($a, $b) { return $b['at'] <=> $a['at'] ?: strcmp($b['name'], $a['name']); });
    return $out;
}
function backup_path($name) { return preg_match(BK_RE, (string)$name) ? BK_DIR . '/' . $name : null; }
function ab_cfg()
{
    $a = cfg('autobackup', []) ?: [];
    return ['on' => !empty($a['on']), 'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($a['time'] ?? '')) ? $a['time'] : '02:00',
        'keep' => in_array(intv($a['keep'] ?? 0), [3, 7, 14, 30], true) ? intv($a['keep']) : 7, 'last' => (string)($a['last'] ?? ''), 'key' => (string)($a['key'] ?? '')];
}
/** Kunci rahasia untuk alamat Cron Job (cron.php?key=…). */
function ab_key()
{
    $a = cfg('autobackup', []) ?: [];
    if (empty($a['key'])) { $a['key'] = bin2hex(random_bytes(12)); cfg_set('autobackup', $a); }
    return $a['key'];
}
function backup_save($kind = 'manual')
{
    if (!is_dir(BK_DIR) && !@mkdir(BK_DIR, 0700, true)) throw new Exception('Folder ' . BK_DIR . ' tidak bisa dibuat');
    @file_put_contents(BK_DIR . '/.htaccess', "Require all denied\n");
    @file_put_contents(BK_DIR . '/index.php', '<?php http_response_code(403);');
    $name = 'backup-' . app_slug() . '-' . date('Ymd-His') . '-' . ($kind === 'auto' ? 'auto' : 'manual') . '.zip';
    backup_write(BK_DIR . '/' . $name, $kind === 'auto' ? 'backup otomatis' : 'backup manual');
    if ($kind === 'auto') {
        $autos = array_values(array_filter(backups_list(), function ($x) { return $x['auto']; }));
        foreach (array_slice($autos, ab_cfg()['keep']) as $x) @unlink(BK_DIR . '/' . $x['name']);
    }
    return $name;
}
/** Backup otomatis harian; dipanggil Cron Job (cron.php) atau saat panel dibuka. Sekali per hari setelah jam yang dipilih. */
function ab_tick()
{
    $a = ab_cfg();
    if (!$a['on']) return '';
    $t = date('Y-m-d');
    if ($a['last'] === $t || date('H:i') < $a['time']) return '';
    $lk = @fopen(DATA . '/autobackup.lock', 'c');
    if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) { fclose($lk); return ''; }
    $cur = cfg('autobackup', []) ?: [];
    try {
        $name = backup_save('auto');
        cfg_set('autobackup', ['last' => $t, 'lastName' => $name, 'lastErr' => ''] + $cur);
    } catch (Throwable $e) {
        $name = '';
        cfg_set('autobackup', ['last' => $t, 'lastErr' => $e->getMessage()] + $cur);
    }
    if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
    return $name;
}

/* ---------- pembaruan dari GitHub ---------- */

/** ok = bisa diperbarui dari panel; panel = add-on Gerbangku; nozip = hosting tanpa ZipArchive; noperm = folder aplikasi tidak bisa ditulis. */
function upd_mode()
{
    if (is_file(DATA . '/panel-link.json')) return 'panel';
    if (!class_exists('ZipArchive')) return 'nozip';
    if (!is_writable(ROOT) || !is_writable(ROOT . '/inc') || !is_writable(ROOT . '/pages')) return 'noperm';
    return 'ok';
}
function http_fetch($url, $timeout = 30)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'Bilingku/' . APP_VER]);
        $r = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($r === false || $code >= 400) return [null, $err ?: 'HTTP ' . $code];
        return [$r, ''];
    }
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'header' => "User-Agent: Bilingku/" . APP_VER . "\r\n"]]);
    $r = @file_get_contents($url, false, $ctx);
    return $r === false ? [null, 'tidak bisa menghubungi github.com'] : [$r, ''];
}
function parse_changelog($s)
{
    $out = []; $cur = null;
    foreach (preg_split('/\r?\n/', (string)$s) as $line) {
        if (preg_match('/^##\s+v?(\d+\.\d+\.\d+)/', $line, $m)) { $out[] = ['v' => $m[1], 'items' => []]; $cur = count($out) - 1; }
        elseif ($cur !== null && preg_match('/^\s*-\s+(.*)$/', $line, $m)) $out[$cur]['items'][] = $m[1];
    }
    return $out;
}
function upd_check()
{
    $raw = 'https://raw.githubusercontent.com/' . UPD_REPO . '/' . UPD_BRANCH . '/';
    [$core, $err] = http_fetch($raw . 'inc/core.php?t=' . time(), 20);
    if ($core === null) return upd_store(['error' => 'Gagal menghubungi GitHub: ' . $err]);
    $latest = preg_match("/define\\('APP_VER', '([^']+)'\\)/", $core, $m) ? $m[1] : '';
    [$cl] = http_fetch($raw . 'CHANGELOG.md?t=' . time(), 20);
    $loc = array_column(parse_changelog((string)@file_get_contents(ROOT . '/CHANGELOG.md')), 'v');
    $newer = $latest !== '' && version_compare($latest, APP_VER, '>');
    $changes = $newer ? array_slice(array_values(array_filter(parse_changelog((string)$cl), function ($x) use ($loc) { return !in_array($x['v'], $loc, true) && version_compare($x['v'], APP_VER, '>'); })), 0, 10) : [];
    return upd_store(['latest' => $latest, 'newer' => $newer, 'changes' => $changes, 'error' => '']);
}
function upd_store($u) { $u['at'] = time(); db_save('update_check', $u); return $u; }
function upd_last() { $u = db_load('update_check'); return $u ?: null; }
/** Unduh ZIP branch hosting dari GitHub, lalu salin di atas aplikasi ini. Folder data/ dan logo tidak disentuh. */
function upd_apply()
{
    if (upd_mode() !== 'ok') return ['ok' => false, 'error' => 'Pembaruan otomatis tidak bisa di hosting ini. Unduh ZIP terbaru lalu unggah manual.'];
    @set_time_limit(300);
    [$zipData, $err] = http_fetch('https://codeload.github.com/' . UPD_REPO . '/zip/refs/heads/' . UPD_BRANCH, 120);
    if ($zipData === null) return ['ok' => false, 'error' => 'Unduhan gagal: ' . $err];
    $tmp = DATA . '/update-' . bin2hex(random_bytes(4));
    @mkdir($tmp, 0700, true);
    $zf = $tmp . '/u.zip';
    file_put_contents($zf, $zipData);
    $z = new ZipArchive();
    if ($z->open($zf) !== true) { upd_rmdir($tmp); return ['ok' => false, 'error' => 'File pembaruan rusak.']; }
    $n = 0; $fail = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $name = $z->getNameIndex($i);
        $rel = preg_replace('#^[^/]+/#', '', $name); // buang folder teratas "bilingku-php-hosting/"
        if ($rel === '' || substr($rel, -1) === '/') continue;
        if (preg_match('#(^|/)\.\.(/|$)#', $rel) || preg_match('#^(data|assets/upload)/#', $rel)) continue;
        $dst = ROOT . '/' . $rel;
        if (!is_dir(dirname($dst)) && !@mkdir(dirname($dst), 0755, true)) { $fail++; continue; }
        $data = $z->getFromIndex($i);
        $part = $dst . '.upd' . mt_rand();
        if (@file_put_contents($part, $data) === false || !@rename($part, $dst)) { @unlink($part); $fail++; continue; }
        $n++;
    }
    $z->close();
    upd_rmdir($tmp);
    if (function_exists('opcache_reset')) @opcache_reset();
    db_delete('update_check');
    if ($fail) return ['ok' => false, 'error' => $n . ' berkas diperbarui, ' . $fail . ' gagal ditulis (izin folder). Unggah ZIP terbaru secara manual.'];
    return ['ok' => true, 'n' => $n];
}
function upd_rmdir($d)
{
    foreach (glob($d . '/{,.}*', GLOB_BRACE) ?: [] as $f) { if (in_array(basename($f), ['.', '..'], true)) continue; is_dir($f) ? upd_rmdir($f) : @unlink($f); }
    @rmdir($d);
}
