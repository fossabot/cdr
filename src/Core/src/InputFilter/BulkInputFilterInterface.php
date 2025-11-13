<?php

namespace Core\InputFilter;

use Laminas\InputFilter\InputFilterAwareInterface;

interface BulkInputFilterInterface extends InputFilterAwareInterface
{
    public function setItemInputFilter($inputFilter);

    public function getItemInputFilter();
}
