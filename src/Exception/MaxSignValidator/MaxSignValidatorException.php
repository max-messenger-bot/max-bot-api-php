<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Exception\MaxSignValidator;

use MaxMessenger\Bot\Exception\MaxApiException;

/**
 * Базовый класс исключений при проверке подписи.
 */
abstract class MaxSignValidatorException extends MaxApiException {}
