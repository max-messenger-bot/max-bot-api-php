<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

/**
 * Информация о созданном отложенном сообщении или посте.
 *
 * @link https://dev.max.ru/docs-api/methods/POST/scheduled-messages/
 */
class SendScheduledMessageResult extends BaseResponseModel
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
     * @return ScheduledMessage Объект с общей информацией о созданном отложенном сообщении или посте.
     */
    public function getMessage(): ScheduledMessage
    {
        return $this->message === false
            ? $this->message = ScheduledMessage::newFromData($this->data['message'])
            : $this->message;
    }
}
