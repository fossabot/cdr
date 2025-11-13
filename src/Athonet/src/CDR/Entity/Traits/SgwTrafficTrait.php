<?php

namespace Athonet\CDR\Entity\Traits;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

trait SgwTrafficTrait
{
    #[ORM\Column(name: 'datavolumegprsuplink', type: 'integer', nullable: true)]
    private ?int $dataVolumeGprsUplink = null;

    #[ORM\Column(name: 'datavolumegprsdownlink', type: 'integer', nullable: true)]
    private ?int $dataVolumeGprsDownlink = null;

    #[ORM\Column(name: 'qosinformation', type: 'string', length: 60, nullable: true)]
    private ?string $qosInformation = null;

    #[ORM\Column(name: 'listoftrafficvolumes_qosrequested', type: 'string', length: 60, nullable: true)]
    private ?string $listOfTrafficVolumesQosRequested = null;

    #[ORM\Column(name: 'listoftrafficvolumes_qosnegotiated', type: 'string', length: 60, nullable: true)]
    private ?string $listOfTrafficVolumesQosNegotiated = null;

    #[ORM\Column(name: 'changecondition', type: 'string', length: 60, nullable: true)]
    private ?string $changeCondition = null;

    #[ORM\Column(name: 'changetime', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $changeTime = null;

    /**
     * @return int|null
     */
    public function getDataVolumeGprsUplink(): ?int
    {
        return $this->dataVolumeGprsUplink;
    }

    /**
     * @param int|null $dataVolumeGprsUplink
     */
    public function setDataVolumeGprsUplink(?int $dataVolumeGprsUplink): void
    {
        $this->dataVolumeGprsUplink = $dataVolumeGprsUplink;
    }

    /**
     * @return int|null
     */
    public function getDataVolumeGprsDownlink(): ?int
    {
        return $this->dataVolumeGprsDownlink;
    }

    /**
     * @param int|null $dataVolumeGprsDownlink
     */
    public function setDataVolumeGprsDownlink(?int $dataVolumeGprsDownlink): void
    {
        $this->dataVolumeGprsDownlink = $dataVolumeGprsDownlink;
    }

    /**
     * @return string|null
     */
    public function getQosInformation(): ?string
    {
        return $this->qosInformation;
    }

    /**
     * @param string|null $qosInformation
     */
    public function setQosInformation(?string $qosInformation): void
    {
        $this->qosInformation = $qosInformation;
    }

    /**
     * @return string|null
     */
    public function getListOfTrafficVolumesQosRequested(): ?string
    {
        return $this->listOfTrafficVolumesQosRequested;
    }

    /**
     * @param string|null $listOfTrafficVolumesQosRequested
     */
    public function setListOfTrafficVolumesQosRequested(?string $listOfTrafficVolumesQosRequested): void
    {
        $this->listOfTrafficVolumesQosRequested = $listOfTrafficVolumesQosRequested;
    }

    /**
     * @return string|null
     */
    public function getListOfTrafficVolumesQosNegotiated(): ?string
    {
        return $this->listOfTrafficVolumesQosNegotiated;
    }

    /**
     * @param string|null $listOfTrafficVolumesQosNegotiated
     */
    public function setListOfTrafficVolumesQosNegotiated(?string $listOfTrafficVolumesQosNegotiated): void
    {
        $this->listOfTrafficVolumesQosNegotiated = $listOfTrafficVolumesQosNegotiated;
    }

    /**
     * @return string|null
     */
    public function getChangeCondition(): ?string
    {
        return $this->changeCondition;
    }

    /**
     * @param string|null $changeCondition
     */
    public function setChangeCondition(?string $changeCondition): void
    {
        $this->changeCondition = $changeCondition;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getChangeTime(): ?DateTimeInterface
    {
        return $this->changeTime;
    }

    /**
     * @param DateTimeInterface|null $changeTime
     */
    public function setChangeTime(?DateTimeInterface $changeTime): void
    {
        $this->changeTime = $changeTime;
    }


}