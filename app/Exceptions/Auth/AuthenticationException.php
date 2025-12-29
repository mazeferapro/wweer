<?php

namespace App\Exceptions\Auth;

/**
 * Thrown when authentication fails.
 */
class AuthenticationException extends AuthException
{
    protected int $statusCode = 401;

    public function __construct(string $message = 'authentication_failed_description')
    {
        parent::__construct($message);
    }

    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
