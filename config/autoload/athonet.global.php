<?php
return [
    'athonet' => [
        'logs' => [
            'name' => 'athonet',
            'path' => realpath('data/') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . date('Ymd') . '-athonet.log',
            'level' => Monolog\Logger::DEBUG,
        ],


        ]
];