<?php

namespace Athonet\CDR\Interface\Repository;

use Athonet\CDR\Entity\CdrSgw;
use DateTime;

interface CdrSgwRepositoryInterface
{
    /**
     * Find CDRs by date range
     *
     * @param DateTime $startDate
     * @param DateTime $endDate
     * @return array<CdrSgw>
     */
    public function findByDateRange(DateTime $startDate, DateTime $endDate): array;

    /**
     * Find CDRs by source file
     *
     * @param string $sourceFile
     * @return array<CdrSgw>
     */
    public function findBySourceFile(string $sourceFile): array;

    /**
     * Find CDRs by MSISDN
     *
     * @param string $msisdn
     * @return array<CdrSgw>
     */
    public function findByMsisdn(string $msisdn): array;

    /**
     * Get records with specific closing cause
     *
     * @param int $cause
     * @return array<CdrSgw>
     */
    public function findByClosingCause(int $cause): array;

    /**
     * Save CDR entity
     *
     * @param CdrSgw $cdr
     * @return void
     */
    public function save(CdrSgw $cdr): void;

    /**
     * Delete records older than date
     *
     * @param DateTime $date
     * @return int Number of records deleted
     */
    public function deleteOlderThan(DateTime $date): int;

    /**
     * Get daily statistics
     *
     * @param DateTime $startDate
     * @param DateTime $endDate
     * @return array{
     *     totalRecords: int,
     *     totalUplink: float,
     *     totalDownlink: float,
     *     uniqueUsers: int
     * }
     */
    public function getDailyStats(DateTime $startDate, DateTime $endDate): array;

    /**
     * Get traffic patterns
     *
     * @param DateTime $startDate
     * @param DateTime $endDate
     * @return array{
     *     servingnodetype: string,
     *     totalTraffic: float,
     *     connections: int
     * }[]
     */
    public function getTrafficPatterns(DateTime $startDate, DateTime $endDate): array;

    /**
     * Get user usage data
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
    public function getUserUsage(string $msisdn, DateTime $startDate, DateTime $endDate): array;
}