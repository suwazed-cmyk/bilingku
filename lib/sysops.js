// Operasional mode mandiri: backup (manual & otomatis harian) dan pembaruan aplikasi dari GitHub.
"use strict";
const fs = require("fs");
const path = require("path");
const { execFile } = require("child_process");
const B = require("./base");
const { writeZip } = require("./zip");

const BK_DIR = path.join(B.DATA, "backup");
const slug = () => String(B.setting("panel") || "bilingku").toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "") || "bilingku";

// ---------------- backup ----------------
function backup_files() {
  const f = {};
  const up = path.join(B.DATA, "upload");
  try {
    for (const x of fs.readdirSync(up)) if (/^logo\./.test(x)) f["upload/" + x] = path.join(up, x);
  } catch (e) {
    /* tidak ada logo */
  }
  return f;
}
function backup_entries() {
  const e = [];
  for (const [name, s] of Object.entries(B.db_export())) e.push(["data/" + name, s]);
  for (const [name, p] of Object.entries(backup_files())) e.push([name, fs.readFileSync(p)]);
  return e;
}
function backup_zip(note = "") {
  return writeZip([...backup_entries(), ["bilingku-backup.txt", "Bilingku " + B.APP_VER + "\nDibuat " + B.date("Y-m-d H:i:s") + (note ? "\n" + note : "") + "\n"]]);
}
const BK_RE = /^backup-[a-z0-9-]+-\d{8}-\d{6}-(auto|manual)\.zip$/;
function backups_list() {
  let fs_ = [];
  try {
    fs_ = fs.readdirSync(BK_DIR).filter((x) => BK_RE.test(x));
  } catch (e) {
    fs_ = [];
  }
  return fs_
    .map((name) => {
      const st = fs.statSync(path.join(BK_DIR, name));
      return { name, size: st.size, at: Math.floor(st.mtimeMs / 1000), auto: name.endsWith("-auto.zip") };
    })
    .sort((a, b) => b.at - a.at || (a.name < b.name ? 1 : -1));
}
const backup_path = (name) => (BK_RE.test(String(name)) ? path.join(BK_DIR, String(name)) : null);
function ab_cfg() {
  const a = B.cfg("autobackup", {}) || {};
  return { on: !!a.on, time: /^([01]\d|2[0-3]):[0-5]\d$/.test(String(a.time)) ? String(a.time) : "02:00", keep: [3, 7, 14, 30].includes(B.intv(a.keep)) ? B.intv(a.keep) : 7, last: String(a.last || "") };
}
// Simpan backup ke data/backup. Backup otomatis dirapikan: hanya `keep` terbaru yang disimpan.
function backup_save(kind = "manual") {
  fs.mkdirSync(BK_DIR, { recursive: true, mode: 0o700 });
  const name = "backup-" + slug() + "-" + B.date("Ymd-His") + "-" + (kind === "auto" ? "auto" : "manual") + ".zip";
  fs.writeFileSync(path.join(BK_DIR, name), backup_zip(kind === "auto" ? "backup otomatis" : "backup manual"), { mode: 0o600 });
  if (kind === "auto") {
    const keep = ab_cfg().keep;
    const autos = backups_list().filter((x) => x.auto);
    for (const x of autos.slice(keep)) fs.rmSync(path.join(BK_DIR, x.name), { force: true });
  }
  return name;
}
// Konteks latar (tanpa permintaan HTTP): pengaturan dibaca segar setiap kali
function bg_run(fn) {
  const x = { GET: {}, POST: {}, FILES: {}, S: {}, out: [], headers: {}, tz: "Asia/Jakarta", after: [], memo: {}, bg: true };
  return B.als.run(x, () => {
    // zona waktu: dari router pertama yang sudah terhubung (sama dengan yang dipakai halaman), selain itu pengaturan
    const rs = B.cfg("routers", {}) || {};
    const rtz = Object.values(rs).map((r) => String((r && r.tz) || "")).find((z) => B.tzValid(z));
    const tz = rtz || String(B.setting("tz") || "");
    if (B.tzValid(tz)) x.tz = tz;
    return fn();
  });
}
function ab_tick() {
  return bg_run(() => {
    const a = ab_cfg();
    if (!a.on) return;
    const t = B.today();
    if (a.last === t || B.date("H:i") < a.time) return;
    try {
      const name = backup_save("auto");
      B.cfg_set("autobackup", Object.assign({}, B.cfg("autobackup", {}) || {}, { last: t, lastName: name, lastErr: "" }));
      console.log("Bilingku: backup otomatis " + name);
    } catch (e) {
      B.cfg_set("autobackup", Object.assign({}, B.cfg("autobackup", {}) || {}, { last: t, lastErr: e.message }));
      console.error("Bilingku: backup otomatis gagal: " + e.message);
    }
  });
}
function ab_start() {
  setTimeout(() => ab_tick(), 60 * 1000).unref();
  setInterval(() => ab_tick(), 5 * 60 * 1000).unref();
}

// ---------------- pembaruan (mode mandiri, dari GitHub) ----------------
function git(args, timeout = 60000) {
  return new Promise((resolve) => {
    execFile("git", ["-C", B.ROOT, "-c", "safe.directory=" + B.ROOT, ...args], { timeout, maxBuffer: 4 << 20 }, (err, out, er) => resolve({ code: err ? (typeof err.code === "number" ? err.code : 1) : 0, out: String(out || ""), err: String(er || (err && err.message) || "") }));
  });
}
// ok = bisa diperbarui dari sini; panel = dipasang sebagai aplikasi Gerbangku (perbarui dari panel);
// nogit = bukan salinan git; manual = tidak berjalan sebagai layanan systemd (tidak bisa menyala ulang sendiri)
function upd_mode() {
  if (fs.existsSync(path.join(B.DATA, "panel-link.json"))) return "panel";
  if (!fs.existsSync(path.join(B.ROOT, ".git"))) return "nogit";
  if (!process.env.INVOCATION_ID) return "manual";
  return "ok";
}
function parse_changelog(s) {
  const out = [];
  let cur = null;
  for (const line of String(s || "").split(/\r?\n/)) {
    const m = /^##\s+v?(\d+\.\d+\.\d+)/.exec(line);
    if (m) out.push((cur = { v: m[1], items: [] }));
    else if (cur && /^\s*-\s+/.test(line)) cur.items.push(line.replace(/^\s*-\s+/, ""));
  }
  return out;
}
let UPD = null;
async function upd_check() {
  const f = await git(["fetch", "-q", "origin"], 60000);
  if (f.code !== 0) return (UPD = { at: B.now(), error: "Gagal menghubungi GitHub: " + (f.err.trim().split("\n").pop() || "git fetch gagal") });
  const n = await git(["rev-list", "--count", "HEAD..@{u}"]);
  const behind = parseInt(n.out.trim(), 10) || 0;
  let latest = "";
  try {
    latest = JSON.parse((await git(["show", "@{u}:package.json"])).out).version || "";
  } catch (e) {
    latest = "";
  }
  const loc = new Set(parse_changelog((await git(["show", "HEAD:CHANGELOG.md"])).out).map((x) => x.v));
  const changes = behind ? parse_changelog((await git(["show", "@{u}:CHANGELOG.md"])).out).filter((x) => !loc.has(x.v)).slice(0, 10) : [];
  return (UPD = { at: B.now(), behind, latest, changes, error: "" });
}
const upd_last = () => UPD;
async function upd_apply() {
  const st = await git(["status", "--porcelain", "--untracked-files=no"]);
  if (st.out.trim() !== "") return { ok: false, error: "Ada berkas aplikasi yang diubah manual di server, jadi pembaruan otomatis dibatalkan supaya perubahan itu tidak hilang. Jalankan: bilingku update" };
  const p = await git(["pull", "--ff-only", "-q"], 120000);
  if (p.code !== 0) return { ok: false, error: "Pembaruan gagal: " + (p.err.trim().split("\n").pop() || "git pull gagal") };
  UPD = null;
  // systemd (Restart=always) menyalakan ulang dengan kode baru
  setTimeout(() => process.exit(0), 1500).unref();
  return { ok: true };
}

module.exports = { BK_DIR, backup_entries, backup_files, backup_zip, backups_list, backup_path, backup_save, ab_cfg, ab_tick, ab_start, bg_run, upd_mode, upd_check, upd_last, upd_apply, parse_changelog };
