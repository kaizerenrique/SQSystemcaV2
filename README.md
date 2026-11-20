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
