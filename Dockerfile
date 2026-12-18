FROM php:8.4-cli

# Evitar prompts interactivos durante la instalación de paquetes del sistema
ENV DEBIAN_FRONTEND=noninteractive
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV PORT=10000

# 1. Dependencias del sistema requeridas por extensiones PHP, DomPDF, SQLite, PostgreSQL y Node.js 22
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    gnupg \
    libfreetype6-dev \
    libicu-dev \
    libjpeg62-turbo-dev \
    libonig-dev \
    libpng-dev \
    libpq-dev \
    libsqlite3-dev \
    libwebp-dev \
    libzip-dev \
    sqlite3 \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# 2. Habilitar extensiones PHP requeridas por Laravel 13, DomPDF (gd/mbstring), intl, SQLite y PostgreSQL
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_sqlite \
        pdo_pgsql \
        pgsql \
        mbstring \
        zip \
        gd \
        intl \
        bcmath

# 3. Instalar Composer desde la imagen oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 4. Instalar Node.js 22 LTS para compilar assets de Vite/Tailwind
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# 5. Copiar código del proyecto (respetando .dockerignore)
COPY . .

# Asegurar que no queden restos de desarrollo (Vite HMR o SQLite local) dentro de la imagen
RUN rm -f public/hot public/fonts-manifest.dev.json database/database.sqlite

# 6. Preparar directorios de Laravel antes de composer package:discover
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# 7. Instalar dependencias PHP de producción (antes de Vite para que Tailwind escanee Flux/Laravel stubs)
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 8. Instalar dependencias frontend y compilar assets de producción con Vite
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi \
    && npm run build \
    && rm -rf node_modules \
    && chmod -R 775 storage bootstrap/cache

# 9. Instalar script de arranque (normalizando saltos de línea LF para compatibilidad Windows -> Linux)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
