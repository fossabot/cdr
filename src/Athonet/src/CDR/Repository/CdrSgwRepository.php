<?php

namespace Athonet\CDR\Repository;

use Athonet\CDR\Entity\CdrSgw;
use Athonet\CDR\Interface\Repository\CdrSgwRepositoryInterface;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

class CdrSgwRepository extends EntityRepository implements CdrSgwRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    )
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(CdrSgw::class));
    }

    public function findByDateRange(DateTime $startDate, DateTime $endDate): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.recordopeningtime BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->orderBy('c.recordopeningtime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findBySourceFile(string $sourceFile): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.sourcefile = :sourcefile')
            ->setParameter('sourcefile', $sourceFile)
            ->getQuery()
            ->getResult();
    }

    public function findByMsisdn(string $msisdn): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.servedmsisdn = :msisdn')
            ->setParameter('msisdn', $msisdn)
            ->orderBy('c.recordopeningtime', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByClosingCause(int $cause): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.causeforrecclosing = :cause')
            ->setParameter('cause', $cause)
            ->getQuery()
            ->getResult();
    }

    public function save(CdrSgw $cdr): void
    {
        $this->entityManager->persist($cdr);
        $this->entityManager->flush();
    }

    public function deleteOlderThan(DateTime $date): int
    {
        return $this->createQueryBuilder('c')
            ->delete()
            ->where('c.recordopeningtime < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }

    public function getDailyStats(DateTime $startDate, DateTime $endDate): array
    {
        return $this->createQueryBuilder('c')
            ->select(
                'COUNT(c.idcdrsgw) as totalRecords',
                'SUM(c.datavolumegprsuplink) as totalUplink',
                'SUM(c.datavolumegprsdownlink) as totalDownlink',
                'COUNT(DISTINCT c.servedmsisdn) as uniqueUsers'
            )
            ->andWhere('c.recordopeningtime BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->getQuery()
            ->getOneOrNullResult() ?? [
            'totalRecords' => 0,
            'totalUplink' => 0,
            'totalDownlink' => 0,
            'uniqueUsers' => 0
        ];
    }

    public function getTrafficPatterns(DateTime $startDate, DateTime $endDate): array
    {
        return $this->createQueryBuilder('c')
            ->select(
                'c.servingnodetype',
                'SUM(c.datavolumegprsuplink + c.datavolumegprsdownlink) as totalTraffic',
                'COUNT(c.idcdrsgw) as connections'
            )
            ->andWhere('c.recordopeningtime BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->groupBy('c.servingnodetype')
            ->getQuery()
            ->getResult();
    }

    public function getUserUsage(string $msisdn, DateTime $startDate, DateTime $endDate): array
    {
        return $this->createQueryBuilder('c')
            ->select(
                'DATE(c.recordopeningtime) as date',
                'SUM(c.datavolumegprsuplink) as uplink',
                'SUM(c.datavolumegprsdownlink) as downlink',
                'COUNT(c.idcdrsgw) as sessions'
            )
            ->andWhere('c.servedmsisdn = :msisdn')
            ->andWhere('c.recordopeningtime BETWEEN :start AND :end')
            ->setParameter('msisdn', $msisdn)
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();
    }
}