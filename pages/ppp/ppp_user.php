<?php
/** User Detail: semua data satu pelanggan PPP dalam satu halaman (?p=ppp_user&user=NAMA-PPP). Pasangan: pages/ppp/ppp_user.js */
need_ros('User Detail');
$user = get('user');
$s = null;
foreach (rq('/ppp/secret/print') as $x) if (($x['name'] ?? '') === $user) { $s = $x; break; }
$sg = function ($k) use (&$s) { return $s ? (string)($s[$k] ?? '') : ''; };
$cs = customers();
$c = isset($cs[$user]) && is_array($cs[$user]) ? $cs[$user] : [];
$pays = array_values(array_filter(payments(), function ($p) use ($user) { return is_array($p) && ($p['user'] ?? '') === $user; }));
usort($pays, function ($a, $b) { return strcmp((string)($b['paid_at'] ?? ''), (string)($a['paid_at'] ?? '')); });
if ($user === '' || (!$s && !$c && !$pays)) {
    page_head('User Detail', '', ['PPP User', url('ppp_secrets')]);
    echo '<div class="empty"><p class="emptytitle">Pelanggan tidak ditemukan.</p><p><a class="btn" href="' . h(url('ppp_secrets')) . '">Back to PPP User</a></p></div>';
    page_foot();
    return;
}
$act = null;
foreach (rq('/ppp/active/print', ['.proplist' => 'name,service,caller-id,address,uptime']) as $a) if (($a['name'] ?? '') === $user) { $act = $a; break; }
$on = (bool)$act;
$off = $s && $sg('disabled') === 'true';
$st = bill_state($c);
$nama = ($c['nama'] ?? '') !== '' ? $c['nama'] : $user;
$stLabel = !$s ? 'Tidak ada di router' : ($off ? 'Disabled' : ($on ? 'Online' : 'Offline'));
$stCls = !$s || $off ? '' : ($on ? ' up' : ' down');
$llo = $sg('last-logged-out');
if (strpos($llo, '1970') !== false) $llo = '';
$fup = ppp_fup($c);
$paket = !empty($c['paket']) ? $c['paket'] : $sg('profile');
$edit = $s ? url('ppp_secrets', ['edit' => $s['.id']]) : '';
$bill = $st[0] === 'none' ? (!empty($c['paket']) ? badge('Kebal bayar', 'ok') : badge('Tanpa tagihan', 'warn')) : (in_array($st[0], ['late', 'grace'], true) ? badge('Belum bayar', 'bad') : badge('Lunas', 'ok'));
$out = '';
$row = function ($label, $html) use (&$out) {
    if ($html === '' || $html === null) $html = '<span class="muted">-</span>';
    $out .= '<div class="frow"><label>' . h($label) . '</label><div>' . $html . '</div></div>';
};
$txt = function ($v) { return h((string)$v); };
$mono = function ($v) { return (string)$v === '' ? '' : '<span class="mono">' . h((string)$v) . '</span>'; };
$dt = function ($v) { return (string)$v === '' ? '' : h(tgl($v)); };
$joined = ppp_joined($c, $user);
$lama = lama_langganan($joined);
$ifname = $on ? '<' . strtolower(($act['service'] ?? '') !== '' ? $act['service'] : 'pppoe') . '-' . $user . '>' : '';
$ifrow = $ifname !== '' ? rq('/interface/print', ['?name' => $ifname, '.proplist' => 'name,rx-byte,tx-byte']) : [];
if ($on && !$ifrow) {
    $suf = '-' . $user . '>';
    foreach (rq('/interface/print', ['?dynamic' => 'true', '.proplist' => 'name,rx-byte,tx-byte']) as $i)
        if (substr((string)($i['name'] ?? ''), -strlen($suf)) === $suf) { $ifrow = [$i]; $ifname = $i['name']; break; }
}
$wa = preg_replace('/\D/', '', (string)($c['hp'] ?? ''));
if ($wa !== '' && $wa[0] === '0') $wa = '62' . substr($wa, 1);
$sum = 0;
foreach ($pays as $p) $sum += floatv($p['amount'] ?? 0);
$lateInfo = ''; $soonInfo = '';
$t0 = date('Y-m-d');
if (is_billed($c) && $st[0] === 'late') {
    $lateDays = max(0, -days_until($c['due']));
    $mo = months_owed($c);
    $owed = $mo * tarif($c);
    $parts = ['Menunggak <b>' . $lateDays . ' hari</b> sejak jatuh tempo ' . h(tgl($c['due']))];
    if ($owed > 0) $parts[] = 'tagihan ' . h(per_txt($c, $mo)) . ' <b>' . h(money($owed)) . '</b>';
    $parts[] = 'di ' . h(ppp_fup($c)) . ' sejak ' . h(tgl(iso_date($c)));
    $dz = dis_date($c);
    $s2 = ppp_stage2($c);
    $isoP = h((string)setting('isolir_profile'));
    $what = $s2 === 'dis' ? 'secret di-disable' : 'pindah ke ' . $isoP;
    if ($s2 !== 'none') $parts[] = $t0 >= $dz ? '<b>' . ($s2 === 'dis' ? 'secret di-disable sejak ' : 'dipindah ke ' . $isoP . ' sejak ') . h(tgl($dz)) . '</b>' : $what . ' ' . h(tgl($dz)) . ' (' . days_until($dz) . ' hari lagi)';
    $lateInfo = implode(' · ', $parts);
} elseif (is_billed($c) && $st[0] === 'soon') $soonInfo = h(mb_strtoupper(mb_substr($st[1], 0, 1)) . mb_substr($st[1], 1)) . ' · jatuh tempo ' . h(tgl($c['due']));

page_head('User Detail', '', ['PPP User', url('ppp_secrets')]);
$ini = mb_strtoupper(mb_substr(trim($nama), 0, 1));
echo '<div class="pinfo"><section class="card wide"><div class="phero"><div class="who"><h2><span class="pic" aria-hidden="true">' . h($ini !== '' ? $ini : '?') . '</span>' . h($nama) . ' ' . $bill . '</h2>' . ($lateInfo !== '' ? '<p class="plate">' . $lateInfo . '</p>' : ($soonInfo !== '' ? '<p class="psoon">' . $soonInfo . '</p>' : '<p class="muted mono">' . h($user) . '</p>')) . '</div><div class="pacts">';
if ($edit !== '') echo '<a class="btn small primary" href="' . h($edit) . '">' . icon('edit') . 'Edit</a>' . (is_billed($c) ? '<a class="btn small" href="' . h(url('ppp_pay', ['user' => $user])) . '">' . icon('money') . 'Bayar</a>' : '');
if (is_billed($c)) echo '<a class="btn small" target="_blank" href="' . h(url('invoice_print', ['user' => $user])) . '">' . icon('print') . 'Print Invoice</a>';
if ($wa !== '') echo '<a class="btn small" target="_blank" rel="noopener" href="https://wa.me/' . h($wa) . '">' . icon('phone') . 'WhatsApp</a>';
echo '<a class="pclose" href="' . h(url('ppp_secrets')) . '" title="Tutup, kembali ke PPP User" aria-label="Tutup"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a></div></div>';
echo '<div class="pfacts"><div><small>Tanggal daftar</small><b>' . ($joined !== '' ? h(tgl($joined)) : '-') . ($joined !== '' && empty($c['joined']) ? ' ' . ($edit !== '' ? '<a class="est" href="' . h($edit) . '#f_joined" title="Tanggal ini perkiraan. Klik untuk mengisi Tanggal Daftar yang benar.">(perkiraan · atur)</a>' : '<span class="muted est">(perkiraan)</span>') : '') . '</b></div><div><small>Lama berlangganan</small><b>' . ($lama !== '' ? h($lama) : '-') . '</b></div><div><small>Jatuh Tempo</small><b>' . (is_billed($c) ? h(tgl($c['due'])) : '-') . '</b></div><div><small>Total dibayar</small><b>' . h(money($sum)) . ' <span class="muted est">(' . count($pays) . 'x)</span></b></div></div></section>';
echo '<div class="pcol"><section class="card"><div class="cardhead">' . icon('user') . '<strong>Pelanggan &amp; tagihan</strong></div><div class="cardbody">';
$out = '';
$row('Nomor WhatsApp', $wa !== '' ? '<a href="https://wa.me/' . h($wa) . '" target="_blank" rel="noopener">' . h($c['hp']) . '</a>' : '');
$row('Alamat', preg_replace('/\r?\n/', '<br>', $txt($c['alamat'] ?? '')));
$row('Harga paket', !empty($c['paket']) ? (tarif($c) ? h(money(tarif($c))) . ' <span class="muted">/ ' . h(per_unit($c)) . '</span>' : '<span class="muted">belum diisi di PPP Profiles</span>') : '');
if (!empty($c['paket']) && !is_billed($c)) $row('Pembayaran', 'Kebal bayar: tanpa tagihan, tidak diisolir');
$io = iso_off_days($c);
$row('Validity', is_billed($c) ? ($io ? $io . ' hari di isolir, lalu secret di-disable' : '<span class="muted">Tidak diisi (tetap di isolir sampai bayar)</span>') : '');
echo $out . '</div></section>';
echo '<section class="card"><div class="cardhead">' . icon('pulse') . '<strong>Pemakaian Bandwidth</strong>' . ($ifname !== '' ? '<span class="muted mono small">' . h($ifname) . '</span>' : '') . '</div><div class="cardbody">';
if (!$on) echo '<div class="empty"><p class="emptytitle">Pelanggan sedang offline.</p><p class="muted">Pemakaian diambil dari interface PPP pelanggan dan tampil saat ia terhubung.</p></div>';
elseif (!$ifrow) echo '<div class="empty"><p class="emptytitle">Interface ' . h($ifname) . ' tidak ditemukan di router.</p></div>';
else {
    $ir = $ifrow[0];
    echo '<div class="bwstat"><div class="dl"><small>' . icon('down') . 'Download</small><b>' . h(bytes($ir['tx-byte'] ?? 0)) . '</b></div><div class="ul"><small>' . icon('up') . 'Upload</small><b>' . h(bytes($ir['rx-byte'] ?? 0)) . '</b></div><div><small>' . icon('pulse') . 'Total pemakaian</small><b>' . h(bytes(floatv($ir['tx-byte'] ?? 0) + floatv($ir['rx-byte'] ?? 0))) . '</b></div><div><small>' . icon('clock') . 'Lama terhubung</small><b>' . h(dur_fmt($act['uptime'] ?? '')) . '</b></div></div><p class="hint">Pemakaian sesi saat ini dari interface ' . h($ifname) . ', dihitung sejak pelanggan terakhir kali terhubung. Download = data ke pelanggan, Upload = data dari pelanggan.</p>';
}
echo '</div></section></div>';
echo '<section class="card"><div class="cardhead">' . icon('link') . '<strong>Koneksi</strong></div><div class="cardbody">';
$out = '';
$row('Status', '<span class="dot' . $stCls . '" role="img" aria-label="' . h($stLabel) . '"></span>' . h($stLabel) . ($fup !== '' && $s && $sg('profile') === $fup && $fup !== $paket ? ' ' . badge('Isolir', 'bad') : ''));
$row('Secret', $mono($user));
$row('Service', $txt($sg('service')));
$row('Main Profile', $txt($paket));
if ($sg('profile') !== $paket) $row('Profile di router', $txt($sg('profile')));
$row('Isolir Profile', $txt($fup));
$row('Local Address', $mono($sg('local-address')));
$row('Remote Address', $mono($sg('remote-address')));
$row('IP saat ini', $mono($act['address'] ?? ''));
$row('Caller ID', $mono(($act['caller-id'] ?? '') !== '' ? $act['caller-id'] : $sg('last-caller-id')));
$row('Last Logged Out', $llo !== '' ? $txt(ros_dt($llo)) : '');
$row('Comment', $txt($sg('comment')));
echo $out . '</div></section>';
echo '<section class="card wide"><div class="cardhead">' . icon('money') . '<strong>Riwayat pembayaran</strong><span class="spacer"></span>' . ($pays ? '<span class="muted">' . h(money($sum)) . '</span>' : '') . '</div><div class="cardbody">';
if (!$pays) echo '<div class="empty"><p class="emptytitle">Belum ada pembayaran.</p></div>';
else {
    echo '<div class="tablewrap"><table class="grid-t"><thead><tr><th>Nomor</th><th>Tanggal</th><th class="r">Dibayar</th><th>Periode</th><th class="r">Jumlah</th><th>Cara bayar</th><th class="nosort"></th></tr></thead><tbody>';
    foreach ($pays as $p) {
        $m = intv($p['months'] ?? 0); $d = intv($p['days'] ?? 0);
        echo '<tr><td class="key mono">' . h($p['no'] ?? '') . '</td><td>' . $dt($p['paid_at'] ?? '') . '</td><td class="r">' . h($d ? ($m > 1 ? $m . ' × ' : '') . $d . ' hari' : ($p['months'] ?? '') . ' bulan') . '</td><td>' . $dt(($p['start'] ?? '') !== '' ? $p['start'] : ($p['from'] ?? '')) . ' – ' . $dt($p['to'] ?? '') . '</td><td class="r">' . h(money($p['amount'] ?? 0)) . '</td><td>' . h($p['method'] ?? '') . '</td><td class="acts">' . (isset($p['id']) ? '<a class="icbtn print" target="_blank" href="' . h(url('invoice_print', ['pay' => $p['id']])) . '" title="Print kwitansi ' . h($p['no'] ?? '') . '" aria-label="Print kwitansi ' . h($p['no'] ?? '') . '">' . icon('print') . '</a>' : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '</div></section></div>';
page_foot();
