<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\MaxBot\Event;

use DateTimeImmutable;
use MaxMessenger\Bot\Exception\SimpleQueryError;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\Model\Enum\ChatType;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;
use MaxMessenger\Bot\Model\Response\ContactAttachment;
use MaxMessenger\Bot\Model\Response\ScheduledMessage;
use MaxMessenger\Bot\Model\Response\ScheduledMessageCreatedUpdate;
use MaxMessenger\Bot\Model\Response\ScheduledMessageEditedUpdate;
use MaxMessenger\Bot\Model\Response\User;

use function is_string;

/**
 * Методы событий создания и редактирования отложенных постов в каналах.
 *
 * Предоставляет доступ к посту, каналу и времени отправки,
 * а также позволяет редактировать отложенный пост и отменять запланированную отправку.
 *
 * @psalm-require-extends BaseEvent
 * @property-read MaxApiClient $apiClient
 * @property-read ScheduledMessageCreatedUpdate|ScheduledMessageEditedUpdate $update
 */
trait ScheduledMessageEventTrait
{
    use SendMessageToChatTrait;

    private ContactAttachment|false|null $contactAttachment = false;

    /**
     * Отменить запланированную отправку поста.
     *
     * @throws SimpleQueryError Если запрос завершился ошибкой.
     * @see MaxApiClient::deleteScheduledMessage()
     */
    public function deleteScheduledMessage(): void
    {
        $this->apiClient->deleteScheduledMessage($this->getMessage());
    }

    /**
     * Редактирует отложенный пост в канале до отправки.
     *
     * При передаче текста используется время отправки из поста события.
     * При изменении времени отправки для следующих запросов требуется идентификатор из возвращённого поста.
     *
     * @param NewScheduledMessageBody|string $messageBody Обновлённые данные или текст поста.
     * @return ScheduledMessage Изменённый отложенный пост.
     * @see MaxApiClient::editScheduledMessage()
     */
    public function editScheduledMessage(NewScheduledMessageBody|string $messageBody): ScheduledMessage
    {
        $message = $this->getMessage();
        if (is_string($messageBody)) {
            $messageBody = new NewScheduledMessageBody($message->getScheduledAtRaw(), $messageBody);
        }

        return $this->apiClient->editScheduledMessage($message, $messageBody);
    }

    /**
     * @return int Идентификатор канала.
     */
    public function getChatId(): int
    {
        return $this->getMessage()->getRecipient()->getChatId();
    }

    /**
     * **Пример получения номеров телефона из контакта**
     *
     * ```php
     * $contact = $event->getContactAttachment();
     * if ($contact !== null) {
     *     $phones = $contact->getPayload()->getPhones();
     * }
     * ```
     *
     * @return ContactAttachment|null Контакт среди вложений сообщения.
     */
    public function getContactAttachment(): ?ContactAttachment
    {
        if ($this->contactAttachment !== false) {
            return $this->contactAttachment;
        }

        foreach ($this->getMessage()->getBody()->getAttachments() ?? [] as $attachment) {
            if ($attachment instanceof ContactAttachment) {
                return $this->contactAttachment = $attachment;
            }
        }

        return $this->contactAttachment = null;
    }

    /**
     * @return ScheduledMessage Созданный или изменённый отложенный пост.
     */
    public function getMessage(): ScheduledMessage
    {
        return $this->update->getMessage();
    }

    /**
     * @return DateTimeImmutable Запланированное время отправки.
     */
    public function getScheduledAt(): DateTimeImmutable
    {
        return $this->getMessage()->getScheduledAt();
    }

    /**
     * @return non-negative-int Запланированное время отправки (Unix-время в миллисекундах).
     */
    public function getScheduledAtRaw(): int
    {
        return $this->getMessage()->getScheduledAtRaw();
    }

    /**
     * @return User|null Отправитель отложенного поста. Ожидается `null`.
     */
    public function getUser(): ?User
    {
        return $this->getMessage()->getSender();
    }

    /**
     * @return int|null Идентификатор отправителя отложенного поста. Ожидается `null`.
     */
    public function getUserId(): ?int
    {
        return $this->getUser()?->getUserId();
    }

    /**
     * @return bool `true`, если событие относится к отложенному посту в канале.
     */
    public function isChannel(): bool
    {
        return $this->getMessage()->getRecipient()->getChatType() === ChatType::Channel;
    }

    /**
     * @return bool `true`, если событие относится к сообщению в групповом чате.
     */
    public function isChat(): bool
    {
        return $this->getMessage()->getRecipient()->getChatType() === ChatType::Chat;
    }

    /**
     * @return bool `true`, если сообщение содержит контакт.
     * @psalm-assert-if-true ContactAttachment $this->getContactAttachment()
     */
    public function isContact(): bool
    {
        return $this->getContactAttachment() !== null;
    }

    /**
     * @return bool `true`, если событие относится к сообщению в диалоге.
     */
    public function isDialog(): bool
    {
        return $this->getMessage()->getRecipient()->getChatType() === ChatType::Dialog;
    }

    /**
     * @return bool `true`, если тип получателя сообщения или поста не поддерживается:
     *     {@see isChannel()}, {@see isChat()} и {@see isDialog()} возвращают `false`.
     */
    public function isUnsupported(): bool
    {
        return $this->getMessage()->getRecipient()->getChatType() === null;
    }

    /**
     * Изменяет запланированное время отправки поста в канале.
     *
     * Для следующих запросов требуется идентификатор из возвращённого поста.
     *
     * @param DateTimeImmutable|non-negative-int $scheduledAt Новое время отправки.
     *     Целое число задаёт Unix-время в миллисекундах.
     * @return ScheduledMessage Отложенный пост с обновлённым временем отправки.
     * @see MaxApiClient::editScheduledMessage()
     */
    public function rescheduleMessage(DateTimeImmutable|int $scheduledAt): ScheduledMessage
    {
        return $this->editScheduledMessage(new NewScheduledMessageBody($scheduledAt));
    }
}
