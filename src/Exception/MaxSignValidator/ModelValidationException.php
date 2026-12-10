<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Exception\MaxSignValidator;

/**
 * Данные не прошли проверку модели.
 */
final class ModelValidationException extends MaxSignValidatorException
{
    public function __construct()
    {
        parent::__construct('Model validation failed.');
    }
}
