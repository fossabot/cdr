<?php

namespace Athonet\CDR\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait PgwServiceTrait
{
    #[ORM\Column(name: 'listofservicedata_chargingrulebasename', type: 'string', length: 60, nullable: true)]
    private ?string $listOfServiceDataChargingRuleBaseName = null;

    #[ORM\Column(name: 'listofservicedata_resultcode', type: 'string', length: 60, nullable: true)]
    private ?string $listOfServiceDataResultCode = null;

    #[ORM\Column(name: 'listofservicedata_timeoffirstusage', type: 'string', length: 60, nullable: true)]
    private ?string $listOfServiceDataTimeOfFirstUsage = null;

    #[ORM\Column(name: 'listofservicedata_timeoflastusage', type: 'string', length: 60, nullable: true)]
    private ?string $listOfServiceDataTimeOfLastUsage = null;

    #[ORM\Column(name: 'listofservicedata_timeusage', type: 'string', length: 60, nullable: true)]
    private ?string $listOfServiceDataTimeUsage = null;

    /**
     * @return string|null
     */
    public function getListOfServiceDataChargingRuleBaseName(): ?string
    {
        return $this->listOfServiceDataChargingRuleBaseName;
    }

    /**
     * @param string|null $listOfServiceDataChargingRuleBaseName
     */
    public function setListOfServiceDataChargingRuleBaseName(?string $listOfServiceDataChargingRuleBaseName): void
    {
        $this->listOfServiceDataChargingRuleBaseName = $listOfServiceDataChargingRuleBaseName;
    }

    /**
     * @return string|null
     */
    public function getListOfServiceDataResultCode(): ?string
    {
        return $this->listOfServiceDataResultCode;
    }

    /**
     * @param string|null $listOfServiceDataResultCode
     */
    public function setListOfServiceDataResultCode(?string $listOfServiceDataResultCode): void
    {
        $this->listOfServiceDataResultCode = $listOfServiceDataResultCode;
    }

    /**
     * @return string|null
     */
    public function getListOfServiceDataTimeOfFirstUsage(): ?string
    {
        return $this->listOfServiceDataTimeOfFirstUsage;
    }

    /**
     * @param string|null $listOfServiceDataTimeOfFirstUsage
     */
    public function setListOfServiceDataTimeOfFirstUsage(?string $listOfServiceDataTimeOfFirstUsage): void
    {
        $this->listOfServiceDataTimeOfFirstUsage = $listOfServiceDataTimeOfFirstUsage;
    }

    /**
     * @return string|null
     */
    public function getListOfServiceDataTimeOfLastUsage(): ?string
    {
        return $this->listOfServiceDataTimeOfLastUsage;
    }

    /**
     * @param string|null $listOfServiceDataTimeOfLastUsage
     */
    public function setListOfServiceDataTimeOfLastUsage(?string $listOfServiceDataTimeOfLastUsage): void
    {
        $this->listOfServiceDataTimeOfLastUsage = $listOfServiceDataTimeOfLastUsage;
    }

    /**
     * @return string|null
     */
    public function getListOfServiceDataTimeUsage(): ?string
    {
        return $this->listOfServiceDataTimeUsage;
    }

    /**
     * @param string|null $listOfServiceDataTimeUsage
     */
    public function setListOfServiceDataTimeUsage(?string $listOfServiceDataTimeUsage): void
    {
        $this->listOfServiceDataTimeUsage = $listOfServiceDataTimeUsage;
    }


}