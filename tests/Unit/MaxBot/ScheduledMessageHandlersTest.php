<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit\MaxBot;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use DateTimeImmutable;
use MaxMessenger\Bot\Exception\Validation\MinimumException;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\MaxBot;
use MaxMessenger\Bot\MaxBot\Event\ScheduledMessageCreatedEvent;
use MaxMessenger\Bot\MaxBot\Event\ScheduledMessageEditedEvent;
use MaxMessenger\Bot\MaxBot\Event\ScheduledMessageFailedEvent;
use MaxMessenger\Bot\MaxBot\Event\ScheduledMessageRemovedEvent;
use MaxMessenger\Bot\Model\Enum\ScheduledMessageFailureReason;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;
use MaxMessenger\Bot\Model\Response\ContactAttachment;
use MaxMessenger\Bot\Model\Response\ScheduledMessage;
use MaxMessenger\Bot\Model\Response\ScheduledMessageCreatedUpdate;
use MaxMessenger\Bot\Model\Response\ScheduledMessageEditedUpdate;
use MaxMessenger\Bot\Model\Response\ScheduledMessageFailedUpdate;
use MaxMessenger\Bot\Model\Response\ScheduledMessageRemovedUpdate;
use MaxMessenger\Bot\Model\Response\Update;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxApiConfig;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxHttpClient;

use function intdiv;
use function time;

final class ScheduledMessageHandlersTest extends Unit
{
    /**
     * @return iterable<string, array{int<-128, 127>|null, ScheduledMessageFailureReason|null}>
     * @psalm-suppress PossiblyUnusedMethod Codeception вызывает метод через DataProvider.
     */
    public static function failureReasons(): iterable
    {
        yield 'known' => [1, ScheduledMessageFailureReason::AttemptsExhausted];
        yield 'unknown' => [127, null];
        yield 'absent' => [null, null];
    }

    public function testCreatedEventExposesScheduledChannelPost(): void
    {
        $message = FakeMaxHttpClient::scheduledMessageData();
        $message['recipient'] = ['chat_id' => -100, 'chat_type' => 'channel'];
        $message['sender'] = ['user_id' => 200, 'first_name' => 'Иван', 'is_bot' => false];
        $message['body'] = [
            'mid' => 'mid.out',
            'seq' => 1,
            'text' => 'Later',
            'attachments' => [
                ['type' => 'location', 'latitude' => 1.5, 'longitude' => 2.5],
                ['type' => 'contact', 'payload' => ['vcf_info' => "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n"]],
            ],
        ];
        $update = self::createUpdate('scheduled_message_created', ['message' => $message]);
        self::assertInstanceOf(ScheduledMessageCreatedUpdate::class, $update);
        self::assertTrue($update->isValid());
        self::assertFalse(self::createUpdate('scheduled_message_created', [])->isValid());

        $bot = $this->createBot();
        self::assertSame($bot, $bot->onScheduledMessageCreated(
            static function (ScheduledMessageCreatedEvent $event) use ($update): bool {
                self::assertSame($update, $event->update);
                self::assertInstanceOf(ScheduledMessage::class, $event->getMessage());
                self::assertSame($update->getMessage(), $event->getMessage());
                self::assertSame('mid.out', $event->getMessage()->getBody()->getMid());
                self::assertSame(-100, $event->getChatId());
                self::assertSame(1_700_000_120_123, $event->getScheduledAtRaw());
                self::assertSame('1700000120123', $event->getScheduledAt()->format('Uv'));
                self::assertTrue($event->isChannel());
                self::assertFalse($event->isChat());
                self::assertFalse($event->isDialog());
                self::assertFalse($event->isUnsupported());
                $contact = $event->getContactAttachment();
                self::assertInstanceOf(ContactAttachment::class, $contact);
                self::assertTrue($event->isContact());
                self::assertSame($contact, $event->getContactAttachment());
                self::assertSame('Иван', $event->getUser()?->getFirstName());
                self::assertSame(200, $event->getUserId());

                return true;
            },
        ));

        self::assertTrue($bot->handleUpdate($update));
    }

    public function testEditedEventSupportsMessageWithoutSender(): void
    {
        $message = FakeMaxHttpClient::scheduledMessageData();
        $message['recipient'] = ['chat_id' => -100, 'chat_type' => 'channel'];
        $update = self::createUpdate('scheduled_message_edited', ['message' => $message]);
        self::assertInstanceOf(ScheduledMessageEditedUpdate::class, $update);
        self::assertTrue($update->isValid());
        self::assertFalse(self::createUpdate('scheduled_message_edited', [])->isValid());

        $bot = $this->createBot();
        $bot->onScheduledMessageEdited(static function (ScheduledMessageEditedEvent $event) use ($update): bool {
            self::assertSame($update, $event->update);
            self::assertInstanceOf(ScheduledMessage::class, $event->getMessage());
            self::assertSame($update->getMessage(), $event->getMessage());
            self::assertSame(-100, $event->getChatId());
            self::assertNull($event->getUser());
            self::assertNull($event->getUserId());
            self::assertNull($event->getContactAttachment());
            self::assertFalse($event->isContact());
            self::assertTrue($event->isChannel());
            self::assertFalse($event->isChat());
            self::assertFalse($event->isDialog());
            self::assertFalse($event->isUnsupported());

            return true;
        });

        self::assertTrue($bot->handleUpdate($update));
    }

    public function testFailedAndRemovedUpdatesRequireAllIds(): void
    {
        $data = ['chat_id' => 100, 'message_id' => 'mid.out', 'user_id' => 200];
        foreach (['scheduled_message_failed', 'scheduled_message_removed'] as $type) {
            foreach (['chat_id', 'message_id', 'user_id'] as $field) {
                $incomplete = $data;
                unset($incomplete[$field]);
                self::assertFalse(self::createUpdate($type, $incomplete)->isValid(), "$type without $field");
            }
        }
    }

    /**
     * @param int<-128, 127>|null $rawReason
     */
    #[DataProvider('failureReasons')]
    public function testFailedEventPreservesRawReason(?int $rawReason, ?ScheduledMessageFailureReason $reason): void
    {
        $data = ['chat_id' => 100, 'message_id' => 'mid.out', 'user_id' => 200];
        if ($rawReason !== null) {
            $data['reason'] = $rawReason;
        }
        $update = self::createUpdate('scheduled_message_failed', $data);
        self::assertInstanceOf(ScheduledMessageFailedUpdate::class, $update);
        self::assertTrue($update->isValid());

        $bot = $this->createBot();
        $bot->onScheduledMessageFailed(
            static function (ScheduledMessageFailedEvent $event) use ($update, $rawReason, $reason): bool {
                self::assertSame($update, $event->update);
                self::assertSame(100, $event->getChatId());
                self::assertSame('mid.out', $event->getMessageId());
                self::assertNull($event->getUser());
                self::assertSame(200, $event->getUserId());
                self::assertSame($rawReason, $event->getReasonRaw());
                self::assertSame($reason, $event->getReason());

                return true;
            },
        );

        self::assertTrue($bot->handleUpdate($update));
    }

    public function testRemovedEventExposesChatMessageAndUserIds(): void
    {
        $update = self::createUpdate(
            'scheduled_message_removed',
            ['chat_id' => 100, 'message_id' => 'mid.out', 'user_id' => 200],
        );
        self::assertInstanceOf(ScheduledMessageRemovedUpdate::class, $update);
        self::assertTrue($update->isValid());

        $bot = $this->createBot();
        $bot->onScheduledMessageRemoved(static function (ScheduledMessageRemovedEvent $event) use ($update): bool {
            self::assertSame($update, $event->update);
            self::assertSame(100, $event->getChatId());
            self::assertSame('mid.out', $event->getMessageId());
            self::assertNull($event->getUser());
            self::assertSame(200, $event->getUserId());

            return true;
        });

        self::assertTrue($bot->handleUpdate($update));
    }

    public function testScheduledMessageEventsEditAndDeleteByMessageId(): void
    {
        $message = FakeMaxHttpClient::scheduledMessageData();
        $message['recipient'] = ['chat_id' => -100, 'chat_type' => 'channel'];
        $editedMessage = $message;
        $editedMessage['body'] = ['mid' => 'mid.edited', 'seq' => 2, 'text' => 'Updated'];
        $scheduledAt = new DateTimeImmutable('+10 minutes');
        $editedMessage['scheduled_at'] = (int) $scheduledAt->format('Uv');
        $http = new FakeMaxHttpClient($editedMessage + ['success' => true]);
        $bot = new MaxBot(new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http));
        $body = NewScheduledMessageBody::make($scheduledAt, 'Updated');

        $bot->onScheduledMessageCreated(
            static function (ScheduledMessageCreatedEvent $event) use ($body): bool {
                self::assertSame('mid.edited', $event->editScheduledMessage($body)->getBody()->getMid());

                return true;
            },
        );
        $bot->onScheduledMessageEdited(static function (ScheduledMessageEditedEvent $event): bool {
            $event->deleteScheduledMessage();

            return true;
        });

        self::assertTrue($bot->handleUpdate(
            self::createUpdate('scheduled_message_created', ['message' => $message]),
        ));
        self::assertTrue($bot->handleUpdate(
            self::createUpdate('scheduled_message_edited', ['message' => $editedMessage]),
        ));
        self::assertCount(2, $http->calls);
        self::assertSame('put', $http->calls[0]['method']);
        self::assertSame('/scheduled-messages', $http->calls[0]['path']);
        self::assertSame(['message_id' => 'mid.out'], $http->calls[0]['query']);
        self::assertSame([
            'scheduled_at' => $editedMessage['scheduled_at'],
            'text' => 'Updated',
            'notify' => true,
        ], (array) $http->calls[0]['body']);
        self::assertSame([
            'method' => 'delete',
            'path' => '/scheduled-messages',
            'body' => null,
            'query' => ['message_id' => 'mid.edited'],
        ], $http->calls[1]);
    }

    public function testScheduledMessageRejectsTextEditInCurrentMinute(): void
    {
        $message = FakeMaxHttpClient::scheduledMessageData();
        $message['recipient'] = ['chat_id' => -100, 'chat_type' => 'channel'];
        $message['scheduled_at'] = intdiv(time(), 60) * 60_000;
        $http = new FakeMaxHttpClient();
        $bot = new MaxBot(new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http));
        $event = $bot->makeEvent(self::createUpdate('scheduled_message_created', ['message' => $message]));
        self::assertInstanceOf(ScheduledMessageCreatedEvent::class, $event);
        $this->expectException(MinimumException::class);

        try {
            $event->editScheduledMessage('Updated');
        } finally {
            self::assertSame([], $http->calls);
        }
    }

    public function testScheduledMessageTextEditAndRescheduleUseScheduledBodies(): void
    {
        $message = FakeMaxHttpClient::scheduledMessageData();
        $message['recipient'] = ['chat_id' => -100, 'chat_type' => 'channel'];
        $message['body'] = ['mid' => 'mid.out', 'seq' => 1, 'text' => 'Original'];
        $message['scheduled_at'] = (int) (new DateTimeImmutable('+5 minutes'))->format('Uv');
        $editedMessage = $message;
        $editedMessage['body']['text'] = '';
        $http = new FakeMaxHttpClient($editedMessage);
        $bot = new MaxBot(new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http));
        $event = $bot->makeEvent(self::createUpdate('scheduled_message_created', ['message' => $message]));
        self::assertInstanceOf(ScheduledMessageCreatedEvent::class, $event);

        $edited = $event->editScheduledMessage('');

        self::assertSame('', $edited->getBody()->getText());
        self::assertSame(
            ['scheduled_at' => $message['scheduled_at'], 'text' => '', 'notify' => true],
            (array) $http->calls[0]['body'],
        );

        $scheduledAt = new DateTimeImmutable('+10 minutes');
        $timestamp = (int) $scheduledAt->format('Uv');
        $editedMessage['scheduled_at'] = $timestamp;
        $editedMessage['body']['mid'] = 'mid.rescheduled';
        $http->response = $editedMessage;

        $rescheduled = $event->rescheduleMessage($scheduledAt);

        self::assertSame($timestamp, $rescheduled->getScheduledAtRaw());
        self::assertSame('mid.rescheduled', $rescheduled->getBody()->getMid());
        self::assertSame(['scheduled_at' => $timestamp, 'notify' => true], (array) $http->calls[1]['body']);
        self::assertSame(['message_id' => 'mid.out'], $http->calls[1]['query']);
    }

    private function createBot(): MaxBot
    {
        return new MaxBot(new MaxApiClient(new FakeMaxApiConfig(), httpClient: new FakeMaxHttpClient()));
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function createUpdate(string $type, array $data): Update
    {
        return Update::newFromData(['update_type' => $type, 'timestamp' => 1_700_000_000_000] + $data);
    }
}
