<?php
/** Report: pendapatan Hotspot (penjualan voucher) dan PPPoE (pembayaran) per bulan. Pasangan: pages/report/report.js */
// Hapus laporan dalam rentang tanggal: penjualan voucher (di Bilingku dan catatannya di router, supaya tidak
// tertarik lagi) dan/atau pembayaran PPPoE (hanya catatan laporan; jatuh tempo pelanggan tidak berubah).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('act') === 'purge') {
    $isD = function ($v) { return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $v); };
    $from = post('from'); $to = post('to');
    $doHs = post('hs') === '1'; $doPp = post('ppp') === '1';
    if (!$isD($from) || !$isD($to) || $from > $to) { flash('Isi rentang tanggal dengan benar (Dari tidak boleh setelah Sampai).', 'err'); back(); }
    if (!$doHs && !$doPp) { flash('Pilih minimal satu jenis laporan yang dihapus.', 'err'); back(); }
    $inR = function ($d) use ($from, $to) { return $d >= $from && $d <= $to; };
    $msg = [];
    if ($doHs) {
        if (!ros()) { flash('Router tidak terhubung. Penjualan voucher hanya bisa dihapus saat router terhubung, supaya catatannya di router ikut dihapus dan tidak tertarik lagi.', 'err'); back(); }
        if (sales_sync() < 0) { flash('Catatan penjualan di router gagal dibaca, laporan tidak dihapus. Coba lagi.', 'err'); back(); }
        $rids = [];
        foreach (rq('/system/script/print', ['?comment=mikhmon', '?comment=bilingku', '?#|', '?comment=bilingku-sale', '?#|', '.proplist' => '.id,name']) as $x) {
            $d = ros_date(explode('-|-', (string)($x['name'] ?? ''))[0]);
            if ($d && $inR($d)) $rids[] = $x['.id'];
        }
        foreach (array_chunk($rids, 40) as $ch) rdo('/system/script/remove', ['.id' => implode(',', $ch)], true);
        $n = 0;
        $pre = rkey('sales_');
        foreach (db_names($pre) as $nm) {
            $ym = substr($nm, strlen($pre));
            if ($ym . '-31' < $from || $ym . '-01' > $to) continue;
            $cur = db_load($nm);
            $keep = array_values(array_filter($cur, function ($x) use ($inR) { return !$inR((string)($x['d'] ?? '')); }));
            $n += count($cur) - count($keep);
            if (count($keep) === count($cur)) continue;
            if ($keep) db_save($nm, $keep); else db_delete($nm);
        }
        $msg[] = $n . ' penjualan voucher' . ($rids ? ' (' . count($rids) . ' catatan di router)' : '');
    }
    if ($doPp) {
        $pays = payments(); $n = 0;
        foreach ($pays as $k => $x) if ($inR((string)($x['paid_at'] ?? ''))) { unset($pays[$k]); $n++; }
        if ($n) db_save(rkey('payments'), $pays);
        $msg[] = $n . ' pembayaran PPPoE';
    }
    flash('Laporan ' . tgl($from) . ' – ' . tgl($to) . ' dihapus: ' . implode(' dan ', $msg) . '.');
    back();
}
$synced = null;
if (ros()) {
    if (get('sync') !== '') $synced = sales_sync();
    else { sales_sync_bg(); $synced = 0; }
}
$period = valid_period(get('period'));
$type = in_array(get('t'), ['hs', 'ppp'], true) ? get('t') : '';
$cmpDesc = function ($a, $b) { return strcmp((string)$b, (string)$a); };
$sl = array_values(sales($period));
usort($sl, function ($a, $b) use ($cmpDesc) { return $cmpDesc(($a['d'] ?? '') . ($a['t'] ?? ''), ($b['d'] ?? '') . ($b['t'] ?? '')); });
$pays = array_values(array_filter(payments(), function ($i) use ($period) { return substr((string)($i['paid_at'] ?? ''), 0, 7) === $period; }));
usort($pays, function ($a, $b) use ($cmpDesc) { return $cmpDesc($a['paid_at'] . $a['no'], $b['paid_at'] . $b['no']); });
$rows = [];
if ($type !== 'ppp') foreach ($sl as $s) {
    $v = (string)($s['v'] ?? ''); $cc = (string)($s['c'] ?? '');
    $note = preg_replace('/^ · | · $/u', '', ($v !== '' ? 'Validity ' . $v : '') . ($cc !== '' ? ' · ' . $cc : ''));
    $rows[] = ['d' => (string)$s['d'], 't' => (string)($s['t'] ?? ''), 'k' => 'hs', 'u' => (string)($s['u'] ?? ''), 'pr' => (string)($s['pr'] ?? ''), 'a' => floatv($s['a'] ?? 0), 'note' => $note, 'ip' => (string)($s['ip'] ?? ''), 'mac' => (string)($s['mac'] ?? '')];
}
if ($type !== 'hs') foreach ($pays as $i) {
    $m = intv($i['months']); $dd = intv($i['days'] ?? 0);
    $rows[] = ['d' => (string)$i['paid_at'], 't' => '', 'k' => 'ppp', 'u' => ($i['nama'] ?? '') !== '' ? $i['nama'] : $i['user'], 'user' => $i['user'], 'pr' => (string)($i['paket'] ?? ''), 'a' => floatv($i['amount']), 'note' => $i['no'] . ' · ' . ($dd ? ($m > 1 ? $m . ' × ' : '') . $dd . ' hari' : $m . ' bulan') . ' · ' . $i['method'] . ' · ' . tgl($i['from']) . ' – ' . tgl($i['to']), 'ip' => '', 'mac' => ''];
}
usort($rows, function ($a, $b) use ($cmpDesc) { return $cmpDesc($a['d'] . $a['t'], $b['d'] . $b['t']); });
if (in_array(get('export'), ['csv', 'xlsx'], true)) {
    $head = ['Tanggal', 'Jam', 'Jenis', 'User / Pelanggan', 'Profil / Paket', 'Jumlah', 'Keterangan', 'IP', 'MAC'];
    $data = array_map(function ($r) { return [$r['d'], $r['t'], $r['k'] === 'hs' ? 'Hotspot' : 'PPPoE', $r['u'], $r['pr'], (int)$r['a'], $r['note'], $r['ip'], $r['mac']]; }, $rows);
    xlsx_send('report-' . ($type === 'hs' ? 'hotspot-' : ($type === 'ppp' ? 'pppoe-' : '')) . $period . '.xlsx', $head, $data);
}
$days = []; $byProfile = []; $byPaket = []; $vSum = 0; $pSum = 0;
foreach ($sl as $s) {
    $d = (string)$s['d']; $a = floatv($s['a'] ?? 0);
    $days[$d]['v'] = ($days[$d]['v'] ?? 0) + $a;
    $days[$d]['vn'] = ($days[$d]['vn'] ?? 0) + 1;
    $k = (string)($s['pr'] ?? '');
    $byProfile[$k] = [($byProfile[$k][0] ?? 0) + 1, ($byProfile[$k][1] ?? 0) + $a];
    $vSum += $a;
}
foreach ($pays as $i) {
    $d = (string)$i['paid_at']; $a = floatv($i['amount']);
    $days[$d]['p'] = ($days[$d]['p'] ?? 0) + $a;
    $days[$d]['pn'] = ($days[$d]['pn'] ?? 0) + 1;
    $k = ($i['paket'] ?? '') !== '' ? (string)$i['paket'] : '-';
    $byPaket[$k] = [($byPaket[$k][0] ?? 0) + 1, ($byPaket[$k][1] ?? 0) + $a];
    $pSum += $a;
}
$max = 1;
foreach ($days as $d) $max = max($max, ($type !== 'ppp' ? ($d['v'] ?? 0) : 0) + ($type !== 'hs' ? ($d['p'] ?? 0) : 0));
$qf = function ($x = []) use ($period, $type) { $o = []; if ($period) $o['period'] = $period; if ($type) $o['t'] = $type; return url('report', $o + $x); };
[$py, $pm] = array_map('intval', explode('-', $period));
$prev = $pm === 1 ? ($py - 1) . '-12' : $py . '-' . sprintf('%02d', $pm - 1);
$next = $pm === 12 ? ($py + 1) . '-01' : $py . '-' . sprintf('%02d', $pm + 1);
// total semua waktu: Hotspot dari semua data penjualan bulanan router ini, PPPoE dari semua pembayaran
$allHs = 0; $allPp = 0;
foreach (db_names(rkey('sales_')) as $nm) foreach (db_load($nm) as $x) $allHs += floatv($x['a'] ?? 0);
foreach (payments() as $i) $allPp += floatv($i['amount'] ?? 0);
$withT = function ($o) use ($type) { if ($type) $o['t'] = $type; return $o; };
page_head('Report');
if ($synced === null) echo '<div class="msg warn"><span>Router tidak terhubung, jadi penjualan voucher terbaru belum diambil dari router. Data di bawah adalah yang sudah tersimpan.</span></div>';
$tiles = [
    [url('report', ['period' => $period]), $type === '', money($vSum + $pSum), 'Total ' . bulan($period), (count($sl) + count($pays)) . ' transaksi', 'report', 'blue'],
    [url('report', ['period' => $period, 't' => 'hs']), $type === 'hs', money($vSum), 'Hotspot', count($sl) . ' voucher terjual', 'wifi', 'green'],
    [url('report', ['period' => $period, 't' => 'ppp']), $type === 'ppp', money($pSum), 'PPPoE', count($pays) . ' pembayaran', 'ppp', 'amber'],
    ['', false, money($allHs + $allPp), 'Total semua', 'Hotspot ' . money($allHs, false) . ' · PPPoE ' . money($allPp, false), 'money', 'gray'],
];
echo '<div class="stats">';
foreach ($tiles as [$u, $on, $num, $lbl, $sub, $ic, $c]) {
    $tag = $u !== '' ? 'a' : 'div';
    echo '<' . $tag . ' class="stat ' . $c . ($on ? ' on' : '') . '"' . ($u !== '' ? ' href="' . h($u) . '"' : '') . '><span class="si">' . icon($ic) . '</span><div><small>' . h($lbl) . '</small><b>' . h($num) . '</b><em>' . h($sub) . '</em></div></' . $tag . '>';
}
echo '</div>';
$typeOpt = ['' => 'Hotspot & PPPoE', 'hs' => 'Hotspot', 'ppp' => 'PPPoE'];
echo '<section class="card"><div class="cardhead">' . icon('report') . '<strong>Report ' . h(bulan($period)) . '</strong><a class="hl icon" href="' . h($qf(['sync' => 1])) . '" title="Ambil penjualan terbaru dari router" aria-label="Reload Data">' . icon('reload') . '</a><span class="spacer"></span><div class="rtools">';
echo '<span class="rmonth"><a href="' . h(url('report', $withT(['period' => $prev]))) . '" title="Bulan sebelumnya" aria-label="Bulan sebelumnya">&lsaquo;</a><input type="month" value="' . h($period) . '" aria-label="Periode" data-go="' . h(url('report', $withT([]))) . '" onchange="if(this.value)location.href=this.dataset.go+\'&period=\'+this.value"><a href="' . h(url('report', $withT(['period' => $next]))) . '" title="Bulan berikutnya" aria-label="Bulan berikutnya">&rsaquo;</a></span>';
echo '<select aria-label="Jenis pendapatan" onchange="location.href=this.value">' . implode('', array_map(function ($k, $v) use ($period, $type) { return '<option value="' . h(url('report', $k !== '' ? ['period' => $period, 't' => $k] : ['period' => $period])) . '"' . ((string)$k === $type ? ' selected' : '') . '>' . h($v) . '</option>'; }, array_keys($typeOpt), $typeOpt)) . '</select>';
echo '<details class="xdd"><summary class="btn small primary">' . icon('down') . 'Export</summary><div class="xmenu"><a href="' . h($qf(['export' => 'csv'])) . '">CSV</a><a href="' . h($qf(['export' => 'xlsx'])) . '">XLSX</a></div></details><button type="button" class="btn small" data-open="#purgedlg">' . icon('trash') . 'Hapus laporan</button></div></div></section>';
$pFirst = $period . '-01';
$pLast = $period . '-' . sprintf('%02d', days_in_month($py, $pm));
echo '<dialog id="purgedlg" class="dlg"><form method="post">' . csrf_field() . '<input type="hidden" name="act" value="purge"><div class="cardhead">' . icon('trash') . '<strong>Hapus laporan</strong><span class="spacer"></span><button type="button" class="x" data-close title="Tutup" aria-label="Tutup">&times;</button></div><div class="cardbody">';
echo '<div class="frow"><label for="pg_from">Dari</label><input id="pg_from" type="date" name="from" value="' . h($pFirst) . '" required></div><div class="frow"><label for="pg_to">Sampai</label><input id="pg_to" type="date" name="to" value="' . h($pLast) . '" required></div>';
echo '<div class="frow"><label>Jenis</label><div><label class="chk"><input type="checkbox" name="hs" value="1"' . ($type !== 'ppp' ? ' checked' : '') . '> Penjualan voucher Hotspot</label><br><label class="chk"><input type="checkbox" name="ppp" value="1"' . ($type === 'ppp' ? ' checked' : '') . '> Pembayaran PPPoE</label></div></div>';
echo '<p class="hint">Penjualan voucher ikut dihapus dari catatan di router supaya tidak tertarik lagi (router harus terhubung). Menghapus pembayaran PPPoE hanya menghapus catatannya dari laporan dan riwayat; jatuh tempo pelanggan tidak berubah. Tidak bisa dibatalkan, jadi unduh Export dulu bila perlu.</p>';
echo '<div class="btnrow formfoot"><span class="spacer"></span><button type="button" class="btn" data-close>Batal</button><button class="btn bad" data-confirm="Hapus laporan dalam rentang ini? Tidak bisa dibatalkan." data-ok="Ya, hapus">' . icon('trash') . 'Hapus</button></div></div></form></dialog>';
if (!$days) {
    echo '<section class="card"><div class="cardbody"><div class="empty"><p class="emptytitle">Belum ada pendapatan ' . h($typeOpt[$type]) . ' pada ' . h(bulan($period)) . '.</p></div></div></section>';
    page_foot();
    return;
}
echo '<div class="rgrid2"><section class="card"><div class="cardhead">' . icon('clock') . '<strong>Per hari</strong><span class="spacer"></span><span class="rlegend">' . ($type !== 'ppp' ? '<span><i class="h"></i>Hotspot</span>' : '') . ($type !== 'hs' ? '<span><i class="p"></i>PPPoE</span>' : '') . '</span></div><div class="cardbody"><div class="tablewrap"><table class="grid-t sortable t2" data-pgsize="14"><thead><tr><th>Tanggal</th>' . ($type !== 'ppp' ? '<th class="r">Hotspot</th>' : '') . ($type !== 'hs' ? '<th class="r">PPPoE</th>' : '') . '<th class="r">Total</th><th class="nosort" style="min-width:110px">Proporsi</th></tr></thead><tbody>';
$list = array_map('strval', array_keys($days));
usort($list, $cmpDesc);
$pct = function ($x) use ($max) { return round($x / $max * 1000) / 10; };
foreach ($list as $d) {
    $v = $days[$d];
    $hv = $type !== 'ppp' ? ($v['v'] ?? 0) : 0;
    $pv = $type !== 'hs' ? ($v['p'] ?? 0) : 0;
    $t = $hv + $pv;
    $hn = $type !== 'ppp' ? ($v['vn'] ?? 0) : 0;
    $pn = $type !== 'hs' ? ($v['pn'] ?? 0) : 0;
    if (!$hn && !$pn) continue;
    echo '<tr><td data-v="' . h($d) . '">' . h(tgl($d)) . '</td>' . ($type !== 'ppp' ? '<td class="r" data-v="' . $hv . '">' . ($hn ? '<span class="amt">' . money($hv) . '</span><span class="sub">' . $hn . ' voucher</span>' : '<span class="muted">-</span>') . '</td>' : '') . ($type !== 'hs' ? '<td class="r" data-v="' . $pv . '">' . ($pn ? '<span class="amt">' . money($pv) . '</span><span class="sub">' . $pn . ' bayar</span>' : '<span class="muted">-</span>') . '</td>' : '') . '<td class="r" data-v="' . $t . '">' . ($t ? '<b>' . money($t) . '</b>' : '<span class="muted">-</span>') . '</td><td><div class="rbar">' . ($hv ? '<i class="h" style="width:' . $pct($hv) . '%"></i>' : '') . ($pv ? '<i class="p" style="width:' . $pct($pv) . '%"></i>' : '') . '</div></td></tr>';
}
echo '</tbody></table></div></div></section><div class="rstack">';
$sideTbl = function ($title, $ic, $sum, $obj, $label, $cntLabel, $empty, $sorter) {
    echo '<section class="card"><div class="cardhead">' . icon($ic) . '<strong>' . $title . '</strong><span class="spacer"></span><span class="muted">' . money($sum) . '</span></div><div class="cardbody">';
    $ks = array_map('strval', array_keys($obj));
    usort($ks, $sorter);
    if (!$ks) echo '<p class="muted">' . $empty . '</p>';
    else echo '<div class="tablewrap"><table class="grid-t sortable" data-nopager><thead><tr><th>' . $label . '</th><th class="r">' . $cntLabel . '</th><th class="r">Jumlah</th></tr></thead><tbody>' . implode('', array_map(function ($k) use ($obj) { return '<tr><td class="key">' . h($k) . '</td><td class="r">' . $obj[$k][0] . '</td><td class="r" data-v="' . $obj[$k][1] . '">' . money($obj[$k][1]) . '</td></tr>'; }, $ks)) . '</tbody></table></div>';
    echo '</div></section>';
};
if ($type !== 'ppp') $sideTbl('Hotspot per profil', 'wifi', $vSum, $byProfile, 'Profil', 'Terjual', 'Tidak ada penjualan voucher.', function ($a, $b) use ($byProfile) { return ($byProfile[$b][0] <=> $byProfile[$a][0]) ?: ($byProfile[$b][1] <=> $byProfile[$a][1]); });
if ($type !== 'hs') $sideTbl('PPPoE per paket', 'ppp', $pSum, $byPaket, 'Paket', 'Pembayaran', 'Tidak ada pembayaran PPPoE.', function ($a, $b) use ($byPaket) { return $byPaket[$b][1] <=> $byPaket[$a][1]; });
echo '</div></div>';
echo '<section class="card"><div class="cardhead">' . icon('log') . '<strong>Rincian</strong><span class="spacer"></span><input type="search" class="filter" placeholder="Search" data-filter="#tbl" aria-label="Search"></div><div class="cardbody"><div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th>Tanggal</th><th>Jenis</th><th>User / Pelanggan</th><th>Profil / Paket</th><th class="r">Jumlah</th><th>Keterangan</th></tr></thead><tbody>';
foreach (array_slice($rows, 0, 500) as $r) {
    $note = $r['k'] === 'hs' ? implode(' · ', array_filter([$r['note'], $r['ip'] !== '' ? 'IP ' . $r['ip'] : '', $r['mac'] !== '' ? 'MAC ' . $r['mac'] : ''], 'strlen')) : $r['note'];
    echo '<tr><td data-v="' . h($r['d'] . ' ' . $r['t']) . '" class="nowrap">' . h(tgl($r['d'])) . ($r['t'] !== '' ? ' <span class="muted mono">' . h($r['t']) . '</span>' : '') . '</td><td>' . ($r['k'] === 'hs' ? badge('Hotspot', 'ok') : badge('PPPoE', 'info')) . '</td><td class="key">' . ($r['k'] === 'ppp' ? '<a class="namelink" href="' . h(url('ppp_user', ['user' => $r['user']])) . '">' . h($r['u']) . '</a>' : '<span class="mono">' . h($r['u']) . '</span>') . '</td><td>' . h($r['pr']) . '</td><td class="r nowrap" data-v="' . $r['a'] . '">' . money($r['a']) . '</td><td class="rnote"><span class="ell" title="' . h($note) . '">' . h($note) . '</span></td></tr>';
}
echo '</tbody></table></div><p class="count"><span data-count="#tbl">' . min(500, count($rows)) . '</span> dari ' . count($rows) . ' transaksi' . (count($rows) > 500 ? ' (500 terbaru; unduh XLSX untuk semuanya)' : '') . '</p></div></section>';
page_foot();
