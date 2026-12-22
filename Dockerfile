# Imagen de la API RentaEquipos (Laravel 13 + PHP 8.3), construida en varias etapas.
#   builder     → compila extensiones e instala dependencias con Composer (sin las de desarrollo)
#   desarrollo  → igual que builder pero con dependencias de desarrollo (solo compose.dev.yaml)
#   runtime     → imagen final mínima: código, vendor/ y extensiones; sin compiladores ni Composer
# La última etapa (runtime) es la que se construye por defecto (Docker Compose y Railway).

ARG PHP_IMAGE=php:8.3-cli-alpine

# ---------------------------------------------------------------------------
# Etapa 1: builder
# ---------------------------------------------------------------------------
FROM ${PHP_IMAGE} AS builder

# Herramientas de compilación: solo existen en esta etapa
RUN apk add --no-cache $PHPIZE_DEPS postgresql-dev git unzip \
    && docker-php-ext-install pdo_pgsql \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Primero solo las dependencias, para aprovechar la caché de Docker
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

# Luego el código (.dockerignore deja fuera .env, tests, docs, .git, etc.)
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction

# ---------------------------------------------------------------------------
# Etapa 2: desarrollo (no se usa en el perfil endurecido)
# ---------------------------------------------------------------------------
FROM builder AS desarrollo
RUN composer install --prefer-dist --no-interaction --no-progress \
    && cp .env.example .env
ENTRYPOINT ["sh", "docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# ---------------------------------------------------------------------------
# Etapa 3: runtime (imagen final)
# ---------------------------------------------------------------------------
FROM ${PHP_IMAGE} AS runtime

# Solo la biblioteca que pdo_pgsql necesita para funcionar (no las de compilación)
RUN apk add --no-cache libpq

# Extensiones ya compiladas en la etapa builder
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

# Las fotos pueden pesar hasta 3 MB (RF-42); PHP solo acepta 2 MB por defecto
RUN printf 'upload_max_filesize=4M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/subidas.ini

# Usuario y grupo del sistema sin privilegios
RUN addgroup -S -g 10001 appgroup \
    && adduser -S -D -H -u 10001 -G appgroup -s /sbin/nologin appuser

WORKDIR /var/www

# El código queda de root y solo lectura para appuser
COPY --from=builder /var/www /var/www

# Valores por defecto (sin secretos) para lo que no llegue por variables de entorno,
# enlace público de las fotos y permisos de escritura SOLO en storage/ y bootstrap/cache/
RUN cp .env.example .env \
    && ln -sfn ../storage/app/public public/storage \
    && mkdir -p storage/app/public storage/claves storage/framework/cache/data \
       storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && sed -i 's/\r$//' docker/entrypoint.sh \
    && chown -R appuser:appgroup storage bootstrap/cache \
    && chmod -R u=rwX,g=rX,o= storage bootstrap/cache

USER appuser

EXPOSE 8000

ENTRYPOINT ["sh", "docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
