<?php
return [
    'email' => [
        'default_from' => $_ENV['EMAIL_MAIL'],
        'smtp' => [
            'host' => $_ENV['EMAIL_HOST'],
            'port' => $_ENV['EMAIL_PORT'],
            'connection_class' => 'login',
            'connection_config' => [
                'username' => $_ENV['EMAIL_USER'],
                'password' =>  $_ENV['EMAIL_PASS'],
                'ssl' => 'tls'
            ]
        ],

    ]
];