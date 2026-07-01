<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Conexión por defecto (para pruebas rápidas de un solo equipo)
    |--------------------------------------------------------------------------
    | En multi-sucursal la fuente real de equipos es la tabla `devices`.
    | Estos valores sólo se usan por el comando `zkteco:ping` para una prueba
    | rápida sin sembrar nada en la base de datos.
    */
    'default' => [
        'ip'   => env('ZKTECO_IP', '192.168.1.201'),
        'port' => (int) env('ZKTECO_PORT', 4370),
    ],

    /*
    |--------------------------------------------------------------------------
    | Parámetros de sincronización
    |--------------------------------------------------------------------------
    */
    'sync' => [
        // Tiempo máximo (segundos) de espera de socket por equipo.
        'timeout' => (int) env('ZKTECO_TIMEOUT', 20),

        // Si es true, después de descargar y guardar los marcajes se borran
        // del equipo. NO recomendado: mantenerlo en false hace la sincronización
        // idempotente (volver a leer no duplica gracias al índice único).
        'clear_device_after_sync' => (bool) env('ZKTECO_CLEAR_AFTER_SYNC', false),

        // Reintentos de conexión por equipo antes de marcar el sitio como fallido.
        'connect_retries' => (int) env('ZKTECO_CONNECT_RETRIES', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mapa de tipos de marcaje (campo `type` del dispositivo)
    |--------------------------------------------------------------------------
    | El K40 entrega un código de estado. 255 = sin estado definido.
    | Esta tabla es sólo de referencia para tus reportes.
    */
    'punch_types' => [
        0   => 'check_in',
        1   => 'check_out',
        2   => 'break_out',
        3   => 'break_in',
        4   => 'overtime_in',
        5   => 'overtime_out',
        255 => 'undefined',
    ],
];
