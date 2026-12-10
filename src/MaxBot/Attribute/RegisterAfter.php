<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Attribute;

use Attribute;

/**
 * Задаёт порядок регистрации обработчика относительно другого метода того же объекта.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class RegisterAfter
{
    /**
     * Задаёт зависимость регистрации обработчика.
     *
     * @param non-empty-string $method Имя метода, который нужно зарегистрировать раньше.
     */
    public function __construct(
        /**
         * @var non-empty-string Имя метода, который нужно зарегистрировать раньше.
         */
        public string $method,
    ) {}
}
