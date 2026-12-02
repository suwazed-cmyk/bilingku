<?php
/** PPP Profiles: paket (harga dan masa aktif: bulanan / harian) dan profil isolir. Pasangan: pages/ppp/ppp_profiles.js */
need_ros('PPP Profiles');
$iso = (string)setting('isolir_profile');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pk = packages();
    if (post('act') === 'delete') {
        $name = post('name');
        if (rdo('/ppp/profile/remove', ['.id' => post('id')])) {
            unset($pk[$name]); db_save(rkey('packages'), $pk);
            $pd = pkg_days_all(); unset($pd[$name]); db_save(rkey('pkgdays'), $pd);
            $pf = db_load(rkey('pfup')); unset($pf[$name]); db_save(rkey('pfup'), $pf);
            $n = fup_remove($name);
            $pools = array_column(rq('/ip/pool/print', ['?comment' => pool_tag($name), '.proplist' => '.id']), '.id');
            $np = rremove('/ip/pool', $pools);
            flash('Profil ' . $name . ' dihapus.' . ($n >= 0 ? ' Address-list, firewall, dan aturan web proxy isolirnya ikut dihapus (' . $n . ' aturan).' : '') . ($np ? ' IP pool-nya ikut dihapus.' : ''));
        }
        redirect('ppp_profiles');
    }
    $id = post('id'); $name = post('name'); $old = post('old');
    if ($name === '') { flash('Isi nama profil.', 'err'); back(); }
    $isPen = post('penalty') === '1';
    $isFup = $isPen;
    $daily = !$isPen && post('masa') === 'hari';
    $days = $daily ? intv(post('hari')) : 0;
    if ($daily && ($days < 1 || $days > 366)) { flash('Isi jumlah hari masa aktif (1-366), misalnya 30.', 'err'); back(); }
    $pf = db_load(rkey('pfup'));
    $list = preg_replace('/[^a-zA-Z0-9_-]/', '', post('list'));
    if ($list === '') $list = 'isolir';
    $html = null;
    $up = $_FILES['page'] ?? null;
    if ($isFup && $up && ($up['error'] ?? 4) === UPLOAD_ERR_OK && $up['size'] > 0) {
        if (!preg_match('/\.html?$/i', $up['name']) || $up['size'] > 524288) { flash('File halaman isolir harus .html dan paling besar 512 KB.', 'err'); back(); }
        $html = (string)file_get_contents($up['tmp_name']);
    }
    $remote = post('remote');
    $unset = [];
    $p = ['name' => $name, 'only-one' => in_array(post('only'), ['yes', 'no'], true) ? post('only') : 'default', 'comment' => post('comment')];
    $vals = ['local-address' => post('local'), 'remote-address' => $remote, 'rate-limit' => post('rate'), 'dns-server' => post('dns'), 'parent-queue' => post('parent'), 'address-list' => $isFup ? $list : post('alist')];
    foreach ($vals as $k => $v) { if ($v !== '') $p[$k] = $v; elseif ($id !== '') $unset[] = $k; }
    $ok = $id !== '' ? rdo('/ppp/profile/set', ['.id' => $id] + $p) : rdo('/ppp/profile/add', $p);
    if (!$ok) back();
    foreach ($unset as $k) rdo('/ppp/profile/unset', ['.id' => $id, 'value-name' => $k], true);
    $pd = pkg_days_all();
    if ($old !== '' && $old !== $name) {
        unset($pk[$old], $pd[$old]);
        fup_remove($old);
        // pelanggan paket lama ikut pindah ke nama baru supaya harganya tetap terbaca
        $cs = customers(); $moved = 0;
        foreach ($cs as $k => $c) if (is_array($c) && ($c['paket'] ?? '') === $old) { $cs[$k]['paket'] = $name; $moved++; }
        if ($moved) customers_save($cs);
    }
    if ($isPen) unset($pk[$name], $pd[$name]);
    else {
        $pk[$name] = money_in(post('harga'));
        if ($days) $pd[$name] = $days; else unset($pd[$name]);
    }
    db_save(rkey('packages'), $pk);
    db_save(rkey('pkgdays'), $pd);
    if ($old !== '' && $old !== $name) unset($pf[$old]);
    unset($pf[$name]);
    db_save(rkey('pfup'), $pf);
    $msg = 'Profil ' . $name . ' disimpan.';
    if ($remote === '' || post('local') === '') flash('Perhatian: profil ' . $name . ' tanpa ' . implode(' dan ', array_filter([$remote === '' ? 'IP pool (Remote Address)' : '', post('local') === '' ? 'Local Address' : ''])) . '. Setiap secret yang memakainya wajib diisi alamatnya sendiri, kalau tidak PPPoE tidak bisa tersambung.', 'warn');
    if ($isFup) {
        if ($html !== null) db_save(rkey('isopage'), ['html' => $html, 'name' => basename($up['name']), 'at' => date('Y-m-d H:i')]);
        if (post('page_reset') === '1') db_delete(rkey('isopage'));
        if (fup_setup($name, $list)) flash($msg . ' Isolir dipasang: address-list ' . $list . ', firewall, dan web proxy.');
        else flash($msg . ' Tetapi sebagian aturan isolir gagal dipasang. Periksa pesan di atas lalu simpan ulang profil ini.', 'warn');
    } else {
        $n = fup_remove($name);
        flash($msg . ($n >= 0 ? ' Aturan isolirnya dihapus.' : ''));
    }
    $row = rq('/ppp/profile/print', ['?name' => $name, '.proplist' => '.id']);
    redirect('ppp_profiles', $row ? ['edit' => $row[0]['.id']] : []);
}
$profiles = rq('/ppp/profile/print');
$pk = packages();
$pdays = pkg_days_all();
$fm = fup_meta();
$pfl = db_load(rkey('pfup'));
$editId = get('edit');
$form = get('add') !== '';
$e = null;
foreach ($profiles as $p) if ($editId !== '' && $p['.id'] === $editId) { $e = $p; $form = true; }
page_head('PPP Profiles');
if ($form) {
    $pools = rq('/ip/pool/print', ['.proplist' => 'name,ranges']);
    $queues = rq('/queue/simple/print', ['.proplist' => 'name']);
    $m = $e ? ($fm[$e['name']] ?? null) : null;
    $isPen = $m !== null || ($e && !empty($pfl[$e['name']])) || get('add') === 'fup' || ($e && $e['name'] === $iso);
    $isFup = $isPen;
    $ev = function ($k, $d = '') use ($e) { return $e && isset($e[$k]) ? (string)$e[$k] : $d; };
    $curRemote = $ev('remote-address');
    $known = $curRemote === '' || in_array($curRemote, array_column($pools, 'name'), true);
    $pg = db_load(rkey('isopage'));
    echo '<div class="split"><form method="post" class="card" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="id" value="' . h($ev('.id')) . '"><input type="hidden" name="old" value="' . h($ev('name')) . '">' . ($isPen ? '<input type="hidden" name="penalty" value="1">' : '');
    echo '<div class="cardhead">' . icon('pie') . '<strong>' . ($e ? 'Edit' : 'Add') . ' ' . ($isPen ? 'Isolir' : 'PPP') . ' Profile</strong><span class="spacer"></span><a class="x" href="' . h(url('ppp_profiles')) . '" title="Tutup" aria-label="Tutup">&times;</a></div><div class="cardbody">';
    echo '<div class="frow"><label for="p_name">Name</label><input id="p_name" name="name" value="' . h($ev('name')) . '" required placeholder="' . ($isFup ? 'isolir' : '20M') . '"></div>';
    echo '<div class="frow"><label for="p_local">Local Address</label><input id="p_local" name="local" value="' . h($ev('local-address')) . '" placeholder="192.168.22.1"></div>';
    $ro = '<div class="frow"><label for="p_remote">Remote Address</label><div class="join"><select id="p_remote" name="remote" class="grow"><option value="">(tanpa pool)</option>';
    if (!$known) $ro .= opt($curRemote, $curRemote, $curRemote . ' (alamat tetap)');
    foreach ($pools as $x) $ro .= opt($x['name'], $curRemote, $x['name'] . ' (' . ($x['ranges'] ?? '') . ')');
    echo $ro . '</select><button type="button" class="btn" data-open="#pooldlg">' . icon('plus') . 'Add</button></div></div>';
    echo '<div class="frow"><label for="p_rate">Rate Limit</label><input id="p_rate" name="rate" value="' . h($ev('rate-limit')) . '" placeholder="' . ($isFup ? '1M/1M' : '20M/20M') . '"></div>';
    echo '<div class="frow"><label for="p_only">Only One</label><select id="p_only" name="only">' . opt('default', $ev('only-one', 'default')) . opt('yes', $ev('only-one')) . opt('no', $ev('only-one')) . '</select></div>';
    echo '<div class="frow"><label for="p_parent">Parent Queue</label><input id="p_parent" name="parent" value="' . h($ev('parent-queue') === 'none' ? '' : $ev('parent-queue')) . '" list="queues" placeholder="none"><datalist id="queues">' . implode('', array_map(function ($x) { return '<option value="' . h($x['name']) . '">'; }, $queues)) . '</datalist></div>';
    echo '<div class="frow"><label for="p_dns">DNS Server</label><input id="p_dns" name="dns" value="' . h($ev('dns-server')) . '" placeholder="8.8.8.8,1.1.1.1"></div>';
    echo '<div class="frow"><label for="p_cmt">Comment</label><input id="p_cmt" name="comment" value="' . h($ev('comment')) . '"></div>';
    if ($isFup) {
        echo '<div class="fsep">Isolir</div><p class="hint">Pelanggan di profil ini masuk Address List; internet dihentikan dan semua situs HTTP diarahkan ke halaman pemberitahuan pembayaran.</p><div class="isoonly">';
        echo '<div class="frow"><label for="p_list">Address List</label><input id="p_list" name="list" value="' . h($m && !empty($m['list']) ? $m['list'] : $ev('address-list', 'isolir')) . '" pattern="[A-Za-z0-9_\-]+" placeholder="isolir"></div>';
        echo '<div class="frow"><label for="p_page">Halaman isolir (.html)</label><input id="p_page" name="page" type="file" accept=".html,.htm,text/html" class="bkfile"></div>';
        echo '<p class="hint">' . (!empty($pg['html']) ? 'Terpasang: ' . h(($pg['name'] ?? '') !== '' ? $pg['name'] : 'halaman unggahan') . ' (' . h($pg['at'] ?? '') . ').' : 'Belum ada unggahan, jadi dipakai halaman bawaan.') . ' <a target="_blank" rel="noopener" href="' . h(isopage_url()) . '">Preview</a></p>';
        if (!empty($pg['html'])) echo '<div class="frow"><label for="p_reset">Halaman bawaan</label><select id="p_reset" name="page_reset">' . opt('0', '0', 'Tetap pakai unggahan') . opt('1', '0', 'Buang unggahan, pakai halaman bawaan') . '</select></div>';
        echo '</div>';
    } else {
        echo '<div class="fsep">Tagihan</div><div class="frow"><label for="p_alist">Address List</label><input id="p_alist" name="alist" value="' . h($ev('address-list')) . '" placeholder="opsional"></div>';
        $dd = $e ? intv($pdays[$e['name']] ?? 0) : 0;
        echo '<div class="frow"><label for="p_masa">Masa aktif</label><select id="p_masa" name="masa">' . opt('bulan', $dd ? 'hari' : 'bulan', 'Bulanan (jatuh tempo tanggal tetap)') . opt('hari', $dd ? 'hari' : 'bulan', 'Harian (dihitung per hari)') . '</select></div>';
        echo '<div class="frow" id="p_harirow"' . ($dd ? '' : ' hidden') . '><label for="p_hari">Jumlah hari</label><input id="p_hari" name="hari" type="number" min="1" max="366" value="' . ($dd ?: 30) . '" inputmode="numeric"></div>';
        echo '<div class="frow"><label for="p_harga" id="p_hargal">' . ($dd ? 'Harga per periode' : 'Harga per bulan') . '</label><input id="p_harga" name="harga" type="text" inputmode="numeric" data-money value="' . ($e && !empty($pk[$e['name']]) ? h(money($pk[$e['name']], false)) : '') . '" placeholder="100.000"></div>';
        echo "<script>(function(){var m=document.getElementById('p_masa'),r=document.getElementById('p_harirow'),l=document.getElementById('p_hargal');m.addEventListener('change',function(){var d=m.value==='hari';r.hidden=!d;l.textContent=d?'Harga per periode':'Harga per bulan'})})();</script>";
    }
    echo '<div class="btnrow formfoot"><span class="spacer"></span><a class="btn" href="' . h(url('ppp_profiles')) . '">Batal</a><button class="btn primary" name="act" value="save">' . icon('save') . 'Save</button></div></div></form>';
    echo pool_dialog(true);
    echo '<section class="card"><div class="cardhead">' . icon('info') . '<strong>Read Me</strong></div><div class="cardbody"><table class="readme"><thead><tr><th>Rule</th><th>Explanation</th></tr></thead><tbody><tr><td>Rate Limit</td><td>Batas kecepatan rx/tx (unggah/unduh pelanggan), misalnya 20M/20M.</td></tr><tr><td>Remote Address</td><td>Pilih IP pool yang ada di router, atau klik Add untuk membuat pool baru. Pelanggan mendapat IP bergantian dari pool. Untuk IP tetap, isi Remote Address di secret dengan alamat di luar rentang pool.</td></tr><tr><td>Only One</td><td>yes = satu secret hanya boleh dipakai satu perangkat.</td></tr>';
    if ($isFup) echo '<tr><td>Isolir</td><td>Pelanggan di profil ini masuk Address List. Firewall hanya mengizinkan DNS dan halaman pemberitahuan, lalu web proxy mengalihkan semua situs HTTP ke halaman pemberitahuan pembayaran.</td></tr><tr><td>Halaman isolir</td><td>Satu file .html yang berdiri sendiri (gambar ditanam di dalam file, bukan file terpisah). Satu halaman dipakai untuk semua profil isolir di router ini.</td></tr><tr><td>Situs HTTPS</td><td>Tidak bisa dialihkan, jadi hanya gagal dibuka. Ponsel biasanya tetap memunculkan halaman isolir lewat pemeriksaan koneksi otomatis.</td></tr><tr><td>Remove</td><td>Address-list, aturan firewall, dan aturan web proxy yang dibuat di sini ikut dihapus. IP pool tidak ikut dihapus; kelola di menu IP Pool. Web proxy dimatikan lagi bila panel yang menyalakannya.</td></tr>';
    else echo '<tr><td>Harga</td><td>Tagihan semua pelanggan paket ini. Ubah harga di sini, semua pelanggannya ikut. Pelanggan tertentu bisa dibebaskan dengan Kebal bayar di PPP User.</td></tr><tr><td>Masa aktif</td><td>Bulanan: jatuh tempo di tanggal yang sama tiap bulan, maju 1 bulan setiap bayar. Harian: aktif sejumlah hari per pembayaran; bila telat bayar, masa aktif dihitung ulang dari hari bayar (selama telat pelanggan diisolir). Bayar sebelum habis, sisa harinya tidak hangus.</td></tr><tr><td>Profil Isolir</td><td>Dibuat lewat tombol Add Isolir di daftar profil, lalu dipilih sebagai Isolir Profile di PPP User.' . ($e ? ' <a href="' . h(url('ppp_profiles', ['edit' => $e['.id'], 'add' => 'fup'])) . '">Jadikan profil ini profil isolir</a>' : '') . '</td></tr>';
    echo '</tbody></table></div></section></div>';
} else {
    $cnt = [];
    foreach (rq('/ppp/secret/print', ['.proplist' => 'profile']) as $s) { $k = $s['profile'] ?? ''; $cnt[$k] = ($cnt[$k] ?? 0) + 1; }
    echo '<section class="card"><div class="cardhead">' . icon('pie') . '<div class="ttl"><strong>PPP Profiles</strong><small>' . count($profiles) . ' paket &amp; profil isolir</small></div><div class="tools"><input type="search" class="filter" data-filter="#tbl" placeholder="Cari profil…" aria-label="Cari"><a class="hl icon" href="' . h(url('ppp_profiles')) . '" title="Muat ulang" aria-label="Reload Data">' . icon('reload') . '</a><a class="hl" href="' . h(url('ppp_profiles', ['add' => 'fup'])) . '">' . icon('plus') . 'Add Isolir</a><a class="hl pri" href="' . h(url('ppp_profiles', ['add' => 1])) . '">' . icon('plus') . 'Add Profile</a></div></div><div class="cardbody">';
    echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th>Name</th><th>Local Address</th><th>Remote Address</th><th>Rate Limit</th><th>Only One</th><th>Address List</th><th>Parent Queue</th><th class="r">Harga</th><th>Masa aktif</th><th class="r">Secrets</th><th>Comment</th><th class="nosort"></th></tr></thead><tbody>';
    foreach ($profiles as $p) {
        $g = function ($k) use ($p) { return (string)($p[$k] ?? ''); };
        $nm = $p['name'];
        $def = $g('default') === 'true';
        $isF = !empty($fm[$nm]);
        $plain = !($isF || $nm === $iso || $def);
        $dd = intv($pdays[$nm] ?? 0);
        echo '<tr><td class="key"><a class="namelink" href="' . h(url('ppp_profiles', ['edit' => $p['.id']])) . '">' . h($nm) . '</a>' . ($isF ? ' ' . badge('Isolir', 'bad') : ($nm === $iso ? ' ' . badge('Isolir bawaan · belum lengkap', 'warn') : '')) . '</td><td class="mono">' . h($g('local-address')) . '</td><td class="mono">' . h($g('remote-address')) . '</td><td>' . h($g('rate-limit')) . '</td><td>' . h($g('only-one')) . '</td><td>' . h($g('address-list')) . '</td><td>' . h($g('parent-queue') === 'none' ? '' : $g('parent-queue')) . '</td><td class="r" data-v="' . floatv($pk[$nm] ?? 0) . '">' . (!empty($pk[$nm]) ? money($pk[$nm]) : ($plain ? '<span class="muted">belum diisi</span>' : '')) . '</td><td>' . ($plain ? ($dd ? $dd . ' hari' : 'Bulanan') : '') . '</td><td class="r">' . ($cnt[$nm] ?? 0) . '</td><td>' . h($g('comment')) . '</td><td class="acts">' . row_menu(['<a href="' . h(url('ppp_profiles', ['edit' => $p['.id']])) . '">Edit</a>', $def ? '' : confirm_btn('Remove', 'delete', ['id' => $p['.id'], 'name' => $nm], 'Hapus profil ' . $nm . '?' . ($isF ? ' Address-list, firewall, dan aturan web proxy isolirnya ikut dihapus.' : ''), 'danger')]) . '</td></tr>';
    }
    echo '</tbody></table></div><p class="count"><span data-count="#tbl">' . count($profiles) . '</span> dari ' . count($profiles) . ' item</p></div></section>';
}
page_foot();
