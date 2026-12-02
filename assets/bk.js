// Bilingku: perilaku kerangka gk-ui (sidebar, tema, menu pengguna, pemilih router, pencarian halaman)
// dan pop-up hasil untuk pesan dari server.
(function () {
  var $ = function (s, el) { return (el || document).querySelector(s); };
  var store = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } return null; };
  var esc = function (s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };
  var T = function (s) { return window.BKI18N ? window.BKI18N.t(s) : s; };

  // ---------- sidebar (diingat) ----------
  var app = $("#gkApp"), bs = $("#btnSide");
  if (app && bs) bs.addEventListener("click", function () {
    app.classList.toggle("gk-noside");
    store("bk.side", app.classList.contains("gk-noside") ? "0" : "1");
  });

  // ---------- tema terang / gelap ----------
  var bt = $("#btnTheme");
  if (bt) bt.addEventListener("click", function () {
    var t = document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark";
    document.documentElement.setAttribute("data-theme", t);
    store("bk.theme", t);
  });

  // ---------- menu pengguna & pemilih router ----------
  var um = $("#userMenu"), ub = $("#btnUser");
  if (um && ub) ub.addEventListener("click", function (e) {
    e.stopPropagation();
    um.hidden = !um.hidden;
    ub.setAttribute("aria-expanded", String(!um.hidden));
  });
  var tops = document.querySelectorAll(".gk-top details");
  document.addEventListener("click", function (e) {
    if (um && !e.target.closest("#userBox")) um.hidden = true;
    tops.forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute("open"); });
    var sr = $("#searchRes");
    if (sr && !e.target.closest("#search")) sr.hidden = true;
  });
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    if (um) um.hidden = true;
    tops.forEach(function (d) { d.removeAttribute("open"); });
  });

  // ---------- pencarian sesuai halaman ----------
  // Kotak cari di header menyaring baris tabel halaman ini (memakai kotak saring halaman itu, yang lalu disembunyikan),
  // ditambah hasil "buka menu". Halaman tanpa tabel yang bisa disaring: kotak cari tidak ditampilkan.
  var box = $("#search"), sIn = $("#searchIn"), sRes = $("#searchRes");
  var flt = null;
  document.querySelectorAll("main input[type=search].filter").forEach(function (i) { if (!flt && !i.closest("dialog")) flt = i; });
  if (box && sIn && flt) {
    box.hidden = false;
    flt.classList.add("bk-proxied");
    sIn.placeholder = flt.getAttribute("placeholder") || "Cari…";
    sIn.value = flt.value || "";
    var menus = [];
    document.querySelectorAll("#sideNav a").forEach(function (a) { menus.push({ t: a.textContent.trim(), u: a.getAttribute("href") }); });
    var items = [], idx = 0;
    var rowsOf = function () {
      var sel = flt.getAttribute("data-filter");
      return sel ? Array.prototype.filter.call(document.querySelectorAll(sel + " tbody tr"), function (tr) { return !(tr.cells.length === 1 && tr.cells[0].colSpan > 1); }) : [];
    };
    var serverForm = flt.getAttribute("form") ? document.getElementById(flt.getAttribute("form")) : null;
    var render = function () {
      var q = sIn.value.trim().toLowerCase();
      if (!q) { sRes.hidden = true; return; }
      items = [];
      var rows = rowsOf();
      if (rows.length) {
        var shown = rows.filter(function (tr) { return tr.style.display !== "none"; }).length;
        items.push({ label: T(shown + " dari " + rows.length + " baris cocok di halaman ini"), hint: T("Halaman ini"), here: true });
      }
      if (serverForm) items.push({ label: T("Cari di semua data: ") + sIn.value.trim(), hint: "Enter", submit: true });
      menus.forEach(function (m) { if (m.t.toLowerCase().indexOf(q) >= 0) items.push({ label: m.t, hint: T("Buka menu"), href: m.u }); });
      items = items.slice(0, 9);
      if (idx >= items.length) idx = 0;
      sRes.innerHTML = items.length ? items.map(function (x, i) { return '<a href="' + esc(x.href || "#") + '" data-i="' + i + '"' + (i === idx ? ' class="on"' : "") + "><span>" + esc(x.label) + "</span><small>" + esc(x.hint) + "</small></a>"; }).join("") : '<div class="empty">' + esc(T("Tidak ditemukan")) + "</div>";
      sRes.hidden = false;
    };
    var apply = function () {
      if (flt.value === sIn.value) return;
      flt.value = sIn.value;
      flt.dispatchEvent(new Event("input", { bubbles: true }));
    };
    var go = function (i) {
      var x = items[i];
      if (!x) { if (serverForm) serverForm.submit(); return; }
      if (x.here) { sRes.hidden = true; return; }
      if (x.submit) { serverForm.submit(); return; }
      location.href = x.href;
    };
    sIn.addEventListener("input", function () { idx = 0; apply(); render(); });
    sIn.addEventListener("keydown", function (e) {
      if (e.key === "ArrowDown" || e.key === "ArrowUp") {
        e.preventDefault();
        if (!items.length) return;
        idx = (idx + (e.key === "ArrowDown" ? 1 : -1) + items.length) % items.length;
        sRes.querySelectorAll("a").forEach(function (a, i) { a.classList.toggle("on", i === idx); });
      } else if (e.key === "Enter") {
        e.preventDefault();
        if (serverForm && (!items[idx] || items[idx].here)) serverForm.submit();
        else go(idx);
      } else if (e.key === "Escape") {
        sIn.value = ""; apply(); sRes.hidden = true; sIn.blur();
      }
    });
    sRes.addEventListener("click", function (e) {
      var a = e.target.closest("a[data-i]");
      if (!a) return;
      e.preventDefault();
      go(+a.dataset.i);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "/" && !/^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || "")) { e.preventDefault(); sIn.focus(); }
    });
    if (sIn.value) apply();
  }

  // ---------- pop-up hasil ----------
  var IC = {
    ok: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 16.2-4.2-4.2-1.4 1.4 5.6 5.6 11-11-1.4-1.4z"/></svg>',
    err: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 15h-2v-2h2v2Zm0-4h-2V7h2v6Z"/></svg>',
    run: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 15h-2v-6h2v6Zm0-8h-2V7h2v2Z"/></svg>',
  };
  // kind: ok | err | run; msgs: daftar teks; links: [[label, url]]
  function result(kind, title, msgs, links) {
    var d = document.createElement("dialog");
    d.className = "modal gk-result";
    var body = msgs.length > 1 ? '<ul class="bk-rs-list">' + msgs.map(function (m) { return "<li>" + esc(m) + "</li>"; }).join("") + "</ul>" : '<p class="bk-rs-one">' + esc(msgs[0] || "") + "</p>";
    var lk = (links || []).map(function (l) { return '<a class="btn" target="_blank" rel="noopener" href="' + esc(l[1]) + '">' + esc(l[0]) + "</a>"; }).join("");
    d.innerHTML = '<form method="dialog"><div class="gk-result-ic ' + kind + '">' + IC[kind] + "</div><h3></h3>" + body + '<div class="dlg-actions">' + lk + '<button value="ok" class="btn primary">OK</button></div></form>';
    d.querySelector("h3").textContent = title;
    document.body.appendChild(d);
    d.addEventListener("close", function () { d.remove(); });
    d.showModal();
    d.querySelector("button.primary").focus();
  }
  window.bkResult = result;
  var posted = 0;
  try { posted = +sessionStorage.getItem("bk.posted") || 0; sessionStorage.removeItem("bk.posted"); } catch (e) { posted = 0; }
  var fe = $("#bkFlash"), list = [];
  if (fe) { try { list = JSON.parse(fe.textContent) || []; } catch (e) { list = []; } }
  if (list.length) {
    var bad = list.filter(function (x) { return x.t === "err"; });
    var warn = list.filter(function (x) { return x.t === "warn"; });
    var kind = bad.length ? "err" : warn.length ? "run" : "ok";
    var title = bad.length ? "Gagal" : warn.length ? "Perhatian" : "Berhasil";
    result(kind, title, list.map(function (x) { return x.m; }), list.filter(function (x) { return x.l; }).map(function (x) { return x.l; }));
  } else if (posted && Date.now() - posted < 30000) {
    result("ok", "Berhasil", ["Perubahan sudah diterapkan."]);
  }

  // ---------- toast untuk info ringan ----------
  window.bkToast = function (msg, kind) {
    var host = $("#toasts");
    if (!host) return;
    try { if (host.showPopover && !host.matches(":popover-open")) host.showPopover(); } catch (e) { /* tanpa popover */ }
    var t = document.createElement("div");
    t.className = "toast " + (kind || "");
    t.textContent = msg;
    host.appendChild(t);
    setTimeout(function () { t.classList.add("out"); setTimeout(function () { t.remove(); }, 220); }, 3500);
  };

  // ---------- Dasbor: baris "Perlu diperhatikan" yang bisa diklik → pop-up berisi satu tombol tindakan ----------
  document.querySelectorAll(".bk-attn-r.is-link").forEach(function (r) {
    var open = function () {
      var d = document.createElement("dialog");
      d.className = "modal";
      var act = r.querySelector(".bk-attn-act");
      d.innerHTML = '<h3></h3><div class="vg-cf"><p class="bk-rs-one"></p></div><div class="dlg-actions"><button type="button" class="btn ghost" data-x>Tutup</button></div>';
      d.querySelector("h3").textContent = r.querySelector(".bk-attn-b b").textContent;
      d.querySelector(".bk-rs-one").textContent = r.querySelector(".bk-attn-b .muted").textContent;
      if (act) d.querySelector(".dlg-actions").appendChild(act.firstElementChild.cloneNode(true));
      document.body.appendChild(d);
      d.querySelector("[data-x]").addEventListener("click", function () { d.close(); });
      d.addEventListener("close", function () { d.remove(); });
      d.showModal();
    };
    r.addEventListener("click", open);
    r.addEventListener("keydown", function (e) { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); open(); } });
  });
})();
