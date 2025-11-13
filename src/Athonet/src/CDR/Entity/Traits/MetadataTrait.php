<?php

namespace Athonet\CDR\Entity\Traits;

trait MetadataTrait
{
    #[ORM\Column(name: 'sourcefile', type: 'text', nullable: true)]
    private ?string $sourceFile = null;

    #[ORM\Column(name: 'rattype', type: 'integer', nullable: true)]
    private ?int $ratType = null;

    #[ORM\Column(name: 'nodeid', type: 'string', length: 60, nullable: true)]
    private ?string $nodeId = null;

    #[ORM\Column(name: 'recordsequencenumber', type: 'string', length: 60, nullable: true)]
    private ?string $recordSequenceNumber = null;

    #[ORM\Column(name: 'localsequencenumber', type: 'string', length: 60, nullable: true)]
    private ?string $localSequenceNumber = null;

    /**
     * @return string|null
     */
    public function getSourceFile(): ?string
    {
        return $this->sourceFile;
    }

    /**
     * @param string|null $sourceFile
     */
    public function setSourceFile(?string $sourceFile): void
    {
        $this->sourceFile = $sourceFile;
    }

    /**
     * @return int|null
     */
    public function getRatType(): ?int
    {
        return $this->ratType;
    }

    /**
     * @param int|null $ratType
     */
    public function setRatType(?int $ratType): void
    {
        $this->ratType = $ratType;
    }

    /**
     * @return string|null
     */
    public function getNodeId(): ?string
    {
        return $this->nodeId;
    }

    /**
     * @param string|null $nodeId
     */
    public function setNodeId(?string $nodeId): void
    {
        $this->nodeId = $nodeId;
    }

    /**
     * @return string|null
     */
    public function getRecordSequenceNumber(): ?string
    {
        return $this->recordSequenceNumber;
    }

    /**
     * @param string|null $recordSequenceNumber
     */
    public function setRecordSequenceNumber(?string $recordSequenceNumber): void
    {
        $this->recordSequenceNumber = $recordSequenceNumber;
    }

    /**
     * @return string|null
     */
    public function getLocalSequenceNumber(): ?string
    {
        return $this->localSequenceNumber;
    }

    /**
     * @param string|null $localSequenceNumber
     */
    public function setLocalSequenceNumber(?string $localSequenceNumber): void
    {
        $this->localSequenceNumber = $localSequenceNumber;
    }


}