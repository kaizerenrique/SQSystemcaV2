<?php

/*
|--------------------------------------------------------------------------
| Retención de reportes
|--------------------------------------------------------------------------
|
| Controla el comando app:limpiar-reportes-vencidos. Los valores se leen
| aquí y no con env() directamente para que sigan funcionando cuando la
| configuración está cacheada (php artisan config:cache).
|
*/

return [

    'retencion' => [

        // Permite desactivar la limpieza sin tocar el planificador.
        'activa' => filter_var(env('REPORTES_RETENCION_ACTIVA', true), FILTER_VALIDATE_BOOLEAN),

        // Antigüedad mínima antes de eliminar un reporte.
        'meses' => (int) env('REPORTES_RETENCION_MESES', 3),

        // Piso opcional (Y-m-d). Ningún reporte creado antes de esta fecha
        // se elimina, aunque supere la antigüedad configurada. Sirve para
        // desplegar el sistema sin borrar el histórico ya existente.
        'desde' => env('REPORTES_RETENCION_DESDE'),

    ],

];
