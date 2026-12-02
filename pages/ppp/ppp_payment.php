<?php
/** PPP Payment: ringkasan pendapatan dan riwayat pembayaran PPP, bayar banyak pelanggan sekaligus. Pasangan: pages/ppp/ppp_payment.js */
$METHODS = ['Tunai', 'Transfer', 'QRIS', 'Lainnya'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('act') === 'cancel') {
        if (pay_cancel(post('id'))) flash('Pembayaran dibatalkan dan jatuh tempo dikembalikan.');
        else flash('Hanya pembayaran terakhir seorang pelanggan yang bisa dibatalkan.', 'err');
    } elseif (post('act') === 'bulk_pay') {
        $t0 = date('Y-m-d');
        $all = customers();
        $dt = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', post('date')) && post('date') <= $t0 ? post('date') : $t0;
        $method = in_array(post('method'), $METHODS, true) ? post('method') : 'Tunai';
        $ms = isset($_POST['m']) && is_array($_POST['m']) ? $_POST['m'] : [];
        $us = array_values(array_unique(array_map('strval', isset($_POST['users']) && is_array($_POST['users']) ? $_POST['users'] : [])));
        if (!$us) flash('Pilih minimal satu pelanggan.', 'err');
        else {
            $ok = 0; $fail = 0; $paidsum = 0;
            foreach ($us as $u) {
                $months = intv(is_array($ms[$u] ?? null) ? 0 : ($ms[$u] ?? 0));
                if ($months < 1 || $months > 120 || !isset($all[$u]) || !is_billed($all[$u])) { $fail++; continue; }
                $p = pay_add($u, $months, tarif($all[$u]) * $months, $method, $dt);
                if ($p) { $ok++; $paidsum += $p['amount']; } else $fail++;
            }
            flash($ok . ' pelanggan dibayar (' . money($paidsum) . ').' . ($fail ? ' ' . $fail . ' gagal.' : ''), $fail ? 'err' : 'ok');
        }
    }
    back();
}
$cs = customers();
$owed = 0; $paid = []; $unpaid = [];
foreach ($cs as $u => $c) {
    if (!is_billed($c)) continue;
    $st = bill_state($c);
    if (in_array($st[0], ['late', 'grace'], true)) { $owed += tarif($c) * months_owed($c); $unpaid[] = [(string)$u, $c, $st]; }
    else $paid[] = [(string)$u, $c, $st];
}
$byDue = function ($a, $b) { return strcmp((string)$a[1]['due'], (string)$b[1]['due']); };
usort($paid, $byDue);
usort($unpaid, $byDue);
$v = get('v');
if ($v !== 'paid' && $v !== 'unpaid') $v = '';
$period = get('period') === 'all' ? 'all' : valid_period(get('period'));
$rows = []; $sum = 0; $total = 0;
foreach (payments() as $p) {
    $total += floatv($p['amount']);
    if ($period !== 'all' && substr((string)$p['paid_at'], 0, 7) !== $period) continue;
    $rows[] = $p;
    $sum += floatv($p['amount']);
}
usort($rows, function ($a, $b) { return strcmp((string)$b['paid_at'] . $b['no'], (string)$a['paid_at'] . $a['no']); });
ros();
page_head('PPP Payment', '<button type="button" id="paybtn" class="btn primary payopen">' . icon('money') . 'Bayar</button>');
echo '<div class="stats"><div class="stat green"><span class="si">' . icon('money') . '</span><div><small>Pendapatan ' . ($period === 'all' ? 'semua bulan' : h(bulan($period))) . '</small><b>' . money($sum) . '</b></div></div><div class="stat blue"><span class="si">' . icon('pie') . '</span><div><small>Total semua pembayaran</small><b>' . money($total) . '</b></div></div><div class="stat gray"><span class="si">' . icon('ticket') . '</span><div><small>Jumlah transaksi</small><b>' . count($rows) . '</b></div></div><div class="stat red"><span class="si">' . icon('clock') . '</span><div><small>Belum dibayar</small><b>' . money($owed) . '</b></div></div></div>';
echo '<div class="tabs"><a class="' . ($v === '' ? 'on' : '') . '" href="' . h(url('ppp_payment')) . '">Riwayat</a><a class="' . ($v === 'paid' ? 'on' : '') . '" href="' . h(url('ppp_payment', ['v' => 'paid'])) . '">Telah bayar <span>' . count($paid) . '</span></a><a class="' . ($v === 'unpaid' ? 'on' : '') . '" href="' . h(url('ppp_payment', ['v' => 'unpaid'])) . '">Belum bayar <span>' . count($unpaid) . '</span></a></div>';
if ($v === '') {
    echo '<section class="card"><form method="get" class="cardhead">' . icon('money') . '<strong>Riwayat pembayaran</strong><input type="hidden" name="p" value="ppp_payment">' . (cur_session() !== '' ? '<input type="hidden" name="session" value="' . h(cur_session()) . '">' : '') . '<input type="month" name="period" value="' . ($period === 'all' ? '' : h($period)) . '" aria-label="Bulan" onchange="this.form.submit()">' . ($period !== 'all' ? '<a class="hl" href="' . h(url('ppp_payment', ['period' => 'all'])) . '">Semua bulan</a>' : '') . '<span class="spacer"></span>' . ($rows ? '<input type="search" class="filter" placeholder="Search" data-filter="#tbl" aria-label="Filter" onkeydown="if(event.key===\'Enter\')event.preventDefault()">' : '') . '</form><div class="cardbody">';
    if (!$rows) echo '<div class="empty"><p class="emptytitle">Belum ada pembayaran' . ($period === 'all' ? '' : ' pada ' . h(bulan($period))) . '.</p></div>';
    else {
        echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Pelanggan</th><th>PPP</th><th class="r">Periode</th><th>Berlaku sampai</th><th class="r">Jumlah</th><th>Cara bayar</th><th class="nosort"></th></tr></thead><tbody>';
        foreach ($rows as $p) {
            $last = isset($cs[$p['user']]) && ($cs[$p['user']]['due'] ?? '') === $p['to'];
            $m = intv($p['months']); $d = intv($p['days'] ?? 0);
            echo '<tr><td class="key mono">' . h($p['no']) . '</td><td data-v="' . h($p['paid_at']) . '">' . h(tgl($p['paid_at'])) . '</td><td><a class="namelink" href="' . h(url('ppp_user', ['user' => $p['user']])) . '">' . h($p['nama']) . '</a></td><td class="mono">' . h($p['user']) . '</td><td class="r" data-v="' . $m . '">' . h($d ? ($m > 1 ? $m . ' × ' : '') . $d . ' hari' : $m . ' bulan') . '</td><td data-v="' . h($p['to']) . '">' . h(tgl($p['to'])) . '</td><td class="r" data-v="' . floatv($p['amount']) . '">' . money($p['amount']) . '</td><td>' . h($p['method']) . '</td><td class="acts">' . row_menu(['<a target="_blank" href="' . h(url('invoice_print', ['pay' => $p['id']])) . '">Print</a>', $last ? confirm_btn('Cancel Payment', 'cancel', ['id' => $p['id']], 'Batalkan ' . $p['no'] . '? Jatuh tempo ' . $p['nama'] . ' kembali ke ' . tgl($p['from']) . '.', 'danger') : '']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div></section>';
} else {
    $list = $v === 'paid' ? $paid : $unpaid;
    echo '<section class="card"><div class="cardhead">' . icon('user') . '<strong>' . ($v === 'paid' ? 'Telah bayar' : 'Belum bayar') . '</strong><span class="spacer"></span>' . ($list ? '<input type="search" class="filter" placeholder="Search" data-filter="#tbl" aria-label="Filter">' : '') . '</div><div class="cardbody">';
    if (!$list) echo '<div class="empty"><p class="emptytitle">' . ($v === 'paid' ? 'Belum ada pelanggan yang berstatus telah bayar.' : 'Tidak ada pelanggan yang belum bayar.') . '</p></div>';
    else {
        echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th>Pelanggan</th><th>PPP</th><th>Profile</th><th class="r">Harga</th><th>Jatuh Tempo</th>' . ($v === 'unpaid' ? '<th class="r">Periode</th><th class="r">Tagihan</th>' : '') . '<th>Status</th></tr></thead><tbody>';
        foreach ($list as [$u, $c, $st]) {
            $tf = tarif($c);
            $nm = ($c['nama'] ?? '') !== '' ? $c['nama'] : $u;
            $mo = $v === 'unpaid' ? months_owed($c) : 1;
            echo '<tr><td><a class="namelink" href="' . h(url('ppp_user', ['user' => $u])) . '">' . h($nm) . '</a></td><td class="mono">' . h($u) . '</td><td>' . h($c['paket'] ?? '') . '</td><td class="r" data-v="' . $tf . '">' . money($tf) . '</td><td data-v="' . h($c['due']) . '">' . h(tgl($c['due'])) . '</td>' . ($v === 'unpaid' ? '<td class="r" data-v="' . $mo . '">' . h(per_txt($c, $mo)) . '</td><td class="r" data-v="' . $tf * $mo . '">' . money($tf * $mo) . '</td>' : '') . '<td>' . ($v === 'paid' ? badge('Lunas', 'ok') . ($st[0] === 'soon' ? ' <span class="muted">' . h($st[1]) . '</span>' : '') : badge('Belum bayar', 'bad') . ' <span class="muted">' . h($st[1]) . '</span>') . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div></section>';
}
$cand = array_merge($unpaid, $paid);
$t0 = date('Y-m-d');
echo '<dialog id="paydlg" class="paydlg dlg"><form method="post" id="bulkform" data-cur="' . h(setting('currency')) . '">' . csrf_field() . '<input type="hidden" name="act" value="bulk_pay">';
echo '<div class="cardhead"><button type="button" class="payback" id="payback" title="Kembali" aria-label="Kembali"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></button>' . icon('money') . '<strong id="paytitle">Bayar</strong><span class="spacer"></span><button type="button" class="btn small primary payopen" id="paybulk" style="display:none">Bayar <span id="paybulkn">0</span></button>' . ($cand ? '<input type="search" id="paysearch" class="filter" placeholder="Search" aria-label="Filter" autocomplete="off">' : '') . '<button type="button" class="x" id="payclose" aria-label="Tutup">&times;</button></div>';
echo '<div class="cardbody paybody">';
if (!$cand) echo '<div class="empty"><p class="emptytitle">Belum ada pelanggan yang punya Jatuh Tempo.</p></div>';
else {
    echo '<div id="payv1"><div class="tablewrap payscroll"><table id="paytbl" class="grid-t"><thead><tr><th><input type="checkbox" id="payall" aria-label="Pilih semua"></th><th>Pelanggan</th><th>Profile</th><th class="r">Harga</th><th>Jatuh Tempo</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($cand as [$u, $c, $st]) {
        $tf = tarif($c);
        $nm = ($c['nama'] ?? '') !== '' ? $c['nama'] : $u;
        $late = in_array($st[0], ['late', 'grace'], true);
        echo '<tr data-u="' . h($u) . '" data-nm="' . h($nm) . '" data-pk="' . h($c['paket'] ?? '') . '" data-tf="' . h(money($tf) . ' / ' . per_unit($c)) . '" data-due="' . h(tgl($c['due'])) . '" data-tarif="' . $tf . '" data-owed="' . ($late ? months_owed($c) : 1) . '" data-s="' . h(strtolower($nm . ' ' . $u . ' ' . ($c['paket'] ?? ''))) . '"><td><input type="checkbox" class="pc" aria-label="Pilih ' . h($nm) . '"></td><td>' . h($nm) . '</td><td>' . h($c['paket'] ?? '') . '</td><td class="r">' . money($tf) . '</td><td>' . h(tgl($c['due'])) . '</td><td>' . ($late ? badge('Belum bayar', 'bad') : badge('Lunas', 'ok')) . '</td><td class="acts"><button type="button" class="btn small payopen paynow">Bayar</button></td></tr>';
    }
    echo '</tbody></table></div></div><div id="payv2" style="display:none"><div id="paytable"></div><div class="payfoot"><div><label for="paymethod">Cara bayar</label><select id="paymethod" name="method">' . implode('', array_map(function ($m) { return opt($m, 'Tunai'); }, $METHODS)) . '</select></div><div><label for="paydate">Tanggal bayar</label><input id="paydate" type="date" name="date" value="' . $t0 . '" max="' . $t0 . '"></div><span class="sum" id="paysum"></span><button class="btn primary" id="paygo" data-confirm="Lanjutkan pembayaran?" data-ok="Ya, lanjutkan" disabled>' . icon('save') . 'Save Payment</button></div></div>';
}
echo '</div></form></dialog><script>' . file_get_contents(__DIR__ . '/_paydlg.js') . '</script>';
page_foot();
