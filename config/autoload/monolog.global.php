<?php

// config/autoload/monolog.local.php

return [
    'monolog' => [
        'channels' => ['cdr_processor', 'zabbix_metrics'],
        'handlers' => [
            'main' => [
                'type' => 'rotating_file',
                'path' => 'data/logs/cdr_processor.log',
                'level' => \Monolog\Level::Debug,
                'channels' => ['cdr_processor'],
                'max_files' => 10,
            ],
            'zabbix' => [
                'type' => 'rotating_file',
                'path' => 'data/logs/zabbix_metrics.log',
                'level' => \Monolog\Level::Info,
                'channels' => ['zabbix_metrics'],
                'formatter' => [
                    'type' => 'json'
                ],
                'max_files' => 7,
            ],
            'error' => [
                'type' => 'fingers_crossed',
                'action_level' => \Monolog\Level::Error,
                'handler' => 'grouped',
            ],
            'grouped' => [
                'type' => 'group',
                'members' => ['streamed', 'deduplicated'],
            ],
            'streamed' => [
                'type' => 'stream',
                'path' => 'data/logs/cdr_processor_error.log',
                'level' => \Monolog\Level::Debug,
            ],
            'deduplicated' => [
                'type' => 'deduplication',
                'handler' => 'mail',
            ],
            'mail' => [
                'type' => 'swift_mailer',
                'from_email' => '%MAILER_FROM%',
                'to_email' => '%MAILER_TO%',
                'subject' => 'CDR Processor Error!',
                'level' => \Monolog\Level::Debug,
            ],
        ],
        'processors' => [
            'web' => [
                'type' => 'web',
            ],
            'introspection' => [
                'type' => 'introspection',
            ],
            'memory_usage' => [
                'type' => 'memory_usage',
            ],
        ],
    ],
];