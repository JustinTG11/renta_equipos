# Unidad 3: Desarrollo full-stack y prototipado ágil (SaaS y multitenant)

Este documento muestra cómo RentaEquipos cubre cada tema de la unidad: dónde está en el código, cómo probarlo y a qué equivale en Python con Django o FastAPI.
El proyecto está hecho en **Laravel (PHP)**. Laravel y Django resuelven los mismos problemas con piezas casi idénticas, así que al final de cada tema hay una tabla con la equivalencia.

| Tema de la unidad | Estado | Dónde verlo |
|---|---|---|
| 1. Patrones MVC/MVT y entorno ágil | ✅ | `app/Models`, `resources/views`, `app/Http/Controllers`, `docker-compose.yml` |
| 2. Modelado de datos, migraciones automáticas y ORM | ✅ | `database/migrations`, `app/Models`, `database/seeders` |
| 3. Middlewares de autenticación, autorización y aislamiento multitenant | ✅ | `app/Http/Middleware`, `app/Models/Concerns/PerteneceAEmpresa.php` |
| 4. Caso de estudio: backend completo de un flujo (reservas) | ✅ | `app/Services/ReservaService.php`, `routes/api.php` |

---

## 1. Patrón MVC (en Django: MVT) y entorno ágil

Laravel usa **MVC**: el *Modelo* maneja los datos, la *Vista* muestra la página y el *Controlador* recibe la petición y decide qué hacer.
Django usa **MVT**, que es lo mismo con otros nombres: lo que Laravel llama controlador, Django lo llama *view*, y lo que Laravel llama vista, Django lo llama *template*.

Ejemplo real del proyecto, cuando un cliente abre una reserva:

1. **Ruta** (`routes/web.php`): `GET /e/{empresa}/reservas/{reserva}` → `ReservaController@show`.
2. **Controlador** (`app/Http/Controllers/Web/ReservaController.php`): verifica permisos y pide los datos.
3. **Modelo** (`app/Models/Reserva.php`): trae la reserva con sus equipos y pagos usando el ORM.
4. **Vista** (`resources/views/reservas/show.blade.php`): arma el HTML con Blade.

Además hay una capa de **servicios** (`app/Services`) con las reglas de negocio. Así la web y la API usan exactamente la misma lógica, y los controladores quedan cortos.

**Entorno ágil (prototipado rápido):**

- `docker compose up -d --build` levanta la base de datos, la aplicación y las tareas programadas con un solo comando, y carga datos de prueba.
- `php artisan test` corre 73 pruebas automatizadas en unos 35 segundos.
- GitHub Actions corre las pruebas en cada `push`, y Railway despliega la rama `main`.
- `php artisan migrate --seed` crea las tablas y llena datos de demostración en segundos.

| Laravel | Django | FastAPI |
|---|---|---|
| Modelo (`app/Models/Reserva.php`) | Model (`models.py`) | Modelo de SQLAlchemy o SQLModel |
| Controlador (`ReservaController`) | View (`views.py`) | Función con `@app.get(...)` |
| Vista Blade (`show.blade.php`) | Template (`show.html`) | Jinja2 (o el frontend aparte) |
| `routes/web.php` y `routes/api.php` | `urls.py` | Decoradores de ruta o `APIRouter` |
| Form Request (`CrearReservaRequest`) | `Form` o `Serializer` de DRF | Modelo de Pydantic |
| API Resource (`ReservaResource`) | `Serializer` de DRF | `response_model` de Pydantic |
| `php artisan serve` | `python manage.py runserver` | `uvicorn main:app --reload` |
| `composer install` | `pip install -r requirements.txt` | `pip install -r requirements.txt` |

---

## 2. Modelado avanzado, migraciones automáticas y ORM

**Migraciones** (`database/migrations`): cada cambio de la base de datos es un archivo con versión. `php artisan migrate` aplica solo los que faltan, en orden, en cualquier computadora o servidor. Ejemplos:

- `create_dominio_alquiler_tables`: las 8 tablas del negocio con llaves foráneas, índices y restricciones únicas.
- `adaptar_datos_a_ecuador`: renombra `dni` a `cedula` y **migra los datos** que ya existían (no solo la estructura).
- `crear_empresas_multitenant`: crea `empresas`, agrega `empresa_id` a 6 tablas, pasa los datos existentes a la empresa principal y cambia los índices únicos a "únicos por empresa". Tiene `down()` para deshacerse.

**ORM Eloquent con estructuras relacionales complejas:**

```
empresas ──< users ──< reservas ──< reserva_items >── equipos >── categorias
                          │              └── inspecciones ──< danos
                          ├──< pagos
                          ├──< historial_estados
                          └──< comprobantes ──< comprobantes (nota de crédito → factura)
```

- Relaciones 1 a N, N a N (reserva ↔ equipos a través de `reserva_items`) y autorrelación (la nota de crédito apunta a su factura).
- Carga anticipada para evitar el problema N+1: `Reserva::with(['cliente', 'items.equipo'])`.
- *Scopes* reutilizables: `Equipo::libresEntre($desde, $hasta)` y `Equipo::ocupadosEntre(...)`.
- *Casts* a Enums de PHP: `$reserva->estado` es un `EstadoReserva`, con su máquina de estados.
- Transacciones y bloqueo de filas (`lockForUpdate`) para que dos clientes no reserven el mismo equipo a la vez.
- *Global scope* multitenant (tema 3).
- *Seeders* y *factories* para datos de demostración y de pruebas.

| Laravel | Django | FastAPI |
|---|---|---|
| `php artisan make:migration` + `migrate` | `makemigrations` + `migrate` | Alembic: `revision --autogenerate` + `upgrade head` |
| Migración con `up()` y `down()` | Migración con `operations` (reversible) | Alembic con `upgrade()` y `downgrade()` |
| `$this->hasMany(Pago::class)` | `ForeignKey(..., related_name="pagos")` | `relationship("Pago")` |
| `Reserva::with('items.equipo')` | `select_related` / `prefetch_related` | `selectinload(...)` |
| `scopeLibresEntre` | Método de un `Manager` o `QuerySet` | Función que arma el `select` |
| `DB::transaction` + `lockForUpdate()` | `transaction.atomic()` + `select_for_update()` | `session.begin()` + `with_for_update()` |
| Seeder / Factory | `loaddata` (fixtures) / factory_boy | Script propio / factory_boy |

---

## 3. Middlewares: autenticación, autorización y aislamiento multitenant

Un **middleware** es un filtro que se ejecuta antes (o después) del controlador en cada petición. El proyecto usa varios, en este orden:

| Middleware | Qué hace | Archivo |
|---|---|---|
| `IdentificarEmpresa` | Lee la empresa de la dirección `/e/{empresa}`, responde 404 si no existe o "suspendida" si está inactiva, y activa el filtro de datos de esa empresa | `app/Http/Middleware/IdentificarEmpresa.php` |
| `auth` / `auth:sanctum` | **Autenticación**: sesión del navegador en la web y token Bearer en la API | Laravel y Sanctum |
| `rol:admin,empleado` | **Autorización** por rol (cliente, empleado, admin, superadmin) | `app/Http/Middleware/VerificarRol.php` |
| `CerrarSesionBloqueados` | Cierra la sesión de un usuario en cuanto el administrador lo bloquea | `app/Http/Middleware/CerrarSesionBloqueados.php` |
| `throttle:login` | Máximo 5 intentos de login por minuto (por empresa, correo e IP) | `app/Providers/AppServiceProvider.php` |

Además, una **Policy** (`app/Policies/ReservaPolicy.php`) hace la autorización a nivel de registro: un cliente solo ve sus propias reservas.

### Arquitectura multitenant (SaaS)

Varias empresas de alquiler usan la misma aplicación y la misma base de datos, pero cada una ve solo lo suyo. Se eligió **una base de datos compartida con columna `empresa_id`** (en inglés, *shared database, shared schema*), que es lo más simple de operar para un SaaS pequeño.

```
GET /e/sonido-andino/reservas/5
        │
        ▼
IdentificarEmpresa ── busca "sonido-andino" ── EmpresaActual = Sonido Andino
        │
        ▼
auth ── busca al usuario de la sesión... con el filtro de Sonido Andino
        │                                (un usuario de otra empresa no aparece → invitado)
        ▼
{reserva} ── Reserva::find(5) + where empresa_id = Sonido Andino
        │                                (si es de otra empresa → 404)
        ▼
ReservaController@show
```

El filtro está en un solo lugar, el trait `PerteneceAEmpresa` (`app/Models/Concerns/PerteneceAEmpresa.php`). Agrega un *global scope* a los modelos `User`, `Categoria`, `Equipo`, `Reserva`, `Pago` y `Comprobante`:

```php
static::addGlobalScope('empresa', function (Builder $consulta) {
    $id = app(EmpresaActual::class)->id();
    if ($id !== null) {
        $consulta->where($consulta->qualifyColumn('empresa_id'), $id);
    }
});
```

Por eso ningún controlador tiene que acordarse de filtrar: `Equipo::all()` ya devuelve solo los equipos de la empresa. Al crear un registro, el mismo trait le pone el `empresa_id`.

**Cómo probarlo en la página en vivo:**

1. Abre `/` y verás las dos empresas: RentaEquipos y Sonido Andino. Cada una tiene su catálogo.
2. Entra a `/e/renta-equipos/login` como `admin@renta.test`, y luego abre `/e/sonido-andino/dashboard`: te pide iniciar sesión, porque esa sesión no vale en otra empresa.
3. En `/e/sonido-andino/login`, el usuario `juan@renta.test` no existe. Entra con `carla@sonidoandino.test`: su factura es la `001-001-000000001` de Sonido Andino, con su propio RUC.
4. En `/plataforma/login` entra el superadministrador (`plataforma@renta.test`). Ve las empresas con sus totales, puede crear una empresa nueva con su administrador y suspender una empresa.

Las 11 pruebas de `tests/Feature/MultitenantTest.php` comprueban todo esto automáticamente.

| Laravel | Django | FastAPI |
|---|---|---|
| Middleware `IdentificarEmpresa` | Clase middleware en `MIDDLEWARE` (por ejemplo, la que usa `django-tenants`) | `@app.middleware("http")` o una dependencia `Depends(empresa_actual)` |
| `EmpresaActual` (una por petición) | `request.tenant` o una `contextvars.ContextVar` | `request.state.empresa` o una `ContextVar` |
| *Global scope* `PerteneceAEmpresa` | `Manager` propio que filtra el `get_queryset()` | Filtro en una dependencia o evento `do_orm_execute` de SQLAlchemy |
| `auth` (sesión) / `auth:sanctum` (token) | `AuthenticationMiddleware` / DRF `TokenAuthentication` | `OAuth2PasswordBearer` con JWT |
| `rol:admin` | `@permission_required` o una DRF `Permission` | Dependencia que revisa el rol |
| `ReservaPolicy` | `has_object_permission` de DRF | Comprobación dentro del endpoint |
| `throttle:login` | DRF `throttling` o `django-ratelimit` | `slowapi` |

---

## 4. Caso de estudio: backend completo para reservas

El flujo completo de un alquiler está en `app/Services/ReservaService.php` y se expone como API REST (`routes/api.php`, unos 30 endpoints) y como pantallas web:

```
PENDIENTE_PAGO ─pagar─▶ CONFIRMADA ─entregar─▶ EN_CURSO ─devolver─▶ DEVUELTA ─inspeccionar─▶ CERRADA
      │                     │                     │
   expira (30 min)       cancelar           RETRASADA (pasó la fecha)
      ▼                     ▼
  EXPIRADA              CANCELADA
```

- **Reglas de negocio:** descuento por 7 días o más, depósito de garantía, multa por atraso, liquidación con daños, deuda y bloqueo, política de cancelación (`docs/REQUERIMIENTOS.md`, RN-01 a RN-15).
- **Concurrencia:** bloqueo de filas para que no haya doble reserva del mismo equipo.
- **Tareas automáticas:** expirar reservas no pagadas, marcar las retrasadas y enviar recordatorios (`routes/console.php`). Atienden a todas las empresas.
- **Facturación electrónica simulada** de Ecuador (RIDE, clave de acceso, QR) por empresa, y envío por correo.
- **Auditoría:** cada cambio de estado queda en `historial_estados`.
- **Documentación:** colección de Postman en `docs/RentaEquipos.postman_collection.json`, con la variable `{{empresa}}`.

| Laravel | Django | FastAPI |
|---|---|---|
| `ReservaService` (capa de servicios) | `services.py` | Módulo `services` |
| `EstadoReserva` (Enum con transiciones) | `TextChoices` + método de validación | `Enum` de Python |
| Comandos + `Schedule` | Comandos de `manage.py` + Celery beat o cron | `APScheduler` o Celery |
| PHPUnit (`php artisan test`) | `python manage.py test` o pytest-django | pytest + `TestClient` |

---

## ¿Por qué Laravel y no Django?

La unidad pide Python con Django o FastAPI. El proyecto ya estaba hecho en Laravel y se mantuvo así para no reescribirlo. Los conceptos de la unidad no dependen del lenguaje: MVC/MVT, migraciones, ORM, middlewares y multitenant existen en los tres frameworks, como muestran las tablas de este documento. Para pasar el proyecto a Django habría que reescribir cada pieza con su equivalente, sin cambiar el diseño.
