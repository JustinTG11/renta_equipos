-- Solo para desarrollo (compose.dev.yaml). Se ejecuta la primera vez que se crea el volumen de PostgreSQL.
-- Base de datos separada para las pruebas automatizadas (php artisan test).
-- Queda a nombre del usuario definido en DB_USERNAME (.env), que es quien ejecuta este script.
CREATE DATABASE renta_equipos_test;
