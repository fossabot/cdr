<?php

namespace Core\InputFilter;

use Laminas\Validator\AbstractValidator;
use Psr\Http\Message\UploadedFileInterface;

class PdfContentValidator extends AbstractValidator
{
    public const INVALID_CONTENT = 'invalid_content';

    protected $messageTemplates = [
        self::INVALID_CONTENT => "El contenido del archivo no es válido",
    ];

    /**
     * @param UploadedFileInterface $file
     * @return bool
     */
    public function isValid($file)
    {
        $fileInfo = pathinfo($file->getClientFilename());
        $content = $file->getStream()->getContents();
        if (mb_strtolower($fileInfo['extension']) === 'pdf') {
            if (strpos($content, '/JavaScript')) {
                $this->error(self::INVALID_CONTENT);
                return false;
            }
            if (strpos($content, '/JS')) {
                $this->error(self::INVALID_CONTENT);
                return false;
            }
        }

        return true;
    }
}
