<?php

namespace Athonet\CDR\Entity\Traits;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

trait BasicCdrTrait
{
    #[ORM\Column(name: 'recordtype', type: 'integer')]
    private int $recordType;

    #[ORM\Column(name: 'serverimsi', type: 'string', length: 60)]
    private string $serverImsi;

    #[ORM\Column(name: 'recordopeningtime', type: 'datetime')]
    private DateTimeInterface $recordOpeningTime;

    #[ORM\Column(name: 'duration', type: 'integer')]
    private int $duration;

    #[ORM\Column(name: 'pdppdntype', type: 'string', length: 60, nullable: true)]
    private ?string $pdpPdnType = null;

    #[ORM\Column(name: 'dynamicaddressflag', type: 'string', length: 60, nullable: true)]
    private ?string $dynamicAddressFlag = null;

    /**
     * @return int
     */
    public function getRecordType(): int
    {
        return $this->recordType;
    }

    /**
     * @param int $recordType
     */
    public function setRecordType(int $recordType): void
    {
        $this->recordType = $recordType;
    }

    /**
     * @return string
     */
    public function getServerImsi(): string
    {
        return $this->serverImsi;
    }

    /**
     * @param string $serverImsi
     */
    public function setServerImsi(string $serverImsi): void
    {
        $this->serverImsi = $serverImsi;
    }

    /**
     * @return DateTimeInterface
     */
    public function getRecordOpeningTime(): DateTimeInterface
    {
        return $this->recordOpeningTime;
    }

    /**
     * @param DateTimeInterface $recordOpeningTime
     */
    public function setRecordOpeningTime(DateTimeInterface $recordOpeningTime): void
    {
        $this->recordOpeningTime = $recordOpeningTime;
    }

    /**
     * @return int
     */
    public function getDuration(): int
    {
        return $this->duration;
    }

    /**
     * @param int $duration
     */
    public function setDuration(int $duration): void
    {
        $this->duration = $duration;
    }

    /**
     * @return string|null
     */
    public function getPdpPdnType(): ?string
    {
        return $this->pdpPdnType;
    }

    /**
     * @param string|null $pdpPdnType
     */
    public function setPdpPdnType(?string $pdpPdnType): void
    {
        $this->pdpPdnType = $pdpPdnType;
    }

    /**
     * @return string|null
     */
    public function getDynamicAddressFlag(): ?string
    {
        return $this->dynamicAddressFlag;
    }

    /**
     * @param string|null $dynamicAddressFlag
     */
    public function setDynamicAddressFlag(?string $dynamicAddressFlag): void
    {
        $this->dynamicAddressFlag = $dynamicAddressFlag;
    }


}