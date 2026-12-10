<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Attribute;

use Attribute;
use Closure;
use MaxMessenger\Bot\MaxBot;
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;

/**
 * Регистрирует обработчик нового сообщения с подтверждённым контактом отправителя
 * через {@see MaxBot::onMessageCreated()}.
 *
 * Ожидаемая сигнатура метода:
 * `callable(MessageCreatedEvent $event): (bool|void)`.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class OnSelfContact implements HandlerAttributeInterface
{
    /**
     * Регистрирует метод в обработчиках бота.
     *
     * @param MaxBot $bot Бот, в котором регистрируется обработчик.
     * @param Closure $handler Метод объекта, преобразованный в замыкание.
     */
    public function register(MaxBot $bot, Closure $handler): void
    {
        /** @var Closure(MessageCreatedEvent): (bool|void) $handler */
        $bot->onMessageCreated(
            static fn(MessageCreatedEvent $event): ?bool => $event->isSelfContact() ? $handler($event) : false,
        );
    }
}
