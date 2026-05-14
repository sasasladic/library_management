<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a business rule is violated (e.g. illegal loan state transition,
 * book already on loan). Rendered as HTTP 409 by the global exception handler
 * registered in bootstrap/app.php.
 */
class DomainException extends Exception
{
    public function __construct(string $message, int $httpStatus = 409)
    {
        parent::__construct($message, $httpStatus);
    }
}
