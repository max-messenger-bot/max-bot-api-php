<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit\MaxBot\Event;

use Codeception\Test\Unit;
use MaxMessenger\Bot\Exception\AccessTokenException;
use MaxMessenger\Bot\Exception\ActionProhibited;
use MaxMessenger\Bot\Exception\MaxBot\Event\SenderUnknownException;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\MaxApiConfig;
use MaxMessenger\Bot\MaxBot\Event\BaseEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageEditedEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageEventTrait;
use MaxMessenger\Bot\Model\Enum\SenderAction;
use MaxMessenger\Bot\Model\Response\ContactAttachment;
use MaxMessenger\Bot\Model\Response\SendMessageResult;
use MaxMessenger\Bot\Model\Response\Update;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxApiConfig;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxHttpClient;

use function json_encode;

use const JSON_UNESCAPED_UNICODE;

/**
 * Проверки методов трейта {@see MessageEventTrait}.
 */
final class MessageEventTraitTest extends Unit
{
    public function testDeleteMessage(): void
    {
        $http = new FakeMaxHttpClient();
        $this->createEvent($http)->deleteMessage();

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('delete', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['message_id' => 'mid.1'], $call['query']);
    }

    public function testEditMessageCanClearText(): void
    {
        $http = new FakeMaxHttpClient(['success' => true]);
        $event = $this->createEvent(
            $http,
            attachments: [['type' => 'location', 'latitude' => 1.5, 'longitude' => 2.5]],
            chatType: 'channel',
        );

        $event->editMessage('');

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('put', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['message_id' => 'mid.1'], $call['query']);
        self::assertSame(['text' => '', 'notify' => true], (array) $call['body']);
    }

    public function testEditMessageFromEditedChannelPost(): void
    {
        $http = new FakeMaxHttpClient(['success' => true]);
        $client = new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http);
        $message = $this->createEvent(chatType: 'channel')->getMessage();
        $update = Update::newFromData([
            'update_type' => 'message_edited',
            'timestamp' => 1_700_000_000_000,
            'message' => $message->getRawData(),
        ]);
        $event = BaseEvent::new($update, $client, []);
        self::assertInstanceOf(MessageEditedEvent::class, $event);

        $event->editMessage('Обновлено');

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('put', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['message_id' => 'mid.1'], $call['query']);
    }

    public function testEditMessageInChannel(): void
    {
        $http = new FakeMaxHttpClient(['success' => true]);
        $this->createEvent($http, chatType: 'channel')->editMessage('Обновлено');

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('put', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['message_id' => 'mid.1'], $call['query']);
        self::assertSame('Обновлено', ((array) $call['body'])['text']);
    }

    public function testEditMessageOutsideChannel(): void
    {
        $http = new FakeMaxHttpClient();
        $event = $this->createEvent($http);
        $this->expectException(ActionProhibited::class);

        try {
            $event->editMessage('Обновлено');
        } finally {
            self::assertSame([], $http->calls);
        }
    }

    public function testForwardToChat(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->forwardToChat(555);

        self::assertInstanceOf(SendMessageResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['chat_id' => 555], $call['query']);
    }

    public function testForwardToUser(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->forwardToUser(777);

        self::assertInstanceOf(SendMessageResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame(['user_id' => 777], $call['query']);
    }

    public function testGetContactAttachment(): void
    {
        $event = $this->createEvent(attachments: [$this->createContactAttachment()]);
        $contact = $event->getContactAttachment();

        self::assertInstanceOf(ContactAttachment::class, $contact);
        self::assertSame($contact, $event->getContactAttachment());
        self::assertTrue($event->isContact());
        self::assertTrue($event->isSelfContact());
    }

    public function testGetContactAttachmentWithKeyboard(): void
    {
        $event = $this->createEvent(attachments: [
            ['type' => 'inline_keyboard', 'payload' => ['buttons' => [[
                ['type' => 'callback', 'text' => 'Кнопка', 'payload' => 'test'],
            ]]]],
            $this->createContactAttachment(),
        ]);

        self::assertInstanceOf(ContactAttachment::class, $event->getContactAttachment());
        self::assertTrue($event->isContact());
        self::assertTrue($event->isSelfContact());
    }

    public function testGetScheduledMid(): void
    {
        $event = $this->createEvent(scheduledMid: 'mid.scheduled');

        self::assertSame('mid.scheduled', $event->getScheduledMid());
        self::assertSame('mid.1', $event->getMessage()->getBody()->getMid());
        self::assertNull($this->createEvent()->getScheduledMid());
    }

    public function testIsContactWithoutContact(): void
    {
        $event = $this->createEvent();

        self::assertNull($event->getContactAttachment());
        self::assertFalse($event->isContact());
    }

    public function testIsSelfContactFalseWithIncompleteContactWithoutAccessToken(): void
    {
        $client = new MaxApiClient(new MaxApiConfig());
        $vcf = "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n";
        $payloads = [
            'missing hash' => ['vcf_info' => $vcf],
            'empty hash' => ['vcf_info' => $vcf, 'hash' => ''],
            'missing vcf_info' => ['hash' => 'test-hash'],
            'empty vcf_info' => ['hash' => 'test-hash', 'vcf_info' => ''],
        ];

        foreach ($payloads as $case => $payload) {
            $event = $this->createEvent(
                attachments: [['type' => 'contact', 'payload' => $payload]],
                apiClient: $client,
            );

            self::assertTrue($event->isContact());
            self::assertFalse($event->isSelfContact(), $case);
        }
    }

    public function testIsSelfContactFalseWithInvalidHash(): void
    {
        $event = $this->createEvent(attachments: [$this->createContactAttachment(validHash: false)]);

        self::assertTrue($event->isContact());
        self::assertFalse($event->isSelfContact());
    }

    public function testIsSelfContactFalseWithoutContact(): void
    {
        self::assertFalse($this->createEvent()->isSelfContact());
    }

    public function testIsUnsupported(): void
    {
        $http = new FakeMaxHttpClient();

        self::assertFalse($this->createEvent($http)->isUnsupported());
        self::assertTrue($this->createEventWithUnknownChatType($http)->isUnsupported());
    }

    public function testReply(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->reply('Ответ');

        self::assertInstanceOf(SendMessageResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['chat_id' => 100], $call['query']);
    }

    public function testReplyAsReply(): void
    {
        $http = new FakeMaxHttpClient();
        $this->createEvent($http)->reply('Ответ', asReply: true);

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame(
            '{"text":"Ответ","notify":true,"link":{"mid":"mid.1","type":"reply"}}',
            json_encode($call['body'], JSON_UNESCAPED_UNICODE),
        );
    }

    public function testReplyToUser(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->replyToUser('Лично');

        self::assertInstanceOf(SendMessageResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame(['user_id' => 200], $call['query']);
    }

    public function testReplyToUserForwardsOrigMessage(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->replyToUser('Лично', forwardOrigMessage: true);

        self::assertInstanceOf(SendMessageResult::class, $result);
        self::assertCount(2, $http->calls);
        $forward = $http->calls[0] ?? null;
        $reply = $http->calls[1] ?? null;
        self::assertNotNull($forward);
        self::assertNotNull($reply);
        self::assertSame(['user_id' => 200], $forward['query']);
        self::assertSame(
            '{"link":{"mid":"mid.1","type":"forward"},"notify":true}',
            json_encode($forward['body'], JSON_UNESCAPED_UNICODE),
        );
        self::assertSame(['user_id' => 200], $reply['query']);
        self::assertSame('{"text":"Лично","notify":true}', json_encode($reply['body'], JSON_UNESCAPED_UNICODE));
    }

    public function testRequireUser(): void
    {
        self::assertSame(200, $this->createEvent(new FakeMaxHttpClient())->requireUser()->getUserId());
    }

    public function testRequireUserId(): void
    {
        self::assertSame(200, $this->createEvent(new FakeMaxHttpClient())->requireUserId());
    }

    public function testRequireUserIdWithoutSender(): void
    {
        $event = $this->createEventWithoutSender(new FakeMaxHttpClient());

        $this->expectException(SenderUnknownException::class);

        $event->requireUserId();
    }

    public function testRequireUserWithoutSender(): void
    {
        $event = $this->createEventWithoutSender(new FakeMaxHttpClient());

        $this->expectException(SenderUnknownException::class);

        $event->requireUser();
    }

    public function testSendActionToChat(): void
    {
        $http = new FakeMaxHttpClient();
        $this->createEvent($http)->sendActionToChat(SenderAction::TypingOn);

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/chats/100/actions', $call['path']);
    }

    public function testSendMessageToChat(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->sendMessageToChat('В чат');

        self::assertInstanceOf(SendMessageResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/messages', $call['path']);
        self::assertSame(['chat_id' => 100], $call['query']);
    }

    public function testSendMessageToUser(): void
    {
        $http = new FakeMaxHttpClient();
        $result = $this->createEvent($http)->sendMessageToUser('В личку');

        self::assertInstanceOf(SendMessageResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame(['user_id' => 200], $call['query']);
    }

    public function testThrowsWhenCheckingCompleteContactWithoutAccessToken(): void
    {
        $event = $this->createEvent(
            attachments: [$this->createContactAttachment()],
            apiClient: new MaxApiClient(new MaxApiConfig()),
        );

        $this->expectException(AccessTokenException::class);

        $event->isSelfContact();
    }

    public function testUnknownChatTypeIsNotChannelChatOrDialog(): void
    {
        $event = $this->createEventWithUnknownChatType(new FakeMaxHttpClient());

        self::assertFalse($event->isChannel());
        self::assertFalse($event->isChat());
        self::assertFalse($event->isDialog());
    }

    /**
     * @return array{type: 'contact', payload: array{vcf_info: string, hash: string}}
     */
    private function createContactAttachment(bool $validHash = true): array
    {
        $vcf = "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n";
        $hash = 'fc833a3d5f818adde2e77e10b6c7cd42a08a3eaa171fb95f614f733060083aca';

        return [
            'type' => 'contact',
            'payload' => [
                'vcf_info' => $vcf,
                'hash' => $validHash ? $hash : 'invalid',
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $attachments
     */
    private function createEvent(
        ?FakeMaxHttpClient $http = null,
        array $attachments = [],
        ?MaxApiClient $apiClient = null,
        string $chatType = 'dialog',
        ?string $scheduledMid = null,
    ): MessageCreatedEvent {
        $client = $apiClient ?? new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http ?? new FakeMaxHttpClient());
        $data = [
            'update_type' => 'message_created',
            'timestamp' => 1_700_000_000_000,
            'message' => [
                'sender' => ['user_id' => 200, 'first_name' => 'Иван', 'is_bot' => false],
                'recipient' => ['chat_id' => 100, 'chat_type' => $chatType, 'user_id' => 200],
                'timestamp' => 1_700_000_000_000,
                'body' => ['mid' => 'mid.1', 'seq' => 1, 'text' => 'Привет'],
            ],
        ];
        if ($attachments !== []) {
            $data['message']['body']['attachments'] = $attachments;
        }
        if ($scheduledMid !== null) {
            $data['message']['scheduled_mid'] = $scheduledMid;
        }

        $event = BaseEvent::new(Update::newFromData($data), $client, []);
        self::assertInstanceOf(MessageCreatedEvent::class, $event);

        return $event;
    }

    private function createEventWithUnknownChatType(FakeMaxHttpClient $http): MessageCreatedEvent
    {
        $client = new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http);
        $data = [
            'update_type' => 'message_created',
            'timestamp' => 1_700_000_000_000,
            'message' => [
                'sender' => ['user_id' => 200, 'first_name' => 'Иван', 'is_bot' => false],
                'recipient' => ['chat_id' => 100, 'chat_type' => 'unknown_type', 'user_id' => 200],
                'timestamp' => 1_700_000_000_000,
                'body' => ['mid' => 'mid.1', 'seq' => 1, 'text' => 'Привет'],
            ],
        ];

        $event = BaseEvent::new(Update::newFromData($data), $client, []);
        self::assertInstanceOf(MessageCreatedEvent::class, $event);

        return $event;
    }

    private function createEventWithoutSender(FakeMaxHttpClient $http): MessageCreatedEvent
    {
        $client = new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http);
        $data = [
            'update_type' => 'message_created',
            'timestamp' => 1_700_000_000_000,
            'message' => [
                'recipient' => ['chat_id' => 100, 'chat_type' => 'channel'],
                'timestamp' => 1_700_000_000_000,
                'body' => ['mid' => 'mid.1', 'seq' => 1, 'text' => 'Пост'],
            ],
        ];

        $event = BaseEvent::new(Update::newFromData($data), $client, []);
        self::assertInstanceOf(MessageCreatedEvent::class, $event);

        return $event;
    }
}
