<?php

declare(strict_types=1);

namespace Kirimwa\Exception;

/**
 * Thrown for any non-2xx response, or when the transport itself fails.
 *
 * `getStatusCode()` is the HTTP status (0 for a network error),
 * `getErrorCode()` the API code where the API sends one (note: a 429 rate-limit
 * response has no code), and `getDetails()` the extra payload a 402 quota error
 * carries.
 */
class ApiException extends \RuntimeException
{
    private ?string $errorCode;
    /** @var mixed */
    private $details;

    /**
     * @param mixed $details
     */
    public function __construct(string $message, int $status = 0, ?string $errorCode = null, $details = null)
    {
        parent::__construct($message, $status);
        $this->errorCode = $errorCode;
        $this->details = $details;
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * @return mixed
     */
    public function getDetails()
    {
        return $this->details;
    }
}
