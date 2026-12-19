#!/usr/bin/env bash
# Sinkronkan MASJID_BASE_URL di .env dengan URL publik ngrok yang sedang aktif.
# ngrok free tier mengacak URL tiap kali di-restart; skrip ini dijalankan lewat
# cron tiap menit, idempotent (tidak ngapa-ngapain kalau URL belum berubah).
set -euo pipefail

REPO_DIR="/home/DarkSector/Projects/System-Masjid/DKM-HUB"
ENV_FILE="$REPO_DIR/.env"
LOG_FILE="$REPO_DIR/storage/logs/sync-ngrok-url.log"
NGROK_API="http://127.0.0.1:4040/api/tunnels"

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*" >> "$LOG_FILE"
}

mkdir -p "$(dirname "$LOG_FILE")"

# Ambil public_url tunnel https pertama dari ngrok local API.
NEW_URL=$(curl -s --max-time 5 "$NGROK_API" 2>/dev/null \
    | grep -o '"public_url":"https://[^"]*"' \
    | head -n1 \
    | sed -E 's/"public_url":"(.*)"/\1/')

if [ -z "$NEW_URL" ]; then
    # ngrok tidak hidup / tidak terbaca — jangan ubah apa-apa, cukup catat.
    log "ngrok tidak terdeteksi (API tidak merespons), .env tidak diubah."
    exit 0
fi

CURRENT_URL=$(grep -E '^MASJID_BASE_URL=' "$ENV_FILE" | cut -d'=' -f2- || true)

if [ "$NEW_URL" = "$CURRENT_URL" ]; then
    exit 0
fi

# Update baris MASJID_BASE_URL (buat kalau belum ada).
if grep -qE '^MASJID_BASE_URL=' "$ENV_FILE"; then
    sed -i "s#^MASJID_BASE_URL=.*#MASJID_BASE_URL=${NEW_URL}#" "$ENV_FILE"
else
    echo "MASJID_BASE_URL=${NEW_URL}" >> "$ENV_FILE"
fi

log "MASJID_BASE_URL diubah: '${CURRENT_URL}' -> '${NEW_URL}'"

# Laravel (Sail) bisa nge-cache config; bersihkan supaya APP langsung pakai URL baru.
cd "$REPO_DIR"
if docker compose exec -T laravel.test php artisan config:clear >> "$LOG_FILE" 2>&1; then
    log "config:clear sukses."
else
    log "PERINGATAN: config:clear gagal (container mungkin belum hidup)."
fi
