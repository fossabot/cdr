<?php

namespace Athonet\CDR\Factory\Command;

use Athonet\CDR\Command\InsertCsvToDatabaseCommand;
use Athonet\CDR\Entity\CdrProcesado;
use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Core\Service\MonologLogService;
use Monolog\Handler\MissingExtensionException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

class InsertCsvToDatabaseCommandFactory
{
    use loggerConfigTrait;
    /**
     * @throws NotFoundExceptionInterface
     * @throws MissingExtensionException
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): InsertCsvToDatabaseCommand
    {
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $repository = $entityManager->getRepository(CdrProcesado::class);
        $logger = $this->createLogger($container);
        return new InsertCsvToDatabaseCommand($entityManager, $repository, $logger);
    }


}