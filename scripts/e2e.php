<?php

/*
| Prueba de punta a punta (E2E) de la U4 T1 sobre el despliegue en Docker.
| No está dentro de la imagen: se envía por la entrada estándar al contenedor "app".
|
|   Linux / macOS / Git Bash:  docker compose exec -T app php < scripts/e2e.php
|   PowerShell:                Get-Content scripts/e2e.php | docker compose exec -T app php
|
| Para comprobar la persistencia después de "docker compose down" y "up -d":
|   docker compose exec -T app php -- verificar <id>  < scripts/e2e.php
|   Get-Content scripts/e2e.php | docker compose exec -T app php -- verificar <id>
|
| Usa los usuarios de demostración (contraseña "password") y crea una reserva nueva.
*/

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Guayaquil');

const BASE = 'http://127.0.0.1:8000';
const EMPRESA = 'renta-equipos';

$ok = 0;
$fallos = 0;

function api(string $metodo, string $ruta, ?array $cuerpo = null, ?string $token = null, string $empresa = EMPRESA): array
{
    $cabeceras = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) {
        $cabeceras[] = "Authorization: Bearer {$token}";
    }
    $contexto = stream_context_create(['http' => [
        'method' => $metodo,
        'header' => implode("\r\n", $cabeceras),
        'content' => $cuerpo === null ? '' : json_encode($cuerpo),
        'ignore_errors' => true,
        'timeout' => 20,
    ]]);
    $url = str_starts_with($ruta, '/') ? BASE.$ruta : BASE."/api/e/{$empresa}/{$ruta}";
    $respuesta = @file_get_contents($url, false, $contexto);
    preg_match('#HTTP/\S+ (\d{3})#', $http_response_header[0] ?? '', $m);

    return [(int) ($m[1] ?? 0), json_decode($respuesta ?: 'null', true)];
}

function paso(string $texto, bool $cumple, string $detalle = ''): void
{
    global $ok, $fallos;
    $cumple ? $ok++ : $fallos++;
    printf("[%s] %s%s\n", $cumple ? 'OK  ' : 'FALLA', $texto, $detalle !== '' ? " → {$detalle}" : '');
}

function login(string $email, string $empresa = EMPRESA): ?string
{
    [$estado, $json] = api('POST', 'auth/login', ['email' => $email, 'password' => 'password'], null, $empresa);
    paso("Login de {$email} en /e/{$empresa} (Sanctum)", $estado === 200 && ! empty($json['token']), "HTTP {$estado}");

    return $json['token'] ?? null;
}

// ---------------------------------------------------------------- verificar
if (($argv[1] ?? null) === 'verificar') {
    $id = (int) ($argv[2] ?? 0);
    echo "== Persistencia: reserva {$id} después de recrear los contenedores ==\n";
    $token = login('empleado@renta.test');
    [$estado, $json] = api('GET', "reservas/{$id}", null, $token);
    $r = $json['data'] ?? [];
    paso('La reserva sigue en PostgreSQL', $estado === 200, "HTTP {$estado}, {$r['codigo']} en estado {$r['estado']}");
    paso('Su comprobante sigue registrado', count($r['comprobantes'] ?? []) > 0, ($r['comprobantes'][0]['codigo'] ?? '-').' (correo '.($r['comprobantes'][0]['correo'] ?? '-').')');
    echo "\nResultado: {$ok} OK, {$fallos} con falla\n";
    exit($fallos ? 1 : 0);
}

// ---------------------------------------------------------------- flujo completo
echo '== E2E RentaEquipos (contenedor '.gethostname().', '.date('Y-m-d H:i').") ==\n";

[$estado] = api('GET', '/up');
paso('Healthcheck GET /up', $estado === 200, "HTTP {$estado}");

$cliente = login('juan@renta.test');

// Multitenant: el token de una empresa no sirve en otra
[$estado] = api('GET', 'perfil', null, $cliente, 'sonido-andino');
paso('El token de renta-equipos NO sirve en /e/sonido-andino', $estado === 401, "HTTP {$estado}");

// POST /reservas (el "pedido" de la guía): primer equipo libre de hoy a pasado mañana
$hoy = date('Y-m-d');
$fin = date('Y-m-d', strtotime('+2 days'));
[, $equipos] = api('GET', 'equipos');
$reserva = null;
foreach ($equipos['data'] ?? [] as $equipo) {
    [$estado, $json] = api('POST', 'reservas', ['equipos' => [$equipo['id']], 'fecha_inicio' => $hoy, 'fecha_fin' => $fin], $cliente);
    if ($estado === 201) {
        $reserva = $json['data'];
        break;
    }
}
paso('POST /reservas con token y contexto tenant', $reserva !== null, $reserva ? "HTTP 201, {$reserva['codigo']} (id {$reserva['id']}) {$reserva['estado']}" : 'ningún equipo libre');
if (! $reserva) {
    exit(1);
}
$id = $reserva['id'];

// Pago: emite la factura y encola el Job EnviarComprobante en Redis
[$estado, $json] = api('POST', "reservas/{$id}/pagar", ['metodo' => 'DEUNA'], $cliente);
paso('POST /reservas/{id}/pagar', $estado === 200, "HTTP {$estado}, estado ".($json['data']['estado'] ?? '-'));

// El worker procesa el Job: el estado del correo deja de ser NO_ENVIADO
$correo = 'NO_ENVIADO';
for ($i = 0; $i < 20 && $correo === 'NO_ENVIADO'; $i++) {
    sleep(1);
    [, $json] = api('GET', "reservas/{$id}", null, $cliente);
    $correo = $json['data']['comprobantes'][0]['correo'] ?? 'NO_ENVIADO';
}
paso('El worker procesó el Job EnviarComprobante (cola Redis)', $correo !== 'NO_ENVIADO', "correo del comprobante: {$correo}");

// PUT /reservas/{id}/estado (el "PUT /pedidos/{id}/estado" de la guía)
$empleado = login('empleado@renta.test');
[$estado] = api('PUT', "reservas/{$id}/estado", ['estado' => 'EN_CURSO'], $cliente);
paso('El cliente NO puede marcar la reserva como entregada', $estado === 403, "HTTP {$estado}");
foreach (['EN_CURSO', 'DEVUELTA'] as $nuevo) {
    [$estado, $json] = api('PUT', "reservas/{$id}/estado", ['estado' => $nuevo], $empleado);
    paso("PUT /reservas/{id}/estado → {$nuevo}", $estado === 200 && ($json['data']['estado'] ?? null) === $nuevo, "HTTP {$estado}, ".($json['message'] ?? ''));
}
[$estado] = api('PUT', "reservas/{$id}/estado", ['estado' => 'EN_CURSO'], $empleado);
paso('Transición inválida DEVUELTA → EN_CURSO rechazada', $estado === 409, "HTTP {$estado}");

echo "\nResultado: {$ok} OK, {$fallos} con falla\n";
echo "Reserva de prueba: id {$id}. Tras 'docker compose down' y 'docker compose up -d', verifica la persistencia con:\n";
echo "  docker compose exec -T app php -- verificar {$id} < scripts/e2e.php\n";
exit($fallos ? 1 : 0);
