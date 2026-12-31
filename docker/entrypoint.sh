#!/usr/bin/env bash
set -e

cd /var/www/html

echo "▶ Esperando variables de entorno..."

# Generar APP_KEY si no viene seteada (solo primera vez)
if [ -z "${APP_KEY:-}" ]; then
    echo "⚠ APP_KEY no definida. Genera una con: php artisan key:generate --show"
fi

# El disco persistente de Render monta en /var/data; usamos esa ruta
# para storage/app/public si está disponible.
if [ -d "/var/data" ]; then
    echo "▶ Disco persistente detectado en /var/data"
    mkdir -p /var/data/app/public /var/data/app/private
    # La carpeta entera: si queda algo en su sitio, el enlace se crea dentro.
    rm -rf storage/app
    ln -s /var/data/app storage/app
    chown -R www-data:www-data /var/data
fi

mkdir -p storage/app/public storage/app/private
chown www-data:www-data storage/app/public storage/app/private

# Crear el symlink público → storage/app/public
php artisan storage:link --force || true

echo "▶ Optimizando configuración..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "▶ Ejecutando migraciones..."
php artisan migrate --force

# Si la tabla users está vacía, seedeamos datos iniciales.
USERS_COUNT=$(php artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null | tr -d '[:space:]' || echo "0")
if [ "${USERS_COUNT}" = "0" ]; then
    echo "▶ DB vacía, ejecutando seeders iniciales..."
    php artisan db:seed --force || true
fi

echo "✓ App lista. Iniciando Apache en el puerto ${PORT}"
exec "$@"
