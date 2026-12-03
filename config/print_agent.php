<?php

return [
    /*
    |--------------------------------------------------------------------------
    | DS Printer — Protocolo UniversalJob v3 (print://job?data=...)
    |--------------------------------------------------------------------------
    | Igual que en FADI: no requiere agente HTTP local ni clave AES.
    | Los trabajos se serializan en JSON v3, se comprimen con gzip nivel 9
    | y se lanzan directamente al protocolo nativo print://job?data=...
    */
    'protocol_version' => 3,
    'format'           => 'escpos-gzip-base64url',
    'uri_scheme'       => 'print://job?data=',
    'max_uri_length'   => 24000,

    // Perfil y papel predeterminados si el tenant no ha configurado uno específico
    'printer_default'  => env('DS_PRINTER_DEFAULT', 'MiSocio'),
    'paper_default'    => env('DS_PRINTER_PAPER', '80mm'),

    // Enlaces oficiales de descarga de DS Printer
    'download_windows' => env('DS_PRINTER_DOWNLOAD_WINDOWS', 'https://dieguitosoft.com/windows/ds-printer'),
    'download_android' => env('DS_PRINTER_DOWNLOAD_ANDROID', 'https://dieguitosoft.com/dsprinter'),

    // Defaults por módulo (el TenantConfig de cada tienda tiene prioridad)
    'modules' => [
        'ventas' => [
            'printer'        => null,
            'paper'          => '80mm',
            'logo'           => true,
            'qr'             => true,
            'qr_url'         => '',
            'footer_enabled' => true,
            'auto_print'     => false,
        ],
        'compras' => [
            'printer'        => null,
            'paper'          => '80mm',
            'logo'           => true,
            'qr'             => false,
            'qr_url'         => '',
            'footer_enabled' => true,
            'auto_print'     => false,
        ],
        'prestamos' => [
            'printer'        => null,
            'paper'          => '80mm',
            'logo'           => true,
            'qr'             => false,
            'qr_url'         => '',
            'footer_enabled' => true,
            'auto_print'     => false,
        ],
        'inventarios' => [
            'printer'        => null,
            'paper'          => '80mm',
            'logo'           => false,
            'qr'             => false,
            'qr_url'         => '',
            'footer_enabled' => true,
            'auto_print'     => false,
        ],
    ],

    // Claves heredadas (solo referencia de compatibilidad)
    'secret_key' => env('PRINT_AGENT_SECRET_KEY', ''),
    'base_url'   => env('PRINT_AGENT_URL', 'http://localhost:9876'),
    'timeout'    => env('PRINT_AGENT_TIMEOUT', 5),
];
