#!/usr/bin/env bash
# Pemasangan Bilingku mandiri (tanpa Gerbangku) di Ubuntu 22.04/24.04 atau Debian 11/12.
#
# Sekali jalan:  curl -fsSL https://raw.githubusercontent.com/suwazed-cmyk/bilingku/main/install.sh | sudo bash
# Dari repo:     sudo bash install.sh
#
# Yang dikerjakan: memasang git dan Node.js 22, mengunduh Bilingku ke /opt/bilingku, membuat pengguna sistem
# "bilingku", membuat layanan systemd (menyala otomatis saat VPS restart), membuka port di firewall (ufw),
# dan bila diisi domain: memasang Caddy untuk HTTPS otomatis. Aman dijalankan ulang (memperbarui pemasangan).
#
# Pilihan:  --port 8092   --domain billing.contoh.com   --dir /opt/bilingku   --yes (tanpa pertanyaan)
set -euo pipefail

REPO="${BILINGKU_REPO:-https://github.com/suwazed-cmyk/bilingku.git}"
DIR="/opt/bilingku"
PORT=""
DOMAIN=""
YES=0
SVC="bilingku"
USR="bilingku"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --port) PORT="${2:-}"; shift ;;
    --domain) DOMAIN="${2:-}"; shift ;;
    --dir) DIR="${2:-}"; shift ;;
    --yes|-y) YES=1 ;;
    -h|--help) sed -n '2,13p' "$0" 2>/dev/null || true; exit 0 ;;
    *) echo "Pilihan tidak dikenal: $1"; exit 1 ;;
  esac
  shift
done

ok() { printf '\033[32m✓\033[0m %s\n' "$*"; }
info() { printf '\033[36m•\033[0m %s\n' "$*"; }
warn() { printf '\033[33m!\033[0m %s\n' "$*"; }
fail() { printf '\033[31m✗ %s\033[0m\n' "$*"; exit 1; }
ask() { # ask "Pertanyaan" default -> jawaban (pakai /dev/tty supaya jalan juga lewat curl | bash)
  local q="$1" d="$2" a=""
  if [[ $YES -eq 1 ]] || ! [[ -r /dev/tty ]]; then echo "$d"; return; fi
  read -r -p "$q [$d]: " a </dev/tty || true
  echo "${a:-$d}"
}

[[ $EUID -eq 0 ]] || fail "Jalankan sebagai root: sudo bash install.sh"
. /etc/os-release 2>/dev/null || true
case "${ID:-}" in
  ubuntu|debian) ;;
  *) [[ "${ID_LIKE:-}" == *debian* ]] || fail "Hanya untuk Ubuntu/Debian (terdeteksi: ${PRETTY_NAME:-tidak diketahui})." ;;
esac
command -v systemctl >/dev/null || fail "systemd tidak ditemukan."

if [[ -f "$DIR/data/panel-link.json" ]]; then
  fail "Bilingku di $DIR dipasang sebagai aplikasi Gerbangku. Perbarui dari menu Aplikasi di panel Gerbangku."
fi

echo
echo "  Bilingku — billing PPPoE & Hotspot MikroTik (mode mandiri)"
echo

# ---------- pertanyaan ----------
OLD_PORT=""
[[ -f /etc/systemd/system/$SVC.service ]] && OLD_PORT="$(sed -n 's/^Environment=PORT=//p' /etc/systemd/system/$SVC.service | head -1)"
OLD_DOMAIN=""
[[ -f /etc/caddy/bilingku.caddy ]] && OLD_DOMAIN="$(sed -n '1s/ *{.*//p' /etc/caddy/bilingku.caddy)"
[[ -n "$PORT" ]] || PORT="$(ask "Port Bilingku" "${OLD_PORT:-8092}")"
[[ "$PORT" =~ ^[0-9]+$ ]] && (( PORT >= 1024 && PORT <= 65535 )) || fail "Port harus angka 1024-65535."
if [[ -z "$DOMAIN" ]]; then
  DOMAIN="$(ask "Domain untuk HTTPS (kosongkan bila dibuka lewat IP:port)" "${OLD_DOMAIN:-}")"
fi
DOMAIN="$(echo "$DOMAIN" | tr 'A-Z' 'a-z' | sed 's#^https\?://##; s#/.*##')"
if [[ -n "$DOMAIN" ]] && ! [[ "$DOMAIN" =~ ^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$ ]]; then
  fail "Domain tidak valid: $DOMAIN"
fi
HOST="0.0.0.0"
[[ -n "$DOMAIN" ]] && HOST="127.0.0.1"

# ---------- paket dasar ----------
info "Memasang paket dasar (git, curl)…"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq git curl ca-certificates gnupg >/dev/null
ok "Paket dasar terpasang"

# ---------- Node.js >= 22.13 ----------
need_node=1
if command -v node >/dev/null; then
  v="$(node -p 'process.versions.node' 2>/dev/null || echo 0)"
  IFS=. read -r a b _ <<<"$v"
  if (( a > 22 || (a == 22 && b >= 13) )); then need_node=0; fi
fi
if [[ $need_node -eq 1 ]]; then
  info "Memasang Node.js 22…"
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash - >/dev/null
  apt-get install -y -qq nodejs >/dev/null
fi
NODE="$(command -v node)"
ok "Node.js $(node -v)"

# ---------- pengguna & kode aplikasi ----------
id "$USR" >/dev/null 2>&1 || useradd --system --home-dir "$DIR" --shell /usr/sbin/nologin "$USR"
if [[ -d "$DIR/.git" ]]; then
  info "Memperbarui kode di $DIR…"
  git -C "$DIR" -c safe.directory="$DIR" pull --ff-only -q || warn "git pull gagal (ada perubahan manual?). Pemasangan dilanjutkan dengan kode yang ada."
elif [[ -e "$DIR" && -n "$(ls -A "$DIR" 2>/dev/null)" ]]; then
  fail "$DIR sudah berisi berkas lain. Pindahkan dulu, atau pakai --dir folder-lain."
else
  info "Mengunduh Bilingku ke $DIR…"
  git clone -q "$REPO" "$DIR"
fi
mkdir -p "$DIR/data"
chown -R "$USR:$USR" "$DIR"
chmod 750 "$DIR/data"
ok "Kode Bilingku $(node -p "require('$DIR/package.json').version") di $DIR"

# ---------- layanan systemd ----------
cat >/etc/systemd/system/$SVC.service <<EOF
[Unit]
Description=Bilingku billing PPPoE & Hotspot MikroTik
After=network-online.target
Wants=network-online.target

[Service]
User=$USR
Group=$USR
WorkingDirectory=$DIR
Environment=PORT=$PORT
Environment=HOST=$HOST
Environment=DATA_DIR=$DIR/data
ExecStart=$NODE --disable-warning=ExperimentalWarning $DIR/server.js
Restart=always
RestartSec=3
NoNewPrivileges=yes

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable -q $SVC
systemctl restart $SVC
sleep 2
systemctl is-active -q $SVC || { journalctl -u $SVC -n 20 --no-pager; fail "Layanan $SVC gagal menyala (lihat log di atas)."; }
ok "Layanan $SVC berjalan (menyala otomatis saat VPS restart)"

# ---------- perintah bilingku ----------
ln -sf "$DIR/bin/bilingku" /usr/local/bin/bilingku
chmod 755 "$DIR/bin/bilingku"
ok "Perintah server: bilingku status | update | restart | logs | backup"

# ---------- HTTPS dengan Caddy (bila ada domain) ----------
if [[ -n "$DOMAIN" ]]; then
  busy="$(ss -ltnpH '( sport = :80 or sport = :443 )' 2>/dev/null | grep -v caddy || true)"
  if [[ -n "$busy" ]]; then
    warn "Port 80/443 sudah dipakai program lain (mis. nginx/apache), Caddy tidak dipasang."
    warn "Arahkan $DOMAIN ke http://127.0.0.1:$PORT dari web server yang ada, atau jalankan ulang tanpa domain."
    sed -i "s/^Environment=HOST=.*/Environment=HOST=127.0.0.1/" /etc/systemd/system/$SVC.service
  else
    if ! command -v caddy >/dev/null; then
      info "Memasang Caddy (HTTPS otomatis)…"
      curl -fsSL 'https://dl.cloudsmith.io/public/caddy/stable/gpg.key' | gpg --dearmor --yes -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
      curl -fsSL 'https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt' >/etc/apt/sources.list.d/caddy-stable.list
      apt-get update -qq
      apt-get install -y -qq caddy >/dev/null
    fi
    printf '%s {\n\treverse_proxy 127.0.0.1:%s\n}\n' "$DOMAIN" "$PORT" >/etc/caddy/bilingku.caddy
    # Caddyfile bawaan paket (halaman contoh di :80) diganti; Caddyfile buatan sendiri hanya ditambah satu baris import
    if [[ ! -f /etc/caddy/Caddyfile ]] || grep -q '/usr/share/caddy' /etc/caddy/Caddyfile; then
      echo "import /etc/caddy/bilingku.caddy" >/etc/caddy/Caddyfile
    elif ! grep -q 'bilingku.caddy' /etc/caddy/Caddyfile; then
      echo "import /etc/caddy/bilingku.caddy" >>/etc/caddy/Caddyfile
    fi
    systemctl enable -q caddy
    systemctl reload caddy 2>/dev/null || systemctl restart caddy
    ok "Caddy: https://$DOMAIN → Bilingku (sertifikat dibuat otomatis saat pertama dibuka)"
  fi
  systemctl daemon-reload
  systemctl restart $SVC
fi

# ---------- firewall ----------
if command -v ufw >/dev/null && ufw status 2>/dev/null | grep -q "Status: active"; then
  if [[ -n "$DOMAIN" ]]; then ufw allow 80/tcp >/dev/null; ufw allow 443/tcp >/dev/null; ok "ufw: port 80 dan 443 dibuka"
  else ufw allow "$PORT/tcp" >/dev/null; ok "ufw: port $PORT dibuka"; fi
fi

# ---------- selesai ----------
IP="$(curl -fsS4 --max-time 5 https://api.ipify.org 2>/dev/null || hostname -I | awk '{print $1}')"
echo
if [[ -n "$DOMAIN" ]]; then URL="https://$DOMAIN"; else URL="http://$IP:$PORT"; fi
ok "Selesai. Buka $URL"
echo "    Pertama kali dibuka: buat akun admin, lalu tambahkan router MikroTik."
[[ -n "$DOMAIN" ]] && echo "    Pastikan DNS $DOMAIN sudah mengarah ke $IP."
echo "    Di MikroTik, aktifkan API dan batasi hanya dari IP server ini:"
echo "      /ip service set api disabled=no address=$IP/32"
echo
