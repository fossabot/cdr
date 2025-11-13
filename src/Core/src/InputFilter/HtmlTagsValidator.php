<?php

namespace Core\InputFilter;

use Laminas\Stdlib\ErrorHandler;
use Laminas\Validator\AbstractValidator;
use Laminas\Validator\Exception\InvalidArgumentException;

class HtmlTagsValidator extends AbstractValidator
{
    public const INVALID = 'invalid';
    public const TAG_NOT_ALLOWED = 'tag_not_allowed';

    protected $messageTemplates = [
        self::INVALID => "El Json es invalido",
        self::TAG_NOT_ALLOWED => "Etiqueta inválida %value%",
    ];

    /**
     *
     *
     * @var array
     */
    protected $messageVariables = [
        'tags' => 'tags',
    ];

    protected array $tags = [];

    public function __construct($options = [])
    {
        if (!is_array($options)) {
            throw new InvalidArgumentException('Invalid options provided to constructor');
        }

        if (empty($options['tags'])) {
            $options['tags'] = [
                'p',
                'strong',
                'i',
                'img',
                'h1',
                'h2',
                'h3',
                'h4',
                'h5',
                'h6',
                'h7',
                'div',
                'figure',
                'iframe',
                'blockquote',
                'table',
                'thead',
                'tbody',
                'th',
                'tr',
                'td',
                'oembed',
                'br',
                'span',
            ];
        }
        $this->setTags($options['tags']);
        unset($options['tags']);
        parent::__construct($options);
    }

    public function isValid($value): bool
    {
        $this->setValue($value);
        $results = preg_match_all('~<([^/][^>]*?)>~', $value, $matches, PREG_PATTERN_ORDER);

        $tagsAllowed = $this->getTags();
        $tagsUnique = array_unique($matches[1]);
        ErrorHandler::start();
        foreach ($tagsUnique as $tagValue) {
            $realTag = $this->getTag($tagValue);
            if (!in_array($realTag, $tagsAllowed)) {
                $message = sprintf('Etiqueta HTML no permitida (%s)', $tagValue);
                $this->setMessage($message, self::TAG_NOT_ALLOWED);
                $this->error(self::TAG_NOT_ALLOWED);
                return false;
            }
        }
        ErrorHandler::stop();

        return true;
    }

    /**
     * @return array<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @param array|mixed $tags
     */
    public function setTags(mixed $tags): void
    {
        $this->tags = $tags;
    }

    public function getTag($value): bool|string
    {
        $parts = explode(' ', $value);
        return current($parts);
    }
}
