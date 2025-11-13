<?php

namespace Athonet\CDR\Interface\Service;

use Athonet\CDR\Entity\CdrSgw;
use DateTime;
use Exception;

interface CdrSgwServiceInterface
{
    /**
     * Process and save a new CDR record
     *
     * @param array<string, mixed> $data
     * @return CdrSgw
     * @throws Exception When processing fails
     */
    public function processCdr(array $data): CdrSgw;

    /**
     * Get daily statistics
     *
     * @param DateTime $date
     * @return array{
     *     totalRecords: int,
     *     totalUplink: float,
     *     totalDownlink: float,
     *     uniqueUsers: int
     * }
     */
    public function getDailyStats(DateTime $date): array;

    /**
     * Analyze traffic patterns
     *
     * @param DateTime $startDate
     * @param DateTime $endDate
     * @return array{
     *     servingnodetype: string,
     *     totalTraffic: float,
     *     connections: int
     * }[]
     */
    public function analyzeTrafficPatterns(DateTime $startDate, DateTime $endDate): array;

    /**
     * Cleanup old records
     *
     * @param int $daysToKeep
     * @return int Number of records deleted
     */
    public function cleanupOldRecords(int $daysToKeep): int;

    /**
     * Get user usage report
     *
     * @param string $msisdn
     * @param DateTime $startDate
     * @param DateTime $endDate
     * @return array{
     *     date: string,
     *     uplink: float,
     *     downlink: float,
     *     sessions: int
     * }[]
     */
    public function getUserUsageReport(string $msisdn, DateTime $startDate, DateTime $endDate): array;
}