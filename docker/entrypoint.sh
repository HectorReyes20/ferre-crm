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

# 3. Verificación de base de datos según DB_CONNECTION (SQLite o PostgreSQL)
DB_DRIVER="${DB_CONNECTION:-sqlite}"

if [ "$DB_DRIVER" = "sqlite" ]; then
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

    echo "SQLite verificado en: $DB_PATH"
elif [ "$DB_DRIVER" = "pgsql" ]; then
    MAX_RETRIES="${DB_CONNECT_MAX_RETRIES:-10}"
    RETRY_DELAY="${DB_CONNECT_RETRY_DELAY:-3}"
    ATTEMPT=1
    CONNECTED=0

    echo "PostgreSQL configurado (DB_CONNECTION=pgsql). Verificando conectividad (máximo ${MAX_RETRIES} intentos)..."

    while [ "$ATTEMPT" -le "$MAX_RETRIES" ]; do
        if php -r '
            require "/var/www/html/vendor/autoload.php";
            $app = require "/var/www/html/bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            Illuminate\Support\Facades\DB::connection("pgsql")->getPdo();
        ' 2>/tmp/pgsql_connect.err; then
            CONNECTED=1
            echo "Conexión a PostgreSQL establecida (intento ${ATTEMPT}/${MAX_RETRIES})."
            break
        fi

        LAST_ERR="$(cat /tmp/pgsql_connect.err 2>/dev/null || true)"
        echo "Intento ${ATTEMPT}/${MAX_RETRIES} fallido conectando a PostgreSQL: ${LAST_ERR}" >&2

        if [ "$ATTEMPT" -lt "$MAX_RETRIES" ]; then
            sleep "$RETRY_DELAY"
        fi
        ATTEMPT=$((ATTEMPT + 1))
    done

    rm -f /tmp/pgsql_connect.err

    if [ "$CONNECTED" -ne 1 ]; then
        echo "ERROR: No se pudo establecer conexión con PostgreSQL tras ${MAX_RETRIES} intentos." >&2
        exit 1
    fi
else
    echo "Motor de base de datos configurado: ${DB_DRIVER}"
fi

# 4. Preparar almacenamiento público y enlace simbólico (sin asumir /var/data en Render Free)
if [ -n "${FILESYSTEM_PUBLIC_ROOT:-}" ]; then
    PUBLIC_STORAGE_DIR="${FILESYSTEM_PUBLIC_ROOT}"
else
    PUBLIC_STORAGE_DIR="/var/www/html/storage/app/public"
fi

if [ ! -d "$PUBLIC_STORAGE_DIR" ]; then
    mkdir -p "$PUBLIC_STORAGE_DIR" || {
        echo "ERROR: No se pudo crear el directorio de almacenamiento público: $PUBLIC_STORAGE_DIR" >&2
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

# 5. Ejecutar migraciones pendientes e iniciar Laravel en el puerto dinámico de Render
php artisan migrate --force && exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
