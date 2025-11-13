<?php

use Monolog\Logger;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Processor\IntrospectionProcessor;
use Psr\Log\LoggerInterface;

return [
    'dependencies' => [
        'factories' => [
            LoggerInterface::class => function($container) {
                $config = $container->get('config')['logging'];
                $logger = new Logger('app');

                // Add handlers
                $logger->pushHandler(new RotatingFileHandler(
                    $config['path'],
                    $config['max_files'],
                    $config['level']
                ));

                // Add processors
                $logger->pushProcessor(new IntrospectionProcessor());

                return $logger;
            },
        ],
    ],
];