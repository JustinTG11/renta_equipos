#!/bin/sh
# Prepara la aplicación antes de arrancar el contenedor.
set -e

# 1. Archivo .env y clave de la aplicación
if [ ! -f .env ]; then
    cp .env.example .env
fi
if ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force --no-interaction
fi

# 2. Enlace public/storage → storage/app/public (para ver las fotos de los equipos)
php artisan storage:link --force --no-interaction >/dev/null 2>&1 || true

# 3. Migraciones, datos de prueba y fotos nuevas de database/seeders/imagenes (solo en "app")
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction
    php artisan equipos:cargar-fotos --no-interaction
    php artisan comprobantes:emitir-faltantes --no-interaction
fi

exec "$@"
