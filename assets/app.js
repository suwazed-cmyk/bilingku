(function () {
  // Pop-up konfirmasi (gaya gk-ui): setiap tombol yang mengubah sesuatu (formulir POST) ditanya dulu.
  // Pesan khusus dari data-confirm (baris pertama = judul); tanpa data-confirm dipakai pesan umum.
  // Formulir data-noconfirm (pilih router, keluar, unduh) langsung dikirim. Hasilnya tampil sebagai pop-up hasil (bk.js).
  (function () {
    var NL = String.fromCharCode(10);
    var dlg = null, onYes = null;
    function build() {
      dlg = document.createElement("dialog");
      dlg.className = "cfm";
      dlg.setAttribute("aria-labelledby", "cfm-t");
      dlg.innerHTML = "<h3 id=\"cfm-t\"></h3><p class=\"cfm-msg\"></p><div class=\"dlg-actions\"><button type=\"button\" class=\"btn ghost cfm-no\">Batal</button><button type=\"button\" class=\"btn primary cfm-yes\">Ya</button></div>";
      document.body.appendChild(dlg);
      dlg.querySelector(".cfm-no").addEventListener("click", function () { dlg.close(); });
      dlg.querySelector(".cfm-yes").addEventListener("click", function () { var fn = onYes; onYes = null; dlg.close(); if (fn) fn(); });
      dlg.addEventListener("click", function (e) { if (e.target === dlg) dlg.close(); });
      dlg.addEventListener("close", function () { onYes = null; });
    }
    function ask(msg, opt, yes) {
      if (!dlg) build();
      var lines = String(msg).split(NL), title = "Konfirmasi", body = String(msg);
      if (lines.length > 1 && lines[0].replace(/ /g, "") !== "") { title = lines[0]; body = lines.slice(1).join(NL); while (body.charAt(0) === NL) body = body.slice(1); }
      else if (opt.title) { title = opt.title; }
      dlg.querySelector("h3").textContent = title;
      var p = dlg.querySelector(".cfm-msg");
      p.textContent = body;
      p.hidden = !body;
      var yb = dlg.querySelector(".cfm-yes");
      yb.textContent = opt.ok || "Ya";
      yb.className = "btn cfm-yes " + (opt.danger ? "danger" : "primary");
      onYes = yes;
      dlg.showModal();
      (opt.danger ? dlg.querySelector(".cfm-no") : yb).focus();
    }
    window.bkAsk = ask;
    // pop-up loading: tampil setelah tombol Ya, tertutup sendiri saat halaman hasil terbuka
    var bz = null;
    function busy(kind) {
      if (!bz) {
        bz = document.createElement("dialog");
        bz.className = "cfm bk-busy";
        bz.innerHTML = "<div class=\"bk-busy-in\"><span class=\"bk-spin\" aria-hidden=\"true\"></span><div><h3></h3><p class=\"muted\">Mohon tunggu sebentar.</p></div></div><div class=\"bk-pbar\"><span></span></div>";
        bz.addEventListener("cancel", function (e) { e.preventDefault(); });
        document.body.appendChild(bz);
      }
      bz.querySelector("h3").textContent = kind === "del" ? "Menghapus…" : "Memproses…";
      if (!bz.open) bz.showModal();
    }
    window.addEventListener("pageshow", function () { if (bz && bz.open) bz.close(); });
    var label = function (b) {
      if (!b) return "";
      var t = (b.textContent || "").replace(/\s+/g, " ").trim();
      return t || b.getAttribute("title") || b.getAttribute("aria-label") || "";
    };
    document.addEventListener("submit", function (e) {
      var f = e.target, b = e.submitter;
      if (e.defaultPrevented) return;
      if (f.__cfmOk) {
        f.__cfmOk = false;
        var kind = f.__busy; f.__busy = "";
        // dicek setelah semua penangan submit lain jalan: bila dibatalkan (mis. validasi), pop-up tidak muncul
        setTimeout(function () { if (!e.defaultPrevented && f.target !== "_blank") busy(kind); }, 0);
        return;
      }
      var msg = (b && b.dataset && b.dataset.confirm) || (f.dataset && f.dataset.confirm);
      var post = String(f.getAttribute("method") || "get").toLowerCase() === "post";
      if (!msg && (!post || f.hasAttribute("data-noconfirm") || (b && b.hasAttribute("data-noconfirm")) || f.target === "_blank")) return;
      e.preventDefault();
      var lb = label(b);
      var danger = !!(b && /danger|bad/.test(b.className)) || /hapus|putuskan|batalkan|reboot|delete|remove/i.test(msg || lb);
      var del = /hapus|delete|remove|putuskan/i.test((msg || "") + " " + lb);
      var go = function () {
        f.__busy = del ? "del" : "run";
        try { sessionStorage.setItem("bk.posted", String(Date.now())); } catch (x0) {}
        f.__cfmOk = true;
        try { f.requestSubmit(b || undefined); } catch (x1) { try { f.requestSubmit(); } catch (x2) { f.submit(); } }
      };
      if (msg) ask(msg, { danger: danger, ok: b && b.dataset && b.dataset.ok ? b.dataset.ok : "" }, go);
      else ask("Lanjutkan tindakan ini?", { title: lb ? lb.replace(/[?…]+$/, "") + "?" : "Konfirmasi", danger: danger, ok: lb || "Ya" }, go);
    });
  })();

  // label kolom untuk tampilan kartu di layar sempit
  document.querySelectorAll('.cards table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
      Array.prototype.forEach.call(tr.children, function (td, i) { if (heads[i]) td.dataset.label = heads[i]; });
    });
  });

  // centang semua
  document.querySelectorAll('[data-checkall]').forEach(function (c) {
    c.addEventListener('change', function () {
      c.closest('table').querySelectorAll('tbody tr').forEach(function (tr) {
        var b = tr.querySelector('input[type=checkbox]');
        if (b && tr.style.display !== 'none' && !tr.classList.contains('pg-hide')) b.checked = c.checked;
      });
    });
  });

  // saring baris tabel
  document.querySelectorAll('[data-filter]').forEach(function (inp) {
    var rows = document.querySelectorAll(inp.dataset.filter + ' tbody tr');
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase();
      rows.forEach(function (tr) { tr.style.display = tr.textContent.toLowerCase().indexOf(q) < 0 ? 'none' : ''; });
    });
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  });

  // menu baris: posisi tetap supaya tidak terpotong tabel, tutup saat klik di luar
  var openMenu = null;
  var closeMenu = function () { if (openMenu) { openMenu.open = false; openMenu = null; } };
  document.querySelectorAll('details.menu').forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open) { if (openMenu === d) openMenu = null; return; }
      if (openMenu && openMenu !== d) openMenu.open = false;
      openMenu = d;
      var list = d.querySelector('.menulist'), r = d.querySelector('summary').getBoundingClientRect();
      list.style.left = '0px'; list.style.top = '0px';
      var w = list.offsetWidth, h = list.offsetHeight;
      list.style.left = Math.max(8, r.right - w) + 'px';
      list.style.top = (r.bottom + h + 8 > window.innerHeight ? Math.max(8, r.top - h - 4) : r.bottom + 4) + 'px';
    });
  });
  document.addEventListener('click', function (e) { if (openMenu && !openMenu.contains(e.target)) closeMenu(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && openMenu) { var s = openMenu.querySelector('summary'); closeMenu(); s.focus(); } });
  window.addEventListener('scroll', closeMenu, true);
  window.addEventListener('resize', closeMenu);

  // terima pembayaran: hitung total dan jatuh tempo baru
  var pf = document.getElementById('payform');
  if (pf) {
    var mi = document.getElementById('months'), am = document.getElementById('amount');
    var tarif = parseFloat(pf.dataset.tarif) || 0, jt = parseInt(pf.dataset.jt, 10) || 0, due = pf.dataset.due.split('-').map(Number);
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var rupiah = function (n) { return pf.dataset.cur + ' ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
    var calc = function (keepAmount) {
      var n = Math.max(1, Math.min(120, parseInt(mi.value, 10) || 1));
      var t = due[0] * 12 + due[1] - 1 + n, y = Math.floor(t / 12), m = t % 12 + 1;
      var d = Math.min(jt || due[2], new Date(y, m, 0).getDate());
      // paket harian: jatuh tempo = dasar (jatuh tempo lama, atau kemarin bila telat) + n x jumlah hari
      var hari = parseInt(pf.dataset.hari, 10) || 0;
      if (hari) { var bs = (pf.dataset.base || pf.dataset.due).split('-').map(Number), nd = new Date(bs[0], bs[1] - 1, bs[2] + n * hari); y = nd.getFullYear(); m = nd.getMonth() + 1; d = nd.getDate(); }
      document.getElementById('newdue').textContent = pad(d) + '/' + pad(m) + '/' + y;
      if (!keepAmount) am.value = tarif * n;
      document.getElementById('total').textContent = rupiah(parseFloat(am.value) || 0);
      pf.querySelectorAll('.chip').forEach(function (c) { c.classList.toggle('on', parseInt(c.dataset.months, 10) === n); });
    };
    pf.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () { mi.value = Math.max(1, Math.min(120, (parseInt(mi.value, 10) || 1) + parseInt(b.dataset.step, 10))); calc(); });
    });
    pf.querySelectorAll('.chip').forEach(function (c) { c.addEventListener('click', function () { mi.value = c.dataset.months; calc(); }); });
    mi.addEventListener('input', function () { calc(); });
    am.addEventListener('input', function () { calc(true); });
    calc(true);
  }

  // tarif mengikuti harga paket
  var paket = document.getElementById('paket'), tarif = document.getElementById('tarif');
  if (paket && tarif) {
    var fill = function (force) {
      var h = paket.options[paket.selectedIndex] && paket.options[paket.selectedIndex].dataset.harga;
      if (h && (force || tarif.value === '' || tarif.value === '0')) tarif.value = h;
    };
    paket.addEventListener('change', function () { fill(true); });
    fill(false);
  }

  // grafik trafik
  var cv = document.getElementById('traffic');
  if (cv) {
    var sel = document.getElementById('iface'), rxv = document.getElementById('rxv'), txv = document.getElementById('txv');
    var rx = [], tx = [], N = 40, timer = null, busy = false;
    var fmt = function (b) {
      if (b >= 1e9) return (b / 1e9).toFixed(2) + ' Gbps';
      if (b >= 1e6) return (b / 1e6).toFixed(2) + ' Mbps';
      if (b >= 1e3) return (b / 1e3).toFixed(1) + ' kbps';
      return Math.round(b) + ' bps';
    };
    var css = function (v) { return getComputedStyle(document.documentElement).getPropertyValue(v).trim(); };
    var draw = function () {
      var dpr = window.devicePixelRatio || 1, w = cv.clientWidth, h = cv.clientHeight;
      cv.width = w * dpr; cv.height = h * dpr;
      var c = cv.getContext('2d'); c.scale(dpr, dpr); c.clearRect(0, 0, w, h);
      var max = Math.max.apply(null, rx.concat(tx).concat([1000])) * 1.15;
      c.strokeStyle = css('--border'); c.fillStyle = css('--muted'); c.font = '11px sans-serif'; c.lineWidth = 1;
      for (var g = 0; g <= 3; g++) {
        var y = h - 14 - (h - 24) * g / 3;
        c.beginPath(); c.moveTo(0, y); c.lineTo(w, y); c.stroke();
        if (g) c.fillText(fmt(max * g / 3), 4, y - 3);
      }
      var line = function (a, col) {
        if (!a.length) return;
        c.strokeStyle = col; c.lineWidth = 2; c.beginPath();
        a.forEach(function (v, i) {
          var x = w - (a.length - 1 - i) * (w / (N - 1)), y = h - 14 - (h - 24) * v / max;
          i ? c.lineTo(x, y) : c.moveTo(x, y);
        });
        c.stroke();
      };
      line(tx, css('--warn-dot')); line(rx, css('--primary'));
    };
    var tick = function () {
      if (busy || document.hidden || !sel.value) return;
      busy = true;
      fetch(cv.dataset.url + '&iface=' + encodeURIComponent(sel.value), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) return;
          rx.push(d.rx); tx.push(d.tx);
          if (rx.length > N) { rx.shift(); tx.shift(); }
          rxv.textContent = fmt(d.rx); txv.textContent = fmt(d.tx);
          var fb = function (b) { var u = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0; while (b >= 1024 && i < 4) { b /= 1024; i++; } return (i ? b.toFixed(b < 10 ? 2 : 1) : Math.round(b)) + ' ' + u[i]; };
          var rb = document.getElementById('rxb'), tb = document.getElementById('txb');
          if (rb && d.rxb !== undefined) rb.textContent = fb(d.rxb);
          if (tb && d.txb !== undefined) tb.textContent = fb(d.txb);
          draw();
        })
        .catch(function () {})
        .then(function () { busy = false; });
    };
    sel.addEventListener('change', function () { rx = []; tx = []; draw(); tick(); });
    window.addEventListener('resize', draw);
    draw(); tick(); timer = setInterval(tick, 3000);
  }
})();
