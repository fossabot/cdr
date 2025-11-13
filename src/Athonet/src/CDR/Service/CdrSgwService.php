<?php

namespace Athonet\CDR\Service;


use Athonet\CDR\Entity\CdrSgw;
use Athonet\CDR\Interface\Repository\CdrSgwRepositoryInterface;
use Athonet\CDR\Interface\Service\CdrSgwServiceInterface;
use DateTime;
use Exception;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

class CdrSgwService implements CdrSgwServiceInterface
{
    public function __construct(
        private readonly CdrSgwRepositoryInterface $repository,
        private readonly LoggerInterface           $logger
    )
    {
    }

    public function processCdr(array $data): CdrSgw
    {
        try {
            $this->validateRequiredFields($data);

            $cdr = new CdrSgw();

            // Map required fields
            $cdr->setRecordtype((int)($data['recordtype'] ?? 0));
            $cdr->setGwaddress($data['gwaddress'] ?? '');
            $cdr->setChargingid((int)($data['chargingid'] ?? 0));
            $cdr->setServingnodeaddress($data['servingnodeaddress'] ?? '');
            $cdr->setRecordopeningtime(
                isset($data['recordopeningtime'])
                    ? new DateTime($data['recordopeningtime'])
                    : new DateTime()
            );
            $cdr->setDuration((int)($data['duration'] ?? 0));
            $cdr->setCauseforrecclosing((int)($data['causeforrecclosing'] ?? 0));
            $cdr->setServedmsisdn($data['servedmsisdn'] ?? '');
            $cdr->setChargincharacteristics((int)($data['chargincharacteristics'] ?? 0));
            $cdr->setServingnodeplmnidentifier($data['servingnodeplmnidentifier'] ?? '');
            $cdr->setServingnodetype($data['servingnodetype'] ?? '');

            // Map optional fields
            $cdr->setServerimsi($data['serverimsi'] ?? null);
            $cdr->setGwaddressIpbinv4address($data['gwaddress_ipbinv4address'] ?? null);
            $cdr->setGwaddressIpbinv6addressIpbinv6address($data['gwaddress_ipbinv6address_ipbinv6address'] ?? null);
            $cdr->setAccesspointnameni($data['accesspointnameni'] ?? null);
            $cdr->setPdppdntype($data['pdppdntype'] ?? null);
            $cdr->setDynamicaddressflag($data['dynamicaddressflag'] ?? null);

            // Map numeric fields
            if (isset($data['datavolumegprsuplink'])) {
                $cdr->setDatavolumegprsuplink((int)$data['datavolumegprsuplink']);
            }
            if (isset($data['datavolumegprsdownlink'])) {
                $cdr->setDatavolumegprsdownlink((int)$data['datavolumegprsdownlink']);
            }
            if (isset($data['rattype'])) {
                $cdr->setRattype((int)$data['rattype']);
            }

            // Map date fields
            if (isset($data['changetime'])) {
                $cdr->setChangetime(new DateTime($data['changetime']));
            }

            // Set source file if provided
            if (isset($data['sourcefile'])) {
                $cdr->setSourcefile($data['sourcefile']);
            }

            $this->repository->save($cdr);

            $this->logger->info('CDR processed successfully', [
                'id' => $cdr->getIdcdrsgw(),
                'msisdn' => $cdr->getServedmsisdn(),
                'recordOpeningTime' => $cdr->getRecordopeningtime()->format('Y-m-d H:i:s')
            ]);

            return $cdr;
        } catch (Exception $e) {
            $this->logger->error('Error processing CDR', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    private function validateRequiredFields(array $data): void
    {
        $requiredFields = [
            'recordtype',
            'gwaddress',
            'chargingid',
            'servingnodeaddress',
            'servedmsisdn',
            'servingnodeplmnidentifier',
            'servingnodetype'
        ];

        $missingFields = [];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $missingFields[] = $field;
            }
        }

        if (!empty($missingFields)) {
            throw new InvalidArgumentException(
                'Missing required fields: ' . implode(', ', $missingFields)
            );
        }
    }

    public function getDailyStats(DateTime $date): array
    {
        $startDate = clone $date;
        $startDate->setTime(0, 0, 0);
        $endDate = clone $date;
        $endDate->setTime(23, 59, 59);

        return $this->repository->getDailyStats($startDate, $endDate);
    }

    public function analyzeTrafficPatterns(DateTime $startDate, DateTime $endDate): array
    {
        $result = $this->repository->getTrafficPatterns($startDate, $endDate);

        $this->logger->info('Traffic pattern analysis completed', [
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d')
            ]
        ]);

        return $result;
    }

    public function cleanupOldRecords(int $daysToKeep): int
    {
        $date = new DateTime("-{$daysToKeep} days");

        $result = $this->repository->deleteOlderThan($date);

        $this->logger->info('Cleanup completed', [
            'deletedRecords' => $result,
            'olderThan' => $date->format('Y-m-d')
        ]);

        return $result;
    }

    public function getUserUsageReport(string $msisdn, DateTime $startDate, DateTime $endDate): array
    {
        $result = $this->repository->getUserUsage($msisdn, $startDate, $endDate);

        $this->logger->info('User usage report generated', [
            'msisdn' => $msisdn,
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d')
            ]
        ]);

        return $result;
    }
}