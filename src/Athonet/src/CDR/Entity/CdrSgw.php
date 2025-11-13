<?php

namespace Athonet\CDR\Entity;

use Athonet\CDR\Entity\Traits\{BasicCdrTrait,
    ChargingTrait,
    DiagnosticTrait,
    MetadataTrait,
    NetworkAddressTrait,
    SgwTrafficTrait,
    TimingTrait,
    UserIdentificationTrait};
use Athonet\CDR\Repository\CdrSgwRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CdrSgwRepository::class)]
#[ORM\Table(name: 'cdr_sgw')]
class CdrSgw
{
    use BasicCdrTrait;
    use NetworkAddressTrait;
    use UserIdentificationTrait;
    use ChargingTrait;
    use SgwTrafficTrait;
    use DiagnosticTrait;
    use TimingTrait;
    use MetadataTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idcdrsgw', type: 'integer')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}