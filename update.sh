#!/bin/bash

# =============================================================================
# Update Script — Laravel SMK Telekomunikasi / MAUDU
# =============================================================================
# Gunakan script ini untuk update incrementally di VPS (production)
#
# Usage:
#   bash update.sh --theme telkom       # Update tema Telkom
#   bash update.sh --theme maudu        # Update tema MAUDU
#   bash update.sh                      # Auto-detect dari .env (fallback: telkom)
#
# Environment (opsional):
#   PHP_BIN=/www/server/php/83/bin/php    # Override binary PHP (default: auto-detect)
#   COMPOSER_BIN=/usr/bin/composer        # Override binary Composer (default: /usr/bin/composer)
#
# Script ini untuk UPDATE yang sudah berjalan di production.
# Gunakan deploy.sh untuk setup awal pertama kali.
# =============================================================================

set -e

# =============================================================================
# Self-healing: Jika script dijalankan tanpa permission execute, auto-fix
# =============================================================================
SCRIPT_PATH="$(realpath "$0")"
if [ ! -x "$SCRIPT_PATH" ]; then
    echo "[FIX] update.sh tidak memiliki permission execute. Memperbaiki..."
    chmod +x "$SCRIPT_PATH"
    echo "[FIX] Permission diperbaiki. Menjalankan ulang..."
    exec bash "$SCRIPT_PATH" "$@"
fi

# Pastikan git selalu simpan permission execute
git config core.fileMode true 2>/dev/null || true

# Warna untuk output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

# Fungsi helper
info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

error() {
    echo -e "${RED}[ERROR]${NC} $1"
    # Jika trap rollback sudah terpasang, jalankan rollback (artisan up dsb)
    # sebelum keluar — `exit` TIDAK memicu trap ERR, jadi harus eksplisit.
    if [ "$ROLLBACK_ARMED" = "true" ]; then
        cleanup_on_failure 1
    fi
    exit 1
}

theme_info() {
    echo -e "${CYAN}[THEME]${NC} $1"
}

# Baca nilai key dari .env secara MURNI-BASH (grep/sed, tanpa php).
# Dipakai untuk kredensial backup DB agar tidak ikut fatal saat binary php
# bermasalah / versi salah (php CLI di PATH server bisa PHP 7.2 lama).
env_get() {
    grep -E "^[[:space:]]*${1}[[:space:]]*=" "$APP_DIR/.env" 2>/dev/null \
        | head -n1 \
        | cut -d= -f2- \
        | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//' \
              -e "s/^['\"]//" -e "s/['\"]$//"
}

# =============================================================================
# Parsing Arguments
# =============================================================================
THEME=""

while [[ $# -gt 0 ]]; do
    case $1 in
        --theme)
            THEME="$2"
            shift 2
            ;;
        --help|-h)
            echo "Usage: bash update.sh [--theme telkom|maudu]"
            echo ""
            echo "Options:"
            echo "  --theme <nama>    Update untuk tema tertentu (telkom atau maudu)"
            echo "  --help, -h        Tampilkan bantuan"
            echo ""
            echo "Environment (opsional):"
            echo "  PHP_BIN=<path>       Override binary PHP (default: auto-detect, minimal PHP dari composer.json)"
            echo "  COMPOSER_BIN=<path>  Override binary Composer (default: /usr/bin/composer)"
            echo ""
            echo "Examples:"
            echo "  bash update.sh --theme telkom"
            echo "  bash update.sh --theme maudu"
            echo "  bash update.sh"
            echo "  PHP_BIN=/www/server/php/83/bin/php bash update.sh --theme maudu"
            exit 0
            ;;
        *)
            error "Parameter tidak dikenal: $1. Gunakan --help untuk bantuan."
            ;;
    esac
done

# =============================================================================
# Konfigurasi - Sesuaikan dengan VPS kamu
# =============================================================================
APP_DIR=$(dirname "$(realpath "$0")")
NPM_BIN="npm"
GIT_BRANCH="main"

# Binary PHP & Composer bisa di-override via environment variable:
#   PHP_BIN=/www/server/php/83/bin/php bash update.sh --theme maudu
#   COMPOSER_BIN=/usr/local/bin/composer bash update.sh --theme maudu
PHP_BIN="${PHP_BIN:-}"
COMPOSER_BIN="${COMPOSER_BIN:-/usr/bin/composer}"

# Izinkan Composer berjalan sebagai root tanpa warning
export COMPOSER_ALLOW_SUPERUSER=1

# =============================================================================
# PREFLIGHT: Resolusi binary PHP (SEBELUM langkah destruktif apa pun)
# =============================================================================
# Masalah yang pernah terjadi di server aaPanel: site berjalan dengan PHP-FPM
# 8.3, tapi `php` di PATH adalah PHP CLI sistem yang LAMA (7.2.33) sehingga:
#   - `php artisan down` fatal:
#       "Your Composer dependencies require a PHP version >= 8.3.0.
#        You are running 7.2.33"
#   - composer fatal: "putenv() has been disabled for security reasons"
# Script mencari binary PHP yang versinya memenuhi composer.json ("require": php)
# di path aaPanel (/www/server/php/8x/bin/php) SEBELUM artisan down / backup /
# git pull, supaya tidak ada deploy yang berhenti setengah jalan.

# Helper: cetak versi "MAJOR.MINOR" sebuah binary PHP (kosong jika gagal)
get_php_version() {
    "$1" -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;' 2>/dev/null || true
}

# Helper: true jika versi PHP ($1, format "MAJOR.MINOR") >= $MIN_PHP_VERSION
php_meets_min() {
    local major="${1%%.*}"
    local minor="${1##*.}"
    [ -n "$major" ] && [ -n "$minor" ] || return 1
    [ "$major" -gt "$MIN_PHP_MAJOR" ] && return 0
    [ "$major" -eq "$MIN_PHP_MAJOR" ] && [ "$minor" -ge "$MIN_PHP_MINOR" ]
}

# Versi minimum PHP dari composer.json "require.php" (mis. "^8.2" -> 8.2)
MIN_PHP_VERSION="$(sed -n 's/.*"php"[[:space:]]*:[[:space:]]*"[^0-9]*\([0-9][0-9]*\.[0-9][0-9]*\).*/\1/p' "$APP_DIR/composer.json" | head -n1)"
if [ -z "$MIN_PHP_VERSION" ]; then
    MIN_PHP_VERSION="8.2"
fi
MIN_PHP_MAJOR="${MIN_PHP_VERSION%%.*}"
MIN_PHP_MINOR="${MIN_PHP_VERSION##*.}"

PHP_BIN_VERSION=""
if [ -n "$PHP_BIN" ]; then
    # Override manual via env -> validasi ketat
    if [ ! -x "$PHP_BIN" ] && ! command -v "$PHP_BIN" &>/dev/null; then
        error "PHP_BIN='$PHP_BIN' tidak ditemukan / tidak executable. Periksa path-nya."
    fi
    PHP_BIN_VERSION="$(get_php_version "$PHP_BIN")"
    if [ -z "$PHP_BIN_VERSION" ] || ! php_meets_min "$PHP_BIN_VERSION"; then
        error "PHP_BIN='$PHP_BIN' -> PHP ${PHP_BIN_VERSION:-tidak diketahui} TIDAK memenuhi minimum PHP $MIN_PHP_VERSION (composer.json). Set PHP_BIN ke binary PHP >= $MIN_PHP_VERSION."
    fi
else
    # Auto-detect: kandidat path aaPanel dulu, baru `php` di PATH sistem
    PHP_CANDIDATES=(
        /www/server/php/84/bin/php
        /www/server/php/83/bin/php
        /www/server/php/82/bin/php
        php
    )
    DETECTION_REPORT=""
    for PHP_CAND in "${PHP_CANDIDATES[@]}"; do
        if [ -x "$PHP_CAND" ] || command -v "$PHP_CAND" &>/dev/null; then
            PHP_CAND_REAL="$(command -v "$PHP_CAND" 2>/dev/null || echo "$PHP_CAND")"
            PHP_CAND_VERSION="$(get_php_version "$PHP_CAND")"
        else
            PHP_CAND_REAL="$PHP_CAND"
            PHP_CAND_VERSION=""
        fi
        DETECTION_REPORT+="    $PHP_CAND_REAL -> PHP ${PHP_CAND_VERSION:-tidak ditemukan}"$'\n'
        if [ -n "$PHP_CAND_VERSION" ] && php_meets_min "$PHP_CAND_VERSION"; then
            PHP_BIN="$PHP_CAND_REAL"
            PHP_BIN_VERSION="$PHP_CAND_VERSION"
            break
        fi
    done
    if [ -z "$PHP_BIN" ]; then
        echo ""
        echo "Versi PHP yang ditemukan di tiap path kandidat:"
        printf '%s' "$DETECTION_REPORT"
        echo ""
        error "PHP >= $MIN_PHP_VERSION (require composer.json) tidak ditemukan. Install PHP >= $MIN_PHP_VERSION (aaPanel -> App Manager -> PHP), atau set manual: PHP_BIN=/www/server/php/83/bin/php bash update.sh --theme <tema>"
    fi
fi

# Helper: jalankan Composer dengan PHP yang benar
run_composer() {
    # aaPanel umumnya memasang /usr/bin/composer sebagai shell-script wrapper
    # yang memanggil `php` dari PATH. Jika file ternyata wrapper semacam itu,
    # jalankan langsung dengan PATH yang menyertakan direktori $PHP_BIN.
    # Selain itu (PHAR composer), jalankan via $PHP_BIN dengan `-d disable_functions=`
    # untuk menimpa php.ini production aaPanel yang men-disable putenv()
    # (error: "putenv() has been disabled for security reasons").
    # Override disable_functions ini HANYA berlaku untuk proses composer ini,
    # tidak memengaruhi php artisan atau proses PHP lain.
    local composer_path="$COMPOSER_BIN"
    if [[ "$composer_path" != */* ]] && command -v "$composer_path" &>/dev/null; then
        composer_path="$(command -v "$composer_path")"
    fi
    if [ -f "$composer_path" ] \
        && head -n 5 "$composer_path" 2>/dev/null | grep -q '^#!' \
        && ! head -n 5 "$composer_path" 2>/dev/null | grep -q '<?php'; then
        # Shell-script wrapper -> jalankan langsung, sisipkan direktori PHP_BIN ke PATH
        if [[ "$PHP_BIN" == */* ]]; then
            PATH="$(dirname "$PHP_BIN"):$PATH" "$composer_path" "$@"
        else
            "$composer_path" "$@"
        fi
    else
        # PHAR -> jalankan via PHP_BIN yang benar
        "$PHP_BIN" -d disable_functions= "$composer_path" "$@"
    fi
}

# =============================================================================
# Auto-detect Theme dari .env jika tidak dispesifikasikan
# =============================================================================
cd "$APP_DIR" || error "Gagal masuk ke direktori aplikasi: $APP_DIR"

if [ -z "$THEME" ]; then
    if [ -f "$APP_DIR/.env" ]; then
        THEME=$(grep DEFAULT_THEME "$APP_DIR/.env" | cut -d '=' -f2 | tr -d '"' | tr -d "'" | tr -d ' ')
        if [ -n "$THEME" ]; then
            info "Theme auto-detected dari .env: $THEME"
        fi
    fi
    if [ -z "$THEME" ]; then
        THEME="telkom"
        warn "Theme tidak ditemukan di .env. Menggunakan default: $THEME"
    fi
fi

# Validasi theme
if [[ "$THEME" != "telkom" && "$THEME" != "maudu" ]]; then
    error "Theme '$THEME' tidak valid. Pilihan: telkom atau maudu"
fi

# =============================================================================
# Konfigurasi Theme-Specific
# =============================================================================
case "$THEME" in
    telkom)
        APP_NAME="SMK Telekomunikasi Darul Ulum"
        APP_URL="https://smktelekomunikasidu.sch.id"
        DB_NAME="telkom_db"
        ;;
    maudu)
        APP_NAME="Maudu Rejoso"
        APP_URL="https://maudu-rejoso.sch.id"
        DB_NAME="sekolah"
        ;;
esac

# =============================================================================
# Mulai Update
# =============================================================================
echo ""
echo "============================================="
echo -e "  🔄 Update Laravel — ${CYAN}$THEME${NC}"
echo "============================================="
echo ""
theme_info "Nama Aplikasi : $APP_NAME"
theme_info "Domain         : $APP_URL"
theme_info "Database       : $DB_NAME"
theme_info "Direktori      : $APP_DIR"
theme_info "Branch         : $GIT_BRANCH"
theme_info "PHP            : $PHP_BIN (PHP $PHP_BIN_VERSION, min $MIN_PHP_VERSION)"
echo ""

# =============================================================================
# TRAP ROLLBACK
# =============================================================================
# Jaminan utama script ini: situs TIDAK PERNAH ditinggal dalam maintenance mode,
# dan manifest paket dibersihkan bila kegagalan terjadi di sekitar composer
# install (penyebab insiden `Class "Barryvdh\Debugbar\ServiceProvider" not found`).
# ROLLBACK_ARMED sengaja dideklarasikan KOSONG di awal script supaya error()
# dipanggil saat preflight (sebelum trap terpasang) tidak mencoba rollback.
ROLLBACK_ARMED=""
MAINTENANCE_ACTIVE=false
DEPLOY_FINISHED=false
FAILURE_HANDLED=false
COMPOSER_IN_PROGRESS=false
CURRENT_STEP="inisialisasi"

# Rollback: cetak langkah yang gagal -> bersihkan manifest paket bila perlu
# -> jalankan `artisan up` (best-effort) supaya situs kembali online.
cleanup_on_failure() {
    local exit_code="${1:-1}"

    # Anti-rekursi: perintah di dalam fungsi ini tidak boleh memicu trap lagi.
    trap - ERR
    FAILURE_HANDLED=true

    echo ""
    echo -e "${RED}[ERROR]${NC} Update GAGAL pada langkah: ${CURRENT_STEP} (exit code: ${exit_code})"
    echo -e "${RED}[ERROR]${NC} Perintah yang gagal: ${BASH_COMMAND}"

    # Manifest paket bisa tidak sinkron bila composer sempat menghapus paket
    # tetapi packages.php/services.php masih merujuk provider lama.
    if [ "$COMPOSER_IN_PROGRESS" = "true" ]; then
        warn "Kegagalan terjadi di sekitar composer install — membersihkan manifest paket"
        warn "(bootstrap/cache/packages.php & services.php) agar artisan tidak fatal."
        rm -f "$APP_DIR/bootstrap/cache/packages.php" \
              "$APP_DIR/bootstrap/cache/services.php" 2>/dev/null || true
    fi

    if [ "$MAINTENANCE_ACTIVE" = "true" ]; then
        warn "Mengembalikan situs keluar dari maintenance mode (artisan up)..."
        if "$PHP_BIN" artisan up 2>/dev/null; then
            info "Situs sudah keluar dari maintenance mode."
        else
            warn "Gagal menjalankan 'artisan up' — jalankan MANUAL sekarang: $PHP_BIN artisan up"
        fi
        MAINTENANCE_ACTIVE=false
    fi

    echo ""
    warn "Perbaiki penyebab kegagalan di atas, lalu jalankan ulang: bash update.sh --theme $THEME"
}

# ERR: perintah gagal (set -e) -> rollback lalu keluar dengan exit code asli
on_error() {
    local exit_code=$?
    FAILURE_HANDLED=true
    cleanup_on_failure "$exit_code"
    exit "$exit_code"
}

# EXIT: jalur sukses sudah men-set DEPLOY_FINISHED=true; jalur gagal yang keluar
# lewat error()/exit tetap di-rollback di sini (tidak dobel karena flag).
on_exit() {
    local exit_code=$?
    if [ "$DEPLOY_FINISHED" != "true" ] && [ "$FAILURE_HANDLED" != "true" ]; then
        cleanup_on_failure "$exit_code"
    fi
}

trap on_error ERR
trap 'on_error' INT TERM
trap on_exit EXIT
ROLLBACK_ARMED=true

# 1. Backup database (opsional, tapi direkomendasikan)
#    Sifatnya NON-FATAL (deploy tetap lanjut jika backup gagal), tapi kegagalan
#    harus TERLIHAT JELAS agar admin segera backup manual.
CURRENT_STEP="backup database"
info "Membuat backup database..."
BACKUP_DIR="$APP_DIR/storage/backups"
mkdir -p "$BACKUP_DIR"
BACKUP_FILE="$BACKUP_DIR/db_backup_${THEME}_$(date +%Y%m%d_%H%M%S).sql"
if command -v mysqldump &>/dev/null; then
    # Kredensial DB dibaca langsung dari .env dengan grep/sed (murni-bash,
    # tanpa php) agar tidak ikut fatal saat binary php bermasalah/versi salah.
    DB_NAME_CHECK=$(env_get DB_DATABASE)
    DB_USER=$(env_get DB_USERNAME)
    DB_PASS=$(env_get DB_PASSWORD)
    if [ -n "$DB_NAME_CHECK" ]; then
        BACKUP_OK=false
        if [ -n "$DB_PASS" ]; then
            if mysqldump -u "$DB_USER" -p"$DB_PASS" "$DB_NAME_CHECK" > "$BACKUP_FILE" 2>/dev/null; then
                BACKUP_OK=true
            fi
        else
            if mysqldump -u "$DB_USER" "$DB_NAME_CHECK" > "$BACKUP_FILE" 2>/dev/null; then
                BACKUP_OK=true
            fi
        fi
        if [ "$BACKUP_OK" = true ] && [ -s "$BACKUP_FILE" ]; then
            info "Backup database tersimpan: $BACKUP_FILE"
        else
            rm -f "$BACKUP_FILE" 2>/dev/null || true
            warn "[!] DATABASE TIDAK TERBACKUP — jalankan backup manual segera!"
            warn "    Perintah manual: mysqldump -u <user> -p <db_name> > storage/backups/manual_$(date +%Y%m%d_%H%M%S).sql"
            warn "    Deploy dilanjutkan TANPA backup. Pastikan backup manual SEGERA setelah deploy."
        fi
    else
        warn "[!] DB_DATABASE kosong di .env — backup database TIDAK dibuat."
        warn "    [!] DATABASE TIDAK TERBACKUP — jalankan backup manual segera!"
    fi
else
    warn "mysqldump tidak ditemukan. Backup database dilewati."
    warn "[!] DATABASE TIDAK TERBACKUP — instal mysql-client / jalankan backup manual segera!"
fi

# 2. Guard perubahan lokal SEBELUM git pull
#    Prinsip: JANGAN PERNAH menimpa kerja user secara senyap.
#    - Perubahan HANYA mode/permission (chmod) -> aman dikembalikan otomatis.
#    - Perubahan ISI nyata -> script BERHENTI + memberi instruksi (stash/discard).
CURRENT_STEP="cek perubahan lokal git"
info "Memeriksa perubahan lokal (git)..."

MODE_ONLY_FILES=()
CONTENT_CHANGED_FILES=()

# Konflik merge yang belum diselesaikan -> git pull PASTI gagal. Berhenti lebih awal.
UNMERGED_FILES="$(git diff --name-only --diff-filter=U 2>/dev/null || true)"
if [ -n "$UNMERGED_FILES" ]; then
    echo ""
    echo -e "${RED}Ada konflik merge yang belum diselesaikan pada file berikut:${NC}"
    printf '%s\n' "$UNMERGED_FILES" | sed 's/^/  - /'
    echo ""
    echo "Selesaikan konflik dulu, lalu jalankan ulang: bash update.sh --theme $THEME"
    echo ""
    exit 1
fi

# Klasifikasi satu file: hanya mode/permission, atau ada perubahan isi?
# `git diff --numstat` menghasilkan "0  0  <file>" bila TIDAK ada baris berubah
# (artinya yang berubah hanya mode file / permission).
classify_local_file() {
    local file="$1"
    local numstat added deleted

    numstat="$(git diff --numstat -- "$file" 2>/dev/null | head -n1)"
    if [ -z "$numstat" ]; then
        # Tidak ada perubahan di working tree -> cek perubahan yang sudah di-stage
        numstat="$(git diff --cached --numstat -- "$file" 2>/dev/null | head -n1)"
    fi
    if [ -z "$numstat" ]; then
        # Tidak terdeteksi sebagai diff -> anggap aman-tidak, perlakukan sebagai isi
        CONTENT_CHANGED_FILES+=("$file")
        return 0
    fi

    added="$(printf '%s' "$numstat" | awk '{print $1}')"
    deleted="$(printf '%s' "$numstat" | awk '{print $2}')"
    if [ "$added" = "0" ] && [ "$deleted" = "0" ]; then
        MODE_ONLY_FILES+=("$file")
    else
        CONTENT_CHANGED_FILES+=("$file")
    fi
}

while IFS= read -r changed_file; do
    [ -n "$changed_file" ] || continue
    classify_local_file "$changed_file"
done < <( { git diff --name-only 2>/dev/null || true; git diff --cached --name-only 2>/dev/null || true; } | sort -u )

# Mode-only -> kembalikan otomatis (isi file tidak hilang, hanya permission/mode)
if [ "${#MODE_ONLY_FILES[@]}" -gt 0 ]; then
    warn "Perubahan HANYA mode/permission (isi file tidak berubah):"
    printf '    - %s\n' "${MODE_ONLY_FILES[@]}"
    info "Mengembalikan mode file tersebut (git checkout -- <file>)..."
    git checkout -- "${MODE_ONLY_FILES[@]}" || warn "Gagal mengembalikan sebagian mode file."
fi

# Perubahan isi nyata -> BERHENTI, jangan timpa pekerjaan user
if [ "${#CONTENT_CHANGED_FILES[@]}" -gt 0 ]; then
    echo ""
    echo -e "${RED}Ada perubahan lokal pada file berikut yang akan tertimpa git pull:${NC}"
    printf '  - %s\n' "${CONTENT_CHANGED_FILES[@]}"
    echo ""
    echo "Simpan dulu:   git stash push -u ${CONTENT_CHANGED_FILES[*]}"
    echo "Buang saja:    git checkout -- ${CONTENT_CHANGED_FILES[*]}"
    echo "Lalu jalankan ulang: bash update.sh --theme $THEME"
    echo ""
    warn "Update DIHENTIKAN sebelum menyentuh file apa pun — TIDAK ada perubahan yang dibuang."
    exit 1
fi

info "Tidak ada perubahan lokal yang berisiko."

# 2b. Laporkan file untracked yang akan dihapus `git clean -fd` (JANGAN senyap)
UNTRACKED_FILES="$(git ls-files --others --exclude-standard 2>/dev/null || true)"
if [ -n "$UNTRACKED_FILES" ]; then
    warn "File/direktori untracked berikut akan DIHAPUS oleh 'git clean -fd':"
    printf '%s\n' "$UNTRACKED_FILES" | sed 's/^/    - /'
    warn "Dikecualikan (TIDAK dihapus): .env, .env.production*, public/uploads, public/.well-known,"
    warn "public/.user.ini, storage/{backups,logs,framework/cache,framework/sessions}, bootstrap/cache"
    info "Memberi waktu 5 detik — tekan Ctrl+C bila ada yang harus disimpan..."
    sleep 5
else
    info "Tidak ada file untracked."
fi

# ⭐ PENTING: gunakan -e EXCLUDES untuk melindungi data production.
#    -fdX TIDAK aman di sini: storage/framework/cache/data, storage/framework/sessions,
#    storage/logs, dll justru DIIGNORE oleh .gitignore Laravel → -fdX akan menghapusnya.
#    Dengan -e, direktori data production (uploads, backups, cache, sessions, logs,
#    bootstrap/cache) dijamin tetap ada.
CURRENT_STEP="git clean (file untracked)"
git clean -fd \
    -e public/.user.ini \
    -e public/.well-known \
    -e public/uploads \
    -e .env \
    -e .env.production \
    -e .env.production.maudu \
    -e .env.production.telkom \
    -e storage/backups \
    -e storage/framework/cache \
    -e storage/framework/sessions \
    -e storage/logs \
    -e bootstrap/cache

CURRENT_STEP="git pull"
info "Pulling perubahan terbaru dari git..."
if ! git pull origin "$GIT_BRANCH"; then
    error "Gagal 'git pull origin $GIT_BRANCH'. Periksa koneksi/konflik remote, lalu jalankan ulang: bash update.sh --theme $THEME"
fi

# Pastikan script tetap executable setelah pull
chmod +x "$APP_DIR/deploy.sh" 2>/dev/null || true
chmod +x "$APP_DIR/update.sh" 2>/dev/null || true

# Buat direktori yang mungkin belum ada (aman jika sudah ada)
mkdir -p "$APP_DIR/storage/logs"
mkdir -p "$APP_DIR/storage/framework/cache/data"
mkdir -p "$APP_DIR/storage/framework/sessions"
mkdir -p "$APP_DIR/storage/framework/views"
mkdir -p "$APP_DIR/storage/app/public"
mkdir -p "$APP_DIR/storage/app/private"
mkdir -p "$APP_DIR/public/uploads"
mkdir -p "$APP_DIR/bootstrap/cache"
mkdir -p "$APP_DIR/storage/backups"

# 3. Bersihkan cache paket/provider SEBELUM composer install.
# Jika tidak, bootstrap/cache/packages.php & services.php bisa masih merujuk
# paket yang baru dihapus oleh `composer install --no-dev` (mis.
# barryvdh/laravel-debugbar), dan SELURUH perintah artisan menjadi fatal:
#   Class "Barryvdh\Debugbar\ServiceProvider" not found
#   (Application.php line 961)
# File ini git-ignored (.gitignore: /bootstrap/cache/*.php) sehingga aman dihapus;
# Laravel akan meregenerasinya otomatis.
CURRENT_STEP="bersihkan manifest paket (pre-composer)"
info "Membersihkan cache paket/provider sebelum composer install..."
rm -f "$APP_DIR/bootstrap/cache/packages.php" \
      "$APP_DIR/bootstrap/cache/services.php"

# 4. Aktifkan Maintenance Mode
#    Ditempatkan TEPAT SEBELUM composer install, BUKAN di awal script — langkah
#    sebelumnya (backup, cek git, pull, bersihkan manifest) belum mengubah apa
#    pun yang membuat situs perlu down.
#    FAIL-FAST: jika artisan down gagal, deploy DIHENTIKAN.
CURRENT_STEP="maintenance mode (artisan down)"
info "Mengaktifkan maintenance mode..."
if ! "$PHP_BIN" artisan down --refresh=15 --retry=60 --render="errors::503"; then
    error "Gagal mengaktifkan maintenance mode (artisan down). Periksa $PHP_BIN & .env, lalu jalankan ulang script."
fi
MAINTENANCE_ACTIVE=true

# 5. Install/update dependencies PHP
#    - Dijalankan via run_composer() -> memakai $PHP_BIN yang benar (bukan php
#      di PATH yang bisa versi lama) + menimpa disable_functions untuk putenv.
#    - FAIL-FAST: jika composer install gagal, deploy berhenti; site otomatis
#      keluar dari maintenance mode via trap rollback.
CURRENT_STEP="composer install"
info "Menginstall dependencies PHP (production)..."
COMPOSER_IN_PROGRESS=true
if ! run_composer install --no-dev --optimize-autoloader --no-interaction; then
    error "composer install GAGAL — deploy dihentikan. Cek output composer di atas (versi PHP / disable_functions / koneksi), lalu jalankan ulang script."
fi
COMPOSER_IN_PROGRESS=false

# 6. Regenerasi manifest paket dari kondisi paket SEBENARNYA
#    `package:discover` menulis ulang bootstrap/cache/packages.php berdasarkan
#    vendor/composer/installed.json saat ini. Inilah yang menjamin provider yang
#    sudah dihapus (mis. Barryvdh\Debugbar\ServiceProvider) TIDAK pernah tersisa
#    dan membuat SELURUH perintah artisan fatal.
CURRENT_STEP="package:discover"
info "Menjalankan package:discover (regenerasi manifest paket)..."
if ! "$PHP_BIN" artisan package:discover --ansi; then
    warn "package:discover gagal — membersihkan manifest lalu mencoba sekali lagi..."
    rm -f "$APP_DIR/bootstrap/cache/packages.php" \
          "$APP_DIR/bootstrap/cache/services.php" 2>/dev/null || true
    if ! "$PHP_BIN" artisan package:discover --ansi; then
        error "package:discover GAGAL dua kali. Perbaiki masalah paket di atas, lalu jalankan manual: $PHP_BIN artisan package:discover -v"
    fi
fi
info "Manifest paket berhasil diregenerasi."

# 7. Smoke test: pastikan `php artisan` benar-benar bisa dipanggil
#    Inti kebutuhan: setelah update.sh selesai, `php artisan` HARUS aman dipakai.
CURRENT_STEP="smoke test artisan"
info "Smoke test: memastikan 'php artisan' berjalan normal..."
if ! "$PHP_BIN" artisan about >/dev/null 2>&1; then
    warn "artisan masih GAGAL setelah composer install — mencoba pemulihan otomatis..."
    rm -f "$APP_DIR/bootstrap/cache/packages.php" \
          "$APP_DIR/bootstrap/cache/services.php" 2>/dev/null || true
    "$PHP_BIN" artisan package:discover --ansi || true
    if ! "$PHP_BIN" artisan about >/dev/null 2>&1; then
        error "Pemulihan otomatis gagal — 'php artisan' masih error. Jalankan manual: $PHP_BIN artisan package:discover -v"
    fi
    warn "Pemulihan otomatis BERHASIL — 'php artisan' normal kembali."
fi
info "Smoke test artisan OK."

# 8. Install/update dependencies Node.js & build assets
CURRENT_STEP="build assets (npm)"
if [ -f "package.json" ]; then
    info "Menginstall dependencies Node.js..."
    $NPM_BIN ci

    info "Building assets (Vite)..."
    $NPM_BIN run build
else
    warn "package.json tidak ditemukan. Build assets dilewati."
fi

# 9. Jalankan migrasi database
CURRENT_STEP="migrasi database"
info "Menjalankan migrasi database..."
if ! "$PHP_BIN" artisan migrate --force; then
    error "Migrasi database GAGAL — deploy dihentikan (situs dikembalikan dari maintenance mode)."
fi

# 10. Seed roles, permissions & settings Spatie — IDEMPOTEN, aman diulang
#     Urutan resmi (sama dengan deploy.sh):
#       RoleSeeder -> PermissionSeeder -> AttendanceSettingSeeder
#     Semua seeder di bawah memakai updateOrCreate/firstOrCreate sehingga aman
#     dijalankan berkali-kali (tidak menduplikasi data).
#
#     ⚠️ JANGAN memanggil RolePermissionSeeder di sini (juga di deploy.sh).
#     Seeder itu sudah @deprecated dan DESTRUKTIF: ia memberi role `admin`
#     SEMUA permission kecuali users.* sehingga admin ikut mendapat
#     surat.settings, surat.out.delete, surat.out.edit_number, surat.in.delete
#     yang seharusnya khusus superadmin (matriks permission surat jadi bocor).
#     Bila terlanjur dijalankan di server, pulihkan dengan:
#        php artisan db:seed --class=PermissionSeeder --force
CURRENT_STEP="seeder (roles/permissions/attendance)"
info "Sync roles, permissions & attendance settings..."

if [ -f "$APP_DIR/database/seeders/RoleSeeder.php" ]; then
    if "$PHP_BIN" artisan db:seed --class=RoleSeeder --force; then
        info "  ✓ RoleSeeder"
    else
        warn "  ✗ RoleSeeder gagal — periksa output di atas."
    fi
else
    warn "  - RoleSeeder tidak ada, dilewati."
fi

if "$PHP_BIN" artisan db:seed --class=PermissionSeeder --force; then
    info "  ✓ PermissionSeeder"
else
    warn "  ✗ PermissionSeeder gagal — permission bisa tidak lengkap. Periksa output di atas."
fi

if "$PHP_BIN" artisan db:seed --class=AttendanceSettingSeeder --force; then
    info "  ✓ AttendanceSettingSeeder"
else
    warn "  ✗ AttendanceSettingSeeder gagal — settings absensi default mungkin belum terisi."
fi

# 11. Clear cache lama (individual commands — hindari optimize:clear mbstring error)
CURRENT_STEP="clear cache"
info "Membersihkan cache lama..."
"$PHP_BIN" artisan cache:clear
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan view:clear
"$PHP_BIN" artisan event:clear

# 12. Optimasi Laravel
CURRENT_STEP="optimasi cache"
info "Mengoptimasi aplikasi..."
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache

# 13. Link storage (jika belum)
CURRENT_STEP="storage link"
info "Memastikan storage link..."
if [ -L "$APP_DIR/public/storage" ]; then
    info "  ✓ Storage link sudah ada. Melewati."
else
    "$PHP_BIN" artisan storage:link 2>/dev/null || warn "Gagal membuat storage link. Buat manual: php artisan storage:link"
fi

# 14. Seed theme settings (safe — tidak overwrites data existing)
CURRENT_STEP="seeder theme settings"
info "Seed theme settings..."
if "$PHP_BIN" artisan db:seed --class=ThemeSettingsSeeder --force; then
    info "  ✓ ThemeSettingsSeeder"
else
    warn "  ✗ ThemeSettingsSeeder dilewati (gagal/absen) — jalankan manual bila perlu."
fi

# 15. Seed static pages — GATED: hanya jalan jika SEED_STATIC_PAGES=true (opt-in).
# Alasan: StaticPageGenerator sebelumnya menimpa field menu (is_menu/menu_title/menu_position)
# setiap deploy → menu header yang sudah dikustomisasi admin hilang/reset.
# Default: DILEWATKAN agar produksi tidak otomatis menjalankannya setiap deploy.
# Jalankan bila diperlukan: SEED_STATIC_PAGES=true bash update.sh --theme <tema>
# atau manual: php artisan tinker --execute="app(\App\Services\StaticPageGenerator::class)->generate()"
# (Generator versi terbaru sudah aman: page baru non-menu + menu_position default 'header',
#  page existing tidak menimpa field menu.)
# Sifatnya GAGAL-SOFT: jika seed error, deploy TETAP lanjut (tidak dianggap gagal).
if [ "${SEED_STATIC_PAGES:-false}" = "true" ]; then
    info "Seed static pages (SEED_STATIC_PAGES=true)..."
    "$PHP_BIN" artisan tinker --execute="app(\App\Services\StaticPageGenerator::class)->generate()" \
        || warn "[WARN] Seed static pages gagal. Melanjutkan deploy..."
else
    info "Seed static pages dilewati (set SEED_STATIC_PAGES=true untuk menjalankan)."
fi

# 16. Restart queue worker
CURRENT_STEP="queue restart"
info "Merestart queue worker..."
"$PHP_BIN" artisan queue:restart

# 17. Restart scheduler (jika menggunakan supervisor)
CURRENT_STEP="scheduler"
info "Merestart scheduler..."
"$PHP_BIN" artisan schedule:run 2>/dev/null || true

# 18. Set permission yang benar
CURRENT_STEP="permission file & ownership"
info "Mengatur permission..."

# Deteksi user web server (www-data untuk Ubuntu/Debian, www untuk aaPanel/BT Panel)
WEB_USER="www-data"
if id "www" &>/dev/null; then
    WEB_USER="www"
fi

# Set permission direktori writable
chmod -R 775 "$APP_DIR/storage" 2>/dev/null || true
chmod -R 775 "$APP_DIR/bootstrap/cache" 2>/dev/null || true
chmod -R 775 "$APP_DIR/public/uploads" 2>/dev/null || true
chmod 775 "$APP_DIR/public" 2>/dev/null || true

# Fix permission static assets (assets_telkom, assets_maudu, dll)
# File: 644 (readable), Direktori: 755 (traversable) — hindari 403 Forbidden
info "Memperbaiki permission static assets..."
for ASSETS_DIR in "$APP_DIR"/public/assets_*/; do
    if [ -d "$ASSETS_DIR" ]; then
        find "$ASSETS_DIR" -type d -exec chmod 755 {} \; 2>/dev/null || true
        find "$ASSETS_DIR" -type f -exec chmod 644 {} \; 2>/dev/null || true
        info "  ✓ $(basename "$ASSETS_DIR") — permission diperbaiki"
    fi
done

# Set ownership ke web server user
chown -R "$WEB_USER:$WEB_USER" "$APP_DIR/storage" 2>/dev/null || warn "Gagal chown storage. Coba: sudo chown -R $WEB_USER:$WEB_USER $APP_DIR/storage"
chown -R "$WEB_USER:$WEB_USER" "$APP_DIR/bootstrap/cache" 2>/dev/null || warn "Gagal chown bootstrap/cache."
chown -R "$WEB_USER:$WEB_USER" "$APP_DIR/public/uploads" 2>/dev/null || true

# Set permission file spesifik
find "$APP_DIR/storage" -type f -exec chmod 664 {} \; 2>/dev/null || true
find "$APP_DIR/storage" -type d -exec chmod 775 {} \; 2>/dev/null || true
chmod -R o-w "$APP_DIR/storage" 2>/dev/null || true

# 19. Cleanup backup lama (simpan 7 hari terakhir)
CURRENT_STEP="cleanup backup lama"
info "Membersihkan backup lama..."
find "$BACKUP_DIR" -name "db_backup_*.sql" -mtime +7 -delete 2>/dev/null || true

# 20. Cleanup old logs (simpan 30 hari terakhir)
CURRENT_STEP="cleanup log lama"
info "Membersihkan log lama..."
find "$APP_DIR/storage/logs" -name "*.log" -mtime +30 -delete 2>/dev/null || true

# 21. Cleanup old views cache
CURRENT_STEP="cleanup view cache lama"
info "Membersihkan view cache lama..."
find "$APP_DIR/storage/framework/views" -name "*.php" -mtime +7 -delete 2>/dev/null || true

# 22. Nonaktifkan Maintenance Mode
#     WAJIB selalu jalan — baik jalur sukses (di sini) maupun jalur gagal (trap).
CURRENT_STEP="maintenance mode (artisan up)"
info "Menonaktifkan maintenance mode..."
if "$PHP_BIN" artisan up; then
    info "  ✓ Situs kembali online."
else
    warn "  ✗ 'artisan up' gagal — jalankan manual: $PHP_BIN artisan up"
fi
MAINTENANCE_ACTIVE=false
DEPLOY_FINISHED=true

# 23. Verifikasi akhir — bukti bahwa `php artisan` AMAN setelah update
#     Inilah yang membuat admin yakin bisa langsung menjalankan `php artisan`
#     (termasuk seeder tambahan) setelah update.sh selesai.
CURRENT_STEP="verifikasi akhir"
info "Verifikasi akhir..."

if "$PHP_BIN" artisan about >/dev/null 2>&1; then
    info "  ✓ 'php artisan' berjalan normal (tanpa fatal error)"
else
    warn "  ✗ 'php artisan about' masih gagal. Perbaiki manual:"
    warn "      rm -f bootstrap/cache/packages.php bootstrap/cache/services.php"
    warn "      $PHP_BIN artisan package:discover -v"
fi

if [ -f "$APP_DIR/bootstrap/cache/packages.php" ]; then
    info "  ✓ bootstrap/cache/packages.php ada (manifest paket sinkron)"
else
    warn "  ✗ bootstrap/cache/packages.php tidak ada — jalankan: $PHP_BIN artisan package:discover"
fi

if [ -f "$APP_DIR/bootstrap/cache/config.php" ]; then
    info "  ✓ config cache aktif (bootstrap/cache/config.php)"
else
    warn "  ✗ config cache tidak ada — jalankan: $PHP_BIN artisan config:cache"
fi

theme_info "Maintenance mode : NONAKTIF (artisan up sudah dijalankan)"
echo ""

info "Ringkasan environment (php artisan about):"
ABOUT_SUMMARY="$("$PHP_BIN" artisan about --only=environment --only=cache 2>/dev/null || true)"
if [ -z "$ABOUT_SUMMARY" ]; then
    ABOUT_SUMMARY="$("$PHP_BIN" artisan about 2>/dev/null || true)"
fi
if [ -n "$ABOUT_SUMMARY" ]; then
    printf '%s\n' "$ABOUT_SUMMARY" | sed 's/^/    /'
else
    warn "Tidak bisa menampilkan 'php artisan about'."
fi
echo ""

# =============================================================================
# Selesai
# =============================================================================
echo ""
echo "============================================="
echo -e "  ${GREEN}✅ Update $THEME selesai!${NC}"
echo "============================================="
echo ""
theme_info "Website    : $APP_URL"
theme_info "Theme      : $THEME"
theme_info "Database   : $DB_NAME"
echo ""
info "Update selesai. Semua cache sudah dibangun & 'php artisan' terverifikasi normal."
echo ""
info "Seeder yang SUDAH dijalankan otomatis oleh update.sh (idempoten, aman diulang):"
echo "  - RoleSeeder"
echo "  - PermissionSeeder"
echo "  - AttendanceSettingSeeder"
echo "  - ThemeSettingsSeeder (fail-soft)"
echo ""
info "Seeder TAMBAHAN (di luar daftar di atas) jalankan manual, contoh:"
echo "  php artisan db:seed --class=PageSeeder --force"
echo "  php artisan db:seed --class=MenuSeeder --force"
echo "  ⚠️  JANGAN jalankan RolePermissionSeeder — @deprecated & DESTRUKTIF."
echo ""
info "Jangan lupa cek:"
echo "  - Website bisa diakses: $APP_URL"
echo "  - Queue worker berjalan (supervisord)"
echo "  - Log error: storage/logs/laravel.log"
echo "  - Backup database: storage/backups/"
echo ""
info "Rollback jika ada masalah:"
echo "  - Database: mysql -u user -p $DB_NAME < storage/backups/db_backup_${THEME}_YYYYMMDD_HHMMSS.sql"
echo "  - Code: git checkout <previous-commit>"
echo ""
