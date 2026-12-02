<?php
/** Menu System: Scheduler, Netwatch, dan Reboot router (?s=scheduler | netwatch | reboot). Pasangan: pages/system/system.js */
$SP = ['scheduler' => ['Scheduler', '/system/scheduler', 'clock'], 'netwatch' => ['Netwatch', '/tool/netwatch', 'pulse'], 'reboot' => ['Reboot', '', 'reload']];
$s = get('s');
if (!isset($SP[$s])) $s = 'scheduler';
[$title, $path, $ic] = $SP[$s];
need_ros($title);
/** Scheduler milik panel: diberi tanda dan peringatan sebelum dinonaktifkan atau dihapus. */
$own = function ($name) {
    $n = (string)$name;
    return $n === ppp_sched_name() || $n === ppp_sched_name() . '-boot' || $n === 'Expire-Monitor' || $n === 'Reset-Expire-Monitor' || $n === 'Reset-Expire-Monitor-Daily' || strpos($n, 'iso-') === 0;
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    $id = post('id');
    if ($s === 'reboot') {
        if ($act === 'reboot') {
            $a = ros();
            if (!$a) { flash('Router tidak terhubung, perintah reboot tidak terkirim.', 'err'); back(); }
            // router langsung memutus koneksi begitu menerima perintah, jadi balasan yang terpotong bukan kegagalan
            $a->set_timeout(3);
            try { $a->comm('/system/reboot'); } catch (Exception $e) { }
            $a->close();
            flash('Perintah reboot terkirim ke ' . (router()['name'] ?? 'router') . '. Router menyala ulang; tunggu 1–2 menit lalu muat ulang halaman.');
        }
        redirect('system', ['s' => 'reboot']);
    }
    if ($act === 'toggle' && $id !== '') {
        $off = post('to') === 'disable';
        if (rdo($path . '/' . ($off ? 'disable' : 'enable'), ['.id' => $id])) flash($title . ($off ? ' dinonaktifkan.' : ' diaktifkan.'));
        if ($s === 'scheduler') ppp_sched_ok(true);
    } elseif ($act === 'delete' && $id !== '') {
        if (rdo($path . '/remove', ['.id' => $id])) flash($title . ' dihapus.');
        if ($s === 'scheduler') ppp_sched_ok(true);
    }
    redirect('system', ['s' => $s]);
}
if ($s === 'reboot') {
    $Bq = rq_many(['res' => ['/system/resource/print', []], 'id' => ['/system/identity/print', []], 'ha' => ['/ip/hotspot/active/print', ['count-only' => '']], 'pa' => ['/ppp/active/print', ['count-only' => '']]]);
    $res = $Bq['res'] ? $Bq['res'][0] : [];
    $rname = (string)(router()['name'] ?? 'router');
    $ident = (string)($Bq['id'][0]['name'] ?? '');
    page_head('Reboot');
    echo '<div class="split"><form method="post" class="card">' . csrf_field() . '<input type="hidden" name="act" value="reboot"><div class="cardhead">' . icon('reload') . '<strong>Reboot</strong></div><div class="cardbody"><table class="kv"><tbody>';
    $up = dur_fmt($res['uptime'] ?? '');
    echo '<tr><th>Router</th><td>' . h($rname . ($ident !== '' && $ident !== $rname ? ' (' . $ident . ')' : '')) . '</td></tr><tr><th>Uptime</th><td>' . h($up !== '' ? $up : '-') . '</td></tr><tr><th>RouterOS</th><td>' . h(($res['version'] ?? '') !== '' ? $res['version'] : '-') . '</td></tr><tr><th>Hotspot Active</th><td>' . intv($Bq['ha']) . ' user</td></tr><tr><th>PPP Active</th><td>' . intv($Bq['pa']) . ' user</td></tr></tbody></table>';
    echo '<div class="btnrow formfoot"><span class="spacer"></span><a class="btn" href="' . h(url('dashboard')) . '">Batal</a><button class="btn bad" data-ok="Ya, reboot" data-confirm="Reboot router ' . h($rname) . ' sekarang?&#10;' . intv($Bq['ha']) . ' user hotspot dan ' . intv($Bq['pa']) . ' PPP yang sedang terhubung akan terputus sampai router menyala lagi.">' . icon('reload') . 'Reboot</button></div></div></form>';
    echo '<section class="card"><div class="cardhead">' . icon('info') . '<strong>Read Me</strong></div><div class="cardbody"><table class="readme"><thead><tr><th>Rule</th><th>Explanation</th></tr></thead><tbody><tr><td>Reboot</td><td>Router dimatikan lalu menyala lagi. Semua pelanggan hotspot dan PPPoE terputus selama itu, biasanya 1–2 menit.</td></tr><tr><td>Waktu yang tepat</td><td>Lakukan saat sepi pemakaian. Jumlah yang sedang terhubung terlihat di Hotspot Active dan PPP Active.</td></tr><tr><td>Setelah reboot</td><td>Panel akan menampilkan router tidak terhubung sampai router menyala. Tunggu sebentar lalu muat ulang halaman.</td></tr></tbody></table></div></section></div>';
    page_foot();
    return;
}
$props = $s === 'scheduler' ? '.id,name,start-date,start-time,interval,next-run,run-count,disabled' : '.id,host,interval,timeout,status,since,comment,disabled';
$rows = rq($path . '/print', ['.proplist' => $props]);
$cols = $s === 'scheduler' ? ['name' => 'Name', 'start-date' => 'Start Date', 'start-time' => 'Start Time', 'interval' => 'Interval', 'next-run' => 'Next Run', 'run-count' => 'Run Count'] : ['host' => 'Host', 'status' => 'Status', 'since' => 'Since', 'interval' => 'Interval', 'timeout' => 'Timeout', 'comment' => 'Comment'];
page_head($title);
echo '<section class="card"><div class="cardhead">' . icon($ic) . '<strong>' . h($title) . '</strong><span class="muted">' . count($rows) . ' item</span><span class="spacer"></span>' . ($rows ? '<input type="search" class="filter" placeholder="Search" data-filter="#tbl" aria-label="Filter">' : '') . '<a class="hl icon" href="' . h(url('system', ['s' => $s])) . '" title="Muat ulang" aria-label="Reload Data">' . icon('reload') . '</a></div><div class="cardbody">';
if (!$rows) echo '<div class="empty"><p class="emptytitle">Belum ada ' . h(strtolower($title)) . ' di router ini.</p></div>';
else {
    echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th class="dotc nosort"></th>' . implode('', array_map(function ($l) { return '<th>' . h($l) . '</th>'; }, $cols)) . '<th class="nosort"></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $off = ($r['disabled'] ?? '') === 'true';
        $label = (string)($r[$s === 'scheduler' ? 'name' : 'host'] ?? '');
        $mine = $s === 'scheduler' && $own($label);
        $st = $off ? 'Disabled' : 'Enabled';
        $o = '<tr><td class="dotc"><span class="dot ' . ($off ? 'down' : 'up') . '" title="' . $st . '" aria-label="' . $st . '" role="img"></span></td>';
        foreach (array_keys($cols) as $k) {
            $v = (string)($r[$k] ?? '');
            if ($k === 'name' || $k === 'host') $o .= '<td class="key">' . h($v) . ($mine ? ' ' . badge('Panel', 'warn') : '') . '</td>';
            elseif ($k === 'status') $o .= '<td>' . ($off || $v === '' ? '<span class="muted">-</span>' : badge(ucfirst($v), $v === 'up' ? 'ok' : ($v === 'down' ? 'bad' : ''))) . '</td>';
            elseif ($k === 'comment' || $k === 'run-count') $o .= '<td>' . ($v !== '' ? h($v) : '<span class="muted">-</span>') . '</td>';
            else $o .= '<td class="mono">' . ($v !== '' ? h($v) : '<span class="muted">-</span>') . '</td>';
        }
        $warn = $mine ? 'Scheduler ' . $label . " dipakai panel (isolir PPP / masa aktif voucher).\n" : '';
        $o .= '<td class="acts">' . row_menu([$off ? confirm_btn('Enable', 'toggle', ['id' => $r['.id'], 'to' => 'enable']) : confirm_btn('Disable', 'toggle', ['id' => $r['.id'], 'to' => 'disable'], $warn . 'Nonaktifkan ' . $label . '?'), confirm_btn('Remove', 'delete', ['id' => $r['.id']], $warn . 'Hapus ' . $label . ' dari router?', 'danger')]) . '</td></tr>';
        echo $o;
    }
    echo '</tbody></table></div>';
}
echo '</div></section>';
page_foot();
