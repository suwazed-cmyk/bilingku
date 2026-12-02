<?php
/** User List: daftar pengguna hotspot, saring per profil / kelompok cetak, cetak dan hapus massal. Pasangan: pages/hotspot/hs_users.js */
need_ros('User List');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hs_users_dirty();
    $act = post('act');
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('strval', $_POST['ids']) : [];
    if (post('id') !== '') $ids = [post('id')];
    if ($act === 'delete_expired') {
        $isD = function ($v) { return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $v); };
        if (!$isD(post('from')) || !$isD(post('to')) || post('from') > post('to')) { flash('Isi rentang tanggal habis dengan benar (Dari tidak boleh setelah Sampai).', 'err'); back(); }
    }
    if ($act === 'delete' || $act === 'delete_comment' || $act === 'delete_expired') {
        $all = rq('/ip/hotspot/user/print', ['.proplist' => '.id,name,comment,limit-uptime']);
        $names = [];
        if ($act === 'delete_expired') {
            // voucher kedaluwarsa: tanggal habis di comment sudah lewat (atau sudah dikunci 1s oleh Expire Monitor), di dalam rentang
            $ids = [];
            $nowS = date('Y-m-d H:i:s');
            foreach ($all as $u) {
                if (!preg_match('/^([a-z]{3}\/\d{2}\/\d{4}|\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})/', (string)($u['comment'] ?? ''), $m)) continue;
                $d = ros_date($m[1]);
                if ($d === '' || $d < post('from') || $d > post('to')) continue;
                if (!(in_array((string)($u['limit-uptime'] ?? ''), ['1s', '00:00:01'], true) || $d . ' ' . $m[2] < $nowS)) continue;
                $ids[] = $u['.id'];
                $names[$u['name']] = 1;
            }
        } elseif ($act === 'delete_comment') {
            $ids = [];
            foreach ($all as $u) if (($u['comment'] ?? '') === post('comment') && post('comment') !== '') { $ids[] = $u['.id']; $names[$u['name']] = 1; }
        } else foreach ($all as $u) if (in_array($u['.id'], $ids, true)) $names[$u['name']] = 1;
        $n = rremove('/ip/hotspot/user', $ids);
        $actIds = [];
        foreach (rq('/ip/hotspot/active/print', ['.proplist' => '.id,user']) as $a) if (isset($names[$a['user'] ?? ''])) $actIds[] = $a['.id'];
        rremove('/ip/hotspot/active', $actIds);
        $sch = [];
        foreach (rq('/system/scheduler/print', ['?comment' => 'bilingku-exp', '.proplist' => '.id,name']) as $s) if (isset($names[substr((string)$s['name'], 4)])) $sch[] = $s['.id'];
        rremove('/system/scheduler', $sch);
        flash($act === 'delete_expired' ? ($ids ? $n . ' voucher kedaluwarsa (habis ' . tgl(post('from')) . ' – ' . tgl(post('to')) . ') dihapus.' : 'Tidak ada voucher kedaluwarsa dengan tanggal habis ' . tgl(post('from')) . ' – ' . tgl(post('to')) . '.') : $n . ' voucher dihapus.');
        if ($act === 'delete_comment' || $act === 'delete_expired') redirect('hs_users');
    } elseif ($act === 'toggle' && $ids) {
        rdo('/ip/hotspot/user/set', ['.id' => $ids[0], 'disabled' => post('to') === 'yes' ? 'yes' : 'no']);
    } elseif ($act === 'reset' && $ids) {
        if (rdo('/ip/hotspot/user/reset-counters', ['.id' => $ids[0]])) flash('Pemakaian direset.');
    } elseif ($act === 'kick' && $ids) {
        $u = rq('/ip/hotspot/user/print', ['?.id' => $ids[0], '.proplist' => 'name']);
        if ($u) {
            rremove('/ip/hotspot/active', array_column(rq('/ip/hotspot/active/print', ['?user' => $u[0]['name'], '.proplist' => '.id']), '.id'));
            flash('Koneksi ' . $u[0]['name'] . ' diputuskan.');
        }
    }
    back();
}
$expOf = function ($cm) { return preg_match('/^([a-z]{3}\/\d{2}\/\d{4}|\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})( ([NR]))?/', (string)$cm, $m) ? [$m[1] . ' ' . $m[2], $m[4] ?? ''] : null; };
$used = function ($u) { return (string)($u['uptime'] ?? '') !== '' && dur_secs($u['uptime']) > 0; };
$isExp = function ($u) { return in_array((string)($u['limit-uptime'] ?? ''), ['1s', '00:00:01'], true); };
$fProfile = get('profile'); $fComment = get('comment'); $q = strtolower(get('q'));
$pg = max(1, intv(get('pg', '1')));
$per = in_array(intv(get('per')), [25, 50, 100, 200], true) ? intv(get('per')) : 50;
$f = in_array(get('f'), ['online', 'new', 'off', 'exp'], true) ? get('f') : '';

$users = hs_users_cached(HSU_PROPS, get('fresh') === '1');
$online = [];
foreach (rq('/ip/hotspot/active/print', ['.proplist' => 'user,address']) as $a) $online[$a['user'] ?? ''] = $a['address'] ?? '';
$legacy = [];
$lk = 'legacy_exp_' . router_id();
if (!isset($_SESSION[$lk])) $_SESSION[$lk] = rcount('/system/scheduler', ['?comment' => 'bilingku-exp']) > 0;
if ($_SESSION[$lk]) foreach (rq('/system/scheduler/print', ['?comment' => 'bilingku-exp', '.proplist' => 'name,next-run']) as $s) $legacy[substr((string)$s['name'], 4)] = $s['next-run'] ?? '';

$profiles = []; $comments = []; $rows = [];
$cnt = ['' => 0, 'online' => 0, 'new' => 0, 'off' => 0, 'exp' => 0];
foreach ($users as $u) {
    $pr = (string)($u['profile'] ?? ''); $c = (string)($u['comment'] ?? '');
    if ($pr !== '') $profiles[$pr] = 1;
    if ($c !== '' && !$expOf($c)) $comments[$c] = ($comments[$c] ?? 0) + 1;
    $isOn = isset($online[$u['name']]);
    $isNew = !$used($u) && !$expOf($c);
    $isDead = $isExp($u);
    $tags = ['' => true, 'online' => $isOn, 'new' => $isNew, 'off' => !$isOn && !$isNew && !$isDead, 'exp' => $isDead];
    foreach ($tags as $k => $v) if ($v) $cnt[$k]++;
    if (!$tags[$f]) continue;
    if ($fProfile !== '' && $pr !== $fProfile) continue;
    if ($fComment !== '' && $c !== $fComment) continue;
    if ($q !== '' && strpos(strtolower($u['name'] . ' ' . $c . ' ' . ($u['mac-address'] ?? '')), $q) === false) continue;
    $rows[] = $u;
}
$total = count($rows);
$pages = max(1, (int)ceil($total / $per));
$pg = min($pg, $pages);
$view = array_slice($rows, ($pg - 1) * $per, $per);
$qs = [];
foreach (['profile' => $fProfile, 'comment' => $fComment, 'q' => get('q'), 'f' => $f] as $k => $v) if ($v !== '') $qs[$k] = $v;
$without = function ($o, ...$ks) { foreach ($ks as $k) unset($o[$k]); return $o; };
if (in_array(get('export'), ['rsc', 'xlsx', 'csv'], true)) {
    $tag = preg_replace('/[^A-Za-z0-9_.-]+/', '-', trim(($fProfile !== '' ? $fProfile : 'all') . ($fComment !== '' ? '-' . $fComment : ''), '-'));
    $fn = preg_replace('/[^A-Za-z0-9_.-]/', '', 'users-' . (router()['name'] ?? 'router') . '-' . $tag . '-' . date('Ymd-His'));
    if (get('export') === 'rsc') {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fn . '.rsc"');
        $o = '# ' . count($rows) . ' hotspot user, ' . date('Y-m-d H:i') . "\n/ip hotspot user\n";
        foreach ($rows as $u) {
            $kv = ['server' => ($u['server'] ?? '') ?: 'all', 'name' => $u['name'], 'password' => $u['password'] ?? '', 'profile' => ($u['profile'] ?? '') ?: 'default'];
            $lu = (string)($u['limit-uptime'] ?? '');
            if (!in_array($lu, ['', '0s', '00:00:00'], true)) $kv['limit-uptime'] = $lu;
            if (floatv($u['limit-bytes-total'] ?? 0) > 0) $kv['limit-bytes-total'] = $u['limit-bytes-total'];
            if (($u['comment'] ?? '') !== '') $kv['comment'] = $u['comment'];
            $line = 'add';
            foreach ($kv as $k => $v) $line .= ' ' . $k . '="' . ros_str($v) . '"';
            $o .= $line . "\n";
        }
        echo $o;
        exit;
    }
    $data = array_map(function ($u) { return [($u['server'] ?? '') ?: 'all', $u['name'], $u['password'] ?? '', $u['profile'] ?? '', $u['mac-address'] ?? '', dur_fmt($u['uptime'] ?? ''), intv($u['bytes-in'] ?? 0), intv($u['bytes-out'] ?? 0), $u['limit-uptime'] ?? '', intv($u['limit-bytes-total'] ?? 0), $u['comment'] ?? '']; }, $rows);
    xlsx_send($fn . '.xlsx', ['Server', 'Name', 'Password', 'Profile', 'MAC Address', 'Uptime', 'Bytes In', 'Bytes Out', 'Limit Uptime', 'Limit Bytes Total', 'Comment'], $data);
}

page_head('User List');
$gd = $_SESSION['gen_done'] ?? null;
unset($_SESSION['gen_done']);
if ($gd) {
    $pu = function ($tpl, $qr) use ($gd) { return url('voucher_print', ['comment' => $gd['comment'], 'tpl' => $tpl, 'qr' => $qr]); };
    $r = [['Generate Code', $gd['code']], ['Date', $gd['date']]];
    if ($gd['note'] !== '') $r[] = ['Comment', $gd['note']];
    $r = array_merge($r, [['Profile', $gd['profile']], ['Validity', $gd['validity']], ['Time Limit', $gd['uptime']], ['Data Limit', $gd['data']], ['Price', $gd['price'] ? money($gd['price']) : '-'], ['Selling Price', $gd['sprice'] ? money($gd['sprice']) : '-'], ['Lock User', $gd['lock']], ['Qty', $gd['qty']]]);
    $o = '<dialog class="dlg gendlg" id="gendlg" aria-labelledby="gendlg-t"><div class="genhead">' . icon('ticket') . '<h3 id="gendlg-t">' . h($gd['code'] . ' - ' . $gd['date']) . '</h3><button type="button" class="genx" aria-label="Tutup" onclick="this.closest(\'dialog\').close()">×</button></div><p class="genok">' . h($gd['qty']) . ' voucher berhasil dibuat.</p><table class="gentbl"><tbody>';
    foreach ($r as [$k, $v]) $o .= '<tr><th>' . h($k) . '</th><td>' . h((string)$v) . '</td></tr>';
    $o .= '</tbody></table><div class="genfoot"><a class="btn primary" target="_blank" autofocus href="' . h($pu('default', 'no')) . '">' . icon('print') . 'Print</a><a class="btn" target="_blank" href="' . h($pu('default', 'yes')) . '">' . icon('print') . 'QR</a><a class="btn" target="_blank" href="' . h($pu('small', 'no')) . '">' . icon('print') . 'Small</a></div></dialog>';
    $o .= '<script>(function(){var d=document.getElementById("gendlg");if(d&&d.showModal){d.showModal();d.addEventListener("click",function(e){if(e.target===d)d.close();});}})();</script>';
    echo $o;
}
$tiles = [['', 'Total voucher', 'ticket', 'blue'], ['online', 'Sedang online', 'link', 'green'], ['new', 'Belum dipakai', 'wifi', 'gray'], ['exp', 'Expired', 'clock', 'amber']];
echo '<div class="stats">';
foreach ($tiles as [$k, $label, $ic, $col]) echo '<a class="stat ' . $col . ($k === $f ? ' on' : '') . '" href="' . h(url('hs_users', ($k === '' ? [] : ['f' => $k]) + $without($qs, 'f', 'pg'))) . '"><span class="si">' . icon($ic) . '</span><div><small>' . h($label) . '</small><b>' . number_format($cnt[$k], 0, ',', '.') . '</b></div></a>';
echo '</div>';

echo '<form method="post" id="hv-form">' . csrf_field() . '<input type="hidden" name="act" value="delete"><input type="hidden" name="to" value=""><section class="card">';
echo '<div class="cardhead">' . icon('ticket') . '<div class="ttl"><strong>Voucher</strong><small>' . number_format($total, 0, ',', '.') . ' voucher · data router ' . date('H:i:s', hs_users_at() ?: time()) . '</small></div><div class="tools">';
echo '<button class="btn small bad" id="hv-bulk" data-confirm="Hapus voucher yang dicentang?" data-comment="' . h($fComment) . '" data-total="' . $total . '">Remove 0</button>' . ($fComment !== '' ? '<input type="hidden" name="comment" value="' . h($fComment) . '">' : '');
echo '<a class="hl icon" href="' . h(url('hs_users', $qs + ['fresh' => 1])) . '" title="Ambil ulang dari router" aria-label="Reload Data">' . icon('reload') . '</a>';
echo '<button type="button" class="hl" data-open="#expdlg" title="Hapus voucher yang sudah kedaluwarsa">' . icon('clock') . 'Hapus Expired</button>';
if ($view) echo '<details class="xdd printdd"><summary class="hl" title="Cetak voucher yang dicentang, atau semua yang tampil">' . icon('print') . 'Print' . icon('chev') . '</summary><div class="xmenu"><div class="xhint">Yang dicentang, atau semua hasil saringan</div><button type="button" data-print="default" data-qr="no">Default<small>Kartu voucher standar</small></button><button type="button" data-print="default" data-qr="yes">QR<small>Voucher dengan kode QR</small></button><button type="button" data-print="small" data-qr="no">Small<small>Ringkas, cocok untuk thermal</small></button></div></details>';
echo '<details class="xdd"><summary class="hl">' . icon('down') . 'Export' . icon('chev') . '</summary><div class="xmenu"><a href="' . h(url('hs_users', $qs + ['export' => 'xlsx'])) . '">Excel (.xlsx)</a><a href="' . h(url('hs_users', $qs + ['export' => 'csv'])) . '">CSV</a><a href="' . h(url('hs_users', $qs + ['export' => 'rsc'])) . '">Script MikroTik (.rsc)</a></div></details>';
echo '<a class="hl" href="' . h(url('hs_generate', ['one' => 1])) . '">' . icon('user') . 'Add User</a><a class="hl pri" href="' . h(url('hs_generate', $fProfile !== '' ? ['profile' => $fProfile] : [])) . '">' . icon('plus') . 'Generate</a></div></div>';
echo '<div class="cardbody"><div class="hsfilter"><input type="search" class="filter" form="hv-search" name="q" id="hv-q" value="' . h(get('q')) . '" placeholder="Cari nama, comment, MAC…" title="Menyaring sambil mengetik; tekan Enter untuk mencari di semua voucher" aria-label="Search"' . ($view ? ' data-filter="#tbl"' : '') . '>';
$base = $without($qs, 'profile', 'pg');
echo '<select aria-label="Profile" onchange="location.href=this.value"' . ($fProfile !== '' ? ' class="active"' : '') . '><option value="' . h(url('hs_users', $base)) . '">Semua profil</option>';
foreach (ksorted($profiles) as $k) echo '<option value="' . h(url('hs_users', ['profile' => $k] + $base)) . '"' . ($k === $fProfile ? ' selected' : '') . '>' . h($k) . '</option>';
echo '</select>';
$base = $without($qs, 'comment', 'pg');
echo '<select aria-label="Comment" onchange="location.href=this.value"' . ($fComment !== '' ? ' class="active"' : '') . '><option value="' . h(url('hs_users', $base)) . '">Semua comment</option>';
foreach (ksorted($comments, true) as $k) echo '<option value="' . h(url('hs_users', ['comment' => $k] + $base)) . '"' . ($k === $fComment ? ' selected' : '') . '>' . h($k . ' (' . $comments[$k] . ')') . '</option>';
echo '</select>';
$base = $without($qs, 'f', 'pg');
echo '<select aria-label="Status" onchange="location.href=this.value"' . ($f !== '' ? ' class="active"' : '') . '>';
foreach (['' => 'Semua status', 'online' => 'Online', 'new' => 'Belum dipakai', 'off' => 'Offline', 'exp' => 'Expired'] as $k => $v) echo '<option value="' . h(url('hs_users', ($k === '' ? [] : ['f' => $k]) + $base)) . '"' . ($k === $f ? ' selected' : '') . '>' . h($v) . ' (' . $cnt[$k] . ')</option>';
echo '</select>';
if ($qs) echo '<a class="btn small ghost" href="' . h(url('hs_users')) . '">' . icon('minus') . 'Hapus saringan</a>';
echo '</div>';
if (!$view) {
    echo '<div class="empty"><p class="emptytitle">' . ($qs ? 'Tidak ada voucher yang cocok dengan saringan ini.' : 'Belum ada voucher.') . '</p>' . (!$qs ? '<p><a class="btn primary" href="' . h(url('hs_generate')) . '">Generate voucher</a></p>' : '') . '</div>';
} else {
    echo '<div class="tablewrap"><table id="tbl" class="grid-t sortable" data-no-start="' . (($pg - 1) * $per) . '"><thead><tr><th class="chk nosort"><input type="checkbox" data-checkall aria-label="Pilih semua"></th><th>Nama</th><th>Profil</th><th>Status</th><th class="r">Uptime</th><th class="r">Pemakaian</th><th>Comment</th><th class="nosort"></th></tr></thead><tbody>';
    foreach ($view as $u) {
        $off = ($u['disabled'] ?? '') === 'true';
        $n = $u['name'];
        $on = isset($online[$n]);
        $cm = (string)($u['comment'] ?? '');
        $ex = $expOf($cm);
        $dead = $isExp($u);
        $isNew = !$used($u) && !$ex;
        $st = $off ? badge('Disabled', 'warn') : ($on ? '<span class="badge ok" title="' . h($online[$n]) . '">Online</span>' : ($dead ? badge('Expired', 'bad') : ($isNew ? badge('Baru', 'info') : '<span class="badge">Offline</span>')));
        $secs = dur_secs($u['uptime'] ?? '');
        $bi = floatv($u['bytes-in'] ?? 0); $bo = floatv($u['bytes-out'] ?? 0);
        echo '<tr data-href="' . h(url('hs_generate', ['id' => $u['.id']])) . '"' . ($off || $dead ? ' class="off"' : '') . '>';
        echo '<td class="chk"><input type="checkbox" name="ids[]" value="' . h($u['.id']) . '" aria-label="Pilih ' . h($n) . '"></td>';
        echo '<td class="two" data-v="' . h($n) . '"><b class="mono"><a class="namelink" href="' . h(url('hs_generate', ['id' => $u['.id']])) . '">' . h($n) . '</a></b>' . ((($u['server'] ?? '') ?: 'all') !== 'all' ? '<small>' . h($u['server']) . '</small>' : (!empty($u['mac-address']) ? '<small class="mono">' . h($u['mac-address']) . '</small>' : '')) . '</td>';
        echo '<td>' . h($u['profile'] ?? '') . '</td><td>' . $st . '</td><td class="r mono" data-v="' . $secs . '">' . ($secs ? h(dur_fmt($u['uptime'])) : '<span class="dash">—</span>') . '</td>';
        echo '<td class="use" data-v="' . ($bi + $bo) . '">' . ($bi + $bo ? '<span><i>↓</i>' . bytes($bo) . '</span><span><i>↑</i>' . bytes($bi) . '</span>' : '<span class="dash">—</span>') . '</td>';
        echo '<td class="cm" data-v="' . h($ex ? ros_date($ex[0]) . substr($ex[0], -8) : $cm) . '">' . ($cm !== '' ? '<a class="cmflt" href="' . h(url('hs_users', ['comment' => $cm])) . '" title="Saring comment ini" aria-label="Saring comment ' . h($cm) . '">' . icon('search') . '</a>' : '') . '<span class="ell" title="' . h($cm) . '">' . h($cm) . '</span>' . (!$ex && !empty($legacy[$n]) ? ' <span class="muted">(habis ' . h($legacy[$n]) . ')</span>' : '') . '</td>';
        echo '<td class="acts">' . row_menu(['<a href="' . h(url('hs_generate', ['id' => $u['.id']])) . '">Edit</a>', '<a target="_blank" href="' . h(url('voucher_print', ['user' => $n, 'qr' => 'no'])) . '">Print</a>', '<a target="_blank" href="' . h(url('voucher_print', ['user' => $n, 'qr' => 'yes'])) . '">Print QR</a>', $on ? '<button name="id" value="' . h($u['.id']) . '" onclick="this.form.act.value=\'kick\'">Remove Active</button>' : '', '<button name="id" value="' . h($u['.id']) . '" onclick="this.form.act.value=\'toggle\';this.form.to.value=\'' . ($off ? 'no' : 'yes') . '\'">' . ($off ? 'Enable' : 'Disable') . '</button>', '<button name="id" value="' . h($u['.id']) . '" onclick="this.form.act.value=\'reset\'">Reset counters</button>', '<button class="danger" name="id" value="' . h($u['.id']) . '" data-confirm="Hapus voucher ' . h($n) . '?" onclick="this.form.act.value=\'delete\'">Remove</button>']) . '</td></tr>';
    }
    echo '</tbody></table></div>' . pager_html($total, $pg, $per, function ($p, $s) use ($qs) { return url('hs_users', ['pg' => $p, 'per' => $s] + $qs); });
}
echo '</div></section></form><form method="get" id="hv-search"><input type="hidden" name="p" value="hs_users">' . (cur_session() !== '' ? '<input type="hidden" name="session" value="' . h(cur_session()) . '">' : '');
foreach ($without($qs, 'q', 'pg') as $k => $v) echo '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
echo '</form>';
$t0 = date('Y-m-d');
echo '<dialog id="expdlg" class="dlg"><form method="post">' . csrf_field() . '<input type="hidden" name="act" value="delete_expired"><div class="cardhead">' . icon('clock') . '<strong>Hapus voucher expired</strong><span class="spacer"></span><button type="button" class="x" data-close title="Tutup" aria-label="Tutup">&times;</button></div><div class="cardbody">';
echo '<p class="hint">Menghapus voucher yang masa aktifnya sudah habis, berdasarkan tanggal habisnya. Saat ini ada ' . $cnt['exp'] . ' voucher berstatus Expired.</p>';
echo '<div class="frow"><label for="ex_from">Habis dari</label><input id="ex_from" type="date" name="from" value="' . h(date_add_days($t0, -30)) . '" max="' . h($t0) . '" required></div><div class="frow"><label for="ex_to">Sampai</label><input id="ex_to" type="date" name="to" value="' . h($t0) . '" max="' . h($t0) . '" required></div>';
echo '<div class="btnrow" role="group" aria-label="Pilihan cepat">' . implode('', array_map(function ($x) use ($t0) { return '<button type="button" class="chip" data-exfrom="' . h(date_add_days($t0, -$x[0])) . '">' . $x[1] . '</button>'; }, [[7, '7 hari'], [30, '30 hari'], [90, '3 bulan'], [3650, 'Semua']])) . '</div>';
echo '<p class="hint">Riwayat penjualannya tetap ada di Report. Voucher yang belum habis tidak ikut terhapus.</p><div class="btnrow formfoot"><span class="spacer"></span><button type="button" class="btn" data-close>Batal</button><button class="btn bad" data-confirm="Hapus voucher expired dalam rentang ini dari router?" data-ok="Ya, hapus">' . icon('trash') . 'Hapus</button></div></div></form></dialog>';
echo "<script>document.querySelectorAll('[data-exfrom]').forEach(function(b){b.addEventListener('click',function(){document.getElementById('ex_from').value=b.dataset.exfrom;document.getElementById('ex_to').value=" . json_encode($t0) . "})});</script>";
$flt = [];
foreach (['comment' => $fComment, 'profile' => $fProfile, 'q' => get('q'), 'f' => $f] as $k => $v) if ($v !== '') $flt[$k] = $v;
echo "<script>(function(){var f=document.getElementById('hv-form'),b=document.getElementById('hv-bulk');if(!f||!b)return;var cm=b.dataset.comment||'',tot=b.dataset.total||'0';var picked=function(){return f.querySelectorAll('tbody input[type=checkbox]:checked').length};b.addEventListener('click',function(){var n=picked();f.act.value=n||!cm?'delete':'delete_comment';b.dataset.confirm=n||!cm?'Hapus '+n+' voucher yang dicentang?':'Hapus semua '+tot+' voucher dengan comment '+cm+'?'});var flt=" . json_encode((object)$flt) . ";document.querySelectorAll('[data-print]').forEach(function(btn){btn.addEventListener('click',function(){var d=btn.closest('details');if(d)d.removeAttribute('open');var all=Array.prototype.slice.call(f.querySelectorAll('tbody input[name=\"ids[]\"]'));var boxes=all.filter(function(c){return c.closest('tr').style.display!=='none'});var pick=boxes.filter(function(c){return c.checked});if(!pick.length&&Object.keys(flt).length&&boxes.length===all.length){var qs=Object.keys(flt).map(function(k){return k+'='+encodeURIComponent(flt[k])}).join('&');window.open(" . json_encode(url('voucher_print')) . "+'&'+qs+'&tpl='+btn.dataset.print+'&qr='+btn.dataset.qr,'_blank');return}if(!pick.length)pick=boxes;if(!pick.length)return;var pf=document.createElement('form');pf.method='post';pf.target='_blank';pf.action=" . json_encode(url('voucher_print')) . "+'&tpl='+btn.dataset.print+'&qr='+btn.dataset.qr;var add=function(n,v){var i=document.createElement('input');i.type='hidden';i.name=n;i.value=v;pf.appendChild(i)};add('_t',f.querySelector('input[name=_t]').value);add('act','print');pick.forEach(function(c){add('ids[]',c.value)});document.body.appendChild(pf);pf.submit();pf.remove()})});var q=document.getElementById('hv-q');if(q)q.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();document.getElementById('hv-search').submit()}});var u=function(){setTimeout(function(){var n=picked();b.classList.toggle('on',n>0||cm!=='');b.textContent=n||!cm?'Remove '+n:'Remove by Comment'},0)};u();f.addEventListener('change',u);f.addEventListener('click',u)})();</script>";
page_foot();
