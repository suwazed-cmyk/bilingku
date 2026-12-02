<?php
/**
 * Bilingku 3 — tampilan panel dan model PPP gabungan:
 * Main Profile + FUP Profile (isolir) + Validity (lama di FUP sebelum disable), dengan pembayaran bulanan.
 */

/* ---------- ikon ---------- */


/* ---------- kerangka halaman ---------- */





/* ---------- pagination tabel (server) ---------- */


/* ---------- PPP: validity, masa isolir, FUP ---------- */

/** "4w4d3h" menjadi detik. Kosong atau 0 = tanpa batas. */
function ival_secs($v)
{
    $v = strtolower(trim((string)$v));
    if ($v === '' || $v === '0') return 0;
    if (!preg_match('/^(\d+[wdhm])+$/', $v)) return -1;
    preg_match_all('/(\d+)([wdhm])/', $v, $m, PREG_SET_ORDER);
    $u = ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60]; $t = 0;
    foreach ($m as $x) $t += (int)$x[1] * $u[$x[2]];
    return $t;
}

/** Jumlah hari (dibulatkan ke atas) dari sebuah interval. */
function ival_days($v) { $s = ival_secs($v); return $s > 0 ? (int)ceil($s / 86400) : 0; }

/** Tanggal + n hari (kalender murni lewat UTC; strtotime("+-1 days") di PHP tidak bisa dipercaya). */
function date_add_days($ymd, $n) { $t = ymd_utc($ymd); return $t === null ? '' : gmdate('Y-m-d', $t + (int)$n * 86400); }

/** Profil FUP pelanggan; bila kosong memakai paket isolir dari Pengaturan. */
function ppp_fup($c)
{
    $f = (string)($c['fup'] ?? '');
    return $f !== '' ? $f : (string)setting('isolir_profile');
}

/**
 * Tanggal secret dinonaktifkan (disable): hari pertama isolir ditambah Masa Tenggang pelanggan (diisi per pelanggan di PPP User).
 * Contoh jatuh tempo 10/12, Masa Tenggang 7: isolir 11/12 s.d. 17/12, nonaktif mulai 18/12.
 * Kosong = tidak pernah (Masa Tenggang kosong / 0 atau pelanggan tanpa tagihan). Secret tidak pernah dihapus.
 */
function dis_date($c)
{
    $n = iso_off_days($c);
    if ($n <= 0 || !is_billed($c)) return '';
    return date_add_days(iso_date($c), $n);
}

function is_dead($c) { return ppp_stage2($c) === 'dis' && ppp_stage2_on($c); }

/** Validity pelanggan dalam hari (kolom Validity di PPP User): lama di FUP Profile setelah jatuh tempo sebelum secret di-disable. Kosong / 0 = tidak pernah. */
function iso_off_days($c) { return max(0, (int)($c['isooff'] ?? 0)); }

/** Setelah Validity (lama di isolir) habis, secret di-disable. */
function ppp_after($c) { return 'dis'; }

/**
 * Tahap kedua setelah Validity habis: 'none' (tidak ada), 'iso' (pindah ke profil isolir bawaan), 'dis' (disable).
 * Bila Isolir Profile-nya sudah profil isolir bawaan, pilihan "Isolir" tidak mengubah apa-apa lagi.
 */
function ppp_stage2($c)
{
    return dis_date($c) === '' ? 'none' : 'dis';
}

/** Tahap kedua sudah berlaku (tanggalnya sudah lewat). */
function ppp_stage2_on($c) { $d = dis_date($c); return $d !== '' && ppp_stage2($c) !== 'none' && date('Y-m-d') >= $d; }

/**
 * Profil isolir bawaan siap dipakai: profilnya ada dan (bila $install) address-list + firewall + web proxy terpasang,
 * supaya pelanggan benar-benar dialihkan ke halaman pemberitahuan. Mengembalikan 'ok', 'installed', atau 'partial'.
 */
function ppp_isolir_ready($install = true)
{
    $iso = (string)setting('isolir_profile');
    if ($iso === '' || !ppp_ensure_iso()) return 'partial';
    if (isset(fup_meta()[$iso])) return 'ok';
    if (!$install || empty($_SERVER['HTTP_HOST'])) return 'partial';
    return fup_setup($iso, 'isolir') ? 'installed' : 'partial';
}

/** Comment dasar secret (tanpa akhiran " - tanggal" / " - expired"). */
function ppp_cmt_base($c, $sec, $user)
{
    $b = isset($c['cmt']) ? (string)$c['cmt'] : ppp_cmt_strip($sec['comment'] ?? '');
    return $b !== '' ? $b : (string)$user;
}

function ppp_cmt_strip($s) { return trim(preg_replace('~\s*-\s*(\d{2}/\d{2}/\d{4}|\d{4}-\d{2}-\d{2}|[a-z]{3}/\d{2}/\d{4}|expired)\s*$~i', '', (string)$s)); }

/* ---------- PPP: satu scheduler global di router ---------- */

define('PPP_MARK', '# bk-expire');

/** Nama panel (bisa diganti di Pengaturan) dan bentuk ringkasnya untuk nama scheduler. */
function app_name() { $n = trim((string)setting('panel')); return $n !== '' ? $n : APP_NAME; }
function app_slug() { $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(app_name())), '-'); return $s !== '' ? $s : 'bilingku'; }
function ppp_sched_name() { return app_slug() . '-expire'; }
function ppp_sched_cmt() { return 'Do not remove!!! ' . app_name() . ' expire'; }

/** Tanggal/jam dari router ("2026-11-09 14:06:37" atau "nov/09/2026 14:06:37") menjadi "09/11/2026 14:06:37". */
function ros_dt($s)
{
    $s = trim((string)$s);
    if ($s === '') return '';
    $p = preg_split('/\s+/', $s, 2);
    $d = ros_date($p[0]);
    return $d === '' ? $s : tgl($d) . (isset($p[1]) ? ' ' . $p[1] : '');
}

/** Lama waktu RouterOS ("1w2d3h4m5s") menjadi detik. */
function dur_secs($v)
{
    if (!preg_match_all('/(\d+)([wdhms])/', (string)$v, $m, PREG_SET_ORDER)) return 0;
    $u = ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1]; $t = 0;
    foreach ($m as $x) $t += (int)$x[1] * $u[$x[2]];
    return $t;
}

/** Lama waktu dalam angka: "11:09:21" atau "9d 03:04:05". */
function dur_fmt($v)
{
    if ((string)$v === '') return '';
    $t = is_numeric($v) ? (int)$v : dur_secs($v);
    $d = intdiv($t, 86400); $t %= 86400;
    return ($d ? $d . 'd ' : '') . sprintf('%02d:%02d:%02d', intdiv($t, 3600), intdiv($t % 3600, 60), $t % 60);
}

/** Angka dari isian uang ("100.000" menjadi 100000). */
function money_in($v) { return (float)preg_replace('/\D/', '', (string)$v); }

/** Hari terakhir aktif (sama dengan Jatuh Tempo). Tanggal ini yang ditulis di comment. */
function active_until($c) { return date_add_days(iso_date($c), -1); }

/**
 * Script yang dijalankan scheduler tiap hari:
 * baca semua PPP secret, bandingkan tanggal hari ini dengan tanggal di comment, ditulis dalam format tanggal router
 * ("nama - 2026-12-12" di RouterOS 7, "nama - dec/12/2026" di RouterOS 6; format lama dd/mm/yyyy tetap dibaca),
 * yang sudah lewat dipindah ke profil FUP dan comment jadi "nama - expired", tunggu 5 menit, lalu putuskan koneksinya.
 * Secret yang Masa Tenggang-nya habis dinonaktifkan (tidak dihapus).
 */
function ppp_script_src()
{
    $def = (string)setting('isolir_profile');
    $fx = ''; $dz = ''; $ix = '';
    foreach (db_load(rkey('customers')) as $u => $c) {
        $q = '"' . ros_str($u) . '"';
        if (!empty($c['fup']) && $c['fup'] !== $def) $fx .= ':set ($fx->' . $q . ') "' . ros_str($c['fup']) . '"' . "\n";
        $s2 = ppp_stage2($c);
        if ($s2 === 'none') continue;
        $dz .= ':set ($dz->' . $q . ') ' . str_replace('-', '', dis_date($c)) . "\n";
        if ($s2 === 'iso') $ix .= ':set ($ix->' . $q . ') "' . ros_str($def) . '"' . "\n";
    }
    return PPP_MARK . "\n" . '# ' . app_name() . ': dibuat otomatis oleh panel, jangan diubah manual' . "\n"
        . ':local fupDef "' . ros_str($def) . '"' . "\n"
        . ':local fx [:toarray ""]' . "\n" . $fx
        . ':local dz [:toarray ""]' . "\n" . $dz
        . ':local ix [:toarray ""]' . "\n" . $ix
        . ppp_script_tail(<<<'ROS'
:local mons "janfebmaraprmayjunjulaugsepoctnovdec"
:local d [/system clock get date]
:local today 0
:if ([:typeof [:find $d "-"]] = "num") do={
  :set today [:tonum ([:pick $d 0 4] . [:pick $d 5 7] . [:pick $d 8 10])]
} else={
  :local mi ([:find $mons [:pick $d 0 3]] / 3 + 1)
  :local mm [:tostr $mi]
  :if ($mi < 10) do={ :set mm ("0" . $mm) }
  :set today [:tonum ([:pick $d 7 11] . $mm . [:pick $d 4 6])]
}
:local kick [:toarray ""]
:if ($today > 20200101) do={
  :foreach s in=[/ppp secret find] do={
    :local n [/ppp secret get $s name]
    :local c [/ppp secret get $s comment]
    :local l [:len $c]
    :local stage 0
        :local dd ($dz->$n)
        :if ([:typeof $dd] = "num") do={
            :if ($today >= $dd) do={
                :local ip ($ix->$n)
                :if ([:typeof $ip] = "str") do={
                    :set stage 1
                    :if (([:len [/ppp profile find where name=$ip]] > 0) && ([/ppp secret get $s profile] != $ip)) do={
                        /ppp secret set $s profile=$ip
                        :set kick ($kick, $n)
                    }
                } else={
                    :if ([/ppp secret get $s disabled] = false) do={
                        /ppp secret disable $s
                        :set kick ($kick, $n)
                    }
                }
            }
        }
    :local exp 0
    :local cut 0
    :if ($l >= 13) do={
      :local t [:pick $c ($l - 10) $l]
      :if ([:pick $c ($l - 13) ($l - 10)] = " - ") do={
        :if (([:pick $t 4 5] = "-") && ([:pick $t 7 8] = "-")) do={
          :set exp [:tonum ([:pick $t 0 4] . [:pick $t 5 7] . [:pick $t 8 10])]
          :set cut ($l - 13)
        }
        :if (([:pick $t 2 3] = "/") && ([:pick $t 5 6] = "/")) do={
          :set exp [:tonum ([:pick $t 6 10] . [:pick $t 3 5] . [:pick $t 0 2])]
          :set cut ($l - 13)
        }
      }
    }
    :if (($cut = 0) && ($l >= 14)) do={
      :local t [:pick $c ($l - 11) $l]
      :if (([:pick $c ($l - 14) ($l - 11)] = " - ") && ([:pick $t 3 4] = "/") && ([:pick $t 6 7] = "/")) do={
        :local mi [:find $mons [:pick $t 0 3]]
        :if ([:typeof $mi] = "num") do={
          :set mi ($mi / 3 + 1)
          :local mm [:tostr $mi]
          :if ($mi < 10) do={ :set mm ("0" . $mm) }
          :set exp [:tonum ([:pick $t 7 11] . $mm . [:pick $t 4 6])]
          :set cut ($l - 14)
        }
      }
    }
    :if ([:typeof $exp] != "num") do={ :set exp 0 }
    :if (($exp > 0) && ($today > $exp)) do={
      :local f ($fx->$n)
      :if ([:typeof $f] != "str") do={ :set f $fupDef }
      :if ([:len [/ppp profile find where name=$f]] > 0) do={
        :if (($stage = 0) && ([/ppp secret get $s profile] != $f)) do={
                        /ppp secret set $s profile=$f
          :set kick ($kick, $n)
        }
        /ppp secret set $s comment=([:pick $c 0 $cut] . " - expired")
      } else={
        :log warning ("bilingku: profil isolir " . $f . " tidak ada, " . $n . " tidak dipindahkan")
      }
    }
  }
}
:if ([:len $kick] > 0) do={
  :delay 5m
  :foreach n in=$kick do={ /ppp active remove [find where name=$n] }
}
ROS);
}

/** Keadaan scheduler global di router; dikenali dari penanda di baris pertama on-event, bukan dari namanya. */
function ppp_sched_state()
{
    // jalur cepat: ambil dua scheduler panel berdasarkan nama (pindai semua scheduler bisa beberapa detik di router yang ramai)
    $pp = '.id,name,on-event,disabled,comment,next-run,run-count,start-time,interval';
    $d = rq('/system/scheduler/print', ['?name' => ppp_sched_name(), '.proplist' => $pp]); $d = $d ? $d[0] : null;
    $b = rq('/system/scheduler/print', ['?name' => ppp_sched_name() . '-boot', '.proplist' => $pp]); $b = $b ? $b[0] : null;
    if ($d && $b && strpos((string)($d['on-event'] ?? ''), PPP_MARK) === 0 && strpos((string)($b['on-event'] ?? ''), PPP_MARK . '-boot') === 0) {
        $st = ['daily' => $d, 'boot' => $b, 'invalid' => false];
        $st['ok'] = ($d['disabled'] ?? '') !== 'true' && ($d['comment'] ?? '') === ppp_sched_cmt();
        return $st;
    }
    $d = $b = null; $all = rq('/system/scheduler/print');
    foreach ($all as $s) {
        $ev = (string)($s['on-event'] ?? '');
        if (strpos($ev, PPP_MARK . '-boot') === 0) { if (!$b) $b = $s; }
        elseif (strpos($ev, PPP_MARK) === 0) { if (!$d) $d = $s; }
    }
    $marked = $d && $b;
    // scheduler dengan nama yang sama tetapi isi lama (tanpa penanda) dipakai ulang, bukan dibuat dobel
    foreach ($all as $s) {
        if (!$d && ($s['name'] ?? '') === ppp_sched_name()) $d = $s;
        if (!$b && ($s['name'] ?? '') === ppp_sched_name() . '-boot') $b = $s;
    }
    $st = ['daily' => $d, 'boot' => $b, 'invalid' => false];
    $st['ok'] = $marked && ($d['disabled'] ?? '') !== 'true' && ($d['name'] ?? '') === ppp_sched_name() && ($d['comment'] ?? '') === ppp_sched_cmt();
    return $st;
}

function ppp_boot_src()
{
    return PPP_MARK . "-boot\n:delay 2m\n" . ':local f [:parse [/system scheduler get [find where name="' . ros_str(ppp_sched_name()) . '"] on-event]]' . "\n" . '$f';
}

/** Buat atau perbaiki scheduler global (isi script ada di on-event), dan buang peninggalan versi lama. */
function ppp_sched_install()
{
    if (!ros()) return false;
    $st = ppp_sched_state(); $name = ppp_sched_name();
    ppp_ensure_iso(); // FUP bawaan (paket isolir) harus ada sebelum scheduler memakainya
    $daily = ['name' => $name, 'start-time' => '00:01:00', 'interval' => '1d', 'on-event' => ppp_script_src(), 'disabled' => 'no', 'comment' => ppp_sched_cmt()];
    $ok = $st['daily'] ? rdo('/system/scheduler/set', ['.id' => $st['daily']['.id']] + $daily) : rdo('/system/scheduler/add', $daily);
    // kedua: jalan sekali tiap router menyala, supaya hari yang terlewat saat router mati tetap diproses
    $boot = ['name' => $name . '-boot', 'start-time' => 'startup', 'interval' => '0s', 'on-event' => ppp_boot_src(), 'disabled' => 'no', 'comment' => ppp_sched_cmt() . ' (boot)'];
    $ok = ($st['boot'] ? rdo('/system/scheduler/set', ['.id' => $st['boot']['.id']] + $boot) : rdo('/system/scheduler/add', $boot)) && $ok;
    foreach (['bilingku-iso', 'bilingku-dis', 'bilingku'] as $cm) {
        rremove('/system/scheduler', array_column(rq('/system/scheduler/print', ['?comment' => $cm, '.proplist' => '.id']), '.id'));
    }
    rremove('/system/script', array_column(rq('/system/script/print', ['?name' => 'bilingku-expire', '?comment' => 'bilingku', '.proplist' => '.id']), '.id'));
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['nf']['sched_' . router_id()] = [time(), $ok ? 1 : 0];
    return $ok;
}

/** Perbarui isi scheduler bila data pelanggan berubah (FUP per secret). Tidak membuat yang belum ada. */
function ppp_script_refresh()
{
    if (!ros(null, true)) return;
    $st = ppp_sched_state();
    if (!$st['daily']) return;
    $src = ppp_script_src();
    if (($st['daily']['on-event'] ?? '') !== $src) rdo('/system/scheduler/set', ['.id' => $st['daily']['.id'], 'on-event' => $src], true);
}

/** Jalankan pemeriksaan sekarang di latar belakang (tidak menunggu jeda 5 menitnya). */
function ppp_sched_run()
{
    return rdo('/execute', ['script' => ':local f [:parse [/system scheduler get [find where name="' . ros_str(ppp_sched_name()) . '"] on-event]]; $f']);
}

/**
 * Samakan router dengan data satu pelanggan sekarang juga (tanpa menunggu scheduler):
 * profil (Main atau FUP), comment "<nama> - dd/mm/yyyy" atau "<nama> - expired", dan nonaktif bila Masa Tenggang habis.
 * $enable = aktifkan lagi secret yang nonaktif bila sudah tidak kedaluwarsa (dipakai setelah pembayaran).
 * $sch dan $dsch tidak dipakai lagi (dulu scheduler per pelanggan).
 */
function ppp_sync($user, $sec = null, $sch = false, $enable = false, $dsch = false)
{
    static $reg = false;
    if (!ros()) return false;
    if (!$reg) { $reg = true; register_shutdown_function('ppp_script_refresh'); }
    $cs = db_load(rkey('customers'));
    $c = isset($cs[$user]) ? $cs[$user] : [];
    if ($sec === null) { $r = rq('/ppp/secret/print', ['?name' => $user, '.proplist' => '.id,profile,disabled,comment']); $sec = $r ? $r[0] : null; }
    if (!$sec) return false;

    $iso = ppp_fup($c);
    // paket isolir bawaan dibuat otomatis di router begitu ada pelanggan bertagihan yang memakainya,
    // supaya scheduler di router tidak gagal memindahkan pelanggan saat jatuh tempo
    if (is_billed($c) && $iso === (string)setting('isolir_profile')) ppp_ensure_iso();
    $late = is_late($c);
    $s2 = ppp_stage2($c); $s2on = $late && ppp_stage2_on($c);
    $isoDef = (string)setting('isolir_profile');
    if ($late && ($iso === $isoDef || ($s2on && $s2 === 'iso')) && !ppp_ensure_iso()) return false;
    $paket = !empty($c['paket']) ? $c['paket'] : (!in_array($sec['profile'], [$iso, $isoDef], true) ? $sec['profile'] : '');
    // lewat jatuh tempo: Isolir Profile; Validity habis + "Isolir": profil isolir bawaan
    $want = $late ? ($s2on && $s2 === 'iso' ? $isoDef : $iso) : $paket;
    if ($want !== '' && $sec['profile'] !== $want) {
        if (!rdo('/ppp/secret/set', ['.id' => $sec['.id'], 'profile' => $want])) return false;
        ppp_kick($user);
    }

    $billed = is_billed($c);
    $base = ppp_cmt_base($c, $sec, $user);
    $cmt = $billed ? $base . ' - ' . ($late ? 'expired' : ros_date_fmt(active_until($c))) : (isset($c['cmt']) ? (string)$c['cmt'] : ($sec['comment'] ?? ''));
    if ($cmt !== ($sec['comment'] ?? '')) rdo('/ppp/secret/set', ['.id' => $sec['.id'], 'comment' => $cmt], true);

    $dead = $s2on && $s2 === 'dis'; // hanya pilihan "Disable" yang mematikan secret
    $off = ($sec['disabled'] ?? '') === 'true';
    if ($dead && !$off) { rdo('/ppp/secret/disable', ['.id' => $sec['.id']], true); ppp_kick($user); }
    elseif (!$dead && $off && ($enable || !empty($c['expired']))) rdo('/ppp/secret/enable', ['.id' => $sec['.id']], true);

    if ($c || $late) {
        $c['isolated'] = $late ? 1 : 0;
        $c['expired'] = $dead ? 1 : 0;
        if ($paket !== '' && empty($c['paket'])) $c['paket'] = $paket;
        $cs[$user] = $c;
        customers_save($cs);
    }
    return true;
}

/** Samakan semua pelanggan dan pastikan scheduler global terpasang; kembalikan jumlah pelanggan yang diperiksa. */
function ppp_sync_all()
{
    if (!ros()) return -1;
    $secs = [];
    foreach (rq('/ppp/secret/print', ['.proplist' => '.id,name,profile,disabled,comment']) as $s) $secs[$s['name']] = $s;
    $n = 0;
    foreach (array_keys(customers()) as $u) {
        if (!isset($secs[$u])) continue;
        ppp_sync($u, $secs[$u]);
        $n++;
    }
    ppp_sched_install();
    return $n;
}

/* ---------- profil FUP / isolir: address-list, firewall, web proxy, halaman pemberitahuan ---------- */

function fup_meta() { return db_load(rkey('fup')); }
function fup_tag($profile) { return 'bilingku-fup:' . $profile; }
function pool_tag($profile) { return 'bilingku-pool:' . $profile; }

/** Alamat dasar panel, mis. https://domain/bilingku */
function app_base()
{
    return (req_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
}

function isopage_url($rid = null) { return app_base() . '/isopage.php?r=' . rawurlencode($rid === null ? router_id() : $rid); }

/** Tambah aturan di urutan paling atas (sebelum aturan statis pertama); bila ditolak, tambah di akhir. */
function radd_top($path, $p)
{
    $a = ros();
    if (!$a) return false;
    foreach (rq($path . '/print', ['.proplist' => '.id,dynamic']) as $r) {
        if (($r['dynamic'] ?? '') === 'true') continue;
        try { $a->comm($path . '/add', $p + ['place-before' => $r['.id']]); return true; } catch (Exception $e) {}
        break;
    }
    return rdo($path . '/add', $p);
}

/** Hapus semua aturan router yang dibuat untuk satu profil FUP. */
function fup_clear_rules($profile)
{
    $n = 0;
    foreach (['/ip/firewall/nat', '/ip/firewall/filter', '/ip/firewall/address-list', '/ip/proxy/access'] as $path) {
        $ids = array_column(rq($path . '/print', ['?comment' => fup_tag($profile), '.proplist' => '.id']), '.id');
        $n += rremove($path, $ids);
    }
    return $n;
}

/**
 * Pasang isolir untuk profil FUP: pelanggan di address-list $list hanya boleh DNS dan halaman pemberitahuan,
 * HTTP dialihkan ke web proxy yang meneruskan ke halaman pemberitahuan di panel ini.
 */
function fup_setup($profile, $list)
{
    if (!ros()) return false;
    $tag = fup_tag($profile); $meta = fup_meta(); $m = $meta[$profile] ?? [];
    fup_clear_rules($profile);
    $px = rq('/ip/proxy/print'); $px = $px ? $px[0] : [];
    $port = (int)($px['port'] ?? 8080); if ($port < 1) $port = 8080;
    $byus = !empty($m['proxy_by_us']);
    if (($px['enabled'] ?? 'false') !== 'true') {
        if (!rdo('/ip/proxy/set', ['enabled' => 'yes'])) return false;
        $byus = true;
    }
    $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    $allow = $list . '-allow'; $c = ['comment' => $tag];
    $ok = rdo('/ip/firewall/address-list/add', ['list' => $allow, 'address' => $host] + $c);
    // web proxy: izinkan halaman pemberitahuan, selain itu alihkan ke sana (ditaruh di akhir supaya aturan lain tetap berlaku)
    $ok = rdo('/ip/proxy/access/add', ['dst-host' => $host, 'action' => 'allow'] + $c) && $ok;
    // RouterOS v7: action=redirect + action-data; v6: action=deny + redirect-to
    try { ros()->comm('/ip/proxy/access/add', ['action' => 'redirect', 'action-data' => isopage_url()] + $c); }
    catch (Exception $e) { $ok = rdo('/ip/proxy/access/add', ['action' => 'deny', 'redirect-to' => isopage_url()] + $c) && $ok; }
    // firewall: tiap aturan ditaruh paling atas, jadi ditambahkan dari yang terakhir
    $src = ['src-address-list' => $list];
    $ok = radd_top('/ip/firewall/nat', ['chain' => 'dstnat', 'protocol' => 'tcp', 'dst-port' => '80', 'action' => 'redirect', 'to-ports' => (string)$port] + $src + $c) && $ok;
    $ok = radd_top('/ip/firewall/filter', ['chain' => 'forward', 'action' => 'drop'] + $src + $c) && $ok;
    $ok = radd_top('/ip/firewall/filter', ['chain' => 'forward', 'action' => 'accept', 'dst-address-list' => $allow] + $src + $c) && $ok;
    $ok = radd_top('/ip/firewall/filter', ['chain' => 'forward', 'action' => 'accept', 'protocol' => 'tcp', 'dst-port' => '53'] + $src + $c) && $ok;
    $ok = radd_top('/ip/firewall/filter', ['chain' => 'forward', 'action' => 'accept', 'protocol' => 'udp', 'dst-port' => '53'] + $src + $c) && $ok;
    $ok = radd_top('/ip/firewall/filter', ['chain' => 'input', 'action' => 'accept', 'protocol' => 'tcp', 'dst-port' => (string)$port] + $src + $c) && $ok;
    $meta[$profile] = ['list' => $list, 'proxy_by_us' => $byus ? 1 : 0];
    db_save(rkey('fup'), $meta);
    return $ok;
}

/** Bongkar semua yang dibuat fup_setup untuk profil ini. Mengembalikan jumlah aturan yang dihapus, -1 bila profil bukan FUP. */
function fup_remove($profile)
{
    $meta = fup_meta();
    if (!isset($meta[$profile])) return -1;
    $n = fup_clear_rules($profile);
    $byus = !empty($meta[$profile]['proxy_by_us']);
    unset($meta[$profile]);
    if ($meta) {
        if ($byus) { $k = key($meta); $meta[$k]['proxy_by_us'] = 1; }
    } else {
        if ($byus) rdo('/ip/proxy/set', ['enabled' => 'no'], true);
        db_delete(rkey('isopage'));
    }
    db_save(rkey('fup'), $meta);
    return $n;
}


/* ---------- pemberitahuan (lonceng di top bar) ---------- */

/** Scheduler global sudah lengkap di router ini? Hasilnya diingat 10 menit supaya tidak menanyai router di tiap halaman. null = belum diketahui. */
function ppp_sched_ok($fresh = false)
{
    $k = 'sched_' . router_id();
    $c = $_SESSION['nf'][$k] ?? null;
    if (ros(null, true) && ($fresh || !$c || time() - $c[0] > 600)) {
        $st = ppp_sched_state();
        $c = [time(), $st['ok'] ? 1 : 0];
        if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['nf'][$k] = $c;
    }
    return $c ? (bool)$c[1] : null;
}



/* ---------- PPP: tanggal daftar dan lama berlangganan ---------- */

/** Tanggal daftar pelanggan: isian Tanggal Daftar, atau perkiraan dari Start Date / pembayaran pertama untuk data lama. */
function ppp_joined($c, $user)
{
    if (!empty($c['joined'])) return (string)$c['joined'];
    $d = !empty($c['start']) ? (string)$c['start'] : '';
    foreach (payments() as $p) {
        if (($p['user'] ?? '') !== $user) continue;
        foreach (['from', 'paid_at'] as $k) if (!empty($p[$k]) && ($d === '' || $p[$k] < $d)) $d = (string)$p[$k];
    }
    return $d;
}

/** Lama berlangganan dari tanggal daftar sampai hari ini, mis. "1 tahun 2 bulan 5 hari". */
function lama_langganan($ymd)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$ymd)) return '';
    $a = new DateTime($ymd); $b = new DateTime(date('Y-m-d'));
    if ($a > $b) return 'mulai ' . tgl($ymd);
    $x = $a->diff($b); $o = [];
    if ($x->y) $o[] = $x->y . ' tahun';
    if ($x->m) $o[] = $x->m . ' bulan';
    if ($x->d) $o[] = $x->d . ' hari';
    return $o ? implode(' ', $o) : 'mulai hari ini';
}
