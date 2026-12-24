<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Enum;

/**
 * Причина ошибки отправки отложенного сообщения или поста.
 *
 * - `1` — Исчерпан лимит попыток отправки.
 *
 * @link https://dev.max.ru/docs-api/objects/Update
 */
enum ScheduledMessageFailureReason: int
{
    case AttemptsExhausted = 1;
}
