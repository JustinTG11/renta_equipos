-- Se ejecuta solo la primera vez que se crea el volumen de PostgreSQL.
-- Base de datos separada para las pruebas automatizadas (php artisan test).
CREATE DATABASE renta_equipos_test OWNER renta;
