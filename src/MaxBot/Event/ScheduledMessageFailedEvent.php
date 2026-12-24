<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Event;

use MaxMessenger\Bot\Model\Enum\ScheduledMessageFailureReason;
use MaxMessenger\Bot\Model\Response\ScheduledMessageFailedUpdate;

/**
 * Событие ошибки отправки отложенного сообщения или поста.
 *
 * @property-read ScheduledMessageFailedUpdate $update
 */
final class ScheduledMessageFailedEvent extends BaseEvent
{
    use SendMessageToChatTrait;
    use SendMessageToUserTrait;

    /**
     * @return int Идентификатор чата или канала, куда не удалось отправить сообщение или пост.
     */
    public function getChatId(): int
    {
        return $this->update->getChatId();
    }

    /**
     * @return non-empty-string Идентификатор сообщения или поста, который не удалось отправить.
     */
    public function getMessageId(): string
    {
        return $this->update->getMessageId();
    }

    /**
     * @return ScheduledMessageFailureReason|null Причина ошибки или `null`, если код отсутствует или неизвестен.
     */
    public function getReason(): ?ScheduledMessageFailureReason
    {
        return $this->update->getReason();
    }

    /**
     * @return int<-128, 127>|null Исходный код причины ошибки.
     */
    public function getReasonRaw(): ?int
    {
        return $this->update->getReasonRaw();
    }

    /**
     * @return null В обновлении передаётся только идентификатор пользователя.
     */
    public function getUser(): null
    {
        return null;
    }

    /**
     * @return int Идентификатор пользователя, создавшего сообщение или пост.
     */
    public function getUserId(): int
    {
        return $this->update->getUserId();
    }
}
