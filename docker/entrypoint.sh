#!/usr/bin/env sh
set -eu

# 1. Asegurar directorios de almacenamiento de Laravel con permisos de escritura
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R 775 storage bootstrap/cache

# 2. Garantizar que no exista archivo public/hot en producción
rm -f public/hot

# 3. Persistencia segura de SQLite (nunca sobrescribe ni elimina una base de datos existente)
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/var/data/database.sqlite}"
    DB_DIR="$(dirname "$DB_PATH")"

    if [ ! -d "$DB_DIR" ]; then
        mkdir -p "$DB_DIR" || {
            echo "ERROR: No se pudo crear el directorio de base de datos: $DB_DIR" >&2
            exit 1
        }
    fi

    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH" || {
            echo "ERROR: No se pudo crear el archivo SQLite en: $DB_PATH" >&2
            exit 1
        }
        chmod 664 "$DB_PATH" || true
    fi

    if [ ! -r "$DB_PATH" ] || [ ! -w "$DB_PATH" ]; then
        echo "ERROR: El proceso PHP no tiene permisos de lectura/escritura sobre: $DB_PATH" >&2
        exit 1
    fi

    echo "SQLite persistente verificado en: $DB_PATH"
fi

# 4. Preparar almacenamiento público persistente (logotipos de empresa) y enlace simbólico
if [ -n "${FILESYSTEM_PUBLIC_ROOT:-}" ]; then
    PUBLIC_STORAGE_DIR="${FILESYSTEM_PUBLIC_ROOT}"
elif [ "${APP_ENV:-production}" = "production" ]; then
    PUBLIC_STORAGE_DIR="/var/data/public"
else
    PUBLIC_STORAGE_DIR="/var/www/html/storage/app/public"
fi

if [ ! -d "$PUBLIC_STORAGE_DIR" ]; then
    mkdir -p "$PUBLIC_STORAGE_DIR" || {
        echo "ERROR: No se pudo crear el directorio público persistente: $PUBLIC_STORAGE_DIR" >&2
        exit 1
    }
fi

chmod 775 "$PUBLIC_STORAGE_DIR" || true

if [ ! -w "$PUBLIC_STORAGE_DIR" ]; then
    echo "ERROR: El proceso PHP no tiene permisos de escritura sobre: $PUBLIC_STORAGE_DIR" >&2
    exit 1
fi

if [ -L public/storage ] && [ "$(readlink public/storage)" != "$PUBLIC_STORAGE_DIR" ]; then
    rm -f public/storage
fi

if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction || {
        echo "ERROR: No se pudo crear el enlace simbólico public/storage -> $PUBLIC_STORAGE_DIR" >&2
        exit 1
    }
fi

echo "Almacenamiento público verificado en: $PUBLIC_STORAGE_DIR"

# 5. Ejecutar migraciones pendientes sobre la base de datos persistente e iniciar Laravel
php artisan migrate --force && exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
