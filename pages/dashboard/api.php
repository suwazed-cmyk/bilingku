<?php
/** Data ringan untuk dashboard (dipanggil lewat fetch). Pasangan: pages/dashboard/api.js */
$out = ['ok' => false];
$a = get('a');
if ($a === 'ping') $out = ['ok' => true, 'left' => max(0, IDLE_MAX - (time() - (int)($_SESSION['seen'] ?? time())))];
elseif ($a === 'traffic' && ros()) {
    $r = rq('/interface/monitor-traffic', ['interface' => get('iface'), 'once' => '']);
    if ($r) $out = ['ok' => true, 'rx' => floatv($r[0]['rx-bits-per-second'] ?? 0), 'tx' => floatv($r[0]['tx-bits-per-second'] ?? 0)];
    if ($r && get('bytes') !== '') {
        $b = rq('/interface/print', ['?name' => get('iface'), '.proplist' => 'rx-byte,tx-byte']);
        if ($b) { $out['rxb'] = floatv($b[0]['rx-byte'] ?? 0); $out['txb'] = floatv($b[0]['tx-byte'] ?? 0); }
    }
} elseif ($a === 'log' && ros()) {
    $rows = [];
    foreach (rq('/log/print', ['.proplist' => 'time,topics,message']) as $l) if (preg_match('/hotspot|ppp/i', (string)($l['topics'] ?? ''))) $rows[] = ['t' => $l['time'] ?? '', 'm' => $l['message'] ?? ''];
    $out = ['ok' => true, 'rows' => array_reverse(array_slice($rows, -12))];
}
if (!$out['ok']) $out['error'] = ($GLOBALS['ROS_ERR'] ?? '') ?: 'gagal';
header('Content-Type: application/json');
echo json_encode($out);
