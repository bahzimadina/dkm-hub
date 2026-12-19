#!/bin/bash
set -e

# Entrypoint produksi -- dipakai image yang SAMA untuk 3 peran (app/scheduler/
# queue-worker), dibedakan lewat CMD di docker-compose.prod.yml. Semua langkah
# cache/migrate HANYA dijalankan oleh peran "app" (RUN_MIGRATIONS/CACHE_CONFIG
# dicek dari env, default aktif) supaya 3 container tidak balapan jalanin
# migration bersamaan saat start bareng.

ROLE="${CONTAINER_ROLE:-app}"

if [ "$ROLE" = "app" ]; then
    echo "[entrypoint] Peran: app -- jalankan cache config & migrasi."

    # php artisan config:cache dkk WAJIB dijalankan SETELAH .env final ada di
    # container (bukan dibakar ke image saat build) -- kalau di-bake saat
    # build, nilai .env runtime tidak pernah kepakai (klasik salah urutan
    # cache config Laravel di Docker).
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        echo "[entrypoint] Menjalankan migrasi (migrate --force)..."
        php artisan migrate --force
    fi

    php artisan storage:link --force || true
else
    echo "[entrypoint] Peran: $ROLE -- skip cache/migrasi (biar tidak balapan dgn container app)."
fi

exec "$@"
