#!/usr/bin/env bash
# Script deploy untuk update AntCBT via git pull di hosting aaPanel
# Penggunaan:
#   ./deploy.sh            # pull branch aktif (default: master)
#   ./deploy.sh master     # pull branch tertentu
#   ./deploy.sh --force    # timpa perubahan lokal lain (tetap pertahankan config.database.php)

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

FORCE=0
BRANCH=""
for arg in "$@"; do
    case "$arg" in
        --force|-f)
            FORCE=1
            ;;
        -h|--help)
            echo "Penggunaan: ./deploy.sh [branch] [--force]"
            exit 0
            ;;
        *)
            BRANCH="$arg"
            ;;
    esac
done

echo "==> Direktori aplikasi: $APP_DIR"

# Hindari error 'dubious ownership' saat dijalankan sebagai root di folder milik user www (aaPanel)
if ! git config --global --get-all safe.directory 2>/dev/null | grep -Fxq "$APP_DIR"; then
    git config --global --add safe.directory "$APP_DIR" || true
fi

if [ -z "$BRANCH" ]; then
    BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo 'master')"
    if [ "$BRANCH" = "HEAD" ] || [ -z "$BRANCH" ]; then
        BRANCH="master"
    fi
fi

DB_CONFIG="config/config.database.php"
TMP_BACKUP_DIR="$(mktemp -d)"
RESTORE_DB_CONFIG=0

cleanup() {
    if [ "$RESTORE_DB_CONFIG" -eq 1 ] && [ -f "$TMP_BACKUP_DIR/config.database.php" ]; then
        cp -p "$TMP_BACKUP_DIR/config.database.php" "$DB_CONFIG"
        echo "==> Konfigurasi database server ($DB_CONFIG) dikembalikan."
    fi
    rm -rf "$TMP_BACKUP_DIR"
}
trap cleanup EXIT

# Amankan config/config.database.php milik server hosting agar tidak bentrok atau tertimpa
if [ -f "$DB_CONFIG" ]; then
    cp -p "$DB_CONFIG" "$TMP_BACKUP_DIR/config.database.php"
    if ! git diff --quiet -- "$DB_CONFIG" 2>/dev/null; then
        echo "==> Menyimpan sementara perubahan lokal $DB_CONFIG..."
        RESTORE_DB_CONFIG=1
        git checkout -- "$DB_CONFIG"
    fi
fi

# Cek apakah ada perubahan lokal lain pada file yang ter-track git
DIRTY_FILES="$(git status --porcelain --untracked-files=no | awk '{print $2}' || true)"
if [ -n "$DIRTY_FILES" ]; then
    if [ "$FORCE" -eq 1 ]; then
        echo "==> Mode --force: mereset perubahan lokal selain $DB_CONFIG..."
        git checkout -- .
    else
        echo "ERROR: Ada perubahan lokal pada file berikut di server:"
        git status -s --untracked-files=no
        echo "Rapikan/commit perubahan tersebut, atau jalankan './deploy.sh --force' untuk menimpanya (config.database.php tetap aman)."
        exit 1
    fi
fi

echo "==> Mengambil pembaruan dari origin/$BRANCH..."
git fetch origin "$BRANCH"
git pull --ff-only origin "$BRANCH"

# Kembalikan config.database.php segera setelah pull jika tadi diamankan
if [ "$RESTORE_DB_CONFIG" -eq 1 ] && [ -f "$TMP_BACKUP_DIR/config.database.php" ]; then
    cp -p "$TMP_BACKUP_DIR/config.database.php" "$DB_CONFIG"
    RESTORE_DB_CONFIG=0
    echo "==> Konfigurasi database server ($DB_CONFIG) berhasil dipertahankan."
fi

# Pastikan folder upload & penyimpanan file tersedia dan bisa ditulis
WRITABLE_DIRS=(
    "files"
    "foto"
    "foto/fotosiswa"
    "foto/fotoguru"
    "foto/qrcode"
    "temp"
    "berkas"
    "x-panel/mod_setting"
)

for d in "${WRITABLE_DIRS[@]}"; do
    mkdir -p "$APP_DIR/$d"
done

# Pada server aaPanel (Linux), pastikan kepemilikan file milik user www
if [ "$(id -u)" -eq 0 ] && id www >/dev/null 2>&1; then
    echo "==> Menyesuaikan owner www:www (aaPanel)..."
    chown -R www:www "$APP_DIR"
    for d in "${WRITABLE_DIRS[@]}"; do
        chmod -R 775 "$APP_DIR/$d"
    done
else
    for d in "${WRITABLE_DIRS[@]}"; do
        chmod -R u+rwX "$APP_DIR/$d" 2>/dev/null || true
    done
fi

echo "==> Deploy selesai! Commit aktif:"
git log -n 1 --oneline
