<?php

namespace Athonet\CDR\Repository;

use Athonet\CDR\Entity\CdrProcesado;
use Athonet\CDR\Interface\Repository\CdrProcesadoRepositoryInterface;
use DateTime;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use Exception;
use RuntimeException;

class CdrProcesadoRepository extends EntityRepository implements CdrProcesadoRepositoryInterface
{
    public function findByEstado(int $estado, int $limit = 100): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.estado = :estado')
            ->setParameter('estado', $estado)
            ->orderBy('c.fechaCreacionCdr', 'ASC')
            ->setFirstResult(0)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findPendingProcessing(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.estado IN (:estados)')
            ->setParameter('estados', [0, 1])
            ->orderBy('c.fechaCreacionCdr', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtiene los archivos procesados en los últimos N días de forma eficiente
     */
    public function getRecentProcessedFiles(int $days = 30): array
    {
        return $this->createQueryBuilder('c')
            ->select('c.descripcioncdr')
            ->where('c.fecha >= :date')
            ->setParameter('date', new DateTime("-{$days} days"))
            ->getQuery()
            ->setHint(Query::HINT_FORCE_PARTIAL_LOAD, true)
            ->getArrayResult();
    }

    public function findExistingFiles(array $filenames): array
    {
        if (empty($filenames)) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->select('c.descripcioncdr')
            ->where('c.descripcioncdr IN (:filenames)')
            ->setParameter('filenames', $filenames)
            ->getQuery()
            ->setHint(Query::HINT_FORCE_PARTIAL_LOAD, true)
            ->getArrayResult();
    }

    public function save(CdrProcesado $cdrProcesado, bool $flush = true): void
    {
        $this->getEntityManager()->persist($cdrProcesado);

        if ($flush) {
            try {
                $this->getEntityManager()->flush();
            } catch (Exception $e) {
                throw new RuntimeException(
                    sprintf('Error saving CdrProcesado: %s', $e->getMessage()),
                    0,
                    $e
                );
            }
        }
    }
}