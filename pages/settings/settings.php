<?php
/** Admin Settings: data usaha, isolir PPPoE, scheduler, backup & restore (manual dan otomatis), pembaruan, dan kata sandi admin. Pasangan: pages/settings/settings.js */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    $raw = function ($k) { return isset($_POST[$k]) && !is_array($_POST[$k]) ? (string)$_POST[$k] : ''; };
    if ($act === 'save') {
        $iso = preg_replace('/[^A-Za-z0-9_.\-]/', '', post('isolir_profile'));
        cfg_set('settings', ['panel' => post('panel') !== '' ? post('panel') : 'Bilingku', 'company' => post('company'), 'address' => post('address'), 'phone' => post('phone'), 'currency' => post('currency', 'Rp'), 'tz' => setting('tz'), 'isolir_profile' => $iso !== '' ? $iso : 'isolir', 'wa_tpl' => str_replace("\r", '', $raw('wa_tpl')), 'voucher_note' => post('voucher_note')]);
        $n = routers() && isset(routers()[$_SESSION['rid'] ?? '']) ? ppp_sync_all() : -1;
        flash('Pengaturan disimpan.' . ($n >= 0 ? ' Scheduler isolir ' . $n . ' pelanggan diperbarui.' : ''));
    } elseif ($act === 'sync') {
        $n = ppp_sync_all();
        if ($n >= 0) flash('Profil dan scheduler isolir ' . $n . ' pelanggan sudah disamakan dengan data tagihan.');
        else flash('Router tidak terhubung: ' . ($GLOBALS['ROS_ERR'] ?? ''), 'err');
    } elseif ($act === 'password') {
        $a = cfg('admin');
        $nw = $raw('new');
        if (!verify_pw($raw('cur'), (string)($a['hash'] ?? ''))) flash('Kata sandi saat ini salah.', 'err');
        elseif (strlen($nw) < 8) flash('Kata sandi baru minimal 8 karakter.', 'err');
        elseif ($nw !== $raw('new2')) flash('Ulangi kata sandi baru dengan sama persis.', 'err');
        else { $a['hash'] = password_hash($nw, PASSWORD_DEFAULT); cfg_set('admin', $a); flash('Kata sandi diganti.'); }
    } elseif ($act === 'ab_save') {
        $keep = in_array(intv(post('keep')), [3, 7, 14, 30], true) ? intv(post('keep')) : 7;
        $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', post('time')) ? post('time') : '02:00';
        cfg_set('autobackup', ['on' => post('on') === '1' ? 1 : 0, 'time' => $time, 'keep' => $keep] + (cfg('autobackup', []) ?: []));
        flash(post('on') === '1' ? 'Backup otomatis aktif: setiap hari pukul ' . $time . ', menyimpan ' . $keep . ' backup terakhir di server. Pasang Cron Job (lihat di bawah) supaya tetap berjalan walau panel tidak dibuka.' : 'Backup otomatis dimatikan.');
        redirect('settings', ['tab' => 'bk']);
    } elseif ($act === 'ab_now') {
        try { flash('Backup dibuat: ' . backup_save('manual') . '.'); }
        catch (Throwable $e) { flash('Backup gagal: ' . $e->getMessage(), 'err'); }
        redirect('settings', ['tab' => 'bk']);
    } elseif ($act === 'ab_dl' || $act === 'ab_del') {
        $p = backup_path(post('name'));
        if (!$p || !is_file($p)) { flash('Backup tidak ditemukan.', 'err'); redirect('settings', ['tab' => 'bk']); }
        if ($act === 'ab_del') { @unlink($p); flash('Backup ' . post('name') . ' dihapus.'); redirect('settings', ['tab' => 'bk']); }
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . post('name') . '"');
        header('Content-Length: ' . filesize($p));
        readfile($p);
        exit;
    } elseif ($act === 'upd_check') {
        if (upd_mode() === 'panel') flash('Bilingku dipasang sebagai aplikasi Gerbangku: perbarui dari menu Aplikasi di panel.', 'warn');
        else {
            $u = upd_check();
            if (!empty($u['error'])) flash($u['error'], 'err');
            else flash(!empty($u['newer']) ? 'Versi baru tersedia' . ($u['latest'] !== '' ? ': ' . $u['latest'] : '') . '.' : 'Sudah versi terbaru (' . APP_VER . ').');
        }
        redirect('settings', ['tab' => 'upd']);
    } elseif ($act === 'upd_apply') {
        $r = upd_apply();
        if (!$r['ok']) { flash($r['error'], 'err'); redirect('settings', ['tab' => 'upd']); }
        flash('Bilingku diperbarui (' . $r['n'] . ' berkas). Data panel tidak berubah.');
        redirect('settings', ['tab' => 'upd']);
    } elseif ($act === 'backup') {
        if (!class_exists('ZipArchive')) { flash('Hosting tidak mendukung ZipArchive, backup tidak bisa dibuat.', 'err'); redirect('settings'); }
        $tmp = tempnam(sys_get_temp_dir(), 'bk');
        try { backup_write($tmp); } catch (Throwable $e) { @unlink($tmp); flash('Backup gagal: ' . $e->getMessage(), 'err'); redirect('settings'); }
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="backup-' . app_slug() . '-' . date('Ymd-His') . '.zip"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    } elseif ($act === 'restore') {
        $f = $_FILES['zip'] ?? null;
        if (!class_exists('ZipArchive')) { flash('Hosting tidak mendukung ZipArchive.', 'err'); redirect('settings'); }
        if (!$f || empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) { flash('Pilih file backup (.zip) dulu.', 'err'); redirect('settings'); }
        $z = new ZipArchive();
        if ($z->open($f['tmp_name']) !== true || $z->locateName('bilingku-backup.txt') === false) { flash('File ini bukan backup ' . app_name() . '.', 'err'); redirect('settings'); }
        // periksa semua isi dulu; hanya file data panel dan logo yang diterima
        $take = []; $bad = 0; $hasCfg = false;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $n = $z->getNameIndex($i);
            if ($n === 'bilingku-backup.txt') continue;
            if (preg_match('~^data/([A-Za-z0-9_\-]+\.json\.php)$~', $n, $m)) {
                $s = (string)$z->getFromIndex($i);
                $p = strpos($s, "\n");
                if (strpos($s, DB_GUARD) !== 0 || !is_array(json_decode(substr($s, $p + 1), true))) { $bad++; continue; }
                if ($m[1] === 'config.json.php') $hasCfg = true;
                $take[] = ['db', $m[1], $s];
            } elseif (preg_match('~^upload/(logo\.(png|jpg|gif|webp))$~', $n, $m)) $take[] = ['file', $m[1], (string)$z->getFromIndex($i)];
            else $bad++;
        }
        $z->close();
        if (!$hasCfg) { flash('Backup tidak berisi config.json.php, restore dibatalkan.', 'err'); redirect('settings'); }
        // simpan keadaan sekarang dulu, supaya restore bisa dibatalkan
        $keep = 'sebelum-restore-' . date('Ymd-His') . '.zip';
        try { backup_write(DATA . '/' . $keep, 'otomatis sebelum restore'); } catch (Throwable $e) { flash('Keadaan sekarang gagal dicadangkan (' . $e->getMessage() . '), restore dibatalkan.', 'err'); redirect('settings'); }
        $up = ROOT . '/assets/upload';
        if (!is_dir($up)) @mkdir($up, 0755, true);
        $ok = 0;
        foreach ($take as [$kind, $name, $s]) {
            if ($kind === 'db') { if (db_import_raw($name, $s)) $ok++; continue; }
            foreach (glob($up . '/logo.*') ?: [] as $old) if (basename($old) !== $name) @unlink($old);
            if (@file_put_contents($up . '/' . $name, $s, LOCK_EX) !== false) $ok++;
        }
        session_regenerate_id(true);
        flash('Restore selesai: ' . $ok . ' file dipulihkan' . ($bad ? ', ' . $bad . ' file diabaikan' : '') . '. Keadaan sebelumnya disimpan di data/' . $keep . '.');
    }
    redirect('settings');
}

$bsize = 0;
foreach (backup_files() as $p) $bsize += (int)@filesize($p);
$exp = db_export();
foreach ($exp as $s) $bsize += strlen($s);
$nfile = count($exp) + count(backup_files());
$prev = glob(DATA . '/sebelum-restore-*.zip') ?: [];
sort($prev);

page_head('Admin Settings');
echo '<div class="setgrid"><form method="post" class="card">' . csrf_field() . '<input type="hidden" name="act" value="save">';
echo '<div class="cardhead">' . icon('gear') . '<strong>General</strong></div><div class="cardbody">';
echo '<div class="frow"><label for="s_panel">Panel Name</label><input id="s_panel" name="panel" value="' . h(app_name()) . '" maxlength="24" required></div>';
echo '<div class="frow"><label for="s_co">Company</label><input id="s_co" name="company" value="' . h(setting('company')) . '"></div>';
echo '<div class="frow"><label for="s_ph">Phone</label><input id="s_ph" name="phone" value="' . h(setting('phone')) . '"></div>';
echo '<div class="frow"><label for="s_ad">Address</label><input id="s_ad" name="address" value="' . h(setting('address')) . '"></div>';
echo '<div class="frow"><label for="s_cur">Currency</label><input id="s_cur" name="currency" value="' . h(setting('currency')) . '" maxlength="5"></div>';
echo '<div class="frow"><label for="s_vn">Voucher Note</label><input id="s_vn" name="voucher_note" value="' . h(setting('voucher_note')) . '" placeholder="Misalnya nomor pengaduan"></div>';
echo '<div class="fsep">Isolir PPPoE</div><div class="frow"><label for="s_iso">Isolir Profile</label><input id="s_iso" name="isolir_profile" value="' . h(setting('isolir_profile')) . '" required></div>';
echo '<div class="frow"><label for="s_wa">WhatsApp Message</label><textarea id="s_wa" name="wa_tpl" rows="4">' . h(setting('wa_tpl')) . '</textarea></div>';
echo '<p class="hint">Pesan bisa memakai {nama}, {jumlah}, {jatuh_tempo}, dan {perusahaan}. Paket isolir dibuat otomatis bila belum ada di router. Alur PPPoE: lewat jatuh tempo → pindah ke Isolir Profile → setelah Validity pelanggan habis (diisi per pelanggan di PPP User) secret di-disable, tidak dihapus → saat dibayar secret aktif lagi dan kembali ke paketnya.</p>';
echo '<div class="btnrow formfoot"><span class="spacer"></span><button class="btn primary">' . icon('save') . 'Save</button></div></div></form>';

echo '<div class="setcol"><section class="card"><div class="cardhead">' . icon('save') . '<strong>Backup &amp; Restore</strong></div><div class="cardbody">';
echo '<div class="seg"><button type="button" class="on" data-tab="bk_b">Backup</button><button type="button" data-tab="bk_r">Restore</button></div>';
echo '<div id="bk_b" class="segpane"><div class="bkban"><span class="bkbic">' . icon('save') . '</span><div><small>PAKET CADANGAN<em>.ZIP</em></small><b>' . h(bytes($bsize)) . ' <span>&bull; ' . $nfile . ' data</span></b></div></div>';
echo '<p class="bklbl">Data yang disertakan:</p><div class="bkchips"><span style="--c:#0ea5e9">Router</span><span style="--c:#10b981">Pelanggan</span><span style="--c:#f59e0b">Pembayaran</span><span style="--c:#a855f7">Voucher</span><span style="--c:#6366f1">Template &amp; Logo</span></div>';
echo '<form method="post">' . csrf_field() . '<button class="btn primary bkbig" name="act" value="backup">' . icon('down') . 'Unduh File Backup (.zip)</button></form><p class="bknote">Berisi login router dan data pelanggan: simpan di tempat yang aman. Format sama dengan versi VPS, jadi bisa dipulihkan di kedua versi.</p></div>';
echo '<div id="bk_r" class="segpane" hidden><form method="post" enctype="multipart/form-data" data-confirm="Restore backup ini?&#10;Data panel sekarang akan diganti isi backup. Keadaan sekarang disimpan otomatis dulu.">' . csrf_field() . '<input type="hidden" name="act" value="restore"><div class="bkban bad"><span class="bkbic">' . icon('reload') . '</span><div><small>PULIHKAN DATA<em>.ZIP</em></small><b>Restore <span>&bull; dari file backup</span></b></div></div>';
echo '<p class="bklbl">Pilih file backup (.zip):</p><input id="s_zip" class="bkfile" name="zip" type="file" accept=".zip,application/zip" required><button class="btn bad bkbig">' . icon('reload') . 'Restore Sekarang</button></form><p class="bknote">Data sekarang disimpan otomatis sebelum diganti isi backup.' . ($prev ? '<br>Cadangan terakhir: data/' . h(basename(end($prev))) : '') . '</p></div>';
echo '</div></section>';

// Backup otomatis harian di server (Cron Job cPanel, atau saat panel dibuka)
$ab = ab_cfg();
$abx = cfg('autobackup', []) ?: [];
$bl = backups_list();
$cronUrl = app_base() . '/cron.php?key=' . ab_key();
echo '<section class="card" id="bk"><div class="cardhead">' . icon('clock') . '<strong>Backup Otomatis</strong></div><div class="cardbody"><form method="post">' . csrf_field() . '<input type="hidden" name="act" value="ab_save">';
echo '<div class="frow"><label for="ab_on">Backup harian</label><select id="ab_on" name="on"><option value="1"' . ($ab['on'] ? ' selected' : '') . '>Aktif</option><option value="0"' . ($ab['on'] ? '' : ' selected') . '>Mati</option></select></div>';
echo '<div class="frow"><label for="ab_time">Jam</label><input id="ab_time" name="time" type="time" value="' . h($ab['time']) . '"></div>';
echo '<div class="frow"><label for="ab_keep">Simpan</label><select id="ab_keep" name="keep">' . implode('', array_map(function ($k) use ($ab) { return '<option value="' . $k . '"' . ($k === $ab['keep'] ? ' selected' : '') . '>' . $k . ' backup terakhir</option>'; }, [3, 7, 14, 30])) . '</select></div>';
echo '<div class="btnrow"><span class="spacer"></span><button class="btn primary">' . icon('save') . 'Save</button></div></form>';
if (!empty($abx['lastErr'])) echo '<p class="msg err"><span>Backup otomatis terakhir gagal: ' . h($abx['lastErr']) . '</span></p>';
if (!class_exists('ZipArchive')) echo '<p class="msg err"><span>Hosting ini tidak punya ekstensi ZipArchive, jadi backup tidak bisa dibuat. Aktifkan ekstensi zip di Select PHP Version (cPanel).</span></p>';
echo '<p class="hint">Disimpan di server (folder data/backup, tidak bisa dibuka dari web). Backup berjalan saat panel dibuka setelah jam yang dipilih. Supaya tetap jalan walau panel tidak dibuka, tambahkan Cron Job di cPanel (sekali tiap jam):</p><pre class="code">wget -q -O /dev/null "' . h($cronUrl) . '"</pre><p class="hint">Alamat ini rahasia; jangan dibagikan. Simpan juga salinan di luar server sesekali: unduh dari daftar di bawah.</p>';
echo '<div class="tablewrap"><table class="grid-t" data-nopager><thead><tr><th>Backup</th><th class="r">Ukuran</th><th class="nosort"></th></tr></thead><tbody>';
if (!$bl) echo '<tr><td colspan="3" class="muted">Belum ada backup di server.</td></tr>';
foreach (array_slice($bl, 0, 30) as $b) echo '<tr><td>' . h(date('d/m/Y H:i', $b['at'])) . ' <span class="muted">' . ($b['auto'] ? 'otomatis' : 'manual') . '</span></td><td class="r">' . h(bytes($b['size'])) . '</td><td class="acts"><form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="name" value="' . h($b['name']) . '"><button class="btn small" name="act" value="ab_dl" title="Unduh">' . icon('down') . '</button> <button class="btn small bad" name="act" value="ab_del" data-confirm="Hapus backup ini dari server?" title="Hapus">' . icon('trash') . '</button></form></td></tr>';
echo '</tbody></table></div><form method="post" class="btnrow">' . csrf_field() . '<span class="spacer"></span><button class="btn" name="act" value="ab_now">' . icon('save') . 'Backup sekarang</button></form></div></section>';

// Pembaruan aplikasi dari GitHub (branch edisi hosting)
$um = upd_mode();
$u = upd_last();
echo '<section class="card" id="upd"><div class="cardhead">' . icon('reload') . '<strong>Pembaruan</strong></div><div class="cardbody">';
echo '<div class="frow"><label>Versi terpasang</label><div><b>' . h(APP_VER) . '</b> <span class="muted">edisi hosting</span></div></div>';
if ($um === 'panel') echo '<p class="hint">Bilingku dipasang sebagai aplikasi Gerbangku. Perbarui dari menu Aplikasi di panel Gerbangku.</p>';
else {
    if ($u && empty($u['error']) && !empty($u['newer'])) {
        echo '<p class="msg ok"><span>Versi baru tersedia' . (($u['latest'] ?? '') !== '' ? ': <b>' . h($u['latest']) . '</b>' : '') . '.</span></p>';
        foreach ($u['changes'] ?? [] as $c) echo '<p class="bklbl"><b>' . h($c['v']) . '</b></p><ul class="hint">' . implode('', array_map(function ($x) { return '<li>' . h($x) . '</li>'; }, $c['items'])) . '</ul>';
    } elseif ($u && empty($u['error'])) echo '<p class="hint">Sudah versi terbaru. Diperiksa ' . h(date('d/m/Y H:i', (int)$u['at'])) . '.</p>';
    if ($um === 'nozip') echo '<p class="hint">Hosting ini tidak punya ekstensi ZipArchive, jadi tombol Perbarui tidak tersedia. Unduh ZIP terbaru dari GitHub lalu unggah dan timpa berkasnya (kecuali folder data/).</p>';
    elseif ($um === 'noperm') echo '<p class="hint">Folder aplikasi tidak bisa ditulis oleh PHP, jadi tombol Perbarui tidak tersedia. Unduh ZIP terbaru dari GitHub lalu unggah dan timpa berkasnya (kecuali folder data/).</p>';
    echo '<form method="post" class="btnrow">' . csrf_field() . '<span class="spacer"></span><button class="btn" name="act" value="upd_check">' . icon('reload') . 'Periksa pembaruan</button>' . ($um === 'ok' && $u && empty($u['error']) && !empty($u['newer']) ? '<button class="btn primary" name="act" value="upd_apply" data-confirm="Perbarui ke versi ' . h(($u['latest'] ?? '') !== '' ? $u['latest'] : 'terbaru') . '? Folder data/ tidak disentuh, tetapi unduh backup dulu bila perlu.">' . icon('down') . 'Perbarui sekarang</button>' : '') . '</form>';
    echo '<p class="hint">Unduhan manual: <a href="https://github.com/' . h(UPD_REPO) . '/archive/refs/heads/' . h(UPD_BRANCH) . '.zip" target="_blank" rel="noopener">ZIP edisi hosting</a>.</p>';
}
echo '</div></section>';

echo '<section class="card"><div class="cardhead">' . icon('clock') . '<strong>Scheduler Isolir</strong></div><div class="cardbody"><p class="hint">Satu scheduler di router (<code>' . h(ppp_sched_name()) . '</code>) memeriksa semua PPP secret tiap hari. Secret yang tanggal di comment-nya sudah lewat dipindah ke Isolir Profile, lalu koneksinya diputus 5 menit kemudian. Pakai tombol ini bila scheduler terhapus atau data di router diubah dari luar panel.</p>';
echo '<div class="btnrow">' . (isset(routers()[$_SESSION['rid'] ?? '']) ? confirm_btn('Reinstall Scheduler', 'sync', [], '', 'btn') : '<span class="muted">Buka (Connect) router dulu untuk memasang scheduler.</span>') . '</div></div></section>';

echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="act" value="password"><div class="cardhead">' . icon('lock') . '<strong>Admin Password</strong></div><div class="cardbody">';
echo '<div class="frow"><label for="s_cur_pw">Current Password</label><input id="s_cur_pw" type="password" name="cur" required autocomplete="current-password"></div>';
echo '<div class="frow"><label for="s_new_pw">New Password</label><input id="s_new_pw" type="password" name="new" required minlength="8" autocomplete="new-password"></div>';
echo '<div class="frow"><label for="s_new_pw2">Confirm Password</label><input id="s_new_pw2" type="password" name="new2" required minlength="8" autocomplete="new-password"></div>';
echo '<div class="btnrow formfoot"><span class="spacer"></span><button class="btn primary">' . icon('lock') . 'Change Password</button></div></div></form></div></div>';
page_foot();
