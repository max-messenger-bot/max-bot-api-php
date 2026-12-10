<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot;

use MaxMessenger\Bot\MaxBot\Attribute\HandlerAttributeInterface;
use ReflectionMethod;

/**
 * Данные для регистрации метода обработчика.
 *
 * @internal
 */
final class HandlerMethod
{
    /**
     * Состояние регистрации метода.
     */
    public ?bool $registered = null;

    /**
     * Создаёт запись о регистрации метода обработчика.
     *
     * @param ReflectionMethod $method Метод обработчика.
     * @param non-empty-list<HandlerAttributeInterface> $attributes Атрибуты регистрации.
     * @param list<non-empty-string> $dependencies Имена методов, которые нужно зарегистрировать раньше.
     */
    public function __construct(
        /**
         * Метод обработчика.
         */
        public readonly ReflectionMethod $method,
        /**
         * Атрибуты регистрации.
         */
        public readonly array $attributes,
        /**
         * Имена методов, которые нужно зарегистрировать раньше.
         */
        public readonly array $dependencies,
    ) {}
}
