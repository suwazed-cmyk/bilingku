<?php
/** Login. Pasangan: pages/auth/login.js */
require __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('act') === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: ./');
        exit;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $fails = db_load('login_fail');
    foreach ($fails as $k => $f) if ($f[1] < time() - 900) unset($fails[$k]);
    if (isset($fails[$ip]) && $fails[$ip][0] >= 5) {
        flash('Terlalu banyak percobaan gagal. Coba lagi 15 menit lagi.', 'err');
        redirect('login');
    }
    $a = cfg('admin');
    $pw = (string)($_POST['pass'] ?? '');
    if ($a && hash_equals((string)$a['user'], post('user')) && verify_pw($pw, $a['hash'])) {
        // hash scrypt dari backup versi VPS diganti bcrypt (lebih cepat di hosting); versi VPS tetap bisa membacanya
        if (strpos((string)$a['hash'], 'scrypt$') === 0) cfg_set('admin', ['hash' => password_hash($pw, PASSWORD_DEFAULT)] + $a);
        unset($fails[$ip]);
        db_save('login_fail', $fails);
        session_regenerate_id(true);
        $_SESSION['seen'] = time();
        session_sweep();
        $_SESSION['auth'] = $a['user'];
        unset($_SESSION['rid']);
        redirect('routers');
    }
    $fails[$ip] = [isset($fails[$ip]) ? $fails[$ip][0] + 1 : 1, time()];
    db_save('login_fail', $fails);
    usleep(600000);
    flash('Nama pengguna atau kata sandi salah.', 'err');
    redirect('login');
}

auth_page('Login', '<form method="post" action="' . h(url('login')) . '">' . csrf_field() . '<label>Username<input name="user" required autocomplete="username" autocapitalize="none" spellcheck="false" autofocus></label><label>Password<div class="join"><input type="password" id="lg_pass" name="pass" required autocomplete="current-password"><button type="button" class="btn eye" data-eye="#lg_pass" title="Lihat kata sandi" aria-label="Lihat kata sandi">' . icon('eye') . '</button></div></label><button class="btn primary wide">Login</button></form>');
