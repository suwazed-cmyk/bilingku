<?php
/** Log router: bawaan menampilkan log Hotspot & PPP sekaligus. Pasangan: pages/log/log.js */
need_ros('Log');
$T = ['hspp' => 'Hotspot & PPP', 'hotspot' => 'Hotspot', 'ppp' => 'PPP', 'all' => 'Semua topik'];
$topic = isset($T[get('t')]) ? get('t') : 'hspp';
$kind = function ($tp) {
    $tp = (string)$tp;
    if (strpos($tp, 'hotspot') !== false) return 'hotspot';
    foreach (['ppp', 'pppoe', 'l2tp', 'pptp', 'sstp'] as $x) if (strpos($tp, $x) !== false) return 'ppp';
    return 'other';
};
$split = function ($msg, $k) {
    $msg = (string)$msg;
    if ($k === 'hotspot' && preg_match('/^(?:->:\s*)?(\S+)\s+\(([^)]*)\):\s*(.*)$/', $msg, $m)) return [$m[1], $m[2], $m[3]];
    if ($k === 'ppp' && preg_match('/^<(?:pppoe|l2tp|pptp|sstp|ovpn)-([^>]+)>:\s*(.*)$/', $msg, $m)) return [$m[1], '', $m[2]];
    if ($k === 'ppp' && preg_match('/^(\S+) logged (in|out)(?:, (\S+))?/', $msg, $m)) return [$m[1], $m[3] ?? '', 'logged ' . $m[2]];
    return ['', '', $msg];
};
$rows = [];
foreach (rq('/log/print', ['.proplist' => 'time,topics,message']) as $l) {
    $k = $kind($l['topics'] ?? '');
    if ($topic === 'hspp' && $k === 'other') continue;
    if (($topic === 'hotspot' || $topic === 'ppp') && $k !== $topic) continue;
    $l['k'] = $k;
    $rows[] = $l;
}
$rows = array_slice(array_reverse($rows), 0, 500);
page_head('Log');
echo '<section class="card"><div class="cardhead">' . icon('log') . '<div class="ttl"><strong>Log router</strong><small>' . count($rows) . ' baris terbaru · ' . h($T[$topic]) . '</small></div><div class="tools"><a class="hl icon" href="' . h(url('log', $topic === 'hspp' ? [] : ['t' => $topic])) . '" title="Muat ulang" aria-label="Reload Data">' . icon('reload') . '</a></div></div><div class="cardbody"><div class="hsfilter">' . ($rows ? '<input type="search" class="filter" placeholder="Search log…" data-filter="#tbl" aria-label="Search">' : '') . '<div class="seg">';
foreach ($T as $k => $v) echo '<a class="' . ($k === $topic ? 'on' : '') . '" href="' . h(url('log', $k === 'hspp' ? [] : ['t' => $k])) . '">' . h($v) . '</a>';
echo '</div></div>';
if (!$rows) echo '<div class="empty"><p class="emptytitle">Belum ada log ' . h($T[$topic]) . ' di router.</p><p class="muted">Bila log hotspot atau PPP tidak pernah muncul, aktifkan lewat terminal router:<br><code>/system logging add topics=hotspot,info action=memory</code><br><code>/system logging add topics=pppoe,ppp,info action=memory</code></p></div>';
else {
    echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th>Time</th><th>Topik</th><th>User</th><th>IP</th><th>Messages</th></tr></thead><tbody>';
    foreach ($rows as $l) {
        [$u, $ip, $msg] = $split($l['message'] ?? '', $l['k']);
        $bad = preg_match('/fail|error|invalid|wrong|denied|terminat|disconnect|logged out|timeout/i', $msg);
        $to = $l['k'] === 'hotspot' ? url('hs_users', ['q' => $u]) : url('ppp_user', ['user' => $u]);
        echo '<tr><td class="mono nowrap" data-v="' . h($l['time'] ?? '') . '">' . h(ros_dt($l['time'] ?? '')) . '</td><td>' . ($l['k'] === 'hotspot' ? badge('Hotspot', 'ok') : ($l['k'] === 'ppp' ? badge('PPP', 'info') : '<span class="muted">' . h($l['topics'] ?? '') . '</span>')) . '</td><td class="key">' . ($u !== '' ? '<a class="namelink" href="' . h($to) . '">' . h($u) . '</a>' : '') . '</td><td class="mono">' . h($ip) . '</td><td' . ($bad ? ' class="bad"' : '') . '>' . h($msg) . '</td></tr>';
    }
    echo '</tbody></table></div><p class="count" hidden><span data-count="#tbl">' . count($rows) . '</span> dari ' . count($rows) . ' item</p>';
}
echo '</div></section>';
page_foot();
