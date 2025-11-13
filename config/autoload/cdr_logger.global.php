<?php
/**
 * Factory de servicios de logging para la aplicación CDR
 * Proporciona instancias configuradas de MonologLogService para cada canal
 */

use Core\Service\MonologLogService;
use Psr\Container\ContainerInterface;

return [
    'dependencies' => [
        'factories' => [
            // Factory para el logger de Airspan
            'cdr.logger.airspan' => function(ContainerInterface $container) {
                $config = $container->get('config');
                $baseConfig = $config['logging'] ?? [];
                $serviceConfig = $config['logging']['services']['cdr_airspan'] ?? [];

                return new MonologLogService(
                    array_merge($baseConfig, $serviceConfig),
                    'cdr_airspan'
                );
            },

            // Factory para el logger de Huawei LTE
            'cdr.logger.huawei_lte' => function(ContainerInterface $container) {
                $config = $container->get('config');
                $baseConfig = $config['logging'] ?? [];
                $serviceConfig = $config['logging']['services']['cdr_huawei_lte'] ?? [];

                return new MonologLogService(
                    array_merge($baseConfig, $serviceConfig),
                    'cdr_huawei_lte'
                );
            },

            // Factory para el logger de MCPtt
            'cdr.logger.mcptt' => function(ContainerInterface $container) {
                $config = $container->get('config');
                $baseConfig = $config['logging'] ?? [];
                $serviceConfig = $config['logging']['services']['cdr_mcptt'] ?? [];

                return new MonologLogService(
                    array_merge($baseConfig, $serviceConfig),
                    'cdr_mcptt'
                );
            },

            // Factory para el logger de OSS
            'cdr.logger.oss' => function(ContainerInterface $container) {
                $config = $container->get('config');
                $baseConfig = $config['logging'] ?? [];
                $serviceConfig = $config['logging']['services']['cdr_oss'] ?? [];

                return new MonologLogService(
                    array_merge($baseConfig, $serviceConfig),
                    'cdr_oss'
                );
            },

            // Factory para el logger de reportes
            'cdr.logger.reports' => function(ContainerInterface $container) {
                $config = $container->get('config');
                $baseConfig = $config['logging'] ?? [];
                $serviceConfig = $config['logging']['services']['cdr_reports'] ?? [];

                return new MonologLogService(
                    array_merge($baseConfig, $serviceConfig),
                    'cdr_reports'
                );
            },

            // Factory para el logger de control general
            'cdr.logger.control' => function(ContainerInterface $container) {
                $config = $container->get('config');
                $baseConfig = $config['logging'] ?? [];
                $serviceConfig = $config['logging']['services']['cdr_control'] ?? [];

                return new MonologLogService(
                    array_merge($baseConfig, $serviceConfig),
                    'cdr_control'
                );
            },
        ],
    ],
];