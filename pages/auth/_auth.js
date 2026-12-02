// Kerangka halaman masuk & pemasangan awal (gaya gk-ui): kartu di tengah, pilihan bahasa di pojok kanan atas
"use strict";
module.exports = function auth_page(C, title, body, noHead) {
  const { h, echo, header, app_name, html_head, flashes_inline, asset_url, lang_select } = C;
  header("Content-Type: text/html; charset=utf-8");
  header("X-Frame-Options: SAMEORIGIN");
  echo(html_head(title) + '<body class="auth">' + lang_select() + '<div class="authwrap"><div class="authbox"><div class="brand"><span class="bk-mark">' + C.icon("wifi") + "</span><div><b>" + h(app_name()) + "</b><small>Billing &amp; Hotspot MikroTik</small></div></div>" + (noHead ? "" : "<h1>" + h(title) + "</h1>"));
  echo(flashes_inline());
  echo(body + '<p class="authfoot">v' + h(C.APP_VER) + " · " + C.COPY + '</p></div></div><script src="' + asset_url("app3.js") + '"></script></body></html>');
};
