# Fotos de los equipos

Esta carpeta ya trae una foto por cada equipo de demostración (créditos y licencias en
[CREDITOS.md](CREDITOS.md)). Para cambiar una, reemplaza el archivo. **El nombre del archivo es el
número de serie del equipo** (formatos: `.jpg`, `.jpeg`, `.png` o `.webp`):

| Archivo        | Equipo                                 |
|----------------|----------------------------------------|
| `RE-1001.jpg`  | Cámara Sony Alpha a7 III               |
| `RE-1002.jpg`  | Cámara Canon EOS R6                    |
| `RE-1003.jpg`  | Lente Sigma 24-70mm f/2.8              |
| `RE-1004.jpg`  | Drone DJI Mini 3 Pro                   |
| `RE-1005.jpg`  | Taladro percutor Bosch                 |
| `RE-1006.jpg`  | Amoladora DeWalt 4½"                   |
| `RE-1007.jpg`  | Andamio modular 2 m                    |
| `RE-1008.jpg`  | Guitarra eléctrica Fender Stratocaster |
| `RE-1009.jpg`  | Teclado Yamaha PSR-E473                |
| `RE-1010.jpg`  | Amplificador Marshall 50W              |
| `RE-1011.jpg`  | Parlante JBL PartyBox 310              |
| `RE-1012.jpg`  | Kit de luces LED Godox                 |

Las fotos de la segunda empresa, **Sonido Andino**, están en la subcarpeta `sonido-andino/`
(`SA-2001.jpg` a `SA-2006.jpg`) y se cargan con
`php artisan equipos:cargar-fotos database/seeders/imagenes/sonido-andino --empresa=sonido-andino`.

Luego reconstruye con `docker compose up -d --build`: al arrancar se ejecuta
`php artisan equipos:cargar-fotos`, que asigna las fotos a los equipos que aún no
tienen una. Para reemplazar todas: `docker compose exec app php artisan equipos:cargar-fotos --reemplazar`.

También se puede subir una foto desde la web (Admin → Equipos → botón de cámara)
o por la API: `POST /api/equipos/{id}/imagen` (multipart, campo `imagen`).

Usa fotos propias o con licencia libre (por ejemplo, de Wikimedia Commons) y anota el autor en CREDITOS.md. Máximo 3 MB por foto.
