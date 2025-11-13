<?php
declare(strict_types=1);

namespace Core\Service;

use Exception;
use InvalidArgumentException;
use Laminas\Mail\Message;
use Laminas\Mail\Transport\Exception\RuntimeException as SmtpException;
use Laminas\Mail\Transport\Smtp;
use Laminas\Mail\Transport\SmtpOptions;
use Laminas\Mime\Message as MimeMessage;
use Laminas\Mime\Mime;
use Laminas\Mime\Part as MimePart;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

class EmailService
{
    private readonly Smtp $transport;
    private readonly array $emailConfig;

    /**
     * @param LoggerInterface $logger
     * @param array $config Debe contener una clave 'email' con la configuración SMTP
     * @throws InvalidArgumentException
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array           $config
    )
    {
        if (!isset($this->config['email'])) {
            throw new InvalidArgumentException('La configuración de email es requerida');
        }

        $this->emailConfig = $this->config['email'];
        $this->validateSmtpConfig();
        $this->initializeTransport();
    }

    /**
     * Valida la configuración SMTP requerida
     * @throws InvalidArgumentException
     */
    private function validateSmtpConfig(): void
    {
        if (!isset($this->emailConfig['smtp']) || !is_array($this->emailConfig['smtp'])) {
            throw new InvalidArgumentException('La configuración SMTP es requerida');
        }

        if (!isset($this->emailConfig['default_from'])) {
            throw new InvalidArgumentException('La dirección de email por defecto (default_from) es requerida');
        }

        $requiredSmtpFields = ['host', 'port', 'connection_class', 'connection_config'];
        foreach ($requiredSmtpFields as $field) {
            if (!isset($this->emailConfig['smtp'][$field])) {
                throw new InvalidArgumentException("El campo SMTP '$field' es requerido");
            }
        }

        $requiredConfigFields = ['username', 'password', 'ssl'];
        foreach ($requiredConfigFields as $field) {
            if (!isset($this->emailConfig['smtp']['connection_config'][$field])) {
                throw new InvalidArgumentException("El campo connection_config '$field' es requerido");
            }
        }

        if (!is_numeric($this->emailConfig['smtp']['port'])) {
            throw new InvalidArgumentException('El puerto SMTP debe ser un número');
        }
    }

    /**
     * Inicializa el transporte SMTP
     */
    private function initializeTransport(): void
    {
        $options = [
            'name' => $this->emailConfig['smtp']['host'],
            'host' => $this->emailConfig['smtp']['host'],
            'port' => (int)$this->emailConfig['smtp']['port'],
            'connection_class' => $this->emailConfig['smtp']['connection_class'],
            'connection_config' => $this->emailConfig['smtp']['connection_config']
        ];

        $this->transport = new Smtp(new SmtpOptions($options));
    }

    /**
     * Envía un email con contenido HTML
     */
    public function sendHtml(
        string $to,
        string $subject,
        string $htmlBody,
        array  $attachments = [],
        array  $options = []
    ): void
    {
        $options['isHtml'] = true;
        $this->send($to, $subject, $htmlBody, $attachments, $options);
    }

    /**
     * Envía un email
     *
     * @param string $to Dirección de correo del destinatario
     * @param string $subject Asunto del correo
     * @param string $body Cuerpo del correo (puede ser HTML o texto plano)
     * @param array $attachments Lista de rutas de archivos para adjuntar
     * @param array $options Opciones adicionales (cc, bcc, replyTo, from, isHtml, priority)
     * @throws RuntimeException Si hay un error al enviar el correo
     */
    public function send(
        string $to,
        string $subject,
        string $body,
        array  $attachments = [],
        array  $options = []
    ): void
    {
        try {
            $this->validateEmailAddress($to);
            $message = $this->createMessage($to, $subject, $body, $options);

            if (!empty($attachments)) {
                $this->addAttachments($message, $attachments);
            }

            // Intentar enviar con timeout y retry
            $this->sendWithRetry($message);

            $this->logger->info('Email enviado exitosamente', [
                'to' => $to,
                'subject' => $subject
            ]);
        } catch (Throwable $e) {
            $detailedError = $this->getDetailedError($e);
            $this->logger->error('Error al enviar email', [
                'to' => $to,
                'subject' => $subject,
                'error' => $detailedError
            ]);
            throw new RuntimeException($detailedError, $e->getCode(), $e);
        }
    }

    /**
     * Valida una dirección de correo electrónico
     * @throws InvalidArgumentException
     */
    private function validateEmailAddress(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Dirección de correo inválida: $email");
        }
    }

    private function createMessage(string $to, string $subject, string $body, array $options): Message
    {
        $message = new Message();

        // Configuramos primero los headers básicos
        $message->setTo($to)
            ->setSubject($subject)
            ->setFrom($options['from'] ?? $this->emailConfig['default_from']);

        // Creamos el cuerpo del mensaje con su parte MIME
        $mimePart = new MimePart($body);
        $mimePart->type = isset($options['isHtml']) && $options['isHtml'] ? 'text/html' : 'text/plain';
        $mimePart->charset = 'utf-8';
        $mimePart->encoding = Mime::ENCODING_QUOTEDPRINTABLE;

        $mimeMessage = new MimeMessage();
        $mimeMessage->setParts([$mimePart]);

        // Establecemos el cuerpo
        $message->setBody($mimeMessage);

        // Manejamos los headers adicionales
        $this->setAdditionalHeaders($message, $options);

        return $message;
    }

    /**
     * Establece headers adicionales del mensaje
     */

    private function setAdditionalHeaders(Message $message, array $options): void
    {
        // CC
        if (!empty($options['cc'])) {
            if (is_array($options['cc'])) {
                foreach ($options['cc'] as $cc) {
                    $this->validateEmailAddress($cc);
                }
            } else {
                $this->validateEmailAddress($options['cc']);
            }
            $message->setCc($options['cc']);
        }

        // BCC
        if (!empty($options['bcc'])) {
            if (is_array($options['bcc'])) {
                foreach ($options['bcc'] as $bcc) {
                    $this->validateEmailAddress($bcc);
                }
            } else {
                $this->validateEmailAddress($options['bcc']);
            }
            $message->setBcc($options['bcc']);
        }

        // Reply-To
        if (!empty($options['replyTo'])) {
            $this->validateEmailAddress($options['replyTo']);
            $message->setReplyTo($options['replyTo']);
        }

        // No establecemos el Content-Type aquí, ya que se maneja implícitamente
        // a través del MimeMessage
    }

    /**
     * Valida múltiples direcciones de correo
     * @throws InvalidArgumentException
     */


    private function addAttachments(Message $message, array $attachments): void
    {
        if (empty($attachments)) {
            return;
        }

        $bodyParts = [];

        // Obtenemos el cuerpo actual y sus partes
        $currentBody = $message->getBody();
        if ($currentBody instanceof MimeMessage) {
            $bodyParts = $currentBody->getParts();
        }

        // Agregamos los adjuntos como nuevas partes
        foreach ($attachments as $attachment) {
            if (!file_exists($attachment)) {
                throw new RuntimeException("El archivo adjunto no existe: $attachment");
            }

            $attachmentContent = file_get_contents($attachment);
            if ($attachmentContent === false) {
                throw new RuntimeException("No se pudo leer el archivo adjunto: $attachment");
            }

            $attachmentPart = new MimePart($attachmentContent);
            $attachmentPart->type = mime_content_type($attachment) ?: 'application/octet-stream';
            $attachmentPart->filename = basename($attachment);
            $attachmentPart->disposition = 'attachment';
            $attachmentPart->encoding = 'base64';

            $bodyParts[] = $attachmentPart;
        }

        // Creamos un nuevo mensaje MIME con todas las partes
        $newMimeMessage = new MimeMessage();
        $newMimeMessage->setParts($bodyParts);

        // Actualizamos el cuerpo del mensaje
        $message->setBody($newMimeMessage);
    }

    /**
     * @throws Exception
     */
    private function sendWithRetry(Message $message, int $maxRetries = 2): void
    {
        $lastException = null;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $this->transport->send($message);
                return;
            } catch (SmtpException $e) {
                $lastException = $e;
                $attempt++;

                if ($this->shouldRetry($e) && $attempt < $maxRetries) {
                    // Esperar antes de reintentar (backoff exponencial)
                    usleep(pow(2, $attempt) * 100000); // 200ms, 400ms
                    continue;
                }
                break;
            }
        }

        if ($lastException) {
            throw $lastException;
        }
    }

    private function shouldRetry(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());
        $retryableErrors = [
            'timeout',
            'timed out',
            'connection refused',
            'could not read',
            'temporary failure',
            '4.4.2',
            '4.3.0'
        ];

        foreach ($retryableErrors as $error) {
            if (str_contains($message, $error)) {
                return true;
            }
        }

        return false;
    }

    private function getDetailedError(Throwable $e): string
    {
        $message = $e->getMessage();

        // Si es un error SMTP, añadir más contexto
        if ($e instanceof SmtpException) {
            $details = [];

            // Verificar conectividad básica
            if (!$this->checkBasicConnectivity($this->emailConfig['smtp']['host'])) {
                $details[] = "No hay conectividad con el servidor";
            }

            // Verificar puerto
            if (!$this->checkPort($this->emailConfig['smtp']['host'], $this->emailConfig['smtp']['port'])) {
                $details[] = "Puerto {$this->emailConfig['smtp']['port']} no accesible";
            }

            if (!empty($details)) {
                $message .= " (" . implode(", ", $details) . ")";
            }
        }

        return $message;
    }

    private function checkBasicConnectivity(string $host): bool
    {
        return checkdnsrr($host, 'MX') || checkdnsrr($host, 'A');
    }

    private function checkPort(string $host, int $port): bool
    {
        $fp = @fsockopen($host, $port, $errno, $errstr, 5);
        if ($fp) {
            fclose($fp);
            return true;
        }
        return false;
    }

    /**
     * Envía un email a múltiples destinatarios
     */
    public function sendMultiple(
        array  $recipients,
        string $subject,
        string $body,
        array  $attachments = [],
        array  $options = []
    ): void
    {
        foreach ($recipients as $recipient) {
            $this->validateEmailAddress($recipient);
            $this->send($recipient, $subject, $body, $attachments, $options);
        }
    }

    /**
     * Crea una parte MIME para un archivo adjunto a partir de su ruta
     * @throws RuntimeException
     */
    private function createAttachmentFromPath(string $path): MimePart
    {
        if (!file_exists($path)) {
            throw new RuntimeException("El archivo no existe: $path");
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException("No se pudo leer el archivo: $path");
        }

        $part = new MimePart($content);
        $part->filename = basename($path);
        $part->type = $this->getMimeType($path);
        $part->disposition = 'attachment';
        $part->encoding = 'base64';

        return $part;
    }

    /**
     * Obtiene el tipo MIME de un archivo
     */
    private function getMimeType(string $path): string
    {
        $mimeType = mime_content_type($path);
        return $mimeType ?: 'application/octet-stream';
    }

    /**
     * Crea una parte MIME para un archivo adjunto a partir de un array de datos
     * @throws InvalidArgumentException
     */
    private function createAttachmentFromArray(array $attachment): MimePart
    {
        if (!isset($attachment['content'], $attachment['filename'])) {
            throw new InvalidArgumentException(
                'El adjunto debe contener las claves "content" y "filename"'
            );
        }

        $part = new MimePart($attachment['content']);
        $part->filename = $attachment['filename'];
        $part->type = $attachment['type'] ?? 'application/octet-stream';
        $part->disposition = 'attachment';
        $part->encoding = 'base64';

        return $part;
    }
}