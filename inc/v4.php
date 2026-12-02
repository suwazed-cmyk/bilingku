<?php
/**
 * Fitur 4.3–4.7 (pasangan versi Node.js lib/core.js):
 * harga & masa aktif paket (bulanan/harian), Kompatibel Mikhmon, hapus otomatis bulanan di router,
 * notifikasi Telegram (dari panel dan dari router).
 */

/* ---------- Kompatibel Mikhmon (per router) ---------- */

/** Catatan penjualan voucher tetap ber-comment "mikhmon" (terbaca Mikhmon). Router lama dianggap aktif, router baru mati. */
function mk_compat($rid = null)
{
    $rs = routers();
    $r = $rs[$rid === null ? router_id() : $rid] ?? null;
    return !$r || !isset($r['mk']) ? true : (bool)intv($r['mk']);
}
function sale_cmt() { return mk_compat() ? 'mikhmon' : 'bilingku-sale'; }

/** Sesuaikan comment catatan penjualan di on-login semua profil hotspot dengan pengaturan (sekali tiap berubah). */
function sale_cmt_apply()
{
    $want = sale_cmt();
    $k = rkey('salecmt');
    if ((db_load($k)['c'] ?? '') === $want) return;
    $from = $want === 'mikhmon' ? 'comment="bilingku-sale"' : 'comment="mikhmon"';
    $ok = true;
    $GLOBALS['ROS_ERR'] = '';
    foreach (rq('/ip/hotspot/user/profile/print', ['.proplist' => '.id,on-login']) as $p) {
        $ol = (string)($p['on-login'] ?? '');
        if (strpos($ol, $from) === false) continue;
        if (!rdo('/ip/hotspot/user/profile/set', ['.id' => $p['.id'], 'on-login' => str_replace($from, 'comment="' . $want . '"', $ol)], true)) $ok = false;
    }
    if ($ok && empty($GLOBALS['ROS_ERR'])) db_save($k, ['c' => $want]);
}

/* ---------- harga & masa aktif paket PPP ---------- */

/** Masa aktif paket: [nama profil => jumlah hari]; tidak ada / 0 = bulanan. Terpisah dari harga (format harga tetap). */
function pkg_days_all() { return db_load(rkey('pkgdays')); }
function pkg_days($name) { return max(0, intv(pkg_days_all()[(string)$name] ?? 0)); }
/** Harga pelanggan selalu ikut harga paket (Main Profile). */
function tarif($c) { return floatv(packages()[(string)($c['paket'] ?? '')] ?? 0); }
function per_days($c) { return pkg_days($c['paket'] ?? ''); }
/** "3 bulan", "30 hari", atau "2 × 30 hari". */
function per_txt($c, $n = 1)
{
    $d = per_days($c);
    $n = max(1, intv($n));
    if (!$d) return $n . ' bulan';
    return $n === 1 ? $d . ' hari' : $n . ' × ' . $d . ' hari';
}
function per_unit($c) { $d = per_days($c); return $d ? $d . ' hari' : 'bulan'; }
/** Jatuh tempo pertama dari Start Date: bulanan +1 bulan, harian = hari terakhir masa aktif. */
function due_from($paket, $start)
{
    $d = pkg_days($paket);
    return $d ? date_add_days($start, $d - 1) : add_months($start, 1);
}
/** Jatuh tempo setelah membayar n periode. Harian yang telat: dihitung ulang dari hari bayar. */
function next_due($c, $n, $paid = null)
{
    $d = per_days($c);
    $n = max(1, intv($n));
    if (!$d) return add_months($c['due'], $n, $c['jt'] ?? 0);
    $pd = (string)($paid ?: date('Y-m-d'));
    $base = $pd > (string)($c['due'] ?? '') ? date_add_days($pd, -1) : $c['due'];
    return date_add_days($base, $n * $d);
}
/** Awal periode yang dibayar (untuk kwitansi). */
function period_start($c, $paid = null)
{
    $pd = (string)($paid ?: date('Y-m-d'));
    if (per_days($c) && $pd > (string)($c['due'] ?? '')) return $pd;
    return $c['due'];
}

/* ---------- hapus otomatis bulanan (scheduler di router) ---------- */

define('AR_MARK', '# bk-autoremove');
function ar_name() { return app_slug() . '-autoremove'; }
function ar_conf($rid = null)
{
    $rs = routers();
    $r = $rs[$rid === null ? router_id() : $rid] ?? [];
    $n = intv($r['ar'] ?? 0);
    $d = intv($r['ard'] ?? 0);
    return ['keep' => in_array($n, [1, 2, 3, 6, 12], true) ? $n : 0, 'day' => $d >= 1 && $d <= 28 ? $d : 18];
}
function ar_script()
{
    $a = ar_conf();
    if (!$a['keep']) return '';
    $t = tg_on('autoremove') ? tg_cfg() : ['token' => '', 'chat' => ''];
    return implode("\n", [
        AR_MARK,
        '# ' . app_name() . ': dibuat otomatis oleh panel, jangan diubah manual',
        ':local keep ' . $a['keep'],
        ':local runDay ' . $a['day'],
        ':local tgToken "' . ros_str($t['token']) . '"',
        ':local tgChat "' . ros_str($t['chat']) . '"',
        ':local mons "janfebmaraprmayjunjulaugsepoctnovdec"',
        ':local d [/system clock get date]',
        ':local y 0',
        ':local m 0',
        ':local dd 0',
        ':if ([:pick $d 4 5] = "-") do={',
        '  :set y [:tonum [:pick $d 0 4]]',
        '  :set m [:tonum [:pick $d 5 7]]',
        '  :set dd [:tonum [:pick $d 8 10]]',
        '} else={',
        '  :local mi [:find $mons [:pick $d 0 3]]',
        '  :if ([:typeof $mi] = "num") do={ :set m ($mi / 3 + 1) }',
        '  :set y [:tonum [:pick $d 7 11]]',
        '  :set dd [:tonum [:pick $d 4 6]]',
        '}',
        ':if (($y > 2020) && ($m > 0) && ($dd >= $runDay)) do={',
        '  :local cut (($y * 12) + $m - 1 - $keep)',
        '  :local ym do={',
        '    :local s [:tostr $1]',
        '    :if ([:pick $s 4 5] = "-") do={ :return (([:tonum [:pick $s 0 4]] * 12) + [:tonum [:pick $s 5 7]] - 1) }',
        '    :local mi [:find "janfebmaraprmayjunjulaugsepoctnovdec" [:pick $s 0 3]]',
        '    :if (([:typeof $mi] != "num") || ([:pick $s 3 4] != "/")) do={ :return -1 }',
        '    :return (([:tonum [:pick $s 7 11]] * 12) + ($mi / 3))',
        '  }',
        '  :local nr 0',
        '  :foreach s in=[/system script find where (comment="mikhmon" || comment="bilingku" || comment="bilingku-sale")] do={',
        '    :local n [/system script get $s name]',
        '    :local p [:find $n "-|-"]',
        '    :if ([:typeof $p] = "num") do={',
        '      :local i [$ym [:pick $n 0 $p]]',
        '      :if (($i >= 0) && ($i <= $cut)) do={',
        '        /system script remove $s',
        '        :set nr ($nr + 1)',
        '      }',
        '    }',
        '  }',
        '  :local nv 0',
        '  :foreach u in=[/ip hotspot user find where comment~"^([a-z][a-z][a-z]/[0-9][0-9]/[0-9][0-9][0-9][0-9]|[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]) [0-9][0-9]:"] do={',
        '    :local c [/ip hotspot user get $u comment]',
        '    :local i [$ym [:pick $c 0 [:find $c " "]]]',
        '    :if (($i >= 0) && ($i <= $cut)) do={',
        '      :local un [/ip hotspot user get $u name]',
        '      :do { /ip hotspot active remove [find where user=$un] } on-error={}',
        '      /ip hotspot user remove $u',
        '      :set nv ($nv + 1)',
        '    }',
        '  }',
        '  :if (($nr + $nv) > 0) do={',
        '    :local bln ("Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember")',
        '    :local per ([:pick $bln ($cut % 12)] . " " . ($cut / 12))',
        '    :log info ("' . ros_str(app_name()) . ' hapus otomatis: " . $nr . " laporan, " . $nv . " voucher, " . $per . " dan sebelumnya")',
        '    :if (([:len $tgToken] > 0) && ([:len $tgChat] > 0)) do={',
        '      :local txt ([/system identity get name] . " - Hapus otomatis\\\\nLaporan: " . $nr . " item\\\\nVoucher expired: " . $nv . " user\\\\nPeriode: " . $per . " dan sebelumnya")',
        '      :do { /tool fetch url=("https://api.telegram.org/bot" . $tgToken . "/sendMessage") http-method=post http-header-field="Content-Type: application/json" http-data=("{\\"chat_id\\":\\"" . $tgChat . "\\",\\"text\\":\\"" . $txt . "\\"}") keep-result=no check-certificate=no } on-error={ :log warning "' . ros_str(app_name()) . ': notifikasi Telegram hapus otomatis gagal" }',
        '    }',
        '  }',
        '}',
    ]);
}
function ros_norm($v) { return trim(str_replace("\r\n", "\n", (string)$v)); }
/** Pasang / perbarui / lepas scheduler sesuai pengaturan; terpasang lagi bila dihapus manual. */
function ar_apply()
{
    $GLOBALS['ROS_ERR'] = '';
    $want = ar_script();
    $name = ar_name();
    $cur = rq('/system/scheduler/print', ['?name' => $name, '.proplist' => '.id,on-event,disabled']);
    if (!empty($GLOBALS['ROS_ERR'])) return false;
    if ($want === '') return $cur ? rdo('/system/scheduler/remove', ['.id' => implode(',', array_column($cur, '.id'))], true) : true;
    if ($cur && ros_norm($cur[0]['on-event'] ?? '') === ros_norm($want) && ($cur[0]['disabled'] ?? '') !== 'true') return true;
    $s = ['name' => $name, 'start-time' => '01:05:00', 'interval' => '1d', 'on-event' => $want, 'disabled' => 'no', 'comment' => 'Do not remove!!! ' . app_name() . ' hapus otomatis laporan & voucher expired'];
    return $cur ? rdo('/system/scheduler/set', ['.id' => $cur[0]['.id']] + $s, true) : rdo('/system/scheduler/add', $s, true);
}
function ar_state()
{
    $r = rq('/system/scheduler/print', ['?name' => ar_name(), '.proplist' => 'name,next-run,run-count,disabled,on-event']);
    return $r ? $r[0] : null;
}

/* ---------- notifikasi Telegram ---------- */

const TG_EVENTS = [
    ['voucher', 'Voucher dibuat', 'Saat voucher hotspot dibuat (Generate atau Add User)', 'panel'],
    ['pay', 'Pembayaran PPPoE', 'Saat pembayaran pelanggan PPPoE disimpan', 'panel'],
    ['ppp_new', 'Pelanggan PPPoE baru', 'Saat pelanggan PPPoE baru ditambahkan', 'panel'],
    ['iso_manual', 'Isolir manual', 'Saat admin memindahkan pelanggan ke isolir atau mengembalikannya', 'panel'],
    ['ppp_iso', 'Isolir otomatis', 'Saat router mengisolir pelanggan yang lewat jatuh tempo', 'router'],
    ['ppp_up', 'PPPoE tersambung', 'Saat pelanggan PPPoE tersambung (IP dan Caller ID)', 'router'],
    ['ppp_down', 'PPPoE terputus', 'Saat pelanggan PPPoE terputus', 'router'],
    ['hs_login', 'Voucher login', 'Saat voucher hotspot login (kode, profil, IP, MAC). Bisa sangat ramai bila voucher banyak', 'router'],
    ['hs_logout', 'Voucher logout', 'Saat voucher hotspot logout (total pemakaian). Bisa sangat ramai bila voucher banyak', 'router'],
    ['autoremove', 'Hasil hapus otomatis', 'Setelah laporan dan voucher expired lama dihapus (bila ada yang terhapus)', 'router'],
];
function tg_cfg()
{
    $t = cfg('telegram', []) ?: [];
    return ['token' => (string)($t['token'] ?? ''), 'chat' => (string)($t['chat'] ?? ''), 'on' => is_array($t['on'] ?? null) ? $t['on'] : []];
}
function tg_ready() { $t = tg_cfg(); return $t['token'] !== '' && $t['chat'] !== ''; }
function tg_on($ev) { return tg_ready() && !empty(tg_cfg()['on'][$ev]); }
/** Kirim pesan; ['ok' => bool, 'error' => teks]. */
function tg_post($token, $chat, $text)
{
    $body = json_encode(['chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => true], JSON_UNESCAPED_UNICODE);
    $url = 'https://api.telegram.org/bot' . rawurlencode($token) . '/sendMessage';
    $url = str_ireplace('%3A', ':', $url);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]);
        $res = curl_exec($ch);
        $err = $res === false ? curl_error($ch) : '';
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $body, 'timeout' => 8, 'ignore_errors' => true]]);
        $res = @file_get_contents($url, false, $ctx);
        $err = $res === false ? 'tidak bisa menghubungi api.telegram.org' : '';
        $code = 0;
    }
    if ($res === false) return ['ok' => false, 'error' => $err];
    $j = json_decode((string)$res, true);
    return !empty($j['ok']) ? ['ok' => true] : ['ok' => false, 'error' => (string)($j['description'] ?? ('HTTP ' . $code))];
}
/** Kirim setelah halaman selesai dikirim ke browser (tidak menahan halaman). Baris pertama: nama router. */
function tg_notify($ev, array $lines)
{
    if (!tg_on($ev)) return;
    $t = tg_cfg();
    $rn = (string)(router()['name'] ?? app_name());
    $text = implode("\n", array_merge([$rn . ' · ' . $lines[0]], array_slice($lines, 1)));
    register_shutdown_function(function () use ($t, $text, $ev) {
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        $r = tg_post($t['token'], $t['chat'], $text);
        if (!$r['ok']) error_log('Bilingku Telegram (' . $ev . '): ' . $r['error']);
    });
}

/* ---------- notifikasi Telegram dari router ---------- */
// Script terpisah di router (System > Scripts, bilingku-notif). Di akhir on-login / on-logout profil hotspot dan
// on-up / on-down profil PPP hanya DITAMBAHKAN satu baris pemanggil diapit penanda NOTIF_MARK, dibungkus on-error:
// script inti tidak pernah ditimpa. Saat dimatikan, baris itu dibuang lagi.

define('NOTIF_MARK', '# bk-notif');
function notif_name() { return app_slug() . '-notif'; }
const ROUTER_EVENTS = ['hs_login' => ['/ip/hotspot/user/profile', 'on-login'], 'hs_logout' => ['/ip/hotspot/user/profile', 'on-logout'], 'ppp_up' => ['/ppp/profile', 'on-up'], 'ppp_down' => ['/ppp/profile', 'on-down']];
const NOTIF_ARGS = ['hs_login' => 'user=$user ip=$address mac=$"mac-address"', 'hs_logout' => 'user=$user ip=$address mac=$"mac-address"', 'ppp_up' => 'user=$user ip=$"remote-address" mac=$"caller-id"', 'ppp_down' => 'user=$user ip=$"remote-address" mac=$"caller-id"', 'ppp_iso' => 'user=$n ip=$f'];
/** Buang bagian notifikasi (dari penanda sampai akhir) dari isi kolom script. */
function notif_strip($s)
{
    $s = (string)$s;
    $i = strpos($s, "\n" . NOTIF_MARK);
    if ($i !== false) $s = substr($s, 0, $i);
    elseif (strpos($s, NOTIF_MARK) === 0) $s = '';
    return rtrim($s);
}
function notif_call($ev)
{
    return NOTIF_MARK . "\n" . ':do { :local bkNotif [:parse [/system script get [find name="' . ros_str(notif_name()) . '"] source]]; $bkNotif ev="' . $ev . '" ' . NOTIF_ARGS[$ev] . ' } on-error={}';
}
/** Isi kolom setelah bagian notifikasinya disesuaikan. */
function notif_with($s, $ev)
{
    $base = notif_strip($s);
    if (!tg_on($ev)) return $base;
    return ($base !== '' ? $base . "\n" : '') . notif_call($ev);
}
function notif_src()
{
    $t = tg_cfg();
    $evs = array_values(array_filter(['hs_login', 'hs_logout', 'ppp_up', 'ppp_down', 'ppp_iso'], 'tg_on'));
    if (!$evs) return '';
    return implode("\n", [
        NOTIF_MARK,
        '# ' . app_name() . ': notifikasi Telegram, dibuat otomatis oleh panel, jangan diubah manual',
        ':local tgToken "' . ros_str($t['token']) . '"',
        ':local tgChat "' . ros_str($t['chat']) . '"',
        ':local on ",' . implode(',', $evs) . ',"',
        ':if ([:typeof [:find $on ("," . $ev . ",")]] = "num") do={',
        '  :local id [/system identity get name]',
        '  :local t ""',
        '  :if ($ev = "hs_login") do={',
        '    :local pr ""',
        '    :local cm ""',
        '    :do { :set pr [/ip hotspot user get [find name=$user] profile]; :set cm [/ip hotspot user get [find name=$user] comment] } on-error={}',
        '    :set t ($id . " - Voucher login\\\\nUser: " . $user . "\\\\nProfil: " . $pr . "\\\\nIP: " . $ip . "\\\\nMAC: " . $mac)',
        '    :if ([:len $cm] >= 19) do={ :if (([:pick $cm 3 4] = "/") || ([:pick $cm 4 5] = "-")) do={ :set t ($t . "\\\\nAktif sampai: " . [:pick $cm 0 19]) } }',
        '  }',
        '  :if ($ev = "hs_logout") do={',
        '    :local up ""',
        '    :do { :set up [/ip hotspot user get [find name=$user] uptime] } on-error={}',
        '    :set t ($id . " - Voucher logout\\\\nUser: " . $user . "\\\\nIP: " . $ip . "\\\\nTotal pemakaian: " . $up)',
        '  }',
        '  :if ($ev = "ppp_up") do={ :set t ($id . " - PPPoE tersambung\\\\nUser: " . $user . "\\\\nIP: " . $ip . "\\\\nCaller ID: " . $mac) }',
        '  :if ($ev = "ppp_down") do={ :set t ($id . " - PPPoE terputus\\\\nUser: " . $user . "\\\\nCaller ID: " . $mac) }',
        '  :if ($ev = "ppp_iso") do={ :set t ($id . " - PPPoE diisolir (lewat jatuh tempo)\\\\nUser: " . $user . "\\\\nProfil: " . $ip) }',
        '  :if ([:len $t] > 0) do={',
        '    :do { /tool fetch url=("https://api.telegram.org/bot" . $tgToken . "/sendMessage") http-method=post http-header-field="Content-Type: application/json" http-data=("{\\"chat_id\\":\\"" . $tgChat . "\\",\\"text\\":\\"" . $t . "\\"}") keep-result=no check-certificate=no } on-error={ :log warning "' . ros_str(app_name()) . ': notifikasi Telegram gagal" }',
        '  }',
        '}',
    ]);
}
/** Samakan router dengan pengaturan notifikasi: script bilingku-notif + baris pemanggil di profil hotspot dan PPP. */
function notif_apply()
{
    $GLOBALS['ROS_ERR'] = '';
    $src = notif_src();
    $name = notif_name();
    $cur = rq('/system/script/print', ['?name' => $name, '.proplist' => '.id,source']);
    if (!empty($GLOBALS['ROS_ERR'])) return false;
    if ($src === '') {
        if ($cur) rdo('/system/script/remove', ['.id' => implode(',', array_column($cur, '.id'))], true);
    } elseif (!$cur) rdo('/system/script/add', ['name' => $name, 'source' => $src, 'comment' => 'Do not remove!!! ' . app_name() . ' notifikasi Telegram'], true);
    elseif (ros_norm($cur[0]['source'] ?? '') !== ros_norm($src)) rdo('/system/script/set', ['.id' => $cur[0]['.id'], 'source' => $src], true);
    foreach (['/ip/hotspot/user/profile', '/ppp/profile'] as $p) {
        $evs = array_filter(ROUTER_EVENTS, function ($v) use ($p) { return $v[0] === $p; });
        $rows = rq($p . '/print', ['.proplist' => '.id,name,' . implode(',', array_map(function ($v) { return $v[1]; }, $evs))]);
        foreach ($rows as $r) {
            $set = [];
            foreach ($evs as $ev => $v) {
                $f = $v[1];
                $want = notif_with($r[$f] ?? '', $ev);
                if (ros_norm($want) !== ros_norm($r[$f] ?? '')) $set[$f] = $want;
            }
            if ($set) rdo($p . '/set', ['.id' => $r['.id']] + $set, true);
        }
    }
    return true;
}

/** Isolir otomatis di scheduler PPP: panggil notifikasi Telegram (bila aktif) setelah secret dipindah. */
function ppp_script_tail($tail)
{
    if (!tg_on('ppp_iso')) return $tail;
    return str_replace("/ppp secret set \$s profile=\$f\n", "/ppp secret set \$s profile=\$f\n" . str_replace(NOTIF_MARK . "\n", '', notif_call('ppp_iso')) . "\n", $tail);
}

/** Kunci array terurut (seperti ksort PHP), untuk daftar pilihan. */
function ksorted(array $o, $desc = false) { $k = array_map('strval', array_keys($o)); $desc ? rsort($k) : sort($k); return $k; }
