<?php
// config/autoload/cdr.local.php
return [
    'cdr' => [
        'pgw_servers' => [
            'PGW1' => '172.26.0.201',
            'PGW2' => '172.26.0.202'
        ],
        'base_dir' => '/usr/local/DATA/CDR/',
        'feed_dir' => '/usr/local/DATA/FEED/',
        'process_bin' => '/usr/local/DATA/bin/procesa.sh',
        'processing' => [
            'batch_size' => 100,
            'retry_attempts' => 3,
            'timeout' => 300
        ],
        'report_path'=> realpath('data/') . DIRECTORY_SEPARATOR . 'reports' . DIRECTORY_SEPARATOR,
        'report_email'=>'noc@dolphin.pe',
        'servers' => [
            '203' => [
                'params' => [
                    'host' => $_ENV['DEFAULT_DB_CDR_SERVER'],
                    'port' => $_ENV['DEFAULT_DB_CDR_PORT'],
                    'user' => $_ENV['DEFAULT_DB_CDR_USERNAME'],
                    'password' => $_ENV['DEFAULT_DB_CDR_PASSWORD'],
                    'dbname' => $_ENV['DEFAULT_DB_CDR_DATABASE'],
                ]
            ],
            '204' => [
                'params' => [
                    'host' => '10.1.129.204',
                    'port' => $_ENV['DEFAULT_DB_CDR_PORT'],
                    'user' => $_ENV['DEFAULT_DB_CDR_USERNAME'],
                    'password' => $_ENV['DEFAULT_DB_CDR_PASSWORD'],
                    'dbname' => $_ENV['DEFAULT_DB_CDR_DATABASE'],
                ]
            ],
            '209' => [
                'params' => [
                    'host' => '10.1.129.209',
                    'port' => $_ENV['DEFAULT_DB_CDR_PORT'],
                    'user' => $_ENV['DEFAULT_DB_CDR_USERNAME'],
                    'password' => $_ENV['DEFAULT_DB_CDR_PASSWORD'],
                    'dbname' => $_ENV['DEFAULT_DB_CDR_DATABASE'],
                ]
            ],
        ]
    ]
];
