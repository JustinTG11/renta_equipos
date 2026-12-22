# Informe técnico U4 T1: Endurecimiento y orquestación segura de backend Laravel con Docker Compose

Framework Programación Web · Séptimo Semestre · Ingeniería en Software (FACSISTEL – UPSE)

> Plantilla del informe (máximo 10 páginas en PDF). Todo lo marcado **PENDIENTE** debe completarse con datos y capturas reales.
> No copiar capturas de otra persona ni de otra máquina como si fueran propias.

## Ficha de Identificación y Validación Cruzada

| Campo | Dato registrado |
|---|---|
| Autor del proyecto / informe | PENDIENTE (nombre y apellidos completos) |
| URL del repositorio propio | https://github.com/JustinTG11/renta_equipos (rama `u4-t1-endurecimiento`) |
| Revisor asignado (quien desplegó mi proyecto en máquina ajena) | PENDIENTE (nombre y apellidos completos) |
| Estudiante verificado (a quien le realicé el despliegue y auditoría) | PENDIENTE (nombre y apellidos completos; distinto al revisor) |
| URL del repositorio verificado | PENDIENTE |
| Entorno de despliegue limpio | PENDIENTE (sistema operativo, versión de Docker / Docker Compose, fecha y hora en la máquina del revisor) |

Regla de roles: el revisor y el estudiante verificado son personas distintas (rotación de al menos tres estudiantes). PENDIENTE: indicar la cadena, por ejemplo "Autor → verifica a X; Y revisa al autor".

---

## Sección A – Auditoría y endurecimiento propio

### A.1 Proyecto base
API REST multitenant de alquiler de equipos (Laravel 13, PHP 8.3, PostgreSQL 16) con autenticación Sanctum. La "reserva" de este proyecto equivale al "pedido" de la guía:
- `POST /api/e/{empresa}/reservas` crea la reserva.
- `PUT /api/e/{empresa}/reservas/{id}/estado` cambia su estado.
- El Job `EnviarComprobante` genera y envía el comprobante en PDF por la cola de Redis.

### A.2 Tabla comparativa (antes vs. después)

| Aspecto | Antes (commit `be32739`) | Después (rama `u4-t1-endurecimiento`) |
|---|---|---|
| Secretos | `DB_PASSWORD: renta` escrito en `docker-compose.yml` y subido a Git | Solo en `.env` (fuera de Git) inyectado con `env_file`; en Git solo `.env.example` |
| Orquestación | `services` y `volumes`, red por defecto | `services`, `networks` (bridge `backend`), `volumes` y `env_file` |
| Servicios | db, app, scheduler | db, redis, app, worker, scheduler |
| Colas | Correo enviado dentro de la petición HTTP | Job `EnviarComprobante` en Redis, procesado por el `worker` |
| Modo de la aplicación | `local`, depuración activada | `production`, depuración desactivada |
| Imagen | 1 etapa Debian: **991 MB** | 3 etapas, runtime Alpine: **232 MB (−76,6 %)** |
| Dependencias de desarrollo y herramientas | phpunit, mockery, faker, git, composer | Ninguna en la imagen final |
| Usuario | `root` (uid 0) | `appuser` (uid 10001) en app, worker y scheduler |
| Permisos de escritura | Todo el código | Solo `storage/` y `bootstrap/cache/` |
| PostgreSQL / Redis en el host | 5432 publicado como `0.0.0.0:5434` / no había Redis | Sin `ports:` (solo `expose:`); conexión rechazada desde el host |
| Healthchecks | db y app | Los 5 servicios |
| Orden de arranque | app dependía solo de db | app y worker dependen de db y redis con `service_healthy` |
| Reinicio | `unless-stopped` sin probar | Probado: caída abrupta → reinicio automático y vuelta a `healthy` |
| Persistencia | Volumen `pgdata` | Volúmenes `postgres_data`, `redis_data`, `fotos` y `claves`, verificados tras `down`/`up` |

Detalle de cada hallazgo y su evidencia: `docs/auditoria-u4t1.md`.

### A.3 Evidencias (capturas propias)
1. PENDIENTE – `docker image ls renta-equipos-api` (991 MB frente a 232 MB).
2. PENDIENTE – `docker compose exec app sh -c "whoami; id"` y lo mismo en `worker`.
3. PENDIENTE – `Test-NetConnection localhost -Port 5434` y `-Port 6379` → `False`; `docker compose ps` sin `0.0.0.0` en db y redis.
4. PENDIENTE – Acceso interno por DNS desde `app` (PostgreSQL 16 en `db:5432` y `PING` a `redis:6379`).
5. PENDIENTE – `docker compose ps` con los 5 servicios en `(healthy)`.
6. PENDIENTE – `docker compose stats --no-stream`.
7. PENDIENTE – Prueba de reinicio: `RestartCount` antes y después del `kill -9`, y `docker events` (die → start).
8. PENDIENTE – Fragmentos de `compose.yaml` (env_file, networks, volumes, expose, healthcheck, depends_on) y del `Dockerfile` (etapas y `USER appuser`).

Nota para el 5432: en la máquina del autor hay un PostgreSQL 19 nativo de Windows escuchando en 5432 (proceso `postgres.exe`). No pertenece a Docker; el contenedor (PostgreSQL 16) no tiene mapeo de puertos.

Nota para la prueba de reinicio: `docker kill` y `docker stop` cuentan como paradas manuales, y con `unless-stopped` Docker no reinicia el contenedor. Por eso la caída se simula matando el proceso principal desde fuera del contenedor.

---

## Sección B – Evidencia de despliegue propio en máquina ajena

Capturas proporcionadas por el revisor: PENDIENTE (nombre). Pasos que sigue: README, sección 1.

1. PENDIENTE – `hostname` y `whoami` del revisor (distintos a los del autor).
2. PENDIENTE – `git clone`, `cp .env.example .env` y `docker compose up -d --build`.
3. PENDIENTE – `docker compose ps` (5 servicios en `healthy`; solo la API publica el 8000).
4. PENDIENTE – `docker compose logs` sin errores y el worker procesando `EnviarComprobante`.
5. PENDIENTE – `docker compose stats --no-stream`.
6. PENDIENTE – `docker compose exec app sh -c "whoami; id"` y `migrate:status`.
7. PENDIENTE – Prueba E2E: salida de `scripts/e2e.php` (11 OK) y, tras `down`/`up -d`, salida de `verificar <id>` (persistencia).

Observaciones del revisor: PENDIENTE.

---

## Sección C – Acta de verificación realizada a un compañero

Estudiante verificado: PENDIENTE · Repositorio: PENDIENTE · Fecha: PENDIENTE

Completar con `docs/acta-verificacion-companero.md` (lista de cotejo de 9 criterios, resultado y resumen del auditor). Cada "Sí" debe ir respaldado con al menos una captura de terminal legible.
