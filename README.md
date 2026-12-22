# RentaEquipos: backend para alquilar equipos

Sistema en **Laravel 13 + PostgreSQL** para un negocio que alquila cámaras, herramientas e instrumentos.
Tiene **pantallas web** (Blade) para usarlo desde el navegador y una **API REST** (JSON) con la misma lógica.
Gestiona el ciclo completo: **reserva → pago (alquiler + depósito) → entrega → devolución → inspección → liquidación**.
Es **multiempresa (SaaS multitenant)**: varias empresas de alquiler usan la misma aplicación, cada una en su dirección `/e/{empresa}` y sin ver los datos de las demás.

📄 Los requerimientos funcionales y no funcionales, las reglas de negocio y los casos de uso están en [`docs/REQUERIMIENTOS.md`](docs/REQUERIMIENTOS.md).
🎓 Cómo cumple los temas de la Unidad 3 (MVC, ORM y migraciones, middlewares y multitenant, caso de estudio) y su equivalencia con Django: [`docs/UNIDAD3.md`](docs/UNIDAD3.md).

---

## 1. Ejecutar con Docker (recomendado)

Solo necesitas [Docker Desktop](https://www.docker.com/products/docker-desktop/) (o Docker Engine con el plugin Compose v2). No hace falta PHP, Composer ni PostgreSQL.

### 1.1 Despliegue en una máquina limpia (pasos para el revisor)

**Linux, macOS o Git Bash:**
```bash
git clone https://github.com/JustinTG11/renta_equipos.git
cd renta_equipos
git switch u4-t1-endurecimiento    # rama de la actividad U4 T1 (mientras no se fusione en main)
cp .env.example .env
docker compose up -d --build
```

**PowerShell (Windows):**
```powershell
git clone https://github.com/JustinTG11/renta_equipos.git
cd renta_equipos
git switch u4-t1-endurecimiento
Copy-Item .env.example .env
docker compose up -d --build
```

No hay que editar código ni el `.env`. La primera vez tarda unos minutos. Al arrancar se crea la base de datos, se ejecutan las migraciones, se cargan los datos de demostración y se genera la `APP_KEY` (se guarda en el volumen `claves`).

- **Plataforma:** http://localhost:8000 (lista de empresas)
- **Pantallas web:** http://localhost:8000/e/renta-equipos (usuarios de prueba en la [sección 2](#2-pantallas-web))
- **API:** http://localhost:8000/api/e/renta-equipos (por ejemplo `/api/e/renta-equipos/equipos`)

> Si el puerto 8000 ya está ocupado en tu PC, cambia `"8000:8000"` por `"8080:8000"` en `compose.yaml`.
> Las contraseñas de `.env.example` son de ejemplo: en un servidor real cambia `DB_PASSWORD` y `REDIS_PASSWORD` antes del primer arranque.

### 1.2 Arquitectura de red y puertos

```
                    Máquina anfitriona (host)
                    ─────────────────────────
                    http://localhost:8000      ← ÚNICO puerto publicado
                              │
 ┌────────────────────────────┼───────────────── red "backend" (driver bridge, privada) ─┐
 │                            ▼                                                           │
 │   ┌──────────────┐   ┌──────────────┐   ┌──────────────┐                               │
 │   │ app (API)    │   │ worker       │   │ scheduler    │   imagen renta-equipos-api    │
 │   │ :8000  /up   │   │ queue:work   │   │ schedule:work│   usuario appuser (no root)   │
 │   └──────┬───┬───┘   └──┬───────┬───┘   └──┬───────┬───┘                               │
 │          │   └──────────┼───┐   │          │       │                                   │
 │          ▼              ▼   ▼   ▼          ▼       ▼                                   │
 │   ┌─────────────────────────┐   ┌─────────────────────────┐                           │
 │   │ db  (PostgreSQL 16)     │   │ redis (Redis 7)         │                           │
 │   │ expose 5432 (sin ports) │   │ expose 6379 (sin ports) │   colas y caché           │
 │   │ volumen postgres_data   │   │ volumen redis_data      │   con contraseña          │
 │   └─────────────────────────┘   └─────────────────────────┘                           │
 └─────────────────────────────────────────────────────────────────────────────────────────┘
   Los servicios se encuentran por su nombre DNS (db, redis). Desde el host, 5432 y 6379 están cerrados.
```

| Servicio | Qué es | Puerto en el host | Healthcheck | Volúmenes |
|---|---|---|---|---|
| `app` | API Laravel (también aplica migraciones y seeders) | **8000** | `GET /up` | `fotos`, `claves` |
| `worker` | Cola de trabajos (`queue:work redis`): correo con el PDF del comprobante | — | `docker/healthcheck.php` (Redis y BD) | `fotos`, `claves` |
| `scheduler` | Tareas automáticas (`schedule:work`): expiración, retrasos y recordatorios | — | `docker/healthcheck.php` (BD y Redis) | `fotos`, `claves` |
| `db` | PostgreSQL 16 | — (solo `expose: 5432`) | `pg_isready` | `postgres_data` |
| `redis` | Redis 7 con contraseña y persistencia AOF | — (solo `expose: 6379`) | `redis-cli ping` | `redis_data` |

**Endurecimiento aplicado:**
- Secretos solo en `.env` (fuera de Git, se inyecta con `env_file`).
- Imagen de varias etapas sobre Alpine, sin dependencias de desarrollo y sin root (`appuser`, uid 10001).
- Bases de datos sin puertos publicados.
- `depends_on` con `service_healthy`.
- `restart: unless-stopped` en todos los servicios.

El detalle con la evidencia está en [`docs/auditoria-u4t1.md`](docs/auditoria-u4t1.md).

### 1.3 Verificación (lista de cotejo)

Ejecuta todo desde la carpeta del proyecto. En PowerShell, cambia `< scripts/e2e.php` por `Get-Content scripts/e2e.php | ...`, como se indica en cada paso.

```bash
hostname; whoami                                   # máquina y usuario del revisor (para la evidencia)
docker --version; docker compose version

# 1-2. Estructura, secretos y despliegue
git ls-files | grep -E '(^|/)\.env'               # solo .env.example (PowerShell: git ls-files | Select-String '\.env')
docker compose ps                                  # los 5 servicios en (healthy); solo app publica 0.0.0.0:8000
docker compose logs -f                             # arranque sin errores (Ctrl+C para salir)

# 3-4. Imagen y usuario sin root
docker image ls renta-equipos-api
docker compose exec app sh -c "whoami; id"
docker compose exec worker sh -c "whoami; id"
docker compose exec app php artisan migrate:status

# 5. Puertos cerrados en el host (deben fallar) y acceso interno por DNS
#    PowerShell: Test-NetConnection localhost -Port 5432   /  -Port 6379
nc -zv localhost 5432; nc -zv localhost 6379
docker compose exec app getent hosts db redis

# 9. Flujo E2E: token Sanctum + tenant, POST /reservas, PUT /reservas/{id}/estado y Job en Redis
docker compose exec -T app php < scripts/e2e.php
#    PowerShell: Get-Content scripts/e2e.php | docker compose exec -T app php
docker compose logs worker                         # App\Jobs\EnviarComprobante ... DONE
docker compose stats --no-stream

# 6. Persistencia: recrear contenedores sin borrar volúmenes
docker compose down
docker compose up -d
docker compose exec -T app php -- verificar <id> < scripts/e2e.php     # <id> lo imprime el paso anterior
#    PowerShell: Get-Content scripts/e2e.php | docker compose exec -T app php -- verificar <id>

# 7-8. Reinicio automático ante una caída abrupta (simula que el sistema mata el proceso)
docker inspect -f "{{.RestartCount}}" renta-equipos-worker-1
docker run --rm --pid=host alpine kill -9 $(docker inspect -f "{{.State.Pid}}" renta-equipos-worker-1)
#    PowerShell: docker run --rm --pid=host alpine kill -9 (docker inspect -f "{{.State.Pid}}" renta-equipos-worker-1)
docker inspect -f "{{.RestartCount}}" renta-equipos-worker-1                 # aumentó en 1
docker compose ps                                                            # vuelve a (healthy)
```

> Si clonaste en una carpeta con otro nombre, los contenedores se llaman `<carpeta>-worker-1`. Usa `docker compose ps` para ver el nombre exacto.
> `docker kill` y `docker stop` cuentan como paradas manuales, así que con `unless-stopped` Docker **no** reinicia el contenedor. Por eso la caída se simula matando el proceso.

### 1.4 Comandos útiles

```bash
docker compose logs -f worker           # trabajos procesados por la cola
docker compose down                     # apaga todo; los datos quedan en los volúmenes
docker compose down -v                  # apaga y BORRA los volúmenes (base de datos, Redis, fotos y clave)
```

**Desarrollo con recarga de código** (bind mount del código, dependencias de desarrollo y PostgreSQL en `127.0.0.1:5434` para pgAdmin o DBeaver):
```bash
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" renta_equipos_test'   # solo la primera vez
docker compose -f compose.yaml -f compose.dev.yaml exec app php artisan test
```
Las 80 pruebas usan la base `renta_equipos_test`, así que los datos de la demo no se tocan.

---

## 2. Pantallas web

Abre **http://localhost:8000/e/renta-equipos**. La página de inicio y la ficha de cada equipo, con su calendario, son públicas. Al iniciar sesión, cada rol ve un menú distinto:

| Rol | Usuario | Qué puede hacer |
|---|---|---|
| Cliente | `juan@renta.test` | Ver el catálogo, reservar, pagar, cancelar, ver sus reservas, descargar comprobantes en PDF y pagar deudas |
| Empleado | `empleado@renta.test` | Entregar equipos, recibir devoluciones e inspeccionar daños |
| Administrador | `admin@renta.test` | Todo lo anterior, más registrar y editar equipos, bloquear usuarios y ver reportes |

La contraseña de todos es `password`. En la pantalla de inicio de sesión también hay un botón **Entrar** para cada usuario de prueba.

**Otras empresas.** El seeder crea una segunda empresa, **Sonido Andino** (http://localhost:8000/e/sonido-andino), con su propio catálogo y sus usuarios: `admin@sonidoandino.test`, `empleado@sonidoandino.test` y `carla@sonidoandino.test`. Juan no existe en Sonido Andino, y la factura de Carla es la número 1 de esa empresa, con su RUC. El superadministrador de la plataforma (`plataforma@renta.test`) entra en http://localhost:8000/plataforma/login y desde ahí crea o suspende empresas. Ver la [sección 10](#10-multiempresa-saas-multitenant).

### Datos de demostración
Al levantar el proyecto se crean **7 reservas** en todos los estados del flujo, para mostrar el sistema sin esperar días:

| Estado | Para mostrar… |
|---|---|
| Cerrada (con multa y daño leve) | El "ejemplo de Juan": depósito $ 500 − multa $ 240 − daño $ 200 = **reembolso $ 60** |
| Cerrada (a tiempo) | Una liquidación sin descuentos |
| Retrasada | Una reserva marcada automáticamente por el scheduler |
| En curso | Equipos que el cliente tiene ahora |
| Devuelta | **Inspeccionarla en vivo** |
| Confirmada (empieza hoy) | **Entregarla en vivo** |
| Cancelada | Un reembolso por cancelación |

Se crean con el mismo `ReservaService` que usa el sistema, así que los montos, pagos e historial son reales.

### Fotos de los equipos
Los 12 equipos de demostración traen foto (carpeta `database/seeders/imagenes`, con los créditos en `CREDITOS.md`). Al arrancar, Docker asigna las fotos de esa carpeta a los equipos que aún no tienen una. El administrador también puede subir o cambiar fotos en **Equipos**. Las fotos se guardan en `storage/app/public/equipos` (volumen `fotos` de Docker) y se sirven en `/storage/...`.

Si ya tenías la base creada de antes, las fotos se cargan solas al reconstruir. También puedes cargarlas a mano:
```bash
docker compose exec app php artisan equipos:cargar-fotos
```

### Guion sugerido para la exposición
1. **Admin:** dashboard con las tarjetas, luego **Reportes**.
2. **Cliente (Juan):** Catálogo → **Reservar** → elige fechas → **Pagar**. Muestra la reserva nueva en pgAdmin (tablas `reservas`, `pagos`, `historial_estados`).
3. **Cliente:** intenta reservar el mismo equipo en las mismas fechas y aparece el error de **doble reserva**.
4. **Empleado:** Operaciones → **Entregar** la reserva de hoy → **Recibir devolución** → **Inspeccionar** con un daño "Grave". El cliente queda con deuda y el equipo pasa a mantenimiento.
5. **Cliente:** Mis reservas → **Pagar deuda**.

---

## 3. Ejecutar sin Docker (instalación manual)

Requisitos: PHP 8.3 o superior (con la extensión `pdo_pgsql`), Composer 2 y PostgreSQL 14 o superior.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Crea la base de datos en PostgreSQL (desde pgAdmin o con `psql`):

```sql
CREATE DATABASE renta_equipos;
```

Ajusta en `.env` el usuario y la contraseña de PostgreSQL (`DB_USERNAME`, `DB_PASSWORD`), y luego:

```bash
php artisan migrate --seed
php artisan serve
```

La API queda en `http://127.0.0.1:8000/api`.

En otra terminal, ejecuta las tareas automáticas (expiración, retrasos y recordatorios):

```bash
php artisan schedule:work
```

### Usuarios de prueba (contraseña: `password`)
| Rol | Correo |
|---|---|
| Administrador | admin@renta.test |
| Empleado | empleado@renta.test |
| Cliente | juan@renta.test |
| Cliente | maria@renta.test |

El seeder también crea 4 categorías y 12 equipos.

---

## 4. Pruebas automatizadas (instalación manual)

Las pruebas usan una base de datos aparte llamada `renta_equipos_test`, que se vacía en cada ejecución. Por seguridad, si la base configurada no termina en `_test` las pruebas se detienen sin tocar nada (ver `tests/TestCase.php`).

```sql
CREATE DATABASE renta_equipos_test;
```

```bash
php artisan test
```

Son 75 pruebas. Las 25 de la API (`tests/Feature/FlujoAlquilerTest.php`) cubren: cálculo de precio y descuento, doble reserva, reservas consecutivas, expiración, cancelación con y sin penalidad, el flujo completo con multa y daños, deuda y bloqueo, máquina de estados, equipos sin devolver o en mantenimiento, ingresos con cancelaciones, ranking de equipos, permisos por rol y registro de equipos. Las 24 de las pantallas (`tests/Feature/PantallasWebTest.php`) cubren: login, usuario bloqueado, cierre de sesión al bloquear, menús por rol, permisos, el flujo completo con formularios, la edición de equipos, el total en vivo, el comprobante en PDF, la página de inicio, el calendario de cada equipo, los ingresos por mes y el seeder de demostración. Las 9 de comprobantes (`tests/Feature/ComprobanteTest.php`) cubren: factura con cédula y con RUC, nota de crédito, IVA, numeración, clave de acceso, correo enviado, fallido y simulado, permisos y verificación con QR. Las 4 de fotos (`tests/Feature/ImagenEquipoTest.php`) cubren: subir, reemplazar y quitar por la API, solo imágenes y solo el admin, subida desde la web y la carga en bloque. Las 11 de multiempresa (`tests/Feature/MultitenantTest.php`) cubren: catálogos separados, token y sesión que no sirven en otra empresa, reservas ajenas que dan 404, el mismo correo en dos empresas, categorías y equipos ajenos rechazados, numeración y RUC por empresa, el panel del superadministrador, empresas suspendidas, las direcciones antiguas y las tareas automáticas para todas las empresas. Las 2 de PWA (`tests/Feature/PwaTest.php`) revisan el manifiesto de cada empresa y que las páginas registren el service worker.

---

## 5. Arquitectura

```
app/
├── Enums/                  Estados, roles, tipos de pago, severidad de daños
│   └── EstadoReserva.php   ← máquina de estados (qué transiciones se permiten)
├── Services/
│   ├── ReservaService.php  ← TODA la lógica de negocio del flujo
│   └── ReporteService.php  Consultas de los reportes
├── Http/
│   ├── Controllers/Api/    API (JSON): reciben la petición y llaman al servicio
│   ├── Controllers/Web/    Pantallas (Blade): llaman al MISMO servicio
│   ├── Requests/           Validaciones de entrada
│   ├── Resources/          Formato del JSON de respuesta
│   └── Middleware/         IdentificarEmpresa (multitenant), VerificarRol, CerrarSesionBloqueados
├── Support/                EmpresaActual (empresa de la petición) y ReglasEmpresa (validaciones por empresa)
├── Policies/ReservaPolicy.php   Un cliente solo ve sus reservas
├── Console/Commands/       Tareas automáticas
├── Exceptions/ReglaNegocioException.php
└── Models/
    └── Concerns/PerteneceAEmpresa.php  ← filtra cada consulta por empresa (global scope)
resources/views/            Pantallas Blade (layouts, catálogo, reservas, operaciones, admin)
public/css/app.css          Estilos de las pantallas (sin npm ni dependencias externas)
database/seeders/           Usuarios, catálogo y reservas de demostración
config/alquiler.php         Parámetros de las reglas (plazo de pago, % descuento, multa…)
docs/                       Requerimientos y colección de Postman
app/Jobs/EnviarComprobante.php  Trabajo en cola: correo con el PDF del comprobante
docker/                     Arranque del contenedor, sonda de salud e inicialización de PostgreSQL (desarrollo)
scripts/e2e.php             Prueba de punta a punta sobre el despliegue en Docker
Dockerfile                  Imagen de la API en varias etapas (builder, desarrollo y runtime), sin root
compose.yaml                Perfil endurecido: db, redis, app, worker y scheduler
compose.dev.yaml            Perfil de desarrollo (bind mount del código)
```

**Capas:** Controlador (API o Web) → Servicio → Modelo. Las reglas de negocio no están en los controladores, por eso las pantallas y la API se comportan exactamente igual.

### Base de datos
Todas las tablas principales tienen `empresa_id` → `empresas` (multitenant con una sola base de datos).
```
empresas ──< users, categorias, equipos, reservas, pagos, comprobantes
users ─────────┐
               ├──< reservas ──< reserva_items >── equipos >── categorias
               │        │              │
               │        ├──< pagos     └── inspecciones ──< danos
               │        └──< historial_estados
               └──< pagos (pago de deuda)
```

### Máquina de estados de la reserva
```
PENDIENTE_PAGO ──pagar──► CONFIRMADA ──entregar──► EN_CURSO ──devolver──► DEVUELTA ──inspeccionar──► CERRADA
      │                       │                       │                       ▲
      │ (30 min sin pagar)    │ cancelar              │ (pasó la fecha fin)   │ devolver
      ▼                       ▼                       ▼                       │
   EXPIRADA               CANCELADA               RETRASADA ──────────────────┘
```
Cualquier otra transición responde **409 Conflict**.

---

## 6. Endpoints de la API

Todas las rutas llevan la empresa: `/api/e/{empresa}/...`, por ejemplo `/api/e/renta-equipos/equipos`. El token que se obtiene en una empresa solo sirve en esa empresa.

Todas las rutas protegidas necesitan el encabezado `Authorization: Bearer <token>` y `Accept: application/json`.

| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| POST | `/api/e/{empresa}/auth/registro` | público | Registrar cliente |
| POST | `/api/e/{empresa}/auth/login` | público | Iniciar sesión (devuelve el token) |
| POST | `/api/e/{empresa}/auth/logout` | todos | Cerrar sesión |
| GET | `/api/e/{empresa}/perfil` | todos | Mis datos y deuda |
| POST | `/api/e/{empresa}/perfil/pagar-deuda` | cliente | Pagar deuda |
| GET | `/api/e/{empresa}/categorias` | público | Listar categorías |
| GET | `/api/e/{empresa}/equipos?categoria_id=&buscar=&desde=&hasta=` | público | Catálogo (con `desde`/`hasta` solo muestra los libres) |
| GET | `/api/e/{empresa}/equipos/{id}` | público | Detalle de un equipo |
| GET | `/api/e/{empresa}/equipos/{id}/disponibilidad` | público | Fechas ocupadas |
| POST | `/api/e/{empresa}/reservas` | cliente | Crear reserva |
| GET | `/api/e/{empresa}/reservas?estado=` | todos | Cliente: las suyas · Personal: todas |
| GET | `/api/e/{empresa}/reservas/{id}` | dueño o personal | Detalle con pagos e historial |
| POST | `/api/e/{empresa}/reservas/{id}/pagar` | cliente dueño | Pagar alquiler + depósito |
| POST | `/api/e/{empresa}/reservas/{id}/cancelar` | dueño o admin | Cancelar |
| PUT | `/api/e/{empresa}/reservas/{id}/estado` | ver nota | Cambiar estado con `{"estado": "EN_CURSO" \| "DEVUELTA" \| "CANCELADA", "motivo": "..."}`. `EN_CURSO` y `DEVUELTA` solo empleado o admin; `CANCELADA` igual que `/cancelar`. Equivale al `PUT /pedidos/{id}/estado` de la guía U4 T1 |
| POST | `/api/e/{empresa}/reservas/{id}/entregar` | empleado, admin | Entregar equipos |
| POST | `/api/e/{empresa}/reservas/{id}/devolver` | empleado, admin | Registrar devolución (calcula la multa) |
| POST | `/api/e/{empresa}/reservas/{id}/inspeccion` | empleado, admin | Inspección y liquidación |
| POST · PUT · DELETE | `/api/e/{empresa}/categorias…` | admin | Gestión de categorías |
| POST · PUT | `/api/e/{empresa}/equipos…` | admin | Gestión de equipos |
| PATCH | `/api/e/{empresa}/equipos/{id}/estado` | admin | Mantenimiento o baja |
| POST · DELETE | `/api/e/{empresa}/equipos/{id}/imagen` | admin | Subir (multipart, campo `imagen`) o quitar la foto |
| GET · POST | `/api/e/{empresa}/usuarios` | admin | Listar usuarios y crear empleados |
| POST | `/api/e/{empresa}/usuarios/{id}/bloquear` · `/desbloquear` | admin | Bloquear o desbloquear |
| GET | `/api/e/{empresa}/reportes/ingresos?desde=&hasta=` | admin | Ingresos por tipo |
| GET | `/api/e/{empresa}/reportes/equipos-mas-alquilados` | admin | Ranking |
| GET | `/api/e/{empresa}/reportes/reservas-retrasadas` | admin | Reservas atrasadas |

📮 En `docs/RentaEquipos.postman_collection.json` hay una colección de Postman con todo el flujo, lista para importar. Después del login guarda el token automáticamente.

### Ejemplos

**Crear reserva**
```http
POST /api/e/renta-equipos/reservas
{ "equipos": [1, 3], "fecha_inicio": "2027-03-05", "fecha_fin": "2027-03-08" }
```
```json
{
  "message": "Reserva creada. Tienes 30 minutos para pagar.",
  "data": {
    "codigo": "RES-270301-K8D2Q",
    "estado": "PENDIENTE_PAGO",
    "dias": 3,
    "montos": { "total_alquiler": "360.00", "total_deposito": "800.00", "total_a_pagar": "1160.00" }
  }
}
```

**Equipo ya reservado (409)**
```json
{
  "message": "Hay equipos ya reservados en esas fechas.",
  "detalle": { "equipos": [{ "id": 1, "nombre": "Cámara Sony Alpha a7 III" }] }
}
```

**Pagar**
```http
POST /api/e/renta-equipos/reservas/1/pagar
{ "metodo": "DEUNA", "referencia": "OP-123456" }
```
Métodos válidos: `TARJETA`, `DEUNA`, `PAYPHONE`, `EFECTIVO`, `TRANSFERENCIA`.

**Inspección (empleado)**
```http
POST /api/e/renta-equipos/reservas/1/inspeccion
{
  "inspecciones": [
    { "reserva_item_id": 1, "observaciones": "Todo bien" },
    { "reserva_item_id": 2, "danos": [ { "descripcion": "Rayón en el lente", "severidad": "LEVE" } ] }
  ]
}
```
Severidades: `LEVE` (10 %), `MODERADO` (30 %), `GRAVE` (60 %), `PERDIDA_TOTAL` (100 % del valor de reposición).

---

## 7. Concurrencia (no hay doble reserva)

Al crear una reserva, `ReservaService::crear` abre una transacción y bloquea las filas de los equipos con `SELECT … FOR UPDATE`. Si dos clientes intentan reservar el mismo equipo al mismo tiempo, el segundo espera a que el primero termine, y entonces ve la reserva ya creada y recibe un 409.

Se comprobó con 10 peticiones simultáneas: **1 creada y 9 rechazadas**.

---

## 8. Subir el proyecto a GitHub

El `.gitignore` ya excluye `vendor/` y `.env`, así que no se suben dependencias ni contraseñas. Crea un repositorio vacío en GitHub (sin README) y, desde la carpeta del proyecto, ejecuta:

```bash
git init -b main
git add .
git commit -m "Backend de alquiler de equipos con Laravel y PostgreSQL"
git remote add origin https://github.com/<tu-usuario>/renta-equipos.git
git push -u origin main
```

## 9. Comprobantes y correo

Al pagar se emite una factura **simulada** con el formato de Ecuador (sin valor tributario, no se firma ni se envía al SRI) y al cancelar, una nota de crédito. Cada una tiene su PDF (RIDE) con IVA 15 %, clave de acceso de 49 dígitos con código de barras y un código QR que abre una página pública de verificación.

Por defecto (`MAIL_MAILER=log`) el correo es simulado: solo queda en los logs. Para enviar correos reales:

1. Crea una cuenta en [Brevo](https://www.brevo.com) y verifica el correo que será el remitente.
2. Genera una clave de API en Brevo (no la clave SMTP).
3. Configura estas variables. En Railway van en los servicios de la aplicación y de tareas programadas:

| Variable | Valor |
|---|---|
| `MAIL_MAILER` | `brevo` |
| `BREVO_API_KEY` | La clave de API (no la subas al repositorio) |
| `MAIL_FROM_ADDRESS` | El correo verificado en Brevo |
| `MAIL_FROM_NAME` | `RentaEquipos` |

Se usa la API de Brevo y no SMTP porque Railway bloquea SMTP en los planes básicos. A los usuarios de prueba (`@renta.test`) nunca se les envía correo porque esas direcciones no existen.

## 10. Multiempresa (SaaS multitenant)

Varias empresas de alquiler comparten la aplicación y la base de datos, pero cada una ve solo lo suyo.

| Dirección | Qué es |
|---|---|
| `/` | Plataforma: lista de empresas activas |
| `/e/{empresa}/...` | Pantallas de una empresa (por ejemplo `/e/renta-equipos/login`) |
| `/api/e/{empresa}/...` | API de una empresa |
| `/plataforma` | Panel del superadministrador: empresas, totales, crear y suspender |
| `/verificar/{token}` | Verificación pública de un comprobante (muestra la empresa que lo emitió) |

**Cómo se aíslan los datos:**

1. El middleware `IdentificarEmpresa` lee `{empresa}` de la dirección, busca la empresa (404 si no existe, página de "suspendida" si está inactiva) y la guarda en `EmpresaActual`. Va antes de la sesión y de la autenticación.
2. Los modelos `User`, `Categoria`, `Equipo`, `Reserva`, `Pago` y `Comprobante` usan el trait `PerteneceAEmpresa`: un *global scope* agrega `where empresa_id = ?` a **todas** las consultas y, al crear un registro, completa su `empresa_id`. Por eso `Equipo::all()` ya devuelve solo los equipos de la empresa, y `/e/otra/reservas/5` responde 404 si la reserva 5 es de otra empresa.
3. Como el usuario también se busca con ese filtro, una sesión o un token de otra empresa no encuentra a su usuario: queda como invitado (401 en la API).
4. Las validaciones `unique` y `exists` miran solo la empresa actual (`ReglasEmpresa`): el mismo correo puede ser cliente de dos empresas.
5. Las tareas programadas (`reservas:expirar`, etc.) no pasan por una dirección, así que atienden a todas las empresas. Los correos usan los datos y el enlace de la empresa de cada reserva.

Las direcciones de antes (`/login`, `/reservas/15`...) redirigen a la empresa principal, así que los enlaces de los correos ya enviados siguen funcionando. La migración `2026_12_09_100000_crear_empresas_multitenant` crea la empresa principal **RentaEquipos** y le asigna todos los datos existentes, sin borrar nada.

## 11. Aplicación instalable (PWA)

La página se puede instalar como aplicación en el celular (Android: menú ⋮ → *Instalar aplicación*; iPhone: Compartir → *Agregar a inicio*) o en la computadora (ícono de instalar en la barra de direcciones de Chrome o Edge). En el menú del panel aparece el botón **Instalar app** cuando el navegador lo permite.

| Archivo | Qué hace |
|---|---|
| `/e/{empresa}/manifest.webmanifest` (`Web\ManifestController`) | Nombre, íconos y colores de la aplicación. Cada empresa tiene el suyo: se instala con su nombre y abre en `/e/{empresa}/dashboard` |
| `public/sw.js` | Service worker: guarda en el dispositivo los estilos, logos y fotos para que carguen rápido. Las páginas siempre se piden al servidor, así que los datos están al día y nada privado queda guardado |
| `public/offline.html` | Aviso que se muestra si no hay internet |
| `public/img/marca/icono-*.png` | Íconos de 192 y 512 px, y el *maskable* para Android |

La instalación necesita HTTPS (Railway ya lo tiene) o `localhost`.
