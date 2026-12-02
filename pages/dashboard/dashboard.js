// Dasbor: hanya ringkasan dan tautan (tindakan dan tabel lengkap ada di halamannya sendiri).
// Urutan: KPI → pendapatan 30 hari + perlu diperhatikan → traffic + router → voucher terlaris, pembayaran terbaru, aktivitas.
"use strict";
module.exports = async function (C) {
  const { h, url, icon, echo, page_head, page_foot, need_ros, routers, rq_many, sales_sync_bg, sales, payments, customers, tarif, bill_state, months_owed, money, bytes, tgl, ros_date, dur_secs, dur_fmt, today, date_add_days, opt, numberFormat, floatv, intv, notif_items, ros_last } = C;
  if (!Object.keys(routers()).length) throw C.redirect("routers");
  await need_ros("Dasbor");
  const B = await rq_many({
    res: ["/system/resource/print", {}], clk: ["/system/clock/print", {}], rb: ["/system/routerboard/print", {}], id: ["/system/identity/print", {}],
    if: ["/interface/print", { ".proplist": "name,running,type,disabled" }],
    hu: ["/ip/hotspot/user/print", { "count-only": "" }], ha: ["/ip/hotspot/active/print", { "count-only": "" }],
    ps: ["/ppp/secret/print", { "count-only": "" }], pa: ["/ppp/active/print", { "count-only": "" }],
    sc: ["/system/scheduler/print", { "count-only": "" }], nw: ["/tool/netwatch/print", { ".proplist": "host,status,disabled" }],
    lg: ["/log/print", { ".proplist": "time,topics,message" }],
  });
  const res = B.res[0] || {};
  const clk = B.clk[0] || {};
  const rb = B.rb[0] || {};
  const hsUsers = Math.max(0, intv(B.hu) - 1);
  const hsActive = intv(B.ha);
  const pppAll = intv(B.ps);
  const pppActive = intv(B.pa);
  sales_sync_bg();
  const nf = (n) => numberFormat(n, 0, ",", ".");
  const pct = (a, b) => (b > 0 ? Math.round((a / b) * 100) : 0);

  // ---------- pendapatan: 30 hari terakhir, bulan ini, dan bulan lalu pada rentang tanggal yang sama ----------
  const t0 = today();
  const ym = t0.slice(0, 7);
  const dom = intv(t0.slice(8, 10));
  const [yy, mm] = ym.split("-").map(Number);
  const pym = mm === 1 ? yy - 1 + "-12" : yy + "-" + String(mm - 1).padStart(2, "0");
  const from30 = date_add_days(t0, -29);
  const day = {};
  const add = (d, k, a) => {
    if (!day[d]) day[d] = { h: 0, p: 0 };
    day[d][k] += a;
  };
  let vMon = 0, pMon = 0, prevSame = 0, nvMon = 0, npMon = 0;
  const byProf = {};
  const monthsNeeded = from30.slice(0, 7) === ym ? [ym, pym] : [from30.slice(0, 7), ym, pym];
  for (const m of [...new Set(monthsNeeded)]) {
    for (const s of sales(m)) {
      const d = String(s.d || ""), a = floatv(s.a);
      if (d >= from30 && d <= t0) add(d, "h", a);
      if (d.slice(0, 7) === ym) {
        vMon += a;
        nvMon++;
        const k = String(s.pr || "-");
        byProf[k] = byProf[k] || [0, 0];
        byProf[k][0]++;
        byProf[k][1] += a;
      }
      if (d.slice(0, 7) === pym && intv(d.slice(8, 10)) <= dom) prevSame += a;
    }
  }
  const pays = Object.values(payments());
  for (const i of pays) {
    const d = String(i.paid_at || ""), a = floatv(i.amount);
    if (d >= from30 && d <= t0) add(d, "p", a);
    if (d.slice(0, 7) === ym) {
      pMon += a;
      npMon++;
    }
    if (d.slice(0, 7) === pym && intv(d.slice(8, 10)) <= dom) prevSame += a;
  }
  const todayRev = (day[t0] || { h: 0, p: 0 }).h + (day[t0] || { h: 0, p: 0 }).p;
  const mon = vMon + pMon;
  const delta = prevSame > 0 ? Math.round(((mon - prevSame) / prevSame) * 100) : null;

  // ---------- tagihan PPP ----------
  let late = 0, soon = 0, lateSum = 0;
  for (const c of Object.values(customers())) {
    const st = bill_state(c);
    if (st[0] === "late") {
      late++;
      lateSum += tarif(c) * months_owed(c);
    } else if (st[0] === "soon" || st[0] === "grace") soon++;
  }

  const ident = String((B.id[0] && B.id[0].name) || "");
  const rname = ident || (C.router() || {}).name || "-";
  const ok = ros_last() !== false;
  await page_head("Dasbor", '<div class="live bk-live" title="' + h(rname) + '"><span class="pulse ' + (ok ? "ok" : "bad") + '"></span><span>' + (ok ? "Router terhubung" : "Router tidak terhubung") + "</span></div>");
  echo('<div class="bk-dash">');

  // ---------- KPI ----------
  const kpi = (cls, label, v, sub, href, extra = "") => '<a class="stat ' + cls + '" href="' + h(href) + '"><div><small>' + h(label) + "</small><b>" + v + "</b>" + extra + "<em>" + sub + "</em></div></a>";
  const meter = (p, cls) => '<span class="bk-meter' + (cls ? " " + cls : "") + '"><i style="width:' + Math.min(100, Math.max(0, p)) + '%"></i></span>';
  const trend = delta === null ? "" : '<span class="bk-trend ' + (delta >= 0 ? "up" : "down") + '" title="' + h(pym) + '">' + (delta >= 0 ? "▲ " : "▼ ") + (Math.abs(delta) > 999 ? ">999" : Math.abs(delta)) + "%</span>";
  echo('<div class="stats">');
  echo(kpi("amber", "Pendapatan bulan ini", h(money(mon)), "<span>Hari ini</span> " + h(money(todayRev)), url("report"), trend ? '<span class="bk-kpi-cmp">' + trend + "<span>vs bulan lalu</span></span>" : '<span class="bk-kpi-cmp"><span>Belum ada pembanding bulan lalu</span></span>'));
  echo(kpi("blue", "Voucher hotspot", h(nf(hsUsers)), "<span>" + h(nf(hsActive)) + " online</span> · <span>" + h(nf(nvMon)) + " terjual</span>", url("hs_users"), meter(pct(hsActive, hsUsers))));
  echo(kpi("green", "Pelanggan PPP", h(nf(pppAll)), "<span>" + h(nf(pppActive)) + " online</span> · <span>" + h(nf(Math.max(0, pppAll - pppActive))) + " offline</span>", url("ppp_secrets"), meter(pct(pppActive, pppAll), "ok")));
  echo(kpi(late ? "red" : "green", "Menunggak", h(nf(late)), h(money(lateSum)) + " · <span>" + h(nf(soon)) + " segera</span>", url("ppp_secrets", { f: late ? "late" : "soon" }), meter(pct(late, Math.max(1, Object.keys(customers()).length)), "bad")));
  echo("</div>");

  // ---------- pendapatan 30 hari + perlu diperhatikan ----------
  echo('<div class="bk-row bk-row-21">');
  const days = [];
  for (let i = 29; i >= 0; i--) days.push(date_add_days(t0, -i));
  let tot = 0, totH = 0, totP = 0, max = 0, active = 0;
  for (const d of days) {
    const v = day[d] || { h: 0, p: 0 };
    totH += v.h;
    totP += v.p;
    tot += v.h + v.p;
    max = Math.max(max, v.h + v.p);
    if (v.h + v.p > 0) active++;
  }
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Pendapatan 30 hari terakhir</strong><small>' + h(tgl(from30)) + " – " + h(tgl(t0)) + '</small></div><span class="spacer"></span><span class="rlegend"><span><i class="h"></i>Hotspot</span><span><i class="p"></i>PPPoE</span></span><a class="bk-go" href="' + h(url("report")) + '">Laporan →</a></div><div class="cardbody">');
  echo('<div class="bk-revsum"><div><small>Total</small><b>' + h(money(tot)) + '</b></div><div><small>Hotspot</small><b>' + h(money(totH)) + '</b></div><div><small>PPPoE</small><b>' + h(money(totP)) + '</b></div><div><small>Rata-rata per hari</small><b>' + h(money(Math.round(tot / 30))) + "</b></div></div>");
  if (!tot) echo('<div class="bk-rev-empty muted">Belum ada pendapatan dalam 30 hari terakhir.</div>');
  else {
    const top = max * 1.1;
    echo('<div class="bk-rev" role="img" aria-label="' + h("Total " + money(tot)) + '"><div class="bk-rev-grid"><span>' + h(money(Math.round(max), false)) + "</span><span></span><span></span></div><div class=\"bk-rev-plot\">");
    for (const d of days) {
      const v = day[d] || { h: 0, p: 0 };
      const ttl = tgl(d) + " · Hotspot " + money(v.h) + " · PPPoE " + money(v.p);
      echo('<div class="bk-rev-c' + (d === t0 ? " now" : "") + '" title="' + h(ttl) + '"><i class="h" style="height:' + ((v.h / top) * 100).toFixed(2) + '%"></i><i class="p" style="height:' + ((v.p / top) * 100).toFixed(2) + '%"></i></div>');
    }
    echo('</div><div class="bk-rev-x">' + days.map((d, i) => "<span>" + (i % 7 === 1 || i === 29 ? h(String(intv(d.slice(8, 10)))) : "") + "</span>").join("") + "</div></div>");
    echo('<p class="bk-rev-foot muted"><span>' + active + " dari 30 hari ada pendapatan</span></p>");
  }
  echo("</div></section>");

  const items = await notif_items();
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Perlu diperhatikan</strong><small>Diurutkan dari yang paling mendesak</small></div><span class="spacer"></span>' + (items.length ? '<span class="badge bad">' + items.length + "</span>" : "") + '</div><div class="cardbody"><div class="bk-attn">');
  if (!items.length) echo('<div class="bk-attn-r"><span class="badge ok">AMAN</span><div class="bk-attn-b"><b>Semua normal</b><span class="muted">Tidak ada tunggakan, tidak ada yang segera jatuh tempo, dan scheduler isolir terpasang.</span></div></div>');
  for (const x of items) {
    const lvlTag = /menunggak|belum terpasang/i.test(x[0]) ? '<span class="badge bad">PENTING</span>' : '<span class="badge warn">PERIKSA</span>';
    echo('<a class="bk-attn-r is-link" href="' + h(x[2]) + '">' + lvlTag + '<div class="bk-attn-b"><b>' + h(x[0]) + '</b><span class="muted">' + h(x[1]) + "</span></div>" + icon("chevr").replace('class="ic"', 'class="ic bk-attn-go"') + "</a>");
  }
  echo("</div>");
  const nwOn = B.nw.filter((x) => (x.disabled || "") !== "true");
  const nwDown = nwOn.filter((x) => x.status === "down");
  echo('<div class="bk-mini"><a href="' + h(url("system", { s: "netwatch" })) + '"><span class="bk-dot ' + (nwOn.length ? (nwDown.length ? "bad" : "ok") : "") + '"></span><span>Netwatch</span><b>' + (nwOn.length ? h(nf(nwOn.length - nwDown.length) + " / " + nf(nwOn.length)) + " up" : "–") + "</b></a>");
  echo('<a href="' + h(url("system", { s: "scheduler" })) + '"><span class="bk-dot"></span><span>Scheduler di router</span><b>' + h(nf(intv(B.sc))) + "</b></a>");
  echo('<a href="' + h(url("ppp_payment", { v: "unpaid" })) + '"><span class="bk-dot ' + (lateSum ? "bad" : "ok") + '"></span><span>Tunggakan</span><b' + (lateSum ? ' class="bad"' : "") + ">" + h(money(lateSum)) + "</b></a></div>");
  echo("</div></section></div>");

  // ---------- traffic + router ----------
  const ifaces = B.if.filter((i) => (i.disabled || "") !== "true");
  const pick = (ifaces.find((i) => i.running === "true" && /^(ether|sfp|bridge|pppoe-out|lte|wlan)/i.test(i.type || i.name || "")) || ifaces[0] || {}).name || "";
  echo('<div class="bk-row bk-row-21">');
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Traffic</strong><small>Diperbarui setiap 3 detik</small></div><span class="spacer"></span><span class="legend"><b class="tx"></b>Tx <span id="txv">–</span><b class="rx"></b>Rx <span id="rxv">–</span></span><select id="iface" aria-label="Interface">' + ifaces.map((i) => opt(i.name, pick)).join("") + '</select></div><div class="cardbody"><canvas id="traffic" class="bk-traffic" data-url="' + h(url("api", { a: "traffic" })) + '"></canvas></div></section>');
  const tm = floatv(res["total-memory"]), fm = floatv(res["free-memory"]);
  const th = floatv(res["total-hdd-space"]), fh = floatv(res["free-hdd-space"]);
  const cpu = intv(res["cpu-load"]);
  const um = Math.max(0, tm - fm), uh = Math.max(0, th - fh);
  const lvl = (p) => (p >= 90 ? " r" : p >= 70 ? " o" : "");
  const clockSecs = dur_secs(String(clk.time || "").replace(/^(\d+):(\d+):(\d+).*$/, "$1h$2m$3s"));
  echo('<section class="card"><div class="cardhead"><span class="bk-ricon">' + icon("router") + '</span><div class="ttl"><strong>' + h(rname) + "</strong><small>" + h([rb.model || res["board-name"] || res.platform || "", "RouterOS " + (res.version || "-")].filter(Boolean).join(" · ")) + '</small></div></div><div class="cardbody">');
  echo('<div class="bk-clock"><div><small>Jam</small><b class="mono" data-tick="clock" data-secs="' + clockSecs + '">' + h(String(clk.time || "-").slice(0, 8)) + "</b><em>" + h(tgl(ros_date(clk.date || "")) || clk.date || "-") + '</em></div><div><small>Uptime</small><b class="mono" data-tick="up" data-secs="' + dur_secs(res.uptime || "") + '">' + h(dur_fmt(res.uptime || "") || "-") + "</b><em>" + h(clk["time-zone-name"] || "-") + "</em></div></div>");
  echo('<div class="bk-res">');
  const cpuInfo = String((res["cpu-count"] || "") + " × " + (res.cpu || "")).replace(/^ × | × $/g, "");
  echo("<div><span>CPU</span><span class=\"pbar" + lvl(cpu) + '"><i style="width:' + cpu + '%"></i></span><em>' + cpu + "%</em></div>");
  echo("<div><span>Memory</span><span class=\"pbar" + lvl(pct(um, tm)) + '"><i style="width:' + pct(um, tm) + '%"></i></span><em>' + pct(um, tm) + "%</em></div>");
  echo("<div><span>HDD</span><span class=\"pbar" + lvl(pct(uh, th)) + '"><i style="width:' + pct(uh, th) + '%"></i></span><em>' + pct(uh, th) + "%</em></div></div>");
  echo('<dl class="bk-spec"><div><dt>Memory</dt><dd>' + h(bytes(um) + " / " + bytes(tm)) + "</dd></div><div><dt>HDD</dt><dd>" + h(bytes(uh) + " / " + bytes(th)) + "</dd></div>" + (cpuInfo ? "<div><dt>CPU</dt><dd>" + h(cpuInfo) + "</dd></div>" : "") + "</dl></div></section></div>");

  // ---------- voucher terlaris, pembayaran terbaru, aktivitas ----------
  echo('<div class="bk-row bk-row-3">');
  const profs = Object.keys(byProf).sort((a, b) => byProf[b][0] - byProf[a][0] || byProf[b][1] - byProf[a][1]).slice(0, 5);
  const pmax = profs.length ? byProf[profs[0]][0] : 1;
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Voucher terlaris</strong><small>Bulan ini · ' + h(nf(nvMon)) + ' terjual</small></div><span class="spacer"></span><a class="bk-go" href="' + h(url("report", { t: "hs" })) + '">Lihat semua →</a></div><div class="cardbody">');
  if (!profs.length) echo('<p class="muted bk-none">Belum ada voucher terjual bulan ini.</p>');
  else {
    echo('<div class="bk-list">');
    for (const k of profs) echo('<div class="bk-li"><div class="bk-li-t"><b>' + h(k) + "</b><span>" + h(money(byProf[k][1])) + '</span></div><div class="bk-li-b"><span class="rbar"><i class="h" style="width:' + pct(byProf[k][0], pmax) + '%"></i></span><em>' + h(nf(byProf[k][0])) + "×</em></div></div>");
    echo("</div>");
  }
  echo("</div></section>");

  const recent = pays.slice().sort((a, b) => String(b.paid_at + b.no).localeCompare(String(a.paid_at + a.no))).slice(0, 5);
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Pembayaran terbaru</strong><small>Bulan ini · ' + h(nf(npMon)) + " pembayaran · " + h(money(pMon)) + '</small></div><span class="spacer"></span><a class="bk-go" href="' + h(url("ppp_payment")) + '">Lihat semua →</a></div><div class="cardbody">');
  if (!recent.length) echo('<p class="muted bk-none">Belum ada pembayaran PPPoE.</p>');
  else {
    echo('<div class="bk-feed">');
    for (const p of recent) echo('<a class="bk-fi" href="' + h(url("ppp_user", { user: p.user })) + '"><span class="bk-av">' + h(String(p.nama || p.user || "?").trim().charAt(0).toUpperCase() || "?") + '</span><div><b>' + h(p.nama || p.user) + "</b><small>" + h(tgl(p.paid_at)) + " · " + h(p.method || "") + "</small></div><span class=\"bk-amt\">" + h(money(p.amount)) + "</span></a>");
    echo("</div>");
  }
  echo("</div></section>");

  const logs = B.lg.filter((l) => /hotspot|ppp/i.test(l.topics || "")).slice(-6).reverse();
  echo('<section class="card"><div class="cardhead"><div class="ttl"><strong>Aktivitas router</strong><small>Log hotspot &amp; PPP terbaru</small></div><span class="spacer"></span><a class="bk-go" href="' + h(url("log")) + '">Lihat semua →</a></div><div class="cardbody">');
  if (!logs.length) echo('<p class="muted bk-none">Belum ada catatan hotspot atau PPP.</p>');
  else {
    echo('<div class="bk-log">');
    for (const l of logs) {
      const k = /hotspot/i.test(l.topics || "") ? "h" : "p";
      const bad = /fail|error|invalid|wrong|denied|terminat|disconnect|logged out|timeout/i.test(l.message || "");
      echo('<div><span class="bk-log-t mono">' + h(String(l.time || "").replace(/^.*\s/, "").slice(0, 8)) + '</span><span class="bk-tag ' + k + '">' + (k === "h" ? "HS" : "PPP") + '</span><span class="bk-log-m' + (bad ? " bad" : "") + '" title="' + h(l.message || "") + '">' + h(l.message || "") + "</span></div>");
    }
    echo("</div>");
  }
  echo("</div></section></div>");
  echo("</div>");
  page_foot();
};
