<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit;

use Closure;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use MaxMessenger\Bot\Exception\RequiredArgumentException;
use MaxMessenger\Bot\Exception\RequiredArgumentsException;
use MaxMessenger\Bot\Exception\SimpleQueryError;
use MaxMessenger\Bot\Exception\Validation\MatchException;
use MaxMessenger\Bot\Exception\Validation\MaximumException;
use MaxMessenger\Bot\Exception\Validation\MaxItemsException;
use MaxMessenger\Bot\Exception\Validation\MinimumException;
use MaxMessenger\Bot\Exception\Validation\MinItemsException;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;
use MaxMessenger\Bot\Model\Request\RawModel;
use MaxMessenger\Bot\Model\Response\MessageBody;
use MaxMessenger\Bot\Model\Response\ScheduledMessage;
use MaxMessenger\Bot\Model\Response\ScheduledMessageList;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxApiConfig;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxHttpClient;
use Throwable;

use function array_fill;
use function time;

final class MaxApiClientScheduledMessagesTest extends Unit
{
    /**
     * @return iterable<string, array{Closure(MaxApiClient): mixed, class-string<Throwable>}>
     * @psalm-suppress PossiblyUnusedMethod Codeception вызывает метод через DataProvider.
     */
    public static function invalidRequests(): iterable
    {
        $body = new RawModel(['scheduled_at' => 1_700_000_120_123]);

        yield 'both recipients' => [
            static fn(MaxApiClient $api) => $api->sendScheduledMessage(200, 100, $body),
            RequiredArgumentsException::class,
        ];
        yield 'no recipient' => [
            static fn(MaxApiClient $api) => $api->sendScheduledMessage(null, null, $body),
            RequiredArgumentException::class,
        ];
        yield 'malformed delete ID' => [
            static fn(MaxApiClient $api) => $api->deleteScheduledMessage('out'),
            MatchException::class,
        ];
        yield 'malformed edit ID' => [
            static fn(MaxApiClient $api) => $api->editScheduledMessage('out', $body),
            MatchException::class,
        ];
        yield 'malformed get ID' => [
            static fn(MaxApiClient $api) => $api->getScheduledMessageById('out'),
            MatchException::class,
        ];
        yield 'malformed list ID' => [
            static fn(MaxApiClient $api) => $api->getScheduledMessages(['mid.out', 'invalid']),
            MatchException::class,
        ];
        yield 'empty ID list' => [
            static function (MaxApiClient $api): ScheduledMessageList {
                /** @psalm-suppress InvalidArgument */
                return $api->getScheduledMessages([]);
            },
            MinItemsException::class,
        ];
        yield 'too many IDs' => [
            static fn(MaxApiClient $api) => $api->getScheduledMessages(array_fill(0, 51, 'mid.out')),
            MaxItemsException::class,
        ];
        yield 'missing list selector' => [
            static fn(MaxApiClient $api) => $api->getScheduledMessages(),
            RequiredArgumentException::class,
        ];
        yield 'count too small' => [
            static function (MaxApiClient $api): ScheduledMessageList {
                /** @psalm-suppress InvalidArgument */
                return $api->getScheduledMessages(chatId: 100, count: 0);
            },
            MinimumException::class,
        ];
        yield 'count too large' => [
            static function (MaxApiClient $api): ScheduledMessageList {
                /** @psalm-suppress InvalidArgument */
                return $api->getScheduledMessages(chatId: 100, count: 101);
            },
            MaximumException::class,
        ];
        yield 'reversed time range' => [
            static fn(MaxApiClient $api) => $api->getScheduledMessages(chatId: 100, before: 10, after: 20),
            MaximumException::class,
        ];
    }

    public function testDeleteScheduledMessageUsesBodyId(): void
    {
        $http = new FakeMaxHttpClient(['success' => true]);
        $body = MessageBody::newFromData(['mid' => 'mid.out', 'seq' => 1, 'text' => 'ok']);

        $this->createClient($http)->deleteScheduledMessage($body);

        self::assertSame([
            'method' => 'delete',
            'path' => '/scheduled-messages',
            'body' => null,
            'query' => ['message_id' => 'mid.out'],
        ], $http->lastCall());
    }

    public function testDeleteScheduledMessageWithUnsuccessfulResponse(): void
    {
        $http = new FakeMaxHttpClient(['success' => false, 'message' => 'Cannot delete']);

        $this->expectException(SimpleQueryError::class);
        $this->expectExceptionMessage('Cannot delete');

        $this->createClient($http)->deleteScheduledMessage('mid.out');
    }

    public function testEditScheduledMessageUsesOriginalIdAndReturnsUpdatedMessage(): void
    {
        $timestamp = (time() + 90) * 1000 + 123;
        $data = FakeMaxHttpClient::scheduledMessageData();
        $data['scheduled_at'] = $timestamp;
        $original = ScheduledMessage::newFromData($data);
        $data['body'] = ['mid' => 'mid.edited', 'seq' => 2, 'text' => 'Updated'];
        $http = new FakeMaxHttpClient($data);

        $message = $this->createClient($http)->editScheduledMessage(
            $original,
            NewScheduledMessageBody::make($timestamp, 'Updated'),
        );

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('put', $call['method']);
        self::assertSame('/scheduled-messages', $call['path']);
        self::assertSame(['message_id' => 'mid.out'], $call['query']);
        self::assertSame([
            'scheduled_at' => $timestamp,
            'text' => 'Updated',
            'notify' => true,
        ], (array) $call['body']);
        self::assertSame('mid.edited', $message->getBody()->getMid());
        self::assertSame($timestamp, $message->getScheduledAtRaw());
    }

    public function testGetScheduledMessageById(): void
    {
        $data = FakeMaxHttpClient::scheduledMessageData();
        $http = new FakeMaxHttpClient($data);
        $message = $this->createClient($http)->getScheduledMessageById('mid.out');

        self::assertSame([
            'method' => 'get',
            'path' => '/scheduled-messages/mid.out',
            'body' => null,
            'query' => null,
        ], $http->lastCall());
        self::assertSame($data, $message->getRawData());
        self::assertSame('1700000120.123000', $message->getScheduledAt()->format('U.u'));
    }

    public function testGetScheduledMessagesByChatWithTimeRange(): void
    {
        $http = new FakeMaxHttpClient(['messages' => []]);
        $api = $this->createClient($http);
        $list = $api->getScheduledMessages(chatId: 100, before: 20, after: 10, count: 100);

        self::assertSame([
            'method' => 'get',
            'path' => '/scheduled-messages',
            'body' => null,
            'query' => ['chat_id' => 100, 'count' => 100, 'before' => 20, 'after' => 10],
        ], $http->lastCall());
        self::assertSame([], $list->getMessages());

        $api->getScheduledMessages(chatId: 100);
        self::assertSame(['chat_id' => 100, 'count' => 50], $http->lastCall()['query'] ?? null);
    }

    public function testGetScheduledMessagesByIdDeduplicatesAndPreservesOrder(): void
    {
        $first = FakeMaxHttpClient::scheduledMessageData();
        $second = $first;
        $second['body'] = ['mid' => 'mid.second', 'seq' => 2, 'text' => 'Next'];
        $http = new FakeMaxHttpClient(['messages' => [$second, $first]]);

        $list = $this->createClient($http)->getScheduledMessages(
            ['mid.second', 'mid.out', 'mid.second'],
            chatId: 100,
            before: 20,
        );

        self::assertSame(['message_ids' => 'mid.second,mid.out'], $http->lastCall()['query'] ?? null);
        $messages = $list->getMessages();
        self::assertCount(2, $messages);
        self::assertContainsOnlyInstancesOf(ScheduledMessage::class, $messages);
        self::assertSame('mid.second', $messages[0]->getBody()->getMid());
        self::assertSame('mid.out', $messages[1]->getBody()->getMid());
        self::assertSame($messages, $list->getMessages());
    }

    /**
     * @param Closure(MaxApiClient): mixed $request
     * @param class-string<Throwable> $exception
     */
    #[DataProvider('invalidRequests')]
    public function testInvalidRequestDoesNotReachHttpClient(Closure $request, string $exception): void
    {
        $http = new FakeMaxHttpClient();

        $this->expectException($exception);

        try {
            $request($this->createClient($http));
        } finally {
            self::assertSame([], $http->calls);
        }
    }

    public function testSendScheduledMessageToChatWithLinkPreviewDisabled(): void
    {
        $data = FakeMaxHttpClient::scheduledMessageData();
        $http = new FakeMaxHttpClient(['message' => $data]);
        $timestamp = (time() + 240) * 1000;

        $result = $this->createClient($http)->sendScheduledMessageToChat(
            100,
            NewScheduledMessageBody::make($timestamp, 'Later'),
            disableLinkPreview: true,
        );

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/scheduled-messages', $call['path']);
        self::assertSame(['chat_id' => 100, 'disable_link_preview' => 'true'], $call['query']);
        self::assertSame(['scheduled_at' => $timestamp, 'text' => 'Later', 'notify' => true], (array) $call['body']);
        $message = $result->getMessage();
        self::assertSame($data, $message->getRawData());
        self::assertSame($message, $result->getMessage());
    }

    public function testSendScheduledMessageToUserWithRawModel(): void
    {
        $data = FakeMaxHttpClient::scheduledMessageData();
        $http = new FakeMaxHttpClient(['message' => $data]);
        $body = ['scheduled_at' => 1_700_000_120_123, 'text' => 'Later'];

        $result = $this->createClient($http)->sendScheduledMessageToUser(200, new RawModel($body));

        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/scheduled-messages', $call['path']);
        self::assertSame(['user_id' => 200], $call['query']);
        self::assertSame($body, (array) $call['body']);
        self::assertSame('mid.out', $result->getMessage()->getBody()->getMid());
    }

    private function createClient(FakeMaxHttpClient $http): MaxApiClient
    {
        return new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http);
    }
}
