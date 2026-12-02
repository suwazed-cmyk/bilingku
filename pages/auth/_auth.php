<?php
/** Kerangka halaman masuk & pemasangan awal. Pasangan: pages/auth/_auth.js */
function auth_page($title, $body)
{
    header('Content-Type: text/html; charset=utf-8');
    echo str_replace('</head>', '', html_head($title)) . '</head><body class="auth"><div class="authwrap"><div class="authbox"><div class="brand"><b>' . icon('wifi') . '</b><span>' . h(app_name()) . '<small>Billing &amp; Hotspot MikroTik</small></span></div><h1>' . h($title) . '</h1>';
    echo flashes();
    echo $body . '</div><p class="authfoot">' . h(app_name()) . ' v' . APP_VER . '</p></div><script src="' . asset_url('app3.js') . '"></script></body></html>';
}
