<?php

namespace Athonet\CDR\Service;
use Doctrine\DBAL\Connection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;
abstract class BaseSheetService
{
    protected const string MATCH_SYMBOL = '✓';
    protected const string DIFF_SYMBOL = '❌';
    protected const string NO_DATA_SYMBOL = '-';

    protected array $processedData = [];
    protected array $uniqueHours = [];
    protected array $servers;
    protected array $data = [];
    protected string $startDate;
    protected string $endDate;
    protected array $serverComparisons = [];
    protected array $columnMap = [];

    public function __construct(
        protected Connection $connection,
        protected readonly array $config,
        protected readonly LoggerInterface $logger
    ) {
        date_default_timezone_set('America/Lima');
        $this->startDate = date('Y-m-d H:i:s', strtotime('yesterday'));
        $this->endDate = date('Y-m-d 23:59:59', strtotime('yesterday'));
        $this->generateServerComparisons();
    }

    protected function generateServerComparisons(): void
    {
        $servers = array_keys($this->config['servers']);
        for ($i = 0; $i < count($servers) - 1; $i++) {
            for ($j = $i + 1; $j < count($servers); $j++) {
                $this->serverComparisons[] = [
                    $servers[$i],
                    $servers[$j]
                ];
            }
        }
    }

    abstract public function generateSheet(Worksheet $sheet): void;

    protected function updateConnection(array $params): void
    {
        try {
            $driver = $this->connection->getDriver();
            $this->connection->close();
            $this->connection = new Connection($params, $driver);
            $this->logger->debug('Connection changed to ' . $params['host']);
        } catch (Throwable $e) {
            $this->logger->error('Error changing database connection', [
                'error' => $e->getMessage(),
                'connection' => $params,
            ]);
            throw new RuntimeException(
                sprintf('Error Change database %s', $e->getMessage()),
                0,
                $e
            );
        }
    }

    protected function load(): void
    {
        $this->data = $this->prepareData();
        $this->servers = array_keys($this->data);
        $this->processData();
    }

    abstract protected function prepareData(): array;
    abstract protected function processData(): void;
}