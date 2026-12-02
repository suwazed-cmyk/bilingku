<?php
/** PPP User: secret PPP + data pelanggan (paket, jatuh tempo, kebal bayar, isolir). Pasangan: pages/ppp/ppp_secrets.js */
need_ros('PPP User');
$isoDef = (string)setting('isolir_profile');
$isDate = function ($d) { return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d); };
$byName = function ($rows) { $o = []; foreach ($rows as $r) $o[$r['name']] = $r; return $o; };
$t0 = date('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    $user = post('user');
    $cs = customers();
    if ($act === 'mksched') {
        if (ppp_sched_install()) flash('Scheduler ' . ppp_sched_name() . ' dibuat. Router memeriksa semua secret tiap hari pukul 00:01 dan tiap kali menyala.');
        back();
    }
    if ($act === 'runsched') {
        if (ppp_sched_run()) flash('Pemeriksaan dijalankan di router. Secret yang lewat tanggal dipindah ke Isolir Profile sekarang, koneksinya diputus 5 menit kemudian. Muat ulang daftar untuk melihat hasilnya.');
        back();
    }
    if ($act === 'save' || $act === 'reset') {
        $id = post('id'); $old = post('old'); $name = post('name');
        $c = isset($cs[$old]) && is_array($cs[$old]) ? $cs[$old] : [];
        if ($name === '') { flash('Isi Name (nama pengguna PPP).', 'err'); back(); }
        $val = strtolower(post('validity'));
        if ($val === '' || $val === '0') $isoOff = '';
        elseif (preg_match('/^\d+$/', $val)) $isoOff = (string)intv($val);
        elseif (preg_match('/^(\d+[wd])+$/', $val)) $isoOff = (string)ival_days($val);
        else { flash('Validity ditulis dalam hari, misalnya 3 atau 3d (1w = 7 hari). Kosongkan bila secret tidak perlu di-disable.', 'err'); back(); }
        // Kebal bayar: harga paket tetap tercatat, tetapi tanpa tagihan, tanpa jatuh tempo, tidak pernah diisolir
        $kebal = post('kebal') === '1';
        $wasKebal = $old !== '' && !is_billed($c);
        $start = $isDate(post('start')) ? post('start') : $t0;
        $due = $isDate(post('due')) ? post('due') : '';
        if ($act === 'reset') { $start = $t0; $due = $kebal ? '' : due_from(post('profile'), $start); }
        elseif (!$kebal && ($due === '' || ($wasKebal && $due < $t0))) $due = due_from(post('profile'), $wasKebal ? $t0 : $start);
        if ($kebal) $due = (string)($c['due'] ?? '');
        $profs = $byName(rq('/ppp/profile/print', ['.proplist' => 'name,local-address,remote-address']));
        $noip = function ($prof) use ($profs) {
            $m = [];
            foreach ([['remote', 'Remote Address'], ['local', 'Local Address']] as [$f, $l]) if (post($f) === '' && empty($profs[$prof][$f . '-address'])) $m[] = $l;
            return $m;
        };
        if ($act === 'save' && ($miss = $noip(post('profile')))) {
            flash(implode(' dan ', $miss) . ' belum ada: profil ' . post('profile') . ' tidak punya ' . (in_array('Remote Address', $miss, true) ? 'IP pool' : 'Local Address') . ' dan di secret juga kosong. Isi di secret ini, atau lengkapi profilnya di PPP Profiles.', 'err');
            back();
        }
        if (post('profile') === '') { flash('Pilih Main Profile (paket) pelanggan.', 'err'); back(); }
        $fupName = post('fup');
        if ($fupName !== '' && $fupName === post('profile')) { flash('Isolir Profile tidak boleh sama dengan Main Profile. Pilih profil isolir, misalnya ' . $isoDef . '.', 'err'); back(); }
        if ($fupName !== '' && $fupName !== post('profile') && isset($profs[$fupName]) && ($miss = $noip($fupName))) flash('Perhatian: Isolir Profile ' . $fupName . ' tidak punya ' . implode(' dan ', $miss) . '. Setelah diisolir, ' . $name . ' tidak akan bisa tersambung sampai profil itu dilengkapi.', 'warn');
        $p = ['name' => $name, 'service' => post('service', 'pppoe'), 'comment' => post('comment')];
        if ($id === '') $p['profile'] = post('profile');
        $pw = isset($_POST['password']) && !is_array($_POST['password']) ? (string)$_POST['password'] : '';
        if ($id === '' || $pw !== '') $p['password'] = $pw;
        $unset = [];
        foreach ([['local-address', 'local'], ['remote-address', 'remote']] as [$k, $f]) { if (post($f) !== '') $p[$k] = post($f); elseif ($id !== '') $unset[] = $k; }
        $ok = $id !== '' ? rdo('/ppp/secret/set', ['.id' => $id] + $p) : rdo('/ppp/secret/add', $p);
        if (!$ok) back();
        foreach ($unset as $k) rdo('/ppp/secret/unset', ['.id' => $id, 'value-name' => $k], true);
        $jt = $due !== '' && $due === (string)($c['due'] ?? '') && !empty($c['jt']) ? intv($c['jt']) : intv(substr($due, 8, 2));
        $harga = floatv(packages()[post('profile')] ?? 0);
        $fup = post('fup') === $isoDef ? '' : post('fup');
        $c = ['nama' => trim(post('nama')) !== '' ? trim(post('nama')) : $name, 'hp' => post('hp'), 'alamat' => post('alamat'), 'tarif' => $harga, 'cmt' => post('comment'), 'tagih' => $kebal ? 0 : 1, 'paket' => post('profile'), 'fup' => $fup, 'validity' => '', 'gracep' => '0', 'isooff' => $isoOff, 'after' => 'dis', 'start' => $start, 'due' => $due, 'jt' => $jt, 'joined' => !empty($c['joined']) ? $c['joined'] : ($isDate(post('joined')) ? post('joined') : $t0)] + $c;
        if ($old !== '' && $old !== $name) {
            unset($cs[$old]);
            $pays = payments();
            foreach ($pays as $k => $x) if (($x['user'] ?? '') === $old) $pays[$k]['user'] = $name;
            db_save(rkey('payments'), $pays);
        }
        $cs[$name] = $c;
        customers_save($cs);
        if ($old === '') tg_notify('ppp_new', array_merge(['Pelanggan PPPoE baru', 'Nama: ' . $c['nama'] . ' (' . $name . ')', 'Paket: ' . post('profile') . ($harga > 0 ? ' · ' . money($harga) . ' / ' . per_unit($c) : ''), $kebal ? 'Kebal bayar' : 'Jatuh tempo: ' . tgl($due)], ($c['hp'] ?? '') !== '' ? ['WhatsApp: ' . $c['hp']] : []));
        if ($old !== '' && $old !== $name) ppp_sync($old);
        ppp_sync($name, null, false, $act === 'reset');
        if (!$kebal && $fup === '') {
            $ir = ppp_isolir_ready(true);
            if ($ir === 'installed') flash('Profil ' . $isoDef . ' dipasang lengkap di router: address-list isolir, firewall, dan web proxy ke halaman pemberitahuan.');
            elseif ($ir === 'partial') flash('Profil ' . $isoDef . ' belum terpasang lengkap (firewall / web proxy). Buka PPP Profiles, edit profil ' . $isoDef . ' lalu Save supaya aturan isolirnya dipasang ulang.', 'warn');
        }
        if (ppp_sched_ok(true) === false && ppp_sched_install()) flash('Scheduler ' . ppp_sched_name() . ' belum ada di router ini, jadi dibuat otomatis.');
        flash(($act === 'reset' ? 'Start Date ' . $name . ' diatur ulang ke hari ini.' : 'Secret ' . $name . ' disimpan.') . ($kebal ? ' Kebal bayar: tanpa tagihan dan tidak diisolir.' : ' Jatuh Tempo ' . tgl($due) . '.'));
        if (!$kebal && $harga <= 0) flash('Harga paket ' . post('profile') . ' belum diisi, jadi tagihannya Rp 0. Isi harganya di PPP Profiles.', 'warn');
        $row = rq('/ppp/secret/print', ['?name' => $name, '.proplist' => '.id']);
        redirect('ppp_secrets', $row ? ['edit' => $row[0]['.id']] : []);
    }
    if ($act === 'bulk_delete') {
        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('strval', $_POST['ids']) : [];
        $names = [];
        foreach (rq('/ppp/secret/print', ['.proplist' => '.id,name']) as $x) if (in_array($x['.id'], $ids, true)) $names[$x['.id']] = $x['name'];
        $n = 0;
        foreach ($names as $id => $u) {
            if (!rdo('/ppp/secret/remove', ['.id' => $id], true)) continue;
            ppp_kick($u);
            unset($cs[$u]);
            $n++;
        }
        customers_save($cs);
        foreach ($names as $u) ppp_sync($u);
        flash($n . ' secret dihapus. Riwayat pembayarannya tetap tersimpan.');
        redirect('ppp_secrets');
    }
    if ($act === 'delete') {
        if (rdo('/ppp/secret/remove', ['.id' => post('id')])) {
            ppp_kick($user);
            unset($cs[$user]);
            customers_save($cs);
            ppp_sync($user);
            flash('Secret ' . $user . ' dihapus. Riwayat pembayarannya tetap tersimpan.');
        }
        redirect('ppp_secrets');
    } elseif ($act === 'toggle') {
        $dis = post('to') === 'disable';
        if (rdo('/ppp/secret/' . ($dis ? 'disable' : 'enable'), ['.id' => post('id')])) {
            if ($dis) ppp_kick($user);
            if (isset($cs[$user])) { $cs[$user]['expired'] = 0; customers_save($cs); }
            flash('Secret ' . $user . ($dis ? ' dinonaktifkan.' : ' diaktifkan.'));
        }
    } elseif ($act === 'isolir' || $act === 'buka') {
        $c = isset($cs[$user]) && is_array($cs[$user]) ? $cs[$user] : [];
        if ($act === 'isolir') $c['manual_iso'] = 1; else unset($c['manual_iso']);
        $cs[$user] = $c;
        customers_save($cs);
        if (ppp_sync($user)) {
            if ($act === 'isolir' || !is_late($c)) tg_notify('iso_manual', [$act === 'isolir' ? 'Pelanggan diisolir manual' : 'Pelanggan dikembalikan dari isolir', 'Pelanggan: ' . (($c['nama'] ?? '') !== '' ? $c['nama'] : $user) . ' (' . $user . ')', $act === 'isolir' ? 'Profil: ' . ppp_fup($c) : 'Paket: ' . (($c['paket'] ?? '') !== '' ? $c['paket'] : '-')]);
            if ($act === 'isolir') flash($user . ' dipindahkan ke profil ' . ppp_fup($c) . ' dan koneksinya diputuskan.');
            elseif (is_late($c)) flash($user . ' masih lewat Jatuh Tempo. Terima pembayarannya untuk mengembalikan ke Main Profile.', 'warn');
            else flash($user . ' dikembalikan ke Main Profile.');
        }
    } elseif ($act === 'kick') {
        ppp_kick($user);
        flash('Koneksi ' . $user . ' diputuskan.');
    }
    back();
}

$secrets = rq('/ppp/secret/print');
$cs = customers();
$pk = packages();
$pdays = pkg_days_all();
$editId = get('edit');
$form = get('add') !== '';
$e = null;
foreach ($secrets as $s) if ($editId !== '' && $s['.id'] === $editId) { $e = $s; $form = true; }
if ($form) {
    $profiles = rq('/ppp/profile/print', ['.proplist' => 'name,local-address,remote-address,address-list']);
    $c = ($e && isset($cs[$e['name']]) && is_array($cs[$e['name']]) ? $cs[$e['name']] : []) + ['nama' => '', 'hp' => '', 'alamat' => '', 'tarif' => '', 'due' => '', 'gracep' => '0', 'start' => $t0, 'fup' => ''];
    $cur = !empty($c['paket']) ? $c['paket'] : ($e['profile'] ?? '');
    $kebal = (bool)$e && !is_billed($c);
    if ($c['due'] === '' || $kebal) $c['due'] = due_from($cur, $kebal ? $t0 : $c['start']);
    $fup = $c['fup'] !== '' ? $c['fup'] : $isoDef;
    $names = array_column($profiles, 'name');
    $isoMissing = $isoDef !== '' && !in_array($isoDef, $names, true);
    if ($isoMissing) $names[] = $isoDef;
    $fmeta = fup_meta();
    foreach ($profiles as $x) if (strpos(strtolower((string)($x['address-list'] ?? '')), 'isolir') !== false && empty($fmeta[$x['name']])) $fmeta[$x['name']] = ['list' => $x['address-list'], 'own' => 1];
    $plabel = function ($n) use ($isoDef, $isoMissing) { return $n === $isoDef && $isoMissing ? $n . ' (bawaan, dibuat otomatis saat Save)' : $n . ($n === $isoDef ? ' (bawaan)' : ''); };
    $ev = function ($k, $d = '') use ($e) { return $e && isset($e[$k]) ? (string)$e[$k] : $d; };
    page_head('PPP User', '', ['PPP User', url('ppp_secrets')]);
    echo '<div class="split"><form method="post" class="card" id="secretform">' . csrf_field() . '<input type="hidden" name="id" value="' . h($ev('.id')) . '"><input type="hidden" name="old" value="' . h($ev('name')) . '"><input type="hidden" name="user" value="' . h($ev('name')) . '">';
    echo '<div class="cardhead">' . icon('user') . '<strong>' . ($e ? 'Edit' : 'Add') . ' PPP User</strong><span class="spacer"></span>' . ($e ? '<a class="hl" href="' . h(url('ppp_user', ['user' => $e['name']])) . '">' . icon('eye') . 'Detail</a>' . ($kebal ? '' : '<a class="hl" href="' . h(url('ppp_pay', ['user' => $e['name']])) . '">' . icon('money') . 'Bayar</a>') : '') . '<a class="x" href="' . h(url('ppp_secrets')) . '" title="Tutup" aria-label="Tutup">&times;</a></div>';
    echo '<div class="cardbody"><p class="msg err" id="ipwarn" hidden></p><div class="fsep first">Data pelanggan</div>';
    echo '<div class="frow"><label for="f_nama">Nama pelanggan</label><input id="f_nama" name="nama" value="' . h($c['nama']) . '" placeholder="Kosong = memakai PPP Name"></div>';
    echo '<div class="frow"><label for="f_hp">Nomor WhatsApp</label><input id="f_hp" name="hp" value="' . h($c['hp']) . '" inputmode="tel" placeholder="0812…"></div>';
    echo '<div class="frow"><label for="f_alamat">Alamat</label><input id="f_alamat" name="alamat" value="' . h($c['alamat']) . '"></div>';
    if ($e) {
        $jd = array_key_exists('joined', $c) ? $c['joined'] : ppp_joined($c, $e['name']);
        echo '<div class="frow"><label for="f_joined">Tanggal Daftar</label><input id="f_joined" value="' . h(tgl($jd)) . '" disabled title="Terisi otomatis saat pelanggan pertama kali dibuat"><input type="hidden" name="joined" value="' . h($jd) . '"></div>';
    }
    echo '<div class="frow"><label for="f_kebal">Kebal bayar</label><label class="chk"><input type="checkbox" id="f_kebal" name="kebal" value="1"' . ($kebal ? ' checked' : '') . '> Tidak perlu bayar, internet tetap jalan</label></div>';
    echo '<div class="frow duerow"><label for="f_start">Start Date</label><div class="join"><input id="f_start" name="start" type="date" value="' . h($c['start']) . '">' . ($e ? '<button type="button" class="btn" data-today="#f_start" data-recalc="#f_due" data-months="1" title="Start Date = hari ini, Jatuh Tempo dihitung ulang sesuai masa aktif paket">' . icon('reload') . 'Reset</button>' : '') . '</div></div>';
    echo '<div class="frow duerow"><label for="f_due_btn">Jatuh Tempo</label><div class="dpk" data-follow="#f_start" data-nonone="1" data-days="' . intv($pdays[$cur] ?? 0) . '" data-fresh="' . ($e && !$kebal ? '0' : '1') . '"><button type="button" class="dpk-btn" id="f_due_btn" aria-haspopup="dialog">' . icon('cal') . '<span></span></button><input type="hidden" name="due" id="f_due" value="' . h($c['due']) . '"></div></div>';
    echo '<div class="fsep">Akun PPP</div><div class="frow"><label for="f_svc">Services</label><select id="f_svc" name="service">' . implode('', array_map(function ($x) use ($ev) { return opt($x, $ev('service', 'pppoe')); }, ['any', 'pppoe', 'l2tp', 'pptp', 'sstp', 'ovpn'])) . '</select></div>';
    echo '<div class="frow"><label for="f_name">PPP Name</label><input id="f_name" name="name" value="' . h($ev('name')) . '" required autocomplete="off"></div>';
    echo '<div class="frow"><label for="f_pass">Password</label><div class="join"><input id="f_pass" name="password" type="password" value="' . h($ev('password')) . '" autocomplete="new-password" ' . ($e ? '' : 'required') . '><button type="button" class="btn eye" data-eye="#f_pass" title="Lihat kata sandi" aria-label="Lihat kata sandi">' . icon('eye') . '</button><button type="button" class="btn" id="f_gen" title="Buat kata sandi acak" aria-label="Buat kata sandi acak">' . icon('reload') . '</button></div></div>';
    $po = '<div class="frow"><label for="paket">Main Profile</label><select name="profile" id="paket" required>' . (!$e ? '<option value="" disabled' . ($cur === '' ? ' selected' : '') . '>Pilih paket…</option>' : '');
    foreach ($profiles as $p) {
        if ($p['name'] !== $cur && (!empty($fmeta[$p['name']]) || $p['name'] === $isoDef || $p['name'] === 'default-encryption')) continue;
        $po .= '<option value="' . h($p['name']) . '" data-harga="' . h($pk[$p['name']] ?? '') . '" data-hari="' . intv($pdays[$p['name']] ?? 0) . '"' . (!empty($p['remote-address']) ? ' data-remote="1"' : '') . (!empty($p['local-address']) ? ' data-local="1"' : '') . ($p['name'] === $cur ? ' selected' : '') . '>' . h($p['name']) . '</option>';
    }
    echo $po . '</select></div>';
    echo '<div class="frow"><label>Harga paket</label><div id="f_harga" class="muted" data-cur="' . h(setting('currency')) . '"></div></div>';
    echo '<div class="frow isorow"><label for="f_fup">Isolir Profile</label><select id="f_fup" name="fup">' . implode('', array_map(function ($n) use ($fup, $plabel) { return opt($n, $fup, $plabel($n)); }, array_filter($names, function ($n) use ($fmeta, $isoDef, $fup) { return !empty($fmeta[$n]) || $n === $isoDef || $n === $fup; }))) . '</select></div>';
    echo '<div class="frow isorow"><label for="f_val">Validity</label><input id="f_val" name="validity" value="' . h($c['isooff'] ?? '') . '" pattern="0|\d+|(\d+[wdWD])+" placeholder="Jumlah hari di isolir, mis. 3" inputmode="numeric"></div>';
    echo '<div class="frow"><label for="f_local">Local Address</label><input id="f_local" name="local" value="' . h($ev('local-address')) . '" placeholder="Ikut profil"></div>';
    echo '<div class="frow"><label for="f_remote">Remote Address</label><input id="f_remote" name="remote" value="' . h($ev('remote-address')) . '" placeholder="Ikut profil"></div>';
    echo '<div class="frow"><label for="f_cmt">Comment</label><input id="f_cmt" name="comment" value="' . h(array_key_exists('cmt', $c) ? $c['cmt'] : ppp_cmt_strip($ev('comment'))) . '" placeholder="Kosong = memakai PPP Name"></div>';
    echo '<p class="flowsum" id="flowsum"></p>';
    echo '<div class="btnrow formfoot">' . ($e ? '<button class="btn bad" name="act" value="delete" formnovalidate data-confirm="Hapus secret ' . h($e['name']) . ' dari router?">' . icon('trash') . 'Remove</button>' : '') . '<span class="spacer"></span><a class="btn" href="' . h(url('ppp_secrets')) . '">Batal</a><button class="btn primary" id="f_save" name="act" value="save" data-ok="Ya, simpan" data-confirm="' . ($e ? 'Simpan perubahan ' . h($e['name']) . '?' : 'Simpan pelanggan baru?') . '">' . icon('save') . 'Save</button></div></div>';
    echo <<<'JS0'
<script>(function(){var f=document.currentScript.parentNode,NL=String.fromCharCode(10);f.addEventListener('submit',function(e){var b=e.submitter;if(!b||b.value!=='save')return;var o=f.querySelector('#paket'),k=f.querySelector('#f_kebal');o=o&&o.options[o.selectedIndex];if(!b.dataset.base)b.dataset.base=b.dataset.confirm||'';var v=o?parseFloat(o.dataset.harga||'0')||0:0;if(o&&o.value&&!v&&!(k&&k.checked)){b.dataset.confirm='Harga paket '+o.value+' belum diisi'+NL+'Tagihan pelanggan ini Rp 0 sampai harga paketnya diisi di PPP Profiles. Tetap simpan?'}else{b.dataset.confirm=b.dataset.base}},true)})();</script>
JS0;
    echo <<<'JS1'
<script>(function(){var out=document.getElementById('flowsum');var due=document.getElementById('f_due'),pen=document.getElementById('f_fup'),val=document.getElementById('f_val'),main=document.getElementById('paket');var days=function(v){v=(v||'').trim().toLowerCase();if(/^\d+$/.test(v))return +v;var t=0,ok=false;v.replace(/(\d+)([wd])/g,function(_,n,u){ok=true;t+=+n*(u==='w'?7:1)});return ok?t:0};var b=function(t){var x=document.createElement('b');x.textContent=t;return x.outerHTML};var keb=document.getElementById('f_kebal'),hg=document.getElementById('f_harga'),dpk=document.querySelector('#secretform .dpk');var fmt=function(v){return (hg.dataset.cur||'Rp')+' '+String(Math.round(v)).replace(/\B(?=(\d{3})+(?!\d))/g,'.')};var draw=function(){var n=days(val.value);var o=main.options[main.selectedIndex];var hari=o?parseInt(o.dataset.hari||'0',10)||0:0;var hv=o?parseFloat(o.dataset.harga||'0')||0:0;if(dpk&&String(hari)!==dpk.dataset.days){dpk.dataset.days=hari;dpk.dispatchEvent(new Event('recalc'))}if(hg)hg.innerHTML=!o||!o.value?'Pilih paket dulu':hv?b(fmt(hv))+' / '+(hari?hari+' hari':'bulan'):'Belum diisi di PPP Profiles (Rp 0)';var none=keb&&keb.checked;document.querySelectorAll('#secretform .duerow').forEach(function(r){r.hidden=none});document.querySelectorAll('#secretform .isorow').forEach(function(r){r.hidden=none});if(!out)return;if(none){out.innerHTML=b('Kebal bayar')+': harga paket tetap tercatat, tetapi tanpa tagihan; pelanggan tidak pernah diisolir maupun di-disable.';return}var s='Lewat jatuh tempo → pindah ke '+b(pen.value)+' (internet berhenti, halaman pemberitahuan)';s+=n?' selama '+n+' hari → lalu '+b('secret di-disable'):' sampai membayar';out.innerHTML=s+'. Setelah bayar → kembali ke '+b(main.value||'Main Profile')+'.'};var gen=document.getElementById('f_gen'),pw=document.getElementById('f_pass');if(gen&&pw)gen.addEventListener('click',function(){var cs='abcdefghjkmnpqrstuvwxyz23456789',a=new Uint32Array(8),s='';(window.crypto||window.msCrypto).getRandomValues(a);for(var i=0;i<a.length;i++)s+=cs[a[i]%cs.length];pw.value=s;pw.type='text'});[due,pen,val,main,keb].forEach(function(el){if(el){el.addEventListener('change',draw);el.addEventListener('input',draw)}});setInterval(function(){if(due&&due.value!==due._v){due._v=due.value;draw()}},400);draw()})();</script>
JS1;
    echo '</form>';
    echo '<section class="card"><div class="cardhead">' . icon('info') . '<strong>Read Me</strong></div><div class="cardbody"><table class="readme"><thead><tr><th>Rule</th><th>Explanation</th></tr></thead><tbody>';
    echo '<tr><td>Main Profile</td><td>Paket pelanggan selama belum melewati jatuh tempo. Profil isolir tidak ditampilkan di sini.</td></tr><tr><td>Harga paket</td><td>Tagihan pelanggan selalu ikut harga Main Profile di PPP Profiles. Harga paket diubah, semua pelanggannya ikut.</td></tr><tr><td>Kebal bayar</td><td>Pelanggan tidak perlu membayar: harga paket tetap tercatat, tetapi tanpa jatuh tempo, tidak pernah diisolir maupun di-disable. Bila dimatikan lagi, Jatuh Tempo mulai dari hari itu.</td></tr><tr><td>Start Date</td><td>Tanggal mulai berlangganan.</td></tr><tr><td>Jatuh Tempo</td><td>Batas waktu pembayaran, terisi otomatis dari Start Date sesuai masa aktif paket: bulanan = 1 bulan setelahnya (bisa diubah lewat kalender, misalnya ingin membayar tiap tanggal 1), harian = hari terakhir masa aktif. Maju satu periode setiap pembayaran diterima.</td></tr>';
    echo '<tr><td>Isolir Profile</td><td>Profil yang diterapkan setelah melewati jatuh tempo: internet berhenti dan pelanggan diarahkan ke halaman pemberitahuan pembayaran. Bawaan: ' . h($isoDef) . '. Jika belum tersedia di router, panel membuatnya otomatis saat Save, lengkap dengan Address List isolir, firewall, dan web proxy.</td></tr><tr><td>Validity</td><td>Jangka waktu yang diberikan kepada pelanggan (secret) di isolir sebelum status layanan dinonaktifkan (di-disable). Kosong = tetap di isolir sampai membayar.</td></tr><tr><td>Setelah bayar</td><td>Pelanggan otomatis kembali ke Main Profile, secret aktif lagi, dan Jatuh Tempo maju satu periode (paket harian yang telat: dihitung dari hari bayar).</td></tr><tr><td>Reset</td><td>Hanya saat Edit. Tombol di kolom Start Date: Start Date diisi hari ini dan Jatuh Tempo dihitung ulang sesuai masa aktif paket. Berlaku setelah Save.</td></tr>';
    echo '</tbody></table><p class="hint">Format Validity: jumlah hari, boleh angka saja atau dengan satuan d (hari) / w (minggu). Contoh: 3 atau 3d = 3 hari, 1w = 7 hari, 1w3d = 10 hari.<br>Satu scheduler di router (' . h(ppp_sched_name()) . ') memeriksa semua secret tiap hari: yang lewat jatuh tempo dipindah ke Isolir Profile dan comment-nya jadi "expired"; bila Validity habis, secret di-disable. Koneksinya diputus 5 menit kemudian supaya profil baru berlaku.</p></div></section></div>';
    page_foot();
    return;
}

$online = [];
foreach (rq('/ppp/active/print', ['.proplist' => 'name,address,caller-id']) as $a) $online[$a['name']] = $a;
$f = in_array(get('f'), ['online', 'offline', 'disabled', 'late', 'soon', 'iso'], true) ? get('f') : '';
$cnt = ['' => 0, 'online' => 0, 'offline' => 0, 'disabled' => 0, 'late' => 0, 'soon' => 0, 'iso' => 0];
$rows = [];
foreach ($secrets as $s) {
    $n = $s['name'];
    $c = isset($cs[$n]) && is_array($cs[$n]) ? $cs[$n] : [];
    $st = bill_state($c);
    $fup = ppp_fup($c);
    $paket = (string)($c['paket'] ?? '');
    $isIso = $fup !== '' && ($s['profile'] ?? '') === $fup && $fup !== $paket && ($paket !== '' || $fup === $isoDef);
    $off = ($s['disabled'] ?? '') === 'true';
    $on = isset($online[$n]);
    $tags = ['' => true, 'online' => $on, 'offline' => !$on && !$off, 'disabled' => $off, 'late' => $st[0] === 'late', 'soon' => $st[0] === 'soon' || $st[0] === 'grace', 'iso' => $isIso];
    foreach ($tags as $k => $v) if ($v) $cnt[$k]++;
    if ($tags[$f]) $rows[] = [$s, $c, $st, $isIso, $on, $off];
}
page_head('PPP User');
$sched = ppp_sched_ok() ? ppp_sched_state() : ['ok' => false];
$tiles = [['', 'Total User', 'user', 'blue'], ['online', 'Online', 'link', 'green'], ['offline', 'Offline', 'wifi', 'gray'], ['late', 'Menunggak', 'money', 'red']];
echo '<div class="stats">';
foreach ($tiles as [$k, $label, $ic, $col]) echo '<a class="stat ' . $col . ($k === $f ? ' on' : '') . '" href="' . h(url('ppp_secrets', $k === '' ? [] : ['f' => $k])) . '"><span class="si">' . icon($ic) . '</span><div><small>' . h($label) . '</small><b>' . number_format($cnt[$k], 0, ',', '.') . '</b></div></a>';
echo '</div>';
echo '<section class="card"><div class="cardhead">' . icon('user') . '<div class="ttl"><strong>Pelanggan PPP</strong><small>' . $cnt[''] . ' secret · ' . $cnt['online'] . ' online</small></div><div class="tools"><button type="button" class="btn small bad" id="ps-bulk">Remove 0</button><a class="hl icon" href="' . h(url('ppp_secrets', $f === '' ? [] : ['f' => $f])) . '" title="Muat ulang" aria-label="Reload Data">' . icon('reload') . '</a><a class="hl" href="' . h(url('ppp_payment')) . '">' . icon('money') . 'Pembayaran</a><a class="hl pri" href="' . h(url('ppp_secrets', ['add' => 1])) . '">' . icon('plus') . 'Add User</a></div></div>';
echo '<div class="cardbody"><div class="hsfilter">' . ($rows ? '<input type="search" class="filter" placeholder="Cari user, nama, profile…" data-filter="#tbl" aria-label="Search">' : '') . '<select aria-label="Saring status" onchange="location.href=this.value"' . ($f !== '' ? ' class="active"' : '') . '>';
foreach (['' => 'Semua status', 'online' => 'Online', 'offline' => 'Offline', 'disabled' => 'Disabled', 'late' => 'Menunggak', 'soon' => 'Segera jatuh tempo', 'iso' => 'Diisolir'] as $k => $v) echo '<option value="' . h(url('ppp_secrets', $k === '' ? [] : ['f' => $k])) . '"' . ($k === $f ? ' selected' : '') . '>' . h($v) . ' (' . $cnt[$k] . ')</option>';
echo '</select>' . ($f !== '' ? '<a class="btn small ghost" href="' . h(url('ppp_secrets')) . '">Clear Filter</a>' : '') . '</div>';
if (!$rows) echo '<div class="empty"><p class="emptytitle">' . ($secrets ? 'Tidak ada secret di saringan ini.' : 'Belum ada PPP user di router ini.') . '</p></div>';
else {
    echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th class="chk nosort"><input type="checkbox" data-checkall aria-label="Pilih semua"></th><th class="dotc nosort"></th><th>User</th><th>Profile</th><th>Remote Address</th><th>Last Logged Out</th><th>Jatuh Tempo</th><th class="r">Harga</th><th>Status</th><th class="nosort"></th></tr></thead><tbody>';
    foreach ($rows as [$s, $c, $st, $isIso, $on, $off]) {
        $n = $s['name'];
        $wa = $st[0] !== 'none' && $st[0] !== 'ok' ? wa_link($c, tarif($c) * months_owed($c)) : '';
        $llo = (string)($s['last-logged-out'] ?? '');
        if (strpos($llo, '1970') !== false) $llo = '';
        $edit = url('ppp_secrets', ['edit' => $s['.id']]);
        $stl = $off ? 'Disabled' : ($on ? 'Online' : 'Offline');
        $cn = (string)($c['nama'] ?? '');
        echo '<tr' . ($off ? ' class="off"' : '') . '><td class="chk"><input type="checkbox" name="ids[]" value="' . h($s['.id']) . '" aria-label="Pilih ' . h($n) . '"></td><td class="dotc"><span class="dot' . ($off ? '' : ($on ? ' up' : ' down')) . '" title="' . $stl . '" aria-label="' . $stl . '" role="img"></span></td>';
        echo '<td class="key"><a class="namelink" href="' . h(url('ppp_user', ['user' => $n])) . '" title="PPP: ' . h($n) . '">' . h($cn !== '' ? $cn : $n) . '</a>' . ($cn !== '' && $cn !== $n ? '<small class="sub">' . h($n) . '</small>' : '') . ($isIso ? ' ' . badge('Isolir', 'bad') : '') . '</td>';
        $status = $st[0] === 'none' ? (!empty($c['paket']) ? badge('Kebal bayar', 'ok') : '<span class="muted">Belum diatur</span>') : (in_array($st[0], ['late', 'grace'], true) ? badge('Belum bayar', 'bad') : ($st[0] === 'soon' ? badge($st[1], 'warn') : badge('Lunas', 'ok')));
        echo '<td>' . h($s['profile'] ?? '') . '</td><td class="mono">' . h($on ? ($online[$n]['address'] ?? '') : ($s['remote-address'] ?? '')) . '</td><td>' . h(ros_dt($llo)) . '</td><td data-v="' . h($c['due'] ?? '') . '">' . (is_billed($c) ? h(tgl($c['due'])) : '') . '</td><td class="r" data-v="' . tarif($c) . '">' . (!empty($c['paket']) ? (tarif($c) ? money(tarif($c)) . ' <span class="muted">/ ' . h(per_unit($c)) . '</span>' : '<span class="muted">belum diisi</span>') : '-') . '</td><td>' . $status . '</td>';
        echo '<td class="acts">' . row_menu(['<a href="' . h($edit) . '">Edit</a>', is_billed($c) ? '<a href="' . h(url('ppp_pay', ['user' => $n])) . '">Bayar</a>' : '', confirm_btn($off ? 'Enable' : 'Disable', 'toggle', ['id' => $s['.id'], 'user' => $n, 'to' => $off ? 'enable' : 'disable'], $off ? '' : 'Nonaktifkan secret ' . $n . '?', ''), is_billed($c) ? '<a target="_blank" href="' . h(url('invoice_print', ['user' => $n])) . '">Print Invoice</a>' : '', $wa ? '<a target="_blank" rel="noopener" href="' . h($wa) . '">Send WhatsApp</a>' : '', $on ? confirm_btn('Remove Active', 'kick', ['user' => $n], '', '') : '', !empty($c['manual_iso']) ? confirm_btn('Restore Main Profile', 'buka', ['user' => $n], '', '') : (!$isIso ? confirm_btn('Move to Isolir', 'isolir', ['user' => $n], 'Pindahkan ' . $n . ' ke profil ' . ppp_fup($c) . ' dan putuskan koneksinya?', '') : ''), confirm_btn('Remove', 'delete', ['id' => $s['.id'], 'user' => $n], 'Hapus secret ' . $n . ' dari router?', 'danger')]) . '</td></tr>';
    }
    echo '</tbody></table></div><p class="count"><span data-count="#tbl">' . count($rows) . '</span> dari ' . count($rows) . ' item</p>';
}
if (!empty($sched['ok'])) echo '<form method="post" class="count schedrow">' . csrf_field() . '<span>' . badge('Scheduler aktif', 'ok') . ' ' . h(ppp_sched_name()) . ' jalan tiap hari pukul 00:01' . (!empty($sched['daily']['next-run']) ? ', berikutnya ' . h(ros_dt($sched['daily']['next-run'])) : '') . '. Sudah jalan ' . intv($sched['daily']['run-count'] ?? 0) . ' kali.</span><button class="linkbtn" name="act" value="runsched" data-confirm="Jalankan pemeriksaan sekarang? Secret yang lewat tanggal langsung dipindah ke Isolir Profile.">Run Now</button></form>';
echo '</div></section><form method="post" id="ps-form" hidden data-confirm="">' . csrf_field() . '<input type="hidden" name="act" value="bulk_delete"></form>';
echo <<<'JS2'
<script>(function(){var t=document.getElementById('tbl'),b=document.getElementById('ps-bulk'),f=document.getElementById('ps-form');if(!t||!b){if(b)b.remove();return}var picked=function(){return Array.prototype.filter.call(t.querySelectorAll('tbody input[name="ids[]"]'),function(c){return c.checked&&c.closest('tr').style.display!=='none'})};var u=function(){setTimeout(function(){var n=picked().length;b.classList.toggle('on',n>0);b.textContent='Remove '+n},0)};t.addEventListener('change',u);t.addEventListener('click',u);b.addEventListener('click',function(){var p=picked();if(!p.length)return;f.querySelectorAll('input[name="ids[]"]').forEach(function(x){x.remove()});p.forEach(function(c){var i=document.createElement('input');i.type='hidden';i.name='ids[]';i.value=c.value;f.appendChild(i)});f.setAttribute('data-confirm','Hapus '+p.length+' secret dari router?'+String.fromCharCode(10)+'Koneksinya diputus dan data pelanggannya dihapus. Riwayat pembayaran tetap tersimpan.');if(f.requestSubmit)f.requestSubmit();else f.submit()})})();</script>
JS2;
page_foot();
