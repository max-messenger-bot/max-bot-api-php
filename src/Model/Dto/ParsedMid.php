<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Dto;

/**
 * Поля идентификатора сообщения МАКС.
 */
final readonly class ParsedMid
{
    public function __construct(
        /**
         * @var non-empty-string Исходный идентификатор сообщения.
         */
        public string $mid,
        /**
         * Идентификатор чата.
         */
        public int $chatId,
        /**
         * Идентификатор расположения сообщения в чате по порядку.
         */
        public int $seq,
        /**
         * @var non-negative-int Unix-время в миллисекундах из старших 48 бит seq.
         */
        public int $timestamp,
        /**
         * @var int<0, 65535> Младшие 16 бит seq (хеш данных сообщения на момент создания без времени).
         *     Для одинаковых сообщений в рамках одного чата будет совпадать.
         */
        public int $seqLow16,
    ) {}
}
