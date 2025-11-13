<?php

namespace Athonet\CDR\Entity;

use Athonet\CDR\Repository\CdrProcesadoRepository;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CdrProcesadoRepository::class)]
#[ORM\Table(name: 'cdr_procesado')]
class CdrProcesado
{
    /**
     * @var int|null
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idcdr', type: 'integer')]
    private ?int $id = null;

    /**
     * @var string
     */
    #[ORM\Column(name: 'descripcioncdr', type: 'text')]
    private string $descripcioncdr;

    /**
     * @var string
     */
    #[ORM\Column(name: 'descripcionorigen', type: 'string', length: 60)]
    private string $descripcionorigen;

    /**
     * @var string
     */
    #[ORM\Column(name: 'origenip', type: 'string', length: 100)]
    private string $origenip;

    /**
     * @var int
     */
    #[ORM\Column(name: 'estado', type: 'integer')]
    private int $estado;

    /**
     * @var DateTimeInterface|null
     */
    #[ORM\Column(name: 'fecha', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $fecha = null;

    /**
     * @var int|null
     */
    #[ORM\Column(name: 'registros', type: 'integer', nullable: true)]
    private ?int $registros = null;

    /**
     * @var DateTimeInterface|null
     */
    #[ORM\Column(name: 'fecha_creacion_cdr', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $fechaCreacionCdr = null;

    /**
     * @var DateTimeInterface|null
     */
    #[ORM\Column(name: 'fecha_conversion_csv', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $fechaConversionCsv = null;

    /**
     * @var DateTimeInterface|null
     */
    #[ORM\Column(name: 'fecha_inicio_proceso', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $fechaInicioProceso = null;

    /**
     * @var DateTimeInterface|null
     */
    #[ORM\Column(name: 'fecha_fin_proceso', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $fechaFinProceso = null;

    /**
     * @var int|null
     */
    #[ORM\Column(name: 'total_filas_csv', type: 'integer', nullable: true)]
    private ?int $totalFilasCsv = null;

    /**
     * @var int|null
     */
    #[ORM\Column(name: 'total_filas_insertadas', type: 'integer', nullable: true)]
    private ?int $totalFilasInsertadas = null;

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @param int|null $id
     */
    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    /**
     * @return string
     */
    public function getDescripcioncdr(): string
    {
        return $this->descripcioncdr;
    }

    /**
     * @param string $descripcioncdr
     */
    public function setDescripcioncdr(string $descripcioncdr): void
    {
        $this->descripcioncdr = $descripcioncdr;
    }

    /**
     * @return string
     */
    public function getDescripcionorigen(): string
    {
        return $this->descripcionorigen;
    }

    /**
     * @param string $descripcionorigen
     */
    public function setDescripcionorigen(string $descripcionorigen): void
    {
        $this->descripcionorigen = $descripcionorigen;
    }

    /**
     * @return string
     */
    public function getOrigenip(): string
    {
        return $this->origenip;
    }

    /**
     * @param string $origenip
     */
    public function setOrigenip(string $origenip): void
    {
        $this->origenip = $origenip;
    }

    /**
     * @return int
     */
    public function getEstado(): int
    {
        return $this->estado;
    }

    /**
     * @param int $estado
     */
    public function setEstado(int $estado): void
    {
        $this->estado = $estado;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFecha(): ?DateTimeInterface
    {
        return $this->fecha;
    }

    /**
     * @param DateTimeInterface|null $fecha
     */
    public function setFecha(?DateTimeInterface $fecha): void
    {
        $this->fecha = $fecha;
    }

    /**
     * @return int|null
     */
    public function getRegistros(): ?int
    {
        return $this->registros;
    }

    /**
     * @param int|null $registros
     */
    public function setRegistros(?int $registros): void
    {
        $this->registros = $registros;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaCreacionCdr(): ?DateTimeInterface
    {
        return $this->fechaCreacionCdr;
    }

    /**
     * @param DateTimeInterface|null $fechaCreacionCdr
     */
    public function setFechaCreacionCdr(?DateTimeInterface $fechaCreacionCdr): void
    {
        $this->fechaCreacionCdr = $fechaCreacionCdr;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaConversionCsv(): ?DateTimeInterface
    {
        return $this->fechaConversionCsv;
    }

    /**
     * @param DateTimeInterface|null $fechaConversionCsv
     */
    public function setFechaConversionCsv(?DateTimeInterface $fechaConversionCsv): void
    {
        $this->fechaConversionCsv = $fechaConversionCsv;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaInicioProceso(): ?DateTimeInterface
    {
        return $this->fechaInicioProceso;
    }

    /**
     * @param DateTimeInterface|null $fechaInicioProceso
     */
    public function setFechaInicioProceso(?DateTimeInterface $fechaInicioProceso): void
    {
        $this->fechaInicioProceso = $fechaInicioProceso;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getFechaFinProceso(): ?DateTimeInterface
    {
        return $this->fechaFinProceso;
    }

    /**
     * @param DateTimeInterface|null $fechaFinProceso
     */
    public function setFechaFinProceso(?DateTimeInterface $fechaFinProceso): void
    {
        $this->fechaFinProceso = $fechaFinProceso;
    }

    /**
     * @return int|null
     */
    public function getTotalFilasCsv(): ?int
    {
        return $this->totalFilasCsv;
    }

    /**
     * @param int|null $totalFilasCsv
     */
    public function setTotalFilasCsv(?int $totalFilasCsv): void
    {
        $this->totalFilasCsv = $totalFilasCsv;
    }

    /**
     * @return int|null
     */
    public function getTotalFilasInsertadas(): ?int
    {
        return $this->totalFilasInsertadas;
    }

    /**
     * @param int|null $totalFilasInsertadas
     */
    public function setTotalFilasInsertadas(?int $totalFilasInsertadas): void
    {
        $this->totalFilasInsertadas = $totalFilasInsertadas;
    }

    // Getters and Setters


}