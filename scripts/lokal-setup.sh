#!/usr/bin/env bash
# Siapkan lingkungan lokal Warung Kangkin dari nol dalam sekali jalan
# (Ubuntu / Linux Mint / Debian). Aman dijalankan ulang.
#
# Database baru + data contoh : bash scripts/lokal-setup.sh
# Pulihkan dari cadangan       : bash scripts/lokal-setup.sh --restore /path/ke/kangkin-backup
set -euo pipefail
cd "$(dirname "$0")/.."

RESTORE=""
if [ "${1:-}" = "--restore" ]; then
  RESTORE="${2:?Sebutkan folder cadangan, contoh: --restore ~/kangkin-backup}"
  [ -f "$RESTORE/database.sql.gz" ] || { echo "database.sql.gz tidak ada di $RESTORE"; exit 1; }
  ( cd "$RESTORE" && sha256sum -c SHA256SUMS >/dev/null ) || { echo "Cadangan rusak (checksum tidak cocok)."; exit 1; }
fi

say() { printf '\n==> %s\n' "$*"; }
envval() { { grep -E "^$1=" .env || true; } | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'\$//"; }
setenv() { # setenv KEY VALUE : ubah baris KEY di .env (atau tambahkan)
  if grep -qE "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}

say "1/9 Memasang paket sistem (perlu sudo)"
sudo apt update
sudo apt install -y git curl unzip openssl composer nodejs npm \
  mariadb-server redis-server \
  php-cli php-mysql php-redis php-sqlite3 php-gd php-intl php-mbstring \
  php-xml php-zip php-curl php-bcmath

NODE_MAJOR="$(node -p 'process.versions.node.split(".")[0]')"
if [ "$NODE_MAJOR" -lt 20 ]; then
  echo "Node $NODE_MAJOR terlalu lama untuk Vite (butuh 20+). Pasang Node 20+ (mis. via nvm), lalu jalankan ulang."
  exit 1
fi

say "2/9 Menyalakan MariaDB dan Redis"
sudo systemctl enable --now mariadb redis-server
redis-cli ping | grep -q PONG || { echo "Redis tidak merespons."; exit 1; }

say "3/9 Dependensi PHP"
composer install --no-interaction

say "4/9 File .env"
if [ ! -f .env ]; then
  if [ -n "$RESTORE" ] && [ -f "$RESTORE/env.backup" ]; then
    cp "$RESTORE/env.backup" .env
  else
    cp .env.example .env
  fi
  chmod 600 .env
fi
if [ -z "$(envval APP_KEY)" ]; then php artisan key:generate --force; fi
PW="$(envval DB_PASSWORD)"
if [ -z "$PW" ] || [ "$PW" = "null" ] || echo "$PW" | grep -q '^GANTI'; then
  PW="$(openssl rand -hex 16)"
  setenv DB_PASSWORD "$PW"
fi
DB="$(envval DB_DATABASE)"; USR="$(envval DB_USERNAME)"

say "5/9 Membuat database dan pengguna MariaDB"
sudo mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$USR'@'localhost' IDENTIFIED BY '$PW';
ALTER USER '$USR'@'localhost' IDENTIFIED BY '$PW';
GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$USR'@'localhost';
FLUSH PRIVILEGES;
SQL
TABLES="$(sudo mariadb -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB'")"

if [ -n "$RESTORE" ]; then
  say "6/9 Memulihkan database dari cadangan"
  if [ "$TABLES" -gt 0 ]; then
    echo "Database $DB sudah berisi $TABLES tabel. Hapus dulu bila ingin dipulihkan:"
    echo "  sudo mariadb -e \"DROP DATABASE \\\`$DB\\\`\"  lalu jalankan ulang skrip ini."
    exit 1
  fi
  gunzip -c "$RESTORE/database.sql.gz" | sudo mariadb "$DB"
  php artisan migrate --force          # menyusul bila ada migrasi yang lebih baru dari cadangan
else
  say "6/9 Membuat tabel (migrasi)"
  php artisan migrate --force
  if [ "$TABLES" -eq 0 ]; then
    say "7/9 Mengisi data contoh (admin, pembeli, produk)"
    php artisan db:seed --force
  else
    say "7/9 Database sudah ada isinya, seeder dilewati"
  fi
fi

say "8/9 Foto unggahan dan tautan storage"
mkdir -p storage/app/public storage/app/private
if [ -n "$RESTORE" ]; then
  [ -f "$RESTORE/uploads-public.tgz" ]  && tar xzf "$RESTORE/uploads-public.tgz"  -C storage/app/public
  [ -f "$RESTORE/uploads-private.tgz" ] && tar xzf "$RESTORE/uploads-private.tgz" -C storage/app/private
fi
php artisan storage:link || true

say "9/9 Aset frontend dan bersih-bersih cache"
npm ci --ignore-scripts
npm run build
php artisan optimize:clear

cat <<MSG

Selesai.
  Jalankan aplikasi : php artisan serve        (buka http://localhost:8000)
  Jalankan tes      : php artisan test
MSG
if [ -z "$RESTORE" ]; then
cat <<MSG
  Akun contoh       : admin 081234567890 / pembeli 089876543210 (kata sandi: password)
                      Hanya untuk lokal. Jangan dipakai di produksi.
MSG
fi