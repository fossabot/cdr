<?php

declare(strict_types=1);


namespace Core\InputFilter;

class CommonRegexPatterns
{
    public const ADDRESS_REGEXP = '/^[a-zA-Zá-úÁ-Úä-Ü0-9ñÑ.,\-\' ]*$/';
    public const BRAND_NAME_REGEXP = '/^[0-9a-zA-Zá-úÁ-Úä-ÜñÑ\-\' ]*$/';
    public const CARGO_REGEXP = '/^[a-zA-Zá-úÁ-Úä-ÜñÑ0-9.\- ]*$/';
    public const CATEGORY_REGEXP = '/^[0-9a-zA-Zá-úÁ-Úä-üÄ-ÜñÑ\-\' ]*$/';
    public const CELLPHONE_REGEXP = '/^[0-9]*$/';
    public const CODE_PATTERN = '/^[a-zA-Z0-9_]*$/';
    public const COLOR_PATTERN = '/^#[a-fA-F0-9]*$/';
    public const CONTENT_REGEXP = '/^[a-zA-Zá-úÁ-Úä-Ü0-9ñÑ,\/\-\(\)!.\:\n\r ]*$/';
    public const COUNTRY_CODE_REGEXP = '/^\+\d{1,3}$/';

    public const FILE_NAME = '/^[a-zA-Z0-9_\-\.]+$/';
    public const HTML_ALLOW_PATTERN = '/^[a-zA-Zá-úÁ-Úä-üÄ-ÜñÑ0-9:\¿\?%.,+&;!¡=\-\'"<>\/\\\\(\)|_’\%\n\r ]*$/';
    public const NAMES_REGEXP = '/^[a-zA-Zá-úÁ-Úä-ÜñÑ\-\' ]*$/';
    public const PASSWORD_REGEXP = '/^[a-zA-Z0-9$@.\-\' ]*$/';
    public const PRODUCT_REGEXP = '/^[0-9a-zA-Zá-úÁ-Úä-ÜñÑ\-\' ]*$/';

    public const TITLE_PATTERN = '/^[a-zA-Zá-úÁ-Úä-ÜñÑ0-9\-\'\"_@\,\:\¿\?\¡\!;\(\)\. ]*$/';
    public const USERNAME_PATTERN = '/^[a-zA-Zá-úÁ-Úä-ÜñÑ0-9\-\'_@. ]*$/';
    public const USERNAME_REGEXP = '/^[a-zA-Z0-9@.\-\' ]*$/';
    public const UUID_REGEXP = '{uuid:[0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12}}';
}

