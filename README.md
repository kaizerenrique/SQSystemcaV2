# Qslab Sistemas

## Sistema en construcción. 
_Este es el repositorio de desarrollo, de la apliacion web de Qslab Sistemas_

## Construido con 🛠️
* [laravel](https://laravel.com/) - El framework web usado

## Autores ✒️
* [kaizerenrique](https://github.com/kaizerenrique)

## Configuración inicial

Antes de ejecutar los seeders, configura `INITIAL_ADMIN_EMAIL` y un
`INITIAL_ADMIN_PASSWORD` de al menos 16 caracteres en el entorno. El seeder no
crea una cuenta con credenciales predeterminadas.

Los enlaces QR de `/documentos/{codigo}` descargan el PDF directamente. Los
archivos nuevos se almacenan en el disco privado de Laravel; los documentos
históricos que aún estén en el disco público siguen siendo descargables por su
enlace QR.

## Retención de reportes

Los historiales con más de tres meses de antigüedad y sus archivos PDF se
eliminan diariamente a las 02:00 (zona horaria configurada en Laravel). La
limpieza conserva las personas, laboratorios y sus vínculos. Para previsualizar
cuántos historiales cumplen el criterio sin eliminar datos, ejecuta:

```sh
php artisan app:limpiar-reportes-vencidos --dry-run
```

La tarea programada requiere que el servidor ejecute `php artisan schedule:run`
cada minuto. No se puede eliminar una persona o laboratorio mientras existan
reportes asociados; esa restricción evita perder historiales antes de que venza
su periodo de retención.

## Estadísticas administrativas

La sección `/estadisticas` está disponible únicamente para el rol
`Administrador`. Muestra laboratorios, pacientes, reportes y usuarios
registrados, además de inicios de sesión exitosos y solicitudes API agregadas
por endpoint y día. La instrumentación no conserva direcciones IP, usuarios
individuales ni contenido de las solicitudes. Las métricas diarias comienzan
a acumularse después de aplicar sus migraciones.
