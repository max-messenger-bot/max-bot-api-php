<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit;

use Codeception\Test\Unit;
use InvalidArgumentException;
use MaxMessenger\Bot\Support\MessageIdParser;

use function substr;

final class MessageIdParserTest extends Unit
{
    public function testInvalidChatMessageId(): void
    {
        $valid = '-v_________-__________8rASNFZ4mrze8';

        self::assertNull(MessageIdParser::tryParseChatMessageId($valid . '='));
        self::assertNull(MessageIdParser::tryParseChatMessageId(substr($valid, 1)));
        self::assertNull(MessageIdParser::tryParseChatMessageId('+' . substr($valid, 1)));

        $this->expectException(InvalidArgumentException::class);

        MessageIdParser::parseChatMessageId('');
    }

    public function testInvalidMid(): void
    {
        $valid = 'mid.fffffffffffffffeffffffffffffffff';

        self::assertNull(MessageIdParser::tryParse(substr($valid, 4)));
        self::assertNull(MessageIdParser::tryParse(substr($valid, 0, -1)));
        self::assertNull(MessageIdParser::tryParse(substr($valid, 0, -1) . 'g'));
        self::assertNull(MessageIdParser::tryParse($valid . "\n"));

        $this->expectException(InvalidArgumentException::class);

        MessageIdParser::parse('mid.invalid');
    }

    public function testParseChatMessageId(): void
    {
        $chatMessageId = '-v_________-__________8rASNFZ4mrze8';
        $parsed = MessageIdParser::parseChatMessageId($chatMessageId);

        self::assertSame($chatMessageId, $parsed->chatMessageId);
        self::assertSame(250, $parsed->byte0);
        self::assertSame(43, $parsed->byte17);
        self::assertSame(0x0123_4567_89ab_cdef, $parsed->userId);
        self::assertEquals(
            MessageIdParser::parse('mid.fffffffffffffffeffffffffffffffff'),
            $parsed->parsedMid,
        );
    }

    public function testParseMidPreservesInputAndExtractsUnsignedTimestamp(): void
    {
        $mid = 'mid.FFFFFFFFFFFFFFFEFFFFFFFFFFFF1234';
        $parsed = MessageIdParser::parse($mid);

        self::assertSame($mid, $parsed->mid);
        self::assertSame(-2, $parsed->chatId);
        self::assertSame(-60_876, $parsed->seq);
        self::assertSame(281_474_976_710_655, $parsed->timestamp);
        self::assertSame(0x1234, $parsed->seqLow16);
    }
}
