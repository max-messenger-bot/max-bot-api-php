<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Event;

use MaxMessenger\Bot\Model\Response\ScheduledMessageRemovedUpdate;

/**
 * Событие удаления отложенного сообщения или поста.
 *
 * @property-read ScheduledMessageRemovedUpdate $update
 */
final class ScheduledMessageRemovedEvent extends BaseEvent
{
    use SendMessageToChatTrait;
    use SendMessageToUserTrait;

    /**
     * @return int Идентификатор чата или канала, где удалено сообщение или пост.
     */
    public function getChatId(): int
    {
        return $this->update->getChatId();
    }

    /**
     * @return non-empty-string Идентификатор удалённого сообщения или поста.
     */
    public function getMessageId(): string
    {
        return $this->update->getMessageId();
    }

    /**
     * @return null В обновлении передаётся только идентификатор пользователя.
     */
    public function getUser(): null
    {
        return null;
    }

    /**
     * @return int Идентификатор пользователя, удалившего сообщение или пост.
     */
    public function getUserId(): int
    {
        return $this->update->getUserId();
    }
}
