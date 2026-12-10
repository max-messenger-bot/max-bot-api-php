<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Exception\MaxSignValidator;

/**
 * Переданная подпись не совпадает с вычисленной.
 */
final class InvalidHashException extends MaxSignValidatorException
{
    public function __construct()
    {
        parent::__construct('Invalid hash.');
    }
}
