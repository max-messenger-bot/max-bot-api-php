<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

use MaxMessenger\Bot\Model\Enum\ScheduledMessageFailureReason;

/**
 * Событие ошибки отправки отложенного сообщения или поста.
 *
 * @link https://dev.max.ru/docs-api/objects/Update/
 */
class ScheduledMessageFailedUpdate extends Update
{
    /**
     * @var array{
     *     message_id: non-empty-string,
     *     chat_id: int,
     *     user_id: int,
     *     reason?: int<-128, 127>
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    /**
     * @return int Идентификатор чата или канала, куда не удалось отправить сообщение или пост.
     */
    public function getChatId(): int
    {
        return $this->data['chat_id'];
    }

    /**
     * @return non-empty-string Идентификатор сообщения или поста, который не удалось отправить.
     */
    public function getMessageId(): string
    {
        return $this->data['message_id'];
    }

    /**
     * @return ScheduledMessageFailureReason|null Причина ошибки или `null`, если код отсутствует или неизвестен.
     */
    public function getReason(): ?ScheduledMessageFailureReason
    {
        $reason = $this->data['reason'] ?? null;

        return $reason !== null
            ? ScheduledMessageFailureReason::tryFrom($reason)
            : null;
    }

    /**
     * @return int<-128, 127>|null Исходный код причины ошибки.
     */
    public function getReasonRaw(): ?int
    {
        return $this->data['reason'] ?? null;
    }

    /**
     * @return list<non-empty-string> Имена обязательных свойств обновления.
     */
    public function getRequiredProperties(): array
    {
        return ['message_id', 'chat_id', 'user_id'];
    }

    /**
     * @return int Идентификатор пользователя, создавшего сообщение или пост.
     */
    public function getUserId(): int
    {
        return $this->data['user_id'];
    }
}
