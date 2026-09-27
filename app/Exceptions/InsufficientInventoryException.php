<?php

namespace App\Exceptions;

use Exception;

class InsufficientInventoryException extends Exception
{
    public function __construct(
        public array $shortages = [],
        string $message = 'Insufficient inventory to prepare this recipe.'
    ) {
        parent::__construct($message);
    }

    public function getShortages(): array
    {
        return $this->shortages;
    }
}
