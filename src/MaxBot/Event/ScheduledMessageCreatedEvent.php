<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Event;

use MaxMessenger\Bot\Model\Response\ScheduledMessageCreatedUpdate;

/**
 * Событие создания отложенного поста в канале.
 *
 * @property-read ScheduledMessageCreatedUpdate $update
 */
final class ScheduledMessageCreatedEvent extends BaseEvent
{
    use ScheduledMessageEventTrait;
}
