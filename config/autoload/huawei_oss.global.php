<?php
// En config/autoload/huawei_oss.global.php

return [
    'huawei_oss' => [
        'source_directory' => '/home/DATA-CDR/file/OSS_Huawei',
        'processed_directory' => '/home/DATA-CDR/file/OSS_Huawei/processed',
        'error_directory' => '/home/DATA-CDR/file/OSS_Huawei/error',

        // Configuración para DirectoryScannerTrait
        'file_pattern' => '/^\d{8}_OSS_Huawei\.csv$/',
        'file_date_pattern' => '/^(\d{8})_OSS_Huawei\.csv$/',
        'directory_pattern' => '/^\d{8}_OSS_Huawei$/',  // Añadir patrón para directorios
        'directory_suffix' => '_OSS_Huawei',           // Sufijo para directorios
        'scan_date_subdirectories' => true,            // Activar escaneo de subdirectorios
        'scan_all_subdirs' => true,                    // Escanear todos los subdirectorios

        // Configuración para procesamiento
        'batch_size' => 500,
        'schema' => 'huawei_oss',
        'table' => 'alerts',
        'metadata_table' => 'metadata_files',
        'date_format' => 'Y-m-d H:i:s',
    ],

    // Configuración del logger para el servicio OSS
    'logging' => [
        'services' => [
            'cdr_oss' => [
                'channel' => 'oss_huawei',
                'filename' => 'oss_huawei_processor',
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