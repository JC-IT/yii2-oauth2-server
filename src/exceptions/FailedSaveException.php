<?php
declare(strict_types=1);

namespace JCIT\oauth2\exceptions;

/**
 * Not an HttpException on purpose: the validation errors are internal and must not be exposed to clients.
 * The error handler renders it as a generic 500 when YII_DEBUG is off.
 */
class FailedSaveException extends \RuntimeException
{
    public function __construct(
        private readonly array $errors,
        ?string $message = null,
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message ?? 'Failed saving with errors: ' . json_encode($errors), $code, $previous);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
