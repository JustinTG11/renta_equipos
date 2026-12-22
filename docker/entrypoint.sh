#!/bin/sh
# Prepara la aplicación antes de arrancar el contenedor.
set -e

# 1. Valores por defecto para lo que no venga en las variables de entorno.
#    Las variables reales (env_file en Docker Compose, Variables en Railway) siempre tienen prioridad.
#    En la imagen final este .env ya viene creado desde .env.example (el código es de solo lectura).
if [ ! -f .env ]; then
    cp .env.example .env
fi

# 2. Clave de la aplicación (APP_KEY).
#    Si no se definió en .env, se genera una sola vez y se guarda en el volumen "claves",
#    así la API, el worker y el scheduler comparten la misma clave y sobrevive a recrear contenedores.
if [ -z "${APP_KEY:-}" ]; then
    archivo=storage/claves/app_key
    mkdir -p storage/claves
    if [ ! -s "$archivo" ]; then
        temporal="$archivo.$$"
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$temporal"
        # "ln" falla si otro contenedor ya creó la clave: gana el primero y nadie la pisa
        ln "$temporal" "$archivo" 2>/dev/null || true
        rm -f "$temporal"
    fi
    APP_KEY="$(cat "$archivo")"
    export APP_KEY
fi

# 3. Enlace public/storage → storage/app/public (para ver las fotos de los equipos)
#    En la imagen final ya existe; aquí solo se crea si falta (perfil de desarrollo)
if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction >/dev/null 2>&1 || true
fi

# 4. Migraciones, datos de prueba y fotos nuevas de database/seeders/imagenes (solo en "app")
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction
    php artisan equipos:cargar-fotos --no-interaction
    php artisan equipos:cargar-fotos database/seeders/imagenes/sonido-andino --empresa=sonido-andino --no-interaction
    php artisan comprobantes:emitir-faltantes --no-interaction
fi

exec "$@"
