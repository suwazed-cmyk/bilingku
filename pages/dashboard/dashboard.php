<?php
/** Dashboard: ringkasan router, voucher, PPP, pendapatan, traffic dan log. Pasangan: pages/dashboard/dashboard.js */
if (!routers()) redirect('routers');
need_ros('Dashboard');
$B = rq_many([
    'res' => ['/system/resource/print', []], 'clk' => ['/system/clock/print', []], 'rb' => ['/system/routerboard/print', []], 'id' => ['/system/identity/print', []],
    'if' => ['/interface/print', ['.proplist' => 'name,running,type']],
    'hu' => ['/ip/hotspot/user/print', ['count-only' => '']], 'ha' => ['/ip/hotspot/active/print', ['count-only' => '']],
    'ps' => ['/ppp/secret/print', ['count-only' => '']], 'pa' => ['/ppp/active/print', ['count-only' => '']],
]);
$res = $B['res'][0] ?? []; $clk = $B['clk'][0] ?? []; $rb = $B['rb'][0] ?? []; $ifaces = $B['if'];
$hsUsers = max(0, $B['hu'] - 1); $hsActive = $B['ha']; $pppAll = $B['ps']; $pppActive = $B['pa'];
sales_sync_bg();
$t0 = date('Y-m-d'); $ym = date('Y-m');
$vDay = $vMon = $pDay = $pMon = $nDay = $nMon = 0;
foreach (sales($ym) as $s) {
    $vMon += floatv($s['a']); $nMon++;
    if ($s['d'] === $t0) { $vDay += floatv($s['a']); $nDay++; }
}
foreach (payments() as $i) {
    if (substr((string)$i['paid_at'], 0, 7) === $ym) { $pMon += floatv($i['amount']); $nMon++; }
    if ($i['paid_at'] === $t0) { $pDay += floatv($i['amount']); $nDay++; }
}
$late = $soon = 0; $lateSum = 0;
foreach (customers() as $c) {
    $st = bill_state($c);
    if ($st[0] === 'late') { $late++; $lateSum += tarif($c) * months_owed($c); }
    elseif ($st[0] === 'soon' || $st[0] === 'grace') $soon++;
}
$pct = function ($a, $b) { return $b > 0 ? (int)round($a / $b * 100) : 0; };
$tm = floatv($res['total-memory'] ?? 0); $fm = floatv($res['free-memory'] ?? 0);
$th = floatv($res['total-hdd-space'] ?? 0); $fh = floatv($res['free-hdd-space'] ?? 0);
$cpu = intv($res['cpu-load'] ?? 0);
$um = max(0, $tm - $fm); $uh = max(0, $th - $fh);
$lvl = function ($p) { return $p >= 90 ? ' r' : ($p >= 70 ? ' o' : ' g'); };
$nf = function ($n) { return number_format($n, 0, ',', '.'); };
$clockSecs = dur_secs(preg_replace('/^(\d+):(\d+):(\d+).*$/', '$1h$2m$3s', (string)($clk['time'] ?? '')));
$ident = (string)($B['id'][0]['name'] ?? '');
page_head('Dashboard');
echo '<div class="dhero card"><div class="dh-main"><span class="dh-ic">' . icon('router') . '</span><div><small>Router</small><b>' . h($ident ?: (router()['name'] ?? '-')) . '</b><span class="muted">' . h(($rb['model'] ?? '') ?: (($res['board-name'] ?? '') ?: ($res['platform'] ?? ''))) . ' · RouterOS ' . h(($res['version'] ?? '') ?: '-') . '</span></div></div>';
echo '<div class="dh-facts"><div><small>Tanggal</small><b>' . h(tgl(ros_date($clk['date'] ?? '')) ?: (($clk['date'] ?? '') ?: '-')) . '</b></div><div><small>Jam</small><b data-tick="clock" data-secs="' . $clockSecs . '">' . h(substr((string)($clk['time'] ?? '-'), 0, 8)) . '</b></div><div><small>Uptime</small><b data-tick="up" data-secs="' . dur_secs($res['uptime'] ?? '') . '">' . h(dur_fmt($res['uptime'] ?? '') ?: '-') . '</b></div><div><small>Zona waktu</small><b>' . h(($clk['time-zone-name'] ?? '') ?: '-') . '</b></div></div>';
echo '<div class="dh-res"><div><small>CPU ' . $cpu . '%</small><span class="pbar' . $lvl($cpu) . '"><i style="width:' . $cpu . '%"></i></span><em>' . h(preg_replace('/^ × | × $/', '', ($res['cpu-count'] ?? '') . ' × ' . ($res['cpu'] ?? ''))) . '</em></div>';
echo '<div><small>Memory ' . $pct($um, $tm) . '%</small><span class="pbar' . $lvl($pct($um, $tm)) . '" title="Bebas ' . h(bytes($fm)) . '"><i style="width:' . $pct($um, $tm) . '%"></i></span><em>' . bytes($um) . ' / ' . bytes($tm) . '</em></div>';
echo '<div><small>HDD ' . $pct($uh, $th) . '%</small><span class="pbar' . $lvl($pct($uh, $th)) . '" title="Bebas ' . h(bytes($fh)) . '"><i style="width:' . $pct($uh, $th) . '%"></i></span><em>' . bytes($uh) . ' / ' . bytes($th) . '</em></div></div></div>';
echo '<div class="stats">';
echo '<a class="stat blue" href="' . h(url('hs_users')) . '"><span class="si">' . icon('wifi') . '</span><div><small>Voucher Hotspot</small><b>' . $nf($hsUsers) . '</b><em>' . $nf($hsActive) . ' online</em></div></a>';
echo '<a class="stat green" href="' . h(url('ppp_secrets')) . '"><span class="si">' . icon('ppp') . '</span><div><small>Pelanggan PPP</small><b>' . $nf($pppAll) . '</b><em>' . $nf($pppActive) . ' online · ' . $nf(max(0, $pppAll - $pppActive)) . ' offline</em></div></a>';
echo '<a class="stat red" href="' . h(url('ppp_secrets', ['f' => 'late'])) . '"><span class="si">' . icon('money') . '</span><div><small>Menunggak</small><b>' . $nf($late) . '</b><em>' . money($lateSum) . ' · ' . $nf($soon) . ' segera</em></div></a>';
echo '<a class="stat amber" href="' . h(url('report')) . '"><span class="si">' . icon('report') . '</span><div><small>Pendapatan bulan ini</small><b>' . money($vMon + $pMon) . '</b><em>Hari ini ' . money($vDay + $pDay) . ' · ' . $nDay . ' transaksi</em></div></a>';
echo '</div>';
echo '<div class="dashmain"><section class="card"><div class="cardhead">' . icon('pulse') . '<strong>Traffic</strong><span class="spacer"></span><span class="legend"><b class="tx"></b>Tx <span id="txv">–</span><b class="rx"></b>Rx <span id="rxv">–</span></span><select id="iface" aria-label="Interface">' . implode('', array_map(function ($i) use ($ifaces) { return opt($i['name'], $ifaces[0]['name'] ?? ''); }, $ifaces)) . '</select></div><div class="cardbody"><canvas id="traffic" height="260" data-url="' . h(url('api', ['a' => 'traffic'])) . '"></canvas></div></section>';
echo '<section class="card"><div class="cardhead">' . icon('money') . '<strong>Income</strong><span class="spacer"></span><a class="hl" href="' . h(url('report')) . '">Report</a></div><div class="cardbody"><table class="kv income"><tbody><tr><th>Hari ini <span class="muted">[' . $nDay . ']</span></th><td>' . money($vDay + $pDay) . '</td></tr><tr><th>Bulan ini <span class="muted">[' . $nMon . ']</span></th><td>' . money($vMon + $pMon) . '</td></tr><tr><th>Voucher</th><td>' . money($vMon) . '</td></tr><tr><th>PPP</th><td>' . money($pMon) . '</td></tr><tr><th>Tunggakan</th><td class="bad">' . money($lateSum) . '</td></tr></tbody></table></div>';
echo '<div class="cardhead">' . icon('log') . '<strong>Hotspot &amp; PPP Log</strong><span class="spacer"></span><a class="hl" href="' . h(url('log')) . '">View All</a></div><div class="cardbody"><table class="grid-t" id="dlog" data-url="' . h(url('api', ['a' => 'log'])) . '"><thead><tr><th>Time</th><th>Messages</th></tr></thead><tbody><tr><td colspan="2" class="muted">Memuat…</td></tr></tbody></table></div></section></div>';
page_foot();
