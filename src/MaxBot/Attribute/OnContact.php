<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Attribute;

use Attribute;
use Closure;
use MaxMessenger\Bot\MaxBot;
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageEditedEvent;

/**
 * Регистрирует обработчик нового или отредактированного сообщения с прикреплённым контактом
 * через {@see MaxBot::onMessageCreated()} и {@see MaxBot::onMessageEdited()}.
 *
 * Ожидаемая сигнатура метода:
 * `callable(MessageCreatedEvent|MessageEditedEvent $event): (bool|void)`.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class OnContact implements HandlerAttributeInterface
{
    /**
     * Регистрирует метод в обработчиках бота.
     *
     * @param MaxBot $bot Бот, в котором регистрируется обработчик.
     * @param Closure $handler Метод объекта, преобразованный в замыкание.
     */
    public function register(MaxBot $bot, Closure $handler): void
    {
        /** @var Closure(MessageCreatedEvent|MessageEditedEvent): (bool|void) $handler */
        $contactHandler = static fn(MessageCreatedEvent|MessageEditedEvent $event): ?bool
            => $event->isContact() ? $handler($event) : false;

        $bot->onMessageCreated($contactHandler);
        $bot->onMessageEdited($contactHandler);
    }
}
