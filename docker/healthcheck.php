<?php

/*
| Sonda de salud del worker y del scheduler (no tienen puerto HTTP como la API).
| Uso: php docker/healthcheck.php redis db
| Sale con 0 si cada servicio indicado responde, o con 1 en cuanto uno falla.
| Usa las mismas variables de entorno que Laravel (env_file + compose.yaml).
*/

$servicios = array_slice($argv, 1) ?: ['redis', 'db'];

try {
    foreach ($servicios as $servicio) {
        if ($servicio === 'redis') {
            $redis = new Redis;
            $redis->connect(getenv('REDIS_HOST') ?: 'redis', (int) (getenv('REDIS_PORT') ?: 6379), 2.0);
            $clave = getenv('REDIS_PASSWORD');
            if ($clave !== false && $clave !== '' && $clave !== 'null') {
                $redis->auth($clave);
            }
            if (! $redis->ping()) {
                throw new RuntimeException('Redis no respondió al PING');
            }
        } elseif ($servicio === 'db') {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;connect_timeout=2',
                getenv('DB_HOST') ?: 'db', getenv('DB_PORT') ?: '5432', getenv('DB_DATABASE'));
            (new PDO($dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD')))->query('SELECT 1');
        } else {
            throw new InvalidArgumentException("Servicio desconocido: {$servicio}");
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}

exit(0);
