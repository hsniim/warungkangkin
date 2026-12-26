#!/usr/bin/env bash
# Cadangkan data lokal Warung Kangkin (database, foto unggahan, .env) sebelum ganti OS.
# Pakai:  bash scripts/lokal-backup.sh [folder-tujuan]
# Contoh: bash scripts/lokal-backup.sh /media/$USER/FLASHDISK/kangkin-backup
set -euo pipefail
cd "$(dirname "$0")/.."

OUT="${1:-$HOME/kangkin-backup-$(date +%F-%H%M)}"
mkdir -p "$OUT"

envval() { { grep -E "^$1=" .env || true; } | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'\$//"; }
[ -f .env ] || { echo "File .env tidak ditemukan. Jalankan dari folder proyek."; exit 1; }

DB="$(envval DB_DATABASE)"; USR="$(envval DB_USERNAME)"; PW="$(envval DB_PASSWORD)"
HOST="$(envval DB_HOST)"; PORT="$(envval DB_PORT)"
DUMP="$(command -v mariadb-dump || command -v mysqldump || true)"
[ -n "$DUMP" ] || { echo "mariadb-dump/mysqldump tidak ada."; exit 1; }

echo "-> Database $DB"
MYSQL_PWD="$PW" "$DUMP" -h "${HOST:-127.0.0.1}" -P "${PORT:-3306}" -u "$USR" \
  --single-transaction --routines --triggers "$DB" | gzip > "$OUT/database.sql.gz"

echo "-> Foto unggahan (produk, banner, ulasan, QRIS)"
if [ -d storage/app/public ]; then
  tar czf "$OUT/uploads-public.tgz" -C storage/app/public .
fi
if [ -d storage/app/private ]; then
  tar czf "$OUT/uploads-private.tgz" -C storage/app/private .
fi

echo "-> Salinan .env (rahasia!)"
cp .env "$OUT/env.backup"; chmod 600 "$OUT/env.backup"

rm -f "$OUT/SHA256SUMS"; ( cd "$OUT" && sha256sum * > SHA256SUMS )
echo
echo "Selesai: $OUT"
ls -lh "$OUT"
echo
echo "PENTING: env.backup berisi kata sandi. Simpan hanya di flashdisk/disk pribadi."
echo "Jangan di-commit ke git dan jangan diunggah ke cloud publik."