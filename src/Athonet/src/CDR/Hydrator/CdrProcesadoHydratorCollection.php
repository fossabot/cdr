<?php

namespace Athonet\CDR\Hydrator;

use Athonet\CDR\Entity\CdrProcesado;
use Laminas\Hydrator\Strategy\CollectionStrategy;

class CdrProcesadoHydratorCollection extends CollectionStrategy
{
    public function __construct()
    {
        parent::__construct(
            objectHydrator: new CdrProcesadoHydrator(),
            objectClassName: CdrProcesado::class
        );
    }
}