<?php

namespace Athonet\CDR\Entity\Traits;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

trait PgwTrafficTrait
{
    #[ORM\Column(name: 'datavolumefbcuplink', type: 'integer')]
    private int $dataVolumeFbcUplink;

    #[ORM\Column(name: 'datavolumedowlink', type: 'integer')]
    private int $dataVolumeDowlink;

    #[ORM\Column(name: 'qosinformationneg', type: 'integer', nullable: true)]
    private ?int $qosInformationNeg = null;

    #[ORM\Column(name: 'ratinggroup', type: 'integer', nullable: true)]
    private ?int $ratingGroup = null;

    #[ORM\Column(name: 'timeofreport', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $timeOfReport = null;

    #[ORM\Column(name: 'serviceconditionchange', type: 'string', length: 60, nullable: true)]
    private ?string $serviceConditionChange = null;

    /**
     * @return int
     */
    public function getDataVolumeFbcUplink(): int
    {
        return $this->dataVolumeFbcUplink;
    }

    /**
     * @param int $dataVolumeFbcUplink
     */
    public function setDataVolumeFbcUplink(int $dataVolumeFbcUplink): void
    {
        $this->dataVolumeFbcUplink = $dataVolumeFbcUplink;
    }

    /**
     * @return int
     */
    public function getDataVolumeDowlink(): int
    {
        return $this->dataVolumeDowlink;
    }

    /**
     * @param int $dataVolumeDowlink
     */
    public function setDataVolumeDowlink(int $dataVolumeDowlink): void
    {
        $this->dataVolumeDowlink = $dataVolumeDowlink;
    }

    /**
     * @return int|null
     */
    public function getQosInformationNeg(): ?int
    {
        return $this->qosInformationNeg;
    }

    /**
     * @param int|null $qosInformationNeg
     */
    public function setQosInformationNeg(?int $qosInformationNeg): void
    {
        $this->qosInformationNeg = $qosInformationNeg;
    }

    /**
     * @return int|null
     */
    public function getRatingGroup(): ?int
    {
        return $this->ratingGroup;
    }

    /**
     * @param int|null $ratingGroup
     */
    public function setRatingGroup(?int $ratingGroup): void
    {
        $this->ratingGroup = $ratingGroup;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getTimeOfReport(): ?DateTimeInterface
    {
        return $this->timeOfReport;
    }

    /**
     * @param DateTimeInterface|null $timeOfReport
     */
    public function setTimeOfReport(?DateTimeInterface $timeOfReport): void
    {
        $this->timeOfReport = $timeOfReport;
    }

    /**
     * @return string|null
     */
    public function getServiceConditionChange(): ?string
    {
        return $this->serviceConditionChange;
    }

    /**
     * @param string|null $serviceConditionChange
     */
    public function setServiceConditionChange(?string $serviceConditionChange): void
    {
        $this->serviceConditionChange = $serviceConditionChange;
    }


}