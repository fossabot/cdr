<?php

namespace Athonet\CDR\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait NetworkAddressTrait
{
    // Gateway Address fields
    #[ORM\Column(name: 'gwaddress', type: 'string', length: 60)]
    private string $gwAddress;

    #[ORM\Column(name: 'gwaddress_ipbinv4address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressIpBinV4Address = null;

    #[ORM\Column(name: 'gwaddress_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressIpBinV6Address = null;

    #[ORM\Column(name: 'gwaddress_ipbinv6addresswithprefix_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressIpBinV6AddressWithPrefixIpBinV6Address = null;

    #[ORM\Column(name: 'gwaddress_ipbinv6addresswithprefix_pdpaddressprefixlength', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength = null;

    #[ORM\Column(name: 'gwaddress_iptextv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressIpTextV6Address = null;

    // Gateway Address Used fields
    #[ORM\Column(name: 'gwaddressused_ipbinaryaddress_ipbinv4address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressUsedIpBinaryAddressIpBinV4Address = null;

    #[ORM\Column(name: 'gwaddressused_ipbinaryaddress_ipbinv6address_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address = null;

    #[ORM\Column(name: 'gwaddressused_ipbinv6addresswithprefix_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address = null;

    #[ORM\Column(name: 'gwaddressused_ipbinv6addresswithprefix_pdpaddressprefixlength', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength = null;

    #[ORM\Column(name: 'gwaddressused_iptextrepresentedaddress_iptextv4address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressUsedIpTextRepresentedAddressIpTextV4Address = null;

    #[ORM\Column(name: 'gwaddressused_iptextrepresentedaddress_iptextv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwAddressUsedIpTextRepresentedAddressIpTextV6Address = null;

    // Serving Node Address fields
    #[ORM\Column(name: 'servingnodeaddress', type: 'string', length: 60)]
    private string $servingNodeAddress;

    #[ORM\Column(name: 'servingnodeaddress_ipbinv4address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeAddressIpBinV4Address = null;

    #[ORM\Column(name: 'servingnodeaddress_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeAddressIpBinV6Address = null;

    #[ORM\Column(name: 'servingnodeaddress_ipbinv6addresswithprefix_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address = null;

    #[ORM\Column(name: 'servingnodeaddress_ipbinv6adwithprefix_pdpadprefixlength', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength = null;

    #[ORM\Column(name: 'servingnodeaddress_iptextrepresentedaddress_iptextv6address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeAddressIpTextRepresentedAddressIpTextV6Address = null;

    // Serving Node IPv6 Address fields
    #[ORM\Column(name: 'servingnodeipv6address_ipbinaryaddress_ipbinv4address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeIpv6AddressIpBinaryAddressIpBinV4Address = null;

    #[ORM\Column(name: 'servingnodeipv6address_ipbinaryad_ipbinv6ad_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address = null;

    #[ORM\Column(name: 'servingnodeipv6address_ipbinv6addresswithprefix_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address = null;

    #[ORM\Column(name: 'servingnodeipv6address_ipbinv6adwithprefix_pdpadprefixlength', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength = null;

    #[ORM\Column(name: 'servingnodeipv6address_iptextrepresentedaddress_iptextv4address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address = null;

    #[ORM\Column(name: 'servingnodeipv6address_iptextrepresentedaddress_iptextv6address', type: 'string', length: 60, nullable: true)]
    private ?string $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address = null;

    // Other Network fields
    #[ORM\Column(name: 'accesspointnameni', type: 'string', length: 60)]
    private string $accessPointNameNI;

    #[ORM\Column(name: 'servingnodetype', type: 'string', length: 60)]
    private string $servingNodeType;

    #[ORM\Column(name: 'gwplmnidentifier', type: 'string', length: 60, nullable: true)]
    private ?string $gwPlmnIdentifier = null;

    // Gateway IPv6 Address Used fields
    #[ORM\Column(name: 'gwipv6addressused_ipbinaryaddress_ipbinv4address', type: 'string', length: 60, nullable: true)]
    private ?string $gwIpv6AddressUsedIpBinaryAddressIpBinV4Address = null;

    #[ORM\Column(name: 'gwipv6addressused_ipbinaryaddress_ipbinv6address_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address = null;

    #[ORM\Column(name: 'gwipv6addressused_ipbinv6addresswithprefix_ipbinv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address = null;

    #[ORM\Column(name: 'gwipv6addressused_ipbinv6adwithprefix_pdpadprefixlength', type: 'string', length: 60, nullable: true)]
    private ?string $gwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength = null;

    #[ORM\Column(name: 'gwipv6addressused_iptextrepresentedaddress_iptextv4address', type: 'string', length: 60, nullable: true)]
    private ?string $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address = null;

    #[ORM\Column(name: 'gwipv6addressused_iptextrepresentedaddress_iptextv6address', type: 'string', length: 60, nullable: true)]
    private ?string $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address = null;

    /**
     * @return string
     */
    public function getGwAddress(): string
    {
        return $this->gwAddress;
    }

    /**
     * @param string $gwAddress
     */
    public function setGwAddress(string $gwAddress): void
    {
        $this->gwAddress = $gwAddress;
    }

    /**
     * @return string|null
     */
    public function getGwAddressIpBinV4Address(): ?string
    {
        return $this->gwAddressIpBinV4Address;
    }

    /**
     * @param string|null $gwAddressIpBinV4Address
     */
    public function setGwAddressIpBinV4Address(?string $gwAddressIpBinV4Address): void
    {
        $this->gwAddressIpBinV4Address = $gwAddressIpBinV4Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressIpBinV6Address(): ?string
    {
        return $this->gwAddressIpBinV6Address;
    }

    /**
     * @param string|null $gwAddressIpBinV6Address
     */
    public function setGwAddressIpBinV6Address(?string $gwAddressIpBinV6Address): void
    {
        $this->gwAddressIpBinV6Address = $gwAddressIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressIpBinV6AddressWithPrefixIpBinV6Address(): ?string
    {
        return $this->gwAddressIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @param string|null $gwAddressIpBinV6AddressWithPrefixIpBinV6Address
     */
    public function setGwAddressIpBinV6AddressWithPrefixIpBinV6Address(?string $gwAddressIpBinV6AddressWithPrefixIpBinV6Address): void
    {
        $this->gwAddressIpBinV6AddressWithPrefixIpBinV6Address = $gwAddressIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength(): ?string
    {
        return $this->gwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength;
    }

    /**
     * @param string|null $gwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength
     */
    public function setGwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength(?string $gwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength): void
    {
        $this->gwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength = $gwAddressIpBinV6AddressWithPrefixPdpAddressPrefixLength;
    }

    /**
     * @return string|null
     */
    public function getGwAddressIpTextV6Address(): ?string
    {
        return $this->gwAddressIpTextV6Address;
    }

    /**
     * @param string|null $gwAddressIpTextV6Address
     */
    public function setGwAddressIpTextV6Address(?string $gwAddressIpTextV6Address): void
    {
        $this->gwAddressIpTextV6Address = $gwAddressIpTextV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressUsedIpBinaryAddressIpBinV4Address(): ?string
    {
        return $this->gwAddressUsedIpBinaryAddressIpBinV4Address;
    }

    /**
     * @param string|null $gwAddressUsedIpBinaryAddressIpBinV4Address
     */
    public function setGwAddressUsedIpBinaryAddressIpBinV4Address(?string $gwAddressUsedIpBinaryAddressIpBinV4Address): void
    {
        $this->gwAddressUsedIpBinaryAddressIpBinV4Address = $gwAddressUsedIpBinaryAddressIpBinV4Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address(): ?string
    {
        return $this->gwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address;
    }

    /**
     * @param string|null $gwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address
     */
    public function setGwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address(?string $gwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address): void
    {
        $this->gwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address = $gwAddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address(): ?string
    {
        return $this->gwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @param string|null $gwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address
     */
    public function setGwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address(?string $gwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address): void
    {
        $this->gwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address = $gwAddressUsedIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength(): ?string
    {
        return $this->gwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength;
    }

    /**
     * @param string|null $gwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength
     */
    public function setGwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength(?string $gwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength): void
    {
        $this->gwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength = $gwAddressUsedIpBinV6AddressWithPrefixPdpAddressPrefixLength;
    }

    /**
     * @return string|null
     */
    public function getGwAddressUsedIpTextRepresentedAddressIpTextV4Address(): ?string
    {
        return $this->gwAddressUsedIpTextRepresentedAddressIpTextV4Address;
    }

    /**
     * @param string|null $gwAddressUsedIpTextRepresentedAddressIpTextV4Address
     */
    public function setGwAddressUsedIpTextRepresentedAddressIpTextV4Address(?string $gwAddressUsedIpTextRepresentedAddressIpTextV4Address): void
    {
        $this->gwAddressUsedIpTextRepresentedAddressIpTextV4Address = $gwAddressUsedIpTextRepresentedAddressIpTextV4Address;
    }

    /**
     * @return string|null
     */
    public function getGwAddressUsedIpTextRepresentedAddressIpTextV6Address(): ?string
    {
        return $this->gwAddressUsedIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @param string|null $gwAddressUsedIpTextRepresentedAddressIpTextV6Address
     */
    public function setGwAddressUsedIpTextRepresentedAddressIpTextV6Address(?string $gwAddressUsedIpTextRepresentedAddressIpTextV6Address): void
    {
        $this->gwAddressUsedIpTextRepresentedAddressIpTextV6Address = $gwAddressUsedIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @return string
     */
    public function getServingNodeAddress(): string
    {
        return $this->servingNodeAddress;
    }

    /**
     * @param string $servingNodeAddress
     */
    public function setServingNodeAddress(string $servingNodeAddress): void
    {
        $this->servingNodeAddress = $servingNodeAddress;
    }

    /**
     * @return string|null
     */
    public function getServingNodeAddressIpBinV4Address(): ?string
    {
        return $this->servingNodeAddressIpBinV4Address;
    }

    /**
     * @param string|null $servingNodeAddressIpBinV4Address
     */
    public function setServingNodeAddressIpBinV4Address(?string $servingNodeAddressIpBinV4Address): void
    {
        $this->servingNodeAddressIpBinV4Address = $servingNodeAddressIpBinV4Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeAddressIpBinV6Address(): ?string
    {
        return $this->servingNodeAddressIpBinV6Address;
    }

    /**
     * @param string|null $servingNodeAddressIpBinV6Address
     */
    public function setServingNodeAddressIpBinV6Address(?string $servingNodeAddressIpBinV6Address): void
    {
        $this->servingNodeAddressIpBinV6Address = $servingNodeAddressIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address(): ?string
    {
        return $this->servingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @param string|null $servingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address
     */
    public function setServingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address(?string $servingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address): void
    {
        $this->servingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address = $servingNodeAddressIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength(): ?string
    {
        return $this->servingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength;
    }

    /**
     * @param string|null $servingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength
     */
    public function setServingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength(?string $servingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength): void
    {
        $this->servingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength = $servingNodeAddressIpBinV6AdWithPrefixPdpAdPrefixLength;
    }

    /**
     * @return string|null
     */
    public function getServingNodeAddressIpTextRepresentedAddressIpTextV6Address(): ?string
    {
        return $this->servingNodeAddressIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @param string|null $servingNodeAddressIpTextRepresentedAddressIpTextV6Address
     */
    public function setServingNodeAddressIpTextRepresentedAddressIpTextV6Address(?string $servingNodeAddressIpTextRepresentedAddressIpTextV6Address): void
    {
        $this->servingNodeAddressIpTextRepresentedAddressIpTextV6Address = $servingNodeAddressIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeIpv6AddressIpBinaryAddressIpBinV4Address(): ?string
    {
        return $this->servingNodeIpv6AddressIpBinaryAddressIpBinV4Address;
    }

    /**
     * @param string|null $servingNodeIpv6AddressIpBinaryAddressIpBinV4Address
     */
    public function setServingNodeIpv6AddressIpBinaryAddressIpBinV4Address(?string $servingNodeIpv6AddressIpBinaryAddressIpBinV4Address): void
    {
        $this->servingNodeIpv6AddressIpBinaryAddressIpBinV4Address = $servingNodeIpv6AddressIpBinaryAddressIpBinV4Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address(): ?string
    {
        return $this->servingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address;
    }

    /**
     * @param string|null $servingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address
     */
    public function setServingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address(?string $servingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address): void
    {
        $this->servingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address = $servingNodeIpv6AddressIpBinaryAdIpBinV6AdIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address(): ?string
    {
        return $this->servingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @param string|null $servingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address
     */
    public function setServingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address(?string $servingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address): void
    {
        $this->servingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address = $servingNodeIpv6AddressIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength(): ?string
    {
        return $this->servingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength;
    }

    /**
     * @param string|null $servingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength
     */
    public function setServingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength(?string $servingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength): void
    {
        $this->servingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength = $servingNodeIpv6AddressIpBinV6AdWithPrefixPdpAdPrefixLength;
    }

    /**
     * @return string|null
     */
    public function getServingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address(): ?string
    {
        return $this->servingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address;
    }

    /**
     * @param string|null $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address
     */
    public function setServingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address(?string $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address): void
    {
        $this->servingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address = $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV4Address;
    }

    /**
     * @return string|null
     */
    public function getServingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address(): ?string
    {
        return $this->servingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @param string|null $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address
     */
    public function setServingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address(?string $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address): void
    {
        $this->servingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address = $servingNodeIpv6AddressIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @return string
     */
    public function getAccessPointNameNI(): string
    {
        return $this->accessPointNameNI;
    }

    /**
     * @param string $accessPointNameNI
     */
    public function setAccessPointNameNI(string $accessPointNameNI): void
    {
        $this->accessPointNameNI = $accessPointNameNI;
    }

    /**
     * @return string
     */
    public function getServingNodeType(): string
    {
        return $this->servingNodeType;
    }

    /**
     * @param string $servingNodeType
     */
    public function setServingNodeType(string $servingNodeType): void
    {
        $this->servingNodeType = $servingNodeType;
    }

    /**
     * @return string|null
     */
    public function getGwPlmnIdentifier(): ?string
    {
        return $this->gwPlmnIdentifier;
    }

    /**
     * @param string|null $gwPlmnIdentifier
     */
    public function setGwPlmnIdentifier(?string $gwPlmnIdentifier): void
    {
        $this->gwPlmnIdentifier = $gwPlmnIdentifier;
    }

    /**
     * @return string|null
     */
    public function getGwIpv6AddressUsedIpBinaryAddressIpBinV4Address(): ?string
    {
        return $this->gwIpv6AddressUsedIpBinaryAddressIpBinV4Address;
    }

    /**
     * @param string|null $gwIpv6AddressUsedIpBinaryAddressIpBinV4Address
     */
    public function setGwIpv6AddressUsedIpBinaryAddressIpBinV4Address(?string $gwIpv6AddressUsedIpBinaryAddressIpBinV4Address): void
    {
        $this->gwIpv6AddressUsedIpBinaryAddressIpBinV4Address = $gwIpv6AddressUsedIpBinaryAddressIpBinV4Address;
    }

    /**
     * @return string|null
     */
    public function getGwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address(): ?string
    {
        return $this->gwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address;
    }

    /**
     * @param string|null $gwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address
     */
    public function setGwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address(?string $gwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address): void
    {
        $this->gwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address = $gwIpv6AddressUsedIpBinaryAddressIpBinV6AddressIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address(): ?string
    {
        return $this->gwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @param string|null $gwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address
     */
    public function setGwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address(?string $gwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address): void
    {
        $this->gwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address = $gwIpv6AddressUsedIpBinV6AddressWithPrefixIpBinV6Address;
    }

    /**
     * @return string|null
     */
    public function getGwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength(): ?string
    {
        return $this->gwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength;
    }

    /**
     * @param string|null $gwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength
     */
    public function setGwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength(?string $gwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength): void
    {
        $this->gwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength = $gwIpv6AddressUsedIpBinV6AdWithPrefixPdpAdPrefixLength;
    }

    /**
     * @return string|null
     */
    public function getGwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address(): ?string
    {
        return $this->gwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address;
    }

    /**
     * @param string|null $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address
     */
    public function setGwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address(?string $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address): void
    {
        $this->gwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address = $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV4Address;
    }

    /**
     * @return string|null
     */
    public function getGwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address(): ?string
    {
        return $this->gwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address;
    }

    /**
     * @param string|null $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address
     */
    public function setGwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address(?string $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address): void
    {
        $this->gwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address = $gwIpv6AddressUsedIpTextRepresentedAddressIpTextV6Address;
    }


}