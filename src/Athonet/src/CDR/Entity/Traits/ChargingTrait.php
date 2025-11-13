<?php

namespace Athonet\CDR\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait ChargingTrait
{
    #[ORM\Column(name: 'chargingid', type: 'integer')]
    private int $chargingId;

    #[ORM\Column(name: 'chargincharacteristics', type: 'integer')]
    private int $chargingCharacteristics;

    #[ORM\Column(name: 'causeforrecclosing', type: 'integer')]
    private int $causeForRecClosing;

    #[ORM\Column(name: 'pdnconnectionchargingid', type: 'string', length: 60, nullable: true)]
    private ?string $pdnConnectionChargingId = null;

    #[ORM\Column(name: 'externalchargingid', type: 'string', length: 60, nullable: true)]
    private ?string $externalChargingId = null;

    /**
     * @return int
     */
    public function getChargingId(): int
    {
        return $this->chargingId;
    }

    /**
     * @param int $chargingId
     */
    public function setChargingId(int $chargingId): void
    {
        $this->chargingId = $chargingId;
    }

    /**
     * @return int
     */
    public function getChargingCharacteristics(): int
    {
        return $this->chargingCharacteristics;
    }

    /**
     * @param int $chargingCharacteristics
     */
    public function setChargingCharacteristics(int $chargingCharacteristics): void
    {
        $this->chargingCharacteristics = $chargingCharacteristics;
    }

    /**
     * @return int
     */
    public function getCauseForRecClosing(): int
    {
        return $this->causeForRecClosing;
    }

    /**
     * @param int $causeForRecClosing
     */
    public function setCauseForRecClosing(int $causeForRecClosing): void
    {
        $this->causeForRecClosing = $causeForRecClosing;
    }

    /**
     * @return string|null
     */
    public function getPdnConnectionChargingId(): ?string
    {
        return $this->pdnConnectionChargingId;
    }

    /**
     * @param string|null $pdnConnectionChargingId
     */
    public function setPdnConnectionChargingId(?string $pdnConnectionChargingId): void
    {
        $this->pdnConnectionChargingId = $pdnConnectionChargingId;
    }

    /**
     * @return string|null
     */
    public function getExternalChargingId(): ?string
    {
        return $this->externalChargingId;
    }

    /**
     * @param string|null $externalChargingId
     */
    public function setExternalChargingId(?string $externalChargingId): void
    {
        $this->externalChargingId = $externalChargingId;
    }


}