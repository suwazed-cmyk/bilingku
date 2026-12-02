<?php
/** Router: daftar router MikroTik dan koneksi API-nya. Pasangan: pages/settings/routers.js */
$rs = routers();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !get('add') && !get('edit')) unset($_SESSION['rid']); // buka daftar router = mode Admin (seperti Mikhmon)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act'); $id = post('id');
    // kolom "Address : Port" -> [host, port]; port boleh kosong (bawaan 8728)
    $splitHp = function ($v) {
        $v = trim((string)$v); $pt = 0;
        if (preg_match('/^\[([0-9a-fA-F:.]+)\]:(\d{1,5})$/', $v, $m) || (substr_count($v, ':') === 1 && preg_match('/^([^:\s]+):(\d{1,5})$/', $v, $m))) { $v = $m[1]; $pt = (int)$m[2]; }
        return [$v, $pt === 0 ? 8728 : $pt];
    };
    if ($act === 'ping') { // cek apakah port API router terjangkau (tanpa menyimpan, tanpa login)
        [$ph, $pp] = $splitHp(post('host'));
        header('Content-Type: application/json; charset=utf-8');
        if ($ph === '' || $pp < 1 || $pp > 65535) { echo json_encode(['ok' => false, 'msg' => 'Isi Address dulu, misalnya 103.10.20.30:8728']); exit; }
        $pid = preg_replace('/[^a-f0-9]/', '', post('panel_id'));
        $t0 = microtime(true);
        $fp = @fsockopen($ph, $pp, $en, $es, 3);
        $ms = (int)round((microtime(true) - $t0) * 1000);
        if ($fp) { fclose($fp); echo json_encode(['ok' => true, 'msg' => 'Terjangkau: ' . $ph . ':' . $pp . ' (' . $ms . ' ms)']); }
        else echo json_encode(['ok' => false, 'msg' => 'Tidak terjangkau: ' . $ph . ':' . $pp . ($es ? ' (' . $es . ')' : '') . ($pid ? ' — cek status VPN router di panel utama' : '')]);
        exit;
    }
    if ($act === 'select' && isset($rs[$id])) {
        $_SESSION['rid'] = $id;
        $back = preg_replace('/[\r\n]/', '', post('back'));
        if ($back === '' || strpos($back, 'p=routers') !== false) $back = 'p=dashboard'; // Buka router langsung ke Dashboard
        parse_str($back, $bq); unset($bq['session']);
        header('Location: ./?' . http_build_query(['session' => cur_session($id)] + $bq)); // alamat jadi ?session=NAMA_ROUTER seperti Mikhmon
        exit;
    }
    if ($act === 'delete' && isset($rs[$id])) {
        unset($rs[$id]);
        cfg_set('routers', $rs);
        flash('Router dihapus dari daftar. Data tagihannya tetap tersimpan.');
        redirect('routers');
    }
    if ($act === 'save' || $act === 'connect') {
        $old = $rs[$id] ?? null;
        [$hostIn, $portIn] = $splitHp(post('host'));
        $r = ['name' => post('name'), 'host' => $hostIn, 'port' => $portIn, 'user' => post('user'), 'ssl' => 0, 'hotspot_name' => post('hotspot_name'), 'dns_name' => post('dns_name')];
        if ($old && isset($old['tz'])) $r['tz'] = $old['tz'];
        $r['mk'] = post('mk') === '1' ? 1 : 0;
        $r['ar'] = in_array(intv(post('ar')), [1, 2, 3, 6, 12], true) ? intv(post('ar')) : 0;
        $r['ard'] = intv(post('ard')) >= 1 && intv(post('ard')) <= 28 ? intv(post('ard')) : 18;
        // Router dari panel utama: alamat VPN diambil otomatis setiap terhubung
        $pid = preg_replace('/[^a-f0-9]/', '', post('panel_id'));
        if ($pid !== '' && panel_router($pid)) $r['panel_id'] = $pid;
        $pass = isset($_POST['pass']) && !is_array($_POST['pass']) ? (string)$_POST['pass'] : '';
        $r['pass'] = $pass !== '' ? enc($pass) : ($old ? $old['pass'] : enc(''));
        if ($r['name'] === '' || $r['host'] === '' || $r['user'] === '' || $r['port'] < 1 || $r['port'] > 65535 || $r['hotspot_name'] === '' || $r['dns_name'] === '' || (!$old && $pass === '')) {
            flash('Semua kolom wajib diisi: Router Name, Address:Port, Username, Password, Hotspot Name, dan DNS Name. Port harus 1-65535.', 'err');
            redirect('routers', $old ? ['edit' => $id] : ['add' => 1]);
        }
        if (!$old) $id = bin2hex(random_bytes(3));
        $rs[$id] = $r;
        cfg_set('routers', $rs);
        unset($_SESSION['tzchk_' . $id]);
        if ($act === 'save') { flash('Router disimpan.'); redirect('routers'); }
        // Connect: simpan, uji koneksi API, lalu langsung masuk ke router (sama seperti tombol Connect di daftar)
        $api = ros_open($r);
        if ($api) {
            $_SESSION['rid'] = $id;
            tz_sync($api);
            $api->close();
            $tz = routers()[$id]['tz'] ?? '';
            flash('Router disimpan dan berhasil terhubung. Zona waktu: ' . ($tz !== '' ? $tz : date_default_timezone_get()) . '.');
            header('Location: ./?' . http_build_query(['session' => cur_session($id), 'p' => 'dashboard']));
            exit;
        }
        flash('Router disimpan, tetapi gagal terhubung: ' . ($GLOBALS['ROS_ERR'] ?? ''), 'err');
        redirect('routers', ['edit' => $id]);
    }
    redirect('routers');
}

$edit = get('edit');
$form = get('add') || isset($rs[$edit]);
$e = $rs[$edit] ?? ['name' => '', 'host' => '', 'port' => '', 'user' => '', 'ssl' => 0, 'hotspot_name' => '', 'dns_name' => '', 'mk' => 0];
$eMk = !isset($e['mk']) ? 1 : (intv($e['mk']) ? 1 : 0);
$eAr = in_array(intv($e['ar'] ?? 0), [1, 2, 3, 6, 12], true) ? intv($e['ar']) : 0;
$eArd = intv($e['ard'] ?? 0) >= 1 && intv($e['ard'] ?? 0) <= 28 ? intv($e['ard']) : 18;
$hp = (string)$e['host'] === '' ? '' : ((strpos((string)$e['host'], ':') !== false ? '[' . $e['host'] . ']' : $e['host']) . ((string)$e['port'] !== '' ? ':' . $e['port'] : ''));
$trName = function ($t) { return ['zt' => 'ZeroTier', 'wg' => 'WireGuard', 'l2tp' => 'L2TP'][$t] ?? 'L2TP'; };

if ($form) {
    page_head(isset($rs[$edit]) ? 'Edit Router' : 'Add Router', '', $rs ? ['Router', url('routers')] : null);
    echo '<div class="split"><form method="post" class="card">' . csrf_field() . '<input type="hidden" name="id" value="' . h($edit) . '">';
    echo '<div class="cardhead">' . icon('router') . '<strong>' . (isset($rs[$edit]) ? 'Edit Router' : 'Add Router') . '</strong><span class="spacer"></span>' . ($rs ? '<a class="x" href="' . h(url('routers')) . '" title="Tutup" aria-label="Tutup">&times;</a>' : '') . '</div>';
    echo '<div class="cardbody">';
    $PR = panel_link() ? panel_routers() : null;
    if ($PR) {
        echo '<div class="frow"><label for="r_panel">Dari panel utama</label><select id="r_panel" name="panel_id"><option value="">— Isi manual —</option>';
        foreach ($PR['routers'] as $pr) echo '<option value="' . h($pr['id']) . '" data-name="' . h($pr['name']) . '" data-addr="' . h($pr['address']) . '" data-vps="' . h($pr['vpsAddress']) . '" data-tr="' . h($pr['transport']) . '"' . ((string)($e['panel_id'] ?? '') === (string)$pr['id'] ? ' selected' : '') . '>' . h($pr['name'] . ' · ' . $trName($pr['transport']) . ' · ' . ($pr['address'] ?: 'belum ada alamat') . ' · ' . ($pr['online'] ? 'tersambung' : (($pr['state'] ?? '') === 'pending' ? 'menunggu pemasangan' : 'terputus'))) . '</option>';
        echo '</select></div>';
        if (!empty($PR['error'])) echo '<p class="hint bad">' . h($PR['error']) . '</p>';
        echo '<div id="r_panelhint" class="hint"' . (empty($e['panel_id']) ? ' style="display:none"' : '') . '>Alamat router diambil dari panel utama setiap terhubung (lewat VPN), jadi tidak perlu membuka API ke internet. Di MikroTik, izinkan API dari VPS:<pre class="code" id="r_cmd"></pre></div>';
    }
    echo '<div class="frow"><label for="r_name">Router Name</label><input id="r_name" name="name" value="' . h($e['name']) . '" required placeholder="Kantor pusat"></div>';
    echo '<div class="frow"><label for="r_host">Address : Port</label><input id="r_host" name="host" value="' . h($hp) . '" required placeholder="103.10.20.30:8728 atau 10.66.0.2:8728"></div>';
    if ($PR) echo '<p id="r_porthint" class="hint"' . (empty($e['panel_id']) ? ' style="display:none"' : '') . '>IP diisi otomatis dari VPN panel utama. <b>:8728</b> adalah port API bawaan MikroTik (Winbox → IP → Services → <b>api</b>). Bila port API router Anda diganti, ubah angka setelah titik dua. Tidak perlu port forwarding: Bilingku menghubungi router langsung lewat VPN.</p>';
    echo '<div class="frow"><label for="r_user">Username</label><input id="r_user" name="user" value="' . h($e['user']) . '" required autocomplete="off"></div>';
    echo '<div class="frow"><label for="r_pass">Password</label><div class="join"><input id="r_pass" name="pass" type="password" autocomplete="new-password"' . (isset($rs[$edit]) ? '' : ' required') . ' placeholder="' . (isset($rs[$edit]) ? 'Kosongkan bila tidak diganti' : '') . '"><button type="button" class="btn eye" data-eye="#r_pass" title="Lihat kata sandi" aria-label="Lihat kata sandi">' . icon('eye') . '</button></div></div>';
    echo '<div class="fsep">Voucher</div>';
    echo '<div class="frow"><label for="r_hs">Hotspot Name</label><input id="r_hs" name="hotspot_name" value="' . h($e['hotspot_name']) . '" required placeholder="WiFi Kampung"></div>';
    echo '<div class="frow"><label for="r_dns">DNS Name</label><input id="r_dns" name="dns_name" value="' . h($e['dns_name']) . '" required placeholder="wifi.net"></div>';
    echo '<div class="frow"><label for="r_mk">Kompatibel Mikhmon</label><select id="r_mk" name="mk"><option value="1"' . ($eMk ? ' selected' : '') . '>Aktif (terbaca di Mikhmon)</option><option value="0"' . ($eMk ? '' : ' selected') . '>Mati (router lebih bersih)</option></select></div>';
    echo '<div class="fsep">Hapus otomatis</div>';
    echo '<div class="frow"><label for="r_ar">Hapus data</label><select id="r_ar" name="ar"><option value="0"' . ($eAr ? '' : ' selected') . '>Tidak dihapus otomatis</option>' . implode('', array_map(function ($k) use ($eAr) { return '<option value="' . $k . '"' . ($k === $eAr ? ' selected' : '') . '>' . $k . ' bulan sebelumnya (dan yang lebih lama)</option>'; }, [1, 2, 3, 6, 12])) . '</select></div>';
    echo '<div class="frow" id="r_ardrow"' . ($eAr ? '' : ' hidden') . '><label for="r_ard">Setiap tanggal</label><select id="r_ard" name="ard">' . implode('', array_map(function ($d) use ($eArd) { return '<option value="' . $d . '"' . ($d === $eArd ? ' selected' : '') . '>' . $d . '</option>'; }, range(1, 28))) . '</select></div>';
    echo '<p class="hint" id="r_arhint"></p>';
    echo strtr(<<<'JS0'
<script>(function(){var a=document.getElementById('r_ar'),r=document.getElementById('r_ardrow'),d=document.getElementById('r_ard'),o=document.getElementById('r_arhint');var B=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];function upd(){var n=parseInt(a.value,10)||0;r.hidden=!n;if(!n){o.textContent='Laporan dan voucher expired di router tidak dihapus otomatis.';return}var t=new Date(),c=t.getFullYear()*12+t.getMonth()-n;var k=[];for(var i=c+1;i<t.getFullYear()*12+t.getMonth();i++)k.push(B[i%12]);o.innerHTML='Contoh: pada tanggal <b>'+d.value+' '+B[t.getMonth()]+'</b>, laporan dan voucher expired <b>'+B[c%12]+' '+Math.floor(c/12)+' dan sebelumnya</b> dihapus dari router. '+(k.length?'Yang tetap ada: '+k.join(', ')+' dan '+B[t.getMonth()]+'. ':'Yang tetap ada: '+B[t.getMonth()]+'. ')+'Bila router mati di tanggal itu, dihapus pada hari berikutnya router menyala. Berjalan otomatis di router ('+@@AR@@+'), dengan atau tanpa Telegram.'}a.addEventListener('change',upd);d.addEventListener('change',upd);upd()})();</script>
JS0, ['@@AR@@' => json_encode(app_slug() . '-autoremove')]);
    echo '<div class="btnrow formfoot"><span id="r_pingres" class="muted" role="status" aria-live="polite"></span><span class="spacer"></span><button type="button" id="r_ping" class="btn">' . icon('pulse') . 'Ping</button><button type="submit" name="act" value="save" class="btn">' . icon('save') . 'Save</button><button type="submit" name="act" value="connect" class="btn primary">' . icon('link') . 'Save &amp; Connect</button></div>';
    echo '</div></form>';
    echo '<section class="card"><div class="cardhead">' . icon('info') . '<strong>Petunjuk</strong></div><div class="cardbody"><table class="readme"><thead><tr><th>Kolom</th><th>Keterangan</th></tr></thead><tbody>';
    echo '<tr><td>Address : Port</td><td>IP publik, domain, atau alamat VPN router yang bisa dijangkau dari hosting, diikuti port API, misalnya <code>103.10.20.30:8728</code>. Port boleh dikosongkan (bawaan 8728). Aktifkan service api di IP › Services dan batasi Available From ke IP hosting.</td></tr>';
    echo '<tr><td>Username</td><td>Sebaiknya pengguna khusus panel dengan group full.</td></tr><tr><td>Hotspot Name</td><td>Nama yang tercetak di voucher (<code>$hotspotname</code>).</td></tr><tr><td>DNS Name</td><td>DNS name server hotspot, dipakai untuk alamat login dan kode QR (<code>$dnsname</code>).</td></tr><tr><td>Time Zone</td><td>Diambil otomatis dari System › Clock router setiap kali panel terhubung.</td></tr>';
    echo '<tr><td>Kompatibel Mikhmon</td><td>Setiap voucher pertama kali login, router mencatat penjualannya di System › Scripts. Bilingku menarik catatan itu ke laporannya (riwayat lengkap tersimpan di Bilingku, tidak pernah dihapus otomatis). <b>Aktif</b>: catatan tetap ber-comment mikhmon dan disimpan di router, sehingga pendapatan masih terbaca bila router dibuka dengan Mikhmon (catatan lama dibersihkan oleh Hapus otomatis). <b>Mati</b>: catatan langsung dibersihkan dari router begitu tersimpan, sehingga router tidak dipenuhi script; Mikhmon tidak lagi bisa membaca pendapatan router ini.</td></tr>';
    echo '<tr><td>Hapus otomatis</td><td>Setiap bulan pada tanggal yang dipilih, router menghapus catatan laporan (System › Scripts) dan voucher expired dari N bulan sebelumnya dan yang lebih lama. Contoh: Hapus data 1 bulan sebelumnya, setiap tanggal 18: pada 18 Desember data November dan sebelumnya dihapus. Hapus data 3 bulan sebelumnya: pada 18 Desember data September dan sebelumnya dihapus, Oktober dan November tetap ada. Bila router mati pada tanggal itu, penghapusan terjadi pada hari berikutnya router menyala. Voucher yang belum dipakai atau masih aktif tidak ikut terhapus, dan riwayat di Report Bilingku tetap utuh. Dipasang ke router saat router ini dibuka di panel.</td></tr>';
    echo '</tbody></table></div></section></div>';
    echo <<<'JS1'
<script>(function(){var b=document.getElementById('r_ping'),o=document.getElementById('r_pingres');if(!b||!o)return;b.addEventListener('click',function(){var f=b.closest('form'),d=new URLSearchParams(new FormData(f));d.set('act','ping');o.textContent='Mengecek…';o.style.color='';b.disabled=true;fetch(location.href,{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){o.textContent=j.msg;o.style.color=j.ok?'var(--ok)':'var(--bad)'}).catch(function(){o.textContent='Gagal mengecek.';o.style.color='var(--bad)'}).then(function(){b.disabled=false})})})();</script>
JS1;
    echo <<<'JS2'
<script>(function(){var sel=document.getElementById('r_panel');if(!sel)return;var nm=document.getElementById('r_name'),hp=document.getElementById('r_host'),hint=document.getElementById('r_panelhint'),cmd=document.getElementById('r_cmd'),ph=document.getElementById('r_porthint');function upd(fill){var o=sel.options[sel.selectedIndex],on=!!sel.value;hint.style.display=on?'':'none';if(ph)ph.style.display=on?'':'none';if(!on)return;var vps=o.dataset.vps||'IP-VPS';cmd.textContent='/ip service set api disabled=no address='+vps+'/32\n/user add name=bilingku group=full password=SANDI-KUAT address='+vps+'/32';if(fill){if(!nm.value)nm.value=o.dataset.name;var m=hp.value.match(/:(\d{1,5})\s*$/);hp.value=(o.dataset.addr||'')+':'+(m?m[1]:'8728')}}sel.addEventListener('change',function(){upd(true)});upd(false)})();</script>
JS2;
} else {
    page_head('Daftar Router', '<a class="btn primary" href="' . h(url('routers', ['add' => 1])) . '">' . icon('plus') . 'Tambah Router</a>');
    $pr = panel_link() ? panel_routers() : null;
    $pmap = [];
    if ($pr) foreach ($pr['routers'] as $x) $pmap[$x['id']] = $x;
    echo '<div class="rgrid">';
    $n = 0;
    foreach ($rs as $id => $r) {
        $n++;
        $hs = trim((string)($r['hotspot_name'] ?? ''));
        $p = !empty($r['panel_id']) ? ($pmap[$r['panel_id']] ?? null) : null;
        $vpn = $p ? '<span class="pill ' . ($p['online'] ? 'ok' : 'bad') . '">' . h($trName($p['transport'])) . ' · ' . ($p['online'] ? 'tersambung' : 'terputus') . '</span>' : '<span class="pill">Manual</span>';
        echo '<div class="rcard"><div class="rt"><span class="av">' . icon('router') . '</span><div class="nm"><strong title="' . h($r['name']) . '">' . h($r['name']) . '</strong><small>' . h($p && !empty($p['address']) ? $p['address'] : $r['host']) . ':' . h($r['port']) . '</small></div>' . $vpn . '</div>';
        echo '<div class="ri"><span><b>Sesi</b> ' . h(cur_session((string)$id)) . '</span>' . ($hs !== '' ? '<span><b>Hotspot</b> ' . h($hs) . '</span>' : '') . '</div>';
        echo '<div class="ra"><form method="post" class="go">' . csrf_field() . '<input type="hidden" name="act" value="select"><input type="hidden" name="id" value="' . h($id) . '"><input type="hidden" name="back" value="p=dashboard"><button class="btn primary">' . icon('link') . 'Connect</button></form><a class="icbtn" href="' . h(url('routers', ['edit' => $id])) . '" title="Edit" aria-label="Edit">' . icon('edit') . '</a>' . icon_btn('trash', 'Hapus', 'delete', ['id' => $id], 'Hapus router ' . $r['name'] . ' dari daftar?', 'bad') . '</div></div>';
    }
    echo '<a class="rcard radd" href="' . h(url('routers', ['add' => 1])) . '">' . icon('plus') . '<span>Tambah Router</span></a></div>';
    echo '<p class="count">' . $n . ' router' . ($pr && !empty($pr['error']) ? ' · <span class="bad">' . h($pr['error']) . '</span>' : '') . '</p>';
}
page_foot();
