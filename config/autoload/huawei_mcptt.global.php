<?php
// En config/autoload/mcptt.global.php

return [
    'mcptt' => [
        'source_directory' => '/home/DATA-CDR/file/CDR_eAPP',
        'processed_directory' => '/home/DATA-CDR/file/CDR_eAPP/processed',
        'error_directory' => '/home/DATA-CDR/file/CDR_eAPP/error',
        'temp_directory' => '/home/DATA-CDR/temp/mcptt',

        // Configuración para DirectoryScannerTrait
        'file_pattern' => '/^CDR_0_.*\.csv$/',
        'file_date_pattern' => null, // La fecha está en el directorio, no en el archivo
        'directory_pattern' => '/^(\d{8})_CDR_eAPP$/',
        'directory_suffix' => '_CDR_eAPP',
        'scan_date_subdirectories' => true, // Escanear subdirectorios de fecha
        'scan_all_subdirs' => true, // Escanear todos los subdirectorios que coincidan con el patrón
        'archive_pattern' => '/^CDR_0_.*\.csv\.7z$/', // Para extracción de archivos comprimidos

        // Configuración para procesamiento
        'batch_size' => 1000,
        'schema' => 'mcptt_cdr',
        'table' => 'mcptt_calls',
        'metadata_table' => 'mcptt_files_metadata',
        'date_format' => 'Y-m-d H:i:s',

        // Mapeo de campos del CSV a columnas en la base de datos (utilizando nombres originales)
        'field_map' => [
            'SESSIONID' => 'sessionid',
            'STARTTIME' => 'starttime',
            'ENDTIME' => 'endtime',
            'CALLER' => 'caller',
            'CALLEE' => 'callee',
            'SVCTYPE' => 'svctype',
            'RESULT' => 'result',
            'CAUSE' => 'cause',
            'CALLINGMSISDN' => 'callingmsisdn',
            'CALLEDMSISDN' => 'calledmsisdn',
            'CALLER_CELLID' => 'caller_cellid',
            'CALLEE_CELLID' => 'callee_cellid',
            'SUBTYPE' => 'subtype',
            'CALLERROAM' => 'callerroam',
            'CALLEEROAM' => 'calleeroam',
            'JOINTYPE' => 'jointype',
            'ENCRYPTTYPE' => 'encrypttype'
        ],

        // Campos obligatorios (NOT NULL) en la base de datos
        'required_fields' => [
            'sessionid',
            'svctype',
            'caller',
            'starttime',
            'endtime'
        ]
    ],

    // Configuración del núcleo para la extracción de archivos
    'core' => [
        'archive_extractor' => [
            'temp_directory' => '/home/DATA-CDR/temp',
            'binary_path' => '/usr/bin/7z'
        ]
    ],

    // Configuración del logger para el servicio MCPtt
    'logging' => [
        'services' => [
            'cdr_mcptt' => [
                'channel' => 'mcptt',
                'filename' => 'mcptt_processor',
                'log_level' => 'DEBUG',
                'zabbix' => [
                    'enabled' => true,
                    'log_level' => 'INFO',
                    'log_path' => realpath('data/') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR
                ],
                'slack' => [
                    'enabled' => false
                ]
            ],
            'cdr_core' => [
                'channel' => 'core',
                'filename' => 'core_services',
                'log_level' => 'DEBUG',
                'zabbix' => [
                    'enabled' => true,
                    'log_level' => 'INFO'
                ],
                'slack' => [
                    'enabled' => false
                ]
            ]
        ]
    ]
];