<?php

namespace Athonet\CDR\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait DiagnosticTrait
{
    #[ORM\Column(name: 'diagnostics_gsm0408cause', type: 'string', length: 60, nullable: true)]
    private ?string $diagnosticsGsm0408Cause = null;

    #[ORM\Column(name: 'diagnostics_gsm0902maperrorvalue', type: 'string', length: 60, nullable: true)]
    private ?string $diagnosticsGsm0902MapErrorValue = null;

    #[ORM\Column(name: 'diagnostics_itu_tq767cause', type: 'string', length: 60, nullable: true)]
    private ?string $diagnosticsItuTq767Cause = null;

    #[ORM\Column(name: 'diagnostics_networkspecificcause_identifier', type: 'string', length: 60, nullable: true)]
    private ?string $diagnosticsNetworkSpecificCauseIdentifier = null;

    #[ORM\Column(name: 'diagnostics_networkspecificcause_significance', type: 'string', length: 60, nullable: true)]
    private ?string $diagnosticsNetworkSpecificCauseSignificance = null;

    /**
     * @return string|null
     */
    public function getDiagnosticsGsm0408Cause(): ?string
    {
        return $this->diagnosticsGsm0408Cause;
    }

    /**
     * @param string|null $diagnosticsGsm0408Cause
     */
    public function setDiagnosticsGsm0408Cause(?string $diagnosticsGsm0408Cause): void
    {
        $this->diagnosticsGsm0408Cause = $diagnosticsGsm0408Cause;
    }

    /**
     * @return string|null
     */
    public function getDiagnosticsGsm0902MapErrorValue(): ?string
    {
        return $this->diagnosticsGsm0902MapErrorValue;
    }

    /**
     * @param string|null $diagnosticsGsm0902MapErrorValue
     */
    public function setDiagnosticsGsm0902MapErrorValue(?string $diagnosticsGsm0902MapErrorValue): void
    {
        $this->diagnosticsGsm0902MapErrorValue = $diagnosticsGsm0902MapErrorValue;
    }

    /**
     * @return string|null
     */
    public function getDiagnosticsItuTq767Cause(): ?string
    {
        return $this->diagnosticsItuTq767Cause;
    }

    /**
     * @param string|null $diagnosticsItuTq767Cause
     */
    public function setDiagnosticsItuTq767Cause(?string $diagnosticsItuTq767Cause): void
    {
        $this->diagnosticsItuTq767Cause = $diagnosticsItuTq767Cause;
    }

    /**
     * @return string|null
     */
    public function getDiagnosticsNetworkSpecificCauseIdentifier(): ?string
    {
        return $this->diagnosticsNetworkSpecificCauseIdentifier;
    }

    /**
     * @param string|null $diagnosticsNetworkSpecificCauseIdentifier
     */
    public function setDiagnosticsNetworkSpecificCauseIdentifier(?string $diagnosticsNetworkSpecificCauseIdentifier): void
    {
        $this->diagnosticsNetworkSpecificCauseIdentifier = $diagnosticsNetworkSpecificCauseIdentifier;
    }

    /**
     * @return string|null
     */
    public function getDiagnosticsNetworkSpecificCauseSignificance(): ?string
    {
        return $this->diagnosticsNetworkSpecificCauseSignificance;
    }

    /**
     * @param string|null $diagnosticsNetworkSpecificCauseSignificance
     */
    public function setDiagnosticsNetworkSpecificCauseSignificance(?string $diagnosticsNetworkSpecificCauseSignificance): void
    {
        $this->diagnosticsNetworkSpecificCauseSignificance = $diagnosticsNetworkSpecificCauseSignificance;
    }


}