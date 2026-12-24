<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

use DateTimeImmutable;
use MaxMessenger\Bot\MaxApiClient;

/**
 * Отложенное сообщение в чате или пост в канале.
 *
 * Содержит общую информацию об отложенном сообщении в чате или посте в канале: данные об отправителе и получателе,
 * время создания сообщения, содержимое (текст и вложения), контекст связи с другими сообщениями (ответ или пересылка),
 * а также публичную ссылку и статистику для постов в каналах, время запланированной отправки.
 *
 * Возвращается при отправке ({@see MaxApiClient::sendScheduledMessage()}), редактировании
 * ({@see MaxApiClient::editScheduledMessage()}) и получении отложенных сообщений
 * ({@see MaxApiClient::getScheduledMessageById()}, {@see MaxApiClient::getScheduledMessages()}).
 *
 * - При изменении запланированного времени отправки идентификатор `mid` меняется.
 * - После фактической отправки `mid` снова меняется. Новый идентификатор приходит в обновлении
 *   {@see MessageCreatedUpdate}.
 *
 * @link https://dev.max.ru/docs-api/objects/ScheduledMessage
 */
class ScheduledMessage extends Message
{
    /**
     * @var array{
     *     scheduled_at: non-negative-int
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    /**
     * @return DateTimeImmutable Запланированное время отправки отложенного сообщения.
     */
    public function getScheduledAt(): DateTimeImmutable
    {
        return static::makeDateTime($this->data['scheduled_at']);
    }

    /**
     * @return non-negative-int Запланированное время отправки отложенного сообщения (Unix-время в миллисекундах).
     */
    public function getScheduledAtRaw(): int
    {
        return $this->data['scheduled_at'];
    }
}
