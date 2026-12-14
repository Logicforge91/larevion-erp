<?php

namespace App\Auth;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Authentication rejection carrying the form field it belongs to and the
 * HTTP status API clients have always received. Web controllers translate
 * it to a validation error on {@see self::$field()}; API controllers abort
 * with the same status and message.
 */
class AuthenticationException extends HttpException
{
    public function __construct(
        int $statusCode,
        string $message,
        private readonly string $field = 'login',
    ) {
        parent::__construct($statusCode, $message);
    }

    public function field(): string
    {
        return $this->field;
    }
}
