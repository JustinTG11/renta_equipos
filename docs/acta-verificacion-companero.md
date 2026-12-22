# Acta de verificación cruzada (auditoría al compañero)

| Campo | Dato |
|---|---|
| Auditor (autor de este informe) | PENDIENTE |
| Estudiante verificado | PENDIENTE (distinto al revisor de mi proyecto) |
| URL del repositorio verificado | PENDIENTE |
| Entorno de despliegue limpio | PENDIENTE (sistema operativo, `docker --version`, `docker compose version`, fecha y hora) |

## Cómo ejecutar la verificación en mi máquina

Usar una carpeta nueva, **sin imágenes ni volúmenes previos de ese proyecto**:
```powershell
hostname; whoami; docker --version; docker compose version
git clone PENDIENTE-URL-DEL-COMPAÑERO verificado
cd verificado
Copy-Item .env.example .env          # sin editar código
docker compose up -d --build
```
Los nombres de servicio (`api`, `app`, `worker`, etc.) y las rutas exactas (`/pedidos`, `/reservas`, etc.) dependen del proyecto del compañero: revisar su README y su `compose.yaml` y ajustar los comandos.

| N.° | Comandos sugeridos |
|---|---|
| 1 | `git ls-files \| Select-String '\.env'` · revisar `compose.yaml` (services, networks, volumes, env_file) |
| 2 | Captura de `docker compose up -d --build` terminado sin errores, sin haber editado código |
| 3 | Revisar `Dockerfile` (`FROM ... AS builder`, `--no-dev`) y `.dockerignore` · `docker image ls` |
| 4 | `docker compose exec -it <api> sh -c "whoami; id"` y lo mismo en `<worker>` |
| 5 | `docker compose ps` · `Test-NetConnection localhost -Port 5432` y `-Port 6379` (deben dar `False`). Si el auditor tiene un PostgreSQL local en 5432, mostrar con `Get-NetTCPConnection -LocalPort 5432` que ese puerto es de `postgres.exe` y no de Docker |
| 6 | Crear un registro, `docker compose down`, `docker compose up -d` y consultarlo de nuevo · `docker volume ls` |
| 7 | `docker compose ps` (healthy) · revisar `depends_on` con `condition: service_healthy` |
| 8 | `docker inspect -f "{{.RestartCount}}" <contenedor>` · `docker run --rm --pid=host alpine kill -9 (docker inspect -f "{{.State.Pid}}" <contenedor>)` · repetir `RestartCount` |
| 9 | Login (token), `POST /pedidos/` con token y tenant, `PUT /pedidos/{id}/estado`, `docker compose logs -f <worker>` (Job procesado), `docker compose stats --no-stream` |

## Lista de cotejo

| N.° | Criterio de auditoría | Verificación / evidencia técnica | Cumple (Sí / No) | Observaciones |
|---|---|---|---|---|
| 1 | Estructura declarativa y secretos | `compose.yaml` define services, networks, volumes y env_file. El repositorio incluye `.env.example` y no expone archivos `.env` ni credenciales reales. | PENDIENTE | PENDIENTE |
| 2 | Despliegue limpio reproducible | Al clonar y copiar `.env.example` a `.env`, el proyecto levanta sin editar código fuente mediante `docker compose up -d --build`. | PENDIENTE | PENDIENTE |
| 3 | Multi-stage build optimizado | El Dockerfile separa compilación y runtime, incluye `.dockerignore` y excluye herramientas de compilación y dependencias de desarrollo. | PENDIENTE | PENDIENTE |
| 4 | Ejecución sin usuario root | `docker compose exec -it <api/worker> whoami` e `id` confirman un usuario no privilegiado; la escritura se limita a los directorios que requiere Laravel. | PENDIENTE | PENDIENTE |
| 5 | Red aislada y cierre de puertos | PostgreSQL (5432) y Redis (6379) usan `expose:` o la red bridge interna, sin `ports:`. Un intento de conexión desde el host es rechazado y la API conecta por nombre DNS interno. | PENDIENTE | PENDIENTE |
| 6 | Persistencia con volúmenes nombrados | PostgreSQL y Redis usan volúmenes con nombre (sin bind mounts de código). Tras `docker compose down` y `docker compose up -d`, los registros creados permanecen. | PENDIENTE | PENDIENTE |
| 7 | Healthchecks y orden de arranque | PostgreSQL (`pg_isready`), Redis (`redis-cli ping`) y la API muestran `healthy` en `docker compose ps`; la API y el worker dependen de BD y Redis con `condition: service_healthy`. | PENDIENTE | PENDIENTE |
| 8 | Reinicio automático (resiliencia) | Los servicios críticos tienen `restart`; tras forzar la caída de un contenedor, Docker lo reinicia y el servicio se recupera. | PENDIENTE | PENDIENTE |
| 9 | Flujo E2E y diagnóstico en vivo | Autenticación Sanctum/JWT con contexto tenant; `POST /pedidos/` y `PUT /pedidos/{id}/estado` responden bien; `docker compose logs -f` muestra Background Jobs en cola y `docker compose stats` un consumo estable. | PENDIENTE | PENDIENTE |

## Resultado de la auditoría realizada
- [ ] **Aprobado:** el proyecto despliega limpio en máquina ajena y cumple todos los controles de endurecimiento.
- [ ] **Aprobado con observaciones:** el proyecto levanta, pero presenta incumplimientos menores detallados en las observaciones.
- [ ] **No reproducible / Rechazado:** el despliegue falla en máquina limpia o incumple reglas críticas de seguridad (puertos de BD abiertos, ejecución como root o secretos expuestos).

## Resumen técnico del auditor (3 a 5 líneas)
PENDIENTE: hallazgos principales, tamaño final de la imagen construida y mejoras recomendadas al compañero.
