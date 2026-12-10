<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Exception\MaxSignValidator;

/**
 * Срок действия данных не подтверждён.
 */
final class DataExpiredException extends MaxSignValidatorException
{
    public function __construct()
    {
        parent::__construct('Data expired.');
    }
}
