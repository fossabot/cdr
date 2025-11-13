<?php
// Configuración para procesamiento de archivos DLR

return [
    'dlr' => [
        // Directorios para archivos DLR
        'source_directory' => '/usr/local/DATA/DLR',
        'processed_directory' => '/usr/local/DATA/DLR/processed',
        'error_directory' => '/usr/local/DATA/DLR/error',

        // Configuración de patrones de archivos
        'file_pattern' => '/^dlr(-updates?)?(-[a-f0-9]{8})?-\d{12}\.csv$/',
        'file_date_pattern' => '/dlr(?:-updates?)?(?:-[a-f0-9]{8})?-(\d{12})/',

        // Configuración de procesamiento
        'batch_size' => 500,                    // Registros por lote
        'schema' => 'public',                   // Esquema de la base de datos
        'table' => 'dlr_results',               // Tabla principal
        'metadata_table' => 'dlr_files_metadata', // Tabla de metadatos

        // Configuración de escaneo de directorios
        'scan_date_subdirectories' => false,   // No usar subdirectorios de fecha
        'scan_all_subdirs' => false,           // No escanear todos los subdirectorios
        'directory_suffix' => '',              // Sin sufijo de directorio
    ],

    // Configuración de logging específica para DLR
    'logging' => [
        'services' => [
            'dlr' => [
                'channel' => 'dlr',
                'filename' => 'dlr_processor',
                'log_level' => 'DEBUG',
                'zabbix' => [
                    'enabled' => true,
                    'log_level' => 'INFO',
                    'log_path' => realpath('data/') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR
                ],
                'slack' => [
                    'enabled' => false
                ]
            ]
        ]
    ]
];