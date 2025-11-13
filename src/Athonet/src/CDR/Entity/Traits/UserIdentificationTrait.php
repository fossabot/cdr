<?php

namespace Athonet\CDR\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait UserIdentificationTrait
{
    #[ORM\Column(name: 'servedmsisdn', type: 'string', length: 60)]
    private string $servedMsisdn;

    #[ORM\Column(name: 'servingnodeplmnidentifier', type: 'string', length: 60)]
    private string $servingNodePlmnIdentifier;

    #[ORM\Column(name: 'servedimeisv', type: 'string', length: 60, nullable: true)]
    private ?string $servedImeisv = null;

    #[ORM\Column(name: 'userlocationinformation', type: 'string', length: 60, nullable: true)]
    private ?string $userLocationInformation = null;

    #[ORM\Column(name: 'usercsginformation_csgid', type: 'string', length: 60, nullable: true)]
    private ?string $userCsgInformationCsgId = null;

    #[ORM\Column(name: 'usercsginformation_csgaccessmode', type: 'string', length: 60, nullable: true)]
    private ?string $userCsgInformationCsgAccessMode = null;

    #[ORM\Column(name: 'usercsginformation_csgmembershipindication', type: 'string', length: 60, nullable: true)]
    private ?string $userCsgInformationCsgMembershipIndication = null;

    #[ORM\Column(name: 'imsiunauthenticatedflag', type: 'string', length: 60, nullable: true)]
    private ?string $imsiUnauthenticatedFlag = null;

    /**
     * @param string $servedMsisdn
     */
    public function setServedMsisdn(string $servedMsisdn): void
    {
        $this->servedMsisdn = $servedMsisdn;
    }

    /**
     * @param string $servingNodePlmnIdentifier
     */
    public function setServingNodePlmnIdentifier(string $servingNodePlmnIdentifier): void
    {
        $this->servingNodePlmnIdentifier = $servingNodePlmnIdentifier;
    }

    /**
     * @param string|null $servedImeisv
     */
    public function setServedImeisv(?string $servedImeisv): void
    {
        $this->servedImeisv = $servedImeisv;
    }

    /**
     * @param string|null $userLocationInformation
     */
    public function setUserLocationInformation(?string $userLocationInformation): void
    {
        $this->userLocationInformation = $userLocationInformation;
    }

    /**
     * @param string|null $userCsgInformationCsgId
     */
    public function setUserCsgInformationCsgId(?string $userCsgInformationCsgId): void
    {
        $this->userCsgInformationCsgId = $userCsgInformationCsgId;
    }

    /**
     * @param string|null $userCsgInformationCsgAccessMode
     */
    public function setUserCsgInformationCsgAccessMode(?string $userCsgInformationCsgAccessMode): void
    {
        $this->userCsgInformationCsgAccessMode = $userCsgInformationCsgAccessMode;
    }

    /**
     * @param string|null $userCsgInformationCsgMembershipIndication
     */
    public function setUserCsgInformationCsgMembershipIndication(?string $userCsgInformationCsgMembershipIndication): void
    {
        $this->userCsgInformationCsgMembershipIndication = $userCsgInformationCsgMembershipIndication;
    }

    /**
     * @param string|null $imsiUnauthenticatedFlag
     */
    public function setImsiUnauthenticatedFlag(?string $imsiUnauthenticatedFlag): void
    {
        $this->imsiUnauthenticatedFlag = $imsiUnauthenticatedFlag;
    }


}