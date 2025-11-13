<?php
return [
    'logging' => [
        // Configuración global
        'path' =>  realpath('data/') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR ,
        'max_files' => 30,
        'add_context' => true,
        'date_format' => 'Y-m-d H:i:s',
        'level' => \Monolog\Logger::DEBUG,

        // Configuraciones específicas por servicio
        'services' => [
            'cdr' => [
                'channel' => 'cdr_process',
                'filename' => 'cdr_process',
                'log_level' => 'DEBUG',
                'zabbix' => [
                    'enabled' => true,
                    'log_level' => 'INFO',
                    'log_path' =>  realpath('data/') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR
                ],
                'slack' => [
                    'enabled' => false,
                    'webhook_url' => 'https://hooks.slack.com/services/xxx/yyy/zzz',
                    'channel' => '#stickers-alerts',
                    'username' => 'StickersBot',
                    'log_level' => 'ERROR',
                    'use_attachment' => true,
                    'include_context' => true,
                    'icon_emoji' => ':label:'
                ],
            ],
        ]
    ]
];
/**
// Ejemplo de creación del servicio de logging para tracking
$trackingConfig = $config['logging']['services']['tracking'] ?? [];
$logService = new MonologLogService(
array_merge($config['logging'], $trackingConfig),
'tracking_import'
);

// Ejemplo para payments
$paymentsConfig = $config['logging']['services']['payments'] ?? [];
$paymentLogService = new MonologLogService(
array_merge($config['logging'], $paymentsConfig),
'payments'
);
 **/
