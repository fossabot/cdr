<?php

namespace Athonet\CDR\Factory\Command;

use Athonet\CDR\Command\ProcessCdrToCsvCommand;
use Athonet\CDR\Entity\CdrProcesado;
use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Core\Service\MonologLogService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class ProcessCdrToCsvCommandFactory
{
    use loggerConfigTrait;
    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ProcessCdrToCsvCommand
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $repository = $entityManager->getRepository(CdrProcesado::class);
        $logger = $this->createLogger($container);
        return new ProcessCdrToCsvCommand($entityManager, $repository, $logger);
    }



}