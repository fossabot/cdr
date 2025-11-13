<?php
// En config/autoload/huawei_lte.global.php

return [
    'huawei_lte' => [
        // Configuración general (directamente accesible)
        'source_directory' => '/home/DATA-CDR/file/KPI_Huawei',
        'processed_directory' => '/home/DATA-CDR/file/KPI_Huawei/processed',
        'error_directory' => '/home/DATA-CDR/file/KPI_Huawei/error',
        'temp_directory' => '/home/DATA-CDR/file/temp/lte',

        // Configuración general
        'schema' => 'huawei_lte',
        'metadata_table' => 'lte_files_metadata',
        'file_pattern' => '/^Chinalco_(ApnQoS|PrbUsed|Throughput)\.csv$/',
        'directory_pattern' => '/^(\d{8})_kpi_huawei$/',
        'directory_suffix' => '_kpi_huawei',
        'scan_date_subdirectories' => true,
        'scan_all_subdirs' => true,

        // Configuración para DirectoryScannerTrait
        'file_date_pattern' => null, // La fecha está en el directorio, no en el archivo

        // Configuración específica para ApnQoS
        'apn_qos' => [
            'file_pattern' => '/^Chinalco_ApnQoS\.csv$/',
            'schema' => 'huawei_lte',
            'table' => 'apn_traffic_data',
            'metadata_table' => 'lte_files_metadata',
            'batch_size' => 1000,
            'date_format' => 'Y-m-d H:i:s',
            // Mapeo de encabezados CSV a columnas en la tabla
            'field_map' => [
                'Start Time' => 'start_time',
                'Period (min)' => 'period_minutes',
                'NE Name' => 'ne_name',
                'APN' => 'apn_name',
                'S+PGW outgoing downlink user traffic in KB (APN) (kB)' => 'downlink_traffic_kb',
                'S+PGW outgoing uplink user traffic in KB (APN) (kB)' => 'uplink_traffic_kb'
            ]
        ],

        // Configuración actualizada para PRB (con campos adicionales)

        'prb_used' => [
            'file_pattern' => '/^Chinalco_PrbUsed\.csv$/',
            'schema' => 'huawei_lte',
            'table' => 'prb_usage_data',
            'metadata_table' => 'lte_files_metadata',
            'batch_size' => 1000,
            'date_format' => 'Y-m-d H:i:s',
            'field_map' => [
                'Start Time' => 'start_time',
                'Period (min)' => 'period_minutes',
                'NE Name' => 'ne_name',
                'Cell' => 'cell_id',  // Mantenemos el nombre pero lo procesaremos especialmente

                // Campos de PRB
                'L.ChMeas.PRB.DL.DrbUsed.Avg (None)' => 'prb_dl_used_avg',
                'L.ChMeas.PRB.UL.DrbUsed.Avg (None)' => 'prb_ul_used_avg',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI1 (None)' => 'prb_dl_used_avg_qci1',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI2 (None)' => 'prb_dl_used_avg_qci2',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI3 (None)' => 'prb_dl_used_avg_qci3',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI4 (None)' => 'prb_dl_used_avg_qci4',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI5 (None)' => 'prb_dl_used_avg_qci5',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI6 (None)' => 'prb_dl_used_avg_qci6',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI65 (None)' => 'prb_dl_used_avg_qci65',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI66 (None)' => 'prb_dl_used_avg_qci66',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI69 (None)' => 'prb_dl_used_avg_qci69',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI7 (None)' => 'prb_dl_used_avg_qci7',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI70 (None)' => 'prb_dl_used_avg_qci70',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI8 (None)' => 'prb_dl_used_avg_qci8',
                'L.ChMeas.PRB.DL.DrbUsed.Avg.QCI9 (None)' => 'prb_dl_used_avg_qci9',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI1 (None)' => 'prb_ul_used_avg_qci1',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI2 (None)' => 'prb_ul_used_avg_qci2',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI3 (None)' => 'prb_ul_used_avg_qci3',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI4 (None)' => 'prb_ul_used_avg_qci4',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI5 (None)' => 'prb_ul_used_avg_qci5',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI6 (None)' => 'prb_ul_used_avg_qci6',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI65 (None)' => 'prb_ul_used_avg_qci65',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI66 (None)' => 'prb_ul_used_avg_qci66',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI69 (None)' => 'prb_ul_used_avg_qci69',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI7 (None)' => 'prb_ul_used_avg_qci7',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI70 (None)' => 'prb_ul_used_avg_qci70',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI8 (None)' => 'prb_ul_used_avg_qci8',
                'L.ChMeas.PRB.UL.DrbUsed.Avg.QCI9 (None)' => 'prb_ul_used_avg_qci9'
            ]
        ],
        // Configuración actualizada para Throughput (con los nuevos nombres de campos)
        'throughput' => [
            'file_pattern' => '/^Chinalco_Throughput\.csv$/',
            'schema' => 'huawei_lte',
            'table' => 'throughput_data',
            'metadata_table' => 'lte_files_metadata',
            'batch_size' => 1000,
            'date_format' => 'Y-m-d H:i:s',
            'field_map' => [
                // Mapeo con nuevos nombres según fix.md
                'Start Time' => 'starttime',           // Cambiado
                'Period (min)' => 'per',               // Cambiado
                'NE Name' => 'enb',                    // Cambiado
                'Cell' => 'enb_fn_name',               // Mantenemos el nombre pero lo procesaremos especialmente

                // Throughput campos renombrados
                'L.Thrp.bits.DL (bit)' => 'thrp_dl',            // Cambiado
                'L.Thrp.bits.UL (bit)' => 'thrp_ul',            // Cambiado

                // QCI DL campos renombrados
                'L.Thrp.bits.DL.QCI.1 (bit)' => 'thrp_dl_qci1',  // Cambiado
                'L.Thrp.bits.DL.QCI.2 (bit)' => 'thrp_dl_qci2',  // Cambiado
                'L.Thrp.bits.DL.QCI.3 (bit)' => 'thrp_dl_qci3',  // Cambiado
                'L.Thrp.bits.DL.QCI.4 (bit)' => 'thrp_dl_qci4',  // Cambiado
                'L.Thrp.bits.DL.QCI.5 (bit)' => 'thrp_dl_qci5',  // Cambiado
                'L.Thrp.bits.DL.QCI.6 (bit)' => 'thrp_dl_qci6',  // Cambiado
                'L.Thrp.bits.DL.QCI.65 (bit)' => 'thrp_dl_qci65', // Cambiado
                'L.Thrp.bits.DL.QCI.66 (bit)' => 'thrp_dl_qci66', // Cambiado
                'L.Thrp.bits.DL.QCI.69 (bit)' => 'thrp_dl_qci69', // Nuevo campo
                'L.Thrp.bits.DL.QCI.7 (bit)' => 'thrp_dl_qci7',  // Cambiado
                'L.Thrp.bits.DL.QCI.70 (bit)' => 'thrp_dl_qci70', // Nuevo campo
                'L.Thrp.bits.DL.QCI.8 (bit)' => 'thrp_dl_qci8',  // Cambiado
                'L.Thrp.bits.DL.QCI.9 (bit)' => 'thrp_dl_qci9',  // Cambiado

                // QCI UL campos - mayoría nuevos
                'L.Thrp.bits.UL.QCI.1 (bit)' => 'thrp_ul_qci1',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.2 (bit)' => 'thrp_ul_qci2',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.3 (bit)' => 'thrp_ul_qci3',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.4 (bit)' => 'thrp_ul_qci4',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.5 (bit)' => 'thrp_ul_qci5',  // Cambiado
                'L.Thrp.bits.UL.QCI.6 (bit)' => 'thrp_ul_qci6',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.65 (bit)' => 'thrp_ul_qci65', // Nuevo campo
                'L.Thrp.bits.UL.QCI.66 (bit)' => 'thrp_ul_qci66', // Nuevo campo
                'L.Thrp.bits.UL.QCI.69 (bit)' => 'thrp_ul_qci69', // Nuevo campo
                'L.Thrp.bits.UL.QCI.7 (bit)' => 'thrp_ul_qci7',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.70 (bit)' => 'thrp_ul_qci70', // Nuevo campo
                'L.Thrp.bits.UL.QCI.8 (bit)' => 'thrp_ul_qci8',  // Nuevo campo
                'L.Thrp.bits.UL.QCI.9 (bit)' => 'thrp_ul_qci9'   // Nuevo campo
            ]
        ]
    ],

    // Configuración del núcleo para el procesamiento de archivos
    'core' => [
        'archive_extractor' => [
            'temp_directory' => '/home/DATA-CDR/file/temp',
            'binary_path' => '/usr/bin/7z'
        ]
    ],

    // Configuración del logger para el servicio LTE
    'logging' => [
        'services' => [
            'huawei_lte' => [
                'channel' => 'lte',
                'filename' => 'lte_processor',
                'log_level' => 'DEBUG', // Aumentar nivel para debug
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