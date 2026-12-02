// Dasbor: hanya ringkasan dan tautan. KPI, "Perlu diperhatikan", router (sumber daya + traffic),
// lalu kartu ringkasan dari setiap halaman (klik → halaman itu). Tindakan dan tabel lengkap ada di halamannya sendiri.
"use strict";
module.exports = async function (C) {
  const { h, url, icon, echo, page_head, page_foot, need_ros, routers, rq_many, sales_sync_bg, sales, payments, customers, tarif, bill_state, months_owed, money, bytes, tgl, ros_date, dur_secs, dur_fmt, date, today, opt, numberFormat, floatv, intv, notif_items, ros_last } = C;
  if (!Object.keys(routers()).length) throw C.redirect("routers");
  await need_ros("Dasbor");
  const B = await rq_many({
    res: ["/system/resource/print", {}], clk: ["/system/clock/print", {}], rb: ["/system/routerboard/print", {}], id: ["/system/identity/print", {}],
    if: ["/interface/print", { ".proplist": "name,running,type" }],
    hu: ["/ip/hotspot/user/print", { "count-only": "" }], ha: ["/ip/hotspot/active/print", { "count-only": "" }],
    ps: ["/ppp/secret/print", { "count-only": "" }], pa: ["/ppp/active/print", { "count-only": "" }],
    sc: ["/system/scheduler/print", { "count-only": "" }], nw: ["/tool/netwatch/print", { ".proplist": "host,status,disabled" }],
    lg: ["/log/print", { ".proplist": "time,topics,message" }],
  });
  const res = B.res[0] || {};
  const clk = B.clk[0] || {};
  const rb = B.rb[0] || {};
  const ifaces = B.if;
  const hsUsers = Math.max(0, B.hu - 1);
  const hsActive = B.ha;
  const pppAll = B.ps;
  const pppActive = B.pa;
  sales_sync_bg();
  const t0 = today();
  const ym = date("Y-m");
  let vDay = 0, vMon = 0, pDay = 0, pMon = 0, nDay = 0, nMon = 0, nvMon = 0, npMon = 0;
  for (const s of sales(ym)) {
    vMon += floatv(s.a);
    nMon++;
    nvMon++;
    if (s.d === t0) {
      vDay += floatv(s.a);
      nDay++;
    }
  }
  for (const i of Object.values(payments())) {
    if (String(i.paid_at).slice(0, 7) === ym) {
      pMon += floatv(i.amount);
      nMon++;
      npMon++;
    }
    if (i.paid_at === t0) {
      pDay += floatv(i.amount);
      nDay++;
    }
  }
  let late = 0, soon = 0, lateSum = 0;
  const cs = Object.values(customers());
  for (const c of cs) {
    const st = bill_state(c);
    if (st[0] === "late") {
      late++;
      lateSum += tarif(c) * months_owed(c);
    } else if (st[0] === "soon" || st[0] === "grace") soon++;
  }
  const pct = (a, b) => (b > 0 ? Math.round((a / b) * 100) : 0);
  const tm = floatv(res["total-memory"]), fm = floatv(res["free-memory"]);
  const th = floatv(res["total-hdd-space"]), fh = floatv(res["free-hdd-space"]);
  const cpu = intv(res["cpu-load"]);
  const um = Math.max(0, tm - fm), uh = Math.max(0, th - fh);
  const lvl = (p) => (p >= 90 ? " r" : p >= 70 ? " o" : "");
  const nf = (n) => numberFormat(n, 0, ",", ".");
  const clockSecs = dur_secs(String(clk.time || "").replace(/^(\d+):(\d+):(\d+).*$/, "$1h$2m$3s"));
  const ident = String((B.id[0] && B.id[0].name) || "");
  const rname = ident || (C.router() || {}).name || "-";
  const ok = ros_last() !== false;
  // status router hanya di Dasbor (kanan baris judul)
  await page_head("Dasbor", '<div class="live bk-live" title="' + h(rname) + '"><span class="pulse ' + (ok ? "ok" : "bad") + '"></span><span>' + (ok ? "Router terhubung" : "Router tidak terhubung") + '</span></div>');

  // ---------- KPI ----------
  const kpi = (cls, label, v, sub, href) => '<a class="stat ' + cls + '" href="' + h(href) + '"><div><small>' + h(label) + "</small><b>" + v + "</b><em>" + sub + "</em></div></a>";
  echo('<div class="gk-sec">Ringkasan</div><div class="stats">');
  echo(kpi("blue", "Voucher hotspot", nf(hsUsers), h(nf(hsActive) + " online"), url("hs_users")));
  echo(kpi("green", "Pelanggan PPP", nf(pppAll), h(nf(pppActive) + " online · " + nf(Math.max(0, pppAll - pppActive)) + " offline"), url("ppp_secrets")));
  echo(kpi(late ? "red" : "green", "Menunggak", nf(late), h(money(lateSum) + " · " + nf(soon) + " segera"), url("ppp_secrets", { f: "late" })));
  echo(kpi("amber", "Pendapatan bulan ini", h(money(vMon + pMon)), h("Hari ini " + money(vDay + pDay)), url("report")));
  echo("</div>");

  // ---------- Perlu diperhatikan ----------
  const items = await notif_items();
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Perlu diperhatikan</strong><small>Diurutkan dari yang paling mendesak</small></div><span class="spacer"></span><span class="muted">' + (items.length ? items.length + " hal" : "") + '</span></div><div class="cardbody"><div class="bk-attn">');
  if (!items.length) echo('<div class="bk-attn-r"><span class="badge ok">AMAN</span><div class="bk-attn-b"><b>Semua normal</b><span class="muted">Tidak ada tunggakan, tidak ada yang segera jatuh tempo, dan scheduler isolir terpasang.</span></div></div>');
  for (const [i, x] of items.entries()) {
    const lvlTag = /menunggak|belum terpasang/i.test(x[0]) ? '<span class="badge bad">PENTING</span>' : '<span class="badge warn">PERIKSA</span>';
    echo('<div class="bk-attn-r is-link" tabindex="0" role="button" data-i="' + i + '">' + lvlTag + '<div class="bk-attn-b"><b>' + h(x[0]) + '</b><span class="muted">' + h(x[1]) + '</span></div><div class="bk-attn-act">' + x[2] + "</div>" + icon("chevr").replace('class="ic"', 'class="ic bk-attn-go"') + "</div>");
  }
  echo("</div></div></section>");

  // ---------- Router ----------
  echo('<div class="gk-sec">Router</div><div class="dashmain grid-2">');
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>' + h(rname) + "</strong><small>" + h([rb.model || res["board-name"] || res.platform || "", "RouterOS " + (res.version || "-")].filter(Boolean).join(" · ")) + '</small></div></div><div class="cardbody">');
  echo('<table class="kv"><tbody><tr><th>Tanggal</th><td>' + h(tgl(ros_date(clk.date || "")) || clk.date || "-") + '</td></tr><tr><th>Jam</th><td class="mono" data-tick="clock" data-secs="' + clockSecs + '">' + h(String(clk.time || "-").slice(0, 8)) + '</td></tr><tr><th>Uptime</th><td class="mono" data-tick="up" data-secs="' + dur_secs(res.uptime || "") + '">' + h(dur_fmt(res.uptime || "") || "-") + "</td></tr><tr><th>Zona waktu</th><td>" + h(clk["time-zone-name"] || "-") + "</td></tr></tbody></table>");
  echo('<div class="bk-res" style="margin-top:14px">');
  echo("<div><span>CPU " + cpu + '%</span><span class="pbar' + lvl(cpu) + '"><i style="width:' + cpu + '%"></i></span><em>' + h(String((res["cpu-count"] || "") + " × " + (res.cpu || "")).replace(/^ × | × $/g, "")) + "</em></div>");
  echo("<div><span>Memory " + pct(um, tm) + '%</span><span class="pbar' + lvl(pct(um, tm)) + '"><i style="width:' + pct(um, tm) + '%"></i></span><em>' + bytes(um) + " / " + bytes(tm) + "</em></div>");
  echo("<div><span>HDD " + pct(uh, th) + '%</span><span class="pbar' + lvl(pct(uh, th)) + '"><i style="width:' + pct(uh, th) + '%"></i></span><em>' + bytes(uh) + " / " + bytes(th) + "</em></div></div></div></section>");
  echo('<section class="card"><div class="cardhead"><strong>Traffic</strong><span class="spacer"></span><span class="legend"><b class="tx"></b>Tx <span id="txv">–</span><b class="rx"></b>Rx <span id="rxv">–</span></span><select id="iface" aria-label="Interface">' + ifaces.map((i) => opt(i.name, (ifaces[0] && ifaces[0].name) || "")).join("") + '</select></div><div class="cardbody"><canvas id="traffic" height="230" data-url="' + h(url("api", { a: "traffic" })) + '"></canvas></div></section></div>');

  // ---------- Dari setiap halaman ----------
  const card = (href, title, dot, rows, cls = "") => '<a class="card bk-sum" href="' + h(href) + '"><div class="bk-sum-h"><span class="bk-dot ' + dot + '"></span><h2>' + h(title) + '</h2><span class="bk-sum-go">Lihat semua →</span></div><div class="bk-sum-rows' + (cls ? " " + cls : "") + '">' + rows.map((r) => "<div><span>" + h(r[0]) + "</span><b" + (r[2] ? ' class="' + r[2] + '"' : "") + ">" + h(String(r[1])) + "</b></div>").join("") + "</div></a>";
  echo('<div class="gk-sec">Dari setiap halaman</div><div class="bk-sum-grid">');
  echo(card(url("hs_users"), "Daftar User", "", [["Voucher", nf(hsUsers)], ["Sedang online", nf(hsActive)], ["Terjual bulan ini", nf(nvMon)]]));
  echo(card(url("ppp_secrets"), "Pelanggan PPP", late ? "bad" : "ok", [["Pelanggan", nf(pppAll)], ["Online", nf(pppActive)], ["Menunggak", nf(late), late ? "bad" : ""], ["Segera jatuh tempo", nf(soon)]]));
  echo(card(url("ppp_payment"), "Pembayaran PPP", lateSum ? "warn" : "ok", [["Pembayaran bulan ini", nf(npMon)], ["Nilai bulan ini", money(pMon)], ["Tunggakan", money(lateSum), lateSum ? "bad" : ""]]));
  echo(card(url("report"), "Laporan", "", [["Hari ini", money(vDay + pDay)], ["Bulan ini", money(vMon + pMon)], ["Voucher", money(vMon)], ["PPP", money(pMon)]]));
  const nwDown = B.nw.filter((x) => (x.disabled || "") !== "true" && x.status === "down").length;
  echo(card(url("system", { s: "netwatch" }), "Netwatch", B.nw.length ? (nwDown ? "bad" : "ok") : "", [["Host dipantau", nf(B.nw.length)], ["Down", nf(nwDown), nwDown ? "bad" : ""], ["Scheduler di router", nf(B.sc)]]));
  const logs = B.lg.filter((l) => /hotspot|ppp/i.test(l.topics || "")).slice(-4).reverse();
  echo(card(url("log"), "Log", "", logs.length ? logs.map((l) => [l.time || "", l.message || ""]) : [["Belum ada catatan hotspot atau PPP.", ""]], "bk-sum-log"));
  echo("</div>");
  page_foot();
};
