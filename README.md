# RentaEquipos: backend para alquilar equipos

Sistema en **Laravel 13 + PostgreSQL** para un negocio que alquila cámaras, herramientas e instrumentos.
Tiene **pantallas web** (Blade) para usarlo desde el navegador y una **API REST** (JSON) con la misma lógica.
Gestiona el ciclo completo: **reserva → pago (alquiler + depósito) → entrega → devolución → inspección → liquidación**.

📄 Los requerimientos funcionales y no funcionales, las reglas de negocio y los casos de uso están en [`docs/REQUERIMIENTOS.md`](docs/REQUERIMIENTOS.md).

---

## 1. Ejecutar con Docker (recomendado)

Solo necesitas tener instalado [Docker Desktop](https://www.docker.com/products/docker-desktop/). No hace falta PHP, Composer ni PostgreSQL.

```bash
git clone <url-del-repositorio>
cd renta-equipos
docker compose up -d --build
```

La primera vez tarda unos minutos. Al terminar:

- **Pantallas web:** http://localhost:8000 (inicia sesión con los usuarios de prueba de abajo)
- **API:** http://localhost:8000/api (prueba con http://localhost:8000/api/equipos)
- La base de datos se crea, se migra y se cargan los datos de prueba **automáticamente**.
- El servicio `scheduler` ejecuta las tareas automáticas (expiración, retrasos y recordatorios).

| Servicio | Qué es | Puerto |
|---|---|---|
| `app` | API Laravel | 8000 |
| `db` | PostgreSQL 16 (usuario `renta`, contraseña `renta`) | 5434 (para pgAdmin o DBeaver) |
| `scheduler` | Tareas automáticas (`schedule:work`) | — |

Comandos útiles:

```bash
docker compose exec app php artisan test
```
```bash
docker compose logs -f app
```
```bash
docker compose exec app php artisan migrate:fresh --seed
```
```bash
docker compose down
```

El primero ejecuta las 62 pruebas, que usan una base de datos aparte, así que los datos de la demo no se tocan. El segundo muestra los logs de la API. El tercero reinicia la base de datos con los datos de prueba. El último apaga todo (con `docker compose down -v` también se borra la base de datos).

> Si el puerto 8000 o el 5434 ya está ocupado en tu PC, cámbialo en `docker-compose.yml` (por ejemplo `"8080:8000"`).

---

## 2. Pantallas web

Abre **http://localhost:8000**. La página de inicio y la ficha de cada equipo, con su calendario, son públicas. Al iniciar sesión, cada rol ve un menú distinto:

| Rol | Usuario | Qué puede hacer |
|---|---|---|
| Cliente | `juan@renta.test` | Ver el catálogo, reservar, pagar, cancelar, ver sus reservas, descargar comprobantes en PDF y pagar deudas |
| Empleado | `empleado@renta.test` | Entregar equipos, recibir devoluciones e inspeccionar daños |
| Administrador | `admin@renta.test` | Todo lo anterior, más registrar y editar equipos, bloquear usuarios y ver reportes |

La contraseña de todos es `password`. En la pantalla de inicio de sesión también hay un botón **Entrar** para cada usuario de prueba.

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

Son 62 pruebas. Las 25 de la API (`tests/Feature/FlujoAlquilerTest.php`) cubren: cálculo de precio y descuento, doble reserva, reservas consecutivas, expiración, cancelación con y sin penalidad, el flujo completo con multa y daños, deuda y bloqueo, máquina de estados, equipos sin devolver o en mantenimiento, ingresos con cancelaciones, ranking de equipos, permisos por rol y registro de equipos. Las 24 de las pantallas (`tests/Feature/PantallasWebTest.php`) cubren: login, usuario bloqueado, cierre de sesión al bloquear, menús por rol, permisos, el flujo completo con formularios, la edición de equipos, el total en vivo, el comprobante en PDF, la página de inicio, el calendario de cada equipo, los ingresos por mes y el seeder de demostración. Las 9 de comprobantes (`tests/Feature/ComprobanteTest.php`) cubren: factura con cédula y con RUC, nota de crédito, IVA, numeración, clave de acceso, correo enviado, fallido y simulado, permisos y verificación con QR. Las 4 de fotos (`tests/Feature/ImagenEquipoTest.php`) cubren: subir, reemplazar y quitar por la API, solo imágenes y solo el admin, subida desde la web y la carga en bloque.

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
│   └── Middleware/VerificarRol.php
├── Policies/ReservaPolicy.php   Un cliente solo ve sus reservas
├── Console/Commands/       Tareas automáticas
├── Exceptions/ReglaNegocioException.php
└── Models/
resources/views/            Pantallas Blade (layouts, catálogo, reservas, operaciones, admin)
public/css/app.css          Estilos de las pantallas (sin npm ni dependencias externas)
database/seeders/           Usuarios, catálogo y reservas de demostración
config/alquiler.php         Parámetros de las reglas (plazo de pago, % descuento, multa…)
docs/                       Requerimientos y colección de Postman
docker/                     Script de arranque del contenedor e inicialización de PostgreSQL
Dockerfile                  Imagen de la API (PHP 8.3 + pdo_pgsql + Composer)
docker-compose.yml          Servicios: db, app y scheduler
```

**Capas:** Controlador (API o Web) → Servicio → Modelo. Las reglas de negocio no están en los controladores, por eso las pantallas y la API se comportan exactamente igual.

### Base de datos
```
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

Todas las rutas protegidas necesitan el encabezado `Authorization: Bearer <token>` y `Accept: application/json`.

| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| POST | `/api/auth/registro` | público | Registrar cliente |
| POST | `/api/auth/login` | público | Iniciar sesión (devuelve el token) |
| POST | `/api/auth/logout` | todos | Cerrar sesión |
| GET | `/api/perfil` | todos | Mis datos y deuda |
| POST | `/api/perfil/pagar-deuda` | cliente | Pagar deuda |
| GET | `/api/categorias` | público | Listar categorías |
| GET | `/api/equipos?categoria_id=&buscar=&desde=&hasta=` | público | Catálogo (con `desde`/`hasta` solo muestra los libres) |
| GET | `/api/equipos/{id}` | público | Detalle de un equipo |
| GET | `/api/equipos/{id}/disponibilidad` | público | Fechas ocupadas |
| POST | `/api/reservas` | cliente | Crear reserva |
| GET | `/api/reservas?estado=` | todos | Cliente: las suyas · Personal: todas |
| GET | `/api/reservas/{id}` | dueño o personal | Detalle con pagos e historial |
| POST | `/api/reservas/{id}/pagar` | cliente dueño | Pagar alquiler + depósito |
| POST | `/api/reservas/{id}/cancelar` | dueño o admin | Cancelar |
| POST | `/api/reservas/{id}/entregar` | empleado, admin | Entregar equipos |
| POST | `/api/reservas/{id}/devolver` | empleado, admin | Registrar devolución (calcula la multa) |
| POST | `/api/reservas/{id}/inspeccion` | empleado, admin | Inspección y liquidación |
| POST · PUT · DELETE | `/api/categorias…` | admin | Gestión de categorías |
| POST · PUT | `/api/equipos…` | admin | Gestión de equipos |
| PATCH | `/api/equipos/{id}/estado` | admin | Mantenimiento o baja |
| POST · DELETE | `/api/equipos/{id}/imagen` | admin | Subir (multipart, campo `imagen`) o quitar la foto |
| GET · POST | `/api/usuarios` | admin | Listar usuarios y crear empleados |
| POST | `/api/usuarios/{id}/bloquear` · `/desbloquear` | admin | Bloquear o desbloquear |
| GET | `/api/reportes/ingresos?desde=&hasta=` | admin | Ingresos por tipo |
| GET | `/api/reportes/equipos-mas-alquilados` | admin | Ranking |
| GET | `/api/reportes/reservas-retrasadas` | admin | Reservas atrasadas |

📮 En `docs/RentaEquipos.postman_collection.json` hay una colección de Postman con todo el flujo, lista para importar. Después del login guarda el token automáticamente.

### Ejemplos

**Crear reserva**
```http
POST /api/reservas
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
POST /api/reservas/1/pagar
{ "metodo": "DEUNA", "referencia": "OP-123456" }
```
Métodos válidos: `TARJETA`, `DEUNA`, `PAYPHONE`, `EFECTIVO`, `TRANSFERENCIA`.

**Inspección (empleado)**
```http
POST /api/reservas/1/inspeccion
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
