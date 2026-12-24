<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Support;

use InvalidArgumentException;
use MaxMessenger\Bot\Model\Dto\ParsedChatMessageId;
use MaxMessenger\Bot\Model\Dto\ParsedMid;
use RuntimeException;

use function base64_decode;
use function bin2hex;
use function hex2bin;
use function preg_match;
use function strtr;
use function substr;
use function unpack;

use const PHP_INT_SIZE;

/**
 * Разбирает идентификаторы сообщений МАКС в форматах `mid` и `chat_message_id`.
 */
final class MessageIdParser
{
    /**
     * Разбирает идентификатор сообщения в формате `mid.` и 32 шестнадцатеричных символа.
     *
     * @param string $mid Идентификатор сообщения.
     * @throws InvalidArgumentException Если формат идентификатора не поддерживается.
     * @throws RuntimeException Если PHP не поддерживает 64-битные целые числа.
     */
    public static function parse(string $mid): ParsedMid
    {
        return self::tryParse($mid) ?? throw new InvalidArgumentException('Invalid mid format.');
    }

    /**
     * Разбирает chat_message_id и восстанавливает соответствующий mid.
     *
     * В декодированных данных по индексам 0 и 17 находятся байты неизвестного назначения.
     * `chat_id` начинается с индекса 1, `seq` — с индекса 9, `user_id` отправителя — с индекса 18.
     * Каждое из этих полей занимает 8 байт (int64, big-endian). Из `chat_id` и `seq` состоит `mid` сообщения.
     *
     * @param string $chatMessageId Идентификатор сообщения с кнопкой, через которую был инициирован чат.
     * @throws InvalidArgumentException Если формат идентификатора не поддерживается.
     * @throws RuntimeException Если PHP не поддерживает 64-битные целые числа.
     */
    public static function parseChatMessageId(string $chatMessageId): ParsedChatMessageId
    {
        return self::tryParseChatMessageId($chatMessageId)
            ?? throw new InvalidArgumentException('Invalid chat_message_id.');
    }

    /**
     * Разбирает идентификатор сообщения или возвращает null при неподдерживаемом формате.
     *
     * @param string $mid Идентификатор сообщения.
     * @throws RuntimeException Если PHP не поддерживает 64-битные целые числа.
     */
    public static function tryParse(string $mid): ?ParsedMid
    {
        if (preg_match('/\Amid\.([0-9a-fA-F]{32})\z/', $mid, $matches) !== 1) {
            return null;
        }

        self::require64BitPhp();

        /** @var string $bytes */
        $bytes = hex2bin($matches[1]);
        /** @var array{chatId: int, seq: int} $fields */
        $fields = unpack('JchatId/Jseq', $bytes);

        /** @var non-empty-string $mid */
        return self::makeParsedMid($mid, $fields['chatId'], $fields['seq']);
    }

    /**
     * Разбирает chat_message_id или возвращает null при неподдерживаемом формате.
     *
     * @param string $chatMessageId Идентификатор сообщения с кнопкой, через которую был инициирован чат.
     * @throws RuntimeException Если PHP не поддерживает 64-битные целые числа.
     */
    public static function tryParseChatMessageId(string $chatMessageId): ?ParsedChatMessageId
    {
        if (preg_match('/\A[A-Za-z0-9_-]{35}\z/', $chatMessageId) !== 1) {
            return null;
        }

        $bytes = base64_decode(strtr($chatMessageId, '-_', '+/'), true);
        if ($bytes === false) {
            return null;
        }

        self::require64BitPhp();

        /**
         * @var array{
         *     byte0: int<0, 255>,
         *     chatId: int,
         *     seq: int,
         *     byte17: int<0, 255>,
         *     userId: int
         * } $fields
         */
        $fields = unpack('Cbyte0/JchatId/Jseq/Cbyte17/JuserId', $bytes);

        $parsedMid = self::makeParsedMid('mid.' . bin2hex(substr($bytes, 1, 16)), $fields['chatId'], $fields['seq']);

        /** @var non-empty-string $chatMessageId */
        return new ParsedChatMessageId(
            $chatMessageId,
            $fields['byte0'],
            $parsedMid,
            $fields['byte17'],
            $fields['userId'],
        );
    }

    /**
     * @param non-empty-string $mid
     */
    private static function makeParsedMid(string $mid, int $chatId, int $seq): ParsedMid
    {
        $timestamp = ($seq >> 16) & 0xFFFF_FFFF_FFFF;
        $seqLow16 = $seq & 0xFFFF;

        return new ParsedMid($mid, $chatId, $seq, $timestamp, $seqLow16);
    }

    private static function require64BitPhp(): void
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException('64-bit PHP required.');
        }
    }
}
