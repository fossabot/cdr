<?php

namespace Athonet\CDR\Entity;

use Athonet\CDR\Entity\Traits\BasicCdrTrait;
use Athonet\CDR\Entity\Traits\ChargingTrait;
use Athonet\CDR\Entity\Traits\DiagnosticTrait;
use Athonet\CDR\Entity\Traits\MetadataTrait;
use Athonet\CDR\Entity\Traits\NetworkAddressTrait;
use Athonet\CDR\Entity\Traits\PgwServiceTrait;
use Athonet\CDR\Entity\Traits\PgwTrafficTrait;
use Athonet\CDR\Entity\Traits\TimingTrait;
use Athonet\CDR\Entity\Traits\UserIdentificationTrait;
use Athonet\CDR\Repository\CdrPgwRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Entity(repositoryClass: CdrPgwRepository::class)]
#[ORM\Table(name: 'cdr_pgw')]
class CdrPgw
{
    use BasicCdrTrait;
    use ChargingTrait;
    use DiagnosticTrait;
    use MetadataTrait;
    use NetworkAddressTrait;
    use PgwServiceTrait;
    use PgwTrafficTrait;
    use TimingTrait;
    use UserIdentificationTrait;


    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idcdrpgw', type: 'integer')]
    private int $id;

    #[ORM\Column(name: 'servedpdppdnadress', type: 'string', length: 60, nullable: true)]
    private ?string $servedPdpPdnAdress = null;

    #[ORM\Column(name: 'servedmnnai_subscriptionidtype', type: 'string', length: 60, nullable: true)]
    private ?string $servedMnNaiSubscriptionIdType = null;

    #[ORM\Column(name: 'servedmnnai_subscriptioniddata', type: 'string', length: 60, nullable: true)]
    private ?string $servedMnNaiSubscriptionIdData = null;

    #[ORM\Column(name: 'served3gpp2meid', type: 'string', length: 60, nullable: true)]
    private ?string $served3gpp2Meid = null;

    #[ORM\Column(name: 'threegpp2userlocationinformation', type: 'string', length: 60, nullable: true)]
    private ?string $threeGpp2UserLocationInformation = null;

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @param int $id
     */
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /**
     * @return string|null
     */
    public function getServedPdpPdnAdress(): ?string
    {
        return $this->servedPdpPdnAdress;
    }

    /**
     * @param string|null $servedPdpPdnAdress
     */
    public function setServedPdpPdnAdress(?string $servedPdpPdnAdress): void
    {
        $this->servedPdpPdnAdress = $servedPdpPdnAdress;
    }

    /**
     * @return string|null
     */
    public function getServedMnNaiSubscriptionIdType(): ?string
    {
        return $this->servedMnNaiSubscriptionIdType;
    }

    /**
     * @param string|null $servedMnNaiSubscriptionIdType
     */
    public function setServedMnNaiSubscriptionIdType(?string $servedMnNaiSubscriptionIdType): void
    {
        $this->servedMnNaiSubscriptionIdType = $servedMnNaiSubscriptionIdType;
    }

    /**
     * @return string|null
     */
    public function getServedMnNaiSubscriptionIdData(): ?string
    {
        return $this->servedMnNaiSubscriptionIdData;
    }

    /**
     * @param string|null $servedMnNaiSubscriptionIdData
     */
    public function setServedMnNaiSubscriptionIdData(?string $servedMnNaiSubscriptionIdData): void
    {
        $this->servedMnNaiSubscriptionIdData = $servedMnNaiSubscriptionIdData;
    }

    /**
     * @return string|null
     */
    public function getServed3gpp2Meid(): ?string
    {
        return $this->served3gpp2Meid;
    }

    /**
     * @param string|null $served3gpp2Meid
     */
    public function setServed3gpp2Meid(?string $served3gpp2Meid): void
    {
        $this->served3gpp2Meid = $served3gpp2Meid;
    }

    /**
     * @return string|null
     */
    public function getThreeGpp2UserLocationInformation(): ?string
    {
        return $this->threeGpp2UserLocationInformation;
    }

    /**
     * @param string|null $threeGpp2UserLocationInformation
     */
    public function setThreeGpp2UserLocationInformation(?string $threeGpp2UserLocationInformation): void
    {
        $this->threeGpp2UserLocationInformation = $threeGpp2UserLocationInformation;
    }


}