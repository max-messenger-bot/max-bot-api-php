<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit\Model\Request;

use Codeception\Test\Unit;
use DateTimeImmutable;
use MaxMessenger\Bot\Exception\Validation\MaximumException;
use MaxMessenger\Bot\Exception\Validation\MaxLengthException;
use MaxMessenger\Bot\Exception\Validation\MinimumException;
use MaxMessenger\Bot\Exception\Validation\RequiredFieldException;
use MaxMessenger\Bot\Model\Enum\TextFormat;
use MaxMessenger\Bot\Model\Request\LocationAttachmentRequest;
use MaxMessenger\Bot\Model\Request\NewMessageLink;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;

use function json_encode;
use function str_repeat;
use function time;

final class NewScheduledMessageBodyTest extends Unit
{
    public function testAcceptsScheduleMoreThanOneMinuteAway(): void
    {
        $timestamp = (time() + 90) * 1000;

        $body = NewScheduledMessageBody::make($timestamp);

        self::assertSame($timestamp, $body->getScheduledAtRaw());
        self::assertSame($timestamp, $body->jsonSerialize()->scheduled_at);
    }

    public function testMakeSerializesAllFieldsAndPreservesMilliseconds(): void
    {
        $seconds = time() + 240;
        $scheduledAt = new DateTimeImmutable("@$seconds.123456");
        $timestamp = $seconds * 1000 + 123;
        $attachment = new LocationAttachmentRequest(1.5, 2.5);
        $link = new NewMessageLink('mid.original');

        $body = NewScheduledMessageBody::make(
            $scheduledAt,
            'Later',
            ['location' => $attachment],
            $link,
            false,
            TextFormat::Markdown,
        );

        self::assertTrue($body->issetScheduledAt());
        self::assertSame($timestamp, $body->getScheduledAtRaw());
        self::assertSame("$seconds.123000", $body->getScheduledAt()->format('U.u'));
        self::assertSame('Later', $body->getText());
        self::assertSame([$attachment], $body->getAttachments());
        self::assertSame($link, $body->getLink());
        self::assertFalse($body->getNotify());
        self::assertSame(TextFormat::Markdown, $body->getFormat());
        self::assertJsonStringEqualsJsonString(
            '{"scheduled_at":' . $timestamp . ',"text":"Later","notify":false,"format":"markdown",'
            . '"attachments":[{"type":"location","latitude":1.5,"longitude":2.5}],'
            . '"link":{"mid":"mid.original","type":"reply"}}',
            (string) json_encode($body),
        );
    }

    public function testOptionalFieldsCanBeSetAndCleared(): void
    {
        $timestamp = (time() + 240) * 1000;
        $body = NewScheduledMessageBody::new();
        self::assertFalse($body->issetScheduledAt());
        self::assertTrue($body->getNotify());
        self::assertSame($body, $body->setScheduledAt($timestamp));
        self::assertSame($body, $body->setText(''));
        self::assertSame($body, $body->setAttachments([]));
        self::assertSame($body, $body->setLink(new NewMessageLink('mid.original')));
        self::assertSame($body, $body->setFormat(TextFormat::Html));
        self::assertTrue($body->issetText());
        self::assertTrue($body->issetAttachments());
        self::assertTrue($body->issetLink());
        self::assertTrue($body->issetFormat());
        $serialized = $body->jsonSerialize();
        self::assertSame([], $serialized->attachments);
        self::assertSame('', $serialized->text);

        self::assertSame($body, $body->unsetText()->unsetAttachments()->unsetLink()->unsetFormat());
        self::assertFalse($body->issetText());
        self::assertFalse($body->issetAttachments());
        self::assertFalse($body->issetLink());
        self::assertFalse($body->issetFormat());
        self::assertNull($body->getText());
        self::assertNull($body->getAttachments());
        self::assertNull($body->getLink());
        self::assertNull($body->getFormat());
        self::assertSame(['notify' => true, 'scheduled_at' => $timestamp], (array) $body->jsonSerialize());
    }

    public function testRejectsScheduleBeforeNextMinute(): void
    {
        $before = time();
        $scheduledAt = $before * 1000;

        try {
            NewScheduledMessageBody::make($scheduledAt);
        } catch (MinimumException $exception) {
            $after = time();
            $minimumBefore = ($before - $before % 60 + 60) * 1000;
            $minimumAfter = ($after - $after % 60 + 60) * 1000;

            self::assertContains($exception->getMessage(), [
                (new MinimumException('scheduledAt', $scheduledAt, $minimumBefore))->getMessage(),
                (new MinimumException('scheduledAt', $scheduledAt, $minimumAfter))->getMessage(),
            ]);

            return;
        }

        self::fail('Ожидалась ошибка для времени отправки раньше начала следующей минуты.');
    }

    public function testRejectsScheduleMoreThan365DaysAway(): void
    {
        $this->expectException(MaximumException::class);

        NewScheduledMessageBody::make((time() + 366 * 86400) * 1000);
    }

    public function testRejectsTextOver4000Characters(): void
    {
        $this->expectException(MaxLengthException::class);

        NewScheduledMessageBody::new(text: str_repeat('я', 4001));
    }

    public function testSerializationRequiresScheduledAt(): void
    {
        $this->expectException(RequiredFieldException::class);

        NewScheduledMessageBody::new(text: 'Later')->jsonSerialize();
    }
}
