<?php

namespace Athonet\CDR\Interface\Repository;

use Athonet\CDR\Entity\CdrProcesado;
use Doctrine\Common\Collections\Selectable;
use Doctrine\Persistence\ObjectRepository;

interface CdrProcesadoRepositoryInterface extends ObjectRepository, Selectable
{
    public function findByEstado(int $estado, int $limit = 100): array;

    public function findPendingProcessing(): array;

    public function save(CdrProcesado $cdrProcesado, bool $flush = true): void;
}