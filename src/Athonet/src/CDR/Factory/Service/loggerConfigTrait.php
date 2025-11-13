<?php

namespace Athonet\CDR\Factory\Service;

use Core\Service\MonologLogService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

trait loggerConfigTrait
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     */
    private function createLogger(ContainerInterface $container,$channel='cdr'): MonologLogService
    {
        $config = $container->get('config');
        $loggingConfig = $config['logging'] ?? [];
        $serviceConfig = $loggingConfig['services'][$channel]?? [];
        $finalConfig = array_merge($loggingConfig, $serviceConfig);
        return new MonologLogService($finalConfig, $finalConfig['channel']);
    }
}