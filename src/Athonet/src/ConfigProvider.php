<?php

declare(strict_types=1);

namespace Athonet;


use Doctrine\ORM\Mapping\Driver\AttributeDriver;

/**
 * The configuration provider for the Athonet module
 *
 * @see https://docs.laminas.dev/laminas-component-installer/
 */
class ConfigProvider
{
    /**
     * Returns the configuration array
     *
     * To add a bit of a structure, each section is defined in a separate
     * method which returns an array with its configuration.
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'templates' => $this->getTemplates(),
            'doctrine' => $this->getDoctrineEntities(),
            'laminas-cli' => $this->getCliConfig(),
        ];
    }

    /**
     * Returns the container dependencies
     */
    public function getDependencies(): array
    {
        return [
            'aliases' => [

            ],
            'factories' => [
                CDR\Command\ConsolidateReportCommand::class => CDR\Factory\Command\ConsolidateReportCommandFactory::class,
                CDR\Command\InsertCsvToDatabaseCommand::class => CDR\Factory\Command\InsertCsvToDatabaseCommandFactory::class,
                CDR\Command\ProcessCdrToCsvCommand::class => CDR\Factory\Command\ProcessCdrToCsvCommandFactory::class,
                CDR\Command\ProcessCdrCommand::class => CDR\Factory\Command\ProcessCdrCommandFactory::class,
                CDR\Service\CdrFileProcessor::class => CDR\Factory\Service\CdrFileProcessorFactory::class,
                CDR\Service\CdrConsolidatedReportService::class => CDR\Factory\Service\CdrConsolidatedReportServiceFactory::class,
            ],
        ];
    }

    /**
     * Returns the templates configuration
     */
    public function getTemplates(): array
    {
        return [
            'paths' => [
                'athonet' => [__DIR__ . '/../templates/'],
            ],
        ];
    }

    public function getDoctrineEntities(): array
    {
        return [
            'driver' => [
                'athonet_entities_driver' => [
                    'class' => AttributeDriver::class,
                    'paths' => [
                        __DIR__ . '/CDR/Entity',
                    ]
                ],
                'orm_default' => [
                    'drivers' => [
                        __NAMESPACE__ => 'athonet_entities_driver',
                    ],
                ],
            ]
        ];
    }

    public function getCliConfig(): array
    {
        return [
            'commands' => [
                'dolphin:cdr:reports'=>CDR\Command\ConsolidateReportCommand::class,
                'dolphin:cdr:convert-csv' => CDR\Command\ProcessCdrToCsvCommand::class,
                'dolphin:cdr:insert-csv' => CDR\Command\InsertCsvToDatabaseCommand::class,
                'dolphin:cdr:download' => CDR\Command\ProcessCdrCommand::class,
            ]
        ];
    }

}
