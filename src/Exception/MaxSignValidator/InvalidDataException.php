<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Exception\MaxSignValidator;

/**
 * Данные для проверки подписи некорректны.
 */
final class InvalidDataException extends MaxSignValidatorException
{
    public function __construct()
    {
        parent::__construct('Invalid data.');
    }
}
