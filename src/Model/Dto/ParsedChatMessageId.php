<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Dto;

/**
 * Поля идентификатора сообщения с кнопкой, через которую был инициирован чат.
 */
final readonly class ParsedChatMessageId
{
    public function __construct(
        /**
         * @var non-empty-string Исходное значение поля chat_message_id.
         */
        public string $chatMessageId,
        /**
         * @var int<0, 255> Байт неизвестного назначения по индексу 0.
         */
        public int $byte0,
        /**
         * Восстановленный mid и его поля.
         */
        public ParsedMid $parsedMid,
        /**
         * @var int<0, 255> Байт неизвестного назначения по индексу 17.
         */
        public int $byte17,
        /**
         * Идентификатор отправителя сообщения.
         */
        public int $userId,
    ) {}
}
