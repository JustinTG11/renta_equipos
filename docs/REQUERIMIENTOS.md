# Documento de Requerimientos
## Sistema backend de alquiler de equipos — "RentaEquipos"

**Caso práctico:** desarrollo integral del backend para procesar flujos de trabajo específicos.
**Tecnología:** Laravel 13 (PHP 8.3) + PostgreSQL 16 · API REST · Autenticación con tokens (Laravel Sanctum)

---

## 1. Introducción

### 1.1 Propósito
Este documento describe los requerimientos del backend de un negocio que alquila equipos (cámaras, herramientas e instrumentos musicales). El sistema gestiona el ciclo completo de un alquiler: reserva por fechas, cobro de alquiler y depósito de garantía, entrega, devolución, inspección del equipo y liquidación final (devolución del depósito o cobro de multas y daños).

### 1.2 Alcance
- **Incluye:** API REST, pantallas web (Blade) para los tres roles, base de datos, reglas de negocio, autenticación y roles, tareas automáticas programadas, reportes, datos de demostración y pruebas automatizadas.
- **No incluye:** pasarela de pago real (los pagos se registran de forma simulada), facturación electrónica real ante el SRI (solo se simula, RF-45), aplicación móvil.

### 1.3 Definiciones
| Término | Significado |
|---|---|
| Equipo | Unidad física que se alquila, identificada por su número de serie. |
| Reserva | Solicitud de alquiler de uno o más equipos entre dos fechas. |
| Depósito de garantía | Monto que el cliente deja como respaldo y que se devuelve al final si no hay multas ni daños. |
| Liquidación | Cálculo final: depósito − multa por retraso − costo de daños. |
| Inspección | Revisión del equipo al ser devuelto, donde se registran los daños. |

### 1.4 Actores
| Actor | Descripción |
|---|---|
| **Cliente** | Persona que se registra, reserva, paga y recibe los equipos. |
| **Empleado** | Personal de almacén que entrega, recibe e inspecciona los equipos. |
| **Administrador** | Gestiona el catálogo, tarifas, usuarios y consulta reportes. |
| **Sistema (planificador)** | Ejecuta tareas automáticas: expirar reservas, marcar retrasos, enviar recordatorios. |

---

## 2. Requerimientos funcionales (RF)

Prioridad: **Alta** = imprescindible, **Media** = importante, **Baja** = deseable.

### Módulo 1 — Autenticación y usuarios
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-01 | El sistema debe permitir que un cliente se registre con nombre, cédula, correo, teléfono y contraseña. | Cliente | Alta |
| RF-02 | El sistema debe permitir iniciar sesión con correo y contraseña y devolver un token de acceso. | Todos | Alta |
| RF-03 | El sistema debe permitir cerrar sesión invalidando el token. | Todos | Alta |
| RF-04 | El sistema debe restringir cada operación según el rol del usuario (cliente, empleado, administrador). | Sistema | Alta |
| RF-05 | El administrador debe poder crear empleados y bloquear o desbloquear usuarios. Un usuario bloqueado no puede iniciar sesión y sus sesiones abiertas se cierran. | Admin | Media |
| RF-06 | El usuario debe poder consultar su perfil y su saldo pendiente (deuda). | Todos | Media |

### Módulo 2 — Catálogo de equipos
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-07 | El administrador debe poder registrar, editar y dar de baja categorías de equipos. | Admin | Alta |
| RF-08 | El administrador debe poder registrar equipos con: categoría, nombre, marca, modelo, número de serie, tarifa diaria, monto de depósito y valor de reposición. | Admin | Alta |
| RF-09 | El sistema debe listar equipos filtrando por categoría, texto de búsqueda y rango de fechas, mostrando solo los disponibles en ese rango. | Cliente | Alta |
| RF-10 | El sistema debe mostrar el calendario de fechas ocupadas de un equipo. | Cliente | Media |
| RF-11 | El administrador debe poder cambiar el estado de un equipo (disponible, en mantenimiento, dado de baja). | Admin | Alta |

### Módulo 3 — Reservas
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-12 | El cliente debe poder crear una reserva de uno o varios equipos indicando fecha de inicio y fecha de fin. | Cliente | Alta |
| RF-13 | El sistema debe rechazar la reserva si algún equipo ya está reservado en fechas que se cruzan (ver RN-01). | Sistema | Alta |
| RF-14 | El sistema debe calcular automáticamente el subtotal del alquiler, el descuento y el depósito total (ver RN-02, RN-03). | Sistema | Alta |
| RF-15 | Toda reserva nueva debe quedar en estado PENDIENTE_PAGO con un plazo de pago de 30 minutos. | Sistema | Alta |
| RF-16 | El cliente debe poder pagar la reserva (alquiler + depósito); la reserva pasa a CONFIRMADA. | Cliente | Alta |
| RF-17 | El cliente debe poder cancelar una reserva PENDIENTE_PAGO o CONFIRMADA, aplicando la política de cancelación (RN-08). | Cliente | Alta |
| RF-18 | El cliente debe poder listar sus reservas y ver el detalle de cada una, incluyendo su historial de estados y pagos. | Cliente | Alta |
| RF-19 | El empleado y el administrador deben poder listar todas las reservas filtrando por estado y fechas. | Empleado | Media |

### Módulo 4 — Operación (entrega, devolución e inspección)
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-20 | El empleado debe poder registrar la entrega de una reserva CONFIRMADA; la reserva pasa a EN_CURSO. | Empleado | Alta |
| RF-21 | No se puede entregar una reserva antes de su fecha de inicio. | Sistema | Media |
| RF-22 | El empleado debe poder registrar la devolución de una reserva EN_CURSO o RETRASADA; el sistema calcula los días de atraso y la multa (RN-05). | Empleado | Alta |
| RF-23 | El empleado debe poder registrar la inspección de cada equipo devuelto, indicando su estado y los daños encontrados (descripción y severidad). | Empleado | Alta |
| RF-24 | Al registrar la inspección, el sistema debe calcular el costo de los daños (RN-06), realizar la liquidación (RN-07) y cerrar la reserva. | Sistema | Alta |
| RF-25 | Los equipos con daño moderado o grave deben pasar automáticamente a EN_MANTENIMIENTO; con pérdida total, a DADO_DE_BAJA. | Sistema | Alta |

### Módulo 5 — Pagos y deudas
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-26 | El sistema debe registrar cada movimiento de dinero con su tipo: ALQUILER, DEPOSITO, MULTA, DANO, REEMBOLSO. | Sistema | Alta |
| RF-27 | Si la liquidación es negativa, el sistema debe registrar la deuda del cliente; mientras tenga deuda no podrá crear reservas (RN-09). | Sistema | Alta |
| RF-28 | El cliente debe poder pagar su deuda (total o parcialmente); al saldarla, puede volver a reservar automáticamente. | Cliente | Media |

### Módulo 6 — Tareas automáticas
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-29 | Cada minuto, el sistema debe pasar a EXPIRADA toda reserva PENDIENTE_PAGO cuyo plazo de pago venció, liberando los equipos. | Sistema | Alta |
| RF-30 | Cada hora, el sistema debe pasar a RETRASADA toda reserva EN_CURSO cuya fecha de fin ya pasó. | Sistema | Alta |
| RF-31 | Cada día, el sistema debe notificar a los clientes que deben devolver equipos al día siguiente. | Sistema | Baja |

### Módulo 7 — Auditoría y reportes
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-32 | Cada cambio de estado de una reserva debe guardarse con estado anterior, estado nuevo, usuario responsable, motivo y fecha. | Sistema | Alta |
| RF-33 | El administrador debe poder consultar los ingresos por tipo de pago en un rango de fechas. | Admin | Media |
| RF-34 | El administrador debe poder consultar el ranking de equipos más alquilados. | Admin | Media |
| RF-35 | El administrador debe poder consultar las reservas retrasadas actuales. | Admin | Media |

### Módulo 8 — Pantallas web
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-36 | El sistema debe ofrecer pantallas web con inicio de sesión por sesión de navegador, además de la API con token. | Todos | Media |
| RF-37 | Cada rol debe ver un dashboard con indicadores propios: el cliente lo más urgente que debe hacer, sus reservas, su depósito y su deuda; el empleado un tablero para entregar, recibir e inspeccionar, con la agenda de 7 días; el administrador equipos, reservas activas, retrasos, ingresos del mes y un gráfico de los últimos 6 meses. | Todos | Media |
| RF-38 | El cliente debe poder reservar desde el catálogo (viendo el total estimado mientras elige equipos y fechas), pagar, cancelar y pagar su deuda desde el navegador. | Cliente | Media |
| RF-39 | El empleado debe poder entregar, recibir devoluciones e inspeccionar daños desde una pantalla de operaciones. | Empleado | Media |
| RF-40 | El administrador debe poder registrar y editar equipos, cambiar su estado, bloquear usuarios y ver los reportes en pantalla. | Admin | Media |
| RF-41 | El sistema debe incluir datos de demostración con reservas en todos los estados del flujo. | Sistema | Baja |
| RF-42 | El administrador debe poder subir, cambiar y quitar la foto de cada equipo (JPG, PNG o WEBP de hasta 3 MB), desde la web o la API. El catálogo muestra la foto; si no hay, un ícono según la categoría. Al reemplazar una foto se borra la anterior. | Admin | Baja |
| RF-43 | El cliente (solo sus reservas) y el personal deben poder descargar un comprobante en PDF de las reservas pagadas, con los equipos, montos y movimientos; si la reserva está cerrada, incluye la liquidación. No reemplaza a la factura electrónica. | Cliente | Media |
| RF-44 | El sistema debe tener una página de inicio pública con los equipos, sus precios, el funcionamiento del alquiler y las preguntas frecuentes, sin necesidad de iniciar sesión. | Todos | Baja |
| RF-45 | Al pagar, el sistema debe emitir una factura electrónica **simulada** por el alquiler, con cédula o RUC y el formato de Ecuador (RIDE): número `001-001-000000001`, IVA, clave de acceso de 49 dígitos con su código de barras y un código QR que lleva a una página pública de verificación. Al cancelar una reserva pagada debe emitir una nota de crédito por el alquiler devuelto. No se envía nada al SRI y el documento debe decir que no tiene valor tributario. | Sistema | Media |
| RF-46 | El sistema debe enviar cada comprobante en PDF al correo del cliente. Si el correo falla, el pago se conserva y se puede reenviar desde la reserva. A los usuarios de prueba (`.test`) no se les envía. | Sistema | Media |

### Módulo 9 — Multiempresa (SaaS multitenant)
| ID | Requerimiento | Actor | Prioridad |
|---|---|---|---|
| RF-47 | Varias empresas de alquiler deben poder usar la misma aplicación. Cada una tiene su dirección (`/e/{empresa}`), su nombre, su RUC, su color y su logo (o sus iniciales si no tiene logo). La página principal (`/`) muestra las empresas activas. | Todos | Alta |
| RF-48 | Cada empresa debe ver solo sus datos: usuarios, categorías, equipos, reservas, pagos, comprobantes y reportes. Una sesión o un token de una empresa no sirve en otra, y una reserva o un equipo de otra empresa responde 404. | Sistema | Alta |
| RF-49 | Cada empresa factura con su propio RUC y nombre, con su propia numeración (cada una empieza en `001-001-000000001`). El PDF, el correo y la página de verificación muestran a la empresa que emitió. | Sistema | Media |
| RF-50 | Un superadministrador de la plataforma, que no pertenece a ninguna empresa, debe poder ver las empresas con sus totales, crear una empresa con su primer administrador y suspender o activar una empresa. Una empresa suspendida no se puede abrir. | Superadmin | Media |
| RF-51 | La página debe poder instalarse como aplicación (PWA) en el celular o la computadora. Cada empresa se instala con su propio nombre y abre directo en su panel. Sin conexión se muestra un aviso en lugar de un error del navegador; las páginas con datos de la cuenta no se guardan en el dispositivo. | Todos | Baja |

---

## 3. Reglas de negocio (RN)

| ID | Regla |
|---|---|
| **RN-01** | **No hay doble reserva.** Un equipo no puede estar en dos reservas activas (PENDIENTE_PAGO, CONFIRMADA, EN_CURSO, RETRASADA) cuyos rangos se crucen. Dos rangos se cruzan si `inicio_A < fin_B` y `fin_A > inicio_B`. La verificación se hace dentro de una transacción con bloqueo de filas (`SELECT … FOR UPDATE`) para evitar condiciones de carrera. Si la fecha de fin ya pasó y el equipo no fue devuelto, sigue ocupado para reservas que empiecen hoy. |
| **RN-02** | **Precio del alquiler:** `tarifa_diaria × días`. Si el alquiler dura **7 días o más** se aplica **15 % de descuento**. Los días se cuentan como `fecha_fin − fecha_inicio` (mínimo 1). |
| **RN-03** | **Depósito:** suma del `monto_deposito` de cada equipo de la reserva. Se cobra junto con el alquiler. |
| **RN-04** | **Plazo de pago:** una reserva no pagada en **30 minutos** pasa a EXPIRADA. |
| **RN-05** | **Multa por retraso:** `días_de_atraso × tarifa_diaria × 1.5`, por cada equipo. |
| **RN-06** | **Costo de daños** según severidad, sobre el valor de reposición: LEVE 10 %, MODERADO 30 %, GRAVE 60 %, PÉRDIDA TOTAL 100 %. |
| **RN-07** | **Liquidación:** `saldo = depósito − multa − daños`. Si `saldo ≥ 0` se registra un REEMBOLSO por ese monto. Si `saldo < 0`, la diferencia se suma a la deuda del cliente, que no podrá reservar hasta pagarla (RN-09). |
| **RN-08** | **Cancelación:** con **48 horas o más** de anticipación al inicio se reembolsa el 100 % del alquiler; con menos, el 50 %. El depósito siempre se devuelve completo. Una reserva no pagada se cancela sin reembolso. |
| **RN-09** | Un cliente **bloqueado** o con **deuda** no puede crear reservas. |
| **RN-10** | La fecha de inicio no puede estar en el pasado y la fecha de fin debe ser posterior a la de inicio. Duración máxima: 30 días. |
| **RN-11** | Solo se pueden reservar equipos en estado DISPONIBLE. |
| **RN-12** | Los precios se guardan en la reserva al momento de crearla; un cambio de tarifa posterior no afecta reservas existentes. |
| **RN-13** | Solo se entregan equipos en estado DISPONIBLE y que ningún otro cliente tenga sin devolver. |
| **RN-14** | Los precios incluyen IVA (15 %). Solo se factura el alquiler: el depósito es una garantía y no lleva IVA. Los comprobantes son simulados y no tienen valor tributario. |
| **RN-15** | El correo, la cédula, el número de serie de un equipo y el nombre de una categoría no se repiten **dentro de una empresa**, pero sí pueden repetirse en empresas distintas (la misma persona puede ser cliente de dos empresas). |

### 3.1 Máquina de estados de la reserva

| Estado actual | Evento | Estado siguiente | Quién |
|---|---|---|---|
| — | Crear reserva | PENDIENTE_PAGO | Cliente |
| PENDIENTE_PAGO | Pagar | CONFIRMADA | Cliente |
| PENDIENTE_PAGO | Vence el plazo | EXPIRADA | Sistema |
| PENDIENTE_PAGO / CONFIRMADA | Cancelar | CANCELADA | Cliente |
| CONFIRMADA | Entregar | EN_CURSO | Empleado |
| EN_CURSO | Pasa la fecha fin | RETRASADA | Sistema |
| EN_CURSO / RETRASADA | Devolver | DEVUELTA | Empleado |
| DEVUELTA | Inspeccionar y liquidar | CERRADA | Empleado |

Cualquier otra transición es inválida y la API responde **409 Conflict**.

---

## 4. Requerimientos no funcionales (RNF)

| ID | Categoría | Requerimiento |
|---|---|---|
| RNF-01 | Seguridad | Las contraseñas se almacenan cifradas con bcrypt. |
| RNF-02 | Seguridad | Todas las rutas, excepto registro, login y catálogo público, requieren un token válido (Laravel Sanctum). |
| RNF-03 | Seguridad | Un cliente solo puede ver y modificar sus propias reservas (políticas de autorización). |
| RNF-04 | Seguridad | Toda entrada se valida con Form Requests; los errores devuelven 422 con el detalle por campo. |
| RNF-05 | Seguridad | Límite de 60 peticiones por minuto por usuario, y de 5 intentos de login por minuto. |
| RNF-06 | Integridad | Las operaciones que tocan varias tablas (crear reserva, liquidar) se ejecutan en una transacción: o se guarda todo o nada. |
| RNF-07 | Integridad | Los montos se guardan como `DECIMAL(10,2)`, nunca como `float`. |
| RNF-08 | Concurrencia | Dos peticiones simultáneas no pueden reservar el mismo equipo en fechas cruzadas (RN-01). |
| RNF-09 | Rendimiento | Las consultas de disponibilidad responden en menos de 500 ms con 10 000 reservas, usando índices en `(equipo_id)` y `(estado, fecha_inicio, fecha_fin)`. |
| RNF-10 | Rendimiento | Los listados se paginan (15 elementos por página por defecto). |
| RNF-11 | Usabilidad de la API | API REST con JSON, códigos HTTP correctos (200, 201, 401, 403, 404, 409, 422) y mensajes de error en español. |
| RNF-12 | Mantenibilidad | Arquitectura en capas: Controladores → Servicios (reglas de negocio) → Modelos. Los controladores no contienen lógica de negocio. |
| RNF-13 | Mantenibilidad | Código según PSR-12; estados y tipos definidos como Enums de PHP. |
| RNF-14 | Calidad | Pruebas automatizadas (PHPUnit) de las reglas de negocio principales: doble reserva, precio, cancelación, multa, liquidación y expiración. |
| RNF-15 | Trazabilidad | Auditoría completa de cambios de estado (RF-32). |
| RNF-16 | Portabilidad | Configuración por variables de entorno (`.env`). Se ejecuta en cualquier equipo con un solo comando (`docker compose up -d --build`), o manualmente con `composer install` y `php artisan migrate --seed`. |
| RNF-17 | Documentación | Documentación de endpoints con ejemplos de petición y respuesta. |
| RNF-19 | Usabilidad web | Las pantallas funcionan sin dependencias externas (CSS propio, sin npm), se adaptan a celular y muestran los mensajes de éxito y de error en español. |
| RNF-20 | Consistencia | Las pantallas y la API usan el mismo servicio de negocio (`ReservaService`), así que aplican exactamente las mismas reglas. |
| RNF-18 | Zona horaria | El sistema opera en `America/Guayaquil`. |
| RNF-21 | Aislamiento de datos | Multitenant con una sola base de datos: cada tabla principal guarda `empresa_id`. Un middleware identifica la empresa por la dirección y un *global scope* de Eloquent filtra todas las consultas, así que ningún controlador puede olvidarse de filtrar. Las tareas automáticas atienden a todas las empresas. |

---

## 5. Requerimientos técnicos (entorno)

| Componente | Versión / detalle |
|---|---|
| PHP | 8.3 o superior (extensiones: pdo_pgsql, mbstring, xml) |
| Laravel | 13.x |
| PostgreSQL | 14 o superior |
| Composer | 2.x |
| Autenticación | Laravel Sanctum (tokens personales) |
| Pruebas | PHPUnit (incluido en Laravel) |
| Cliente de pruebas | Postman, Insomnia o Thunder Client |
| Planificador | `php artisan schedule:work` (desarrollo) o cron (producción) |
| Contenedores | Docker + Docker Compose: servicios `db` (PostgreSQL 16), `app` (API) y `scheduler` (tareas automáticas) |

---

## 6. Casos de uso principales

### CU-01: Reservar equipos
- **Actor:** Cliente · **Precondición:** sesión iniciada, cliente sin bloqueo ni deuda.
- **Flujo principal:**
  1. El cliente envía los equipos y el rango de fechas.
  2. El sistema valida las fechas (RN-10) y el estado de los equipos (RN-11).
  3. El sistema bloquea las filas de los equipos y verifica que no haya cruce de fechas (RN-01).
  4. El sistema calcula el alquiler, el descuento y el depósito (RN-02, RN-03).
  5. El sistema crea la reserva en PENDIENTE_PAGO con plazo de 30 minutos y registra el historial.
- **Flujos alternos:** 2a. Fechas inválidas → 422. 3a. Equipo ocupado → 409 indicando qué equipo. Cliente bloqueado → 403.

### CU-02: Devolver e inspeccionar
- **Actor:** Empleado · **Precondición:** reserva EN_CURSO o RETRASADA.
- **Flujo principal:**
  1. El empleado registra la devolución; el sistema calcula los días de atraso y la multa.
  2. El empleado registra la inspección de cada equipo con sus daños.
  3. El sistema calcula el costo de daños, la liquidación y el reembolso o la deuda.
  4. El sistema actualiza el estado de los equipos dañados y cierra la reserva.

### CU-03: Expiración automática
- **Actor:** Sistema · Cada minuto busca reservas PENDIENTE_PAGO con plazo vencido, las pasa a EXPIRADA y registra el historial con usuario "sistema".

---

## 7. Ejemplo de liquidación (para la presentación)

Juan alquila una cámara Sony (tarifa $ 80 por día, depósito $ 500, valor de reposición $ 2 000) por 3 días.

| Concepto | Cálculo | Monto |
|---|---|---|
| Alquiler | 3 × 80 | $ 240.00 |
| Depósito | — | $ 500.00 |
| **Pago inicial** | | **$ 740.00** |
| Multa (devolvió 2 días tarde) | 2 × 80 × 1.5 | − $ 240.00 |
| Daño LEVE en el lente | 10 % × 2 000 | − $ 200.00 |
| **Reembolso del depósito** | 500 − 240 − 200 | **$ 60.00** |

---

## 8. Trazabilidad: dónde se implementa cada requisito

| Requisito | Implementación | Prueba automatizada (`tests/Feature/FlujoAlquilerTest.php`) |
|---|---|---|
| RF-01 a RF-03, RF-06 | `AuthController` | `test_sin_token_responde_401` |
| RF-04, RNF-03 | `VerificarRol` (middleware), `ReservaPolicy` | `test_un_cliente_no_puede_ver_ni_pagar_reservas_ajenas`, `test_un_cliente_no_puede_hacer_operaciones_de_empleado` |
| RF-07, RF-08, RF-11 | `CategoriaController`, `EquipoController` | `test_el_admin_registra_equipos_y_el_cliente_no_puede` |
| RF-09 | `EquipoController@index`, `Equipo::scopeLibresEntre` | `test_el_catalogo_oculta_equipos_ocupados_en_las_fechas_pedidas` |
| RF-12 a RF-15, RN-01 a RN-03 | `ReservaService::crear` | `test_crea_reserva_pendiente_de_pago_y_calcula_montos`, `test_aplica_15_por_ciento_de_descuento_desde_7_dias`, `test_no_permite_reservar_el_mismo_equipo_en_fechas_que_se_cruzan`, `test_permite_reservas_consecutivas_sin_cruce` |
| RN-11 | `ReservaService::crear` | `test_no_permite_reservar_equipo_en_mantenimiento` |
| RF-16, RN-04 | `ReservaService::pagar` | `test_no_se_puede_pagar_despues_del_plazo_aunque_no_haya_corrido_la_tarea` |
| RF-17, RN-08 | `ReservaService::cancelar` | `test_cancelar_con_48_horas_…`, `test_cancelar_con_menos_de_48_horas_…` |
| RF-20, RF-21 | `ReservaService::entregar` | `test_no_se_entrega_antes_de_la_fecha_de_inicio` |
| RN-13 | `ReservaService::verificarEquiposEnAlmacen` | `test_no_se_entrega_un_equipo_que_otro_cliente_no_devolvio`, `test_no_se_entrega_un_equipo_en_mantenimiento` |
| RF-22, RN-05 | `ReservaService::devolver` | `test_flujo_completo_con_retraso_y_dano_leve_ejemplo_de_juan` |
| RF-23 a RF-25, RN-06, RN-07 | `ReservaService::inspeccionar` | `test_flujo_completo_…`, `test_liquidacion_negativa_…`, `test_perdida_total_da_de_baja_el_equipo`, `test_la_inspeccion_debe_incluir_…` |
| RF-27, RF-28, RN-09 | `ReservaService::pagarDeuda`, `User::puedeReservar` | `test_liquidacion_negativa_genera_deuda_que_impide_reservar_hasta_pagarla` |
| RF-29 | Comando `reservas:expirar` | `test_reserva_no_pagada_expira_y_libera_el_equipo` |
| RF-30 | Comando `reservas:marcar-retrasadas` | `test_flujo_completo_…` |
| RF-31 | Comando `reservas:recordar-devolucion`, `RecordatorioDevolucion` | — |
| RF-32 | `ReservaService::cambiarEstado`, tabla `historial_estados` | `test_flujo_completo_…` (6 registros) |
| Máquina de estados | `EstadoReserva::transicionesPermitidas` | `test_transicion_invalida_devuelve_409` |
| RF-33 | `ReporteService::ingresos` | `test_los_ingresos_descuentan_el_alquiler_devuelto_al_cancelar` |
| RF-34 | `ReporteService::equiposMasAlquilados` | `test_el_ranking_ordena_por_alquileres_y_desempata_por_ingresos` |
| RF-35 | `ReporteController` | — |
| RNF-05 | `AppServiceProvider` (limitadores `api` y `login`) | — |
| RNF-08 | `lockForUpdate()` en `ReservaService::crear` | Prueba manual: 10 peticiones simultáneas → 1 creada, 9 rechazadas con 409 |
| RNF-11 | `lang/es/validation.php`, `bootstrap/app.php` | — |
| RF-36 a RF-40 | `app/Http/Controllers/Web/*`, `resources/views/*`, `routes/web.php` | `tests/Feature/PantallasWebTest.php` (24 pruebas) |
| RF-41 | `database/seeders/ReservasDemoSeeder.php` | `test_el_seeder_crea_reservas_de_demostracion_en_todos_los_estados` |
| RF-42 | `app/Services/ImagenEquipoService.php`, comando `equipos:cargar-fotos`, `database/seeders/imagenes/` | `tests/Feature/ImagenEquipoTest.php` (4 pruebas) |
| RF-43 | `Web\ReservaController@comprobante`, `resources/views/pdf/comprobante.blade.php` (librería `barryvdh/laravel-dompdf`) | `test_el_comprobante_en_pdf_…`, `test_el_comprobante_muestra_la_liquidacion_…` |
| RF-10, RF-44 | `Web\EquipoController` (ficha y calendario), `Web\InicioController`, `Equipo::rangosOcupados` | `test_la_ficha_del_equipo_…`, `test_la_pagina_de_inicio_…` |
| RF-45, RF-46, RN-14 | `ComprobanteService`, `App\Mail\ComprobanteEmitido`, `Web\ComprobanteController`, comando `comprobantes:emitir-faltantes` | `tests/Feature/ComprobanteTest.php` (9 pruebas) |
| RF-51 | `Web\ManifestController`, `public/sw.js`, `public/offline.html`, `resources/views/partials/iconos-pestana.blade.php` | `tests/Feature/PwaTest.php` (2 pruebas) |
| RF-47 a RF-50, RN-15, RNF-21 | `IdentificarEmpresa` (middleware), `App\Support\EmpresaActual`, `App\Models\Concerns\PerteneceAEmpresa` (global scope), `App\Support\ReglasEmpresa`, `Web\PlataformaController`, migración `crear_empresas_multitenant` | `tests/Feature/MultitenantTest.php` (11 pruebas) |
