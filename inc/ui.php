<?php
/**
 * Tampilan (sama dengan versi Node.js 4.x): ikon, menu samping, bar atas, judul + breadcrumb, pemberitahuan,
 * dan komponen kecil (tombol, pilihan, halaman tabel). Pasangan berkas: lib/core.js bagian "tampilan".
 */

const ICONS = [
    'dash' => 'M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z',
    'search' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-4.3-4.3',
    'wifi' => 'M2 9a15 15 0 0 1 20 0M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 20h.01',
    'ppp' => 'M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4M6 16v-4h12v4',
    'money' => 'M3 6h18v12H3zM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z',
    'report' => 'M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3',
    'log' => 'M4 6h16M4 12h16M4 18h10',
    'gear' => 'M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
    'router' => 'M3 14h18v6H3zM7 17h.01M11 17h.01M12 14V8M8.5 6.5a5 5 0 0 1 7 0',
    'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20a8 8 0 0 1 16 0',
    'pie' => 'M11 4v9h9A9 9 0 1 1 11 4zM15 3.5A8 8 0 0 1 20.5 9H15z',
    'link' => 'M9 15l6-6M10 6l1-1a5 5 0 0 1 7 7l-1 1M14 18l-1 1a5 5 0 0 1-7-7l1-1',
    'ticket' => 'M3 7h18v4a2 2 0 0 0 0 4v2H3v-2a2 2 0 0 0 0-4zM10 7v10',
    'edit' => 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
    'minus' => 'M5 12h14',
    'trash' => 'M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3',
    'plus' => 'M12 5v14M5 12h14',
    'lock' => 'M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3',
    'unlock' => 'M6 11h12v9H6zM8 11V8a4 4 0 0 1 7.5-2',
    'reload' => 'M20 12a8 8 0 1 1-2.3-5.7M20 4v5h-5',
    'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
    'chev' => 'M6 9l6 6 6-6',
    'save' => 'M5 4h11l3 3v13H5zM8 4v5h7V4M8 20v-6h8v6',
    'clock' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2',
    'chip' => 'M7 7h10v10H7zM10 3v4M14 3v4M10 17v4M14 17v4M3 10h4M3 14h4M17 10h4M17 14h4',
    'pulse' => 'M3 12h4l2-6 4 12 2-6h6',
    'out' => 'M10 4H5v16h5M14 8l4 4-4 4M9 12h9',
    'info' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 11v6M12 7.5h.01',
    'print' => 'M7 9V3h10v6M7 17H4v-8h16v8h-3M7 13h10v8H7zM17 12h.01',
    'phone' => 'M5 3h4l2 5-3 2a12 12 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z',
    'down' => 'M12 4v12M6 11l6 6 6-6M5 20h14',
    'up' => 'M12 20V8M6 13l6-6 6 6M5 4h14',
    'cal' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
    'bell' => 'M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4',
    'pool' => 'M4 6h16M4 12h16M4 18h16M8 3v18M16 3v18',
    'menu' => 'M4 6h16M4 12h16M4 18h16',
    'chevr' => 'M9 6l6 6-6 6',
];

function icon($n)
{
    return '<svg class="ic" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . (ICONS[$n] ?? '') . '"/></svg>';
}

function nav_items()
{
    // ['@', 'LABEL'] = judul kelompok menu
    if (!isset(routers()[$_SESSION['rid'] ?? ''])) return [['@', 'Router'], ['router', 'Daftar Router', 'routers', ['add' => '', 'edit' => '']], ['plus', 'Tambah Router', 'routers', ['add' => '1']], ['@', 'Panel'], ['gear', 'Admin Settings', 'settings', []], ['bell', 'Notifikasi Telegram', 'telegram', []], ['info', 'About', 'about', []]];
    return [
        ['@', 'Utama'],
        ['dash', 'Dashboard', 'dashboard', []],
        ['@', 'Hotspot'],
        ['ticket', 'Voucher', [['log', 'User List', 'hs_users', []], ['plus', 'Add User', 'hs_generate', ['one' => '1']], ['plus', 'Generate', 'hs_generate', ['one' => '', 'id' => '']]]],
        ['pie', 'User Profile', [['log', 'Profile List', 'hs_profiles', ['add' => '']], ['plus', 'Add Profile', 'hs_profiles', ['add' => '1']]]],
        ['link', 'Hotspot Active', 'list', ['s' => 'hs_active']],
        ['router', 'Hosts', 'list', ['s' => 'hs_hosts']],
        ['lock', 'IP Bindings', 'list', ['s' => 'hs_bindings']],
        ['clock', 'Cookies', 'list', ['s' => 'hs_cookies']],
        ['@', 'PPP'],
        ['user', 'PPP User', 'ppp_secrets', []],
        ['pie', 'PPP Profiles', 'ppp_profiles', []],
        ['link', 'PPP Active', 'list', ['s' => 'ppp_active']],
        ['money', 'PPP Payment', 'ppp_payment', []],
        ['@', 'Laporan & Sistem'],
        ['report', 'Report', 'report', []],
        ['log', 'Log', 'log', []],
        ['pool', 'IP Pool', 'ip_pools', []],
        ['chip', 'System', [['clock', 'Scheduler', 'system', ['s' => 'scheduler']], ['pulse', 'Netwatch', 'system', ['s' => 'netwatch']], ['reload', 'Reboot', 'system', ['s' => 'reboot']]]],
        ['@', 'Pengaturan'],
        ['gear', 'Settings', [['router', 'Router', 'routers', []], ['gear', 'Admin Settings', 'settings', []], ['bell', 'Notifikasi Telegram', 'telegram', []], ['edit', 'Template Editor', 'template', []], ['save', 'Upload Logo', 'uplogo', []]]],
        ['info', 'About', 'about', []],
    ];
}

function flashes()
{
    if (empty($_SESSION['flash'])) return '';
    $o = '';
    foreach ($_SESSION['flash'] as $f) {
        $o .= '<div class="msg ' . h($f[0]) . '" role="status"><span>' . h($f[1]) . '</span>';
        if (!empty($f[2])) $o .= '<a class="msglink" target="_blank" href="' . h($f[2][1]) . '">' . h($f[2][0]) . '</a>';
        $o .= '</div>';
    }
    unset($_SESSION['flash']);
    return $o;
}

const THEME_SNIPPET = '<script>try{var t=localStorage.getItem("bk-theme");if(t==="dark"||t==="light")document.documentElement.setAttribute("data-theme",t)}catch(e){}</script>';

function html_head($title)
{
    return '<!doctype html><html lang="id" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="google" content="notranslate"><link rel="icon" type="image/svg+xml" href="assets/favicon.svg">' . THEME_SNIPPET . '<title>' . h($title) . ' — ' . h(app_name()) . '</title><link rel="stylesheet" href="' . asset_url('bk.css') . '"></head>';
}

function page_head($title, $actions = '', $back = null)
{
    $parent = ['ppp_pay' => 'ppp_secrets', 'ppp_user' => 'ppp_secrets'];
    $p = get('p', 'dashboard');
    if (isset($parent[$p])) $p = $parent[$p];
    if ($p === 'hs_generate' && get('id') !== '') $p = 'hs_users';
    $rs = routers();
    $r = isset($rs[$_SESSION['rid'] ?? '']) ? router() : null;
    $on = function ($it) use ($p) {
        if ($it[2] !== $p) return false;
        foreach ($it[3] as $k => $v) if (get($k) !== (string)$v) return false;
        return true;
    };
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: SAMEORIGIN');
    echo html_head($title), '<body class="v4 pg-' . preg_replace('/[^a-z0-9_]/', '', preg_replace('#^.*/#', '', (string)($GLOBALS['PAGE_FILE'] ?? get('p')))) . '">';
    echo '<input type="checkbox" id="navtoggle" hidden><label for="navtoggle" class="scrim" aria-hidden="true"></label>';
    echo '<aside class="side"><a class="brand" href="' . h(url()) . '"><b>' . icon('wifi') . '</b><span>' . h(app_name()) . '<small>Billing &amp; Hotspot</small></span></a>';
    echo '<nav aria-label="Menu utama">';
    $trail = [];
    $draw = function ($items, $path, $sub = false) use (&$draw, &$trail, $on) {
        $o = '';
        $any = false;
        $section = '';
        foreach ($items as $it) {
            if ($it[0] === '@') {
                $section = $it[1];
                $o .= '<div class="navlbl">' . h($it[1]) . '</div>';
                continue;
            }
            $here = array_merge($path, $section !== '' && !$sub ? [$section] : [], [$it[1]]);
            if (is_array($it[2])) {
                [$inner, $open] = $draw($it[2], $here, true);
                $any = $any || $open;
                $o .= '<details class="navgrp' . ($sub ? ' navsub' : '') . '"' . ($open ? ' open' : '') . '><summary>' . icon($it[0]) . '<span>' . h($it[1]) . '</span>' . icon('chev') . '</summary>' . $inner . '</details>';
            } else {
                $act = $on($it);
                if ($act && !$trail) $trail = $here;
                $any = $any || $act;
                $q = [];
                foreach ($it[3] as $k => $v) if ((string)$v !== '') $q[$k] = $v;
                $o .= '<a href="' . h(url($it[2], $q)) . '"' . ($act ? ' class="on" aria-current="page"' : '') . '>' . ($sub ? '' : icon($it[0])) . '<span>' . h($it[1]) . '</span></a>';
            }
        }
        return [$o, $any];
    };
    echo $draw(nav_items(), [])[0];
    echo '</nav><div class="sidefoot">' . h(app_name()) . ' v' . APP_VER . '</div></aside>';
    echo '<main><header class="topbar"><label for="navtoggle" class="burger" aria-label="Buka atau tutup menu">' . icon('menu') . '</label>';
    echo '<div class="msearch">' . icon('search') . '<input type="search" id="msearch" placeholder="Cari menu…" autocomplete="off" aria-label="Cari menu"><div class="msres" id="msres" hidden></div></div><span class="spacer"></span>';
    echo '<button type="button" class="themebtn" id="themebtn" title="Tampilan gelap / terang" aria-label="Ganti tampilan gelap atau terang"><svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>';
    echo notif_html();
    if ($rs) {
        $state = $r ? ros(false, true) : null;
        if ($state === null && $r) $state = ros_last();
        $rpCls = $state === null ? '' : ($state ? 'up' : 'down');
        $rpStt = $state === null ? 'Status belum diketahui' : ($state ? 'Terhubung' : 'Tidak terhubung');
        $rpCur = $r ? $r['name'] : 'Pilih router';
        $o = '<details class="rpick"><summary title="' . h($rpCur . ' — ' . $rpStt) . '" aria-label="Router yang dipakai: ' . h($rpCur) . '"><span class="dot ' . $rpCls . '"></span><b>' . h($rpCur) . '</b>' . icon('chev') . '</summary><div class="rpicklist"><div class="rpickhead">Pilih Router</div><form method="post" action="' . h(url('routers')) . '">' . csrf_field() . '<input type="hidden" name="act" value="select"><input type="hidden" name="back" value="' . h($_SERVER['QUERY_STRING'] ?? '') . '">';
        foreach ($rs as $rpId => $rpX) {
            $rpOn = $r && $r['id'] === (string)$rpId;
            $o .= '<button type="submit" name="id" value="' . h($rpId) . '" class="ritem' . ($rpOn ? ' on' : '') . '"' . ($rpOn ? ' aria-current="true"' : '') . '><span class="rico">' . icon('router') . '</span><span class="rtxt"><b>' . h($rpX['name'] ?? '') . '</b><small>' . h(($rpX['hotspot_name'] ?? '') !== '' ? $rpX['hotspot_name'] : 'Hotspot Name belum diisi') . ($rpOn ? ' · ' . h($rpStt) : '') . '</small></span>' . ($rpOn ? '<span class="rchk" aria-hidden="true">✓</span>' : '') . '</button>';
        }
        echo $o . '</form><a class="rpickfoot" href="' . h(url('routers')) . '">' . icon('gear') . 'Kelola Router</a></div></details>';
    }
    $who = (string)($_SESSION['auth'] ?? '');
    echo '<details class="umenu"><summary title="Akun" aria-label="Akun">' . icon('user') . '<b>' . h($who) . '</b>' . icon('chev') . '</summary><div class="umenulist"><div class="umhead">Masuk sebagai<b>' . h($who) . '</b></div><a class="ritem" href="' . h(url('settings')) . '">' . icon('gear') . '<span>Admin Settings</span></a><form method="post" action="' . h(url('login')) . '">' . csrf_field() . '<button name="act" value="logout" class="ritem out">' . icon('out') . '<span>Keluar</span></button></form></div></details>';
    echo '</header>';
    $crumbs = $back ? [[$back[0], $back[1]], [$title, '']] : ($trail ? array_map(function ($t) { return [$t, '']; }, $trail) : [[$title, '']]);
    if (!$back && $trail && end($trail) !== $title) $crumbs[] = [$title, ''];
    echo '<div class="content"><div class="pagehead"><h1>' . h($title) . '</h1>' . ($actions !== '' ? '<div class="pageactions">' . $actions . '</div>' : '') . '<nav class="bcrumb" aria-label="Breadcrumb"><a href="' . h(url()) . '">' . icon('dash') . '</a>';
    foreach ($crumbs as [$t, $u]) echo icon('chevr') . ($u ? '<a href="' . h($u) . '">' . h($t) . '</a>' : '<span>' . h($t) . '</span>');
    echo '</nav></div>' . flashes();
}

function page_foot()
{
    echo '</div></main><script src="' . asset_url('app.js') . '"></script><script src="' . asset_url('app3.js') . '"></script><script src="' . asset_url('bk.js') . '"></script></body></html>';
}

function row_menu($items)
{
    $items = array_values(array_filter($items));
    if (!$items) return '';
    return '<details class="menu"><summary aria-label="Aksi lain"><i></i></summary><div class="menulist">' . implode('', $items) . '</div></details>';
}

function need_ros($title)
{
    $a = ros();
    if ($a) return $a;
    page_head($title);
    $err = $GLOBALS['ROS_ERR'] ?? '' ?: 'Router tidak terhubung';
    echo '<div class="empty"><p class="emptytitle">' . h($err) . '</p>';
    if (router()) echo '<p>Periksa: service <em>api</em> aktif di router (IP &rarr; Services), alamat dan port bisa dijangkau dari server ini, serta nama pengguna dan kata sandi benar.</p>';
    echo '<p><a class="btn" href="' . h(url('routers')) . '">Periksa router</a></p></div>';
    page_foot();
    exit;
}

function opt($val, $cur, $label = null)
{
    return '<option value="' . h($val) . '"' . ((string)$val === (string)($cur ?? '') ? ' selected' : '') . '>' . h($label === null ? $val : $label) . '</option>';
}

function badge($text, $cls = '') { return '<span class="badge ' . $cls . '">' . h($text) . '</span>'; }

function confirm_btn($label, $act, $fields, $ask = '', $cls = 'linkbtn')
{
    $o = '<form method="post" class="inline"' . ($ask !== '' ? ' data-confirm="' . h($ask) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="' . h($act) . '">';
    foreach ($fields as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $o . '<button class="' . $cls . '">' . h($label) . '</button></form>';
}

function icon_btn($ic, $title, $act, $fields, $ask = '', $cls = '')
{
    $o = '<form method="post" class="inline"' . ($ask !== '' ? ' data-confirm="' . h($ask) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="' . h($act) . '">';
    foreach ($fields as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $o . '<button class="icbtn ' . $cls . '" title="' . h($title) . '" aria-label="' . h($title) . '">' . icon($ic) . '</button></form>';
}

function pager_html($total, $pg, $per, callable $link, array $sizes = [25, 50, 100, 200])
{
    $pages = $per > 0 ? max(1, (int)ceil($total / $per)) : 1;
    $pg = max(1, min($pg, $pages));
    $a = $total ? ($pg - 1) * $per + 1 : 0;
    $b = min($total, $pg * $per);
    $nf = function ($n) { return number_format($n, 0, ',', '.'); };
    $o = '<div class="pgbar"><div class="pginfo"><span>' . ($total ? $nf($a) . '-' . $nf($b) . ' dari ' . $nf($total) . ' item' : '0 item') . '</span><select class="pgsize" aria-label="Baris per halaman" onchange="location.href=this.value">';
    foreach ($sizes as $s) $o .= '<option value="' . h($link(1, $s)) . '"' . ($s === $per ? ' selected' : '') . '>' . $s . '</option>';
    $o .= '</select></div><nav class="pgnav" aria-label="Halaman tabel">';
    $btn = function ($p, $label, $aria, $dis, $on = false) use ($link, $per) {
        if ($dis) return '<span class="pgb dis" aria-hidden="true">' . $label . '</span>';
        return '<a class="pgb' . ($on ? ' on' : '') . '" href="' . h($link($p, $per)) . '" aria-label="' . $aria . '"' . ($on ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    };
    $o .= $btn(1, '«', 'Halaman pertama', $pg <= 1) . $btn($pg - 1, '‹', 'Halaman sebelumnya', $pg <= 1);
    $s = max(1, min($pg - 2, $pages - 4));
    $e = min($pages, $s + 4);
    for ($i = $s; $i <= $e; $i++) $o .= $btn($i, (string)$i, 'Halaman ' . $i, false, $i === $pg);
    $o .= $btn($pg + 1, '›', 'Halaman berikutnya', $pg >= $pages) . $btn($pages, '»', 'Halaman terakhir', $pg >= $pages);
    return $o . '</nav></div>';
}


/** Popup "Add IP Pool". $ajax = simpan tanpa meninggalkan halaman (dipakai di form profil). */
function pool_dialog($ajax = false)
{
    return '<dialog id="pooldlg" class="dlg"><form method="post" action="' . h(url('ip_pools')) . '"' . ($ajax ? ' data-poolajax="#p_remote"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="save">' . ($ajax ? '<input type="hidden" name="ajax" value="1">' : '') . '<div class="cardhead">' . icon('dash') . '<strong>Add IP Pool</strong><span class="spacer"></span><button type="button" class="x" data-close title="Tutup" aria-label="Tutup">&times;</button></div>' . '<div class="cardbody"><p class="msg err" hidden></p>' . '<div class="frow"><label for="d_pname">Name</label><input id="d_pname" name="name" required pattern="[A-Za-z0-9_.\-]+" placeholder="pool-pppoe" autocomplete="off"></div>' . '<div class="frow"><label for="d_pranges">Ranges</label><input id="d_pranges" name="ranges" required placeholder="192.168.22.10-192.168.22.250" autocomplete="off"></div>' . '<div class="frow"><label for="d_pcmt">Comment</label><input id="d_pcmt" name="comment" autocomplete="off"></div>' . '<div class="btnrow" style="margin:.9rem 0 0"><button class="btn primary">' . icon('save') . 'Save</button><button type="button" class="btn ghost" data-close>Cancel</button></div>' . '</div></form></dialog>';
}

/** Daftar pemberitahuan: [judul, isi, HTML aksi]. */
function notif_items()
{
    $it = [];
    if (!router()) return $it;
    if (ppp_sched_ok() === false) {
        $it[] = ['Scheduler PPP belum terpasang', 'Router ini belum punya scheduler ' . ppp_sched_name() . ' (atau namanya belum sesuai nama panel). Tanpa itu, secret yang lewat tanggal tidak dipindahkan ke Isolir Profile. Scheduler dibuat otomatis saat Anda menyimpan secret, atau klik tombol di bawah.', '<form method="post" action="' . h(url('ppp_secrets')) . '">' . csrf_field() . '<button class="btn small primary" name="act" value="mksched">Create Scheduler</button></form>'];
    }
    $late = 0;
    $soon = 0;
    foreach (customers() as $c) {
        $st = bill_state($c);
        if ($st[0] === 'late') $late++;
        elseif ($st[0] === 'soon' || $st[0] === 'grace') $soon++;
    }
    if ($late) $it[] = ['Pelanggan menunggak', $late . ' pelanggan PPP sudah lewat Jatuh Tempo dan masuk Isolir Profile.', '<a class="btn small" href="' . h(url('ppp_secrets', ['f' => 'late'])) . '">View</a>'];
    if ($soon) $it[] = ['Segera jatuh tempo', $soon . ' pelanggan PPP jatuh tempo dalam 7 hari.', '<a class="btn small" href="' . h(url('ppp_secrets', ['f' => 'soon'])) . '">View</a>'];
    return $it;
}

function notif_html()
{
    $it = notif_items();
    $n = count($it);
    $o = '<details class="notif"><summary title="Pemberitahuan" aria-label="Pemberitahuan' . ($n ? ', ' . $n . ' baru' : '') . '">' . icon('bell') . ($n ? '<b>' . $n . '</b>' : '') . '</summary><div class="notiflist"><div class="notifhead">Pemberitahuan</div>';
    if (!$n) $o .= '<div class="nitem"><p class="muted">Tidak ada pemberitahuan.</p></div>';
    foreach ($it as $x) $o .= '<div class="nitem"><strong>' . h($x[0]) . '</strong><p>' . h($x[1]) . '</p>' . $x[2] . '</div>';
    return $o . '</div></details>';
}
