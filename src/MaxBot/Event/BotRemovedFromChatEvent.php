<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Event;

use MaxMessenger\Bot\Model\Response\BotRemovedFromChatUpdate;
use MaxMessenger\Bot\Model\Response\User;

/**
 * Событие удаления бота из чата или канала.
 *
 * @property-read BotRemovedFromChatUpdate $update
 */
final class BotRemovedFromChatEvent extends BaseEvent
{
    /**
     * @return int Идентификатор чата или канала, откуда был удалён бот.
     */
    public function getChatId(): int
    {
        return $this->update->getChatId();
    }

    /**
     * @return User|null Пользователь, удаливший бота из чата или канала, если он передан в обновлении.
     * @deprecated С 10.12.2026 MAX перестанет передавать поле `user` в событии `bot_removed`.
     */
    public function getUser(): ?User
    {
        /** @psalm-suppress DeprecatedMethod */
        return $this->update->getUser();
    }

    /**
     * @return int|null Идентификатор пользователя, удалившего бота, если он передан в обновлении.
     * @deprecated С 10.12.2026 MAX перестанет передавать поле `user` в событии `bot_removed`.
     */
    public function getUserId(): ?int
    {
        /** @psalm-suppress DeprecatedMethod */
        return $this->getUser()?->getUserId();
    }

    /**
     * @return bool Указывает, что бот удалён из канала, а не из чата.
     */
    public function isChannel(): bool
    {
        return $this->update->isChannel();
    }
}
