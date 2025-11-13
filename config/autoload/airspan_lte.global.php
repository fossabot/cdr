<?php
// Configuración completa actualizada para config/autoload/airspan_lte.global.php

return [
    'airspan_lte' => [
        // Configuración general
        'source_directory' => '/home/DATA-CDR/file/KPI_Airspan/Stats',
        'processed_directory' => '/home/DATA-CDR/file/KPI_Airspan/processed',
        'error_directory' => '/home/DATA-CDR/file/KPI_Airspan/error',
        'temp_directory' => '/home/DATA-CDR/file/temp/airspan',

        // Configuración general para procesamiento
        'schema' => 'airspan_lte',
        'metadata_table' => 'metadata_files',
        'file_pattern' => '/^VS-NETSPAN_Stats_\d{8}_\d{4}_\d{4}\.zip$/',
        'directory_pattern' => '/^(\d{8})_kpi_airspan$/',
        'directory_suffix' => '_kpi_airspan',
        'scan_date_subdirectories' => true,
        'scan_all_subdirs' => true,

        // Configuración ampliada para extracción recursiva de ZIP
        'zip_settings' => [
            'max_depth' => 5,
            'csv_patterns' => [
                'vLteRbStatsCsv_',
                'vLteRbPerQciStatsCsv_',
            ]
        ],

        // Configuración COMPLETA para RB Stats con todos los campos
        'rb_stats' => [
            'file_pattern' => '/^vLteRbStatsCsv_\d{8}_\d{4}_\d{4}\.csv$/',
            'schema' => 'airspan_lte',
            'table' => 'rb_stats',
            'metadata_table' => 'metadata_files',
            'batch_size' => 1000,
            'date_format' => 'Y-m-d H:i:s',
            // Mapeo completo de TODOS los 49 campos del CSV
            'field_map' => [
                // Campos básicos
                'BSName' => 'bsname',
                'SoftwareVersion' => 'softwareversion',
                'CellNumber' => 'cellnumber',
                'DateAndTimeStart' => 'dateandtimestart',
                'DateAndTimeEnd' => 'dateandtimeend',
                'GranularityPeriod' => 'granularityperiod',

                // Campos DRB PDCP
                'DrbPdcpSduBitrateDlAvgSum' => 'drbpdcpsdubiteratedlavgsum',
                'DrbPdcpSduBitrateUlAvgSum' => 'drbpdcpsdubitrateulfavgsum',
                'DrbPdcpSduBitrateDlMax' => 'drbpdcpsdubiteratedlmax',
                'DrbPdcpSduBitrateUlMax' => 'drbpdcpsdubitrateulmax',
                'DrbPdcpSduBitrateDlMin' => 'drbpdcpsdubiteratedlmin',

                // Campos SRB PDCP
                'SrbPdcpSduBitrateDlAvg' => 'srbpdcpsdubiteratedlavg',
                'SrbPdcpSduBitrateUlAvg' => 'srbpdcpsdubitrateuljavg',

                // Campos UE activos
                'DrbUeActiveDlSum' => 'drbueactivedlsum',
                'DrbUeActiveUlSum' => 'drbueactiveulsum',

                // Campos PDU Delay/Drop Rate
                'DrbPdcpSduDelayDlSum' => 'drbpdcpsdudeldlsum',
                'DrbPdcpSduDropRateDlSum' => 'drbpdcpsdudroprtdlsum',
                'DrbPdcpSduAirLossRateDlSum' => 'drbpdcpsduairlossrtdlsum',
                'DrbPdcpSduLossRateUlSum' => 'drbpdcpsdulossrtulsum',

                // Campos DRB DL
                'DrbDLThCapacitySum' => 'drbdlthcapacitysum',
                'DrbDLThCapacityAvg' => 'drbdlthcapacityavg',
                'DrbMaxDLThCapacity' => 'drbmaxdlthcapacity',
                'DrbDlNumOfSec' => 'drbdlnumofsec',

                // Campos DRB UL
                'DrbULThCapacitySum' => 'drbulthcapacitysum',
                'DrbULThCapacityAvg' => 'drbulthcapacityavg',
                'DrbMaxULThCapacity' => 'drbmaxulthcapacity',
                'DrbUlNumOfSec' => 'drbulnumofsec',

                // Campos DRB UE Capacidad
                'DrbDlUeThCapacitySum' => 'drbdluethcapacitysum',
                'DrbMaxDlUeThCapacity' => 'drbmaxdluethcapacity',
                'DrbDlUeThCapacityAvg' => 'drbdluethcapacityavg',
                'DrbUlUeThCapacitySum' => 'drbuluethcapacitysum',
                'DrbMaxUlUeThCapacity' => 'drbmaxuluethcapacity',
                'DrbUlUeThCapacityAvg' => 'drbuluethcapacityavg',

                // Campos UE Scheduling
                'UeSchedDlNum' => 'uescheddlnum',
                'UeSchedUlNum' => 'ueschedulnum',
                'UeSchedDlTti' => 'uescheddltti',
                'UeSchedUlTti' => 'ueschedultti',
                'UeSchedDlAvg' => 'uescheddlavg',
                'UeSchedUlAvg' => 'ueschedulavg',

                // Campos GTPU
                'RxGtpuBytes' => 'rxgtpubytes',
                'TxGtpuBytes' => 'txgtpubytes',

                // Campos RB UE Throughput
                'RbUeThroughputDlMaxTraffic' => 'rbuethroughputdlmaxtraffic',
                'RbUeThroughputDlMinTraffic' => 'rbuethroughputdlmintraffic',
                'RbUeThroughputDlMeanTraffic' => 'rbuethroughputdlmeantraffic',

                // Campos DL/UL RLC
                'DlRlcBytesTxTotal' => 'dlrlcbytestxtotal',
                'DlRlcBytesReTxTotal' => 'dlrlcbytesretxtotal',
                'DlRlcThroughputTotal' => 'dlrlcthroughputtotal',
                'UlRlcBytesRxTotal' => 'ulrlcbytesrxtotal',
                'UlRlcThroughputTotal' => 'ulrlcthroughputtotal'
            ]
        ],

        // Configuración COMPLETA para RB Per QCI Stats con todos los campos
        'rb_per_qci_stats' => [
            'file_pattern' => '/^vLteRbPerQciStatsCsv_\d{8}_\d{4}_\d{4}\.csv$/',
            'schema' => 'airspan_lte',
            'table' => 'rb_per_qci_stats',
            'metadata_table' => 'metadata_files',
            'batch_size' => 1000,
            'date_format' => 'Y-m-d H:i:s',
            // Mapeo completo de TODOS los 97 campos del CSV
            'field_map' => [
                // Campos básicos
                'BSName' => 'bsname',
                'SoftwareVersion' => 'softwareversion',
                'CellNumber' => 'cellnumber',
                'QciIndex' => 'qciindex',
                'DateAndTimeStart' => 'dateandtimestart',
                'DateAndTimeEnd' => 'dateandtimeend',
                'GranularityPeriod' => 'granularityperiod',

                // Campos PDCP
                'PdcpSduBitrateDlAvg' => 'pdcpsdubiteratedlavg',
                'PdcpSduBitrateUlAvg' => 'pdcpsdubitrateuljavg',
                'PdcpSduDelayDl' => 'pdcpsdudelaydl',
                'PdcpSduDropRateDl' => 'pdcpsdudropratedl',
                'PdcpSduAirLossRateDl' => 'pdcpsduairlossratedl',
                'PdcpSduLossRateUl' => 'pdcpsdulossrateul',

                // Campos UE
                'UeActiveDl' => 'ueactivedl',
                'UeActiveUl' => 'ueactiveul',

                // Campos IP Throughput
                'IpThroughputDl' => 'ipthroughputdl',
                'IpThroughputUl' => 'ipthroughputul',

                // Campos PDCP Traffic
                'PdcpTrafficDlKbps' => 'pdcptrafficdlkbps',
                'PdcpTrafficUlKbps' => 'pdcptrafficulkbps',
                'PdcpTrafficDlBytes' => 'pdcptrafficdlbytes',
                'PdcpTrafficUlBytes' => 'pdcptrafficulbytes',

                // Campos IP Latency
                'RbDlIpLatency' => 'rbdliplatency',
                'IpLateTimeDl' => 'iplatetimedl',
                'IpLateSamplesDl' => 'iplatesamplesdl',

                // Campos ROHC
                'RohcOnDrbQci' => 'rohcondrbqci',
                'RohcOffDrbQci' => 'rohcoffdrbqci',

                // Campos Handover TDD
                'HoInterEnbOutPrepAttToMacroTdd' => 'hointerenobutpreptomacrotdd',
                'HoInterEnbOutPrepAttToSmcTdd' => 'hointerenobutpreptosmctdd',
                'HoInterEnbOutSuccToMacroTdd' => 'hointerenobutsucctomacrotdd',
                'HoInterEnbOutSuccToSmcTdd' => 'hointerenobutsucctosmctdd',
                'HoInterEnbInAttFromMacroTdd' => 'hointereenbinatfrommacrotdd',
                'HoInterEnbInAttFromSmcTdd' => 'hointereenbinatfromsmctdd',
                'HoInterEnbInSuccFromMacroTdd' => 'hointereenbiinsuccfrommacrotdd',
                'HoInterEnbInSuccFromSmcTdd' => 'hointereenbiinsuccfromsmctdd',

                // Campos Handover FDD
                'HoInterEnbOutPrepAttToMacroFdd' => 'hointerenobutpreptomacrofdd',
                'HoInterEnbOutPrepAttToSmcFdd' => 'hointerenobutpreptosmcfdd',
                'HoInterEnbOutSuccToMacroFdd' => 'hointerenobutsucctomacrofdd',
                'HoInterEnbOutSuccToSmcFdd' => 'hointerenobutsucctosmcfdd',
                'HoInterEnbInAttFromMacroFdd' => 'hointereenbinatfrommacrofdd',
                'HoInterEnbInAttFromSmcFdd' => 'hointereenbinatfromsmcfdd',
                'HoInterEnbInSuccFromMacroFdd' => 'hointereenbiinsuccfrommacrofdd',
                'HoInterEnbInSuccFromSmcFdd' => 'hointereenbiinsuccfromsmcfdd',

                // Campos Handover Inter-RAT Att
                'HoInterRatOutAttDesRadReason' => 'hointerratoutattdesradreason',
                'HoInterRatOutAttReduceLoadInSvgCell' => 'hointerratoutattreduceloadinsvgcell',
                'HoInterRatOutAttResOptimisation' => 'hointerratoutattresoptimisation',
                'HoInterRatOutAttTimeCritical' => 'hointerratoutatttimecritical',
                'HoInterRatOutAttUnspecified' => 'hointerratoutattunspecified',
                'HoInterRatOutAttUnknown' => 'hointerratoutattunknown',
                'HoInterRatOutAttSum' => 'hointerratoutattsum',

                // Campos Handover Inter-RAT Succ
                'HoInterRatOutSuccDesRadReason' => 'hointerratoutsuccdesradreason',
                'HoInterRatOutSuccReduceLoadInSvgCell' => 'hointerratoutsuccreduceloadinsvgcell',
                'HoInterRatOutSuccResOptimisation' => 'hointerratoutsuccresoptimisation',
                'HoInterRatOutSuccTimeCritical' => 'hointerratoutsucctimecritical',
                'HoInterRatOutSuccUnspecified' => 'hointerratoutsuccunspecified',
                'HoInterRatOutSuccUnknown' => 'hointerratoutsuccunknown',
                'HoInterRatOutSuccSum' => 'hointerratoutsuccsum',

                // Campos IP Throughput Metrics
                'IpThroughputDlNumOfKBits' => 'ipthroughputdlnumofkbits',
                'IpThroughputUlNumOfKBits' => 'ipthroughputulnumofkbits',
                'IpThroughputDlTimeDuration' => 'ipthroughputdltimeduration',
                'IpThroughputUlTimeDuration' => 'ipthroughputultimeduration',

                // Campos PDCP SDU Metrics
                'PdcpSduDlKBits' => 'pdcpsdudlkbits',
                'PdcpSduDlDuration' => 'pdcpsdudlduration',
                'PdcpSduUlKBits' => 'pdcpsdulkbits',
                'PdcpSduUlDuration' => 'pdcpsdulduration',

                // Campos Handover ECGI Macro
                'HoIntraFreqEcgiOutAttToMacro' => 'hointrafreqecgioutattomacro',
                'HoInterFreqEcgiOutAttToMacro' => 'hointerfreqecgioutattomacro',
                'HoIntraFreqEcgiOutSuccToMacro' => 'hointrafreqecgioutsuccessomacro',
                'HoInterFreqEcgiOutSuccToMacro' => 'hointerfreqecgioutsuccessomacro',

                // Campos Handover ECGI HeNB
                'HoIntraFreqEcgiOutAttToHeNB' => 'hointrafreqecgioutatttohenb',
                'HoInterFreqEcgiOutAttToHeNB' => 'hointerfreqecgioutattohenb',
                'HoIntraFreqEcgiOutSuccToHeNB' => 'hointrafreqecgioutsucctohenb',
                'HoInterFreqEcgiOutSuccToHeNB' => 'hointerfreqecgioutsucctohenb',

                // Campos Handover ECGI Failed
                'HoIntraFreqEcgiOutFailedToMacro' => 'hointrafreqecgioutfailedtomacro',
                'HoIntraFreqEcgiOutFailedToHeNB' => 'hointrafreqecgioutfailedtohenb',
                'HoInterFreqEcgiOutFailedToMacro' => 'hointerfreqecgioutfailedtomacro',
                'HoInterFreqEcgiOutFailedToHeNB' => 'hointerfreqecgioutfailedtohenb',

                // Campos DL/UL RLC por QCI
                'DlRlcBytesTxPerQci' => 'dlrlcbytestxperqci',
                'DlRlcBytesReTxPerQci' => 'dlrlcbytesretxperqci',
                'DlRlcThroughputPerQci' => 'dlrlcthroughputperqci',
                'UlRlcBytesRxPerQci' => 'ulrlcbytesrxperqci',
                'UlRlcThroughputPerQci' => 'ulrlcthroughputperqci',

                // Campos PDCP SDU Loss
                'PdcpSduAirLossDl' => 'pdcpsduairlossdl',
                'PdcpSduLossUl' => 'pdcpsdulossul',
                'PdcpSduAirTotalDl' => 'pdcpsduairtotaldl',
                'PdcpSduTotalUl' => 'pdcpsdutotalul',

                // Campos Handover String
                'HoInterEnbIntraFreqAttempts' => 'hointerenbintrafreqattempts',
                'HoIntraEnbIntraFreqAttempts' => 'hointraenbintrafreqattempts',
                'HoInterEnbInterFreqAttemptsGap' => 'hointerenbinterfreqattemptsgap',
                'HoIntraEnbInterFreqAttemptsGap' => 'hointraenbinterfreqattemptsgap',
                'HoInterEnbInterFreqAttemptsNoGap' => 'hointerenbinterfreqattempnogap',
                'HoIntraEnbInterFreqAttemptsNoGap' => 'hointraenbinterfreqattempnogap',
                'HoInterEnbIntraFreqSuccess' => 'hointerenbintrafreqsuccess',
                'HoIntraEnbIntraFreqSuccess' => 'hointraenbintrafreqsuccess',
                'HoInterEnbInterFreqSuccessGap' => 'hointerenbinterfreqsuccessgap',
                'HoIntraEnbInterFreqSuccessGap' => 'hointraenbinterfreqsuccessgap',
                'HoInterEnbInterFreqSuccessNoGap' => 'hointerenbinterfreqsuccessnogap',
                'HoIntraEnbInterFreqSuccessNoGap' => 'hointraenbinterfreqsuccessnogap'
            ]
        ]
    ],

    // Resto de la configuración igual que antes
    'core' => [
        'archive_extractor' => [
            'temp_directory' => '/home/DATA-CDR/file/temp',
            'binary_path' => '/usr/bin/7z'
        ]
    ],

    'logging' => [
        'services' => [
            'airspan_lte' => [
                'channel' => 'airspan',
                'filename' => 'airspan_processor',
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