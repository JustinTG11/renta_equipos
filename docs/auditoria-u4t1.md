# Auditoría y endurecimiento (U4 T1): diagnóstico inicial

Estado del proyecto **antes** del endurecimiento (commit `be32739`, rama `main`).
Medido el 2026-12-22 con Docker 29.9.2 y Docker Compose v5.6.1 en Windows 11.

## Hallazgos

| N.° | Hallazgo (antes) | Evidencia | Riesgo | Corrección | Fase |
|---|---|---|---|---|---|
| H1 | Credenciales escritas en el archivo de orquestación y subidas a Git (`DB_PASSWORD: renta`, `POSTGRES_PASSWORD: renta`) | `docker-compose.yml` del commit `be32739` | Cualquiera con acceso al repositorio conoce la clave de la base | `env_file: .env` (fuera de Git) y `.env.example` solo con valores de ejemplo | 1 |
| H2 | Sin bloque `networks` ni `env_file`; todo en la red por defecto | `docker-compose.yml` | Sin control explícito de qué servicios se comunican | Red `backend` con driver `bridge` y resolución DNS por nombre de servicio | 1 |
| H3 | Bind mount de archivo del equipo en la base (`./docker/postgres/init.sql`) | `docker-compose.yml` | El despliegue depende de archivos de la máquina anfitriona | Movido al perfil de desarrollo `compose.dev.yaml` | 1 |
| H4 | Sin Redis ni worker de colas: el correo con el PDF se enviaba dentro de la petición HTTP | `ComprobanteService::enviar` llamado de forma directa en `ReservaService` | Peticiones lentas; un fallo del correo afecta a la respuesta | Job `EnviarComprobante`, `QUEUE_CONNECTION=redis` y servicio `worker` | 1 |
| H5 | Modo depuración activo y entorno `local` | `php artisan about`: `Environment local`, `Debug Mode ENABLED` | Las trazas de error exponen rutas, consultas y configuración | `compose.yaml` fija `APP_ENV=production` y `APP_DEBUG=false` | 1 |
| H6 | El contenedor escribía `.env` y generaba `APP_KEY` en cada arranque | `docker/entrypoint.sh` | Clave distinta en cada contenedor; impide ejecutar sin root | La clave se genera una sola vez y se guarda en el volumen `claves` | 1 |
| H7 | Imagen de una sola etapa y pesada | `renta-equipos-api:antes` = **991 MB** (246 MB de contenido) | Mayor superficie de ataque y tiempo de despliegue | Dockerfile de varias etapas | 2 |
| H8 | Dependencias de desarrollo en la imagen | `phpunit`, `mockery` y `fakerphp` dentro de `vendor/` | Código innecesario en producción | `composer install --no-dev --optimize-autoloader` | 2 |
| H9 | Herramientas de compilación en la imagen | `git` y `unzip` en `/usr/bin` | Facilitan a un atacante descargar y ejecutar código | Solo en la etapa builder | 2 |
| H10 | Procesos como superusuario | `whoami` = `root`, `id` = `uid=0(root) gid=0(root)` en `app` y `scheduler` | Una vulnerabilidad en la app da control total del contenedor | Usuario `appuser` y directiva `USER` | 2 |
| H11 | PostgreSQL publicado al host | `0.0.0.0:5434->5432`; conexión TCP aceptada desde el host | La base queda accesible desde fuera de la red de contenedores | Quitar `ports:`; usar solo la red interna | 3 |
| H12 | Healthchecks incompletos; la API dependía solo de la BD | `docker-compose.yml` | Arranques prematuros cuando falta un servicio | Healthchecks en BD, Redis y API; `depends_on` con `service_healthy` | 1 y 4 |

## Antes vs. después (se completa al cerrar cada fase)

| Aspecto | Antes | Después |
|---|---|---|
| Secretos en Git | Sí (H1) | No: `git ls-files` solo muestra `.env.example`; las claves llegan por `env_file` |
| Red | Por defecto | `renta-equipos_backend` (bridge) con db, redis, app, worker y scheduler; `db` y `redis` se resuelven por DNS |
| Volúmenes con nombre | `pgdata`, `fotos` | `postgres_data`, `redis_data`, `fotos`, `claves` |
| Tamaño de imagen | 991 MB (246 MB de contenido), una etapa Debian | **232 MB** (50,2 MB de contenido), tres etapas sobre Alpine: **−76,6 %** |
| Usuario de los procesos | root (`uid=0`) | `appuser` (`uid=10001 gid=10001`) en app, worker y scheduler |
| Dependencias de desarrollo y herramientas | phpunit, mockery, faker, git, composer y compiladores | Ninguna en la imagen final (`composer install --no-dev`); solo existen en la etapa builder |
| Permisos de escritura | Todo el código (root) | Solo `storage/` y `bootstrap/cache/`; el código es de solo lectura para `appuser` |
| Puerto 5432 en el host | Abierto (`0.0.0.0:5434->5432`) | Cerrado: sin `ports:` (solo `expose: 5432`); `localhost:5434` rechaza la conexión. El 5432 del host es un PostgreSQL 19 nativo de Windows, ajeno a Docker |
| Puerto 6379 en el host | No había Redis | Cerrado: solo `expose: 6379`; `localhost:6379` rechaza la conexión. Dentro de la red exige contraseña (`NOAUTH`) |
| Acceso interno por DNS | (no aplica) | Desde `app`: PostgreSQL 16.16 en `db:5432` y Redis `PING` en `redis:6379`. Un contenedor fuera de la red `backend` no resuelve `db` |
| Modo de la app | `local`, depuración activada | `production`, depuración desactivada; cola y caché en Redis |
| Healthchecks | BD y API | Los 5 servicios: `pg_isready` (db), `redis-cli ping` (redis), `GET /up` (app) y `docker/healthcheck.php` (worker y scheduler: Redis y PostgreSQL). Con Redis detenido el worker pasa a `unhealthy` y vuelve a `healthy` al regresar Redis |
| Orden de arranque | La API dependía solo de la BD | `app` y `worker` dependen de `db` y `redis` con `service_healthy`; `scheduler` además de `app`. Tras `down`/`up`: db y redis → app y worker → scheduler |
| Reinicio automático | `unless-stopped` sin probar | `unless-stopped` en los 5 servicios. Caída abrupta (`kill -9` del proceso principal): worker, app y db se reinician solos (`RestartCount` 0 → 1) y vuelven a `healthy`; la API responde 200 tras reiniciar PostgreSQL |

Nota sobre la prueba de reinicio: `docker kill` y `docker stop` cuentan como parada manual, y con `unless-stopped` Docker **no** reinicia el contenedor (comprobado: `Status=exited`, `RestartCount=0`). Para simular una caída real se mata el proceso principal desde fuera del contenedor, como haría el sistema por falta de memoria (OOM):
`docker run --rm --pid=host alpine kill -9 $(docker inspect -f '{{.State.Pid}}' <contenedor>)`

## Prueba previa desde un clon limpio (máquina del autor)

Hecha el 2026-12-22 en la misma máquina del autor, así que **no reemplaza** la validación en máquina ajena (Sección B, la hace el revisor). Se clonó la rama `u4-t1-endurecimiento` (commit `8465aa7`) en una carpeta nueva y se siguieron solo los pasos del README:
1. `cp .env.example .env`
2. `docker compose build --no-cache`
3. `docker compose up -d --build`

| Comprobación | Resultado |
|---|---|
| Arranque | Los 5 servicios en `healthy` sin editar código ni `.env` |
| Usuario | `appuser uid=10001` en app, worker y scheduler |
| Migraciones | Todas en `Ran` |
| Logs | 0 líneas con error, excepción o permiso denegado |
| E2E (`scripts/e2e.php`) | 11 OK: `/up`, login Sanctum, token rechazado en otra empresa (401), `POST /reservas` (201), pago, Job `EnviarComprobante` procesado por el worker, `PUT /reservas/{id}/estado` → EN_CURSO y DEVUELTA (200), cliente sin permiso (403), transición inválida (409) |
| Persistencia | Tras `docker compose down` (0 contenedores) y `up -d`: la reserva sigue en estado DEVUELTA y su comprobante sigue registrado |
| Puertos | `localhost:6379` rechaza la conexión; `db` sin mapeo de puertos |
| Reinicio | `kill -9` del worker: `RestartCount` 0 → 1 y vuelve a `healthy` |
| Consumo (`docker compose stats`) | app 71,7 MiB · worker 31,7 MiB · scheduler 30,4 MiB · db 23,6 MiB · redis 5,5 MiB |
