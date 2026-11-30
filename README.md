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

Los historiales que superan la antigüedad configurada y sus archivos PDF se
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

### Configuración de la retención

| Variable | Valor por defecto | Descripción |
|---|---|---|
| `REPORTES_RETENCION_ACTIVA` | `true` | Permite desactivar la limpieza sin tocar el planificador |
| `REPORTES_RETENCION_MESES` | `3` | Antigüedad mínima antes de eliminar un reporte |
| `REPORTES_RETENCION_DESDE` | *(vacío)* | Fecha `Y-m-d`. Ningún reporte creado antes de esa fecha se elimina, aunque supere la antigüedad |

`REPORTES_RETENCION_DESDE` permite desplegar el sistema sobre una instalación
con historial previo sin borrarlo en la primera ejecución. Fija el valor a la
fecha del despliegue para conservar todo lo anterior.

## Ubicación de los documentos

Los documentos cargados por la aplicación de escritorio se guardan en el disco
privado (`storage/app/private`) y se descargan a través de
`/documentos/{url_code}`. Las instalaciones antiguas los guardaban en
`storage/app/public`; el controlador de descarga busca en ambos discos, de modo
que los archivos heredados siguen siendo accesibles.

`url_documento` debe apuntar siempre al enlace estable `/documentos/{url_code}`.
Para normalizar registros antiguos que apuntan a `/storage/...` —o a rutas ya
inexistentes— ejecuta:

```sh
# 1. Ver el alcance sin escribir nada
php artisan app:normalizar-url-documentos --dry-run

# 2. Normalizar generando un CSV con los valores anteriores
php artisan app:normalizar-url-documentos

# 3. Revertir si fuera necesario
php artisan app:normalizar-url-documentos --restore=storage/app/normalizacion-urls-AAAAmmdd-HHMMSS.csv
```

El comando solo modifica la base de datos: **no mueve, copia ni borra
archivos**. Es idempotente, así que puede ejecutarse varias veces sin efectos
adicionales.

## Datos geográficos y bancos

Las tablas `estados`, `municipios`, `parroquias`, `ciudades` y `bancos` las crean
las migraciones, pero **quedan vacías**. Los datos se cargan con el seeder
`GeograficoyBanco`, que los importa desde `database/data/*.json` mediante
`upsert`: se puede ejecutar tantas veces como haga falta sin duplicar filas.

```sh
php artisan db:seed --class=GeograficoyBanco --force
```

Sin estos datos la configuración de catálogo de un laboratorio no se puede
guardar, porque valida `exists:estados,id` y `exists:bancos,codigo`.

Verificación:

```sh
php artisan tinker --execute="
foreach (['estados','municipios','parroquias','ciudades','bancos'] as \$t) {
    echo \$t.': '.\Illuminate\Support\Facades\DB::table(\$t)->count().PHP_EOL;
}"
```

Conteos esperados: estados 25, municipios 335, parroquias 1138, ciudades 498,
bancos 30.

> No ejecutes `php artisan db:seed` sin `--class`: el `DatabaseSeeder` también
> invoca `Rolespermisosadmin`, que exige `INITIAL_ADMIN_EMAIL` y un
> `INITIAL_ADMIN_PASSWORD` de al menos 16 caracteres.

## Estadísticas administrativas

La sección `/estadisticas` está disponible únicamente para el rol
`Administrador`. Muestra laboratorios, pacientes, reportes y usuarios
registrados, además de inicios de sesión exitosos y solicitudes API agregadas
por endpoint y día. La instrumentación no conserva direcciones IP, usuarios
individuales ni contenido de las solicitudes. Las métricas diarias comienzan
a acumularse después de aplicar sus migraciones.

## Catálogo y reservas

El catálogo público permite explorar laboratorios, ver sus pruebas en USD y
armar un carrito de un solo laboratorio. El cliente autenticado solicita fecha y
hora, confirma los datos del paciente y recibe una cotización en Bs. Se usa una
tasa BCV cuya última consulta exitosa no tenga más de 12 horas; la conversión se
redondea a dos decimales (half-up) y queda fija por seis horas. La tarea
programada consulta BCV cada 30 minutos y marca como vencidas las cotizaciones
sin comprobante cada 10 minutos.

El laboratorio configura dirección, horario semanal, precios y sus métodos de
transferencia/pago móvil; puede revisar, verificar o rechazar comprobantes
(permitiendo reenviarlos mientras la cotización siga vigente), aceptar o
rechazar la cita, marcar la prueba realizada y registrar reembolsos manuales.
Los comprobantes se guardan en el disco privado. La base de datos impide
combinar pruebas o métodos de pago de distintos laboratorios en una reserva.
Los datos del paciente se conservan como una instantánea; una reserva no
transfiere la propiedad de un perfil a la cuenta que la solicita.

Las migraciones deben aplicarse y el planificador (`php artisan schedule:run`
cada minuto) debe estar activo para las tareas de BCV y vencimiento. Para
probar localmente:

```sh
php artisan migrate
php artisan test --filter='CatalogoReservasTest|LaboratorioReservasTest|ReservationDomainModelTest|PerfilReclamoVerificadoTest'
```

El reembolso es externo a la plataforma y el laboratorio debe guardar su
referencia. La reclamación de perfiles queda pendiente hasta que un
administrador verifique presencialmente la identidad; la solicitud no transfiere
el perfil ni acceso a resultados. No se almacenan copias de documentos de
identidad.
