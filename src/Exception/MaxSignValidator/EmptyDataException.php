<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Exception\MaxSignValidator;

/**
 * Данные для проверки подписи пусты.
 */
final class EmptyDataException extends MaxSignValidatorException
{
    public function __construct()
    {
        parent::__construct('Data is empty.');
    }
}
