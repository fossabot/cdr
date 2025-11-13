<?php

use Doctrine\DBAL\Driver\PDO\PgSQL\Driver;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Roave\PsrContainerDoctrine\EntityManagerFactory;

return [
    'doctrine' => [
        'driver' => [
            'orm_default' => [
                'class' => AttributeDriver::class,
                'paths' => [__DIR__ . '/../../src/App/Entity'],
            ],
        ],
        'connection' => [
            'orm_default' => [
                'driver_class' => Driver::class,
                'params' => [
                    'host'     => $_ENV['DEFAULT_DB_CDR_SERVER'],
                    'port'     => $_ENV['DEFAULT_DB_CDR_PORT'],
                    'user'     => $_ENV['DEFAULT_DB_CDR_USERNAME'],
                    'password' => $_ENV['DEFAULT_DB_CDR_PASSWORD'],
                    'dbname'   => $_ENV['DEFAULT_DB_CDR_DATABASE'],
                ],
            ],
        ],
    ],
    'dependencies' => [
        'factories' => [
            'doctrine.entity_manager.orm_default' => EntityManagerFactory::class,
        ],
    ],
];