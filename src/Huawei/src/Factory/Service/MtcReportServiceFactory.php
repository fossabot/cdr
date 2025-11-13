<?php

namespace Huawei\Factory\Service;

use Athonet\CDR\Factory\Service\loggerConfigTrait;
use Huawei\Service\MtcReportService;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Core\Service\EmailService;

class MtcReportServiceFactory implements FactoryInterface
{
    use loggerConfigTrait;

    /**
     * Crea y retorna una instancia de MtcReportService
     *
     * @param ContainerInterface $container
     * @param string $requestedName
     * @param array|null $options
     * @return MtcReportService
     */
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null): MtcReportService
    {
        $config = $container->get('config');
        $mtcReportConfig = $config['mtc_report'] ?? [];

        // Valores por defecto si no están configurados
        if (empty($mtcReportConfig['report_directory'])) {
            $mtcReportConfig['report_directory'] = 'data/reports/mtc';
        }

        // Obtener las dependencias
        $entityManager = $container->get('doctrine.entity_manager.orm_default');
        $connection = $entityManager->getConnection();

        $logger = $this->createLogger($container, 'huawei_lte');


        return new MtcReportService(
            $connection,
            $mtcReportConfig,
            $logger
        );
    }
}