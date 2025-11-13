<?php

namespace Athonet\CDR\Repository;

use Athonet\CDR\Entity\CdrPgw;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

class CdrPgwRepository extends EntityRepository
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(CdrPgw::class));
    }

    public function findByImsi(string $imsi)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.serverImsi = :imsi')
            ->setParameter('imsi', $imsi)
            ->orderBy('c.recordOpeningTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByDateRange(DateTime $startDate, DateTime $endDate)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.recordOpeningTime BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('c.recordOpeningTime', 'ASC')
            ->getQuery()
            ->getResult();
    }
}