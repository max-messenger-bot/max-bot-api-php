<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

/**
 * Событие редактирования отложенного поста в канале.
 *
 * @link https://dev.max.ru/docs-api/objects/Update/
 */
class ScheduledMessageEditedUpdate extends Update
{
    /**
     * @var array{
     *     message: array
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;
    private ScheduledMessage|false $message = false;

    /**
     * @return ScheduledMessage Изменённый отложенный пост.
     */
    public function getMessage(): ScheduledMessage
    {
        return $this->message === false
            ? $this->message = ScheduledMessage::newFromData($this->data['message'])
            : $this->message;
    }

    /**
     * @return list<non-empty-string> Имена обязательных свойств обновления.
     */
    public function getRequiredProperties(): array
    {
        return ['message'];
    }
}
