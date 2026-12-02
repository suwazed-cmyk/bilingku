// Notifikasi Telegram: token bot, chat ID, kirim tes, dan sakelar per jenis notifikasi (berlaku untuk semua router)
"use strict";
module.exports = async function (C) {
  const { X, h, post, redirect, flash, cfg_set, csrf_field, icon, echo, page_head, page_foot, TG_EVENTS, tg_cfg, tg_post, app_name } = C;
  if (X().method === "POST") {
    const t = tg_cfg();
    const token = String(X().POST.token || "").trim();
    const chat = post("chat").trim();
    if (token !== "" && !/^\d+:[A-Za-z0-9_-]{20,}$/.test(token)) {
      flash("Format token bot tidak dikenali. Salin token dari @BotFather, bentuknya seperti 123456789:AAH….", "err");
      throw redirect("telegram");
    }
    if (chat !== "" && !/^-?\d+$|^@[A-Za-z0-9_]{5,}$/.test(chat)) {
      flash("Chat ID berupa angka (mis. 1248077760, grup diawali tanda minus) atau @namachannel.", "err");
      throw redirect("telegram");
    }
    const on = {};
    for (const [k] of TG_EVENTS) if (post("on_" + k) === "1") on[k] = 1;
    const nt = { token: token !== "" ? token : t.token, chat, on };
    if (post("act") === "clear") {
      cfg_set("telegram", { token: "", chat: "", on: {} });
      flash("Token dan Chat ID dihapus. Notifikasi Telegram berhenti; hapus otomatis di router tetap berjalan.");
      throw redirect("telegram");
    }
    cfg_set("telegram", nt);
    if (post("act") === "test") {
      if (nt.token === "" || nt.chat === "") flash("Isi token bot dan Chat ID dulu.", "err");
      else {
        const r = await tg_post(nt.token, nt.chat, app_name() + " · Tes notifikasi\nNotifikasi Telegram sudah tersambung.");
        if (r.ok) flash("Pesan tes terkirim. Periksa Telegram Anda.");
        else flash("Pesan tes gagal: " + r.error + ". Periksa token, Chat ID, dan pastikan Anda sudah menekan Start di bot.", "err");
      }
    } else flash("Pengaturan notifikasi disimpan." + (TG_EVENTS.some((x) => x[3] === "router" && on[x[0]]) ? " Notifikasi dari router dipasang saat router dibuka di panel." : ""));
    throw redirect("telegram");
  }
  const t = tg_cfg();
  await page_head("Notifikasi Telegram");
  echo('<div class="split"><form method="post" class="card">' + csrf_field());
  echo('<div class="cardhead">' + icon("bell") + "<strong>Notifikasi Telegram</strong></div><div class=\"cardbody\">");
  echo('<div class="fsep first">Bot</div>');
  echo('<div class="frow"><label for="tg_token">Token bot</label><div class="join"><input id="tg_token" name="token" type="password" autocomplete="off" placeholder="' + (t.token !== "" ? "Tersimpan (…" + h(t.token.slice(-4)) + "). Kosongkan bila tidak diganti" : "123456789:AAH…") + '"><button type="button" class="btn eye" data-eye="#tg_token" title="Lihat token" aria-label="Lihat token">' + icon("eye") + "</button></div></div>");
  echo('<div class="frow"><label for="tg_chat">Chat ID</label><input id="tg_chat" name="chat" value="' + h(t.chat) + '" placeholder="1248077760" inputmode="numeric"></div>');
  for (const [src, title] of [["panel", "Dari panel"], ["router", "Dari router"]]) {
    echo('<div class="fsep">' + title + "</div>");
    for (const [k, label, desc] of TG_EVENTS.filter((x) => x[3] === src)) echo('<div class="frow"><label for="tg_' + k + '">' + h(label) + '</label><label class="chk"><input type="checkbox" id="tg_' + k + '" name="on_' + k + '" value="1"' + (t.on[k] ? " checked" : "") + "> " + h(desc) + "</label></div>");
  }
  echo('<div class="btnrow formfoot">' + (t.token !== "" ? '<button class="btn bad" name="act" value="clear" data-confirm="Hapus token dan Chat ID?">' + icon("trash") + "Hapus token</button>" : "") + '<span class="spacer"></span><button class="btn" name="act" value="test">' + icon("bell") + 'Kirim tes</button><button class="btn primary" name="act" value="save">' + icon("save") + "Save</button></div></div></form>");
  echo('<section class="card"><div class="cardhead">' + icon("info") + '<strong>Read Me</strong></div><div class="cardbody"><table class="readme"><thead><tr><th>Rule</th><th>Explanation</th></tr></thead><tbody>');
  echo("<tr><td>Token bot</td><td>Buat bot lewat @BotFather di Telegram (/newbot), lalu salin tokennya. Jangan bagikan token ke orang lain; bila token pernah tersebar, buat token baru di @BotFather (Revoke current token).</td></tr>");
  echo("<tr><td>Chat ID</td><td>Tekan Start di bot Anda, lalu cari Chat ID lewat bot seperti @userinfobot. Untuk grup, tambahkan bot ke grup; Chat ID grup diawali tanda minus.</td></tr>");
  echo("<tr><td>Dari panel</td><td>Dikirim langsung oleh Bilingku saat Anda melakukan aksinya di panel.</td></tr>");
  echo("<tr><td>Dari router</td><td>Dikirim oleh router sendiri, jadi tetap jalan walaupun panel mati (router perlu akses internet). Bilingku memasang script " + h(C.notif_name()) + " di System › Scripts, lalu menambahkan satu baris pemanggil di akhir on-login / on-logout profil hotspot dan on-up / on-down profil PPP. Script inti tidak ditimpa; bila notifikasi gagal, login dan pencatatan voucher tetap berjalan. Diterapkan ke router saat router dibuka di panel.</td></tr>");
  echo("<tr><td>Voucher login / logout</td><td>Setiap login dan logout dikirim, jadi bisa ratusan pesan per hari. Aktifkan bila jumlah voucher sedikit, atau pakai grup Telegram khusus.</td></tr>");
  echo("<tr><td>Hapus otomatis</td><td>Tetap berjalan walaupun notifikasi Telegram dimatikan.</td></tr>");
  echo("</tbody></table></div></section></div>");
  page_foot();
};
