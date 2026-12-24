<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

use MaxMessenger\Bot\MaxApiClient;

/**
 * Массив отложенных сообщений или постов.
 *
 * Маркер следующей страницы API не возвращает. Для перебора сообщений можно сдвигать границы
 * запланированного времени отправки `before` и `after` в {@see MaxApiClient::getScheduledMessages()}.
 *
 * @link https://dev.max.ru/docs-api/methods/GET/scheduled-messages/
 */
class ScheduledMessageList extends BaseResponseModel
{
    /**
     * @var array{
     *     messages: list<array>
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;
    /**
     * @var list<ScheduledMessage>|false
     */
    private array|false $messages = false;

    /**
     * @return list<ScheduledMessage> Массив отложенных сообщений или постов.
     */
    public function getMessages(): array
    {
        return $this->messages === false
            ? ($this->messages = ScheduledMessage::newListFromData($this->data['messages']))
            : $this->messages;
    }
}
