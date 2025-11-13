<?php

namespace Core\InputFilter;

use Core\Config\ConfigInterface;
use Laminas\InputFilter\CollectionInputFilter;
use Laminas\InputFilter\InputFilterAwareTrait;

class BulkInputFilter extends BaseInputFilter implements BulkInputFilterInterface
{
    use InputFilterAwareTrait;

    protected mixed $itemInputFilter;

    public function __construct(
        protected ConfigInterface $config
    )
    {
    }

    public function init(): void
    {
        $detailInputFilter = $this->getItemInputFilter();
        $detailInputFilter->init();
        $opcionesCollection = new CollectionInputFilter();
        $opcionesCollection->setInputFilter($detailInputFilter);
        $opcionesCollection->setIsRequired(true);
        $this->add($opcionesCollection, $this->config->getBodyBulkField());
    }

    /**
     * @return mixed
     */
    public function getItemInputFilter(): mixed
    {
        return $this->itemInputFilter;
    }

    /**
     * @param mixed $inputFilter
     */
    public function setItemInputFilter($inputFilter): void
    {
        $this->itemInputFilter = $inputFilter;
    }
}
