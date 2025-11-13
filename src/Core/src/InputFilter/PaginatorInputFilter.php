<?php

declare(strict_types=1);

namespace Core\InputFilter;

class PaginatorInputFilter extends BaseInputFilter
{
    use IntegerValidatorTrait;
    use SqlObjectNameValidatorTrait;
    use StringValidatorTrait;
    use JsonValidatorTrait;

    public const COLUMNS = 'columns';

    public const ORDER = 'order';

    public const LIMIT = 'limit';
    public const PAGE = 'page';
    public const FILTER = 'filter';

    protected string $singularMessageTemplate = 'field %s invalid.';

    protected string $filterRegex = '/^[0-9a-zA-Zá-úÁ-Úä-ÜñÑ,\- ]*$/';

    public function init()
    {
        $this->addSqlObject(self::COLUMNS);
        $this->addSqlObject(self::ORDER);
        $this->addInteger(self::LIMIT, true, 0, 200);
        $this->addInteger(self::PAGE, true, 0, 100);
        $this->addJson(self::FILTER, true);
    }

    public function getFilterRegex(): string
    {
        return $this->filterRegex;
    }

    public function setFilterRegex(string $filterRegex): void
    {
        $this->filterRegex = $filterRegex;
    }
}
