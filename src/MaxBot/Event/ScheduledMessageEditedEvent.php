<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Event;

use MaxMessenger\Bot\Model\Response\ScheduledMessageEditedUpdate;

/**
 * Событие редактирования отложенного поста в канале.
 *
 * @property-read ScheduledMessageEditedUpdate $update
 */
final class ScheduledMessageEditedEvent extends BaseEvent
{
    use ScheduledMessageEventTrait;
}
