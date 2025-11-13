<?php
// Configuración para smsc.global.php

return [
    'smsc' => [
        // Directorios para archivos
        'source_directory' => '/usr/local/DATA/SMSC',
        'processed_directory' => '/usr/local/DATA/SMSC/processed',
        'error_directory' => '/usr/local/DATA/SMSC/error',

        // Configuración de patrones de archivos
        'file_pattern' => '/^cdr_smsc_\d{12}\.csv$/',
        'file_date_pattern' => '/cdr_smsc_(\d{8})\d{4}/',

        // Otras opciones de configuración
        'batch_size' => 500,
        'schema' => 'public',
        'table' => 'cdr_smsc',
        'metadata_table' => 'smsc_files_metadata',

        // No usamos subdirectorios con fechas
        'scan_date_subdirectories' => false,
        'scan_all_subdirs' => false,
        'directory_suffix' => '',
    ],

    // Configuración de logging
    'logging' => [
        'services' => [
            'smsc' => [
                'channel' => 'smsc',
                'filename' => 'smsc_processor',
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