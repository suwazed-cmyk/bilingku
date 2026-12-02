<?php
/** Terima pembayaran satu pelanggan: pilih jumlah periode (bulan / N hari), total dari harga paket. Pasangan: pages/ppp/ppp_pay.js */
$METHODS = ['Tunai', 'Transfer', 'QRIS', 'Lainnya'];
$user = get('user');
$cs = customers();
if (!isset($cs[$user]) || !is_billed($cs[$user])) {
    flash(isset($cs[$user]) && !empty($cs[$user]['paket']) ? 'Pelanggan ini Kebal bayar, jadi tidak punya tagihan.' : 'Pelanggan ini belum punya Jatuh Tempo. Atur dulu di PPP User.', 'err');
    redirect('ppp_payment');
}
$c = $cs[$user];
$t0 = date('Y-m-d');
$tarif = tarif($c);
$hari = per_days($c);
$unit = $hari ? 'periode' : 'bulan';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $months = intv(post('months'));
    if ($months < 1 || $months > 120) { flash('Jumlah ' . $unit . ' antara 1 dan 120.', 'err'); back(); }
    $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) && post('date') <= $t0 ? post('date') : $t0;
    $p = pay_add($user, $months, $tarif * $months, in_array(post('method'), $METHODS, true) ? post('method') : 'Tunai', $dt);
    if (!$p) { flash('Pembayaran gagal disimpan.', 'err'); back(); }
    $after = customers()[$user];
    $msg = 'Pembayaran ' . per_txt($c, $p['months']) . ' (' . money($p['amount']) . ') dari ' . $p['nama'] . ' diterima. Jatuh tempo berikutnya ' . tgl($p['to']) . '.';
    if (!ros()) $msg .= ' Router tidak terhubung, jadi profil di router belum diperbarui.';
    elseif (!empty($c['isolated']) && empty($after['isolated'])) $msg .= ' Dikembalikan ke Main Profile.';
    elseif (is_late($after)) $msg .= ' Masih menunggak, belum dikembalikan ke Main Profile.';
    flash($msg, 'ok', ['Print Kwitansi', url('invoice_print', ['pay' => $p['id']])]);
    redirect('ppp_payment');
}
$st = bill_state($c);
$owed = months_owed($c);
page_head('Terima Pembayaran', '', ['PPP Payment', url('ppp_payment')]);
echo '<div class="split"><form method="post" class="card pay" id="payform" data-due="' . h($c['due']) . '" data-jt="' . intv($c['jt'] ?? 0) . '" data-tarif="' . $tarif . '" data-hari="' . $hari . '" data-base="' . h($hari && $t0 > (string)$c['due'] ? date_add_days($t0, -1) : $c['due']) . '" data-cur="' . h(setting('currency')) . '">' . csrf_field() . '<input type="hidden" id="amount" name="amount" value="' . $tarif * $owed . '">';
echo '<div class="cardhead">' . icon('money') . '<strong>Terima pembayaran</strong><span class="spacer"></span><a class="x" href="' . h(url('ppp_payment')) . '" title="Tutup" aria-label="Tutup">&times;</a></div><div class="cardbody">';
echo '<div class="custhead"><span class="av">' . icon('user') . '</span><div><b>' . h(($c['nama'] ?? '') !== '' ? $c['nama'] : $user) . '</b><small class="mono">' . h($user) . ' · ' . h($c['paket'] ?? '') . '</small></div>' . (in_array($st[0], ['late', 'grace'], true) ? badge('Belum bayar', 'bad') : badge('Lunas', 'ok')) . '</div>';
echo '<table class="kv"><tbody><tr><th>Harga paket</th><td>' . money($tarif) . ' / ' . ($hari ? $hari . ' hari' : 'bulan') . '</td></tr><tr><th>Jatuh tempo sekarang</th><td>' . h(tgl($c['due'])) . ' <span class="muted">' . h($st[1]) . '</span></td></tr></tbody></table>';
echo '<div class="fsep">Bayar untuk berapa ' . ($hari ? 'periode (' . $hari . ' hari)' : 'bulan') . '</div><div class="monthpick"><div class="stepper"><button type="button" class="btn" data-step="-1" aria-label="Kurangi satu ' . $unit . '">&minus;</button><input id="months" name="months" type="number" min="1" max="120" value="' . $owed . '" required aria-label="Jumlah ' . $unit . '"><button type="button" class="btn" data-step="1" aria-label="Tambah satu ' . $unit . '">+</button></div><div class="quick" role="group" aria-label="Pilihan cepat">' . implode('', array_map(function ($q) use ($hari) { return '<button type="button" class="chip" data-months="' . $q . '">' . ($hari ? $q * $hari . ' hari' : $q . ' bulan') . '</button>'; }, [1, 2, 3, 6, 12])) . '</div></div>';
echo '<div class="result"><div><span class="lbl">Total</span><strong id="total">' . money($tarif * $owed) . '</strong></div><div><span class="lbl">Jatuh tempo berikutnya</span><strong id="newdue">' . h(tgl(next_due($c, $owed, $t0))) . '</strong></div></div>';
if ($hari && $t0 > (string)$c['due']) echo '<p class="hint">Paket harian yang telat: masa aktif dihitung ulang dari hari bayar.</p>';
if ($tarif <= 0) echo '<p class="msg warn"><span>Harga paket ' . h($c['paket'] ?? '') . ' masih kosong, jadi totalnya Rp 0. Isi harganya di PPP Profiles.</span></p>';
echo '<div class="frow"><label for="pm">Cara bayar</label><select id="pm" name="method">' . implode('', array_map(function ($m) { return opt($m, 'Tunai'); }, $METHODS)) . '</select></div><div class="frow"><label for="pd">Tanggal bayar</label><input id="pd" type="date" name="date" value="' . $t0 . '" max="' . $t0 . '"></div>';
echo '<div class="btnrow formfoot"><span class="spacer"></span><a class="btn ghost" href="' . h(url('ppp_payment')) . '">Cancel</a><button class="btn primary">' . icon('save') . 'Save Payment</button></div></div></form>';
echo '<section class="card"><div class="cardhead">' . icon('info') . '<strong>Read Me</strong></div><div class="cardbody"><table class="readme"><thead><tr><th>Rule</th><th>Explanation</th></tr></thead><tbody><tr><td>Jumlah periode</td><td>Cukup pilih berapa periode yang dibayar. Total dihitung otomatis dari harga paket.</td></tr><tr><td>Jatuh Tempo</td><td>Paket bulanan: maju sebanyak bulan yang dibayar, dengan tanggal yang sama tiap bulan. Paket harian: maju sejumlah hari; bila telat, dihitung dari hari bayar.</td></tr><tr><td>Setelah bayar</td><td>Pelanggan yang sedang di profil isolir dikembalikan ke Main Profile dan comment-nya berisi tanggal baru.</td></tr></tbody></table></div></section></div>';
page_foot();
