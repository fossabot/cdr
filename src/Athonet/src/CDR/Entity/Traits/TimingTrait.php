<?php

namespace Athonet\CDR\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait TimingTrait
{
    #[ORM\Column(name: 'starttime', type: 'string', length: 60, nullable: true)]
    private ?string $startTime = null;

    #[ORM\Column(name: 'stoptime', type: 'string', length: 60, nullable: true)]
    private ?string $stopTime = null;

    #[ORM\Column(name: 'mstimezone', type: 'string', length: 60, nullable: true)]
    private ?string $msTimeZone = null;

    /**
     * @return string|null
     */
    public function getStartTime(): ?string
    {
        return $this->startTime;
    }

    /**
     * @param string|null $startTime
     */
    public function setStartTime(?string $startTime): void
    {
        $this->startTime = $startTime;
    }

    /**
     * @return string|null
     */
    public function getStopTime(): ?string
    {
        return $this->stopTime;
    }

    /**
     * @param string|null $stopTime
     */
    public function setStopTime(?string $stopTime): void
    {
        $this->stopTime = $stopTime;
    }

    /**
     * @return string|null
     */
    public function getMsTimeZone(): ?string
    {
        return $this->msTimeZone;
    }

    /**
     * @param string|null $msTimeZone
     */
    public function setMsTimeZone(?string $msTimeZone): void
    {
        $this->msTimeZone = $msTimeZone;
    }


}