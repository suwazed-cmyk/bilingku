<?php
/** Daftar dari router: Hotspot Active, Hosts, IP Bindings, Cookies. Pasangan: pages/hotspot/list.js */
$SPEC = [
    'hs_active' => ['Hotspot Active', '/ip/hotspot/active', 'Remove', 'link', ['user' => 'User', 'server' => 'Server', 'address' => 'Address', 'mac-address' => 'MAC Address', 'uptime' => 'Uptime', 'session-time-left' => 'Time Left', 'bytes-in' => 'Bytes In', 'bytes-out' => 'Bytes Out', 'login-by' => 'Login By', 'comment' => 'Comment']],
    'hs_hosts' => ['Hosts', '/ip/hotspot/host', 'Remove', 'router', ['mac-address' => 'MAC Address', 'address' => 'Address', 'to-address' => 'To Address', 'server' => 'Server', 'authorized' => 'Authorized', 'bypassed' => 'Bypassed', 'comment' => 'Comment']],
    'hs_bindings' => ['IP Bindings', '/ip/hotspot/ip-binding', 'Remove', 'lock', ['mac-address' => 'MAC Address', 'address' => 'Address', 'to-address' => 'To Address', 'server' => 'Server', 'type' => 'Type', 'comment' => 'Comment']],
    'hs_cookies' => ['Cookies', '/ip/hotspot/cookie', 'Remove', 'clock', ['user' => 'User', 'mac-address' => 'MAC Address', 'domain' => 'Domain', 'expires-in' => 'Expires In']],
];
$s = get('s');
if (!isset($SPEC[$s])) redirect('dashboard');
[$title, $path, $verb, $ic, $cols] = $SPEC[$s];
need_ros($title);
$TYPES = ['regular', 'bypassed', 'blocked'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    if ($act === 'add' && $s === 'hs_bindings') {
        $p = ['type' => in_array(post('type'), $TYPES, true) ? post('type') : 'bypassed'];
        foreach (['mac-address' => 'mac', 'address' => 'address', 'to-address' => 'to', 'comment' => 'comment'] as $k => $f) if (post($f) !== '') $p[$k] = post($f);
        if (post('server') !== '') $p['server'] = post('server');
        if (post('mac') === '' && post('address') === '') { flash('Isi MAC Address atau Address.', 'err'); back(); }
        if (rdo($path . '/add', $p)) flash('IP binding ditambahkan.');
    } elseif ($act === 'bind' && $s === 'hs_hosts') {
        $hh = rq('/ip/hotspot/host/print', ['?.id' => post('id'), '.proplist' => 'mac-address,address,server']);
        $blk = post('to') === 'blocked';
        if ($hh && rdo('/ip/hotspot/ip-binding/add', ['mac-address' => $hh[0]['mac-address'], 'type' => $blk ? 'blocked' : 'bypassed', 'comment' => $blk ? 'blocked dari Hosts' : 'bypass dari Hosts'])) flash($hh[0]['mac-address'] . ' dijadikan IP binding ' . ($blk ? 'blocked' : 'bypassed') . '.');
    } elseif ($act === 'type' && $s === 'hs_bindings') {
        if (in_array(post('to'), $TYPES, true) && rdo($path . '/set', ['.id' => post('id'), 'type' => post('to')])) flash('Type diubah ke ' . post('to') . '.');
    } else {
        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('strval', $_POST['ids']) : [];
        if (post('id') !== '') $ids = [post('id')];
        $n = rremove($path, $ids);
        if ($n) flash($n . ' item ' . ($s === 'hs_active' ? 'diputuskan dari Hotspot Active' : 'dihapus') . '.');
    }
    back();
}
$rows = rq($path . '/print', ['.proplist' => '.id,' . implode(',', array_keys($cols)) . ($s === 'hs_bindings' ? ',disabled' : '')]);
$servers = $s === 'hs_bindings' ? rq('/ip/hotspot/print', ['.proplist' => 'name']) : [];
$tot = count($rows);
page_head($title);
if ($s === 'hs_bindings') {
    echo '<details class="card addcard"' . ($rows ? '' : ' open') . '><summary class="cardhead">' . icon('plus') . '<strong>Add IP Binding</strong><span class="spacer"></span>' . icon('chev') . '</summary><div class="cardbody"><form method="post" class="addrow">' . csrf_field() . '<input type="hidden" name="act" value="add">';
    echo '<input name="mac" placeholder="MAC Address" aria-label="MAC Address" pattern="[0-9A-Fa-f]{2}(:[0-9A-Fa-f]{2}){5}" autocomplete="off"><input name="address" placeholder="Address (opsional)" aria-label="Address" autocomplete="off"><input name="to" placeholder="To Address (opsional)" aria-label="To Address" autocomplete="off">';
    echo '<select name="server" aria-label="Server"><option value="">all</option>' . implode('', array_map(function ($x) { return opt($x['name'], ''); }, $servers)) . '</select><select name="type" aria-label="Type"><option value="bypassed">bypassed</option><option value="regular">regular</option><option value="blocked">blocked</option></select><input name="comment" placeholder="Comment" aria-label="Comment" autocomplete="off"><button class="btn primary">' . icon('save') . 'Save</button></form></div></details>';
}
echo '<form method="post" id="ls-form">' . csrf_field() . '<input type="hidden" name="act" value="delete"><input type="hidden" name="to" value=""><section class="card">';
$sub = ['hs_active' => 'user yang sedang login', 'hs_hosts' => 'perangkat yang terlihat hotspot', 'hs_bindings' => 'aturan bypass / blokir', 'hs_cookies' => 'login otomatis tersimpan'][$s];
echo '<div class="cardhead">' . icon($ic) . '<div class="ttl"><strong>' . h($title) . '</strong><small>' . $tot . ' ' . $sub . '</small></div><div class="tools">';
echo '<button class="btn small bad" id="ls-bulk" onclick="this.form.act.value=\'delete\'" data-confirm="' . ($s === 'hs_active' ? 'Putuskan koneksi semua yang dicentang?' : 'Hapus semua yang dicentang?') . '">' . $verb . ' 0</button>' . ($rows ? '<input type="search" class="filter" placeholder="Cari…" data-filter="#tbl" aria-label="Filter">' : '') . '<a class="hl icon" href="' . h(url('list', ['s' => $s])) . '" title="Muat ulang" aria-label="Reload Data">' . icon('reload') . '</a></div></div><div class="cardbody">';
if (!$rows) echo '<div class="empty"><p class="emptytitle">' . ($s === 'hs_active' ? 'Belum ada user yang terhubung.' : 'Belum ada data.') . '</p></div>';
else {
    $two = function ($b, $sm, $mono) { return '<td class="two"><b' . ($mono ? ' class="mono"' : '') . '>' . ($b !== '' ? $b : '<span class="dash">—</span>') . '</b>' . ($sm !== '' ? '<small' . ($mono ? ' class="mono"' : '') . ' title="' . h(strip_tags($sm)) . '">' . $sm . '</small>' : '') . '</td>'; };
    $use = function ($bi, $bo) { return '<td class="use" data-v="' . (floatv($bi) + floatv($bo)) . '"><span><i>↓</i>' . bytes($bo) . '</span><span><i>↑</i>' . bytes($bi) . '</span></td>'; };
    $yes = function ($v, $t, $cls) { return $v === 'true' ? badge($t, $cls) . ' ' : ''; };
    $cmTd = function ($c) { return '<td class="cm"><span class="ell" title="' . h($c) . '">' . ($c !== '' ? h($c) : '<span class="dash">—</span>') . '</span></td>'; };
    $head = ['hs_active' => ['User', 'Alamat', 'Uptime', 'Pemakaian', 'Login'], 'hs_hosts' => ['Perangkat', 'To Address', 'Server', 'Status', 'Comment'], 'hs_bindings' => ['Perangkat', 'To Address', 'Server', 'Type', 'Comment'], 'hs_cookies' => ['User', 'MAC Address', 'Domain', 'Berlaku']][$s];
    echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable"><thead><tr><th class="chk nosort"><input type="checkbox" data-checkall aria-label="Pilih semua"></th>' . implode('', array_map(function ($x) { return '<th' . ($x === 'Pemakaian' || $x === 'Uptime' ? ' class="r"' : '') . '>' . $x . '</th>'; }, $head)) . '<th class="nosort"></th></tr></thead><tbody>';
    $uid = [];
    if ($s === 'hs_active') foreach (rq('/ip/hotspot/user/print', ['.proplist' => '.id,name']) as $u) $uid[$u['name']] = $u['.id'];
    foreach ($rows as $r) {
        $g = function ($k) use ($r) { return (string)($r[$k] ?? ''); };
        $off = $g('disabled') === 'true';
        $o = '<tr' . ($off ? ' class="off"' : '') . '><td class="chk"><input type="checkbox" name="ids[]" value="' . h($r['.id']) . '" aria-label="Pilih"></td>';
        if ($s === 'hs_active') {
            $lnk = isset($uid[$g('user')]) ? url('hs_generate', ['id' => $uid[$g('user')]]) : url('hs_generate', ['one' => 1]);
            $o .= $two('<a class="namelink" href="' . h($lnk) . '">' . h($g('user')) . '</a>', h($g('comment')), false);
            $o .= $two(h($g('address')), h($g('mac-address')), true);
            $o .= '<td class="two r" data-v="' . dur_secs($g('uptime')) . '"><b class="mono">' . h(dur_fmt($g('uptime'))) . '</b>' . ($g('session-time-left') !== '' ? '<small>sisa ' . h(dur_fmt($g('session-time-left'))) . '</small>' : '') . '</td>';
            $o .= $use($g('bytes-in'), $g('bytes-out'));
            $o .= '<td><span class="badge' . (strpos($g('login-by'), 'cookie') !== false ? '' : ' info') . '">' . h($g('login-by') !== '' ? $g('login-by') : '-') . '</span>' . ($g('server') !== '' && $g('server') !== 'all' ? '<small class="muted"> ' . h($g('server')) . '</small>' : '') . '</td>';
            $o .= '<td class="acts"><button class="icbtn bad" name="id" value="' . h($r['.id']) . '" title="Putuskan" aria-label="Putuskan ' . h($g('user')) . '" data-confirm="Putuskan koneksi ' . h($g('user')) . '?" onclick="this.form.act.value=\'delete\'">' . icon('out') . '</button></td></tr>';
            echo $o;
            continue;
        }
        if ($s === 'hs_cookies') {
            $o .= '<td class="key">' . h($g('user')) . '</td><td class="mono">' . h($g('mac-address')) . '</td><td>' . ($g('domain') !== '' ? h($g('domain')) : '<span class="dash">—</span>') . '</td><td class="mono" data-v="' . dur_secs($g('expires-in')) . '">' . h(dur_fmt($g('expires-in'))) . '</td>';
        } else {
            $o .= $two(h($g('mac-address') !== '' ? $g('mac-address') : $g('address')), $g('mac-address') !== '' && $g('address') !== '' ? h($g('address')) : '', true);
            $o .= '<td class="mono">' . ($g('to-address') !== '' ? h($g('to-address')) : '<span class="dash">—</span>') . '</td><td>' . h($g('server') !== '' ? $g('server') : 'all') . '</td>';
            if ($s === 'hs_hosts') { $st = $yes($g('authorized'), 'Login', 'ok') . $yes($g('bypassed'), 'Bypass', 'info'); $o .= '<td>' . ($st !== '' ? $st : '<span class="badge">Belum login</span>') . '</td>'; }
            else $o .= '<td>' . badge($g('type') !== '' ? $g('type') : 'regular', $g('type') === 'blocked' ? 'bad' : ($g('type') === 'bypassed' ? 'ok' : '')) . '</td>';
            $o .= $cmTd($g('comment'));
        }
        $btn = function ($label, $act, $to, $ask = '', $cls = '') use ($r) { return '<button' . ($cls !== '' ? ' class="' . $cls . '"' : '') . ' name="id" value="' . h($r['.id']) . '"' . ($ask !== '' ? ' data-confirm="' . h($ask) . '"' : '') . " onclick=\"this.form.act.value='" . $act . "';this.form.to.value='" . $to . "'\">" . h($label) . '</button>'; };
        $items = [];
        if ($s === 'hs_hosts' && $g('mac-address') !== '') {
            $items[] = $btn('Jadikan bypass', 'bind', 'bypassed', 'Buat IP binding bypassed untuk ' . $g('mac-address') . '? Perangkat ini bisa internet tanpa login.');
            $items[] = $btn('Blokir', 'bind', 'blocked', 'Blokir ' . $g('mac-address') . ' lewat IP binding?');
        }
        if ($s === 'hs_bindings') foreach ($TYPES as $t) if ($g('type') !== $t) $items[] = $btn('Ubah ke ' . $t, 'type', $t);
        $items[] = $btn('Hapus', 'delete', '', 'Hapus item ini?', 'danger');
        echo $o . '<td class="acts">' . row_menu($items) . '</td></tr>';
    }
    echo '</tbody></table></div><p class="count"><span data-count="#tbl">' . $tot . '</span> dari ' . $tot . ' item</p>';
}
echo "</div></section></form><script>(function(){var f=document.getElementById('ls-form'),b=document.getElementById('ls-bulk');if(!f||!b)return;var u=function(){setTimeout(function(){var n=f.querySelectorAll('tbody input[type=checkbox]:checked').length;b.classList.toggle('on',n>0);b.textContent=" . json_encode($verb) . "+' '+n},0)};f.addEventListener('change',u);f.addEventListener('click',u)})();</script>";
page_foot();
